<?php

use App\Http\Controllers\Auth\AuthController;
use App\Models\Position;
use App\Models\Unit;
use App\Queries\LetterInboxQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function (Request $request) {
    if ($request->expectsJson()) {
        return response()->json(['message' => 'Silakan masuk.'], 401);
    }

    return view('auth.login');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

Route::middleware(['auth', 'aktif.sesi'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/me', function (Request $request) {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'jabatan_aktif_id' => $user->jabatan_aktif_id,
        ]);
    })->name('me');

    Route::get('/tugas-saya', function (Request $request, LetterInboxQuery $query) {
        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->find($user->jabatan_aktif_id) : null;
        $items = $position !== null
            ? $query->tugasSaya($user, $position, $request->only(['q', 'status_kode', 'limit']))
            : collect();

        return view('letters.tasks', ['items' => $items]);
    })->name('letters.tasks');

    Route::get('/surat-masuk', function (Request $request, LetterInboxQuery $query) {
        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->with('unit')->find($user->jabatan_aktif_id) : null;
        $unit = $position?->unit;
        $fakultas = $unit !== null && $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? Unit::query()->find($unit->induk_id)
            : $unit;

        $items = $fakultas !== null
            ? $query->suratMasuk($user, $fakultas, $request->only(['q', 'status_kode', 'dari_tanggal', 'sampai_tanggal', 'limit']))
            : collect();

        return view('letters.incoming', ['items' => $items]);
    })->name('letters.incoming');
});
