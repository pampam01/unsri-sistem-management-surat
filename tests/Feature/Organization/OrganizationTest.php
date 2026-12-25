<?php

namespace Tests\Feature\Organization;

use App\Models\Position;
use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_position_label_in_two_faculties_resolves_to_distinct_ids(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);

        $ftDean = Position::create([
            'unit_id' => $ft->id,
            'kode' => 'P-01',
            'nama' => 'Dekan',
            'jenis_jabatan' => 'dean',
        ]);

        $feDean = Position::create([
            'unit_id' => $fe->id,
            'kode' => 'P-01',
            'nama' => 'Dekan',
            'jenis_jabatan' => 'dean',
        ]);

        $this->assertNotSame($ftDean->id, $feDean->id);
        $this->assertSame($ft->id, $ftDean->unit_id);
        $this->assertSame($fe->id, $feDean->unit_id);
    }

    public function test_duplicate_position_name_in_same_unit_is_rejected(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        Position::create([
            'unit_id' => $ft->id,
            'kode' => 'P-01',
            'nama' => 'Dekan',
            'jenis_jabatan' => 'dean',
        ]);

        $this->expectException(QueryException::class);

        Position::create([
            'unit_id' => $ft->id,
            'kode' => 'P-02',
            'nama' => 'Dekan',
            'jenis_jabatan' => 'dean',
        ]);
    }

    public function test_shared_legacy_code_p10_with_distinct_names_is_kept_separate(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $ppid2 = Position::create([
            'unit_id' => $ft->id,
            'kode' => 'P-10',
            'nama' => 'PPID FT 2',
            'jenis_jabatan' => 'ppid',
        ]);

        $pr = Position::create([
            'unit_id' => $ft->id,
            'kode' => 'P-10',
            'nama' => 'Kehumasan',
            'jenis_jabatan' => 'other',
        ]);

        $this->assertNotSame($ppid2->id, $pr->id);
        $this->assertSame(2, Position::query()->where('unit_id', $ft->id)->where('kode', 'P-10')->count());
    }

    public function test_orphan_programs_and_invalid_unit_nesting_are_rejected(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $ti = Unit::create([
            'induk_id' => $ft->id,
            'jenis' => Unit::JENIS_PRODI,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
        ]);

        $this->assertSame($ft->id, $ti->induk->id);

        foreach ([
            ['jenis' => Unit::JENIS_PRODI, 'kode' => 'SI', 'nama' => 'Orphan Program', 'induk_id' => null],
            ['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FK', 'nama' => 'Nested Faculty', 'induk_id' => $ft->id],
            ['jenis' => Unit::JENIS_PRODI, 'kode' => 'TE', 'nama' => 'Program Under Program', 'induk_id' => $ti->id],
        ] as $invalid) {
            $caught = false;
            try {
                Unit::create($invalid);
            } catch (InvalidArgumentException) {
                $caught = true;
            }
            $this->assertTrue($caught, "Expected rejection for invalid unit: {$invalid['nama']}");
        }
    }

    public function test_position_cycles_are_rejected(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $dean = Position::create([
            'unit_id' => $ft->id,
            'nama' => 'Dekan',
            'jenis_jabatan' => 'dean',
        ]);
        $koorTu = Position::create([
            'unit_id' => $ft->id,
            'atasan_jabatan_id' => $dean->id,
            'nama' => 'Koor TU',
            'jenis_jabatan' => 'tu_coordinator',
        ]);
        $subko = Position::create([
            'unit_id' => $ft->id,
            'atasan_jabatan_id' => $koorTu->id,
            'nama' => 'Subko TU 1',
            'jenis_jabatan' => 'tu_sub_coordinator',
        ]);

        $selfCaught = false;
        try {
            $dean->update(['atasan_jabatan_id' => $dean->id]);
        } catch (InvalidArgumentException) {
            $selfCaught = true;
        }
        $this->assertTrue($selfCaught, 'Expected self-parenting position cycle to be rejected.');

        $cycleCaught = false;
        try {
            $dean->update(['atasan_jabatan_id' => $subko->id]);
        } catch (InvalidArgumentException) {
            $cycleCaught = true;
        }
        $this->assertTrue($cycleCaught, 'Expected 3-node position cycle to be rejected.');
    }

    public function test_restrictive_foreign_keys_block_deleting_faculty_with_children(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        Unit::create([
            'induk_id' => $ft->id,
            'jenis' => Unit::JENIS_PRODI,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
        ]);

        $this->expectException(QueryException::class);
        $ft->delete();
    }
}
