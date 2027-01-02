<?php

use App\Http\Controllers\Admin\ReferenceMasterController;
use App\Http\Controllers\Admin\SystemAdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\DocumentUploadController;
use App\Http\Controllers\Letter\LetterWorkflowController;
use App\Http\Controllers\Letter\TransferController;
use App\Http\Controllers\OutgoingLetterController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\ReportController;
use App\Models\DispositionInstruction;
use App\Models\LetterClassification;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\OutboxMessage;
use App\Models\Position;
use App\Models\Unit;
use App\Queries\DashboardSummaryQuery;
use App\Queries\LetterInboxQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return app()->call([app(PublicTrackingController::class), 'index'], ['request' => $request]);
})
    ->middleware('throttle:30,1')
    ->name('home');

Route::get('/login', function (Request $request) {
    if ($request->expectsJson()) {
        return response()->json(['message' => 'Silakan masuk.'], 401);
    }

    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.login');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

Route::get('/login/verifikasi', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
Route::post('/login/verifikasi', [TwoFactorController::class, 'verifyChallenge'])->name('two-factor.verify');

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
    Route::get('/keamanan-akun', [TwoFactorController::class, 'security'])->name('security.index');
    Route::post('/keamanan-akun/2fa/konfirmasi', [TwoFactorController::class, 'confirm'])->name('security.2fa.confirm');
    Route::post('/keamanan-akun/2fa/nonaktifkan', [TwoFactorController::class, 'disable'])->name('security.2fa.disable');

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
            ? $query->tugasSaya($user, $position, $request->only(['q', 'status_kode', 'limit', 'urut']))
            : collect();

        $positions = Position::query()->with('unit:id,kode')->where('aktif', true)->orderBy('nama')->get(['id', 'unit_id', 'nama']);
        $instructions = DispositionInstruction::query()->aktif()->orderBy('urutan')->get(['id', 'nama']);
        $statuses = LetterStatus::query()->aktif()->where('bisa_dipilih_kirim', true)->orderBy('urutan')->get(['id', 'kode', 'nama']);

        return view('letters.tasks', [
            'items' => $items,
            'positions' => $positions,
            'instructions' => $instructions,
            'statuses' => $statuses,
            'canTransfer' => $position !== null && $user->punyaIzinAktif('letter.transfer', $position),
            'isPpid' => $position?->jenis_jabatan === 'ppid',
            'canDraft' => $position !== null && $user->punyaIzinAktif('reply.draft', $position),
            'canInitial' => $position !== null && $user->punyaIzinAktif('reply.initial', $position),
            'canSign' => $position !== null && $user->punyaIzinAktif('letter.sign', $position),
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
    Route::get('/dokumen/versi/{versi}/lihat', [DocumentDownloadController::class, 'preview'])->name('documents.preview');

    Route::get('/surat-masuk', function (Request $request, LetterInboxQuery $query) {
        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->with('unit')->find($user->jabatan_aktif_id) : null;
        $unit = $position?->unit;
        $fakultas = $unit !== null && $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? Unit::query()->find($unit->induk_id)
            : $unit;

        $items = $fakultas !== null
            ? $query->suratMasuk($user, $fakultas, $request->only(['q', 'status_kode', 'posisi_jabatan_id', 'dari_tanggal', 'sampai_tanggal', 'limit', 'urut']))
            : collect();

        $facultyUnitIds = $fakultas !== null
            ? Unit::query()->where('id', $fakultas->id)->orWhere(fn ($q) => $q->where('jenis', Unit::JENIS_PRODI)->where('induk_id', $fakultas->id))->pluck('id')->all()
            : [];

        $positions = Position::query()->with('unit:id,kode')->where('aktif', true)->orderBy('nama')->get(['id', 'unit_id', 'nama']);
        $facultyPositions = $positions->whereIn('unit_id', $facultyUnitIds)->values();
        $instructions = DispositionInstruction::query()->aktif()->orderBy('urutan')->get(['id', 'nama']);
        $statuses = LetterStatus::query()->aktif()->orderBy('urutan')->get(['id', 'kode', 'nama', 'bisa_dipilih_kirim']);
        $properties = LetterProperty::query()->aktif()->orderBy('urutan')->get(['id', 'kode', 'nama']);
        $classifications = LetterClassification::query()->aktif()->orderBy('nama')->get(['id', 'kode', 'nama']);

        return view('letters.incoming', [
            'items' => $items,
            'positions' => $positions,
            'facultyPositions' => $facultyPositions,
            'instructions' => $instructions,
            'statuses' => $statuses,
            'sendStatuses' => $statuses->where('bisa_dipilih_kirim', true)->values(),
            'properties' => $properties,
            'classifications' => $classifications,
            'activePositionId' => $position?->id,
            'canTransfer' => $position !== null && $user->punyaIzinAktif('letter.transfer', $position),
            'isPpid' => $position?->jenis_jabatan === 'ppid',
            'canDraft' => $position !== null && $user->punyaIzinAktif('reply.draft', $position),
            'canInitial' => $position !== null && $user->punyaIzinAktif('reply.initial', $position),
            'canSign' => $position !== null && $user->punyaIzinAktif('letter.sign', $position),
        ]);
    })->name('letters.incoming');

    Route::get('/surat-keluar/detail/{outgoing}', [OutgoingLetterController::class, 'show'])->name('outgoing.show');
    Route::post('/surat-keluar/detail/{outgoing}/berkas', [OutgoingLetterController::class, 'uploadFile'])->name('outgoing.file.upload');
    Route::get('/surat-keluar/detail/{outgoing}/berkas', [OutgoingLetterController::class, 'downloadFile'])->name('outgoing.file.download');
    Route::get('/surat-keluar/detail/{outgoing}/berkas/lihat', [OutgoingLetterController::class, 'previewFile'])->name('outgoing.file.preview');
    Route::post('/surat-keluar/detail/{outgoing}/meta', [OutgoingLetterController::class, 'updateMetadata'])->name('outgoing.update-meta');
    Route::post('/surat-keluar/detail/{outgoing}/batal', [OutgoingLetterController::class, 'cancel'])->name('outgoing.cancel');
    Route::get('/surat-keluar/{jenis?}', [OutgoingLetterController::class, 'index'])->name('outgoing.index');
    Route::post('/surat-keluar/{jenis}', [OutgoingLetterController::class, 'store'])->name('outgoing.store');

    Route::get('/laporan/rekap-bulanan', [ReportController::class, 'recap'])->name('reports.recap');
    Route::get('/laporan/rekap-bulanan/csv', [ReportController::class, 'exportCsv'])->name('reports.recap.csv');
    Route::get('/laporan/disposisi/{surat}', [ReportController::class, 'dispositionPrint'])->name('reports.disposition.print');

    Route::get('/admin/master/{jenis?}', [ReferenceMasterController::class, 'index'])->name('admin.master');
    Route::post('/admin/master/{jenis}', [ReferenceMasterController::class, 'store'])->name('admin.master.store');
    Route::post('/admin/master/{jenis}/{id}', [ReferenceMasterController::class, 'update'])->whereNumber('id')->name('admin.master.update');
    Route::post('/admin/master/{jenis}/{id}/toggle', [ReferenceMasterController::class, 'toggle'])->whereNumber('id')->name('admin.master.toggle');

    Route::get('/admin/sistem/{tab?}', [SystemAdminController::class, 'index'])->name('admin.system');
    Route::post('/admin/sistem/unit', [SystemAdminController::class, 'storeUnit'])->name('admin.units.store');
    Route::post('/admin/sistem/unit/{unit}', [SystemAdminController::class, 'updateUnit'])->name('admin.units.update');
    Route::post('/admin/sistem/unit/{unit}/toggle', [SystemAdminController::class, 'toggleUnit'])->name('admin.units.toggle');
    Route::post('/admin/sistem/jabatan', [SystemAdminController::class, 'storePosition'])->name('admin.positions.store');
    Route::post('/admin/sistem/jabatan/{position}', [SystemAdminController::class, 'updatePosition'])->name('admin.positions.update');
    Route::post('/admin/sistem/jabatan/{position}/toggle', [SystemAdminController::class, 'togglePosition'])->name('admin.positions.toggle');
    Route::post('/admin/sistem/pegawai', [SystemAdminController::class, 'storeEmployee'])->name('admin.employees.store');
    Route::post('/admin/sistem/pegawai/{employee}', [SystemAdminController::class, 'updateEmployee'])->name('admin.employees.update');
    Route::post('/admin/sistem/pegawai/{employee}/toggle', [SystemAdminController::class, 'toggleEmployee'])->name('admin.employees.toggle');
    Route::post('/admin/sistem/users', [SystemAdminController::class, 'storeUser'])->name('admin.users.store');
    Route::post('/admin/sistem/users/{user}/toggle', [SystemAdminController::class, 'toggleUser'])->name('admin.users.toggle');
    Route::post('/admin/sistem/users/{user}/reset-2fa', [SystemAdminController::class, 'resetTwoFactor'])->name('admin.users.reset-2fa');
    Route::post('/admin/sistem/peran/{role}/izin', [SystemAdminController::class, 'syncRolePermissions'])->name('admin.roles.sync-permissions');
    Route::post('/admin/sistem/delegasi', [SystemAdminController::class, 'storeDelegation'])->name('admin.delegations.store');
    Route::post('/admin/sistem/wa/{outbox}/retry', [SystemAdminController::class, 'retryWhatsapp'])->name('admin.wa.retry');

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
