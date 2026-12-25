<?php

namespace Tests\Feature\MasterData;

use App\Models\DispositionInstruction;
use App\Models\LetterClassification;
use App\Models\LetterOrigin;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Unit;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_seeds_19_instructions_4_properties_and_5_statuses(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(19, DispositionInstruction::query()->count());
        $this->assertSame(19, DispositionInstruction::query()->aktif()->count());

        $this->assertSame(4, LetterProperty::query()->count());
        $this->assertSame(['rahasia'], LetterProperty::query()->where('rahasia', true)->pluck('kode')->all());

        $this->assertSame(5, LetterStatus::query()->count());
        $this->assertSame(
            ['forwarded', 'archived', 'completed', 'returned'],
            LetterStatus::query()->where('bisa_dipilih_kirim', true)->orderBy('urutan')->pluck('kode')->all(),
        );
    }

    public function test_legacy_p10_collision_and_inactive_master_references_remain_distinct(): void
    {
        $ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $ppid2 = Position::create(['unit_id' => $ft->id, 'kode' => 'P-10', 'nama' => 'PPID FT 2', 'jenis_jabatan' => 'ppid']);
        $humas = Position::create(['unit_id' => $ft->id, 'kode' => 'P-10', 'nama' => 'Kehumasan', 'jenis_jabatan' => 'other']);

        $this->assertNotSame($ppid2->id, $humas->id);

        $activeClass = LetterClassification::create(['kode' => 'AK.01', 'nama' => 'Akademik', 'id_lama' => 'L-01', 'aktif' => true]);
        $inactiveClass = LetterClassification::create(['kode' => 'AK.99', 'nama' => 'Arsip Lama', 'id_lama' => 'L-99', 'aktif' => false]);
        $origin = LetterOrigin::create(['kode' => 'EXT', 'nama' => 'Instansi Eksternal', 'kategori' => 'eksternal', 'aktif' => true]);

        $this->assertSame([$activeClass->id], LetterClassification::query()->aktif()->pluck('id')->all());
        $this->assertNotNull($inactiveClass->fresh());
        $this->assertTrue($origin->fresh()->aktif);
    }
}
