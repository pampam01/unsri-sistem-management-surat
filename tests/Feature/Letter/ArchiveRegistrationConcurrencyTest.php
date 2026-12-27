<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\CorrectLetterMetadata;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Exceptions\VersionConflictException;
use App\Models\Assignment;
use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\NumberAllocation;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveRegistrationConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $ppidPos;

    private User $ppidUser;

    private LetterProperty $biasa;

    private LetterStatus $inProgress;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->ppidPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'PPID FT 1', 'jenis_jabatan' => 'ppid', 'aktif' => true]);

        $ppidRole = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);
        $emp = Employee::create(['nama_lengkap' => 'PPID FT 1', 'aktif' => true]);
        $this->ppidUser = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => 'ppid_t11',
            'email' => 'ppid.t11@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $this->ppidPos->id,
            'peran_id' => $ppidRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        $this->biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $this->inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();
    }

    public function test_u04_twenty_sequential_distinct_registrations_receive_unique_numbers_and_replay_is_idempotent(): void
    {
        $action = new RegisterFacultyArchive;
        $allocated = [];

        for ($i = 1; $i <= 20; $i++) {
            $surat = $this->createPendingLetter("Surat Uji #{$i}", '2026-12-01');
            $res = $action->handle(
                suratId: $surat->id,
                aktor: $this->ppidUser,
                jabatanPpid: $this->ppidPos,
                expectedVersion: 1,
                idempotencyKey: "req-t11-{$i}",
                metadata: ['tanggal_surat' => '2026-12-01'],
                periode: '2026',
            );

            $this->assertFalse($res['replay']);
            $allocated[] = $res['nomor_arsip'];
        }

        $this->assertCount(20, array_unique($allocated));
        $this->assertSame('0001/ARS.FT/2026', $allocated[0]);
        $this->assertSame('0020/ARS.FT/2026', $allocated[19]);
        $this->assertSame(20, NumberAllocation::query()->count());
        $this->assertSame(20, FacultyRegistration::query()->count());

        // Replay request #1 with exact same key & payload returns original number without allocating #21.
        $firstSurat = Letter::query()->where('perihal', 'Surat Uji #1')->firstOrFail();
        $replay = $action->handle(
            suratId: $firstSurat->id,
            aktor: $this->ppidUser,
            jabatanPpid: $this->ppidPos,
            expectedVersion: 1,
            idempotencyKey: 'req-t11-1',
            metadata: ['tanggal_surat' => '2026-12-01'],
            periode: '2026',
        );

        $this->assertTrue($replay['replay']);
        $this->assertSame('0001/ARS.FT/2026', $replay['nomor_arsip']);
        $this->assertSame(20, NumberAllocation::query()->count());

        // Same idempotency key with mutated payload must return 409 conflict.
        $conflict = false;
        try {
            $action->handle(
                suratId: $firstSurat->id,
                aktor: $this->ppidUser,
                jabatanPpid: $this->ppidPos,
                expectedVersion: 1,
                idempotencyKey: 'req-t11-1',
                metadata: ['tanggal_surat' => '2026-12-02'],
                periode: '2026',
            );
        } catch (VersionConflictException $e) {
            $conflict = $e->getCode() === 409;
        }
        $this->assertTrue($conflict, 'Expected mutated replay under same key to throw 409.');
    }

    public function test_separates_real_letter_date_from_registration_timestamp_and_audits_correction(): void
    {
        $surat = $this->createPendingLetter('Surat Fisik Lama', '2026-11-15');
        $regAction = new RegisterFacultyArchive;
        $reg = $regAction->handle(
            suratId: $surat->id,
            aktor: $this->ppidUser,
            jabatanPpid: $this->ppidPos,
            expectedVersion: 1,
            idempotencyKey: 'req-date-check',
            metadata: ['tanggal_surat' => '2026-11-15'],
            periode: '2026',
        );

        $surat->refresh();
        $registration = FacultyRegistration::query()->findOrFail($reg['registrasi_id']);

        $this->assertSame('2026-11-15', $surat->tanggal_surat->format('Y-m-d'));
        $this->assertNotNull($registration->terdaftar_pada);
        $this->assertNotSame($surat->tanggal_surat->format('Y-m-d'), $registration->terdaftar_pada->format('Y-m-d'));

        $corrected = (new CorrectLetterMetadata)->handle(
            suratId: $surat->id,
            aktor: $this->ppidUser,
            jabatanPpid: $this->ppidPos,
            expectedVersion: $surat->versi,
            changes: ['perihal' => 'Surat Fisik Lama (Revisi Perihal)', 'tanggal_surat' => '2026-11-16'],
            alasan: 'Salah ketik perihal dan tanggal pada berkas fisik',
        );

        $this->assertSame('Surat Fisik Lama (Revisi Perihal)', $corrected->perihal);
        $this->assertSame('2026-11-16', $corrected->tanggal_surat->format('Y-m-d'));

        $audit = AuditEvent::query()->where('tabel_sasaran', 'surat')->where('sasaran_id', $surat->id)->where('aksi', 'koreksi_metadata')->first();
        $this->assertNotNull($audit);
        $this->assertSame('2026-11-15', $audit->data_sebelum_json['tanggal_surat']);
        $this->assertSame('2026-11-16', $audit->data_sesudah_json['tanggal_surat']);
    }

    private function createPendingLetter(string $perihal, string $tanggalSurat): Letter
    {
        return Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'pemegang_pra_registrasi_jabatan_id' => $this->ppidPos->id,
            'sifat_id' => $this->biasa->id,
            'status_id' => $this->inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Fisik',
            'tanggal_surat' => $tanggalSurat,
            'diajukan_pada' => now('UTC'),
            'perihal' => $perihal,
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);
    }
}
