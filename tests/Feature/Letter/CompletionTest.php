<?php

namespace Tests\Feature\Letter;

use App\Actions\Document\UploadFinalReply;
use App\Actions\Document\UploadReplyStage;
use App\Actions\Letter\CompleteLetter;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Exceptions\VersionConflictException;
use App\Models\Assignment;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Support\LetterTiming;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompletionTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $ppidPos;

    private Position $deanPos;

    private User $ppidUser;

    private User $deanUser;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);
        $permDraft = Permission::create(['kode' => 'reply.draft', 'nama' => 'Unggah konsep']);
        $permInitial = Permission::create(['kode' => 'reply.initial', 'nama' => 'Unggah paraf']);
        $permSign = Permission::create(['kode' => 'letter.sign', 'nama' => 'Tanda tangan final']);
        $role->izin()->attach([$permDraft->id, $permInitial->id, $permSign->id]);

        [$this->ppidPos, $this->ppidUser] = $this->createActor($this->ft, 'PPID FT', 'ppid', 'ppid_t23', $role);
        [$this->deanPos, $this->deanUser] = $this->createActor($this->ft, 'Dekan FT', 'dean', 'dekan_t23', $role);
    }

    public function test_u12_requires_note_always_and_final_reply_only_when_butuh_balasan_is_true(): void
    {
        $complete = new CompleteLetter;

        // 1. butuh_balasan = false completes cleanly with note and no document.
        $noReplyLetter = $this->makeRegisteredLetter(false);
        $missingNote = false;
        try {
            $complete->handle($noReplyLetter['letter']->id, $this->ppidUser, $this->ppidPos, $noReplyLetter['versi'], 'c-empty-1', '   ');
        } catch (DomainException) {
            $missingNote = true;
        }
        $this->assertTrue($missingNote);

        $doneNoReply = $complete->handle($noReplyLetter['letter']->id, $this->ppidUser, $this->ppidPos, $noReplyLetter['versi'], 'c-ok-1', 'Diarsipkan untuk diketahui.');
        $this->assertSame('completed', $doneNoReply['status_kode']);

        $freshNoReply = $noReplyLetter['letter']->fresh();
        $this->assertNotNull($freshNoReply->selesai_pada);
        $ageAtClose = LetterTiming::umurGlobalDetik($freshNoReply, $freshNoReply->selesai_pada->copy()->addDays(2));
        $ageAtCloseExact = LetterTiming::umurGlobalDetik($freshNoReply, $freshNoReply->selesai_pada);
        $this->assertSame($ageAtCloseExact, $ageAtClose);
        $this->assertSame(0, LetterTransfer::query()->where('surat_id', $freshNoReply->id)->whereNull('keluar_pada')->count());
        $this->assertGreaterThanOrEqual(0, $ageAtClose);
        $this->assertSame(1, AuditEvent::query()->where('tabel_sasaran', 'surat')->where('sasaran_id', $freshNoReply->id)->where('aksi', 'letter.completed')->count());

        // 2. butuh_balasan = true blocks completion until valid final reply + surat_keluar exist.
        $replyLetter = $this->makeRegisteredLetter(true);
        $blockedNoFinal = false;
        try {
            $complete->handle($replyLetter['letter']->id, $this->ppidUser, $this->ppidPos, $replyLetter['versi'], 'c-block-2', 'Selesai tanpa balasan.');
        } catch (DomainException) {
            $blockedNoFinal = true;
        }
        $this->assertTrue($blockedNoFinal);

        $stage = new UploadReplyStage;
        $stage->handle($replyLetter['letter']->id, Document::JENIS_KONSEP, UploadedFile::fake()->create('konsep.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'), $this->deanUser, $this->deanPos);
        $stage->handle($replyLetter['letter']->id, Document::JENIS_PARAF, UploadedFile::fake()->create('paraf.pdf', 20, 'application/pdf'), $this->deanUser, $this->deanPos);
        (new UploadFinalReply)->handle($replyLetter['letter']->id, UploadedFile::fake()->create('final.pdf', 25, 'application/pdf'), $this->deanUser, $this->deanPos, 'surat_biasa_eksternal', 'ALL', '2026-12-27');

        $freshReply = $replyLetter['letter']->fresh();
        $doneReply = $complete->handle($freshReply->id, $this->ppidUser, $this->ppidPos, $freshReply->versi, 'c-ok-2', 'Balasan final sudah diterbitkan.');
        $this->assertSame('completed', $doneReply['status_kode']);

        // Replay is idempotent.
        $replay = $complete->handle($freshReply->id, $this->ppidUser, $this->ppidPos, $freshReply->versi, 'c-ok-2', 'Balasan final sudah diterbitkan.');
        $this->assertTrue($replay['replay']);
    }

    public function test_u12_stale_send_racing_completed_letter_fails_with_409_conflict(): void
    {
        $reg = $this->makeRegisteredLetter(false);
        $letterId = $reg['letter']->id;
        $staleVersion = $reg['versi'];

        // Complete wins first.
        (new CompleteLetter)->handle($letterId, $this->ppidUser, $this->ppidPos, $staleVersion, 'c-race', 'Ditutup lebih dulu.');

        // Concurrent send carrying the stale version fails cleanly with HTTP 409 conflict.
        $conflict = false;
        try {
            (new TransferLetter)->handle(
                suratId: $letterId,
                aktor: $this->ppidUser,
                jabatanAktor: $this->ppidPos,
                jabatanPenerima: $this->deanPos,
                expectedVersion: $staleVersion,
                idempotencyKey: 'send-race-loser',
            );
        } catch (VersionConflictException) {
            $conflict = true;
        }
        $this->assertTrue($conflict);
        $this->assertSame(0, LetterTransfer::query()->where('surat_id', $letterId)->whereNull('keluar_pada')->count());
    }

    /**
     * @return array{letter: Letter, versi: int}
     */
    private function makeRegisteredLetter(bool $butuhBalasan): array
    {
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji T23',
            'diajukan_pada' => now('UTC')->subHours(5),
            'perihal' => $butuhBalasan ? 'Surat Butuh Balasan' : 'Surat Tanpa Balasan',
            'butuh_balasan' => $butuhBalasan,
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = (new RegisterFacultyArchive)->handle($letter->id, $this->ppidUser, $this->ppidPos, 1, 'reg-t23-'.$letter->id, [], '2026');

        return ['letter' => $letter->fresh(), 'versi' => $reg['versi']];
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
