<?php

namespace App\Actions\Letter;

use App\Models\Assignment;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class ReturnLetter
{
    /**
     * Return a letter to its previous holder with a mandatory reason.
     * Reuses TransferLetter so custody history, idempotency, and single-holder
     * constraints stay centralized in one atomic path.
     *
     * @return array{perpindahan_id: int, surat_id: int, penerima_jabatan_id: int, versi: int, replay: bool}
     */
    public function handle(
        int $suratId,
        User $aktor,
        Position $jabatanAktor,
        int $expectedVersion,
        string $idempotencyKey,
        string $alasan,
        ?Position $jabatanEskalasi = null,
    ): array {
        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new InvalidArgumentException('Alasan pengembalian wajib diisi.');
        }

        $openTransfer = LetterTransfer::query()
            ->where('surat_id', $suratId)
            ->whereNull('keluar_pada')
            ->first();

        if ($openTransfer === null || $openTransfer->pengirim_jabatan_id === null) {
            throw new DomainException('Tidak ada posisi pemegang sebelumnya yang dapat dituju untuk pengembalian.');
        }

        $previousPosition = Position::query()->find($openTransfer->pengirim_jabatan_id);
        $previousHasActiveHolder = $previousPosition !== null
            && $previousPosition->aktif
            && Assignment::query()
                ->aktif()
                ->where('jabatan_id', $previousPosition->id)
                ->whereHas('pegawai', fn (Builder $q): Builder => $q->where('aktif', true))
                ->exists();

        if ($previousHasActiveHolder) {
            $target = $previousPosition;
            $catatan = $alasanBersih;
        } else {
            if ($jabatanEskalasi === null) {
                throw new DomainException('Pemegang sebelumnya kosong atau tidak aktif. Tentukan jabatan pengganti eskalasi.');
            }

            $target = $jabatanEskalasi;
            $catatan = '[Eskalasi pemegang sebelumnya #'.$openTransfer->pengirim_jabatan_id." nonaktif] {$alasanBersih}";
        }

        return (new TransferLetter)->handle(
            suratId: $suratId,
            aktor: $aktor,
            jabatanAktor: $jabatanAktor,
            jabatanPenerima: $target,
            expectedVersion: $expectedVersion,
            idempotencyKey: $idempotencyKey,
            instruksiIds: [],
            catatan: $catatan,
            jenisAksi: LetterTransfer::AKSI_KEMBALI,
            statusKode: 'returned',
        );
    }
}
