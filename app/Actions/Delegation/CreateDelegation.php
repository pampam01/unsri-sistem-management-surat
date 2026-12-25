<?php

namespace App\Actions\Delegation;

use App\Models\Delegation;
use App\Models\Employee;
use App\Models\Position;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateDelegation
{
    /**
     * @param  list<string>  $izinTerbatas
     */
    public function handle(
        int $jabatanId,
        int $pemberiPegawaiId,
        int $penggantiPegawaiId,
        array $izinTerbatas,
        CarbonInterface $mulaiPada,
        CarbonInterface $berakhirPada,
        string $alasan,
        ?int $dibuatOlehUserId = null,
    ): Delegation {
        $alasanBersih = trim($alasan);
        $izinBersih = array_values(array_unique(array_filter(array_map('trim', $izinTerbatas))));

        if ($pemberiPegawaiId === $penggantiPegawaiId) {
            throw new InvalidArgumentException('Pegawai tidak dapat mendelegasikan jabatan kepada diri sendiri.');
        }

        if ($berakhirPada->lessThanOrEqualTo($mulaiPada)) {
            throw new InvalidArgumentException('Waktu berakhir delegasi harus lebih besar dari waktu mulai.');
        }

        if ($izinBersih === []) {
            throw new InvalidArgumentException('Minimal satu izin terbatas wajib ditentukan.');
        }

        if ($alasanBersih === '') {
            throw new InvalidArgumentException('Alasan delegasi wajib diisi.');
        }

        $mulaiUtc = $mulaiPada->copy()->setTimezone('UTC')->toDateTimeString();
        $berakhirUtc = $berakhirPada->copy()->setTimezone('UTC')->toDateTimeString();

        return DB::transaction(function () use (
            $jabatanId,
            $pemberiPegawaiId,
            $penggantiPegawaiId,
            $izinBersih,
            $mulaiUtc,
            $berakhirUtc,
            $alasanBersih,
            $dibuatOlehUserId,
        ): Delegation {
            // Lock the parent position row to serialize overlapping period checks.
            $jabatan = Position::query()->whereKey($jabatanId)->lockForUpdate()->firstOrFail();

            if (! $jabatan->aktif) {
                throw new DomainException('Jabatan tidak aktif tidak dapat didelegasikan.');
            }

            if (! Employee::query()->whereKey($pemberiPegawaiId)->where('aktif', true)->exists()) {
                throw new DomainException('Pegawai pemberi delegasi tidak aktif.');
            }

            if (! Employee::query()->whereKey($penggantiPegawaiId)->where('aktif', true)->exists()) {
                throw new DomainException('Pegawai pengganti delegasi tidak aktif.');
            }

            $tumpangTindih = Delegation::query()
                ->where('jabatan_id', $jabatanId)
                ->whereNull('dicabut_pada')
                ->where('mulai_pada', '<', $berakhirUtc)
                ->where('berakhir_pada', '>', $mulaiUtc)
                ->exists();

            if ($tumpangTindih) {
                throw new DomainException('Periode delegasi bertumpuk dengan delegasi aktif lain pada jabatan yang sama.');
            }

            $this->pastikanTidakAdaSiklus($pemberiPegawaiId, $penggantiPegawaiId, $mulaiUtc, $berakhirUtc);

            return Delegation::create([
                'jabatan_id' => $jabatanId,
                'pemberi_pegawai_id' => $pemberiPegawaiId,
                'pengganti_pegawai_id' => $penggantiPegawaiId,
                'izin_terbatas' => $izinBersih,
                'mulai_pada' => $mulaiUtc,
                'berakhir_pada' => $berakhirUtc,
                'alasan' => $alasanBersih,
                'dibuat_oleh_user_id' => $dibuatOlehUserId,
            ]);
        }, 3);
    }

    private function pastikanTidakAdaSiklus(
        int $pemberiId,
        int $penggantiId,
        string $mulaiUtc,
        string $berakhirUtc,
    ): void {
        $queue = [$penggantiId];
        $visited = [];

        while ($queue !== []) {
            $current = array_shift($queue);

            if ($current === $pemberiId) {
                throw new DomainException('Terdeteksi siklus delegasi antar pegawai pada periode tersebut.');
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            $nextTargets = Delegation::query()
                ->where('pemberi_pegawai_id', $current)
                ->whereNull('dicabut_pada')
                ->where('mulai_pada', '<', $berakhirUtc)
                ->where('berakhir_pada', '>', $mulaiUtc)
                ->pluck('pengganti_pegawai_id')
                ->all();

            foreach ($nextTargets as $nextId) {
                if (! isset($visited[$nextId])) {
                    $queue[] = (int) $nextId;
                }
            }
        }
    }
}
