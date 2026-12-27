<?php

namespace App\Actions\Letter;

use App\Exceptions\VersionConflictException;
use App\Models\AuditEvent;
use App\Models\FacultyRegistration;
use App\Models\IdempotencyKey;
use App\Models\Letter;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class TransferLetter
{
    /**
     * Atomically transfer active custody of a letter from the current open holder
     * to a new active recipient position.
     *
     * Closes the previous transfer BEFORE inserting its successor to satisfy
     * uq_perpindahan_surat_terbuka.
     *
     * @param  list<int>  $instruksiIds
     * @return array{perpindahan_id: int, surat_id: int, penerima_jabatan_id: int, versi: int, replay: bool}
     */
    public function handle(
        int $suratId,
        User $aktor,
        Position $jabatanAktor,
        Position $jabatanPenerima,
        int $expectedVersion,
        string $idempotencyKey,
        array $instruksiIds = [],
        ?string $catatan = null,
        string $jenisAksi = LetterTransfer::AKSI_TERUSKAN,
        string $statusKode = 'forwarded',
    ): array {
        $kunciBersih = trim($idempotencyKey);
        if ($kunciBersih === '') {
            throw new DomainException('Kunci idempotensi wajib disediakan.');
        }

        if (! $aktor->penugasanAktif($jabatanAktor)->exists()) {
            throw new DomainException('Pengirim tidak memiliki penugasan aktif pada jabatan tersebut.');
        }

        $penerimaAktif = Position::query()
            ->whereKey($jabatanPenerima->id)
            ->where('aktif', true)
            ->exists();
        if (! $penerimaAktif) {
            throw new DomainException('Jabatan penerima tidak aktif.');
        }

        $instruksiBersih = array_values(array_unique(array_map('intval', $instruksiIds)));
        sort($instruksiBersih);

        $catatanBersih = $catatan !== null ? (trim($catatan) ?: null) : null;
        $payloadHash = hash('sha256', json_encode([
            'surat_id' => $suratId,
            'penerima_jabatan_id' => $jabatanPenerima->id,
            'expected_version' => $expectedVersion,
            'instruksi_ids' => $instruksiBersih,
            'catatan' => $catatanBersih,
            'jenis_aksi' => $jenisAksi,
            'status_kode' => $statusKode,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use (
            $suratId,
            $aktor,
            $jabatanAktor,
            $jabatanPenerima,
            $expectedVersion,
            $kunciBersih,
            $payloadHash,
            $instruksiBersih,
            $catatanBersih,
            $jenisAksi,
            $statusKode,
        ): array {
            $existingKey = IdempotencyKey::query()
                ->where('user_id', $aktor->id)
                ->where('jabatan_id', $jabatanAktor->id)
                ->where('operasi', 'kirim_surat')
                ->where('kunci', $kunciBersih)
                ->lockForUpdate()
                ->first();

            if ($existingKey !== null) {
                if ($existingKey->hash_payload !== $payloadHash) {
                    throw new VersionConflictException('Kunci idempotensi dipakai ulang dengan payload berbeda.');
                }

                $hasil = $existingKey->hasil_json ?? [];
                $hasil['replay'] = true;

                return $hasil;
            }

            $surat = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            if ($surat->versi !== $expectedVersion) {
                throw new VersionConflictException('Versi surat sudah berubah. Muat ulang sebelum mengirim.');
            }

            if ($surat->selesai_pada !== null) {
                throw new VersionConflictException('Surat sudah selesai dan tidak dapat diteruskan.');
            }

            if ($surat->tahap_pra_registrasi !== Letter::TAHAP_TERDAFTAR) {
                throw new DomainException('Surat harus terdaftar di arsip fakultas sebelum diteruskan.');
            }

            // Spec §2.5: unregistered target faculties must be entered through an active PPID of that faculty.
            $targetUnit = Unit::query()->whereKey($jabatanPenerima->unit_id)->firstOrFail();
            $targetFacultyId = $targetUnit->jenis === Unit::JENIS_PRODI && $targetUnit->induk_id !== null
                ? (int) $targetUnit->induk_id
                : (int) $targetUnit->id;

            $alreadyRegisteredInTargetFaculty = FacultyRegistration::query()
                ->where('surat_id', $surat->id)
                ->where('fakultas_id', $targetFacultyId)
                ->exists();

            if (! $alreadyRegisteredInTargetFaculty && $jabatanPenerima->jenis_jabatan !== 'ppid') {
                throw new DomainException('Pengiriman pertama ke fakultas tujuan wajib melalui PPID fakultas tujuan.');
            }

            $openTransfer = LetterTransfer::query()
                ->where('surat_id', $surat->id)
                ->whereNull('keluar_pada')
                ->lockForUpdate()
                ->first();

            if ($openTransfer !== null && (int) $openTransfer->penerima_jabatan_id !== (int) $jabatanAktor->id) {
                throw new DomainException('Hanya pemegang aktif saat ini yang dapat meneruskan surat.');
            }

            $now = now('UTC');

            // Close old custody FIRST so generated column surat_terbuka_id becomes NULL.
            if ($openTransfer !== null) {
                $openTransfer->update(['keluar_pada' => $now]);
            }

            $newTransfer = LetterTransfer::create([
                'surat_id' => $surat->id,
                'pengirim_jabatan_id' => $jabatanAktor->id,
                'penerima_jabatan_id' => $jabatanPenerima->id,
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor->id,
                'jenis_aksi' => $jenisAksi,
                'catatan' => $catatanBersih,
                'diterima_pada' => $now,
            ]);

            if ($instruksiBersih !== []) {
                $newTransfer->instruksi()->attach($instruksiBersih);
            }

            $status = LetterStatus::query()->where('kode', $statusKode)->firstOrFail();
            $versiBaru = $surat->versi + 1;

            $surat->update([
                'status_id' => $status->id,
                'versi' => $versiBaru,
            ]);

            $result = [
                'perpindahan_id' => $newTransfer->id,
                'surat_id' => $surat->id,
                'penerima_jabatan_id' => $jabatanPenerima->id,
                'versi' => $versiBaru,
                'replay' => false,
            ];

            IdempotencyKey::create([
                'user_id' => $aktor->id,
                'jabatan_id' => $jabatanAktor->id,
                'operasi' => 'kirim_surat',
                'kunci' => $kunciBersih,
                'hash_payload' => $payloadHash,
                'hasil_json' => $result,
            ]);

            AuditEvent::create([
                'tabel_sasaran' => 'perpindahan_surat',
                'sasaran_id' => $newTransfer->id,
                'aksi' => $jenisAksi,
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor->id,
                'alasan' => $catatanBersih,
                'data_sebelum_json' => [
                    'pemegang_jabatan_id' => $openTransfer?->penerima_jabatan_id,
                    'versi' => $expectedVersion,
                ],
                'data_sesudah_json' => $result,
                'terjadi_pada' => $now,
            ]);

            return $result;
        }, 3);
    }
}
