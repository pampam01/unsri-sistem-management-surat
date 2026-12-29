<?php

namespace App\Queries;

use App\Models\FacultyRegistration;
use App\Models\LetterTransfer;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class MonthlyRecapQuery
{
    public const ALLOWED_LIMITS = [25, 50, 75, 100, 500];

    /**
     * Parse a YYYY-MM month string strictly in display timezone (Asia/Jakarta / WIB)
     * and convert to a half-open UTC range [start_utc, end_exclusive_utc).
     *
     * @return array{bulan: string, label: string, start_utc: Carbon, end_exclusive_utc: Carbon}
     */
    public function parseMonthRangeWib(?string $bulan): array
    {
        $tz = (string) config('esurat.display_timezone', 'Asia/Jakarta');
        $raw = trim((string) $bulan);

        if ($raw === '') {
            $startWib = Carbon::now($tz)->startOfMonth();
        } else {
            if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw) !== 1) {
                throw new InvalidArgumentException('Format bulan harus YYYY-MM.');
            }

            $parsed = Carbon::createFromFormat('!Y-m', $raw, $tz);
            if ($parsed === false) {
                throw new InvalidArgumentException('Format bulan tidak valid.');
            }

            $startWib = $parsed->startOfMonth();
        }

        $endExclusiveWib = $startWib->copy()->addMonthNoOverflow()->startOfMonth();

        return [
            'bulan' => $startWib->format('Y-m'),
            'label' => $startWib->translatedFormat('F Y'),
            'start_utc' => $startWib->copy()->setTimezone('UTC'),
            'end_exclusive_utc' => $endExclusiveWib->copy()->setTimezone('UTC'),
        ];
    }

    /**
     * Build the base query strictly scoped to an authorized faculty unit.
     *
     * @param  array{status_kode?: string|null, jabatan_id?: int|string|null}  $filters
     */
    public function baseQuery(
        Unit $fakultas,
        Carbon $startUtc,
        Carbon $endExclusiveUtc,
        array $filters = [],
    ): Builder {
        $query = FacultyRegistration::query()
            ->with([
                'surat:id,perihal,nomor_asal,nama_pengirim,tanggal_surat,diajukan_pada,diterima_awal_pada,selesai_pada,total_jeda_detik,sifat_id,status_id,klasifikasi_id',
                'surat.sifat:id,kode,nama',
                'surat.status:id,kode,nama',
                'surat.klasifikasi:id,kode,nama',
            ])
            ->where('fakultas_id', $fakultas->id)
            ->where('terdaftar_pada', '>=', $startUtc)
            ->where('terdaftar_pada', '<', $endExclusiveUtc);

        $statusKode = trim((string) ($filters['status_kode'] ?? ''));
        if ($statusKode !== '') {
            $query->whereHas('surat.status', fn (Builder $s): Builder => $s->where('kode', $statusKode));
        }

        $jabatanId = (int) ($filters['jabatan_id'] ?? 0);
        if ($jabatanId > 0) {
            $query->whereIn(
                'surat_id',
                LetterTransfer::query()
                    ->where('penerima_jabatan_id', $jabatanId)
                    ->select('surat_id'),
            );
        }

        return $query;
    }

    public function normalizeLimit(mixed $limit): int
    {
        $val = (int) $limit;

        return in_array($val, self::ALLOWED_LIMITS, true) ? $val : 25;
    }

    /**
     * Neutralize spreadsheet formula injection (Excel/LibreOffice/Google Sheets).
     */
    public static function csvSafe(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text === '') {
            return '';
        }

        $trimmedLeft = ltrim($text, " \t\r\n");
        $firstChar = $trimmedLeft !== '' ? $trimmedLeft[0] : $text[0];

        if (
            in_array($firstChar, ['=', '+', '-', '@'], true)
            || str_starts_with($text, "\t")
            || str_starts_with($text, "\r")
        ) {
            return "'".$text;
        }

        return $text;
    }
}
