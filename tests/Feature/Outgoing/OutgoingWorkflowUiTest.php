<?php

namespace Tests\Feature\Outgoing;

use App\Models\OutgoingLetter;
use App\Models\User;
use Database\Seeders\DemoLocalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutgoingWorkflowUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_outgoing_crud_respects_policy_matrix_immutable_number_and_no_reuse_on_cancel(): void
    {
        $this->seed(DemoLocalSeeder::class);

        $ppidFt = User::query()->where('username', 'ppid_ft')->firstOrFail();
        $ppidFe = User::query()->where('username', 'ppid_fe')->firstOrFail();

        // Create SK Dekan -> allocates next sequential number cleanly.
        $this->actingAs($ppidFt)->post(route('outgoing.store', ['jenis' => 'sk_dekan']), [
            'tanggal_keluar' => '2026-12-30',
            'tentang' => 'SK Uji UI',
            'ruang_lingkup_bidang' => 'ALL',
            'atas_permintaan' => 'Wakil Dekan 1',
            'tujuan_teks' => 'Rektorat UNSRI',
        ])->assertRedirect()->assertSessionHas('status');

        $sk = OutgoingLetter::query()->where('tentang', 'SK Uji UI')->firstOrFail();
        $originalNumber = $sk->nomor_surat;
        $this->assertNotNull($originalNumber);

        // Cross-faculty user blocked from viewing FT outgoing letter (403).
        $this->actingAs($ppidFe)->get(route('outgoing.show', ['outgoing' => $sk->id]))->assertForbidden();

        // Metadata update succeeds while ignoring tampered nomor_surat.
        $this->actingAs($ppidFt)->post(route('outgoing.update-meta', ['outgoing' => $sk->id]), [
            'tanggal_keluar' => '2026-12-30',
            'tentang' => 'SK Uji UI Diperbarui',
            'nomor_surat' => '9999/PALSU/2026',
            'alasan' => 'Perbaikan redaksi',
        ])->assertRedirect()->assertSessionHas('status');

        $sk->refresh();
        $this->assertSame('SK Uji UI Diperbarui', $sk->tentang);
        $this->assertSame($originalNumber, $sk->nomor_surat);

        // Cancel SK -> preserves cancelled number and never reuses it.
        $this->actingAs($ppidFt)->post(route('outgoing.cancel', ['outgoing' => $sk->id]), [
            'alasan_batal' => 'Batal karena revisi keputusan',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertNotNull($sk->fresh()->dibatalkan_pada);

        $this->actingAs($ppidFt)->post(route('outgoing.store', ['jenis' => 'sk_dekan']), [
            'tanggal_keluar' => '2026-12-30',
            'tentang' => 'SK Setelah Batal',
            'ruang_lingkup_bidang' => 'ALL',
        ])->assertRedirect();

        $skNext = OutgoingLetter::query()->where('tentang', 'SK Setelah Batal')->firstOrFail();
        $this->assertGreaterThan($sk->nomor_urut, $skNext->nomor_urut);

        // Surat Edaran: edit meta allowed, cancel forbidden (403).
        $this->actingAs($ppidFt)->post(route('outgoing.store', ['jenis' => 'surat_edaran']), [
            'tanggal_keluar' => '2026-12-30',
            'tentang' => 'Edaran Uji',
        ])->assertRedirect();
        $edaran = OutgoingLetter::query()->where('tentang', 'Edaran Uji')->firstOrFail();
        $this->actingAs($ppidFt)->post(route('outgoing.cancel', ['outgoing' => $edaran->id]), [
            'alasan_batal' => 'Tidak boleh',
        ])->assertForbidden();

        // Surat Undangan (unverified SOP): both edit meta & cancel forbidden (403).
        $this->actingAs($ppidFt)->post(route('outgoing.store', ['jenis' => 'surat_undangan']), [
            'tanggal_keluar' => '2026-12-30',
            'tentang' => 'Undangan Uji',
        ])->assertRedirect();
        $undangan = OutgoingLetter::query()->where('tentang', 'Undangan Uji')->firstOrFail();
        $this->actingAs($ppidFt)->post(route('outgoing.update-meta', ['outgoing' => $undangan->id]), [
            'tanggal_keluar' => '2026-12-30',
            'tentang' => 'Coba Ubah',
            'alasan' => 'Test',
        ])->assertForbidden();
        $this->actingAs($ppidFt)->post(route('outgoing.cancel', ['outgoing' => $undangan->id]), [
            'alasan_batal' => 'Test',
        ])->assertForbidden();
    }
}
