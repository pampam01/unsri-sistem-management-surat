<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Queries\LetterInboxQuery;
use App\Support\LetterTiming;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboxAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ppidFt;

    private Position $deanFt;

    private Position $wd1Ft;

    private Position $ppidFe;

    private User $ppidFtUser;

    private User $deanFtUser;

    private User $wd1FtUser;

    private User $ppidFeUser;

    private LetterProperty $biasa;

    private LetterStatus $inProgress;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);

        [$this->ppidFt, $this->ppidFtUser] = $this->createHolder($this->ft, 'PPID FT 1', 'ppid', 'ppid_ft_16', $role);
        [$this->deanFt, $this->deanFtUser] = $this->createHolder($this->ft, 'Dekan FT', 'dean', 'dean_ft_16', $role);
        [$this->wd1Ft, $this->wd1FtUser] = $this->createHolder($this->ft, 'Wakil Dekan 1', 'vice_dean', 'wd1_ft_16', $role);
        [$this->ppidFe, $this->ppidFeUser] = $this->createHolder($this->fe, 'PPID FE 1', 'ppid', 'ppid_fe_16', $role);

        $this->biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $this->inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();
    }

    public function test_u18_timing_uses_wib_excludes_tanggal_surat_and_subtracts_reopen_pause(): void
    {
        // 2026-12-26 17:30 UTC == 2026-12-27 00:30 WIB (midnight rollover).
        $utcMidnightWib = Carbon::parse('2026-12-26 17:30:00', 'UTC');
        $this->assertSame('27/12/2026 00:30 WIB', LetterTiming::formatWib($utcMidnightWib));

        $letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $this->biasa->id,
            'status_id' => $this->inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim',
            'tanggal_surat' => '2026-12-01', // Must NOT affect global age.
            'diajukan_pada' => Carbon::parse('2026-12-27 01:00:00', 'UTC'),
            'perihal' => 'Uji Umur Global',
            'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
            'total_jeda_detik' => 3600, // 1 hour completed pause.
            'versi' => 1,
        ]);

        // 3 hours elapsed minus 1 hour pause = 2 hours (7200s).
        $now = Carbon::parse('2026-12-27 04:00:00', 'UTC');
        $this->assertSame(7200, LetterTiming::umurGlobalDetik($letter, $now));
        $this->assertSame('2 jam 0 mnt', LetterTiming::formatDurasi(7200));

        $transfer = new LetterTransfer([
            'diterima_pada' => Carbon::parse('2026-12-27 02:00:00', 'UTC'),
            'dibaca_pertama_pada' => null,
            'keluar_pada' => null,
        ]);
        $this->assertNull(LetterTiming::waktuSebelumDibacaDetik($transfer));
        $transfer->dibaca_pertama_pada = Carbon::parse('2026-12-27 02:15:00', 'UTC');
        $this->assertSame(900, LetterTiming::waktuSebelumDibacaDetik($transfer));
    }

    public function test_u17_inbox_and_incoming_isolate_faculty_exclude_cc_and_filter_wib_dates(): void
    {
        $ftLetter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $this->biasa->id,
            'status_id' => $this->inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim FT',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Khusus FT',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $feLetter = Letter::create([
            'fakultas_asal_id' => $this->fe->id,
            'sifat_id' => $this->biasa->id,
            'status_id' => $this->inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim FE',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Rahasia FE',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $register = new RegisterFacultyArchive;
        $ftReg = $register->handle($ftLetter->id, $this->ppidFtUser, $this->ppidFt, 1, 'reg-ft-16', [], '2026');
        $register->handle($feLetter->id, $this->ppidFeUser, $this->ppidFe, 1, 'reg-fe-16', [], '2026');

        // Force FT registration timestamp to 2026-12-26 17:30 UTC (2026-12-27 00:30 WIB).
        FacultyRegistration::query()->whereKey($ftReg['registrasi_id'])->update([
            'terdaftar_pada' => '2026-12-26 17:30:00',
        ]);

        // Send FT letter to Dekan FT with WD1 as CC (WD1 must NOT see it in Tugas Saya).
        (new TransferLetter)->handle(
            suratId: $ftLetter->id,
            aktor: $this->ppidFtUser,
            jabatanAktor: $this->ppidFt,
            jabatanPenerima: $this->deanFt,
            expectedVersion: $ftReg['versi'],
            idempotencyKey: 'send-ft-16',
            tembusanJabatanIds: [$this->wd1Ft->id],
        );

        $query = new LetterInboxQuery;

        $deanTasks = $query->tugasSaya($this->deanFtUser, $this->deanFt);
        $this->assertSame(1, $deanTasks->total());

        $wd1Tasks = $query->tugasSaya($this->wd1FtUser, $this->wd1Ft);
        $this->assertSame(0, $wd1Tasks->total());

        // Cross-faculty query returns zero rows.
        $this->assertSame(0, $query->suratMasuk($this->ppidFtUser, $this->fe)->total());

        // WIB date filter 2026-12-27 includes 2026-12-26 17:30 UTC; 2026-12-26 excludes it.
        $this->assertSame(1, $query->suratMasuk($this->ppidFtUser, $this->ft, ['dari_tanggal' => '2026-12-27', 'sampai_tanggal' => '2026-12-27'])->total());
        $this->assertSame(0, $query->suratMasuk($this->ppidFtUser, $this->ft, ['dari_tanggal' => '2026-12-26', 'sampai_tanggal' => '2026-12-26'])->total());

        // Authenticated Blade views render cleanly without Vite build.
        $this->withoutVite()->actingAs($this->deanFtUser)
            ->get('/tugas-saya')
            ->assertOk()
            ->assertSee('id="app-sidebar"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Surat Khusus FT')
            ->assertSee('Belum dibaca')
            ->assertDontSee('Surat Rahasia FE');

        $this->withoutVite()->actingAs($this->ppidFtUser)
            ->get('/surat-masuk')
            ->assertOk()
            ->assertSee('Surat Khusus FT')
            ->assertDontSee('Surat Rahasia FE');
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createHolder(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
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
