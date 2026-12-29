<?php

namespace App\Http\Controllers;

use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Unit;
use App\Queries\MonthlyRecapQuery;
use App\Support\LetterTiming;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function recap(Request $request, MonthlyRecapQuery $query): View
    {
        $fakultas = $this->resolveAuthorizedFaculty($request);

        try {
            $range = $query->parseMonthRangeWib($request->query('bulan'));
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $limit = $query->normalizeLimit($request->query('limit', 25));
        $filters = $request->only(['status_kode', 'jabatan_id']);

        $items = $query->baseQuery($fakultas, $range['start_utc'], $range['end_exclusive_utc'], $filters)
            ->orderByDesc('terdaftar_pada')
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();

        $unitIds = Unit::query()
            ->where('id', $fakultas->id)
            ->orWhere(function ($q) use ($fakultas): void {
                $q->where('jenis', Unit::JENIS_PRODI)->where('induk_id', $fakultas->id);
            })
            ->pluck('id')
            ->all();

        $positions = Position::query()
            ->whereIn('unit_id', $unitIds)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $statuses = LetterStatus::query()->aktif()->orderBy('urutan')->get(['id', 'kode', 'nama']);

        return view('reports.recap', [
            'fakultas' => $fakultas,
            'range' => $range,
            'items' => $items,
            'positions' => $positions,
            'statuses' => $statuses,
            'limit' => $limit,
            'filters' => $filters,
        ]);
    }

    public function exportCsv(Request $request, MonthlyRecapQuery $query): StreamedResponse
    {
        $fakultas = $this->resolveAuthorizedFaculty($request);

        try {
            $range = $query->parseMonthRangeWib($request->query('bulan'));
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $filters = $request->only(['status_kode', 'jabatan_id']);
        $baseQuery = $query->baseQuery($fakultas, $range['start_utc'], $range['end_exclusive_utc'], $filters)
            ->orderBy('id');

        $filename = sprintf('rekap-surat-%s-%s.csv', strtolower($fakultas->kode), $range['bulan']);

        return response()->streamDownload(function () use ($baseQuery): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Nomor Arsip',
                'Nomor Asal',
                'Tanggal Surat',
                'Terdaftar (WIB)',
                'Pengirim',
                'Perihal',
                'Sifat',
                'Status',
                'Klasifikasi',
                'Umur Global',
            ], ',', '"', '');

            $baseQuery->chunkById(200, function ($rows) use ($handle): void {
                foreach ($rows as $reg) {
                    $surat = $reg->surat;
                    $umur = $surat !== null
                        ? LetterTiming::formatDurasi(LetterTiming::umurGlobalDetik($surat))
                        : '-';

                    fputcsv($handle, [
                        MonthlyRecapQuery::csvSafe($reg->nomor_arsip),
                        MonthlyRecapQuery::csvSafe($surat?->nomor_asal ?? '-'),
                        MonthlyRecapQuery::csvSafe($surat?->tanggal_surat?->format('Y-m-d') ?? '-'),
                        MonthlyRecapQuery::csvSafe(LetterTiming::formatWib($reg->terdaftar_pada)),
                        MonthlyRecapQuery::csvSafe($surat?->nama_pengirim ?? '-'),
                        MonthlyRecapQuery::csvSafe($surat?->perihal ?? '-'),
                        MonthlyRecapQuery::csvSafe($surat?->sifat?->nama ?? '-'),
                        MonthlyRecapQuery::csvSafe($surat?->status?->nama ?? '-'),
                        MonthlyRecapQuery::csvSafe($surat?->klasifikasi?->nama ?? '-'),
                        MonthlyRecapQuery::csvSafe($umur),
                    ], ',', '"', '');
                }
            }, 'id');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function dispositionPrint(Request $request, Letter $surat): View
    {
        $fakultas = $this->resolveAuthorizedFaculty($request);

        $registrasi = FacultyRegistration::query()
            ->where('surat_id', $surat->id)
            ->where('fakultas_id', $fakultas->id)
            ->first();

        if ($registrasi === null) {
            abort(403, 'Anda tidak memiliki izin untuk mencetak lembar disposisi surat ini.');
        }

        $surat->load([
            'sifat:id,kode,nama',
            'status:id,kode,nama',
            'klasifikasi:id,kode,nama',
            'perpindahan.pengirimJabatan:id,nama',
            'perpindahan.penerimaJabatan:id,nama',
            'perpindahan.instruksi:id,nama',
        ]);

        return view('reports.disposition-print', [
            'fakultas' => $fakultas,
            'registrasi' => $registrasi,
            'surat' => $surat,
        ]);
    }

    private function resolveAuthorizedFaculty(Request $request): Unit
    {
        $user = $request->user();
        if ($user === null || $user->jabatan_aktif_id === null) {
            abort(403, 'Jabatan aktif belum dipilih.');
        }

        $position = Position::query()->with('unit')->find($user->jabatan_aktif_id);
        if ($position === null || ! $user->penugasanAktif($position)->exists()) {
            abort(403, 'Penugasan aktif tidak ditemukan atau sudah dicabut.');
        }

        $unit = $position->unit;
        if ($unit === null || ! $unit->aktif) {
            abort(403, 'Unit kerja tidak aktif.');
        }

        if ($unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null) {
            $parent = Unit::query()->whereKey($unit->induk_id)->where('aktif', true)->first();
            if ($parent === null) {
                abort(403, 'Fakultas induk tidak aktif.');
            }

            return $parent;
        }

        return $unit;
    }
}
