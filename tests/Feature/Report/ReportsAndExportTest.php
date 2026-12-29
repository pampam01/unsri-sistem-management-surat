<?php

namespace Tests\Feature\Report;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\DispositionInstruction;
use App\Models\Employee;
use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Queries\MonthlyRecapQuery;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndExportTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ppidFt;

    private Position $deanFt;

    private Position $ppidFe;

    private User $ppidFtUser;

    private User $ppidFeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);

        [$this->ppidFt, $this->ppidFtUser] = $this->makeActor($this->ft, 'PPID FT', 'ppid', 'ppid_ft_t29', $role);
        [$this->deanFt] = $this->makeActor($this->ft, 'Dekan FT', 'dean', 'dean_ft_t29', $role);
        [$this->ppidFe, $this->ppidFeUser] = $this->makeActor($this->fe, 'PPID FE', 'ppid', 'ppid_fe_t29', $role);
    }

    public function test_u17_wib_month_boundaries_cross_faculty_isolation_and_formula_safe_csv(): void
    {
        // Four exact UTC boundary instants around December 2026 in Asia/Jakarta (UTC+7):
        $beforeDec = $this->registerAt($this->ft, $this->ppidFtUser, $this->ppidFt, '2026-11-30 16:59:59', 'Sebelum Desember WIB', 'Pengirim A');
        $startDec = $this->registerAt($this->ft, $this->ppidFtUser, $this->ppidFt, '2026-11-30 17:00:00', '=CMD|\'/C calc\'!A0', '+628123');
        $endDec = $this->registerAt($this->ft, $this->ppidFtUser, $this->ppidFt, '2026-12-31 16:59:59', '@SUM(A1:A2)', '-2+3');
        $afterDec = $this->registerAt($this->ft, $this->ppidFtUser, $this->ppidFt, '2026-12-31 17:00:00', 'Setelah Desember WIB', 'Pengirim D');

        // Foreign faculty letter inside December 2026 must NEVER leak into FT.
        $feLetter = $this->registerAt($this->fe, $this->ppidFeUser, $this->ppidFe, '2026-12-15 03:00:00', 'Rahasia FE Desember', 'Pengirim FE');

        // HTML monthly recap checks WIB boundaries and ignores tampered fakultas_id.
        $recap = $this->actingAs($this->ppidFtUser)
            ->get(route('reports.recap', ['bulan' => '2026-12', 'fakultas_id' => $this->fe->id]));

        $recap->assertOk();
        $recap->assertSee('=CMD|', false);
        $recap->assertSee('@SUM(A1:A2)', false);
        $recap->assertDontSee('Sebelum Desember WIB', false);
        $recap->assertDontSee('Setelah Desember WIB', false);
        $recap->assertDontSee('Rahasia FE Desember', false);

        // Streamed CSV export checks headers, exact rows, and formula-injection escaping.
        $csvRes = $this->actingAs($this->ppidFtUser)
            ->get(route('reports.recap.csv', ['bulan' => '2026-12', 'fakultas_id' => $this->fe->id]));

        $csvRes->assertOk();
        $csvRes->assertHeader('Cache-Control', 'no-store, private');
        $csvRes->assertHeader('X-Content-Type-Options', 'nosniff');

        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString("'=CMD|'/C calc'!A0", $csv);
        $this->assertStringContainsString("'+628123", $csv);
        $this->assertStringContainsString("'@SUM(A1:A2)", $csv);
        $this->assertStringContainsString("'-2+3", $csv);
        $this->assertStringNotContainsString('Sebelum Desember WIB', $csv);
        $this->assertStringNotContainsString('Setelah Desember WIB', $csv);
        $this->assertStringNotContainsString('Rahasia FE Desember', $csv);

        // Ensure leading-whitespace formula payloads are also neutralized.
        $this->assertSame("'  =HYPERLINK(\"x\")", MonthlyRecapQuery::csvSafe('  =HYPERLINK("x")'));
        $this->assertSame('Normal text', MonthlyRecapQuery::csvSafe('Normal text'));

        // Invalid month format returns 422.
        $this->actingAs($this->ppidFtUser)
            ->get(route('reports.recap', ['bulan' => '2026-13']))
            ->assertStatus(422);

        // Keep unused refs explicitly asserted for clarity.
        $this->assertNotSame($beforeDec['letter']->id, $afterDec['letter']->id);
        $this->assertNotSame($startDec['letter']->id, $endDec['letter']->id);
        $this->assertNotNull($feLetter['letter']->id);
    }

    public function test_u17_printable_disposition_and_revoked_user_access_control(): void
    {
        $ftReg = $this->registerAt($this->ft, $this->ppidFtUser, $this->ppidFt, '2026-12-10 02:00:00', 'Surat Cetak FT', 'Dinas Pendidikan');
        $feReg = $this->registerAt($this->fe, $this->ppidFeUser, $this->ppidFe, '2026-12-10 02:00:00', 'Surat Cetak FE', 'Dinas FE');

        $instruction = DispositionInstruction::query()->orderBy('urutan')->firstOrFail();

        (new TransferLetter)->handle(
            suratId: $ftReg['letter']->id,
            aktor: $this->ppidFtUser,
            jabatanAktor: $this->ppidFt,
            jabatanPenerima: $this->deanFt,
            expectedVersion: $ftReg['versi'],
            idempotencyKey: 'send-t29-print',
            instruksiIds: [$instruction->id],
            catatan: 'Mohon arahan Dekan',
        );

        // FT user can print FT disposition sheet with timeline & instruction.
        $this->actingAs($this->ppidFtUser)
            ->get(route('reports.disposition.print', ['surat' => $ftReg['letter']->id]))
            ->assertOk()
            ->assertSee('LEMBAR DISPOSISI - FAKULTAS TEKNIK', false)
            ->assertSee('Surat Cetak FT', false)
            ->assertSee($instruction->nama, false)
            ->assertSee('Mohon arahan Dekan', false);

        // FT user CANNOT print FE disposition sheet (403).
        $this->actingAs($this->ppidFtUser)
            ->get(route('reports.disposition.print', ['surat' => $feReg['letter']->id]))
            ->assertForbidden();

        // Revoked FT user loses access to recap, CSV, and print disposition immediately (403).
        Assignment::query()->where('jabatan_id', $this->ppidFt->id)->update(['dicabut_pada' => now('UTC')]);

        $this->actingAs($this->ppidFtUser)->get(route('reports.recap'))->assertForbidden();
        $this->actingAs($this->ppidFtUser)->get(route('reports.recap.csv'))->assertForbidden();
        $this->actingAs($this->ppidFtUser)->get(route('reports.disposition.print', ['surat' => $ftReg['letter']->id]))->assertForbidden();
    }

    /**
     * @return array{letter: Letter, versi: int}
     */
    private function registerAt(
        Unit $fakultas,
        User $user,
        Position $position,
        string $terdaftarUtc,
        string $perihal,
        string $pengirim,
    ): array {
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $letter = Letter::create([
            'fakultas_asal_id' => $fakultas->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => $pengirim,
            'diajukan_pada' => $terdaftarUtc,
            'perihal' => $perihal,
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = (new RegisterFacultyArchive)->handle(
            $letter->id,
            $user,
            $position,
            1,
            'reg-t29-'.$letter->id,
            [],
            '2026',
        );

        FacultyRegistration::query()
            ->where('surat_id', $letter->id)
            ->where('fakultas_id', $fakultas->id)
            ->update(['terdaftar_pada' => $terdaftarUtc]);

        return ['letter' => $letter->fresh(), 'versi' => $reg['versi']];
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function makeActor(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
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
