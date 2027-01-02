<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Dependency-free RFC 6238 TOTP helper (HMAC-SHA1, 6 digits, 30-second step).
 */
class Totp
{
    public const PERIOD = 30;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function codeForStep(string $base32Secret, int $step): string
    {
        $key = self::base32Decode($base32Secret);
        $counter = pack('N*', 0).pack('N*', $step);
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a 6-digit code with clock-skew tolerance and anti-replay protection.
     * Returns the matched time step on success, or null on failure/replay.
     */
    public static function verify(
        string $base32Secret,
        string $code,
        ?int $lastStep = null,
        int $window = 1,
        ?int $now = null,
    ): ?int {
        $clean = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($clean) !== 6) {
            return null;
        }

        $currentStep = intdiv($now ?? time(), self::PERIOD);

        for ($drift = -$window; $drift <= $window; $drift++) {
            $step = $currentStep + $drift;
            if ($step < 0 || ($lastStep !== null && $step <= $lastStep)) {
                continue;
            }

            if (hash_equals(self::codeForStep($base32Secret, $step), $clean)) {
                return $step;
            }
        }

        return null;
    }

    public static function otpAuthUri(string $issuer, string $account, string $base32Secret): string
    {
        $label = rawurlencode($issuer.':'.$account);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&digits=6&period=%d',
            $label,
            rawurlencode($base32Secret),
            rawurlencode($issuer),
            self::PERIOD,
        );
    }

    /**
     * @return list<string>
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(Str::random(8));
            $codes[] = substr($raw, 0, 4).'-'.substr($raw, 4, 4);
        }

        return $codes;
    }

    private static function base32Encode(string $data): string
    {
        $binary = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $binary .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($binary, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $output .= self::ALPHABET[bindec($chunk)];
        }

        return $output;
    }

    private static function base32Decode(string $encoded): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $encoded) ?? '');
        $binary = '';
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::ALPHABET, $clean[$i]);
            if ($pos === false) {
                continue;
            }
            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
    }
}
