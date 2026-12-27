<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property bool $bisa_dipilih_kirim
 * @property int $urutan
 * @property bool $aktif
 */
class LetterStatus extends Model
{
    protected $table = 'status_surat';

    protected $fillable = ['kode', 'nama', 'bisa_dipilih_kirim', 'urutan', 'id_lama', 'aktif'];

    protected function casts(): array
    {
        return ['bisa_dipilih_kirim' => 'boolean', 'aktif' => 'boolean', 'urutan' => 'integer'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
