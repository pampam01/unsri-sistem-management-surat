<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    protected $table = 'pegawai';

    protected $fillable = [
        'nip',
        'nama_lengkap',
        'nomor_telepon',
        'setuju_whatsapp',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'setuju_whatsapp' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function akun(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Assignment::class, 'pegawai_id');
    }
}
