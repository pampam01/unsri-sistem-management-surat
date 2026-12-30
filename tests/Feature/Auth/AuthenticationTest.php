<?php

namespace Tests\Feature\Auth;

use App\Logging\RedactSensitiveDataProcessor;
use App\Models\Employee;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Monolog\Level;
use Monolog\LogRecord;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login:budi_ft|127.0.0.1');
    }

    public function test_login_regenerates_session_and_logout_prevents_stale_access(): void
    {
        $user = $this->buatPengguna('budi_ft', 'rahasia-kuat-123');

        $oldSessionId = session()->getId();

        $loginRes = $this->postJson('/login', [
            'username' => 'budi_ft',
            'password' => 'rahasia-kuat-123',
        ]);

        $loginRes->assertOk()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('user.id', $user->id);

        $this->assertNotSame($oldSessionId, session()->getId());

        $this->getJson('/me')->assertOk()->assertJsonPath('username', 'budi_ft');

        $this->postJson('/logout')->assertOk()->assertJsonPath('berhasil', true);

        $this->assertGuest();
        $this->getJson('/me')->assertUnauthorized();
    }

    public function test_authenticated_pages_send_no_store_headers_to_prevent_back_button_cache(): void
    {
        $user = $this->buatPengguna('budi_ft', 'rahasia-kuat-123');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $response->assertSee('event.persisted', false);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_inactive_user_and_inactive_employee_cannot_login_or_keep_session(): void
    {
        $user = $this->buatPengguna('siti_ft', 'rahasia-kuat-123', aktifUser: false);

        $this->postJson('/login', [
            'username' => 'siti_ft',
            'password' => 'rahasia-kuat-123',
        ])->assertStatus(422)->assertJsonPath('message', 'Username atau kata sandi tidak valid.');

        $user->update(['aktif' => true]);
        $user->pegawai->update(['aktif' => false]);

        $this->postJson('/login', [
            'username' => 'siti_ft',
            'password' => 'rahasia-kuat-123',
        ])->assertStatus(422)->assertJsonPath('message', 'Username atau kata sandi tidak valid.');

        // Activate, log in, then deactivate mid-session: middleware must evict immediately.
        $user->pegawai->update(['aktif' => true]);
        $this->actingAs($user);
        $this->getJson('/me')->assertOk();

        $user->pegawai->update(['aktif' => false]);
        $this->getJson('/me')->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->buatPengguna('budi_ft', 'benar-123');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', [
                'username' => 'budi_ft',
                'password' => 'salah',
            ])->assertStatus(422);
        }

        $this->postJson('/login', [
            'username' => 'budi_ft',
            'password' => 'benar-123',
        ])->assertStatus(429);
    }

    public function test_log_redaction_processor_masks_secrets_tokens_and_contacts(): void
    {
        $processor = new RedactSensitiveDataProcessor;

        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'single',
            level: Level::Info,
            message: 'Auth audit',
            context: [
                'event' => 'login_attempt',
                'letter_id' => 42,
                'password' => 'super-secret',
                'qr_token' => 'qr-abc-123',
                'nomor_telepon' => '08123456789',
                'nested' => [
                    'authorization' => 'Bearer xyz',
                    'otp' => '998877',
                    'safe_note' => 'ok',
                ],
            ],
            extra: [
                'token' => 'tok-123',
            ],
        );

        $processed = $processor($record);

        $this->assertSame('login_attempt', $processed->context['event']);
        $this->assertSame(42, $processed->context['letter_id']);
        $this->assertSame('[REDACTED]', $processed->context['password']);
        $this->assertSame('[REDACTED]', $processed->context['qr_token']);
        $this->assertSame('[REDACTED]', $processed->context['nomor_telepon']);
        $this->assertSame('[REDACTED]', $processed->context['nested']['authorization']);
        $this->assertSame('[REDACTED]', $processed->context['nested']['otp']);
        $this->assertSame('ok', $processed->context['nested']['safe_note']);
        $this->assertSame('[REDACTED]', $processed->extra['token']);
    }

    private function buatPengguna(string $username, string $password, bool $aktifUser = true): User
    {
        $pegawai = Employee::create([
            'nama_lengkap' => 'Pegawai '.$username,
            'aktif' => true,
        ]);

        return User::create([
            'pegawai_id' => $pegawai->id,
            'name' => $pegawai->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => $password,
            'aktif' => $aktifUser,
        ]);
    }
}
