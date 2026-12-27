<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $tabel_sasaran
 * @property int $sasaran_id
 * @property string $aksi
 * @property int|null $aktor_user_id
 * @property int|null $aktor_jabatan_id
 * @property string|null $alasan
 */
class AuditEvent extends Model
{
    public $timestamps = false;

    protected $table = 'log_audit';

    protected $fillable = [
        'tabel_sasaran',
        'sasaran_id',
        'aksi',
        'aktor_user_id',
        'aktor_jabatan_id',
        'alasan',
        'data_sebelum_json',
        'data_sesudah_json',
        'terjadi_pada',
    ];

    protected function casts(): array
    {
        return [
            'data_sebelum_json' => 'array',
            'data_sesudah_json' => 'array',
            'terjadi_pada' => 'datetime',
        ];
    }

    public function aktorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_user_id');
    }

    public function aktorJabatan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'aktor_jabatan_id');
    }
}
