<?php

namespace App\Queries;

use App\Models\Assignment;
use App\Models\Letter;
use App\Models\Position;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RecommendPpidQuery
{
    /**
     * List active PPID positions in a faculty ordered by:
     * smallest pending queue, oldest last-assigned timestamp (nulls first), then position ID.
     *
     * @return Collection<int, array{jabatan_id: int, nama: string, jumlah_tertunda: int, terakhir_ditugaskan_pada: string|null, direkomendasikan: bool}>
     */
    public function listForFaculty(int $fakultasUnitId): Collection
    {
        $activePpidIds = Position::query()
            ->where('unit_id', $fakultasUnitId)
            ->where('jenis_jabatan', 'ppid')
            ->where('aktif', true)
            ->whereHas('unit', fn (Builder $u): Builder => $u->where('aktif', true))
            ->whereIn('id', Assignment::query()
                ->aktif()
                ->whereHas('pegawai', fn (Builder $p): Builder => $p->where('aktif', true))
                ->select('jabatan_id'))
            ->pluck('id')
            ->all();

        if ($activePpidIds === []) {
            return collect();
        }

        $stats = Letter::query()
            ->whereIn('pemegang_pra_registrasi_jabatan_id', $activePpidIds)
            ->selectRaw(
                'pemegang_pra_registrasi_jabatan_id AS jabatan_id, '.
                'SUM(CASE WHEN tahap_pra_registrasi = ? THEN 1 ELSE 0 END) AS jumlah_tertunda, '.
                'MAX(updated_at) AS terakhir_ditugaskan_pada',
                [Letter::TAHAP_MENUNGGU_PPID]
            )
            ->groupBy('pemegang_pra_registrasi_jabatan_id')
            ->get()
            ->keyBy('jabatan_id');

        $rows = Position::query()
            ->whereIn('id', $activePpidIds)
            ->get(['id', 'nama'])
            ->map(function (object $pos) use ($stats): array {
                $stat = $stats->get($pos->id);

                return [
                    'jabatan_id' => (int) $pos->id,
                    'nama' => (string) $pos->nama,
                    'jumlah_tertunda' => $stat !== null ? (int) $stat->jumlah_tertunda : 0,
                    'terakhir_ditugaskan_pada' => $stat?->terakhir_ditugaskan_pada,
                    'direkomendasikan' => false,
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['jumlah_tertunda'] !== $b['jumlah_tertunda']) {
                    return $a['jumlah_tertunda'] <=> $b['jumlah_tertunda'];
                }

                // Null (never assigned) comes first as longest-idle tie-breaker.
                if ($a['terakhir_ditugaskan_pada'] !== $b['terakhir_ditugaskan_pada']) {
                    if ($a['terakhir_ditugaskan_pada'] === null) {
                        return -1;
                    }
                    if ($b['terakhir_ditugaskan_pada'] === null) {
                        return 1;
                    }

                    return $a['terakhir_ditugaskan_pada'] <=> $b['terakhir_ditugaskan_pada'];
                }

                return $a['jabatan_id'] <=> $b['jabatan_id'];
            })
            ->values();

        return $rows->map(function (array $row, int $index): array {
            $row['direkomendasikan'] = $index === 0;

            return $row;
        });
    }

    /**
     * Quick availability check used by submission/forwarding actions.
     */
    public function isSelectablePpid(int $jabatanId, int $fakultasUnitId): bool
    {
        return Position::query()
            ->whereKey($jabatanId)
            ->where('unit_id', $fakultasUnitId)
            ->where('jenis_jabatan', 'ppid')
            ->where('aktif', true)
            ->whereHas('unit', fn (Builder $u): Builder => $u->where('aktif', true))
            ->whereIn('id', Assignment::query()
                ->aktif()
                ->whereHas('pegawai', fn (Builder $p): Builder => $p->where('aktif', true))
                ->select('jabatan_id'))
            ->exists();
    }
}
