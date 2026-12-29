<?php

namespace Tests\Feature\Tracking;

use App\Actions\Tracking\RotateTrackingToken;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private User $ppidUser;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);

        $emp = Employee::create(['nama_lengkap' => 'PPID Uji T25', 'aktif' => true]);
        $this->ppidUser = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => 'ppid_t25',
            'email' => 'ppid_t25@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);
    }

    public function test_u13_ambiguous_number_prompts_faculty_and_year_and_never_leaks_internal_data(): void
    {
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $completed = LetterStatus::query()->where('kode', 'completed')->firstOrFail();

        foreach ([$this->ft, $this->fe] as $faculty) {
            Letter::create([
                'fakultas_asal_id' => $faculty->id,
                'sifat_id' => $biasa->id,
                'status_id' => $completed->id,
                'kategori_pengirim' => 'eksternal',
                'nama_pengirim' => 'Pengirim Rahasia Internal',
                'nomor_asal' => '001/SAMA/2026',
                'nomor_whatsapp' => '081299990000',
                'catatan_awal' => 'CATATAN-INTERNAL-JANGAN-BOCOR',
                'diajukan_pada' => '2026-12-27 02:00:00',
                'perihal' => 'Perihal Internal',
                'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
                'selesai_pada' => '2026-12-27 05:00:00',
            ]);
        }

        // Ambiguous lookup must ask for faculty & year or QR.
        $amb = $this->get(route('tracking.index', ['nomor' => '001/SAMA/2026']));
        $amb->assertOk();
        $amb->assertSee('Ditemukan lebih dari satu surat', false);
        $amb->assertDontSee('CATATAN-INTERNAL-JANGAN-BOCOR', false);
        $amb->assertDontSee('081299990000', false);

        // Disambiguated lookup shows safe public fields only.
        $single = $this->get(route('tracking.index', [
            'nomor' => '001/SAMA/2026',
            'fakultas_kode' => 'FT',
            'tahun' => '2026',
        ]));
        $single->assertOk();
        $single->assertSee('Selesai', false);
        $single->assertSee('FT', false);
        $single->assertDontSee('CATATAN-INTERNAL-JANGAN-BOCOR', false);
        $single->assertDontSee('081299990000', false);
        $single->assertDontSee('Pengirim Rahasia Internal', false);
    }

    public function test_u13_qr_token_hash_rotation_confidentiality_and_reopen_revocation(): void
    {
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $rahasia = LetterProperty::query()->where('kode', 'rahasia')->firstOrFail();
        $completed = LetterStatus::query()->where('kode', 'completed')->firstOrFail();

        $publicLetter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $completed->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pemohon Publik',
            'diajukan_pada' => '2026-12-27 02:00:00',
            'perihal' => 'Permohonan Informasi',
            'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
            'selesai_pada' => '2026-12-27 05:00:00',
        ]);

        Storage::disk('local')->put('esurat/pub/final.pdf', 'PDF-FINAL-CONTENT');
        $doc = Document::create(['surat_id' => $publicLetter->id, 'jenis' => Document::JENIS_FINAL, 'judul' => 'Final']);
        $versi = DocumentVersion::create([
            'dokumen_id' => $doc->id,
            'nomor_versi' => 1,
            'disk' => 'local',
            'path_privat' => 'esurat/pub/final.pdf',
            'nama_asli' => 'final.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 17,
            'sha256' => hash('sha256', 'PDF-FINAL-CONTENT'),
            'status_pindai' => 'bersih',
            'diunggah_pada' => now('UTC'),
            'aktif_publik' => true,
        ]);

        $rotate = new RotateTrackingToken;
        $first = $rotate->handle($publicLetter->id, $this->ppidUser);

        // Plaintext token must never be stored in DB.
        $this->assertDatabaseMissing('token_pelacakan', ['hash_token' => $first['token']]);
        $this->assertDatabaseHas('token_pelacakan', ['hash_token' => hash('sha256', $first['token'])]);

        // Valid QR opens status and downloads public final PDF.
        $this->get(route('tracking.token', ['token' => $first['token']]))
            ->assertOk()
            ->assertSee('Unduh Hasil Final (PDF)', false);

        $this->get(route('tracking.download', ['token' => $first['token']]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        // Rotate token -> old token immediately returns 404.
        $second = $rotate->handle($publicLetter->id, $this->ppidUser, null, 'Cetak ulang QR');
        $this->get(route('tracking.token', ['token' => $first['token']]))->assertNotFound();
        $this->get(route('tracking.download', ['token' => $first['token']]))->assertNotFound();

        // Simulate reopen (aktif_publik = false, selesai_pada = null) -> download denied.
        $versi->update(['aktif_publik' => false]);
        $publicLetter->update(['selesai_pada' => null]);
        $this->get(route('tracking.download', ['token' => $second['token']]))->assertNotFound();

        // Confidential letter never serves public download even with valid QR and aktif_publik = true.
        $secretLetter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $rahasia->id,
            'status_id' => $completed->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Rahasia',
            'diajukan_pada' => '2026-12-27 02:00:00',
            'perihal' => 'Surat Rahasia',
            'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
            'selesai_pada' => '2026-12-27 05:00:00',
        ]);

        $secretToken = $rotate->handle($secretLetter->id, $this->ppidUser);
        $this->get(route('tracking.token', ['token' => $secretToken['token']]))
            ->assertOk()
            ->assertSee('Rahasia (hubungi petugas berwenang)', false);
        $this->get(route('tracking.download', ['token' => $secretToken['token']]))->assertForbidden();
    }
}
