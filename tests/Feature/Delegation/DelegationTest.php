<?php

namespace Tests\Feature\Delegation;

use App\Actions\Delegation\CreateDelegation;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DelegationTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $deanPos;

    private Position $wdPos;

    private Employee $deanEmp;

    private Employee $wdEmp;

    private User $wdUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->deanPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'Dekan', 'jenis_jabatan' => 'dean']);
        $this->wdPos = Position::create(['unit_id' => $this->ft->id, 'nama' => 'Wakil Dekan 1', 'jenis_jabatan' => 'vice_dean']);

        $this->deanEmp = Employee::create(['nama_lengkap' => 'Dekan FT', 'aktif' => true]);
        $this->wdEmp = Employee::create(['nama_lengkap' => 'WD1 FT', 'aktif' => true]);

        $this->wdUser = User::create([
            'pegawai_id' => $this->wdEmp->id,
            'name' => $this->wdEmp->nama_lengkap,
            'username' => 'wd1_ft',
            'email' => 'wd1@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        $deanRole = Role::create(['kode' => 'dean', 'nama' => 'Dekan']);
        $transferPerm = Permission::create(['kode' => 'letter.transfer', 'nama' => 'Teruskan surat']);
        $deanRole->izin()->attach([$transferPerm->id]);

        Assignment::create([
            'pegawai_id' => $this->deanEmp->id,
            'jabatan_id' => $this->deanPos->id,
            'peran_id' => $deanRole->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);
    }

    public function test_u10_delegation_grants_only_scoped_permissions_within_active_period(): void
    {
        $action = new CreateDelegation;
        $start = now('UTC')->subHour();
        $end = now('UTC')->addHour();

        $delegation = $action->handle(
            jabatanId: $this->deanPos->id,
            pemberiPegawaiId: $this->deanEmp->id,
            penggantiPegawaiId: $this->wdEmp->id,
            izinTerbatas: ['letter.transfer'],
            mulaiPada: $start,
            berakhirPada: $end,
            alasan: 'Cuti tahunan Dekan',
        );

        $this->assertTrue($this->wdUser->punyaIzinAktif('letter.transfer', $this->deanPos, now('UTC')));
        $this->assertFalse($this->wdUser->punyaIzinAktif('letter.sign', $this->deanPos, now('UTC')));

        // Before start and at/after end, substitute loses authority immediately.
        $this->assertFalse($this->wdUser->punyaIzinAktif('letter.transfer', $this->deanPos, $start->copy()->subSecond()));
        $this->assertFalse($this->wdUser->punyaIzinAktif('letter.transfer', $this->deanPos, $end->copy()));

        // Revocation revokes authority immediately.
        $delegation->update(['dicabut_pada' => now('UTC')]);
        $this->assertFalse($this->wdUser->punyaIzinAktif('letter.transfer', $this->deanPos, now('UTC')));
    }

    public function test_overlapping_delegations_for_same_position_are_rejected_and_adjacent_allowed(): void
    {
        $action = new CreateDelegation;
        $otherEmp = Employee::create(['nama_lengkap' => 'WD2 FT', 'aktif' => true]);

        $start1 = now('UTC')->addDay()->startOfDay();
        $end1 = $start1->copy()->addDays(3);

        $action->handle(
            jabatanId: $this->deanPos->id,
            pemberiPegawaiId: $this->deanEmp->id,
            penggantiPegawaiId: $this->wdEmp->id,
            izinTerbatas: ['letter.transfer'],
            mulaiPada: $start1,
            berakhirPada: $end1,
            alasan: 'Dinas luar tahap 1',
        );

        $overlapCaught = false;
        try {
            $action->handle(
                jabatanId: $this->deanPos->id,
                pemberiPegawaiId: $this->deanEmp->id,
                penggantiPegawaiId: $otherEmp->id,
                izinTerbatas: ['letter.transfer'],
                mulaiPada: $start1->copy()->addDay(),
                berakhirPada: $end1->copy()->addDay(),
                alasan: 'Tumpang tindih',
            );
        } catch (DomainException) {
            $overlapCaught = true;
        }
        $this->assertTrue($overlapCaught, 'Expected overlapping delegation to be rejected.');

        // Adjacent non-overlapping window [end1, end1 + 2 days) is allowed.
        $adjacent = $action->handle(
            jabatanId: $this->deanPos->id,
            pemberiPegawaiId: $this->deanEmp->id,
            penggantiPegawaiId: $otherEmp->id,
            izinTerbatas: ['letter.transfer'],
            mulaiPada: $end1,
            berakhirPada: $end1->copy()->addDays(2),
            alasan: 'Dinas luar tahap 2',
        );

        $this->assertNotNull($adjacent->id);
    }

    public function test_self_delegation_invalid_period_and_cycles_are_rejected(): void
    {
        $action = new CreateDelegation;
        $start = now('UTC')->addDay();
        $end = $start->copy()->addDays(2);

        $selfCaught = false;
        try {
            $action->handle($this->deanPos->id, $this->deanEmp->id, $this->deanEmp->id, ['letter.transfer'], $start, $end, 'Self');
        } catch (InvalidArgumentException) {
            $selfCaught = true;
        }
        $this->assertTrue($selfCaught, 'Expected self-delegation to be rejected.');

        $invalidRangeCaught = false;
        try {
            $action->handle($this->deanPos->id, $this->deanEmp->id, $this->wdEmp->id, ['letter.transfer'], $end, $start, 'Bad range');
        } catch (InvalidArgumentException) {
            $invalidRangeCaught = true;
        }
        $this->assertTrue($invalidRangeCaught, 'Expected inverted delegation period to be rejected.');

        // A -> B is valid; B -> A in overlapping period must be rejected as a cycle.
        $action->handle($this->deanPos->id, $this->deanEmp->id, $this->wdEmp->id, ['letter.transfer'], $start, $end, 'A to B');

        $cycleCaught = false;
        try {
            $action->handle($this->wdPos->id, $this->wdEmp->id, $this->deanEmp->id, ['letter.transfer'], $start, $end, 'B to A');
        } catch (DomainException) {
            $cycleCaught = true;
        }
        $this->assertTrue($cycleCaught, 'Expected delegation cycle A -> B -> A to be rejected.');
    }
}
