<?php

namespace Tests\Feature\Document;

use App\Actions\Document\StorePrivateDocumentVersion;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Actions\Numbering\AllocateOfficialNumber;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_serves_pdf_inline_for_authorized_user_and_blocks_other_faculty(): void
    {
        $this->seed(MasterDataSeeder::class);
        Storage::fake('local');

        $ft = Unit::query()->where('kode', 'FT')->first() ?? Unit::create([
            'kode' => 'FT',
            'nama' => 'Fakultas Teknik',
            'jenis' => Unit::JENIS_FAKULTAS,
            'aktif' => true,
        ]);
        $fkip = Unit::query()->where('kode', 'FKIP')->first() ?? Unit::create([
            'kode' => 'FKIP',
            'nama' => 'Fakultas Keguruan dan Ilmu Pendidikan',
            'jenis' => Unit::JENIS_FAKULTAS,
            'aktif' => true,
        ]);
        $sifat = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $status = LetterStatus::query()->where('kode', 'received')->first()
            ?? LetterStatus::query()->firstOrFail();

        $ppidFt = $this->createActor($ft, 'PPID FT Preview', 'ppid', 'ppid_ft');
        $otherUser = $this->createActor($fkip, 'PPID FKIP Preview', 'ppid', 'ppid_ft');

        $surat = Letter::create([
            'tujuan_awal_jabatan_id' => $ppidFt['position']->id,
            'sifat_id' => $sifat->id,
            'status_id' => $status->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Preview',
            'nomor_asal' => 'PRV-001',
            'tanggal_surat' => now('Asia/Jakarta')->toDateString(),
            'diajukan_pada' => now('UTC'),
            'diterima_awal_pada' => now('UTC'),
            'perihal' => 'Uji Pratinjau PDF',
            'butuh_balasan' => false,
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = app(RegisterFacultyArchive::class)->handle(
            suratId: $surat->id,
            aktor: $ppidFt['user'],
            jabatanPpid: $ppidFt['position'],
            expectedVersion: $surat->versi,
            idempotencyKey: 'prv-reg-'.Str::uuid(),
        );

        app(TransferLetter::class)->handle(
            suratId: $surat->id,
            aktor: $ppidFt['user'],
            jabatanAktor: $ppidFt['position'],
            jabatanPenerima: $ppidFt['position'],
            expectedVersion: $reg['versi'],
            idempotencyKey: 'prv-trf-'.Str::uuid(),
        );

        $dok = Document::create([
            'surat_id' => $surat->id,
            'jenis' => Document::JENIS_LAMPIRAN_AWAL,
            'judul' => 'Lampiran PDF',
        ]);

        $pdf = UploadedFile::fake()->create('contoh.pdf', 120, 'application/pdf');
        $versi = app(StorePrivateDocumentVersion::class)->handle(
            dokumen: $dok,
            file: $pdf,
            aktor: $ppidFt['user'],
            jabatanAktor: $ppidFt['position'],
            allowedExtensions: ['pdf'],
        );

        $previewUrl = route('documents.preview', ['versi' => $versi->id]);

        $ok = $this->actingAs($ppidFt['user'])->get($previewUrl);
        $ok->assertOk();
        $this->assertStringContainsString('inline', (string) $ok->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $ok->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $ok->headers->get('Cache-Control'));

        $this->actingAs($otherUser['user'])->get($previewUrl)->assertForbidden();

        $escapedPreviewUrl = trim(json_encode($previewUrl), '"');

        $incoming = $this->actingAs($ppidFt['user'])->get(route('letters.incoming'));
        $incoming->assertOk()
            ->assertSee('Lihat')
            ->assertSee('modal-document-preview')
            ->assertSee($escapedPreviewUrl, false);

        $tasks = $this->actingAs($ppidFt['user'])->get(route('letters.tasks'));
        $tasks->assertOk()
            ->assertSee('Lihat')
            ->assertSee('modal-document-preview')
            ->assertSee($escapedPreviewUrl, false);

        $alokasi = app(AllocateOfficialNumber::class)->handle(
            fakultas: $ft,
            jenis: 'sk_dekan',
            periode: now('Asia/Jakarta')->format('Y'),
            aktor: $ppidFt['user'],
            ruangLingkupBidang: 'ALL',
            kodeKlasifikasi: 'SK',
        );

        OutgoingLetter::create([
            'fakultas_id' => $ft->id,
            'jenis_register' => 'sk_dekan',
            'alokasi_nomor_id' => $alokasi->id,
            'nomor_urut' => $alokasi->nomor_urut,
            'kode' => 'SK',
            'nomor_surat' => $alokasi->nomor_lengkap,
            'tanggal_keluar' => now('Asia/Jakarta')->toDateString(),
            'tentang' => 'Uji Lihat Surat Keluar',
            'versi_final_id' => $versi->id,
            'pengambil_nomor_pegawai_id' => $ppidFt['employee']->id,
        ]);

        $outgoing = $this->actingAs($ppidFt['user'])->get(route('outgoing.index', ['jenis' => 'sk_dekan']));
        $outgoing->assertOk()
            ->assertSee('Lihat')
            ->assertSee('modal-document-preview')
            ->assertSee($escapedPreviewUrl, false);
    }

    /**
     * @return array{user: User, employee: Employee, position: Position}
     */
    private function createActor(Unit $unit, string $label, string $jenisJabatan, string $roleKode): array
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
            'jenis_jabatan' => $jenisJabatan,
            'aktif' => true,
        ]);
        $role = Role::query()->firstOrCreate(
            ['kode' => $roleKode],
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

        return ['user' => $user, 'employee' => $emp, 'position' => $pos];
    }
}
