<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\TrackingToken;
use App\Support\LetterTiming;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicTrackingController extends Controller
{
    private const CONFIDENTIAL_CODES = ['rahasia', 'sangat_rahasia'];

    public function index(Request $request): View
    {
        $nomor = trim((string) $request->query('nomor', ''));
        $fakultasKode = strtoupper(trim((string) $request->query('fakultas_kode', '')));
        $tahun = trim((string) $request->query('tahun', ''));

        if ($nomor === '') {
            return view('tracking.index', [
                'nomor' => '',
                'fakultasKode' => $fakultasKode,
                'tahun' => $tahun,
                'ambiguous' => false,
                'notFound' => false,
                'result' => null,
            ]);
        }

        $query = Letter::query()
            ->with(['status:id,kode,nama', 'sifat:id,kode,nama', 'fakultasAsal:id,kode,nama'])
            ->where(function ($q) use ($nomor): void {
                $q->where('nomor_asal', $nomor)
                    ->orWhereIn(
                        'id',
                        FacultyRegistration::query()->where('nomor_arsip', $nomor)->select('surat_id'),
                    );
            });

        if ($fakultasKode !== '') {
            $query->whereHas('fakultasAsal', fn ($f) => $f->where('kode', $fakultasKode));
        }

        if ($tahun !== '' && preg_match('/^\d{4}$/', $tahun) === 1) {
            $query->whereYear('diajukan_pada', (int) $tahun);
        }

        $matches = $query->limit(5)->get();

        if ($matches->count() > 1) {
            return view('tracking.index', [
                'nomor' => $nomor,
                'fakultasKode' => $fakultasKode,
                'tahun' => $tahun,
                'ambiguous' => true,
                'notFound' => false,
                'result' => null,
            ]);
        }

        if ($matches->isEmpty()) {
            return view('tracking.index', [
                'nomor' => $nomor,
                'fakultasKode' => $fakultasKode,
                'tahun' => $tahun,
                'ambiguous' => false,
                'notFound' => true,
                'result' => null,
            ]);
        }

        return view('tracking.index', [
            'nomor' => $nomor,
            'fakultasKode' => $fakultasKode,
            'tahun' => $tahun,
            'ambiguous' => false,
            'notFound' => false,
            'result' => $this->toPublicDto($matches->first(), null),
        ]);
    }

    public function showByToken(string $token): View
    {
        $record = $this->resolveActiveToken($token);
        if ($record === null) {
            abort(404, 'Token pelacakan tidak valid atau sudah dicabut.');
        }

        $record->update(['terakhir_dipindai_pada' => now('UTC')]);
        $surat = Letter::query()
            ->with(['status:id,kode,nama', 'sifat:id,kode,nama', 'fakultasAsal:id,kode,nama'])
            ->findOrFail($record->surat_id);

        return view('tracking.index', [
            'nomor' => '',
            'fakultasKode' => '',
            'tahun' => '',
            'ambiguous' => false,
            'notFound' => false,
            'result' => $this->toPublicDto($surat, $token),
        ]);
    }

    public function download(string $token): StreamedResponse
    {
        $record = $this->resolveActiveToken($token);
        if ($record === null) {
            abort(404, 'Token pelacakan tidak valid atau sudah dicabut.');
        }

        $surat = Letter::query()->with('sifat:id,kode,nama')->findOrFail($record->surat_id);
        if ($this->isConfidential($surat)) {
            abort(403, 'Dokumen bersifat rahasia dan hanya dapat diakses melalui petugas berwenang.');
        }

        if ($surat->selesai_pada === null) {
            abort(404, 'Dokumen hasil publik belum tersedia atau sedang dibuka kembali.');
        }

        $versi = $this->activePublicVersion($surat->id);
        if ($versi === null) {
            abort(404, 'Dokumen hasil publik tidak tersedia.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($versi->disk);
        if (! $disk->exists($versi->path_privat)) {
            abort(404, 'Berkas tidak ditemukan di penyimpanan privat.');
        }

        return $disk->download($versi->path_privat, $versi->nama_asli, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function resolveActiveToken(string $plainToken): ?TrackingToken
    {
        if (trim($plainToken) === '') {
            return null;
        }

        $hash = hash('sha256', $plainToken);

        return TrackingToken::query()
            ->where('hash_token', $hash)
            ->whereNull('dicabut_pada')
            ->first();
    }

    private function isConfidential(Letter $surat): bool
    {
        $kode = (string) ($surat->sifat?->kode ?? '');

        return in_array($kode, self::CONFIDENTIAL_CODES, true);
    }

    private function activePublicVersion(int $suratId): ?DocumentVersion
    {
        return DocumentVersion::query()
            ->where('aktif_publik', true)
            ->whereHas('dokumen', fn ($q) => $q->where('surat_id', $suratId)->where('jenis', Document::JENIS_FINAL))
            ->orderByDesc('nomor_versi')
            ->first();
    }

    /**
     * Strict public allow-list DTO: never leaks drafts, initials, notes, names, or contacts.
     *
     * @return array<string, mixed>
     */
    private function toPublicDto(Letter $surat, ?string $plainToken): array
    {
        $rahasia = $this->isConfidential($surat);
        $aktifVersi = (! $rahasia && $surat->selesai_pada !== null)
            ? $this->activePublicVersion($surat->id)
            : null;

        return [
            'status_nama' => (string) ($surat->status?->nama ?? 'Dalam proses'),
            'fakultas_kode' => (string) ($surat->fakultasAsal?->kode ?? '-'),
            'diperbarui_wib' => LetterTiming::formatWib($surat->selesai_pada ?? $surat->updated_at),
            'rahasia' => $rahasia,
            'hasil_tersedia' => $aktifVersi !== null,
            'unduh_url' => ($plainToken !== null && $aktifVersi !== null)
                ? route('tracking.download', ['token' => $plainToken])
                : null,
        ];
    }
}
