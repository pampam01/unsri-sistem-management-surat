<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Letter\CompleteLetter;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Queries\DashboardSummaryQuery;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardScopeTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ppidFt;

    private Position $deanFt;

    private Position $ppidFe;

    private User $ppidFtUser;

    private User $deanFtUser;

    private User $ppidFeUser;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);

        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);
        [$this->ppidFt, $this->ppidFtUser] = $this->makeActor($this->ft, 'PPID FT', 'ppid', 'ppid_ft_t28', $role);
        [$this->deanFt, $this->deanFtUser] = $this->makeActor($this->ft, 'Dekan FT', 'dean', 'dean_ft_t28', $role);
        [$this->ppidFe, $this->ppidFeUser] = $this->makeActor($this->fe, 'PPID FE', 'ppid', 'ppid_fe_t28', $role);
    }

    public function test_u17_dashboard_totals_match_seeded_scope_and_invalidate_post_commit(): void
    {
        Carbon::setTestNow('2026-12-29 03:00:00'); // 10:00 WIB

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $ftLetter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pemohon FT',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Khusus FT',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $feLetter = Letter::create([
            'fakultas_asal_id' => $this->fe->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pemohon FE',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Khusus FE',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $ftReg = (new RegisterFacultyArchive)->handle($ftLetter->id, $this->ppidFtUser, $this->ppidFt, 1, 'reg-ft-t28', [], '2026');
        (new RegisterFacultyArchive)->handle($feLetter->id, $this->ppidFeUser, $this->ppidFe, 1, 'reg-fe-t28', [], '2026');

        // 2 outgoing in FT (1 active, 1 cancelled -> must count only 1).
        OutgoingLetter::create([
            'fakultas_id' => $this->ft->id,
            'jenis_register' => 'sk_dekan',
            'nomor_urut' => 1,
            'kode' => 'SK',
            'nomor_surat' => '0001/UN9.FT/SK/2026',
            'tanggal_keluar' => '2026-12-29',
            'tentang' => 'SK Aktif FT',
        ]);
        OutgoingLetter::create([
            'fakultas_id' => $this->ft->id,
            'jenis_register' => 'sk_dekan',
            'nomor_urut' => 2,
            'kode' => 'SK',
            'nomor_surat' => '0002/UN9.FT/SK/2026',
            'tanggal_keluar' => '2026-12-29',
            'tentang' => 'SK Batal FT',
            'dibatalkan_pada' => now('UTC'),
            'alasan_batal' => 'Salah cetak',
        ]);

        $query = new DashboardSummaryQuery;

        // Warm FT and FE caches separately.
        $ftSummary = $query->summary($this->ppidFtUser, $this->ppidFt);
        $feSummary = $query->summary($this->ppidFeUser, $this->ppidFe);

        $this->assertSame(1, $ftSummary['masuk_hari_ini']);
        $this->assertSame(1, $ftSummary['keluar_hari_ini']);
        $this->assertSame(0, $ftSummary['tugas_menunggu']);
        $this->assertSame(1, $feSummary['masuk_hari_ini']);
        $this->assertSame(0, $feSummary['keluar_hari_ini']);

        // Dashboard Blade renders FT content without leaking FE subject.
        $this->actingAs($this->ppidFtUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Persuratan', false)
            ->assertSee('Surat Khusus FT', false)
            ->assertDontSee('Surat Khusus FE', false);

        // Transfer FT letter to Dekan FT -> post-commit invalidation refreshes Dekan FT count.
        $deanBefore = $query->summary($this->deanFtUser, $this->deanFt);
        $this->assertSame(0, $deanBefore['tugas_menunggu']);

        $sent = (new TransferLetter)->handle(
            suratId: $ftLetter->id,
            aktor: $this->ppidFtUser,
            jabatanAktor: $this->ppidFt,
            jabatanPenerima: $this->deanFt,
            expectedVersion: $ftReg['versi'],
            idempotencyKey: 'send-t28',
        );

        $deanAfter = $query->summary($this->deanFtUser, $this->deanFt);
        $this->assertSame(1, $deanAfter['tugas_menunggu']);

        // Complete letter -> post-commit invalidation decrements Dekan FT active task count to 0.
        (new CompleteLetter)->handle($ftLetter->id, $this->deanFtUser, $this->deanFt, $sent['versi'], 'done-t28', 'Selesai diproses.');

        $deanDone = $query->summary($this->deanFtUser, $this->deanFt);
        $this->assertSame(0, $deanDone['tugas_menunggu']);

        // Revoke Dekan assignment -> even with warm cache, never serves cached counts!
        Assignment::query()->where('jabatan_id', $this->deanFt->id)->update(['dicabut_pada' => now('UTC')]);
        $revoked = $query->summary($this->deanFtUser, $this->deanFt);
        $this->assertSame(0, $revoked['masuk_hari_ini']);
        $this->assertSame([], $revoked['surat_terbaru']);

        Carbon::setTestNow();
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function makeActor(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => $jenis, 'aktif' => true]);
        $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
        $user = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
            'jabatan_aktif_id' => $pos->id,
        ]);

        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        return [$pos, $user];
    }
}
