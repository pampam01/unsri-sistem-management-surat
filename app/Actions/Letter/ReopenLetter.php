<?php

namespace App\Actions\Letter;

use App\Exceptions\VersionConflictException;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\IdempotencyKey;
use App\Models\Letter;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\StatusHistory;
use App\Models\User;
use App\Queries\DashboardSummaryQuery;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReopenLetter
{
    /**
     * Reopen a completed letter (Super Administrator only) with mandatory reason.
     * Revokes old public result flags without deleting files, adds the completed pause
     * duration to total_jeda_detik, and re-opens custody for the last holder or substitute.
     *
     * @return array{surat_id: int, siklus: int, jeda_ditambahkan_detik: int, total_jeda_detik: int, pemegang_jabatan_id: int, versi: int, replay: bool}
     */
    public function handle(
        int $suratId,
        User $aktor,
        int $expectedVersion,
        string $idempotencyKey,
        string $alasan,
        ?Position $jabatanPengganti = null,
        ?Position $jabatanAktor = null,
    ): array {
        if (! Gate::forUser($aktor)->allows('manage-global-admin')) {
            throw new AuthorizationException('Hanya Super Administrator yang dapat membuka kembali surat selesai.');
        }

        $kunciBersih = trim($idempotencyKey);
        if ($kunciBersih === '') {
            throw new DomainException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new DomainException('Alasan pembukaan kembali wajib diisi.');
        }

        $payloadHash = hash('sha256', json_encode([
            'surat_id' => $suratId,
            'expected_version' => $expectedVersion,
            'alasan' => $alasanBersih,
            'pengganti_jabatan_id' => $jabatanPengganti?->id,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use (
            $suratId,
            $aktor,
            $expectedVersion,
            $kunciBersih,
            $alasanBersih,
            $jabatanPengganti,
            $jabatanAktor,
            $payloadHash,
        ): array {
            $jabatanIdForKey = $jabatanAktor?->id ?? $aktor->jabatan_aktif_id;

            if ($jabatanIdForKey !== null) {
                $existingKey = IdempotencyKey::query()
                    ->where('user_id', $aktor->id)
                    ->where('jabatan_id', $jabatanIdForKey)
                    ->where('operasi', 'buka_kembali_surat')
                    ->where('kunci', $kunciBersih)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey !== null) {
                    if ($existingKey->hash_payload !== $payloadHash) {
                        throw new VersionConflictException('Permintaan ini sudah pernah dikirim dengan data berbeda. Muat ulang halaman.');
                    }

                    $hasil = $existingKey->hasil_json ?? [];
                    $hasil['replay'] = true;

                    return $hasil;
                }
            }

            $surat = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            if ($surat->versi !== $expectedVersion) {
                throw new VersionConflictException('Versi surat sudah berubah. Muat ulang sebelum membuka kembali.');
            }

            if ($surat->selesai_pada === null) {
                throw new DomainException('Hanya surat yang sudah selesai yang dapat dibuka kembali.');
            }

            $lastTransfer = LetterTransfer::query()
                ->where('surat_id', $surat->id)
                ->orderByDesc('diterima_pada')
                ->orderByDesc('id')
                ->first();

            $lastCompletedHolderId = $lastTransfer === null
                ? AuditEvent::query()
                    ->where('tabel_sasaran', 'surat')
                    ->where('sasaran_id', $surat->id)
                    ->where('aksi', 'letter.completed')
                    ->orderByDesc('id')
                    ->value('aktor_jabatan_id')
                : null;

            $targetJabatanId = $jabatanPengganti?->id
                ?? $lastTransfer?->penerima_jabatan_id
                ?? ($lastCompletedHolderId !== null ? (int) $lastCompletedHolderId : null)
                ?? $surat->pemegang_pra_registrasi_jabatan_id;

            $targetJabatan = $targetJabatanId !== null
                ? Position::query()->find($targetJabatanId)
                : null;

            if ($targetJabatan === null || ! Position::query()->whereKey($targetJabatan->id)->where('aktif', true)->exists()) {
                throw new DomainException('Pemegang terakhir tidak aktif. Tentukan jabatan pengganti yang aktif.');
            }

            $now = now('UTC');
            $jedaTambahan = max(0, (int) $surat->selesai_pada->diffInSeconds($now, false));
            $statusDariId = $surat->status_id;
            $inProgressStatus = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

            $sebelum = [
                'status_id' => $surat->status_id,
                'selesai_pada' => $surat->selesai_pada->toIso8601String(),
                'total_jeda_detik' => $surat->total_jeda_detik,
                'versi' => $surat->versi,
            ];

            // Revoke public flags on old versions without deleting/overwriting files.
            $dokumenIds = Document::query()->where('surat_id', $surat->id)->pluck('id');
            if ($dokumenIds->isNotEmpty()) {
                DocumentVersion::query()
                    ->whereIn('dokumen_id', $dokumenIds)
                    ->where('aktif_publik', true)
                    ->update(['aktif_publik' => false]);
            }

            $surat->status_id = $inProgressStatus->id;
            $surat->selesai_pada = null;
            $surat->total_jeda_detik = $surat->total_jeda_detik + $jedaTambahan;
            $surat->versi = $surat->versi + 1;
            $surat->save();

            LetterTransfer::create([
                'surat_id' => $surat->id,
                'pengirim_jabatan_id' => $jabatanAktor?->id ?? $targetJabatan->id,
                'penerima_jabatan_id' => $targetJabatan->id,
                'aktor_user_id' => $aktor->id,
                'jenis_aksi' => 'buka_kembali',
                'catatan' => $alasanBersih,
                'diterima_pada' => $now,
            ]);

            $siklus = ((int) StatusHistory::query()->where('surat_id', $surat->id)->max('siklus')) + 1;

            StatusHistory::create([
                'surat_id' => $surat->id,
                'siklus' => $siklus,
                'status_dari_id' => $statusDariId,
                'status_ke_id' => $inProgressStatus->id,
                'alasan' => $alasanBersih,
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor?->id,
                'dibuka_kembali_pada' => $now,
                'jeda_ditambahkan_detik' => $jedaTambahan,
                'terjadi_pada' => $now,
            ]);

            AuditEvent::create([
                'tabel_sasaran' => 'surat',
                'sasaran_id' => $surat->id,
                'aksi' => 'letter.reopened',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor?->id,
                'alasan' => $alasanBersih,
                'data_sebelum_json' => $sebelum,
                'data_sesudah_json' => [
                    'status_id' => $inProgressStatus->id,
                    'selesai_pada' => null,
                    'total_jeda_detik' => $surat->total_jeda_detik,
                    'jeda_ditambahkan_detik' => $jedaTambahan,
                    'siklus' => $siklus,
                    'versi' => $surat->versi,
                ],
                'terjadi_pada' => $now,
            ]);

            $result = [
                'surat_id' => $surat->id,
                'siklus' => $siklus,
                'jeda_ditambahkan_detik' => $jedaTambahan,
                'total_jeda_detik' => $surat->total_jeda_detik,
                'pemegang_jabatan_id' => $targetJabatan->id,
                'versi' => $surat->versi,
                'replay' => false,
            ];

            if ($jabatanIdForKey !== null) {
                IdempotencyKey::create([
                    'user_id' => $aktor->id,
                    'jabatan_id' => $jabatanIdForKey,
                    'operasi' => 'buka_kembali_surat',
                    'kunci' => $kunciBersih,
                    'hash_payload' => $payloadHash,
                    'hasil_json' => $result,
                ]);
            }

            $targetJabatanId = $targetJabatan->id;
            DB::afterCommit(static function () use ($targetJabatanId): void {
                DashboardSummaryQuery::invalidatePositionFaculty($targetJabatanId);
            });

            return $result;
        }, 3);
    }
}
