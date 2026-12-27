<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\SubmitProgramLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Queries\RecommendPpidQuery;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpidRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $ti;

    private Role $ppidRole;

    private Role $kaprodiRole;

    private Role $operatorRole;

    private LetterProperty $biasa;

    private LetterStatus $inProgress;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->ti = Unit::create([
            'induk_id' => $this->ft->id,
            'jenis' => Unit::JENIS_PRODI,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
        ]);

        $this->ppidRole = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);
        $this->kaprodiRole = Role::create(['kode' => 'program_head', 'nama' => 'Kaprodi']);
        $this->operatorRole = Role::create(['kode' => 'program_operator', 'nama' => 'Operator Prodi']);

        $this->biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $this->inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();
    }

    public function test_u03_ranks_by_smallest_queue_then_longest_idle_and_excludes_inactive_ppid(): void
    {
        $query = new RecommendPpidQuery;

        // No active PPID returns empty list cleanly.
        $this->assertCount(0, $query->listForFaculty($this->ft->id));

        $ppid1 = $this->createPpid('PPID FT 1', activeAssignment: true);
        $ppid2 = $this->createPpid('PPID FT 2', activeAssignment: true);
        $ppid3 = $this->createPpid('PPID FT 3', activeAssignment: true);
        $inactivePpid = $this->createPpid('PPID FT 4', activeAssignment: false);

        // PPID 1 has 2 pending; PPID 2 has 1 pending (updated recently); PPID 3 has 1 pending (updated older).
        $this->seedPendingLetter($ppid1->id, '2026-12-27 01:00:00');
        $this->seedPendingLetter($ppid1->id, '2026-12-27 02:00:00');
        $this->seedPendingLetter($ppid2->id, '2026-12-27 05:00:00');
        $this->seedPendingLetter($ppid3->id, '2026-12-27 01:30:00');

        $ranked = $query->listForFaculty($this->ft->id);

        $this->assertSame([$ppid3->id, $ppid2->id, $ppid1->id], $ranked->pluck('jabatan_id')->all());
        $this->assertTrue($ranked[0]['direkomendasikan']);
        $this->assertFalse($ranked[1]['direkomendasikan']);
        $this->assertFalse($ranked->pluck('jabatan_id')->contains($inactivePpid->id));
    }

    public function test_u03_allows_non_recommended_manual_choice_and_rejects_ppid_without_active_officer(): void
    {
        $ppidRecommended = $this->createPpid('PPID FT 1', activeAssignment: true);
        $ppidManual = $this->createPpid('PPID FT 2', activeAssignment: true);
        $ppidVacant = $this->createPpid('PPID FT 3', activeAssignment: false);

        $this->seedPendingLetter($ppidManual->id, '2026-12-27 04:00:00');

        $deanPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'Dekan', 'jenis_jabatan' => 'dean']);
        $kaprodiPos = Position::create(['unit_id' => $this->ti->id, 'nama' => 'Kaprodi TI', 'jenis_jabatan' => 'program_head']);
        $opPos = Position::create(['unit_id' => $this->ti->id, 'nama' => 'Operator TI', 'jenis_jabatan' => 'program_operator']);

        $kaprodiEmp = Employee::create(['nama_lengkap' => 'Kaprodi TI', 'aktif' => true]);
        $opEmp = Employee::create(['nama_lengkap' => 'Operator TI', 'aktif' => true]);

        $kaprodiUser = User::create([
            'pegawai_id' => $kaprodiEmp->id,
            'name' => $kaprodiEmp->nama_lengkap,
            'username' => 'kap_t09',
            'email' => 'kap.t09@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);
        $opUser = User::create([
            'pegawai_id' => $opEmp->id,
            'name' => $opEmp->nama_lengkap,
            'username' => 'op_t09',
            'email' => 'op.t09@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        Assignment::create([
            'pegawai_id' => $kaprodiEmp->id,
            'jabatan_id' => $kaprodiPos->id,
            'peran_id' => $this->kaprodiRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);
        Assignment::create([
            'pegawai_id' => $opEmp->id,
            'jabatan_id' => $opPos->id,
            'peran_id' => $this->operatorRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        $action = new SubmitProgramLetter;
        $surat = $action->handle($kaprodiUser, $kaprodiPos, [
            'tujuan_awal_jabatan_id' => $deanPos->id,
            'sifat_id' => $this->biasa->id,
            'perihal' => 'Uji pilihan manual PPID',
        ]);

        // Vacant PPID (no active holder) must be rejected.
        $vacantCaught = false;
        try {
            $action->forwardToPpid($surat, $opUser, $ppidVacant);
        } catch (DomainException) {
            $vacantCaught = true;
        }
        $this->assertTrue($vacantCaught, 'Expected PPID without active assignment to be rejected.');

        // Valid non-recommended manual choice (ppidManual) is preserved.
        $this->assertNotSame($ppidRecommended->id, $ppidManual->id);
        $forwarded = $action->forwardToPpid($surat, $opUser, $ppidManual);
        $this->assertSame($ppidManual->id, $forwarded->pemegang_pra_registrasi_jabatan_id);
        $this->assertSame(Letter::TAHAP_MENUNGGU_PPID, $forwarded->tahap_pra_registrasi);
    }

    private function createPpid(string $nama, bool $activeAssignment): Position
    {
        $pos = Position::create(['unit_id' => $this->ft->id, 'nama' => $nama, 'jenis_jabatan' => 'ppid', 'aktif' => true]);

        if ($activeAssignment) {
            $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
            Assignment::create([
                'pegawai_id' => $emp->id,
                'jabatan_id' => $pos->id,
                'peran_id' => $this->ppidRole->id,
                'utama' => true,
                'mulai_pada' => now('UTC')->subMonth(),
            ]);
        }

        return $pos;
    }

    private function seedPendingLetter(int $ppidPositionId, string $updatedAtUtc): Letter
    {
        $letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'pemegang_pra_registrasi_jabatan_id' => $ppidPositionId,
            'sifat_id' => $this->biasa->id,
            'status_id' => $this->inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Sintetis',
            'diajukan_pada' => $updatedAtUtc,
            'perihal' => 'Antrean PPID',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        // Set updated_at explicitly to test tie-breaker ordering.
        Letter::query()->whereKey($letter->id)->update(['updated_at' => $updatedAtUtc]);

        return $letter;
    }
}
