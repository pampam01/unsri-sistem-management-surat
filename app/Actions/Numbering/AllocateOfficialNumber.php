<?php

namespace App\Actions\Numbering;

use App\Models\NumberAllocation;
use App\Models\NumberSeries;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AllocateOfficialNumber
{
    /**
     * Allocate the next sequential official number for a series row using lockForUpdate().
     * Never uses COUNT/MAX; relies strictly on seri_nomor.nomor_terakhir so cancelled
     * allocations stay occupied and are never reused.
     */
    public function handle(
        Unit $fakultas,
        string $jenis,
        string $periode,
        User $aktor,
        string $ruangLingkupBidang = 'ALL',
        string $kodeKlasifikasi = 'SK',
        int $padLength = 4,
    ): NumberAllocation {
        $jenisClean = trim($jenis);
        $periodeClean = trim($periode);
        $ruangClean = trim($ruangLingkupBidang) !== '' ? strtoupper(trim($ruangLingkupBidang)) : 'ALL';
        $kodeClean = trim($kodeKlasifikasi);

        if ($jenisClean === '' || $periodeClean === '' || $kodeClean === '') {
            throw new InvalidArgumentException('Jenis, periode, dan kode klasifikasi nomor wajib diisi.');
        }

        if ($padLength < 1 || $padLength > 10) {
            throw new InvalidArgumentException('Panjang padding nomor harus antara 1 dan 10.');
        }

        return DB::transaction(function () use (
            $fakultas,
            $jenisClean,
            $periodeClean,
            $ruangClean,
            $kodeClean,
            $padLength,
            $aktor,
        ): NumberAllocation {
            $series = NumberSeries::query()->firstOrCreate(
                [
                    'fakultas_id' => $fakultas->id,
                    'jenis' => $jenisClean,
                    'periode' => $periodeClean,
                    'ruang_lingkup_bidang' => $ruangClean,
                ],
                [
                    'nomor_terakhir' => 0,
                    'dibekukan' => false,
                ],
            );

            $lockedSeries = NumberSeries::query()->whereKey($series->id)->lockForUpdate()->firstOrFail();

            if ($lockedSeries->dibekukan) {
                throw new DomainException("Seri nomor '{$lockedSeries->jenis}' ({$lockedSeries->ruang_lingkup_bidang}, {$lockedSeries->periode}) sedang dibekukan karena rekonsiliasi.");
            }

            $nextUrut = $lockedSeries->nomor_terakhir + 1;
            $lockedSeries->nomor_terakhir = $nextUrut;
            $lockedSeries->save();

            $urutFormatted = str_pad((string) $nextUrut, $padLength, '0', STR_PAD_LEFT);
            $segmenBidang = $ruangClean === 'ALL' ? $kodeClean : "{$kodeClean}.{$ruangClean}";
            $nomorLengkap = sprintf('%s/UN9.%s/%s/%s', $urutFormatted, $fakultas->kode, $segmenBidang, $periodeClean);

            return NumberAllocation::create([
                'seri_nomor_id' => $lockedSeries->id,
                'nomor_urut' => $nextUrut,
                'nomor_lengkap' => $nomorLengkap,
                'dialokasikan_oleh_user_id' => $aktor->id,
            ]);
        }, 3);
    }
}
