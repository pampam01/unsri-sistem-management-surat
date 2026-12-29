<?php

namespace App\Actions\Admin;

use App\Models\Assignment;
use App\Models\Employee;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreateSystemUser
{
    /**
     * Atomically create a user account and its initial active assignment.
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input): User
    {
        return DB::transaction(static function () use ($input): User {
            $pegawai = Employee::query()->findOrFail((int) $input['pegawai_id']);

            $user = User::create([
                'pegawai_id' => $pegawai->id,
                'name' => $pegawai->nama_lengkap,
                'username' => trim((string) $input['username']),
                'email' => trim((string) $input['email']),
                'password' => (string) $input['password'], // hashed automatically by User::casts()
                'aktif' => true,
                'jabatan_aktif_id' => (int) $input['jabatan_id'],
            ]);

            Assignment::create([
                'pegawai_id' => $pegawai->id,
                'jabatan_id' => (int) $input['jabatan_id'],
                'peran_id' => (int) $input['peran_id'],
                'utama' => true,
                'mulai_pada' => now('UTC'),
            ]);

            return $user;
        }, 3);
    }

    public function toggleActive(User $target, User $actor): User
    {
        if ((int) $target->id === (int) $actor->id) {
            throw new DomainException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        return DB::transaction(static function () use ($target): User {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            $locked->update(['aktif' => ! $locked->aktif]);

            return $locked;
        }, 3);
    }
}
