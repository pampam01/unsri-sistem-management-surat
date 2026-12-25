<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'peran';

    protected $fillable = [
        'kode',
        'nama',
        'admin_sistem',
    ];

    protected function casts(): array
    {
        return [
            'admin_sistem' => 'boolean',
        ];
    }

    public function izin(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'peran_izin', 'peran_id', 'izin_id');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Assignment::class, 'peran_id');
    }
}
