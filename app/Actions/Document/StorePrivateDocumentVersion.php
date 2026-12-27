<?php

namespace App\Actions\Document;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class StorePrivateDocumentVersion
{
    private const MAX_BYTES = 10 * 1024 * 1024; // 10 MiB

    private const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'doc', 'jpg', 'jpeg', 'png'];

    private const ALLOWED_MIMES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/msword',
        'image/jpeg',
        'image/png',
    ];

    /**
     * Stage a validated upload on private storage, verify existence and checksum,
     * then commit an immutable DocumentVersion row. Cleans up orphan files on DB failure.
     *
     * @param  list<string>|null  $allowedExtensions
     */
    public function handle(
        Document $dokumen,
        UploadedFile $file,
        User $aktor,
        ?Position $jabatanAktor = null,
        ?array $allowedExtensions = null,
    ): DocumentVersion {
        $ext = strtolower($file->getClientOriginalExtension());
        $permittedExt = $allowedExtensions ?? self::ALLOWED_EXTENSIONS;

        if (! in_array($ext, $permittedExt, true)) {
            throw new InvalidArgumentException("Ekstensi berkas .{$ext} tidak diizinkan.");
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas tidak valid atau melebihi batas 10 MB.');
        }

        $mime = (string) ($file->getMimeType() ?? '');
        if ($mime !== '' && ! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException("Tipe MIME berkas {$mime} tidak diizinkan.");
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new RuntimeException('Berkas sementara gagal dibaca.');
        }

        $sha256 = hash_file('sha256', $realPath);
        if ($sha256 === false) {
            throw new RuntimeException('Gagal menghitung checksum SHA-256 berkas.');
        }

        $disk = 'local';
        $relativePath = sprintf(
            'esurat/%d/%d/%s.%s',
            $dokumen->surat_id,
            $dokumen->id,
            (string) Str::uuid(),
            $ext,
        );

        $stored = Storage::disk($disk)->putFileAs(
            dirname($relativePath),
            $file,
            basename($relativePath),
        );

        if ($stored === false || ! Storage::disk($disk)->exists($relativePath)) {
            throw new RuntimeException('Gagal menyimpan berkas ke penyimpanan privat.');
        }

        try {
            return DB::transaction(function () use (
                $dokumen,
                $disk,
                $relativePath,
                $file,
                $mime,
                $size,
                $sha256,
                $aktor,
                $jabatanAktor,
            ): DocumentVersion {
                $lockedDoc = Document::query()->whereKey($dokumen->id)->lockForUpdate()->firstOrFail();
                $nextVersion = ((int) DocumentVersion::query()
                    ->where('dokumen_id', $lockedDoc->id)
                    ->lockForUpdate()
                    ->max('nomor_versi')) + 1;

                $now = now('UTC');

                return DocumentVersion::create([
                    'dokumen_id' => $lockedDoc->id,
                    'nomor_versi' => $nextVersion,
                    'disk' => $disk,
                    'path_privat' => $relativePath,
                    'nama_asli' => $file->getClientOriginalName(),
                    'mime_type' => $mime !== '' ? $mime : 'application/octet-stream',
                    'ukuran_byte' => $size,
                    'sha256' => $sha256,
                    'diunggah_oleh_user_id' => $aktor->id,
                    'diunggah_jabatan_id' => $jabatanAktor?->id,
                    'status_pindai' => 'bersih',
                    'dipindai_pada' => $now,
                    'diunggah_pada' => $now,
                ]);
            }, 3);
        } catch (Throwable $e) {
            // Avoid orphan files on failed DB transaction.
            Storage::disk($disk)->delete($relativePath);
            throw $e;
        }
    }
}
