<?php

namespace Tests\Feature\Admin;

use App\Models\Employee;
use App\Models\LetterOrigin;
use App\Models\OutboxMessage;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoLocalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminMasterDataUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_cannot_access_admin_pages_or_see_admin_menu(): void
    {
        $this->seed(DemoLocalSeeder::class);

        foreach (['ppid_ft', 'dekan_ft', 'ppid_fe'] as $username) {
            $user = User::query()->where('username', $username)->firstOrFail();

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('Data Master', false);

            $this->actingAs($user)->get(route('admin.master'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.system'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.master.store', ['jenis' => 'asal']), [
                'kode' => 'HACK',
                'nama' => 'Percobaan Tidak Sah',
            ])->assertForbidden();
            $this->actingAs($user)->post(route('admin.roles.sync-permissions', ['role' => Role::query()->firstOrFail()->id]), [
                'izin_ids' => [],
            ])->assertForbidden();
        }
    }

    public function test_super_admin_can_manage_masters_org_users_delegation_and_wa_retry(): void
    {
        Queue::fake();
        $this->seed(DemoLocalSeeder::class);

        $admin = User::query()->where('username', 'admin_demo')->firstOrFail();
        $ft = Unit::query()->where('kode', 'FT')->firstOrFail();

        // Sidebar shows Administrasi menu exclusively for Super Admin.
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Master', false)
            ->assertSee('Kelola Sistem', false);

        // 1. Reference master create & soft toggle.
        $this->actingAs($admin)->post(route('admin.master.store', ['jenis' => 'asal']), [
            'kode' => 'KEMDIK',
            'nama' => 'Kemendikbud',
            'kategori' => 'eksternal',
        ])->assertRedirect()->assertSessionHas('status');

        $asal = LetterOrigin::query()->where('kode', 'KEMDIK')->firstOrFail();
        $this->assertTrue($asal->aktif);

        $this->actingAs($admin)->post(route('admin.master.update', ['jenis' => 'asal', 'id' => $asal->id]), [
            'kode' => 'KEMDIK',
            'nama' => 'Kemendikbudristek',
            'kategori' => 'eksternal',
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('Kemendikbudristek', $asal->fresh()->nama);

        $this->actingAs($admin)->post(route('admin.master.toggle', ['jenis' => 'asal', 'id' => $asal->id]))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertFalse($asal->fresh()->aktif);

        // 2. Unit & colliding P-10 positions stay distinct, with edit and soft toggle.
        $this->actingAs($admin)->post(route('admin.units.store'), [
            'jenis' => 'prodi',
            'kode' => 'TS',
            'nama' => 'Teknik Sipil',
            'induk_id' => $ft->id,
        ])->assertRedirect()->assertSessionHas('status');

        $ts = Unit::query()->where('kode', 'TS')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.units.update', ['unit' => $ts->id]), [
            'jenis' => 'prodi',
            'kode' => 'TS',
            'nama' => 'Teknik Sipil & Lingkungan',
            'induk_id' => $ft->id,
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('Teknik Sipil & Lingkungan', $ts->fresh()->nama);

        $this->actingAs($admin)->post(route('admin.units.toggle', ['unit' => $ts->id]))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertFalse($ts->fresh()->aktif);

        $this->actingAs($admin)->post(route('admin.positions.store'), [
            'unit_id' => $ft->id,
            'kode' => 'P-10',
            'nama' => 'PPID FT 2',
            'jenis_jabatan' => 'ppid',
        ])->assertRedirect()->assertSessionHas('status');

        $this->actingAs($admin)->post(route('admin.positions.store'), [
            'unit_id' => $ft->id,
            'kode' => 'P-10',
            'nama' => 'Kehumasan',
            'jenis_jabatan' => 'staff',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(2, Position::query()->where('kode', 'P-10')->count());

        $kehumasan = Position::query()->where('nama', 'Kehumasan')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.positions.update', ['position' => $kehumasan->id]), [
            'unit_id' => $ft->id,
            'kode' => 'P-10',
            'nama' => 'Kehumasan & Protokol',
            'jenis_jabatan' => 'staff',
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('Kehumasan & Protokol', $kehumasan->fresh()->nama);

        $this->actingAs($admin)->post(route('admin.positions.toggle', ['position' => $kehumasan->id]))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertFalse($kehumasan->fresh()->aktif);

        $this->actingAs($admin)->post(route('admin.positions.toggle', ['position' => $kehumasan->id]))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertTrue($kehumasan->fresh()->aktif);

        // 3. Employee edit/toggle & User creation stores properly hashed password (never plaintext/MD5).
        $this->actingAs($admin)->post(route('admin.employees.store'), [
            'nip' => '199001012020011001',
            'nama_lengkap' => 'Pegawai Baru Uji',
            'setuju_whatsapp' => '1',
        ])->assertRedirect()->assertSessionHas('status');

        $emp = Employee::query()->where('nama_lengkap', 'Pegawai Baru Uji')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.employees.update', ['employee' => $emp->id]), [
            'nip' => '199001012020011001',
            'nama_lengkap' => 'Pegawai Baru Uji Revisi',
            'nomor_telepon' => '081234567890',
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('Pegawai Baru Uji Revisi', $emp->fresh()->nama_lengkap);
        $this->assertFalse($emp->fresh()->setuju_whatsapp);

        $this->actingAs($admin)->post(route('admin.employees.toggle', ['employee' => $emp->id]))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertFalse($emp->fresh()->aktif);

        $this->actingAs($admin)->post(route('admin.employees.toggle', ['employee' => $emp->id]))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertTrue($emp->fresh()->aktif);

        $pos = Position::query()->where('nama', 'Kehumasan & Protokol')->firstOrFail();
        $role = Role::query()->where('kode', 'drafter')->firstOrFail();

        $permIds = Permission::query()->limit(2)->pluck('id')->all();
        $this->actingAs($admin)->post(route('admin.roles.sync-permissions', ['role' => $role->id]), [
            'izin_ids' => $permIds,
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertEqualsCanonicalizing($permIds, $role->fresh()->izin()->pluck('izin.id')->all());

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'pegawai_id' => $emp->id,
            'username' => 'pegawai_baru_uji',
            'email' => 'pegawai_baru_uji@example.test',
            'password' => 'rahasia1234',
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
        ])->assertRedirect()->assertSessionHas('status');

        $newUser = User::query()->where('username', 'pegawai_baru_uji')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia1234', $newUser->password));
        $this->assertNotSame(md5('pegawai_baru_ujirahasai1234'), $newUser->password);

        // 4. Delegation creation via UI.
        $ppidEmp = Employee::query()->where('nama_lengkap', 'Petugas PPID FT (Demo)')->firstOrFail();
        $ppidPos = Position::query()->where('nama', 'PPID FT 1')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.delegations.store'), [
            'jabatan_id' => $ppidPos->id,
            'pemberi_pegawai_id' => $ppidEmp->id,
            'pengganti_pegawai_id' => $emp->id,
            'izin_terbatas' => ['letter.transfer'],
            'mulai_pada' => '2026-12-30T08:00',
            'berakhir_pada' => '2026-12-31T17:00',
            'alasan' => 'Cuti dinas akhir tahun',
        ])->assertRedirect()->assertSessionHas('status');

        // 5. WhatsApp failed queue retry via UI.
        $wa = OutboxMessage::create([
            'kunci_kejadian' => 'admin:wa:retry:1',
            'kunci_dedup' => hash('sha256', 'admin:wa:retry:1'),
            'kanal' => OutboxMessage::KANAL_WHATSAPP,
            'jenis_event' => 'letter.transferred',
            'status' => OutboxMessage::STATUS_GAGAL,
            'percobaan' => 3,
            'maks_percobaan' => 3,
            'terakhir_error' => 'Timeout simulasi',
        ]);

        $this->actingAs($admin)->post(route('admin.wa.retry', ['outbox' => $wa->id]))
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(OutboxMessage::STATUS_MENUNGGU, $wa->fresh()->status);
    }
}
