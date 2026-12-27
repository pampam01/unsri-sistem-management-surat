<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\ReturnLetter;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReturnLetterTest extends TestCase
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

    private int $currentVersion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);

        [$this->ppidPos, $this->ppidUser] = $this->createHolder('PPID FT 1', 'ppid', 'ppid_t14', $role);
        [$this->deanPos, $this->deanUser] = $this->createHolder('Dekan', 'dean', 'dean_t14', $role);
        [$this->wd1Pos, $this->wd1User] = $this->createHolder('Wakil Dekan 1', 'vice_dean', 'wd1_t14', $role);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Salah Kirim',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = (new RegisterFacultyArchive)->handle($this->letter->id, $this->ppidUser, $this->ppidPos, 1, 'reg-t14', [], '2026');
        $hop = (new TransferLetter)->handle($this->letter->id, $this->ppidUser, $this->ppidPos, $this->deanPos, $reg['versi'], 'hop-t14');
        $this->currentVersion = $hop['versi'];
    }

    public function test_u09_return_requires_reason_creates_new_visit_and_preserves_prior_duration(): void
    {
        $action = new ReturnLetter;

        $emptyReason = false;
        try {
            $action->handle($this->letter->id, $this->deanUser, $this->deanPos, $this->currentVersion, 'ret-empty', '   ');
        } catch (InvalidArgumentException) {
            $emptyReason = true;
        }
        $this->assertTrue($emptyReason, 'Expected empty return reason to be rejected.');

        $priorTransfer = LetterTransfer::query()->where('surat_id', $this->letter->id)->firstOrFail();
        $priorReceivedAt = $priorTransfer->diterima_pada->copy();

        $returned = $action->handle(
            suratId: $this->letter->id,
            aktor: $this->deanUser,
            jabatanAktor: $this->deanPos,
            expectedVersion: $this->currentVersion,
            idempotencyKey: 'ret-valid',
            alasan: 'Lampiran kurang lengkap, mohon dicek ulang PPID.',
        );

        $this->assertSame($this->ppidPos->id, $returned['penerima_jabatan_id']);
        $this->assertSame(2, LetterTransfer::query()->where('surat_id', $this->letter->id)->count());
        $this->assertSame('returned', $this->letter->fresh()->status->kode);

        // Prior visit row stayed intact with its original received timestamp and now closed.
        $priorTransfer->refresh();
        $this->assertTrue($priorReceivedAt->equalTo($priorTransfer->diterima_pada));
        $this->assertNotNull($priorTransfer->keluar_pada);
    }

    public function test_u09_inactive_previous_holder_requires_escalation_and_preserves_custody(): void
    {
        // Deactivate previous holder (PPID).
        $this->ppidPos->update(['aktif' => false]);

        $action = new ReturnLetter;

        $missingEscalation = false;
        try {
            $action->handle(
                suratId: $this->letter->id,
                aktor: $this->deanUser,
                jabatanAktor: $this->deanPos,
                expectedVersion: $this->currentVersion,
                idempotencyKey: 'ret-no-esc',
                alasan: 'Salah kirim',
            );
        } catch (DomainException) {
            $missingEscalation = true;
        }
        $this->assertTrue($missingEscalation, 'Expected inactive previous holder without escalation to be rejected.');

        $escalated = $action->handle(
            suratId: $this->letter->id,
            aktor: $this->deanUser,
            jabatanAktor: $this->deanPos,
            expectedVersion: $this->currentVersion,
            idempotencyKey: 'ret-with-esc',
            alasan: 'Salah kirim, diarahkan ke WD1',
            jabatanEskalasi: $this->wd1Pos,
        );

        $this->assertSame($this->wd1Pos->id, $escalated['penerima_jabatan_id']);
        $row = LetterTransfer::query()->findOrFail($escalated['perpindahan_id']);
        $this->assertStringContainsString('Eskalasi pemegang sebelumnya', (string) $row->catatan);
        $this->assertSame(LetterTransfer::AKSI_KEMBALI, $row->jenis_aksi);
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
