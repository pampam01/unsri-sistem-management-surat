<?php

namespace App\Actions\Letter;

use App\Exceptions\VersionConflictException;
use App\Models\AuditEvent;
use App\Models\IdempotencyKey;
use App\Models\Letter;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\User;
use App\Queries\DashboardSummaryQuery;
use DomainException;
use Illuminate\Support\Facades\DB;

class CompleteLetter
{
    /**
     * Atomically mark a letter completed by its active holder with a mandatory note.
     * When butuh_balasan is true, requires a valid final reply (not perlu_paraf_ulang)
     * and an active linked surat_keluar entry.
     *
     * @return array{surat_id: int, status_kode: string, selesai_pada: string, versi: int, replay: bool}
     */
    public function handle(
        int $suratId,
        User $aktor,
        Position $jabatanAktor,
        int $expectedVersion,
        string $idempotencyKey,
        string $catatanSelesai,
    ): array {
        $kunciBersih = trim($idempotencyKey);
        if ($kunciBersih === '') {
            throw new DomainException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $catatanBersih = trim($catatanSelesai);
        if ($catatanBersih === '') {
            throw new DomainException('Catatan penyelesaian wajib diisi.');
        }

        if (! $aktor->penugasanAktif($jabatanAktor)->exists()) {
            throw new DomainException('Pengguna tidak memiliki penugasan aktif pada jabatan tersebut.');
        }

        $payloadHash = hash('sha256', json_encode([
            'surat_id' => $suratId,
            'expected_version' => $expectedVersion,
            'catatan_selesai' => $catatanBersih,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use (
            $suratId,
            $aktor,
            $jabatanAktor,
            $expectedVersion,
            $kunciBersih,
            $catatanBersih,
            $payloadHash,
        ): array {
            $existingKey = IdempotencyKey::query()
                ->where('user_id', $aktor->id)
                ->where('jabatan_id', $jabatanAktor->id)
                ->where('operasi', 'selesai_surat')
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

            $surat = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            if ($surat->versi !== $expectedVersion) {
                throw new VersionConflictException('Versi surat sudah berubah. Muat ulang sebelum menyelesaikan.');
            }

            if ($surat->selesai_pada !== null) {
                throw new VersionConflictException('Surat sudah selesai.');
            }

            if ($surat->tahap_pra_registrasi !== Letter::TAHAP_TERDAFTAR) {
                throw new DomainException('Surat harus terdaftar di arsip fakultas sebelum diselesaikan.');
            }

            $openTransfer = LetterTransfer::query()
                ->where('surat_id', $surat->id)
                ->whereNull('keluar_pada')
                ->lockForUpdate()
                ->first();

            if ($openTransfer !== null && (int) $openTransfer->penerima_jabatan_id !== (int) $jabatanAktor->id) {
                throw new DomainException('Hanya pemegang aktif saat ini yang dapat menyelesaikan surat.');
            }

            if ($surat->butuh_balasan) {
                $outgoing = OutgoingLetter::query()
                    ->where('surat_asal_id', $surat->id)
                    ->whereNull('dibatalkan_pada')
                    ->first();

                if ($surat->tahap_balasan !== Letter::BALASAN_FINAL || $outgoing === null || $outgoing->versi_final_id === null) {
                    throw new DomainException('Surat yang butuh balasan wajib memiliki PDF final yang sah dan tertaut ke surat keluar.');
                }
            }

            $completedStatus = LetterStatus::query()->where('kode', 'completed')->firstOrFail();
            $now = now('UTC');

            $sebelum = [
                'status_id' => $surat->status_id,
                'selesai_pada' => $surat->selesai_pada?->toIso8601String(),
                'versi' => $surat->versi,
            ];

            if ($openTransfer !== null) {
                $openTransfer->update(['keluar_pada' => $now]);
            }

            $surat->status_id = $completedStatus->id;
            $surat->selesai_pada = $now;
            $surat->versi = $surat->versi + 1;
            $surat->save();

            AuditEvent::create([
                'tabel_sasaran' => 'surat',
                'sasaran_id' => $surat->id,
                'aksi' => 'letter.completed',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor->id,
                'alasan' => $catatanBersih,
                'data_sebelum_json' => $sebelum,
                'data_sesudah_json' => [
                    'status_id' => $completedStatus->id,
                    'status_kode' => 'completed',
                    'selesai_pada' => $now->toIso8601String(),
                    'versi' => $surat->versi,
                    'catatan_selesai' => $catatanBersih,
                ],
                'terjadi_pada' => $now,
            ]);

            $result = [
                'surat_id' => $surat->id,
                'status_kode' => 'completed',
                'selesai_pada' => $now->toIso8601String(),
                'versi' => $surat->versi,
                'replay' => false,
            ];

            IdempotencyKey::create([
                'user_id' => $aktor->id,
                'jabatan_id' => $jabatanAktor->id,
                'operasi' => 'selesai_surat',
                'kunci' => $kunciBersih,
                'hash_payload' => $payloadHash,
                'hasil_json' => $result,
            ]);

            $aktorJabatanId = $jabatanAktor->id;
            DB::afterCommit(static function () use ($aktorJabatanId): void {
                DashboardSummaryQuery::invalidatePositionFaculty($aktorJabatanId);
            });

            return $result;
        }, 3);
    }
}
