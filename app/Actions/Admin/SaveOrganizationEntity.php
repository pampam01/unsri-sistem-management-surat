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
     * @param  array<string, mixed>  $input
     */
    public function updateUnit(Unit $unit, array $input): Unit
    {
        return DB::transaction(static function () use ($unit, $input): Unit {
            $unit->update([
                'jenis' => (string) $input['jenis'],
                'kode' => strtoupper(trim((string) $input['kode'])),
                'nama' => trim((string) $input['nama']),
                'induk_id' => ! empty($input['induk_id']) ? (int) $input['induk_id'] : null,
            ]);

            return $unit;
        }, 3);
    }

    public function toggleUnit(Unit $unit): Unit
    {
        return DB::transaction(static function () use ($unit): Unit {
            $unit->update(['aktif' => ! $unit->aktif]);

            return $unit;
        }, 3);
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
    public function updatePosition(Position $position, array $input): Position
    {
        return DB::transaction(static function () use ($position, $input): Position {
            $position->update([
                'unit_id' => (int) $input['unit_id'],
                'kode' => trim((string) ($input['kode'] ?? '')) ?: null,
                'nama' => trim((string) $input['nama']),
                'jenis_jabatan' => trim((string) $input['jenis_jabatan']),
            ]);

            return $position;
        }, 3);
    }

    public function togglePosition(Position $position): Position
    {
        return DB::transaction(static function () use ($position): Position {
            $position->update(['aktif' => ! $position->aktif]);

            return $position;
        }, 3);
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

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateEmployee(Employee $employee, array $input): Employee
    {
        return DB::transaction(static function () use ($employee, $input): Employee {
            $employee->update([
                'nip' => trim((string) ($input['nip'] ?? '')) ?: null,
                'nama_lengkap' => trim((string) $input['nama_lengkap']),
                'nomor_telepon' => trim((string) ($input['nomor_telepon'] ?? '')) ?: null,
                'setuju_whatsapp' => (bool) ($input['setuju_whatsapp'] ?? false),
            ]);

            return $employee;
        }, 3);
    }

    public function toggleEmployee(Employee $employee): Employee
    {
        return DB::transaction(static function () use ($employee): Employee {
            $employee->update(['aktif' => ! $employee->aktif]);

            return $employee;
        }, 3);
    }
}
