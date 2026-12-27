<?php

namespace Tests\Feature\Document;

use App\Actions\Document\UploadFinalReply;
use App\Actions\Document\UploadReplyStage;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\NumberAllocation;
use App\Models\OutgoingLetter;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalReplyTest extends TestCase
{
    use RefreshDatabase;

    private Letter $letter;

    private Position $drafterPos;

    private Position $verifierPos;

    private Position $deanPos;

    private User $drafter;

    private User $verifier;

    private User $dean;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $permDraft = Permission::create(['kode' => 'reply.draft', 'nama' => 'Unggah konsep']);
        $permInitial = Permission::create(['kode' => 'reply.initial', 'nama' => 'Unggah paraf']);
        $permSign = Permission::create(['kode' => 'letter.sign', 'nama' => 'Tanda tangan final']);

        $roleDraft = Role::create(['kode' => 'drafter', 'nama' => 'Konseptor']);
        $roleDraft->izin()->attach($permDraft->id);
        $roleInitial = Role::create(['kode' => 'verifier', 'nama' => 'Pemeriksa']);
        $roleInitial->izin()->attach($permInitial->id);
        $roleDean = Role::create(['kode' => 'dean', 'nama' => 'Dekan']);
        $roleDean->izin()->attach($permSign->id);

        [$this->drafterPos, $this->drafter] = $this->createActor($ft, 'Konseptor FT', 'staff', 'draft_t22', $roleDraft);
        [$this->verifierPos, $this->verifier] = $this->createActor($ft, 'Kasubag FT', 'supervisor', 'paraf_t22', $roleInitial);
        [$this->deanPos, $this->dean] = $this->createActor($ft, 'Dekan FT', 'dean', 'dekan_t22', $roleDean);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->letter = Letter::create([
            'fakultas_asal_id' => $ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Instansi Tujuan',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Balasan Resmi Uji T22',
            'butuh_balasan' => true,
            'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
            'versi' => 1,
        ]);
    }

    public function test_u11_repeated_final_upload_reuses_single_outgoing_record_and_number_without_copying_files(): void
    {
        $stage = new UploadReplyStage;
        $finalAction = new UploadFinalReply;

        $stage->handle(
            $this->letter->id,
            Document::JENIS_KONSEP,
            UploadedFile::fake()->create('konsep.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            $this->drafter,
            $this->drafterPos,
        );

        $stage->handle(
            $this->letter->id,
            Document::JENIS_PARAF,
            UploadedFile::fake()->create('paraf.pdf', 25, 'application/pdf'),
            $this->verifier,
            $this->verifierPos,
        );

        $first = $finalAction->handle(
            suratId: $this->letter->id,
            file: UploadedFile::fake()->create('final-v1.pdf', 30, 'application/pdf'),
            aktor: $this->dean,
            jabatanAktor: $this->deanPos,
            jenisRegister: 'surat_biasa_eksternal',
            tanggalKeluar: '2026-12-27',
        );

        $this->assertTrue($first['alokasi_baru']);
        $this->assertSame(1, OutgoingLetter::query()->count());
        $this->assertSame(1, NumberAllocation::query()->count());
        $this->assertSame($first['versi']->id, $first['surat_keluar']->versi_final_id);

        // Repeat final upload (re-scan / corrected signed PDF) -> same surat_keluar & number, new immutable version.
        $second = $finalAction->handle(
            suratId: $this->letter->id,
            file: UploadedFile::fake()->create('final-v2.pdf', 35, 'application/pdf'),
            aktor: $this->dean,
            jabatanAktor: $this->deanPos,
            jenisRegister: 'surat_biasa_eksternal',
            tanggalKeluar: '2026-12-27',
        );

        $this->assertFalse($second['alokasi_baru']);
        $this->assertSame($first['surat_keluar']->id, $second['surat_keluar']->id);
        $this->assertSame($first['surat_keluar']->nomor_surat, $second['surat_keluar']->nomor_surat);
        $this->assertSame(1, OutgoingLetter::query()->count());
        $this->assertSame(1, NumberAllocation::query()->count());
        $this->assertSame($second['versi']->id, $second['surat_keluar']->fresh()->versi_final_id);
        $this->assertNotSame($first['versi']->path_privat, $second['versi']->path_privat);

        // Total stored files = 1 draft + 1 paraf + 2 final = 4 (zero copied duplicates).
        $this->assertCount(4, Storage::disk('local')->allFiles());

        // Revising draft sets perlu_paraf_ulang and blocks final upload until re-initialed.
        $stage->handle(
            $this->letter->id,
            Document::JENIS_KONSEP,
            UploadedFile::fake()->create('konsep-v2.docx', 22, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            $this->drafter,
            $this->drafterPos,
        );

        $blocked = false;
        try {
            $finalAction->handle(
                suratId: $this->letter->id,
                file: UploadedFile::fake()->create('final-v3-blocked.pdf', 30, 'application/pdf'),
                aktor: $this->dean,
                jabatanAktor: $this->deanPos,
            );
        } catch (DomainException) {
            $blocked = true;
        }
        $this->assertTrue($blocked);
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createActor(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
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
