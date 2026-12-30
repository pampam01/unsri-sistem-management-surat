<?php

namespace App\Actions\Letter;

use App\Exceptions\VersionConflictException;
use App\Models\AuditEvent;
use App\Models\FacultyRegistration;
use App\Models\IdempotencyKey;
use App\Models\Letter;
use App\Models\NumberAllocation;
use App\Models\NumberSeries;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use App\Queries\DashboardSummaryQuery;
use DomainException;
use Illuminate\Support\Facades\DB;

class RegisterFacultyArchive
{
    /**
     * Register a letter in a faculty archive with serialized sequence allocation
     * and idempotent replay protection.
     *
     * Lock order: surat -> seri_nomor (always consistent to avoid deadlocks).
     *
     * @param  array{
     *     tanggal_surat?: string|null,
     *     diterima_awal_pada?: string|null,
     *     nomor_asal?: string|null,
     *     perihal?: string|null,
     * }  $metadata
     * @return array{registrasi_id: int, surat_id: int, fakultas_id: int, nomor_arsip: string, versi: int, replay: bool}
     */
    public function handle(
        int $suratId,
        User $aktor,
        Position $jabatanPpid,
        int $expectedVersion,
        string $idempotencyKey,
        array $metadata = [],
        string $periode = '',
        string $ruangLingkupBidang = 'ALL',
    ): array {
        $kunciBersih = trim($idempotencyKey);
        if ($kunciBersih === '') {
            throw new DomainException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        if (! $aktor->penugasanAktif($jabatanPpid)->exists() || $jabatanPpid->jenis_jabatan !== 'ppid') {
            throw new DomainException('Registrasi arsip hanya dapat dilakukan oleh petugas PPID aktif.');
        }

        $fakultasId = (int) $jabatanPpid->unit_id;
        $periodeAktif = $periode !== '' ? $periode : now('Asia/Jakarta')->format('Y');
        $payloadHash = hash('sha256', json_encode([
            'surat_id' => $suratId,
            'fakultas_id' => $fakultasId,
            'expected_version' => $expectedVersion,
            'periode' => $periodeAktif,
            'ruang_lingkup_bidang' => $ruangLingkupBidang,
            'metadata' => $metadata,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use (
            $suratId,
            $aktor,
            $jabatanPpid,
            $fakultasId,
            $expectedVersion,
            $kunciBersih,
            $payloadHash,
            $metadata,
            $periodeAktif,
            $ruangLingkupBidang,
        ): array {
            $existingKey = IdempotencyKey::query()
                ->where('user_id', $aktor->id)
                ->where('jabatan_id', $jabatanPpid->id)
                ->where('operasi', 'registrasi_arsip')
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

            // Lock order 1: surat
            $surat = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            if ($surat->versi !== $expectedVersion) {
                throw new VersionConflictException('Versi surat sudah berubah. Muat ulang sebelum registrasi.');
            }

            $alreadyRegistered = FacultyRegistration::query()
                ->where('surat_id', $surat->id)
                ->where('fakultas_id', $fakultasId)
                ->exists();

            if ($alreadyRegistered) {
                throw new VersionConflictException('Surat sudah terdaftar di arsip fakultas ini.');
            }

            $fakultas = Unit::query()->whereKey($fakultasId)->where('aktif', true)->firstOrFail();

            // Lock order 2: seri_nomor
            $series = NumberSeries::query()
                ->where('fakultas_id', $fakultasId)
                ->where('jenis', 'arsip_masuk')
                ->where('periode', $periodeAktif)
                ->where('ruang_lingkup_bidang', $ruangLingkupBidang)
                ->lockForUpdate()
                ->first();

            if ($series === null) {
                $series = NumberSeries::create([
                    'fakultas_id' => $fakultasId,
                    'jenis' => 'arsip_masuk',
                    'periode' => $periodeAktif,
                    'ruang_lingkup_bidang' => $ruangLingkupBidang,
                    'nomor_terakhir' => 0,
                    'dibekukan' => false,
                ]);
                $series = NumberSeries::query()->whereKey($series->id)->lockForUpdate()->firstOrFail();
            }

            if ($series->dibekukan) {
                throw new DomainException('Penomoran arsip sedang dibekukan sementara oleh administrator.');
            }

            $nextSeq = $series->nomor_terakhir + 1;
            $series->update(['nomor_terakhir' => $nextSeq]);

            $nomorArsip = sprintf('%04d/ARS.%s/%s', $nextSeq, $fakultas->kode, $periodeAktif);

            $alokasi = NumberAllocation::create([
                'seri_nomor_id' => $series->id,
                'nomor_urut' => $nextSeq,
                'nomor_lengkap' => $nomorArsip,
                'dialokasikan_oleh_user_id' => $aktor->id,
            ]);

            $registrasi = FacultyRegistration::create([
                'surat_id' => $surat->id,
                'fakultas_id' => $fakultasId,
                'seri_nomor_id' => $series->id,
                'alokasi_nomor_id' => $alokasi->id,
                'nomor_arsip' => $nomorArsip,
                'terdaftar_pada' => now('UTC'),
                'didaftarkan_oleh_user_id' => $aktor->id,
                'didaftarkan_jabatan_id' => $jabatanPpid->id,
            ]);

            $updates = [
                'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
                'versi' => $surat->versi + 1,
            ];

            if (array_key_exists('tanggal_surat', $metadata) && $metadata['tanggal_surat'] !== null) {
                $updates['tanggal_surat'] = $metadata['tanggal_surat'];
            }
            if (array_key_exists('diterima_awal_pada', $metadata) && $metadata['diterima_awal_pada'] !== null && $surat->diterima_awal_pada === null) {
                $updates['diterima_awal_pada'] = $metadata['diterima_awal_pada'];
            }
            if ($surat->diajukan_pada === null && ! isset($updates['diterima_awal_pada']) && $surat->diterima_awal_pada === null) {
                $updates['diterima_awal_pada'] = now('UTC');
            }
            if (array_key_exists('nomor_asal', $metadata) && $metadata['nomor_asal'] !== null) {
                $updates['nomor_asal'] = trim($metadata['nomor_asal']) ?: null;
            }
            if (array_key_exists('perihal', $metadata) && $metadata['perihal'] !== null && trim($metadata['perihal']) !== '') {
                $updates['perihal'] = trim($metadata['perihal']);
            }

            $surat->update($updates);

            $result = [
                'registrasi_id' => $registrasi->id,
                'surat_id' => $surat->id,
                'fakultas_id' => $fakultasId,
                'nomor_arsip' => $nomorArsip,
                'versi' => $surat->versi,
                'replay' => false,
            ];

            IdempotencyKey::create([
                'user_id' => $aktor->id,
                'jabatan_id' => $jabatanPpid->id,
                'operasi' => 'registrasi_arsip',
                'kunci' => $kunciBersih,
                'hash_payload' => $payloadHash,
                'hasil_json' => $result,
            ]);

            AuditEvent::create([
                'tabel_sasaran' => 'registrasi_fakultas',
                'sasaran_id' => $registrasi->id,
                'aksi' => 'registrasi_arsip',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanPpid->id,
                'data_sesudah_json' => $result,
                'terjadi_pada' => now('UTC'),
            ]);

            DB::afterCommit(static function () use ($fakultasId): void {
                DashboardSummaryQuery::invalidateUnit($fakultasId);
            });

            return $result;
        }, 3);
    }
}
