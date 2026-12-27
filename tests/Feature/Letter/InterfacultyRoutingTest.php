<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\FacultyRegistration;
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
use Tests\TestCase;

class InterfacultyRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_u05_ft_to_fe_requires_fe_ppid_then_returns_directly_to_ft_with_one_global_id(): void
    {
        $this->seed(MasterDataSeeder::class);

        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);

        [$ppidFt, $ppidFtUser] = $this->createHolder($ft, 'PPID FT 1', 'ppid', 'ppid_ft_13', $role);
        [$deanFt, $deanFtUser] = $this->createHolder($ft, 'Dekan FT', 'dean', 'dean_ft_13', $role);
        [$ppidFe, $ppidFeUser] = $this->createHolder($fe, 'PPID FE 1', 'ppid', 'ppid_fe_13', $role);
        [$deanFe, $deanFeUser] = $this->createHolder($fe, 'Dekan FE', 'dean', 'dean_fe_13', $role);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $letter = Letter::create([
            'fakultas_asal_id' => $ft->id,
            'tujuan_awal_jabatan_id' => $deanFt->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'internal_fakultas',
            'nama_pengirim' => 'Dekan FT',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Koordinasi FT ke FE',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $register = new RegisterFacultyArchive;
        $transfer = new TransferLetter;

        // 1. Register in FT.
        $ftReg = $register->handle($letter->id, $ppidFtUser, $ppidFt, 1, 'reg-ft', [], '2026');
        $this->assertSame('0001/ARS.FT/2026', $ftReg['nomor_arsip']);

        // 2. Skipping FE PPID directly to Dekan FE must be rejected.
        $skippedPpid = false;
        try {
            $transfer->handle($letter->id, $ppidFtUser, $ppidFt, $deanFe, $ftReg['versi'], 'skip-fe-ppid');
        } catch (DomainException) {
            $skippedPpid = true;
        }
        $this->assertTrue($skippedPpid, 'Expected first FT -> FE hop directly to Dekan FE to be rejected.');

        // 3. Forward FT PPID -> FE PPID (allowed).
        $hop1 = $transfer->handle($letter->id, $ppidFtUser, $ppidFt, $ppidFe, $ftReg['versi'], 'ft-to-fe-ppid');

        // 4. FE PPID registers second local archive on the SAME global letter ID.
        $feReg = $register->handle($letter->id, $ppidFeUser, $ppidFe, $hop1['versi'], 'reg-fe', [], '2026');
        $this->assertSame('0001/ARS.FE/2026', $feReg['nomor_arsip']);
        $this->assertSame($letter->id, $feReg['surat_id']);

        // 5. FE PPID -> Dekan FE (direct inside registered FE).
        $hop2 = $transfer->handle($letter->id, $ppidFeUser, $ppidFe, $deanFe, $feReg['versi'], 'fe-ppid-to-dean');

        // 6. Dekan FE -> Dekan FT directly (FT already registered, no re-registration).
        $hop3 = $transfer->handle($letter->id, $deanFeUser, $deanFe, $deanFt, $hop2['versi'], 'fe-to-ft-direct');

        $this->assertSame(2, FacultyRegistration::query()->where('surat_id', $letter->id)->count());
        $this->assertSame(3, LetterTransfer::query()->where('surat_id', $letter->id)->count());
        $this->assertSame($deanFt->id, $letter->fresh()->tujuan_awal_jabatan_id);
        $this->assertSame($deanFt->id, LetterTransfer::query()->whereKey($hop3['perpindahan_id'])->firstOrFail()->penerima_jabatan_id);
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createHolder(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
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
