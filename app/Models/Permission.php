<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $table = 'izin';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function peran(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'peran_izin', 'izin_id', 'peran_id');
    }
}
