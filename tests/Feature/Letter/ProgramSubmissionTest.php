<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\SubmitProgramLetter;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Unit $ti;

    private Position $kaprodiPos;

    private Position $deanPos;

    private Position $ppidFtPos;

    private Position $ppidFePos;

    private User $kaprodiUser;

    private Role $operatorRole;

    private LetterProperty $biasa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $this->ti = Unit::create([
            'induk_id' => $this->ft->id,
            'jenis' => Unit::JENIS_PRODI,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
        ]);

        $this->deanPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'Dekan', 'jenis_jabatan' => 'dean']);
        $this->ppidFtPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'PPID FT 1', 'jenis_jabatan' => 'ppid']);
        $this->ppidFePos = Position::create(['unit_id' => $this->fe->id, 'nama' => 'PPID FE 1', 'jenis_jabatan' => 'ppid']);
        $this->kaprodiPos = Position::create(['unit_id' => $this->ti->id, 'nama' => 'Kaprodi TI', 'jenis_jabatan' => 'program_head']);

        $kaprodiRole = Role::create(['kode' => 'program_head', 'nama' => 'Kaprodi']);
        $ppidRole = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);
        $this->operatorRole = Role::create(['kode' => 'program_operator', 'nama' => 'Operator Prodi']);

        $ppidFtEmp = Employee::create(['nama_lengkap' => 'PPID FT 1 Holder', 'aktif' => true]);
        $ppidFeEmp = Employee::create(['nama_lengkap' => 'PPID FE 1 Holder', 'aktif' => true]);
        Assignment::create([
            'pegawai_id' => $ppidFtEmp->id,
            'jabatan_id' => $this->ppidFtPos->id,
            'peran_id' => $ppidRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);
        Assignment::create([
            'pegawai_id' => $ppidFeEmp->id,
            'jabatan_id' => $this->ppidFePos->id,
            'peran_id' => $ppidRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        $kaprodiEmp = Employee::create(['nama_lengkap' => 'Dr. Kaprodi TI', 'aktif' => true]);
        $this->kaprodiUser = User::create([
            'pegawai_id' => $kaprodiEmp->id,
            'name' => $kaprodiEmp->nama_lengkap,
            'username' => 'kaprodi_ti',
            'email' => 'kaprodi.ti@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        Assignment::create([
            'pegawai_id' => $kaprodiEmp->id,
            'jabatan_id' => $this->kaprodiPos->id,
            'peran_id' => $kaprodiRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        $this->biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
    }

    public function test_u02_kaprodi_submission_autofills_origin_selects_primary_operator_and_separates_dates(): void
    {
        // Two active operators in TI; secondary created first, primary created second.
        $secondaryOp = $this->createOperator('op_ti_2', 'Operator TI 2', utama: false);
        $primaryOp = $this->createOperator('op_ti_1', 'Operator TI 1', utama: true);

        $action = new SubmitProgramLetter;
        $surat = $action->handle($this->kaprodiUser, $this->kaprodiPos, [
            'tujuan_awal_jabatan_id' => $this->deanPos->id,
            'sifat_id' => $this->biasa->id,
            'nomor_asal' => '0042/TI/FT/2026',
            'tanggal_surat' => '2026-12-10',
            'perihal' => 'Pengajuan SK Pembimbing',
            'catatan_awal' => 'Mohon diproses',
        ]);

        $this->assertSame($this->ti->id, $surat->asal_unit_id);
        $this->assertSame($this->ft->id, $surat->fakultas_asal_id);
        $this->assertSame($this->ti->id, $surat->prodi_asal_id);
        $this->assertSame($this->kaprodiUser->pegawai_id, $surat->pengirim_pegawai_id);
        $this->assertSame($primaryOp->pegawai_id, $surat->operator_pegawai_id);
        $this->assertNotSame($secondaryOp->pegawai_id, $surat->operator_pegawai_id);
        $this->assertSame($this->deanPos->id, $surat->tujuan_awal_jabatan_id);
        $this->assertSame(Letter::TAHAP_MENUNGGU_OPERATOR, $surat->tahap_pra_registrasi);
        $this->assertFalse($surat->perlu_penugasan_operator);
        $this->assertSame('0042/TI/FT/2026', $surat->nomor_asal);

        // Real document date stays distinct from UTC submission timestamp used for global age.
        $this->assertSame('2026-12-10', $surat->tanggal_surat->format('Y-m-d'));
        $this->assertNotNull($surat->diajukan_pada);
        $this->assertNotSame($surat->tanggal_surat->format('Y-m-d'), $surat->diajukan_pada->format('Y-m-d'));

        // Primary operator can forward to active PPID in same faculty; cross-faculty PPID rejected.
        $crossFacultyCaught = false;
        try {
            $action->forwardToPpid($surat, $primaryOp, $this->ppidFePos);
        } catch (DomainException) {
            $crossFacultyCaught = true;
        }
        $this->assertTrue($crossFacultyCaught, 'Expected cross-faculty PPID forwarding to be rejected.');

        $forwarded = $action->forwardToPpid($surat, $primaryOp, $this->ppidFtPos);
        $this->assertSame(Letter::TAHAP_MENUNGGU_PPID, $forwarded->tahap_pra_registrasi);
        $this->assertSame($this->ppidFtPos->id, $forwarded->pemegang_pra_registrasi_jabatan_id);
        $this->assertSame($this->deanPos->id, $forwarded->tujuan_awal_jabatan_id);
        $this->assertSame('Pengajuan SK Pembimbing', $forwarded->perihal);
    }

    public function test_missing_active_operator_saves_recoverable_draft(): void
    {
        $action = new SubmitProgramLetter;
        $surat = $action->handle($this->kaprodiUser, $this->kaprodiPos, [
            'tujuan_awal_jabatan_id' => $this->deanPos->id,
            'sifat_id' => $this->biasa->id,
            'tanggal_surat' => '2026-12-20',
            'perihal' => 'Draf Tanpa Operator',
        ]);

        $this->assertSame(Letter::TAHAP_DRAFT, $surat->tahap_pra_registrasi);
        $this->assertNull($surat->operator_pegawai_id);
        $this->assertTrue($surat->perlu_penugasan_operator);
        $this->assertSame($this->deanPos->id, $surat->tujuan_awal_jabatan_id);
        $this->assertNotNull($surat->id);
    }

    private function createOperator(string $username, string $positionName, bool $utama): User
    {
        $emp = Employee::create(['nama_lengkap' => $positionName.' Holder', 'aktif' => true]);
        $pos = Position::create(['unit_id' => $this->ti->id, 'nama' => $positionName, 'jenis_jabatan' => 'program_operator']);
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
            'peran_id' => $this->operatorRole->id,
            'utama' => $utama,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        return $user;
    }
}
