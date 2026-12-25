<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // Always re-query live DB status so deactivated accounts lose access immediately.
        $freshUser = $user->newQuery()->whereKey($user->id)->where('aktif', true)->first();
        $employeeActive = $freshUser !== null && (
            $freshUser->pegawai_id === null
            || $freshUser->pegawai()->where('aktif', true)->exists()
        );

        if ($freshUser === null || ! $employeeActive) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Sesi tidak lagi aktif.'], 401)
                : redirect()->route('login');
        }

        return $next($request);
    }
}
