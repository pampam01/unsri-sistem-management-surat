<?php

namespace Tests\Feature\Numbering;

use App\Actions\Numbering\AllocateOfficialNumber;
use App\Actions\Numbering\CancelNumberAllocation;
use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\NumberAllocation;
use App\Models\NumberSeries;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class NumberAllocationTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $emp = Employee::create(['nama_lengkap' => 'Petugas Nomor Uji', 'aktif' => true]);
        $this->actor = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => 'nomor_t20',
            'email' => 'nomor_t20@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);
    }

    public function test_shared_and_separate_af_series_allocate_independently_and_preserve_leading_zeros(): void
    {
        $allocate = new AllocateOfficialNumber;

        $shared1 = $allocate->handle($this->ft, 'sk_dekan', '2026', $this->actor, 'ALL', 'SK.AF');
        $af1 = $allocate->handle($this->ft, 'sk_dekan', '2026', $this->actor, 'AF1', 'SK.AF');
        $af2 = $allocate->handle($this->ft, 'sk_dekan', '2026', $this->actor, 'AF2', 'SK.AF');
        $shared2 = $allocate->handle($this->ft, 'sk_dekan', '2026', $this->actor, 'ALL', 'SK.AF');

        $this->assertSame('0001/UN9.FT/SK.AF/2026', $shared1->nomor_lengkap);
        $this->assertSame('0002/UN9.FT/SK.AF/2026', $shared2->nomor_lengkap);
        $this->assertSame('0001/UN9.FT/SK.AF.AF1/2026', $af1->nomor_lengkap);
        $this->assertSame('0001/UN9.FT/SK.AF.AF2/2026', $af2->nomor_lengkap);

        // Year rollover starts a fresh sequence cleanly.
        $rollover = $allocate->handle($this->ft, 'sk_dekan', '2027', $this->actor, 'AF1', 'SK.AF');
        $this->assertSame('0001/UN9.FT/SK.AF.AF1/2027', $rollover->nomor_lengkap);
    }

    public function test_cancelled_numbers_are_never_reused_and_frozen_series_is_blocked(): void
    {
        $allocate = new AllocateOfficialNumber;
        $cancel = new CancelNumberAllocation;

        $n1 = $allocate->handle($this->ft, 'surat_keluar', '2026', $this->actor, 'ALL', 'UM');
        $n2 = $allocate->handle($this->ft, 'surat_keluar', '2026', $this->actor, 'ALL', 'UM');

        $missingReason = false;
        try {
            $cancel->handle($n2->id, $this->actor, '   ');
        } catch (InvalidArgumentException) {
            $missingReason = true;
        }
        $this->assertTrue($missingReason);

        $cancelled = $cancel->handle($n2->id, $this->actor, 'Salah perihal tujuan');
        $this->assertNotNull($cancelled->dibatalkan_pada);
        $this->assertSame('Salah perihal tujuan', $cancelled->alasan_batal);
        $this->assertSame(1, AuditEvent::query()->where('tabel_sasaran', 'alokasi_nomor')->where('sasaran_id', $n2->id)->count());

        // Next allocation MUST skip cancelled #2 and issue #3.
        $n3 = $allocate->handle($this->ft, 'surat_keluar', '2026', $this->actor, 'ALL', 'UM');
        $this->assertSame(3, $n3->nomor_urut);
        $this->assertSame('0003/UN9.FT/UM/2026', $n3->nomor_lengkap);

        // Keep cancelled record intact.
        $this->assertDatabaseHas('alokasi_nomor', ['id' => $n1->id, 'nomor_urut' => 1]);
        $this->assertDatabaseHas('alokasi_nomor', ['id' => $n2->id, 'nomor_urut' => 2]);

        // Double cancel rejected.
        $doubleCancel = false;
        try {
            $cancel->handle($n2->id, $this->actor, 'Ulang');
        } catch (DomainException) {
            $doubleCancel = true;
        }
        $this->assertTrue($doubleCancel);

        // Frozen series rejects allocation.
        NumberSeries::query()->whereKey($n1->seri_nomor_id)->update(['dibekukan' => true]);
        $frozenBlocked = false;
        try {
            $allocate->handle($this->ft, 'surat_keluar', '2026', $this->actor, 'ALL', 'UM');
        } catch (DomainException) {
            $frozenBlocked = true;
        }
        $this->assertTrue($frozenBlocked);
    }

    public function test_failed_allocation_rolls_back_without_consuming_number(): void
    {
        $allocate = new AllocateOfficialNumber;
        $first = $allocate->handle($this->ft, 'sk_uji', '2026', $this->actor, 'ALL', 'SK');
        $this->assertSame(1, $first->nomor_urut);

        $threw = false;
        NumberAllocation::creating(static function (): never {
            throw new RuntimeException('Simulated failure during insert.');
        });

        try {
            $allocate->handle($this->ft, 'sk_uji', '2026', $this->actor, 'ALL', 'SK');
        } catch (RuntimeException) {
            $threw = true;
        } finally {
            NumberAllocation::flushEventListeners();
        }

        $this->assertTrue($threw);
        $this->assertSame(1, NumberSeries::query()->whereKey($first->seri_nomor_id)->value('nomor_terakhir'));
        $this->assertSame(1, NumberAllocation::query()->where('seri_nomor_id', $first->seri_nomor_id)->count());
    }
}
