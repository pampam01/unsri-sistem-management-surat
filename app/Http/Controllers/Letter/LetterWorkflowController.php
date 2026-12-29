<?php

namespace App\Http\Controllers\Letter;

use App\Actions\Document\StorePrivateDocumentVersion;
use App\Actions\Letter\CompleteLetter;
use App\Actions\Letter\CorrectLetterMetadata;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\ReopenLetter;
use App\Actions\Letter\TransferLetter;
use App\Actions\Tracking\RotateTrackingToken;
use App\Exceptions\VersionConflictException;
use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\LetterClassification;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\StatusHistory;
use App\Models\Unit;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class LetterWorkflowController extends Controller
{
    public function create(Request $request): View
    {
        [$position, $fakultas] = $this->requireActivePosition($request);
        if ($position->jenis_jabatan !== 'ppid') {
            abort(403, 'Hanya petugas PPID aktif yang dapat mendaftarkan surat masuk baru.');
        }

        $unitIds = Unit::query()
            ->where('id', $fakultas->id)
            ->orWhere(function ($q) use ($fakultas): void {
                $q->where('jenis', Unit::JENIS_PRODI)->where('induk_id', $fakultas->id);
            })
            ->pluck('id')
            ->all();

        return view('letters.create', [
            'fakultas' => $fakultas,
            'properties' => LetterProperty::query()->aktif()->orderBy('urutan')->get(['id', 'kode', 'nama']),
            'classifications' => LetterClassification::query()->aktif()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'positions' => Position::query()->whereIn('unit_id', $unitIds)->where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
            'defaultPositionId' => $position->id,
        ]);
    }

    public function store(
        Request $request,
        RegisterFacultyArchive $registerArchive,
        TransferLetter $transferLetter,
        StorePrivateDocumentVersion $storePrivate,
        RotateTrackingToken $rotateQr,
    ): RedirectResponse {
        [$position, $fakultas] = $this->requireActivePosition($request);
        if ($position->jenis_jabatan !== 'ppid') {
            abort(403, 'Hanya petugas PPID aktif yang dapat mendaftarkan surat masuk baru.');
        }

        $validated = $request->validate([
            'kategori_pengirim' => ['required', 'in:eksternal,internal_fakultas,internal_prodi'],
            'nama_pengirim' => ['required', 'string', 'max:150'],
            'instansi_pengirim' => ['nullable', 'string', 'max:150'],
            'nomor_asal' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date'],
            'sifat_id' => ['required', 'exists:sifat_surat,id'],
            'klasifikasi_id' => ['nullable', 'exists:klasifikasi_surat,id'],
            'tujuan_jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'perihal' => ['required', 'string', 'max:255'],
            'catatan_awal' => ['nullable', 'string', 'max:2000'],
            'butuh_balasan' => ['nullable', 'boolean'],
            'setuju_whatsapp' => ['nullable', 'boolean'],
            'nomor_whatsapp' => ['nullable', 'string', 'max:30'],
            'lampiran' => ['nullable', 'file', 'max:10240'],
        ]);

        $user = $request->user();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();
        $tujuanPos = ! empty($validated['tujuan_jabatan_id'])
            ? Position::query()->findOrFail((int) $validated['tujuan_jabatan_id'])
            : $position;

        $surat = Letter::create([
            'asal_unit_id' => $fakultas->id,
            'fakultas_asal_id' => $fakultas->id,
            'tujuan_awal_jabatan_id' => $tujuanPos->id,
            'pemegang_pra_registrasi_jabatan_id' => $position->id,
            'sifat_id' => (int) $validated['sifat_id'],
            'klasifikasi_id' => ! empty($validated['klasifikasi_id']) ? (int) $validated['klasifikasi_id'] : null,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => (string) $validated['kategori_pengirim'],
            'nama_pengirim' => (string) $validated['nama_pengirim'],
            'instansi_pengirim' => $validated['instansi_pengirim'] ?? null,
            'nomor_asal' => $validated['nomor_asal'] ?? null,
            'nomor_whatsapp' => $validated['nomor_whatsapp'] ?? null,
            'setuju_whatsapp' => (bool) ($validated['setuju_whatsapp'] ?? false),
            'tanggal_surat' => $validated['tanggal_surat'] ?? null,
            'diajukan_pada' => now('UTC'),
            'diterima_awal_pada' => now('UTC'),
            'perihal' => (string) $validated['perihal'],
            'catatan_awal' => $validated['catatan_awal'] ?? null,
            'butuh_balasan' => (bool) ($validated['butuh_balasan'] ?? false),
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        try {
            $reg = $registerArchive->handle(
                suratId: $surat->id,
                aktor: $user,
                jabatanPpid: $position,
                expectedVersion: 1,
                idempotencyKey: 'ui-reg-'.$surat->id.'-'.Str::random(12),
                metadata: [],
                periode: now((string) config('esurat.display_timezone', 'Asia/Jakarta'))->format('Y'),
            );

            $transferLetter->handle(
                suratId: $surat->id,
                aktor: $user,
                jabatanAktor: $position,
                jabatanPenerima: $tujuanPos,
                expectedVersion: $reg['versi'],
                idempotencyKey: 'ui-init-'.$surat->id.'-'.Str::random(12),
                instruksiIds: [],
                catatan: $validated['catatan_awal'] ?? 'Registrasi awal surat masuk.',
            );

            if ($request->hasFile('lampiran')) {
                $doc = Document::query()->firstOrCreate(
                    ['surat_id' => $surat->id, 'jenis' => Document::JENIS_LAMPIRAN_AWAL],
                    ['judul' => 'Lampiran Awal'],
                );
                $storePrivate->handle($doc, $request->file('lampiran'), $user, $position);
            }

            $qr = $rotateQr->handle($surat->id, $user, $position, 'Penerbitan token QR saat registrasi');
        } catch (DomainException|InvalidArgumentException|VersionConflictException $e) {
            return redirect()->route('letters.show', ['surat' => $surat->id])->with('error', $e->getMessage());
        }

        return redirect()
            ->route('letters.show', ['surat' => $surat->id])
            ->with('status', "Surat berhasil didaftarkan dengan nomor arsip {$reg['nomor_arsip']}.")
            ->with('qr_token_once', $qr['token']);
    }

    public function show(Request $request, Letter $surat): View
    {
        [$position, $fakultas, $registrasi] = $this->resolveLetterViewContext($request, $surat);
        $user = $request->user();

        $surat->load([
            'sifat:id,kode,nama',
            'status:id,kode,nama',
            'klasifikasi:id,kode,nama',
            'perpindahan.pengirimJabatan:id,nama',
            'perpindahan.penerimaJabatan:id,nama',
            'perpindahan.instruksi:id,nama',
        ]);

        $openTransfer = $surat->perpindahan->first(fn ($t) => $t->keluar_pada === null);
        $isActiveHolder = $openTransfer !== null && (int) $openTransfer->penerima_jabatan_id === (int) $position->id;
        $isSuperAdmin = Gate::forUser($user)->allows('manage-global-admin');
        $isPpid = $position->jenis_jabatan === 'ppid' && $registrasi !== null;

        $auditLogs = AuditEvent::query()
            ->with('aktorUser:id,name')
            ->where(function ($q) use ($surat, $registrasi): void {
                $q->where(fn ($s) => $s->where('tabel_sasaran', 'surat')->where('sasaran_id', $surat->id));
                if ($registrasi !== null) {
                    $q->orWhere(fn ($r) => $r->where('tabel_sasaran', 'registrasi_fakultas')->where('sasaran_id', $registrasi->id));
                }
                $q->orWhere(fn ($p) => $p->where('tabel_sasaran', 'perpindahan_surat')->whereIn(
                    'sasaran_id',
                    LetterTransfer::query()->where('surat_id', $surat->id)->select('id'),
                ));
            })
            ->orderByDesc('terjadi_pada')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $statusHistory = StatusHistory::query()
            ->with(['statusDari:id,nama', 'statusKe:id,nama'])
            ->where('surat_id', $surat->id)
            ->orderByDesc('siklus')
            ->orderByDesc('id')
            ->get();

        return view('letters.show', [
            'surat' => $surat,
            'fakultas' => $fakultas,
            'registrasi' => $registrasi,
            'isPpid' => $isPpid,
            'isActiveHolder' => $isActiveHolder,
            'isSuperAdmin' => $isSuperAdmin,
            'auditLogs' => $auditLogs,
            'statusHistory' => $statusHistory,
        ]);
    }

    public function correct(Request $request, Letter $surat, CorrectLetterMetadata $action): RedirectResponse
    {
        [$position] = $this->resolveLetterViewContext($request, $surat);

        $validated = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'nomor_asal' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date'],
            'nama_pengirim' => ['nullable', 'string', 'max:150'],
            'instansi_pengirim' => ['nullable', 'string', 'max:150'],
            'perihal' => ['nullable', 'string', 'max:255'],
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $changes = array_filter([
            'nomor_asal' => $validated['nomor_asal'] ?? null,
            'tanggal_surat' => $validated['tanggal_surat'] ?? null,
            'nama_pengirim' => $validated['nama_pengirim'] ?? null,
            'instansi_pengirim' => $validated['instansi_pengirim'] ?? null,
            'perihal' => $validated['perihal'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && trim((string) $v) !== '');

        try {
            $action->handle(
                suratId: $surat->id,
                aktor: $request->user(),
                jabatanPpid: $position,
                expectedVersion: (int) $validated['expected_version'],
                changes: $changes,
                alasan: (string) $validated['alasan'],
            );
        } catch (DomainException|InvalidArgumentException|VersionConflictException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Metadata surat berhasil dikoreksi dan dicatat pada log audit.');
    }

    public function complete(Request $request, Letter $surat, CompleteLetter $action): RedirectResponse
    {
        [$position] = $this->resolveLetterViewContext($request, $surat);

        $validated = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'catatan_selesai' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $action->handle(
                suratId: $surat->id,
                aktor: $request->user(),
                jabatanAktor: $position,
                expectedVersion: (int) $validated['expected_version'],
                idempotencyKey: 'ui-done-'.$surat->id.'-'.Str::random(12),
                catatanSelesai: (string) $validated['catatan_selesai'],
            );
        } catch (DomainException|InvalidArgumentException|VersionConflictException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Surat berhasil ditandai selesai.');
    }

    public function reopen(Request $request, Letter $surat, ReopenLetter $action): RedirectResponse
    {
        [$position] = $this->resolveLetterViewContext($request, $surat);

        $validated = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $action->handle(
                suratId: $surat->id,
                aktor: $request->user(),
                expectedVersion: (int) $validated['expected_version'],
                idempotencyKey: 'ui-reopen-'.$surat->id.'-'.Str::random(12),
                alasan: (string) $validated['alasan'],
                jabatanAktor: $position,
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException|VersionConflictException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Surat berhasil dibuka kembali. Akses hasil publik lama telah dicabut.');
    }

    public function rotateQr(Request $request, Letter $surat, RotateTrackingToken $action): RedirectResponse
    {
        $context = $this->resolveLetterViewContext($request, $surat);
        $position = $context[0];
        $registrasi = $context[2];
        if ($position->jenis_jabatan !== 'ppid' || $registrasi === null) {
            abort(403, 'Hanya petugas PPID aktif yang dapat menerbitkan ulang token QR.');
        }

        $qr = $action->handle($surat->id, $request->user(), $position, 'Rotasi token QR dari detail surat');

        return back()
            ->with('status', 'Token QR baru diterbitkan. Token lama otomatis dicabut.')
            ->with('qr_token_once', $qr['token']);
    }

    /**
     * @return array{0: Position, 1: Unit}
     */
    private function requireActivePosition(Request $request): array
    {
        $user = $request->user();
        if ($user === null || $user->jabatan_aktif_id === null) {
            abort(403, 'Jabatan aktif belum dipilih.');
        }

        $position = Position::query()->with('unit')->find($user->jabatan_aktif_id);
        if ($position === null || ! $user->penugasanAktif($position)->exists()) {
            abort(403, 'Penugasan aktif tidak ditemukan.');
        }

        $unit = $position->unit;
        if ($unit === null || ! $unit->aktif) {
            abort(403, 'Unit kerja tidak aktif.');
        }

        $fakultas = $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? Unit::query()->find($unit->induk_id)
            : $unit;

        if ($fakultas === null || ! $fakultas->aktif) {
            abort(403, 'Fakultas tidak aktif.');
        }

        return [$position, $fakultas];
    }

    /**
     * @return array{0: Position, 1: Unit, 2: FacultyRegistration|null}
     */
    private function resolveLetterViewContext(Request $request, Letter $surat): array
    {
        [$position, $fakultas] = $this->requireActivePosition($request);

        $registrasi = FacultyRegistration::query()
            ->where('surat_id', $surat->id)
            ->where('fakultas_id', $fakultas->id)
            ->first();

        if ($registrasi === null && ! Gate::forUser($request->user())->allows('manage-global-admin')) {
            abort(403, 'Anda tidak memiliki izin mengakses surat lintas fakultas ini.');
        }

        return [$position, $fakultas, $registrasi];
    }
}
