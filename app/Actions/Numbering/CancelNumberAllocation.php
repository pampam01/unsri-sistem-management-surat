<?php

namespace App\Actions\Numbering;

use App\Models\AuditEvent;
use App\Models\NumberAllocation;
use App\Models\Position;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelNumberAllocation
{
    /**
     * Cancel an allocated number with mandatory reason without rewinding seri_nomor.nomor_terakhir.
     */
    public function handle(
        int $alokasiId,
        User $aktor,
        string $alasan,
        ?Position $jabatanAktor = null,
    ): NumberAllocation {
        $alasanClean = trim($alasan);
        if ($alasanClean === '') {
            throw new InvalidArgumentException('Alasan pembatalan nomor wajib diisi.');
        }

        return DB::transaction(function () use ($alokasiId, $aktor, $alasanClean, $jabatanAktor): NumberAllocation {
            $locked = NumberAllocation::query()->whereKey($alokasiId)->lockForUpdate()->firstOrFail();

            if ($locked->dibatalkan_pada !== null) {
                throw new DomainException("Alokasi nomor {$locked->nomor_lengkap} sudah dibatalkan sebelumnya.");
            }

            $now = now('UTC');
            $locked->dibatalkan_pada = $now;
            $locked->alasan_batal = $alasanClean;
            $locked->save();

            AuditEvent::create([
                'tabel_sasaran' => 'alokasi_nomor',
                'sasaran_id' => $locked->id,
                'aksi' => 'number_allocation.cancelled',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor?->id,
                'alasan' => $alasanClean,
                'data_sebelum_json' => ['dibatalkan_pada' => null],
                'data_sesudah_json' => [
                    'nomor_lengkap' => $locked->nomor_lengkap,
                    'dibatalkan_pada' => $now->toIso8601String(),
                    'alasan_batal' => $alasanClean,
                ],
                'terjadi_pada' => $now,
            ]);

            return $locked;
        }, 3);
    }
}
