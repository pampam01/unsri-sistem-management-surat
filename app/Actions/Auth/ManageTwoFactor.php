<?php

namespace App\Actions\Auth;

use App\Models\AuditEvent;
use App\Models\User;
use App\Support\QrSvg;
use App\Support\Totp;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ManageTwoFactor
{
    private const ISSUER = 'E-Surat UNSRI';

    /**
     * @return array{secret: string, uri: string, qr_svg: string}
     */
    public function prepareSetup(User $user, ?string $existingSecret = null): array
    {
        $secret = ($existingSecret !== null && $existingSecret !== '')
            ? $existingSecret
            : Totp::generateSecret();
        $account = (string) ($user->username ?: $user->email);
        $uri = Totp::otpAuthUri(self::ISSUER, $account, $secret);

        return [
            'secret' => $secret,
            'uri' => $uri,
            'qr_svg' => QrSvg::render($uri, 210),
        ];
    }

    /**
     * Activate 2FA only after the user proves they have enrolled the secret.
     *
     * @return list<string> Plaintext recovery codes (shown once).
     */
    public function confirm(User $user, string $secret, string $code): array
    {
        $matchedStep = Totp::verify($secret, $code);
        if ($matchedStep === null) {
            throw new DomainException('Kode 6 digit tidak valid atau sudah kedaluwarsa. Periksa jam HP Anda.');
        }

        $plainCodes = Totp::generateRecoveryCodes(8);
        $hashedCodes = array_map(
            static fn (string $c): string => Hash::make($c),
            $plainCodes,
        );

        DB::transaction(function () use ($user, $secret, $hashedCodes, $matchedStep): void {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => $hashedCodes,
                'two_factor_confirmed_at' => now('UTC'),
                'two_factor_last_step' => $matchedStep,
            ])->save();

            AuditEvent::create([
                'tabel_sasaran' => 'users',
                'sasaran_id' => $locked->id,
                'aksi' => 'auth.2fa_enabled',
                'aktor_user_id' => $locked->id,
                'aktor_jabatan_id' => $locked->jabatan_aktif_id,
                'terjadi_pada' => now('UTC'),
            ]);
        }, 3);

        return $plainCodes;
    }

    /**
     * Verify either a 6-digit TOTP code (anti-replay) or a single-use recovery code.
     */
    public function verifyLogin(User $user, string $input): bool
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return false;
        }

        return DB::transaction(function () use ($user, $trimmed): bool {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->first();
            if ($locked === null || ! $locked->hasTwoFactorEnabled()) {
                return false;
            }

            $matchedStep = Totp::verify(
                (string) $locked->two_factor_secret,
                $trimmed,
                $locked->two_factor_last_step,
            );

            if ($matchedStep !== null) {
                $locked->forceFill(['two_factor_last_step' => $matchedStep])->save();

                return true;
            }

            $normalized = strtoupper(str_replace([' ', '-'], '', $trimmed));
            if (strlen($normalized) !== 8) {
                return false;
            }
            $formatted = substr($normalized, 0, 4).'-'.substr($normalized, 4, 4);

            $storedHashes = $locked->two_factor_recovery_codes ?? [];
            foreach ($storedHashes as $idx => $hash) {
                if (is_string($hash) && Hash::check($formatted, $hash)) {
                    unset($storedHashes[$idx]);
                    $locked->forceFill([
                        'two_factor_recovery_codes' => array_values($storedHashes),
                    ])->save();

                    AuditEvent::create([
                        'tabel_sasaran' => 'users',
                        'sasaran_id' => $locked->id,
                        'aksi' => 'auth.2fa_recovery_used',
                        'aktor_user_id' => $locked->id,
                        'aktor_jabatan_id' => $locked->jabatan_aktif_id,
                        'terjadi_pada' => now('UTC'),
                    ]);

                    return true;
                }
            }

            return false;
        }, 3);
    }

    public function disable(User $user, string $currentPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new DomainException('Kata sandi saat ini tidak sesuai.');
        }

        DB::transaction(function () use ($user): void {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_last_step' => null,
            ])->save();

            AuditEvent::create([
                'tabel_sasaran' => 'users',
                'sasaran_id' => $locked->id,
                'aksi' => 'auth.2fa_disabled',
                'aktor_user_id' => $locked->id,
                'aktor_jabatan_id' => $locked->jabatan_aktif_id,
                'terjadi_pada' => now('UTC'),
            ]);
        }, 3);
    }

    public function adminReset(User $target, User $admin, string $alasan): void
    {
        $cleanReason = trim($alasan);
        if ($cleanReason === '') {
            throw new DomainException('Alasan reset 2FA wajib diisi.');
        }

        DB::transaction(function () use ($target, $admin, $cleanReason): void {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_last_step' => null,
            ])->save();

            AuditEvent::create([
                'tabel_sasaran' => 'users',
                'sasaran_id' => $locked->id,
                'aksi' => 'auth.2fa_admin_reset',
                'aktor_user_id' => $admin->id,
                'aktor_jabatan_id' => $admin->jabatan_aktif_id,
                'alasan' => $cleanReason,
                'terjadi_pada' => now('UTC'),
            ]);
        }, 3);
    }
}
