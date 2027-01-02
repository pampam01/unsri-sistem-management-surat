<?php

namespace App\Http\Controllers;

use App\Models\DocumentVersion;
use App\Models\FacultyRegistration;
use App\Models\LetterCopy;
use App\Models\Position;
use App\Models\Unit;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function show(Request $request, DocumentVersion $versi): StreamedResponse
    {
        $disk = $this->resolveAuthorizedDisk($request, $versi);

        return $disk->download($versi->path_privat, $versi->nama_asli, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function preview(Request $request, DocumentVersion $versi): StreamedResponse
    {
        $disk = $this->resolveAuthorizedDisk($request, $versi);
        $safeName = str_replace(['"', "\r", "\n"], '_', (string) $versi->nama_asli);
        $mime = (string) ($versi->mime_type ?: 'application/octet-stream');

        return $disk->response($versi->path_privat, $safeName, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveAuthorizedDisk(Request $request, DocumentVersion $versi): FilesystemAdapter
    {
        $user = $request->user();
        $dokumen = $versi->dokumen()->with('surat')->firstOrFail();
        $surat = $dokumen->surat;

        $position = $user->jabatan_aktif_id !== null
            ? Position::query()->with('unit')->find($user->jabatan_aktif_id)
            : null;

        $authorized = false;

        if ($position !== null && $user->penugasanAktif($position)->exists()) {
            $unit = $position->unit;
            $fakultasId = $unit !== null && $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
                ? (int) $unit->induk_id
                : (int) ($unit?->id ?? 0);

            $inRegisteredFaculty = FacultyRegistration::query()
                ->where('surat_id', $surat->id)
                ->where('fakultas_id', $fakultasId)
                ->exists();

            $matchesSharedCopy = LetterCopy::query()
                ->where('jabatan_penerima_id', $position->id)
                ->where('versi_dokumen_id', $versi->id)
                ->exists();

            $authorized = $inRegisteredFaculty || $matchesSharedCopy;
        }

        if (! $authorized) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses berkas ini.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($versi->disk);
        if (! $disk->exists($versi->path_privat)) {
            abort(404, 'Berkas tidak ditemukan di penyimpanan privat.');
        }

        return $disk;
    }
}
