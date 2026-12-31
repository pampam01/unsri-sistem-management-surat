<?php

namespace Database\Seeders;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\OutgoingLetter;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoLocalSeeder extends Seeder
{
    /**
     * Synthetic local-only seed data for manual browser inspection of every role & menu.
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
        $ti = Unit::firstOrCreate(
            ['jenis' => Unit::JENIS_PRODI, 'kode' => 'TI'],
            ['induk_id' => $ft->id, 'nama' => 'Teknik Informatika', 'aktif' => true],
        );
        $fe = Unit::firstOrCreate(
            ['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE'],
            ['nama' => 'Fakultas Ekonomi', 'aktif' => true],
        );

        // Positions
        $ppidFtPos = Position::firstOrCreate(['unit_id' => $ft->id, 'nama' => 'PPID FT 1'], ['kode' => 'P-01', 'jenis_jabatan' => 'ppid', 'aktif' => true]);
        $deanFtPos = Position::firstOrCreate(['unit_id' => $ft->id, 'nama' => 'Dekan FT'], ['kode' => 'P-02', 'jenis_jabatan' => 'dean', 'aktif' => true]);
        $wd1FtPos = Position::firstOrCreate(['unit_id' => $ft->id, 'nama' => 'Wakil Dekan 1 FT'], ['kode' => 'P-03', 'jenis_jabatan' => 'vice_dean', 'aktif' => true]);
        $konseptorPos = Position::firstOrCreate(['unit_id' => $ft->id, 'nama' => 'Staf Konseptor FT'], ['kode' => 'P-04', 'jenis_jabatan' => 'staff', 'aktif' => true]);
        $kasubagPos = Position::firstOrCreate(['unit_id' => $ft->id, 'nama' => 'Kasubag FT'], ['kode' => 'P-05', 'jenis_jabatan' => 'supervisor', 'aktif' => true]);
        $adminPos = Position::firstOrCreate(['unit_id' => $ft->id, 'nama' => 'Super Admin Sistem'], ['kode' => 'ADM-01', 'jenis_jabatan' => 'admin', 'aktif' => true]);
        $operatorTiPos = Position::firstOrCreate(['unit_id' => $ti->id, 'nama' => 'Operator Prodi TI'], ['kode' => 'OP-TI', 'jenis_jabatan' => 'operator', 'aktif' => true]);
        $kaprodiTiPos = Position::firstOrCreate(['unit_id' => $ti->id, 'nama' => 'Kaprodi TI'], ['kode' => 'KP-TI', 'jenis_jabatan' => 'head_of_program', 'aktif' => true]);
        $ppidFePos = Position::firstOrCreate(['unit_id' => $fe->id, 'nama' => 'PPID FE 1'], ['kode' => 'P-FE-01', 'jenis_jabatan' => 'ppid', 'aktif' => true]);

        // Permissions
        $permAdmin = Permission::firstOrCreate(['kode' => 'admin.global.manage'], ['nama' => 'Kelola sistem global']);
        $permReg = Permission::firstOrCreate(['kode' => 'letter.register'], ['nama' => 'Registrasi surat masuk']);
        $permTransfer = Permission::firstOrCreate(['kode' => 'letter.transfer'], ['nama' => 'Teruskan surat']);
        $permDraft = Permission::firstOrCreate(['kode' => 'reply.draft'], ['nama' => 'Unggah konsep balasan']);
        $permInitial = Permission::firstOrCreate(['kode' => 'reply.initial'], ['nama' => 'Unggah paraf balasan']);
        $permSign = Permission::firstOrCreate(['kode' => 'letter.sign'], ['nama' => 'Unggah balasan final/TTD']);

        // Roles (per Spec U01: Super Admin does NOT get letter.sign automatically; letter.transfer is checked by default and toggleable via Peran -> Atur Izin)
        $adminRole = Role::firstOrCreate(['kode' => 'super_admin'], ['nama' => 'Super Administrator', 'admin_sistem' => true]);
        $adminRole->izin()->sync([$permAdmin->id, $permTransfer->id]);

        $ppidRole = Role::firstOrCreate(['kode' => 'ppid'], ['nama' => 'PPID', 'admin_sistem' => false]);
        $ppidRole->izin()->syncWithoutDetaching([$permReg->id, $permTransfer->id]);

        $deanRole = Role::firstOrCreate(['kode' => 'dean'], ['nama' => 'Dekan', 'admin_sistem' => false]);
        $deanRole->izin()->syncWithoutDetaching([$permTransfer->id, $permSign->id]);

        $wdRole = Role::firstOrCreate(['kode' => 'vice_dean'], ['nama' => 'Wakil Dekan', 'admin_sistem' => false]);
        $wdRole->izin()->syncWithoutDetaching([$permTransfer->id, $permInitial->id]);

        $drafterRole = Role::firstOrCreate(['kode' => 'drafter'], ['nama' => 'Konseptor', 'admin_sistem' => false]);
        $drafterRole->izin()->syncWithoutDetaching([$permDraft->id, $permTransfer->id]);

        $verifierRole = Role::firstOrCreate(['kode' => 'verifier'], ['nama' => 'Kasubag Pemeriksa', 'admin_sistem' => false]);
        $verifierRole->izin()->syncWithoutDetaching([$permInitial->id, $permTransfer->id]);

        $operatorRole = Role::firstOrCreate(['kode' => 'operator'], ['nama' => 'Operator Prodi', 'admin_sistem' => false]);
        $operatorRole->izin()->syncWithoutDetaching([$permTransfer->id]);

        $kaprodiRole = Role::firstOrCreate(['kode' => 'head_of_program'], ['nama' => 'Kaprodi', 'admin_sistem' => false]);
        $kaprodiRole->izin()->syncWithoutDetaching([$permTransfer->id, $permDraft->id]);

        // Accounts (all password: password123)
        $this->upsertUserWithPosition('admin_demo', 'Super Admin (Demo)', $adminPos, $adminRole);
        $ppidFtUser = $this->upsertUserWithPosition('ppid_ft', 'Petugas PPID FT (Demo)', $ppidFtPos, $ppidRole);
        $this->upsertUserWithPosition('dekan_ft', 'Dekan FT (Demo)', $deanFtPos, $deanRole);
        $this->upsertUserWithPosition('wd1_ft', 'Wakil Dekan 1 FT (Demo)', $wd1FtPos, $wdRole);
        $this->upsertUserWithPosition('konseptor_ft', 'Staf Konseptor FT (Demo)', $konseptorPos, $drafterRole);
        $this->upsertUserWithPosition('kasubag_ft', 'Kasubag Pemeriksa FT (Demo)', $kasubagPos, $verifierRole);
        $this->upsertUserWithPosition('operator_ti', 'Operator Prodi TI (Demo)', $operatorTiPos, $operatorRole);
        $this->upsertUserWithPosition('kaprodi_ti', 'Kaprodi TI (Demo)', $kaprodiTiPos, $kaprodiRole);
        $ppidFeUser = $this->upsertUserWithPosition('ppid_fe', 'Petugas PPID FE (Demo)', $ppidFePos, $ppidRole);

        // Seed sample letters only if surat table is still empty.
        if (Letter::query()->count() === 0) {
            $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
            $penting = LetterProperty::query()->where('kode', 'penting')->firstOrFail();
            $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

            $register = new RegisterFacultyArchive;
            $transfer = new TransferLetter;

            $surat1 = Letter::create([
                'fakultas_asal_id' => $ft->id,
                'tujuan_awal_jabatan_id' => $deanFtPos->id,
                'pemegang_pra_registrasi_jabatan_id' => $ppidFtPos->id,
                'sifat_id' => $penting->id,
                'status_id' => $inProgress->id,
                'kategori_pengirim' => 'eksternal',
                'nama_pengirim' => 'Dinas Pendidikan Provinsi (Demo)',
                'instansi_pengirim' => 'Contoh Instansi Eksternal',
                'nomor_asal' => '0102/DISDIK/2026',
                'tanggal_surat' => '2026-12-20',
                'diajukan_pada' => now('UTC')->subDays(2),
                'perihal' => 'Undangan Koordinasi Kurikulum (Data Demo)',
                'butuh_balasan' => true,
                'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
                'versi' => 1,
            ]);
            $reg1 = $register->handle($surat1->id, $ppidFtUser, $ppidFtPos, 1, 'demo-reg-1', [], '2026');
            $transfer->handle($surat1->id, $ppidFtUser, $ppidFtPos, $deanFtPos, $reg1['versi'], 'demo-hop-1', [], 'Mohon arahan Dekan.');

            $surat2 = Letter::create([
                'fakultas_asal_id' => $ft->id,
                'tujuan_awal_jabatan_id' => $ppidFtPos->id,
                'pemegang_pra_registrasi_jabatan_id' => $ppidFtPos->id,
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
            $reg2 = $register->handle($surat2->id, $ppidFtUser, $ppidFtPos, 1, 'demo-reg-2', [], '2026');
            $transfer->handle($surat2->id, $ppidFtUser, $ppidFtPos, $ppidFtPos, $reg2['versi'], 'demo-hop-2', [], 'Menunggu tindak lanjut PPID.');

            $surat3 = Letter::create([
                'fakultas_asal_id' => $ft->id,
                'tujuan_awal_jabatan_id' => $konseptorPos->id,
                'pemegang_pra_registrasi_jabatan_id' => $ppidFtPos->id,
                'sifat_id' => $biasa->id,
                'status_id' => $inProgress->id,
                'kategori_pengirim' => 'internal_prodi',
                'nama_pengirim' => 'Prodi Teknik Informatika (Demo)',
                'nomor_asal' => '0033/TI.FT/2026',
                'tanggal_surat' => '2026-12-28',
                'diajukan_pada' => now('UTC')->subHours(4),
                'perihal' => 'Usulan Konsep Balasan Kerja Sama (Data Demo)',
                'butuh_balasan' => true,
                'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
                'versi' => 1,
            ]);
            $reg3 = $register->handle($surat3->id, $ppidFtUser, $ppidFtPos, 1, 'demo-reg-3', [], '2026');
            $transfer->handle($surat3->id, $ppidFtUser, $ppidFtPos, $konseptorPos, $reg3['versi'], 'demo-hop-3', [], 'Silakan susun konsep DOCX lalu paraf dan final.');

            $suratFe = Letter::create([
                'fakultas_asal_id' => $fe->id,
                'tujuan_awal_jabatan_id' => $ppidFePos->id,
                'pemegang_pra_registrasi_jabatan_id' => $ppidFePos->id,
                'sifat_id' => $biasa->id,
                'status_id' => $inProgress->id,
                'kategori_pengirim' => 'eksternal',
                'nama_pengirim' => 'Bank Mitra FE (Demo)',
                'nomor_asal' => '0009/FE/2026',
                'tanggal_surat' => '2026-12-26',
                'diajukan_pada' => now('UTC')->subDay(),
                'perihal' => 'Surat Khusus Fakultas Ekonomi (Uji Isolasi)',
                'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
                'versi' => 1,
            ]);
            $regFe = $register->handle($suratFe->id, $ppidFeUser, $ppidFePos, 1, 'demo-reg-fe-1', [], '2026');
            $transfer->handle($suratFe->id, $ppidFeUser, $ppidFePos, $ppidFePos, $regFe['versi'], 'demo-hop-fe-1', [], 'Hanya terlihat di FE.');
        }

        if (OutgoingLetter::query()->count() === 0) {
            OutgoingLetter::create([
                'fakultas_id' => $ft->id,
                'jenis_register' => 'sk_dekan',
                'nomor_urut' => 1,
                'kode' => 'SK',
                'nomor_surat' => '0001/UN9.FT/SK/2026',
                'tanggal_keluar' => '2026-12-29',
                'tentang' => 'SK Panitia Uji Sistem Persuratan (Data Demo)',
            ]);
        }

        $this->command?->info('9 akun demo lokal siap (password: password123).');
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
