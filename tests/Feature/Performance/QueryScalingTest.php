<?php

namespace Tests\Feature\Performance;

use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\NumberSeries;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueryScalingTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $ppidPos;

    private Position $deanPos;

    private User $deanUser;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow('2026-12-29 03:00:00');
        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);
        $this->ppidPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'PPID FT', 'jenis_jabatan' => 'ppid', 'aktif' => true]);
        $this->deanPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'Dekan FT', 'jenis_jabatan' => 'dean', 'aktif' => true]);

        $emp = Employee::create(['nama_lengkap' => 'Dekan Uji Perf', 'aktif' => true]);
        $this->deanUser = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => 'dean_t31',
            'email' => 'dean_t31@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
            'jabatan_aktif_id' => $this->deanPos->id,
        ]);

        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $this->deanPos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        $this->seedSyntheticRows(120);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_list_routes_keep_constant_sql_query_count_between_25_and_100_rows(): void
    {
        // Warm auth session and user relations outside measured counts.
        $this->actingAs($this->deanUser);
        $this->get(route('letters.tasks', ['limit' => 25]))->assertOk();

        $tasks25 = $this->countQueries(route('letters.tasks', ['limit' => 25]));
        $tasks100 = $this->countQueries(route('letters.tasks', ['limit' => 100]));
        $this->assertSame($tasks25, $tasks100, "Tugas Saya has N+1 queries (25 rows: {$tasks25}, 100 rows: {$tasks100}).");

        $incoming25 = $this->countQueries(route('letters.incoming', ['limit' => 25]));
        $incoming100 = $this->countQueries(route('letters.incoming', ['limit' => 100]));
        $this->assertSame($incoming25, $incoming100, "Surat Masuk has N+1 queries (25 rows: {$incoming25}, 100 rows: {$incoming100}).");

        $recap25 = $this->countQueries(route('reports.recap', ['bulan' => '2026-12', 'limit' => 25]));
        $recap100 = $this->countQueries(route('reports.recap', ['bulan' => '2026-12', 'limit' => 100]));
        $this->assertSame($recap25, $recap100, "Rekap Bulanan has N+1 queries (25 rows: {$recap25}, 100 rows: {$recap100}).");

        // Warm dashboard cache uses strictly fewer SQL queries than cold dashboard.
        $dashCold = $this->countQueries(route('dashboard'));
        $dashWarm = $this->countQueries(route('dashboard'));
        $this->assertLessThan($dashCold, $dashWarm, "Dashboard warm cache ({$dashWarm}) should use fewer queries than cold ({$dashCold}).");

        // Outgoing register route stays bounded (constant query count regardless of 50 rows).
        $outgoingQueries = $this->countQueries(route('outgoing.index', ['jenis' => 'sk_dekan']));
        $this->assertLessThanOrEqual(15, $outgoingQueries, "Outgoing register executed too many queries ({$outgoingQueries}).");
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $res = $this->get($url);
        $res->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    private function seedSyntheticRows(int $total): void
    {
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();
        $series = NumberSeries::create([
            'fakultas_id' => $this->ft->id,
            'jenis' => 'arsip_fakultas',
            'periode' => '2026',
            'ruang_lingkup_bidang' => 'ALL',
            'nomor_terakhir' => $total,
            'dibekukan' => false,
        ]);

        $base = Carbon::create(2026, 12, 10, 2, 0, 0, 'UTC');

        for ($i = 1; $i <= $total; $i++) {
            $ts = $base->copy()->addMinutes($i)->toDateTimeString();
            $nomorArsip = sprintf('%04d/ARS.FT/2026', $i);

            $suratId = DB::table('surat')->insertGetId([
                'fakultas_asal_id' => $this->ft->id,
                'sifat_id' => $biasa->id,
                'status_id' => $inProgress->id,
                'kategori_pengirim' => 'eksternal',
                'nama_pengirim' => "Pengirim {$i}",
                'nomor_asal' => "PERF/{$i}/2026",
                'diajukan_pada' => $ts,
                'perihal' => "Surat Uji Perf {$i}",
                'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
                'versi' => 1,
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);

            $alokasiId = DB::table('alokasi_nomor')->insertGetId([
                'seri_nomor_id' => $series->id,
                'nomor_urut' => $i,
                'nomor_lengkap' => $nomorArsip,
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);

            DB::table('registrasi_fakultas')->insert([
                'surat_id' => $suratId,
                'fakultas_id' => $this->ft->id,
                'seri_nomor_id' => $series->id,
                'alokasi_nomor_id' => $alokasiId,
                'nomor_arsip' => $nomorArsip,
                'terdaftar_pada' => $ts,
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);

            DB::table('perpindahan_surat')->insert([
                'surat_id' => $suratId,
                'pengirim_jabatan_id' => $this->ppidPos->id,
                'penerima_jabatan_id' => $this->deanPos->id,
                'jenis_aksi' => 'teruskan',
                'diterima_pada' => $ts,
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);

            DB::table('surat_keluar')->insert([
                'fakultas_id' => $this->ft->id,
                'jenis_register' => 'sk_dekan',
                'nomor_urut' => $i,
                'kode' => 'SK',
                'nomor_surat' => sprintf('%04d/UN9.FT/SK/2026', $i),
                'tanggal_keluar' => '2026-12-20',
                'tentang' => "SK Perf {$i}",
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
        }
    }
}
