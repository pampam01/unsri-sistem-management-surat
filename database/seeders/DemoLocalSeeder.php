<?php

namespace Database\Seeders;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoLocalSeeder extends Seeder
{
    /**
     * Synthetic local-only seed data for manual browser inspection.
     * Never run in production.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoLocalSeeder dilewati di luar environment local/testing.');

            return;
        }

        $this->call(MasterDataSeeder::class);

        $ft = Unit::firstOrCreate(
            ['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT'],
            ['nama' => 'Fakultas Teknik', 'aktif' => true],
        );

        $ppidPos = Position::firstOrCreate(
            ['unit_id' => $ft->id, 'nama' => 'PPID FT 1'],
            ['kode' => 'P-01', 'jenis_jabatan' => 'ppid', 'aktif' => true],
        );
        $deanPos = Position::firstOrCreate(
            ['unit_id' => $ft->id, 'nama' => 'Dekan FT'],
            ['kode' => 'P-02', 'jenis_jabatan' => 'dean', 'aktif' => true],
        );

        $permReg = Permission::firstOrCreate(
            ['kode' => 'letter.register'],
            ['nama' => 'Registrasi surat masuk'],
        );
        $permTransfer = Permission::firstOrCreate(
            ['kode' => 'letter.transfer'],
            ['nama' => 'Teruskan surat'],
        );

        $ppidRole = Role::firstOrCreate(['kode' => 'ppid'], ['nama' => 'PPID', 'admin_sistem' => false]);
        $ppidRole->izin()->syncWithoutDetaching([$permReg->id, $permTransfer->id]);

        $deanRole = Role::firstOrCreate(['kode' => 'dean'], ['nama' => 'Dekan', 'admin_sistem' => false]);
        $deanRole->izin()->syncWithoutDetaching([$permTransfer->id]);

        $ppidUser = $this->upsertUserWithPosition('ppid_ft', 'Petugas PPID FT (Demo)', $ppidPos, $ppidRole);
        $deanUser = $this->upsertUserWithPosition('dekan_ft', 'Dekan FT (Demo)', $deanPos, $deanRole);

        // Seed two sample letters only if surat table is still empty.
        if (Letter::query()->count() > 0) {
            return;
        }

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $penting = LetterProperty::query()->where('kode', 'penting')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $register = new RegisterFacultyArchive;
        $transfer = new TransferLetter;

        $surat1 = Letter::create([
            'fakultas_asal_id' => $ft->id,
            'tujuan_awal_jabatan_id' => $deanPos->id,
            'pemegang_pra_registrasi_jabatan_id' => $ppidPos->id,
            'sifat_id' => $penting->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Dinas Pendidikan Provinsi (Demo)',
            'instansi_pengirim' => 'Contoh Instansi Eksternal',
            'nomor_asal' => '0102/DISDIK/2026',
            'tanggal_surat' => '2026-12-20',
            'diajukan_pada' => now('UTC')->subDays(2),
            'perihal' => 'Undangan Koordinasi Kurikulum (Data Demo)',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg1 = $register->handle($surat1->id, $ppidUser, $ppidPos, 1, 'demo-reg-1', [], '2026');
        $transfer->handle($surat1->id, $ppidUser, $ppidPos, $deanPos, $reg1['versi'], 'demo-hop-1', [], 'Mohon arahan Dekan.');

        $surat2 = Letter::create([
            'fakultas_asal_id' => $ft->id,
            'tujuan_awal_jabatan_id' => $ppidPos->id,
            'pemegang_pra_registrasi_jabatan_id' => $ppidPos->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'internal_fakultas',
            'nama_pengirim' => 'Bagian Umum FT (Demo)',
            'nomor_asal' => '0015/UMUM.FT/2026',
            'tanggal_surat' => '2026-12-25',
            'diajukan_pada' => now('UTC')->subHours(6),
            'perihal' => 'Permohonan Informasi Jadwal Ruangan (Data Demo)',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg2 = $register->handle($surat2->id, $ppidUser, $ppidPos, 1, 'demo-reg-2', [], '2026');
        $transfer->handle($surat2->id, $ppidUser, $ppidPos, $ppidPos, $reg2['versi'], 'demo-hop-2', [], 'Menunggu tindak lanjut PPID.');

        $this->command?->info("Akun demo siap: ppid_ft / password123 dan dekan_ft / password123");
    }

    private function upsertUserWithPosition(string $username, string $fullName, Position $position, Role $role): User
    {
        $employee = Employee::firstOrCreate(
            ['nama_lengkap' => $fullName],
            ['aktif' => true],
        );

        $user = User::updateOrCreate(
            ['username' => $username],
            [
                'pegawai_id' => $employee->id,
                'name' => $fullName,
                'email' => $username.'@example.test',
                'password' => 'password123',
                'aktif' => true,
                'jabatan_aktif_id' => $position->id,
            ],
        );

        Assignment::firstOrCreate(
            [
                'pegawai_id' => $employee->id,
                'jabatan_id' => $position->id,
                'peran_id' => $role->id,
            ],
            [
                'utama' => true,
                'mulai_pada' => now('UTC')->subMonth(),
            ],
        );

        return $user;
    }
}
