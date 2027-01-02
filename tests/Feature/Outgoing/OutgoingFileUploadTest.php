<?php

namespace Tests\Feature\Outgoing;

use App\Models\Assignment;
use App\Models\Employee;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutgoingFileUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_standalone_outgoing_file_upload_preview_replace_and_authorization(): void
    {
        Storage::fake('local');

        $ft = Unit::create([
            'kode' => 'FT',
            'nama' => 'Fakultas Teknik',
            'jenis' => Unit::JENIS_FAKULTAS,
            'aktif' => true,
        ]);
        $fe = Unit::create([
            'kode' => 'FE',
            'nama' => 'Fakultas Ekonomi',
            'jenis' => Unit::JENIS_FAKULTAS,
            'aktif' => true,
        ]);

        $actorFt = $this->createActor($ft, 'Admin FT');
        $actorFe = $this->createActor($fe, 'Admin FE');

        $pdf1 = UploadedFile::fake()->create('sk-dekan-v1.pdf', 150, 'application/pdf');

        $this->actingAs($actorFt)
            ->post(route('outgoing.store', ['jenis' => 'sk_dekan']), [
                'tanggal_keluar' => now('Asia/Jakarta')->toDateString(),
                'tentang' => 'SK Penguji Skripsi',
                'ruang_lingkup_bidang' => 'ALL',
                'berkas' => $pdf1,
            ])
            ->assertRedirect();

        $outgoing = OutgoingLetter::query()->where('tentang', 'SK Penguji Skripsi')->firstOrFail();
        $firstPath = (string) $outgoing->berkas_path;
        $this->assertNotSame('', $firstPath);
        $this->assertSame('sk-dekan-v1.pdf', $outgoing->berkas_nama_asli);
        $this->assertSame(64, strlen((string) $outgoing->berkas_sha256));
        Storage::disk('local')->assertExists($firstPath);

        $previewUrl = route('outgoing.file.preview', ['outgoing' => $outgoing->id]);
        $downloadUrl = route('outgoing.file.download', ['outgoing' => $outgoing->id]);
        $uploadUrl = route('outgoing.file.upload', ['outgoing' => $outgoing->id]);

        $preview = $this->actingAs($actorFt)->get($previewUrl);
        $preview->assertOk();
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $preview->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $preview->headers->get('Cache-Control'));

        $this->actingAs($actorFt)->get($downloadUrl)->assertOk();

        $escapedPreview = trim(json_encode($previewUrl), '"');
        $this->actingAs($actorFt)
            ->get(route('outgoing.index', ['jenis' => 'sk_dekan']))
            ->assertOk()
            ->assertSee('Lihat')
            ->assertSee($escapedPreview, false);

        $this->actingAs($actorFt)
            ->get(route('outgoing.show', ['outgoing' => $outgoing->id]))
            ->assertOk()
            ->assertSee('sk-dekan-v1.pdf')
            ->assertSee('Ganti Berkas');

        // Cross-faculty user must be denied preview, download, and upload.
        $this->actingAs($actorFe)->get($previewUrl)->assertForbidden();
        $this->actingAs($actorFe)->get($downloadUrl)->assertForbidden();
        $this->actingAs($actorFe)
            ->post($uploadUrl, ['berkas' => UploadedFile::fake()->create('hack.pdf', 10, 'application/pdf')])
            ->assertForbidden();

        // Replacing file stores the new file and removes the old file.
        $pdf2 = UploadedFile::fake()->create('sk-dekan-v2.pdf', 200, 'application/pdf');
        $this->actingAs($actorFt)
            ->post($uploadUrl, ['berkas' => $pdf2])
            ->assertRedirect();

        $outgoing->refresh();
        $this->assertSame('sk-dekan-v2.pdf', $outgoing->berkas_nama_asli);
        $this->assertNotSame($firstPath, $outgoing->berkas_path);
        Storage::disk('local')->assertExists((string) $outgoing->berkas_path);
        Storage::disk('local')->assertMissing($firstPath);
    }

    private function createActor(Unit $unit, string $label): User
    {
        $suffix = Str::lower(Str::random(6));
        $emp = Employee::create([
            'nama_lengkap' => $label.' '.$suffix,
            'nip' => (string) random_int(1000000000, 9999999999),
            'aktif' => true,
        ]);
        $pos = Position::create([
            'unit_id' => $unit->id,
            'kode' => strtoupper('POS_'.$suffix),
            'nama' => $label.' '.$suffix,
            'jenis_jabatan' => 'staf',
            'aktif' => true,
        ]);
        $role = Role::query()->firstOrCreate(
            ['kode' => 'staf_'.$suffix],
            ['nama' => $label, 'admin_sistem' => false],
        );
        $user = User::create([
            'username' => 'usr_'.$suffix,
            'name' => $label,
            'email' => $suffix.'@example.test',
            'password' => 'password123',
            'pegawai_id' => $emp->id,
            'jabatan_aktif_id' => $pos->id,
            'aktif' => true,
        ]);
        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subDay(),
            'aktif' => true,
        ]);

        return $user;
    }
}
