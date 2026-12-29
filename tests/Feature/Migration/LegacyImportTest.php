<?php

namespace Tests\Feature\Migration;

use App\Actions\Numbering\AllocateOfficialNumber;
use App\Models\Employee;
use App\Models\LegacyImportQuarantine;
use App\Models\NumberSeries;
use App\Models\OutboxMessage;
use App\Models\OutgoingLetter;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    private string $tempFile;

    private Unit $ft;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $emp = Employee::create(['nama_lengkap' => 'Admin Impor', 'aktif' => true]);
        $this->actor = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => 'impor_t30',
            'email' => 'impor_t30@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        $payload = [
            'jabatan' => [
                ['id_lama' => 'pos-1', 'unit_kode' => 'FT', 'kode' => 'P-10', 'nama' => 'PPID FT 2'],
                ['id_lama' => 'pos-2', 'unit_kode' => 'FT', 'kode' => 'P-10', 'nama' => 'Kehumasan'],
            ],
            'seri_nomor' => [
                [
                    'id_lama' => 'ser-2026',
                    'fakultas_kode' => 'FT',
                    'jenis' => 'sk_dekan',
                    'periode' => '2026',
                    'ruang_lingkup_bidang' => 'AF1',
                    'nomor_tertinggi' => 575,
                    'ambigu' => false,
                ],
                [
                    'id_lama' => 'ser-2027',
                    'fakultas_kode' => 'FT',
                    'jenis' => 'sk_dekan',
                    'periode' => '2027',
                    'ruang_lingkup_bidang' => 'AF1',
                    'nomor_tertinggi' => 0,
                    'ambigu' => false,
                ],
                [
                    'id_lama' => 'ser-ambigu',
                    'fakultas_kode' => 'FT',
                    'jenis' => 'surat_tugas',
                    'periode' => '2026',
                    'ruang_lingkup_bidang' => 'AF2',
                    'nomor_tertinggi' => 12,
                    'ambigu' => true,
                ],
            ],
            'surat_keluar' => [
                [
                    'id_lama' => 'sk-575',
                    'fakultas_kode' => 'FT',
                    'jenis_register' => 'sk_dekan',
                    'nomor_urut' => 575,
                    'kode' => 'SK.AF',
                    'nomor_surat' => '0575/UN9.FT/SK.AF.AF1/2026',
                    'tanggal_keluar' => '2026-12-20',
                    'tentang' => 'SK Lama Nol Awal',
                    'checksum_berkas' => hash('sha256', 'sk-575'),
                    'file_exists' => true,
                ],
                [
                    'id_lama' => 'sk-missing-file',
                    'fakultas_kode' => 'FT',
                    'jenis_register' => 'sk_dekan',
                    'nomor_urut' => 574,
                    'kode' => 'SK.AF',
                    'nomor_surat' => '0574/UN9.FT/SK.AF.AF1/2026',
                    'tanggal_keluar' => '2026-12-19',
                    'tentang' => 'SK File Hilang',
                    'checksum_berkas' => hash('sha256', 'sk-574'),
                    'file_exists' => false,
                ],
            ],
        ];

        $this->tempFile = tempnam(sys_get_temp_dir(), 'esurat_legacy_');
        file_put_contents($this->tempFile, json_encode($payload, JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempFile)) {
            @unlink($this->tempFile);
        }

        parent::tearDown();
    }

    public function test_u15_dry_run_and_idempotent_double_import_quarantine_conflicts_and_send_zero_notifications(): void
    {
        Queue::fake();

        // Dry-run must write zero rows.
        $this->artisan('esurat:import-legacy', ['file' => $this->tempFile, '--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame(0, LegacyImportQuarantine::query()->count());
        $this->assertSame(0, NumberSeries::query()->count());
        $this->assertSame(0, OutgoingLetter::query()->count());

        // First real run.
        $this->artisan('esurat:import-legacy', ['file' => $this->tempFile])
            ->assertExitCode(0);

        // Second real run (idempotency check -> ZERO duplicates).
        $this->artisan('esurat:import-legacy', ['file' => $this->tempFile])
            ->assertExitCode(0);

        // Leading zero preserved identically, single row only.
        $this->assertSame(1, OutgoingLetter::query()->count());
        $this->assertDatabaseHas('surat_keluar', [
            'nomor_surat' => '0575/UN9.FT/SK.AF.AF1/2026',
        ]);

        // Quarantined: 2 distinct P-10 rows + 1 ambiguous series + 1 missing file = 4.
        $this->assertSame(4, LegacyImportQuarantine::query()->count());
        $this->assertDatabaseHas('karantina_impor_lama', ['tabel_asal' => 'jabatan', 'id_lama' => 'pos-1', 'nomor_asli' => 'P-10']);
        $this->assertDatabaseHas('karantina_impor_lama', ['tabel_asal' => 'jabatan', 'id_lama' => 'pos-2', 'nomor_asli' => 'P-10']);
        $this->assertDatabaseHas('karantina_impor_lama', ['tabel_asal' => 'surat_keluar', 'id_lama' => 'sk-missing-file']);

        // Next number continues from highest known allocation (575 -> 576), NOT row count!
        $allocate = new AllocateOfficialNumber;
        $next2026 = $allocate->handle($this->ft, 'sk_dekan', '2026', $this->actor, 'AF1', 'SK.AF');
        $this->assertSame('0576/UN9.FT/SK.AF.AF1/2026', $next2026->nomor_lengkap);

        // Year rollover starts fresh at 0001 for 2027.
        $first2027 = $allocate->handle($this->ft, 'sk_dekan', '2027', $this->actor, 'AF1', 'SK.AF');
        $this->assertSame('0001/UN9.FT/SK.AF.AF1/2027', $first2027->nomor_lengkap);

        // Ambiguous series is frozen and blocks allocation.
        $frozenBlocked = false;
        try {
            $allocate->handle($this->ft, 'surat_tugas', '2026', $this->actor, 'AF2', 'ST');
        } catch (DomainException) {
            $frozenBlocked = true;
        }
        $this->assertTrue($frozenBlocked);

        // Zero notifications emitted during migration.
        $this->assertSame(0, OutboxMessage::query()->count());
        Queue::assertNothingPushed();
    }
}
