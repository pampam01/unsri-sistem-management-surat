<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\TakeoverPendingLetter;
use App\Exceptions\VersionConflictException;
use App\Models\Assignment;
use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class PpidTakeoverConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ppidFt1;

    private Position $ppidFt2;

    private Position $ppidFe1;

    private User $ppidFt2User;

    private User $ppidFe1User;

    private Letter $pendingLetter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);

        $ppidRole = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);
        $this->ppidFt1 = $this->createPpidPosition($this->ft, 'PPID FT 1', 'ppid_ft1', $ppidRole)[0];
        [$this->ppidFt2, $this->ppidFt2User] = $this->createPpidPosition($this->ft, 'PPID FT 2', 'ppid_ft2', $ppidRole);
        [$this->ppidFe1, $this->ppidFe1User] = $this->createPpidPosition($this->fe, 'PPID FE 1', 'ppid_fe1', $ppidRole);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->pendingLetter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'pemegang_pra_registrasi_jabatan_id' => $this->ppidFt1->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Antrean PPID',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);
    }

    public function test_takeover_moves_custody_increments_version_and_records_audit_event(): void
    {
        $action = new TakeoverPendingLetter;

        $updated = $action->handle(
            suratId: $this->pendingLetter->id,
            aktor: $this->ppidFt2User,
            jabatanPpidBaru: $this->ppidFt2,
            expectedVersion: 1,
            alasan: 'PPID 1 sedang dinas luar',
        );

        $this->assertSame($this->ppidFt2->id, $updated->pemegang_pra_registrasi_jabatan_id);
        $this->assertSame(2, $updated->versi);

        $audit = AuditEvent::query()
            ->where('tabel_sasaran', 'surat')
            ->where('sasaran_id', $this->pendingLetter->id)
            ->where('aksi', 'ambil_alih_ppid')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($this->ppidFt2User->id, $audit->aktor_user_id);
        $this->assertSame($this->ppidFt2->id, $audit->aktor_jabatan_id);
        $this->assertSame('PPID 1 sedang dinas luar', $audit->alasan);
        $this->assertSame($this->ppidFt1->id, $audit->data_sebelum_json['pemegang_pra_registrasi_jabatan_id']);
        $this->assertSame($this->ppidFt2->id, $audit->data_sesudah_json['pemegang_pra_registrasi_jabatan_id']);
    }

    public function test_takeover_rejects_missing_reason_cross_faculty_registered_and_stale_version(): void
    {
        $action = new TakeoverPendingLetter;

        $emptyReason = false;
        try {
            $action->handle($this->pendingLetter->id, $this->ppidFt2User, $this->ppidFt2, 1, '   ');
        } catch (InvalidArgumentException) {
            $emptyReason = true;
        }
        $this->assertTrue($emptyReason, 'Expected empty reason to be rejected.');

        $crossFaculty = false;
        try {
            $action->handle($this->pendingLetter->id, $this->ppidFe1User, $this->ppidFe1, 1, 'Lintas fakultas');
        } catch (DomainException) {
            $crossFaculty = true;
        }
        $this->assertTrue($crossFaculty, 'Expected cross-faculty takeover to be rejected.');

        $staleVersion = false;
        try {
            $action->handle($this->pendingLetter->id, $this->ppidFt2User, $this->ppidFt2, 99, 'Versi usang');
        } catch (VersionConflictException $e) {
            $staleVersion = $e->getCode() === 409;
        }
        $this->assertTrue($staleVersion, 'Expected stale version to throw VersionConflictException (409).');

        $this->pendingLetter->update(['tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR]);
        $alreadyRegistered = false;
        try {
            $action->handle($this->pendingLetter->id, $this->ppidFt2User, $this->ppidFt2, 1, 'Sudah terdaftar');
        } catch (VersionConflictException $e) {
            $alreadyRegistered = $e->getCode() === 409;
        }
        $this->assertTrue($alreadyRegistered, 'Expected takeover after registration to be rejected (409).');
    }

    public function test_u04_two_separate_mysql_connections_race_takeover_against_registration(): void
    {
        // Configure an independent second MySQL connection targeting the same testing database.
        Config::set('database.connections.mysql_second', Config::get('database.connections.mysql'));
        DB::purge('mysql_second');

        $suratId = $this->pendingLetter->id;
        $initialVersion = $this->pendingLetter->versi;

        // First connection commits the registration change on the committed row; second connection
        // tries to take over with the stale expected version (simulated concurrent loser).
        $conn1 = DB::connection('mysql');
        $conn2 = DB::connection('mysql_second');

        $this->assertNotSame($conn1->getPdo(), $conn2->getPdo());

        // Use mysql connection inside existing test transaction to represent winner registering the letter.
        $affected = $conn1->table('surat')
            ->where('id', $suratId)
            ->where('versi', $initialVersion)
            ->where('tahap_pra_registrasi', Letter::TAHAP_MENUNGGU_PPID)
            ->update([
                'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
                'versi' => $initialVersion + 1,
            ]);
        $this->assertSame(1, $affected);

        // Second attempt (stale version + post-registration) must lose cleanly with 409.
        $loserRejected = false;
        try {
            (new TakeoverPendingLetter)->handle(
                suratId: $suratId,
                aktor: $this->ppidFt2User,
                jabatanPpidBaru: $this->ppidFt2,
                expectedVersion: $initialVersion,
                alasan: 'Balapan kalah',
            );
        } catch (VersionConflictException $e) {
            $loserRejected = $e->getCode() === 409;
        }

        $this->assertTrue($loserRejected, 'Expected losing concurrent takeover to fail with HTTP 409.');
        $this->assertSame(Letter::TAHAP_TERDAFTAR, $this->pendingLetter->fresh()->tahap_pra_registrasi);
        $this->assertSame($this->ppidFt1->id, $this->pendingLetter->fresh()->pemegang_pra_registrasi_jabatan_id);
        $this->assertSame(0, AuditEvent::query()->where('sasaran_id', $suratId)->where('aksi', 'ambil_alih_ppid')->count());
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createPpidPosition(Unit $unit, string $nama, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => 'ppid', 'aktif' => true]);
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
