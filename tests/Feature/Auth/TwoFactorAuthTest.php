<?php

namespace Tests\Feature\Auth;

use App\Actions\Auth\ManageTwoFactor;
use App\Models\Assignment;
use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_helper_validates_codes_skew_and_blocks_replay(): void
    {
        $secret = Totp::generateSecret();
        $now = 1_700_000_000;
        $step = intdiv($now, Totp::PERIOD);
        $validCode = Totp::codeForStep($secret, $step);

        $this->assertSame($step, Totp::verify($secret, $validCode, null, 1, $now));
        $this->assertNull(Totp::verify($secret, $validCode, $step, 1, $now));
        $this->assertSame($step - 1, Totp::verify($secret, Totp::codeForStep($secret, $step - 1), null, 1, $now));
        $this->assertNull(Totp::verify($secret, Totp::codeForStep($secret, $step - 3), null, 1, $now));
        $this->assertNull(Totp::verify($secret, '000000', null, 0, $now));
    }

    public function test_full_setup_preauth_challenge_replay_recovery_disable_and_admin_reset(): void
    {
        $ft = Unit::create([
            'kode' => 'FT',
            'nama' => 'Fakultas Teknik',
            'jenis' => Unit::JENIS_FAKULTAS,
            'aktif' => true,
        ]);

        $admin = $this->createActor($ft, 'Super Admin', true);
        $user = $this->createActor($ft, 'Dekan FT', false);

        // 1. Visiting security page generates pending QR secret in session, NOT in DB yet.
        $this->actingAs($user)
            ->get(route('security.index'))
            ->assertOk()
            ->assertSee('Aktifkan 2FA');

        $secret = (string) session('two_factor.setup_secret');
        $this->assertNotSame('', $secret);
        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());

        // 2. Wrong confirmation code must NOT activate 2FA.
        $this->actingAs($user)
            ->post(route('security.2fa.confirm'), ['code' => '999999'])
            ->assertRedirect();
        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());

        // 3. Valid confirmation code activates 2FA and flashes 8 recovery codes once.
        $step = intdiv(time(), Totp::PERIOD);
        $confirmResponse = $this->actingAs($user)
            ->post(route('security.2fa.confirm'), ['code' => Totp::codeForStep($secret, $step)]);
        $confirmResponse->assertRedirect(route('security.index'));

        /** @var list<string> $recoveryCodes */
        $recoveryCodes = session('two_factor_recovery_codes_once');
        $this->assertIsArray($recoveryCodes);
        $this->assertCount(8, $recoveryCodes);

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertSame($step, $user->two_factor_last_step);

        // 4. Logout, then login with password alone must NOT authenticate (pre-auth only).
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'username' => $user->username,
            'password' => 'password123',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        // 5. Replaying the exact same step used during confirmation must be rejected.
        $this->post(route('two-factor.verify'), ['code' => Totp::codeForStep($secret, $step)])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // 6. Valid next-window code completes login and honors url.intended (/dashboard).
        $this->post(route('two-factor.verify'), ['code' => Totp::codeForStep($secret, $step + 1)])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // 7. Recovery code works ONCE, then fails on second try.
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['username' => $user->username, 'password' => 'password123'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.verify'), ['code' => $recoveryCodes[0]])
            ->assertRedirect(route('letters.tasks'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->post(route('login.submit'), ['username' => $user->username, 'password' => 'password123'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.verify'), ['code' => $recoveryCodes[0]])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // 8. Owner disable requires valid current password.
        $this->actingAs($user)
            ->post(route('security.2fa.disable'), ['current_password' => 'salah'])
            ->assertSessionHas('error');
        $this->assertTrue($user->refresh()->hasTwoFactorEnabled());

        // 9. Non-admin cannot reset someone else's 2FA.
        $this->actingAs($user)
            ->post(route('admin.users.reset-2fa', ['user' => $user->id]), ['alasan' => 'coba'])
            ->assertForbidden();

        // 10. Super Admin can reset 2FA with mandatory reason and audit entry.
        $this->actingAs($admin)
            ->post(route('admin.users.reset-2fa', ['user' => $user->id]), ['alasan' => 'HP hilang, sudah diverifikasi'])
            ->assertRedirect();

        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNull($user->two_factor_secret);
        $this->assertTrue(
            AuditEvent::query()
                ->where('tabel_sasaran', 'users')
                ->where('sasaran_id', $user->id)
                ->where('aksi', 'auth.2fa_admin_reset')
                ->where('alasan', 'HP hilang, sudah diverifikasi')
                ->exists()
        );

        // 11. After reset, normal login succeeds without challenge.
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['username' => $user->username, 'password' => 'password123'])
            ->assertRedirect(route('letters.tasks'));
        $this->assertAuthenticatedAs($user);

        // Also verify ManageTwoFactor::disable works cleanly with valid password.
        $setup2 = app(ManageTwoFactor::class)->prepareSetup($user);
        app(ManageTwoFactor::class)->confirm($user, $setup2['secret'], Totp::codeForStep($setup2['secret'], intdiv(time(), Totp::PERIOD)));
        $this->assertTrue($user->refresh()->hasTwoFactorEnabled());

        $this->actingAs($user)
            ->post(route('security.2fa.disable'), ['current_password' => 'password123'])
            ->assertRedirect(route('security.index'));
        $this->assertFalse($user->refresh()->hasTwoFactorEnabled());
    }

    public function test_two_factor_challenge_is_rate_limited_after_five_failures(): void
    {
        $ft = Unit::create([
            'kode' => 'FT',
            'nama' => 'Fakultas Teknik',
            'jenis' => Unit::JENIS_FAKULTAS,
            'aktif' => true,
        ]);

        $user = $this->createActor($ft, 'Rate Limited', false);
        $secret = Totp::generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => [Hash::make('AAAA-BBBB')],
            'two_factor_confirmed_at' => now('UTC'),
            'two_factor_last_step' => intdiv(time(), Totp::PERIOD),
        ])->save();

        $this->post(route('login.submit'), ['username' => $user->username, 'password' => 'password123'])
            ->assertRedirect(route('two-factor.challenge'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('two-factor.verify'), ['code' => '111111'])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('two-factor.verify'), ['code' => '111111'])
            ->assertSessionHasErrors('code');
        $this->assertStringContainsString('Terlalu banyak percobaan kode', (string) session('errors')->first('code'));
    }

    private function createActor(Unit $unit, string $label, bool $superAdmin): User
    {
        $suffix = Str::lower(Str::random(6));
        $emp = Employee::create([
            'nama_lengkap' => $label.' '.$suffix,
            'nip' => (string) random_int(1000000000, 9999999999),
            'aktif' => true,
        ]);
        $pos = Position::create([
            'unit_id' => $unit->id,
            'kode' => strtoupper('POS_'.$suffix),
            'nama' => $label.' '.$suffix,
            'jenis_jabatan' => 'staf',
            'aktif' => true,
        ]);
        $role = Role::create([
            'kode' => 'role_'.$suffix,
            'nama' => $label,
            'admin_sistem' => $superAdmin,
        ]);
        if ($superAdmin) {
            $perm = Permission::query()->firstOrCreate(
                ['kode' => 'admin.global.manage'],
                ['nama' => 'Kelola Sistem Global'],
            );
            $role->izin()->sync([$perm->id]);
        }
        $user = User::create([
            'username' => 'usr_'.$suffix,
            'name' => $label,
            'email' => $suffix.'@example.test',
            'password' => 'password123',
            'pegawai_id' => $emp->id,
            'jabatan_aktif_id' => $pos->id,
            'aktif' => true,
        ]);
        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subDay(),
            'aktif' => true,
        ]);

        return $user;
    }
}
