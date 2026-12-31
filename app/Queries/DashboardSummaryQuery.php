<?php

namespace App\Queries;

use App\Models\FacultyRegistration;
use App\Models\LetterTransfer;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use App\Support\LetterTiming;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardSummaryQuery
{
    private const CACHE_TTL_SECONDS = 300;

    /**
     * Build a strictly scoped dashboard summary for an active user position.
     * Permissions are ALWAYS verified live before consulting cache.
     *
     * @return array<string, mixed>
     */
    public function summary(User $user, ?Position $jabatan): array
    {
        if ($jabatan === null) {
            return $this->emptySummary();
        }

        $activeRoleIds = $user->penugasanAktif($jabatan)
            ->pluck('peran_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($activeRoleIds === []) {
            return $this->emptySummary();
        }

        $unit = Unit::query()->find($jabatan->unit_id);
        if ($unit === null || ! $unit->aktif) {
            return $this->emptySummary();
        }

        $fakultasId = $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? (int) $unit->induk_id
            : (int) $unit->id;

        $tz = (string) config('esurat.display_timezone', 'Asia/Jakarta');
        $nowWib = Carbon::now($tz);
        $periodeYm = $nowWib->format('Y-m');
        $accessVer = self::accessVersion($fakultasId);
        $roleHash = substr(hash('sha256', implode(',', $activeRoleIds)), 0, 12);

        $cacheKey = sprintf(
            'dashboard:summary:u%d:j%d:f%d:r%s:v%s:p%s',
            $user->id,
            $jabatan->id,
            $fakultasId,
            $roleHash,
            $accessVer,
            $periodeYm,
        );

        return Cache::remember(
            $cacheKey,
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->computeSummary($jabatan->id, $fakultasId, $nowWib),
        );
    }

    public static function invalidateUnit(int $fakultasId): void
    {
        if ($fakultasId <= 0) {
            return;
        }

        Cache::forever(self::versionKey($fakultasId), (string) Str::uuid());
    }

    public static function invalidatePositionFaculty(?int $positionId): void
    {
        if ($positionId === null || $positionId <= 0) {
            return;
        }

        $unit = Unit::query()
            ->whereIn('id', Position::query()->whereKey($positionId)->select('unit_id'))
            ->first(['id', 'jenis', 'induk_id']);

        if ($unit === null) {
            return;
        }

        $fakultasId = $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? (int) $unit->induk_id
            : (int) $unit->id;

        self::invalidateUnit($fakultasId);
    }

    private static function accessVersion(int $fakultasId): string
    {
        $key = self::versionKey($fakultasId);
        $existing = Cache::get($key);
        if (is_string($existing) && $existing !== '') {
            return $existing;
        }

        $initial = 'init';
        Cache::forever($key, $initial);

        return $initial;
    }

    private static function versionKey(int $fakultasId): string
    {
        return "dashboard:ver:f{$fakultasId}";
    }

    /**
     * @return array<string, mixed>
     */
    private function computeSummary(int $jabatanId, int $fakultasId, Carbon $nowWib): array
    {
        $todayStartUtc = $nowWib->copy()->startOfDay()->setTimezone('UTC');
        $todayEndUtc = $nowWib->copy()->endOfDay()->setTimezone('UTC');
        $yearStartUtc = $nowWib->copy()->startOfYear()->setTimezone('UTC');
        $yearEndUtc = $nowWib->copy()->endOfYear()->setTimezone('UTC');

        $todayDate = $nowWib->toDateString();
        $monthStartDate = $nowWib->copy()->startOfMonth()->toDateString();
        $monthEndDate = $nowWib->copy()->endOfMonth()->toDateString();
        $yearStartDate = $nowWib->copy()->startOfYear()->toDateString();
        $yearEndDate = $nowWib->copy()->endOfYear()->toDateString();

        $masukHariIni = FacultyRegistration::query()
            ->where('fakultas_id', $fakultasId)
            ->whereBetween('terdaftar_pada', [$todayStartUtc, $todayEndUtc])
            ->count();

        $masukTahunIni = FacultyRegistration::query()
            ->where('fakultas_id', $fakultasId)
            ->whereBetween('terdaftar_pada', [$yearStartUtc, $yearEndUtc])
            ->count();

        $keluarHariIni = OutgoingLetter::query()
            ->where('fakultas_id', $fakultasId)
            ->whereNull('dibatalkan_pada')
            ->whereDate('tanggal_keluar', $todayDate)
            ->count();

        $keluarTahunIni = OutgoingLetter::query()
            ->where('fakultas_id', $fakultasId)
            ->whereNull('dibatalkan_pada')
            ->whereBetween('tanggal_keluar', [$yearStartDate, $yearEndDate])
            ->count();

        $tugasMenunggu = LetterTransfer::query()
            ->where('penerima_jabatan_id', $jabatanId)
            ->whereNull('keluar_pada')
            ->count();

        $distribusiStatus = DB::table('registrasi_fakultas as rf')
            ->join('surat as s', 's.id', '=', 'rf.surat_id')
            ->join('status_surat as st', 'st.id', '=', 's.status_id')
            ->where('rf.fakultas_id', $fakultasId)
            ->selectRaw('st.kode, st.nama, COUNT(DISTINCT rf.surat_id) as jumlah')
            ->groupBy('st.kode', 'st.nama', 'st.urutan')
            ->orderBy('st.urutan')
            ->get()
            ->map(static fn (object $row): array => [
                'kode' => (string) $row->kode,
                'nama' => (string) $row->nama,
                'jumlah' => (int) $row->jumlah,
            ])
            ->all();

        $unitIdsInFaculty = Unit::query()
            ->where('id', $fakultasId)
            ->orWhere(function ($q) use ($fakultasId): void {
                $q->where('jenis', Unit::JENIS_PRODI)->where('induk_id', $fakultasId);
            })
            ->pluck('id')
            ->all();

        $distribusiJabatan = DB::table('perpindahan_surat as ps')
            ->join('jabatan as j', 'j.id', '=', 'ps.penerima_jabatan_id')
            ->whereNull('ps.keluar_pada')
            ->whereIn('j.unit_id', $unitIdsInFaculty)
            ->selectRaw('j.id as jabatan_id, j.nama, COUNT(*) as jumlah')
            ->groupBy('j.id', 'j.nama')
            ->orderByDesc('jumlah')
            ->orderBy('j.id')
            ->get()
            ->map(static fn (object $row): array => [
                'jabatan_id' => (int) $row->jabatan_id,
                'nama' => (string) $row->nama,
                'jumlah' => (int) $row->jumlah,
            ])
            ->all();

        $tz = (string) config('esurat.display_timezone', 'Asia/Jakarta');
        $masukPerBulan = array_fill(1, 12, 0);
        $masukBulananRows = DB::table('registrasi_fakultas')
            ->where('fakultas_id', $fakultasId)
            ->whereBetween('terdaftar_pada', [$yearStartUtc, $yearEndUtc])
            ->get(['terdaftar_pada']);
        foreach ($masukBulananRows as $row) {
            $m = (int) Carbon::parse((string) $row->terdaftar_pada, 'UTC')->setTimezone($tz)->format('n');
            if ($m >= 1 && $m <= 12) {
                $masukPerBulan[$m]++;
            }
        }

        $typesConfig = config('outgoing_registers.types', []);
        $keluarPerBulan = [];
        foreach (range(1, 12) as $m) {
            $keluarPerBulan[$m] = array_fill_keys(array_keys($typesConfig), 0);
        }

        $keluarBulananRows = DB::table('surat_keluar')
            ->where('fakultas_id', $fakultasId)
            ->whereNull('dibatalkan_pada')
            ->whereBetween('tanggal_keluar', [$yearStartDate, $yearEndDate])
            ->selectRaw('MONTH(tanggal_keluar) as bulan, jenis_register, COUNT(*) as jumlah')
            ->groupByRaw('MONTH(tanggal_keluar), jenis_register')
            ->get();
        foreach ($keluarBulananRows as $row) {
            $m = (int) $row->bulan;
            $jenis = (string) $row->jenis_register;
            if ($m >= 1 && $m <= 12 && isset($keluarPerBulan[$m][$jenis])) {
                $keluarPerBulan[$m][$jenis] = (int) $row->jumlah;
            }
        }

        $rekapKeluarBulanan = DB::table('surat_keluar')
            ->where('fakultas_id', $fakultasId)
            ->whereNull('dibatalkan_pada')
            ->whereBetween('tanggal_keluar', [$monthStartDate, $monthEndDate])
            ->selectRaw('jenis_register, COUNT(*) as jumlah')
            ->groupBy('jenis_register')
            ->orderBy('jenis_register')
            ->get()
            ->map(static fn (object $row): array => [
                'jenis_register' => (string) $row->jenis_register,
                'label' => (string) ($typesConfig[$row->jenis_register]['label'] ?? $row->jenis_register),
                'jumlah' => (int) $row->jumlah,
            ])
            ->all();

        $suratTerbaru = FacultyRegistration::query()
            ->with(['surat:id,perihal,status_id', 'surat.status:id,kode,nama'])
            ->where('fakultas_id', $fakultasId)
            ->orderByDesc('terdaftar_pada')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(static function (object $reg): array {
                $surat = $reg->surat ?? null;
                $status = $surat?->status ?? null;

                return [
                    'surat_id' => (int) $reg->surat_id,
                    'nomor_arsip' => (string) $reg->nomor_arsip,
                    'perihal' => (string) ($surat?->perihal ?? '-'),
                    'status_kode' => (string) ($status?->kode ?? 'in_progress'),
                    'status_nama' => (string) ($status?->nama ?? '-'),
                    'terdaftar_wib' => LetterTiming::formatWib($reg->terdaftar_pada),
                ];
            })
            ->all();

        return [
            'fakultas_id' => $fakultasId,
            'tahun' => (int) $nowWib->format('Y'),
            'periode_label' => $nowWib->translatedFormat('F Y'),
            'masuk_hari_ini' => $masukHariIni,
            'masuk_tahun_ini' => $masukTahunIni,
            'keluar_hari_ini' => $keluarHariIni,
            'keluar_tahun_ini' => $keluarTahunIni,
            'tugas_menunggu' => $tugasMenunggu,
            'distribusi_status' => $distribusiStatus,
            'distribusi_jabatan' => $distribusiJabatan,
            'masuk_per_bulan' => $masukPerBulan,
            'keluar_per_bulan' => $keluarPerBulan,
            'rekap_keluar_bulanan' => $rekapKeluarBulanan,
            'surat_terbaru' => $suratTerbaru,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(): array
    {
        return [
            'fakultas_id' => null,
            'tahun' => (int) now('Asia/Jakarta')->format('Y'),
            'periode_label' => '-',
            'masuk_hari_ini' => 0,
            'masuk_tahun_ini' => 0,
            'keluar_hari_ini' => 0,
            'keluar_tahun_ini' => 0,
            'tugas_menunggu' => 0,
            'distribusi_status' => [],
            'distribusi_jabatan' => [],
            'masuk_per_bulan' => array_fill(1, 12, 0),
            'keluar_per_bulan' => [],
            'rekap_keluar_bulanan' => [],
            'surat_terbaru' => [],
        ];
    }
}
