<?php

namespace App\Actions\Admin;

use App\Models\Employee;
use App\Models\Position;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;

class SaveOrganizationEntity
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function createUnit(array $input): Unit
    {
        return DB::transaction(static fn (): Unit => Unit::create([
            'jenis' => (string) $input['jenis'],
            'kode' => strtoupper(trim((string) $input['kode'])),
            'nama' => trim((string) $input['nama']),
            'induk_id' => ! empty($input['induk_id']) ? (int) $input['induk_id'] : null,
            'aktif' => true,
        ]), 3);
    }

    /**
     * kode is intentionally non-unique to preserve distinct legacy P-10 collisions.
     *
     * @param  array<string, mixed>  $input
     */
    public function createPosition(array $input): Position
    {
        return DB::transaction(static fn (): Position => Position::create([
            'unit_id' => (int) $input['unit_id'],
            'kode' => trim((string) ($input['kode'] ?? '')) ?: null,
            'nama' => trim((string) $input['nama']),
            'jenis_jabatan' => trim((string) $input['jenis_jabatan']),
            'aktif' => true,
        ]), 3);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createEmployee(array $input): Employee
    {
        return DB::transaction(static fn (): Employee => Employee::create([
            'nip' => trim((string) ($input['nip'] ?? '')) ?: null,
            'nama_lengkap' => trim((string) $input['nama_lengkap']),
            'nomor_telepon' => trim((string) ($input['nomor_telepon'] ?? '')) ?: null,
            'setuju_whatsapp' => (bool) ($input['setuju_whatsapp'] ?? false),
            'aktif' => true,
        ]), 3);
    }
}
