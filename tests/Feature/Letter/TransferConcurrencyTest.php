<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Exceptions\VersionConflictException;
use App\Models\Assignment;
use App\Models\DispositionInstruction;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class TransferConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $ppidPos;

    private Position $deanPos;

    private Position $wd1Pos;

    private User $ppidUser;

    private User $deanUser;

    private User $wd1User;

    private Letter $letter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);

        [$this->ppidPos, $this->ppidUser] = $this->createHolder('PPID FT 1', 'ppid', 'ppid_t12', $role);
        [$this->deanPos, $this->deanUser] = $this->createHolder('Dekan', 'dean', 'dean_t12', $role);
        [$this->wd1Pos, $this->wd1User] = $this->createHolder('Wakil Dekan 1', 'vice_dean', 'wd1_t12', $role);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Transfer Uji',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        (new RegisterFacultyArchive)->handle($this->letter->id, $this->ppidUser, $this->ppidPos, 1, 'setup-reg-t12', [], '2026');
        $this->letter->refresh();
        // Keep setup version clean at 1 for test assertions below.
        $this->letter->update(['versi' => 1]);
    }

    public function test_mysql_generated_column_prevents_two_open_holders_for_same_letter(): void
    {
        LetterTransfer::create([
            'surat_id' => $this->letter->id,
            'penerima_jabatan_id' => $this->ppidPos->id,
            'diterima_pada' => now('UTC'),
        ]);

        $this->expectException(QueryException::class);

        LetterTransfer::create([
            'surat_id' => $this->letter->id,
            'penerima_jabatan_id' => $this->deanPos->id,
            'diterima_pada' => now('UTC'),
        ]);
    }

    public function test_u08_transfer_is_atomic_idempotent_and_rejects_non_holder_or_mutated_replay(): void
    {
        $ins1 = DispositionInstruction::query()->orderBy('urutan')->firstOrFail();
        $ins2 = DispositionInstruction::query()->orderBy('urutan')->skip(1)->firstOrFail();

        $action = new TransferLetter;

        $first = $action->handle(
            suratId: $this->letter->id,
            aktor: $this->ppidUser,
            jabatanAktor: $this->ppidPos,
            jabatanPenerima: $this->deanPos,
            expectedVersion: 1,
            idempotencyKey: 'tx-send-1',
            instruksiIds: [$ins1->id, $ins2->id, $ins1->id],
            catatan: 'Mohon disposisi',
        );

        $this->assertFalse($first['replay']);
        $this->assertSame(2, $first['versi']);
        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $this->letter->id)->terbuka()->count());

        $open = LetterTransfer::query()->where('surat_id', $this->letter->id)->terbuka()->firstOrFail();
        $this->assertSame($this->deanPos->id, $open->penerima_jabatan_id);
        $this->assertSame(2, $open->instruksi()->count());

        // Exact replay returns recorded result with zero extra transfer rows.
        $replay = $action->handle(
            suratId: $this->letter->id,
            aktor: $this->ppidUser,
            jabatanAktor: $this->ppidPos,
            jabatanPenerima: $this->deanPos,
            expectedVersion: 1,
            idempotencyKey: 'tx-send-1',
            instruksiIds: [$ins2->id, $ins1->id],
            catatan: 'Mohon disposisi',
        );

        $this->assertTrue($replay['replay']);
        $this->assertSame($first['perpindahan_id'], $replay['perpindahan_id']);
        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $this->letter->id)->count());

        // Mutated payload under same key throws 409.
        $mutated = false;
        try {
            $action->handle(
                suratId: $this->letter->id,
                aktor: $this->ppidUser,
                jabatanAktor: $this->ppidPos,
                jabatanPenerima: $this->wd1Pos,
                expectedVersion: 1,
                idempotencyKey: 'tx-send-1',
                instruksiIds: [$ins1->id],
                catatan: 'Berubah tujuan',
            );
        } catch (VersionConflictException $e) {
            $mutated = $e->getCode() === 409;
        }
        $this->assertTrue($mutated, 'Expected mutated replay to throw 409.');

        // Non-holder (WD1) cannot forward letter currently held by Dekan.
        $nonHolder = false;
        try {
            $action->handle(
                suratId: $this->letter->id,
                aktor: $this->wd1User,
                jabatanAktor: $this->wd1Pos,
                jabatanPenerima: $this->ppidPos,
                expectedVersion: 2,
                idempotencyKey: 'tx-unauthorized',
            );
        } catch (DomainException) {
            $nonHolder = true;
        }
        $this->assertTrue($nonHolder, 'Expected non-holder transfer to be rejected.');
    }

    public function test_u08_fault_after_closing_old_transfer_rolls_back_completely(): void
    {
        $initial = LetterTransfer::create([
            'surat_id' => $this->letter->id,
            'penerima_jabatan_id' => $this->ppidPos->id,
            'diterima_pada' => now('UTC')->subMinute(),
        ]);

        // Inject failure right after closing the old holder and before inserting successor.
        Event::listen('eloquent.creating: '.LetterTransfer::class, function (): void {
            throw new RuntimeException('Simulated mid-transaction failure');
        });

        $failed = false;
        try {
            (new TransferLetter)->handle(
                suratId: $this->letter->id,
                aktor: $this->ppidUser,
                jabatanAktor: $this->ppidPos,
                jabatanPenerima: $this->deanPos,
                expectedVersion: 1,
                idempotencyKey: 'tx-fault-1',
            );
        } catch (RuntimeException) {
            $failed = true;
        } finally {
            Event::forget('eloquent.creating: '.LetterTransfer::class);
        }

        $this->assertTrue($failed);
        // Prior holder must remain OPEN (never zero holder) and letter version unchanged.
        $this->assertNull($initial->fresh()->keluar_pada);
        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $this->letter->id)->terbuka()->count());
        $this->assertSame(1, $this->letter->fresh()->versi);
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createHolder(string $nama, string $jenis, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $this->ft->id, 'nama' => $nama, 'jenis_jabatan' => $jenis, 'aktif' => true]);
        $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
        $user = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        return [$pos, $user];
    }
}
