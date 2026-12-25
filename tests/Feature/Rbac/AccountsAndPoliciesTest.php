<?php

namespace Tests\Feature\Rbac;

use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AccountsAndPoliciesTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Unit $tiProgram;

    private Permission $adminPerm;

    private Permission $signPerm;

    private Permission $registerPerm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $this->tiProgram = Unit::create([
            'induk_id' => $this->ft->id,
            'jenis' => Unit::JENIS_PRODI,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
        ]);

        $this->adminPerm = Permission::create(['kode' => 'admin.global.manage', 'nama' => 'Kelola sistem global']);
        $this->signPerm = Permission::create(['kode' => 'letter.sign', 'nama' => 'Tanda tangan surat resmi']);
        $this->registerPerm = Permission::create(['kode' => 'letter.register', 'nama' => 'Registrasi surat masuk']);
    }

    public function test_u01_only_super_admin_can_manage_global_system_and_does_not_gain_signing_rights(): void
    {
        $superAdminRole = Role::create(['kode' => 'super_admin', 'nama' => 'Super Administrator', 'admin_sistem' => true]);
        $superAdminRole->izin()->attach([$this->adminPerm->id]);

        $afRole = Role::create(['kode' => 'af', 'nama' => 'AF', 'admin_sistem' => false]);
        $opRole = Role::create(['kode' => 'program_operator', 'nama' => 'Operator Prodi', 'admin_sistem' => false]);

        $superAdmin = $this->buatAkunDenganPenugasan('superadmin', $this->ft, 'Super Admin', 'super_admin', $superAdminRole);
        $af = $this->buatAkunDenganPenugasan('af1_ft', $this->ft, 'AF1 Keuangan', 'af', $afRole);
        $operator = $this->buatAkunDenganPenugasan('op_ti', $this->tiProgram, 'Operator TI', 'program_operator', $opRole);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-global-admin'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage', Unit::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage', Position::class));
        $this->assertFalse($superAdmin->punyaIzinAktif('letter.sign'));

        foreach ([$af, $operator] as $nonAdmin) {
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('manage-global-admin'));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('manage', Unit::class));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('manage', Position::class));
        }
    }

    public function test_u17_same_role_in_different_faculty_cannot_access_other_faculty_or_its_broadcast_channel(): void
    {
        $ppidRole = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);
        $ppidRole->izin()->attach([$this->registerPerm->id]);

        $ftPpidUser = $this->buatAkunDenganPenugasan('ppid_ft', $this->ft, 'PPID FT 1', 'ppid', $ppidRole);
        $fePpidUser = $this->buatAkunDenganPenugasan('ppid_fe', $this->fe, 'PPID FE 1', 'ppid', $ppidRole);

        $fePpidPosition = Position::query()->where('unit_id', $this->fe->id)->where('nama', 'PPID FE 1')->firstOrFail();

        $this->assertTrue(Gate::forUser($ftPpidUser)->allows('view', $this->ft));
        $this->assertFalse(Gate::forUser($ftPpidUser)->allows('view', $this->fe));
        $this->assertFalse(Gate::forUser($ftPpidUser)->allows('subscribeChannel', $fePpidPosition));
        $this->assertTrue(Gate::forUser($fePpidUser)->allows('subscribeChannel', $fePpidPosition));
    }

    public function test_inactive_account_employee_position_and_revoked_or_expired_assignments_are_denied(): void
    {
        $deanRole = Role::create(['kode' => 'dean', 'nama' => 'Dekan']);
        $deanRole->izin()->attach([$this->signPerm->id]);

        $user = $this->buatAkunDenganPenugasan('dekan_ft', $this->ft, 'Dekan', 'dean', $deanRole);
        $position = Position::query()->where('unit_id', $this->ft->id)->where('nama', 'Dekan')->firstOrFail();
        $assignment = Assignment::query()->where('pegawai_id', $user->pegawai_id)->firstOrFail();

        $this->assertTrue($user->punyaIzinAktif('letter.sign', $position));
        $this->assertTrue(Gate::forUser($user)->allows('subscribeChannel', $position));

        $assignment->update(['dicabut_pada' => now('UTC')->subMinute()]);
        $this->assertFalse($user->fresh()->punyaIzinAktif('letter.sign', $position));
        $this->assertFalse(Gate::forUser($user->fresh())->allows('subscribeChannel', $position));

        $assignment->update(['dicabut_pada' => null, 'berakhir_pada' => now('UTC')->subMinute()]);
        $this->assertFalse($user->fresh()->punyaIzinAktif('letter.sign', $position));

        $assignment->update(['berakhir_pada' => null]);
        $user->update(['aktif' => false]);
        $this->assertFalse($user->fresh()->punyaIzinAktif('letter.sign', $position));

        $user->update(['aktif' => true]);
        $user->pegawai->update(['aktif' => false]);
        $this->assertFalse($user->fresh()->punyaIzinAktif('letter.sign', $position));

        $user->pegawai->update(['aktif' => true]);
        $position->update(['aktif' => false]);
        $this->assertFalse($user->fresh()->punyaIzinAktif('letter.sign', $position));
    }

    public function test_multi_position_employee_permissions_are_scoped_to_selected_position(): void
    {
        $deanRole = Role::create(['kode' => 'dean', 'nama' => 'Dekan']);
        $deanRole->izin()->attach([$this->signPerm->id]);

        $ppidRole = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);
        $ppidRole->izin()->attach([$this->registerPerm->id]);

        $pegawai = Employee::create(['nama_lengkap' => 'Pegawai Rangkap']);
        $user = User::create([
            'pegawai_id' => $pegawai->id,
            'name' => $pegawai->nama_lengkap,
            'username' => 'rangkap_ft',
            'email' => 'rangkap@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        $deanPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'Dekan', 'jenis_jabatan' => 'dean']);
        $ppidPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'PPID FT 1', 'jenis_jabatan' => 'ppid']);

        Assignment::create([
            'pegawai_id' => $pegawai->id,
            'jabatan_id' => $deanPos->id,
            'peran_id' => $deanRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subDay(),
        ]);
        Assignment::create([
            'pegawai_id' => $pegawai->id,
            'jabatan_id' => $ppidPos->id,
            'peran_id' => $ppidRole->id,
            'utama' => false,
            'mulai_pada' => now('UTC')->subDay(),
        ]);

        $this->assertTrue($user->punyaIzinAktif('letter.sign', $deanPos));
        $this->assertFalse($user->punyaIzinAktif('letter.register', $deanPos));
        $this->assertTrue($user->punyaIzinAktif('letter.register', $ppidPos));
        $this->assertFalse($user->punyaIzinAktif('letter.sign', $ppidPos));
    }

    private function buatAkunDenganPenugasan(
        string $username,
        Unit $unit,
        string $namaJabatan,
        string $jenisJabatan,
        Role $peran,
    ): User {
        $pegawai = Employee::create(['nama_lengkap' => $namaJabatan.' Holder']);
        $jabatan = Position::create([
            'unit_id' => $unit->id,
            'nama' => $namaJabatan,
            'jenis_jabatan' => $jenisJabatan,
        ]);

        $user = User::create([
            'pegawai_id' => $pegawai->id,
            'name' => $pegawai->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
            'jabatan_aktif_id' => $jabatan->id,
        ]);

        Assignment::create([
            'pegawai_id' => $pegawai->id,
            'jabatan_id' => $jabatan->id,
            'peran_id' => $peran->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subDay(),
        ]);

        return $user;
    }
}
