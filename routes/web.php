<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\DocumentUploadController;
use App\Http\Controllers\Letter\LetterWorkflowController;
use App\Http\Controllers\Letter\TransferController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\ReportController;
use App\Models\DispositionInstruction;
use App\Models\LetterStatus;
use App\Models\OutboxMessage;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Unit;
use App\Queries\DashboardSummaryQuery;
use App\Queries\LetterInboxQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicTrackingController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('home');

Route::get('/login', function (Request $request) {
    if ($request->expectsJson()) {
        return response()->json(['message' => 'Silakan masuk.'], 401);
    }

    return view('auth.login');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

Route::get('/lacak', [PublicTrackingController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('tracking.index');
Route::get('/lacak/{token}', [PublicTrackingController::class, 'showByToken'])
    ->middleware('throttle:30,1')
    ->name('tracking.token');
Route::get('/lacak/{token}/unduh', [PublicTrackingController::class, 'download'])
    ->middleware('throttle:20,1')
    ->name('tracking.download');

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

    Route::get('/dashboard', function (Request $request, DashboardSummaryQuery $query) {
        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->find($user->jabatan_aktif_id) : null;

        return view('dashboard', [
            'summary' => $query->summary($user, $position),
        ]);
    })->name('dashboard');

    Route::get('/tugas-saya', function (Request $request, LetterInboxQuery $query) {
        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->find($user->jabatan_aktif_id) : null;
        $items = $position !== null
            ? $query->tugasSaya($user, $position, $request->only(['q', 'status_kode', 'limit']))
            : collect();

        $positions = Position::query()->with('unit:id,kode')->where('aktif', true)->orderBy('nama')->get(['id', 'unit_id', 'nama']);
        $instructions = DispositionInstruction::query()->aktif()->orderBy('urutan')->get(['id', 'nama']);
        $statuses = LetterStatus::query()->aktif()->where('bisa_dipilih_kirim', true)->orderBy('urutan')->get(['id', 'kode', 'nama']);

        return view('letters.tasks', [
            'items' => $items,
            'positions' => $positions,
            'instructions' => $instructions,
            'statuses' => $statuses,
        ]);
    })->name('letters.tasks');

    Route::post('/surat/{surat}/kirim', [TransferController::class, 'store'])->name('letters.transfer');

    Route::get('/surat-masuk/baru', [LetterWorkflowController::class, 'create'])->name('letters.create');
    Route::post('/surat-masuk/baru', [LetterWorkflowController::class, 'store'])->name('letters.store');
    Route::get('/surat/{surat}/detail', [LetterWorkflowController::class, 'show'])->name('letters.show');
    Route::post('/surat/{surat}/koreksi', [LetterWorkflowController::class, 'correct'])->name('letters.correct');
    Route::post('/surat/{surat}/selesai', [LetterWorkflowController::class, 'complete'])->name('letters.complete');
    Route::post('/surat/{surat}/buka-kembali', [LetterWorkflowController::class, 'reopen'])->name('letters.reopen');
    Route::post('/surat/{surat}/token-qr', [LetterWorkflowController::class, 'rotateQr'])->name('letters.rotate-qr');

    Route::get('/surat/{surat}/dokumen', [DocumentUploadController::class, 'index'])->name('documents.index');
    Route::post('/surat/{surat}/dokumen', [DocumentUploadController::class, 'store'])->name('documents.store');
    Route::get('/dokumen/versi/{versi}', [DocumentDownloadController::class, 'show'])->name('documents.download');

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

    Route::get('/surat-keluar/{jenis?}', function (Request $request, string $jenis = 'sk_dekan') {
        $allTypes = config('outgoing_registers.types', []);
        if (! isset($allTypes[$jenis])) {
            abort(404, 'Jenis register surat keluar tidak dikenal.');
        }

        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->with('unit')->find($user->jabatan_aktif_id) : null;
        $unit = $position?->unit;
        $fakultasId = $unit !== null && $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? (int) $unit->induk_id
            : (int) ($unit?->id ?? 0);

        $items = $fakultasId > 0
            ? OutgoingLetter::query()
                ->where('fakultas_id', $fakultasId)
                ->where('jenis_register', $jenis)
                ->orderByDesc('tanggal_keluar')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
            : collect();

        return view('outgoing.index', [
            'jenis' => $jenis,
            'registerConfig' => $allTypes[$jenis],
            'allTypes' => $allTypes,
            'items' => $items,
        ]);
    })->name('outgoing.index');

    Route::get('/laporan/rekap-bulanan', [ReportController::class, 'recap'])->name('reports.recap');
    Route::get('/laporan/rekap-bulanan/csv', [ReportController::class, 'exportCsv'])->name('reports.recap.csv');
    Route::get('/laporan/disposisi/{surat}', [ReportController::class, 'dispositionPrint'])->name('reports.disposition.print');

    Route::get('/notifikasi/belum-dibaca', function (Request $request) {
        $user = $request->user();
        $positionId = $user->jabatan_aktif_id;

        $count = $positionId !== null
            ? OutboxMessage::query()
                ->where('penerima_jabatan_id', $positionId)
                ->where('kanal', OutboxMessage::KANAL_WEB)
                ->whereNull('dibaca_pada')
                ->count()
            : 0;

        return response()->json([
            'jabatan_id' => $positionId,
            'belum_dibaca' => $count,
        ]);
    })->name('notifications.unread');
});
