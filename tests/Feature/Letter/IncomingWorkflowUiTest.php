<?php

namespace Tests\Feature\Letter;

use App\Models\AuditEvent;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\StatusHistory;
use App\Models\User;
use Database\Seeders\DemoLocalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IncomingWorkflowUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ppid_register_correct_complete_super_admin_reopen_and_qr_rotation_via_ui(): void
    {
        Storage::fake('local');
        $this->seed(DemoLocalSeeder::class);

        $ppidFt = User::query()->where('username', 'ppid_ft')->firstOrFail();
        $dekanFt = User::query()->where('username', 'dekan_ft')->firstOrFail();
        $admin = User::query()->where('username', 'admin_demo')->firstOrFail();
        $ppidFe = User::query()->where('username', 'ppid_fe')->firstOrFail();
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();

        // Non-PPID cannot access registration form (403).
        $this->actingAs($dekanFt)->get(route('letters.create'))->assertForbidden();

        // PPID sees legacy-aligned toolbar (+ Data, Cetak, Pengaturan) on /surat-masuk.
        $this->actingAs($ppidFt)
            ->get(route('letters.incoming'))
            ->assertOk()
            ->assertSee('+ Data', false)
            ->assertSee('Cetak', false)
            ->assertSee('Pengaturan', false)
            ->assertSee('Detail', false)
            ->assertSee('Log', false);

        // PPID registers a new incoming letter with attachment.
        $storeRes = $this->actingAs($ppidFt)->post(route('letters.store'), [
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Kementerian Pendidikan',
            'nomor_asal' => '777/KEMDIK/2026',
            'tanggal_surat' => '2026-12-15',
            'sifat_id' => $biasa->id,
            'perihal' => 'Uji Registrasi UI Lengkap',
            'butuh_balasan' => '0',
            'lampiran' => UploadedFile::fake()->create('lampiran-awal.pdf', 15, 'application/pdf'),
        ]);

        $letter = Letter::query()->where('nomor_asal', '777/KEMDIK/2026')->firstOrFail();
        $storeRes->assertRedirect(route('letters.show', ['surat' => $letter->id]))
            ->assertSessionHas('status')
            ->assertSessionHas('qr_token_once');

        $oldToken = (string) session('qr_token_once');

        // Detail page renders full metadata & real SVG QR code; cross-faculty PPID FE gets 403.
        $this->actingAs($ppidFt)
            ->get(route('letters.show', ['surat' => $letter->id]))
            ->assertOk()
            ->assertSee('Uji Registrasi UI Lengkap', false)
            ->assertSee('15/12/2026', false)
            ->assertSee('<svg', false)
            ->assertSee('viewBox', false);

        $this->actingAs($ppidFe)
            ->get(route('letters.show', ['surat' => $letter->id]))
            ->assertForbidden();

        // Rotate QR token -> old token immediately returns 404.
        $rotRes = $this->actingAs($ppidFt)->post(route('letters.rotate-qr', ['surat' => $letter->id]));
        $rotRes->assertRedirect()->assertSessionHas('qr_token_once');
        $newToken = (string) session('qr_token_once');
        $this->assertNotSame($oldToken, $newToken);
        $this->get(route('tracking.token', ['token' => $oldToken]))->assertNotFound();
        $this->get(route('tracking.token', ['token' => $newToken]))->assertOk();

        // PPID corrects metadata with mandatory reason.
        $this->actingAs($ppidFt)->post(route('letters.correct', ['surat' => $letter->id]), [
            'expected_version' => $letter->fresh()->versi,
            'perihal' => 'Uji Registrasi UI Dikoreksi',
            'alasan' => 'Koreksi redaksi perihal',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame('Uji Registrasi UI Dikoreksi', $letter->fresh()->perihal);
        $this->assertSame(1, AuditEvent::query()->where('tabel_sasaran', 'surat')->where('sasaran_id', $letter->id)->where('aksi', 'koreksi_metadata')->count());

        // Active holder (PPID) completes letter with mandatory note.
        $this->actingAs($ppidFt)->post(route('letters.complete', ['surat' => $letter->id]), [
            'expected_version' => $letter->fresh()->versi,
            'catatan_selesai' => 'Sudah ditindaklanjuti dan diarsipkan.',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertNotNull($letter->fresh()->selesai_pada);

        // Non-admin cannot reopen (403).
        $this->actingAs($ppidFt)->post(route('letters.reopen', ['surat' => $letter->id]), [
            'expected_version' => $letter->fresh()->versi,
            'alasan' => 'Coba buka sendiri',
        ])->assertForbidden();

        // Super Admin reopens letter with mandatory reason.
        $this->actingAs($admin)->post(route('letters.reopen', ['surat' => $letter->id]), [
            'expected_version' => $letter->fresh()->versi,
            'alasan' => 'Perlu verifikasi tambahan.',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertNull($letter->fresh()->selesai_pada);
        $this->assertSame(1, StatusHistory::query()->where('surat_id', $letter->id)->count());
    }
}
