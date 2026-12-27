<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LetterTransfer;
use Carbon\CarbonInterface;

class LetterTiming
{
    public static function formatWib(?CarbonInterface $utc): string
    {
        if ($utc === null) {
            return '-';
        }

        $tz = (string) config('esurat.display_timezone', 'Asia/Jakarta');

        return $utc->copy()->setTimezone($tz)->format('d/m/Y H:i').' WIB';
    }

    /**
     * Global age starts at diajukan_pada or diterima_awal_pada (NEVER tanggal_surat),
     * stops at selesai_pada, and excludes completed pause duration (total_jeda_detik).
     */
    public static function umurGlobalDetik(Letter $surat, ?CarbonInterface $sekarang = null): int
    {
        $mulai = $surat->diajukan_pada ?? $surat->diterima_awal_pada;
        if ($mulai === null) {
            return 0;
        }

        $akhir = $surat->selesai_pada ?? $sekarang ?? now('UTC');
        $selisih = $mulai->diffInSeconds($akhir, false) - $surat->total_jeda_detik;

        return max(0, (int) $selisih);
    }

    /**
     * Time to first read in seconds; null means unread ("Belum dibaca").
     */
    public static function waktuSebelumDibacaDetik(LetterTransfer $transfer): ?int
    {
        if ($transfer->dibaca_pertama_pada === null) {
            return null;
        }

        return max(0, (int) $transfer->diterima_pada->diffInSeconds($transfer->dibaca_pertama_pada, false));
    }

    public static function durasiPenangananDetik(LetterTransfer $transfer, ?CarbonInterface $sekarang = null): int
    {
        $akhir = $transfer->keluar_pada ?? $sekarang ?? now('UTC');

        return max(0, (int) $transfer->diterima_pada->diffInSeconds($akhir, false));
    }

    public static function formatDurasi(int $detik): string
    {
        $detik = max(0, $detik);
        if ($detik < 60) {
            return '< 1 mnt';
        }

        $menitTotal = intdiv($detik, 60);
        $hari = intdiv($menitTotal, 1440);
        $jam = intdiv($menitTotal % 1440, 60);
        $menit = $menitTotal % 60;

        if ($hari > 0) {
            return "{$hari} hr {$jam} jam";
        }
        if ($jam > 0) {
            return "{$jam} jam {$menit} mnt";
        }

        return "{$menit} mnt";
    }
}
