<?php

namespace Tests\Feature\Document;

use App\Actions\Document\UploadReplyStage;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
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
use InvalidArgumentException;
use Tests\TestCase;

class DraftAndInitialsTest extends TestCase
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

        $roleInitial = Role::create(['kode' => 'verifier', 'nama' => 'Pemeriksa Paraf']);
        $roleInitial->izin()->attach($permInitial->id);

        $roleDean = Role::create(['kode' => 'dean', 'nama' => 'Dekan']);
        $roleDean->izin()->attach($permSign->id);

        [$this->drafterPos, $this->drafter] = $this->createActor($ft, 'Staf Konseptor', 'staff', 'konseptor_t19', $roleDraft);
        [$this->verifierPos, $this->verifier] = $this->createActor($ft, 'Kasubag', 'supervisor', 'paraf_t19', $roleInitial);
        [$this->deanPos, $this->dean] = $this->createActor($ft, 'Dekan FT', 'dean', 'dekan_t19', $roleDean);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->letter = Letter::create([
            'fakultas_asal_id' => $ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'internal_prodi',
            'nama_pengirim' => 'Prodi Informatika',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Balasan Surat Uji T19',
            'butuh_balasan' => true,
            'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
            'versi' => 1,
        ]);
    }

    public function test_u11_revising_draft_after_initials_invalidates_approval_and_preserves_versions(): void
    {
        $action = new UploadReplyStage;

        $draftV1 = $action->handle(
            $this->letter->id,
            Document::JENIS_KONSEP,
            UploadedFile::fake()->create('konsep-v1.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            $this->drafter,
            $this->drafterPos,
        );

        $this->assertSame(Letter::BALASAN_KONSEP, $this->letter->fresh()->tahap_balasan);

        $parafV1 = $action->handle(
            $this->letter->id,
            Document::JENIS_PARAF,
            UploadedFile::fake()->create('paraf-v1.pdf', 30, 'application/pdf'),
            $this->verifier,
            $this->verifierPos,
        );

        $fresh = $this->letter->fresh();
        $this->assertSame(Letter::BALASAN_PARAF, $fresh->tahap_balasan);
        $this->assertSame($draftV1->id, $fresh->versi_paraf_mengacu_id);

        // Revise draft after initials -> must mark perlu_paraf_ulang while keeping prior versions intact.
        $draftV2 = $action->handle(
            $this->letter->id,
            Document::JENIS_KONSEP,
            UploadedFile::fake()->create('konsep-v2.docx', 25, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            $this->drafter,
            $this->drafterPos,
        );

        $fresh = $this->letter->fresh();
        $this->assertSame(Letter::BALASAN_PERLU_PARAF_ULANG, $fresh->tahap_balasan);
        $this->assertSame(2, $draftV2->nomor_versi);
        $this->assertSame(2, DocumentVersion::query()->where('dokumen_id', $draftV1->dokumen_id)->count());
        $this->assertSame(1, DocumentVersion::query()->where('dokumen_id', $parafV1->dokumen_id)->count());

        // Attempting to upload final while perlu_paraf_ulang must be rejected.
        $blockedFinal = false;
        try {
            $action->handle(
                $this->letter->id,
                Document::JENIS_FINAL,
                UploadedFile::fake()->create('final-ditolak.pdf', 30, 'application/pdf'),
                $this->dean,
                $this->deanPos,
            );
        } catch (DomainException) {
            $blockedFinal = true;
        }
        $this->assertTrue($blockedFinal, 'Final upload must be blocked after draft revision until re-initialed.');

        // Re-initial references draft v2, then final succeeds.
        $parafV2 = $action->handle(
            $this->letter->id,
            Document::JENIS_PARAF,
            UploadedFile::fake()->create('paraf-v2.pdf', 32, 'application/pdf'),
            $this->verifier,
            $this->verifierPos,
        );

        $this->assertSame(2, $parafV2->nomor_versi);
        $this->assertSame($draftV2->id, $this->letter->fresh()->versi_paraf_mengacu_id);

        $finalV1 = $action->handle(
            $this->letter->id,
            Document::JENIS_FINAL,
            UploadedFile::fake()->create('final-v1.pdf', 40, 'application/pdf'),
            $this->dean,
            $this->deanPos,
        );

        $this->assertSame(Letter::BALASAN_FINAL, $this->letter->fresh()->tahap_balasan);
        $this->assertSame(1, $finalV1->nomor_versi);
    }

    public function test_u11_enforces_stage_permissions_and_file_extensions(): void
    {
        $action = new UploadReplyStage;

        // Paraf before any draft must fail.
        $noDraft = false;
        try {
            $action->handle(
                $this->letter->id,
                Document::JENIS_PARAF,
                UploadedFile::fake()->create('paraf-awal.pdf', 20, 'application/pdf'),
                $this->verifier,
                $this->verifierPos,
            );
        } catch (DomainException) {
            $noDraft = true;
        }
        $this->assertTrue($noDraft);

        // Unauthorized role for konsep stage must fail.
        $unauthorized = false;
        try {
            $action->handle(
                $this->letter->id,
                Document::JENIS_KONSEP,
                UploadedFile::fake()->create('konsep.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
                $this->verifier,
                $this->verifierPos,
            );
        } catch (DomainException) {
            $unauthorized = true;
        }
        $this->assertTrue($unauthorized);

        // Wrong extension for konsep (PDF instead of DOCX) must fail.
        $wrongExt = false;
        try {
            $action->handle(
                $this->letter->id,
                Document::JENIS_KONSEP,
                UploadedFile::fake()->create('konsep.pdf', 20, 'application/pdf'),
                $this->drafter,
                $this->drafterPos,
            );
        } catch (InvalidArgumentException) {
            $wrongExt = true;
        }
        $this->assertTrue($wrongExt);

        // Valid DOCX draft works, then drafter cannot upload paraf.
        $action->handle(
            $this->letter->id,
            Document::JENIS_KONSEP,
            UploadedFile::fake()->create('konsep.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            $this->drafter,
            $this->drafterPos,
        );

        $wrongRoleParaf = false;
        try {
            $action->handle(
                $this->letter->id,
                Document::JENIS_PARAF,
                UploadedFile::fake()->create('paraf.pdf', 20, 'application/pdf'),
                $this->drafter,
                $this->drafterPos,
            );
        } catch (DomainException) {
            $wrongRoleParaf = true;
        }
        $this->assertTrue($wrongRoleParaf);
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
