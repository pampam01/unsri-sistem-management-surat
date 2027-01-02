<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string'],
        ]);

        $username = trim($credentials['username']);
        $throttleKey = 'login:'.Str::lower($username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429)
                : back()->withErrors(['username' => $message])->onlyInput('username');
        }

        $user = User::query()->where('username', $username)->first();
        $employeeActive = $user?->pegawai_id === null
            || $user->pegawai()->where('aktif', true)->exists();

        if (
            $user === null
            || ! $user->aktif
            || ! $employeeActive
            || ! Hash::check($credentials['password'], $user->password)
        ) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $message = 'Username atau kata sandi tidak valid.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['username' => $message])->onlyInput('username');
        }

        RateLimiter::clear($throttleKey);

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put([
                'two_factor.user_id' => $user->id,
                'two_factor.expires_at' => now('UTC')->addMinutes(5)->getTimestamp(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'berhasil' => false,
                    'two_factor_required' => true,
                    'redirect' => route('two-factor.challenge'),
                ]);
            }

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'berhasil' => true,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'jabatan_aktif_id' => $user->jabatan_aktif_id,
                ],
            ]);
        }

        return redirect()->intended(route('letters.tasks'));
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['berhasil' => true])
            : redirect()->route('login');
    }
}
