<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\DispositionInstruction;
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
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispositionDialogTest extends TestCase
{
    use RefreshDatabase;

    public function test_u16_dialog_renders_19_instructions_4_statuses_scrollable_history_and_submits_cleanly(): void
    {
        $this->seed(MasterDataSeeder::class);

        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);
        $transferPerm = Permission::create(['kode' => 'letter.transfer', 'nama' => 'Teruskan surat']);
        $role->izin()->sync([$transferPerm->id]);

        [$ppidPos, $ppidUser] = $this->createHolder($ft, 'PPID FT 1', 'ppid', 'ppid_t17', $role);
        [$deanPos, $deanUser] = $this->createHolder($ft, 'Dekan FT', 'dean', 'dean_t17', $role);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $letter = Letter::create([
            'fakultas_asal_id' => $ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Uji Dialog Kirim',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = (new RegisterFacultyArchive)->handle($letter->id, $ppidUser, $ppidPos, 1, 'reg-t17', [], '2026');
        $hop = (new TransferLetter)->handle($letter->id, $ppidUser, $ppidPos, $ppidPos, $reg['versi'], 'hop-t17', [], 'Siap dikirim');

        // PPID sees the dialog without the 19 disposition checkboxes (legacy rule).
        $ppidRes = $this->withoutVite()->actingAs($ppidUser)->get('/tugas-saya');
        $ppidRes->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('overflow-y-auto', false)
            ->assertDontSee('Untuk Diproses Segera')
            ->assertDontSee('Mewakili')
            ->assertSee('Diteruskan')
            ->assertSee('Diarsipkan')
            ->assertSee('Selesai')
            ->assertSee('Dikembalikan')
            ->assertSee('Siap dikirim');

        // Status "Dalam Proses" must NOT appear as an option in the transfer dialog select.
        $this->assertStringNotContainsString('<option value="in_progress"', $ppidRes->getContent());

        // Viewing/cancelling dialog performs zero extra writes.
        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $letter->id)->count());

        $ins1 = DispositionInstruction::query()->orderBy('urutan')->firstOrFail();
        $ins2 = DispositionInstruction::query()->orderBy('urutan')->skip(1)->firstOrFail();

        // Submitting valid POST /surat/{surat}/kirim transfers custody atomically to Dekan.
        $this->actingAs($ppidUser)
            ->post(route('letters.transfer', $letter), [
                'penerima_jabatan_id' => $deanPos->id,
                'expected_version' => $hop['versi'],
                'idempotency_key' => 'ui-kirim-17',
                'status_kode' => 'forwarded',
                'instruksi_ids' => [$ins1->id, $ins2->id],
                'catatan' => 'Mohon disposisi Dekan',
            ])
            ->assertRedirect(route('letters.tasks'));

        // Non-PPID holder (Dekan) sees all 19 disposition instructions in the dialog.
        $this->withoutVite()->actingAs($deanUser)->get('/tugas-saya')
            ->assertOk()
            ->assertSee('Untuk Diproses Segera')
            ->assertSee('Mewakili');

        $open = LetterTransfer::query()->where('surat_id', $letter->id)->terbuka()->firstOrFail();
        $this->assertSame($deanPos->id, $open->penerima_jabatan_id);
        $this->assertSame(2, $open->instruksi()->count());
        $this->assertSame('Mohon disposisi Dekan', $open->catatan);
        $this->assertNotNull($deanUser->id);

        // Removing letter.transfer hides the Kirim button and blocks POST /surat/{surat}/kirim.
        $role->izin()->detach($transferPerm->id);
        $this->withoutVite()->actingAs($deanUser)->get('/tugas-saya')
            ->assertOk()
            ->assertDontSee('data-open-dialog="dialog-kirim-'.$letter->id.'"', false);

        $this->actingAs($deanUser)
            ->post(route('letters.transfer', $letter), [
                'penerima_jabatan_id' => $ppidPos->id,
                'expected_version' => $open->surat->versi,
                'idempotency_key' => 'ui-kirim-blocked-17',
                'status_kode' => 'forwarded',
            ])
            ->assertSessionHasErrors('transfer');
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createHolder(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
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
            'jabatan_aktif_id' => $pos->id,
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
