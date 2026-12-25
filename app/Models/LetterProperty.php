<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LetterProperty extends Model
{
    protected $table = 'sifat_surat';

    protected $fillable = ['kode', 'nama', 'rahasia', 'urutan', 'id_lama', 'aktif'];

    protected function casts(): array
    {
        return ['rahasia' => 'boolean', 'aktif' => 'boolean', 'urutan' => 'integer'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
