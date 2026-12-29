<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\CompleteLetter;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\ReopenLetter;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\StatusHistory;
use App\Models\Unit;
use App\Models\User;
use App\Support\LetterTiming;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReopenLetterTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $ppidPos;

    private Position $adminPos;

    private User $ppidUser;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $staffRole = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);
        $adminRole = Role::create(['kode' => 'super_admin', 'nama' => 'Super Administrator', 'admin_sistem' => true]);
        $permAdmin = Permission::create(['kode' => 'admin.global.manage', 'nama' => 'Kelola sistem global']);
        $adminRole->izin()->attach($permAdmin->id);

        [$this->ppidPos, $this->ppidUser] = $this->createActor($this->ft, 'PPID FT', 'ppid', 'ppid_t24', $staffRole);
        [$this->adminPos, $this->adminUser] = $this->createActor($this->ft, 'Admin Global', 'admin', 'admin_t24', $adminRole);
    }

    public function test_u13_u18_only_super_admin_reopens_revokes_public_flag_and_excludes_completed_pause(): void
    {
        Carbon::setTestNow('2026-12-27 01:00:00');

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pemohon T24',
            'diajukan_pada' => now('UTC'), // 01:00 UTC
            'perihal' => 'Surat Uji Buka Kembali',
            'butuh_balasan' => false,
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = (new RegisterFacultyArchive)->handle($letter->id, $this->ppidUser, $this->ppidPos, 1, 'reg-t24', [], '2026');

        // Mark an old final version as aktif_publik = true to verify reopen revokes it.
        $doc = Document::create(['surat_id' => $letter->id, 'jenis' => Document::JENIS_FINAL, 'judul' => 'Final Lama']);
        $oldFinal = DocumentVersion::create([
            'dokumen_id' => $doc->id,
            'nomor_versi' => 1,
            'disk' => 'local',
            'path_privat' => 'esurat/old/final-v1.pdf',
            'nama_asli' => 'final-v1.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 2048,
            'sha256' => hash('sha256', 'final-v1'),
            'status_pindai' => 'bersih',
            'diunggah_pada' => now('UTC'),
            'aktif_publik' => true,
        ]);

        // Complete at 03:00 UTC -> active duration = 2 hours (7200s).
        Carbon::setTestNow('2026-12-27 03:00:00');
        $completed = (new CompleteLetter)->handle($letter->id, $this->ppidUser, $this->ppidPos, $reg['versi'], 'done-t24-1', 'Selesai siklus 1.');

        $reopen = new ReopenLetter;

        // Non-Super Admin must be rejected.
        $denied = false;
        try {
            $reopen->handle($letter->id, $this->ppidUser, $completed['versi'], 'reopen-deny', 'Coba buka sendiri', null, $this->ppidPos);
        } catch (AuthorizationException) {
            $denied = true;
        }
        $this->assertTrue($denied);

        // Missing reason must be rejected.
        $missingReason = false;
        try {
            $reopen->handle($letter->id, $this->adminUser, $completed['versi'], 'reopen-empty', '   ', null, $this->adminPos);
        } catch (DomainException) {
            $missingReason = true;
        }
        $this->assertTrue($missingReason);

        // Reopen at 07:00 UTC -> completed pause = 4 hours (14400s).
        Carbon::setTestNow('2026-12-27 07:00:00');
        $reopened = $reopen->handle(
            suratId: $letter->id,
            aktor: $this->adminUser,
            expectedVersion: $completed['versi'],
            idempotencyKey: 'reopen-ok-1',
            alasan: 'Perlu koreksi data balasan.',
            jabatanAktor: $this->adminPos,
        );

        $this->assertSame(1, $reopened['siklus']);
        $this->assertSame(14400, $reopened['jeda_ditambahkan_detik']);
        $this->assertSame(14400, $reopened['total_jeda_detik']);
        $this->assertSame($this->ppidPos->id, $reopened['pemegang_jabatan_id']);

        // Old public result flag is revoked while the version record remains intact.
        $oldFinal->refresh();
        $this->assertFalse($oldFinal->aktif_publik);
        $this->assertDatabaseHas('versi_dokumen', ['id' => $oldFinal->id]);

        // Status history recorded and open transfer restored to previous holder.
        $this->assertSame(1, StatusHistory::query()->where('surat_id', $letter->id)->count());
        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $letter->id)->whereNull('keluar_pada')->count());

        // Advance to 08:00 UTC -> wall clock 7h, minus 4h pause = 3h (10800s) active time!
        Carbon::setTestNow('2026-12-27 08:00:00');
        $freshLetter = $letter->fresh();
        $this->assertNull($freshLetter->selesai_pada);
        $this->assertSame(10800, LetterTiming::umurGlobalDetik($freshLetter, now('UTC')));

        // Re-completion works cleanly on the reopened cycle.
        $recompleted = (new CompleteLetter)->handle($letter->id, $this->ppidUser, $this->ppidPos, $freshLetter->versi, 'done-t24-2', 'Selesai siklus 2.');
        $this->assertSame('completed', $recompleted['status_kode']);

        Carbon::setTestNow();
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createActor(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => $jenis, 'aktif' => true]);
        $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
        $user = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
            'jabatan_aktif_id' => $pos->id,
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
