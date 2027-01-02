<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ManageTwoFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function showChallenge(Request $request): View|RedirectResponse
    {
        if ($this->resolvePendingUser($request) === null) {
            return redirect()->route('login')->withErrors(['username' => 'Sesi verifikasi sudah berakhir. Silakan masuk kembali.']);
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request, ManageTwoFactor $action): JsonResponse|RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if ($user === null) {
            $message = 'Sesi verifikasi sudah berakhir. Silakan masuk kembali.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('login')->withErrors(['username' => $message]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $throttleKey = '2fa:'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Terlalu banyak percobaan kode. Coba lagi dalam {$seconds} detik.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429)
                : back()->withErrors(['code' => $message]);
        }

        if (! $action->verifyLogin($user, (string) $validated['code'])) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $message = 'Kode Authenticator atau kode cadangan tidak valid.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['code' => $message]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget(['two_factor.user_id', 'two_factor.expires_at']);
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

    public function security(Request $request, ManageTwoFactor $action): View
    {
        $user = $request->user();
        $setupData = null;

        if (! $user->hasTwoFactorEnabled()) {
            $pendingSecret = (string) $request->session()->get('two_factor.setup_secret', '');
            $setupData = $action->prepareSetup($user, $pendingSecret !== '' ? $pendingSecret : null);
            $request->session()->put('two_factor.setup_secret', $setupData['secret']);
        }

        return view('auth.security', [
            'user' => $user,
            'twoFactorEnabled' => $user->hasTwoFactorEnabled(),
            'remainingRecoveryCount' => count($user->two_factor_recovery_codes ?? []),
            'setup' => $setupData,
            'recoveryCodes' => $request->session()->get('two_factor_recovery_codes_once'),
        ]);
    }

    public function confirm(Request $request, ManageTwoFactor $action): RedirectResponse
    {
        $user = $request->user();
        $secret = (string) $request->session()->get('two_factor.setup_secret', '');

        if ($secret === '') {
            return back()->with('error', 'Sesi aktivasi sudah berakhir. Muat ulang halaman lalu pindai ulang QR.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        try {
            $recoveryCodes = $action->confirm($user, $secret, (string) $validated['code']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $request->session()->forget('two_factor.setup_secret');

        return redirect()
            ->route('security.index')
            ->with('status', 'Verifikasi dua langkah (Google Authenticator) berhasil diaktifkan.')
            ->with('two_factor_recovery_codes_once', $recoveryCodes);
    }

    public function disable(Request $request, ManageTwoFactor $action): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        try {
            $action->disable($request->user(), (string) $validated['current_password']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->session()->forget('two_factor.setup_secret');

        return redirect()
            ->route('security.index')
            ->with('status', 'Verifikasi dua langkah telah dinonaktifkan.');
    }

    private function resolvePendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('two_factor.user_id');
        $expiresAt = (int) $request->session()->get('two_factor.expires_at', 0);

        if ($userId === null || $expiresAt < now('UTC')->getTimestamp()) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.expires_at']);

            return null;
        }

        $user = User::query()->find($userId);
        if ($user === null || ! $user->aktif || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.expires_at']);

            return null;
        }

        return $user;
    }
}
