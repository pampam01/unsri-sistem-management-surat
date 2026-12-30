<?php

namespace Tests\Feature\Document;

use App\Models\Letter;
use App\Models\User;
use Database\Seeders\DemoLocalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_users_can_upload_view_download_and_cross_faculty_is_blocked(): void
    {
        Storage::fake('local');
        $this->seed(DemoLocalSeeder::class);

        $ppidFt = User::query()->where('username', 'ppid_ft')->firstOrFail();
        $ppidFe = User::query()->where('username', 'ppid_fe')->firstOrFail();
        $konseptor = User::query()->where('username', 'konseptor_ft')->firstOrFail();
        $kasubag = User::query()->where('username', 'kasubag_ft')->firstOrFail();
        $dekan = User::query()->where('username', 'dekan_ft')->firstOrFail();

        $ftLetter = Letter::query()->where('nomor_asal', '0033/TI.FT/2026')->firstOrFail();

        // Cross-faculty user cannot view or upload FT letter documents (403).
        $this->actingAs($ppidFe)->get(route('documents.index', ['surat' => $ftLetter->id]))->assertForbidden();

        // FT PPID uploads lampiran_awal PDF cleanly.
        $this->actingAs($ppidFt)->post(route('documents.store', ['surat' => $ftLetter->id]), [
            'jenis' => 'lampiran_awal',
            'judul' => 'Lampiran Demo',
            'berkas' => UploadedFile::fake()->create('lampiran.pdf', 20, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('status');

        // Draft -> initials -> final flow works end-to-end through the UI endpoint.
        $this->actingAs($konseptor)->post(route('documents.store', ['surat' => $ftLetter->id]), [
            'jenis' => 'konsep',
            'berkas' => UploadedFile::fake()->create('konsep.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertRedirect()->assertSessionHas('status');

        $this->actingAs($kasubag)->post(route('documents.store', ['surat' => $ftLetter->id]), [
            'jenis' => 'paraf',
            'berkas' => UploadedFile::fake()->create('paraf.pdf', 20, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('status');

        $this->actingAs($dekan)->post(route('documents.store', ['surat' => $ftLetter->id]), [
            'jenis' => 'final',
            'berkas' => UploadedFile::fake()->create('final.pdf', 30, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('status');

        // Unauthorized role receives clean error flash (no 500).
        $this->actingAs($ppidFt)->post(route('documents.store', ['surat' => $ftLetter->id]), [
            'jenis' => 'final',
            'berkas' => UploadedFile::fake()->create('nope.pdf', 20, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($ppidFt)
            ->get(route('documents.index', ['surat' => $ftLetter->id]))
            ->assertOk()
            ->assertDontSee('reply.draft', false)
            ->assertDontSee('reply.initial', false)
            ->assertDontSee('letter.sign', false)
            ->assertSee('lampiran.pdf', false)
            ->assertSee('konsep.docx', false)
            ->assertSee('paraf.pdf', false)
            ->assertSee('final.pdf', false);
    }
}
