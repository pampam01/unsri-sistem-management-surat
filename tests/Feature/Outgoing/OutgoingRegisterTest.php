<?php

namespace Tests\Feature\Outgoing;

use App\Models\Assignment;
use App\Models\Employee;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class OutgoingRegisterTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private User $ftUser;

    private User $feUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'af', 'nama' => 'Arsip Fakultas']);

        $this->ftUser = $this->makeUser($this->ft, 'Staf AF FT', 'af_ft_t21', $role);
        $this->feUser = $this->makeUser($this->fe, 'Staf AF FE', 'af_fe_t21', $role);
    }

    public function test_all_eleven_register_types_render_empty_and_populated_with_scoped_isolation(): void
    {
        $types = config('outgoing_registers.types');
        $this->assertCount(11, $types);

        foreach ($types as $jenis => $meta) {
            // Empty state
            $emptyRes = $this->actingAs($this->ftUser)->get(route('outgoing.index', ['jenis' => $jenis]));
            $emptyRes->assertOk();
            $emptyRes->assertSee($meta['label'], false);
            $emptyRes->assertSee('Belum ada data pada register', false);

            // Populated state
            $record = OutgoingLetter::create([
                'fakultas_id' => $this->ft->id,
                'jenis_register' => $jenis,
                'nomor_urut' => 1,
                'kode' => $meta['kode_default'],
                'nomor_surat' => "0001/UN9.FT/{$meta['kode_default']}/2026",
                'tanggal_keluar' => '2026-12-27',
                'tentang' => "Uji {$meta['label']}",
            ]);

            $popRes = $this->actingAs($this->ftUser)->get(route('outgoing.index', ['jenis' => $jenis]));
            $popRes->assertOk();
            $popRes->assertSee($record->nomor_surat, false);
            $popRes->assertSee($record->tentang, false);

            // Cross-faculty isolation
            $feRes = $this->actingAs($this->feUser)->get(route('outgoing.index', ['jenis' => $jenis]));
            $feRes->assertOk();
            $feRes->assertDontSee($record->nomor_surat, false);
        }
    }

    public function test_policy_matrix_enforces_per_type_controls_and_blocks_free_number_edits(): void
    {
        $sk = OutgoingLetter::create([
            'fakultas_id' => $this->ft->id,
            'jenis_register' => 'sk_dekan',
            'nomor_urut' => 1,
            'kode' => 'SK',
            'nomor_surat' => '0001/UN9.FT/SK/2026',
            'tanggal_keluar' => '2026-12-27',
            'tentang' => 'SK Uji',
        ]);

        $edaran = OutgoingLetter::create([
            'fakultas_id' => $this->ft->id,
            'jenis_register' => 'surat_edaran',
            'nomor_urut' => 1,
            'kode' => 'SE',
            'nomor_surat' => '0001/UN9.FT/SE/2026',
            'tanggal_keluar' => '2026-12-27',
            'tentang' => 'Edaran Uji',
        ]);

        $undangan = OutgoingLetter::create([
            'fakultas_id' => $this->ft->id,
            'jenis_register' => 'surat_undangan',
            'nomor_urut' => 1,
            'kode' => 'UND',
            'nomor_surat' => '0001/UN9.FT/UND/2026',
            'tanggal_keluar' => '2026-12-27',
            'tentang' => 'Undangan Uji',
        ]);

        // SK: view + edit meta + cancel; cannot alter issued number.
        $this->assertTrue(Gate::forUser($this->ftUser)->allows('view', $sk));
        $this->assertTrue(Gate::forUser($this->ftUser)->allows('updateMetadata', $sk));
        $this->assertTrue(Gate::forUser($this->ftUser)->allows('cancel', $sk));
        $this->assertFalse(Gate::forUser($this->ftUser)->allows('updateNumber', $sk));

        // Edaran: view + edit meta only; cannot cancel.
        $this->assertTrue(Gate::forUser($this->ftUser)->allows('updateMetadata', $edaran));
        $this->assertFalse(Gate::forUser($this->ftUser)->allows('cancel', $edaran));

        // Undangan (unverified legacy): view only until SOP confirmed.
        $this->assertTrue(Gate::forUser($this->ftUser)->allows('view', $undangan));
        $this->assertFalse(Gate::forUser($this->ftUser)->allows('updateMetadata', $undangan));
        $this->assertFalse(Gate::forUser($this->ftUser)->allows('cancel', $undangan));

        // Cross-faculty denied.
        $this->assertFalse(Gate::forUser($this->feUser)->allows('view', $sk));

        // Model guard rejects free edits to issued nomor_surat.
        $blocked = false;
        try {
            $sk->nomor_surat = '9999/UN9.FT/SK/2026';
            $sk->save();
        } catch (DomainException) {
            $blocked = true;
        }
        $this->assertTrue($blocked);
    }

    private function makeUser(Unit $fakultas, string $nama, string $username, Role $role): User
    {
        $pos = Position::create(['unit_id' => $fakultas->id, 'nama' => $nama, 'jenis_jabatan' => 'staff', 'aktif' => true]);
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

        return $user;
    }
}
