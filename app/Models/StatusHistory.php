<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property int $siklus
 * @property int|null $status_dari_id
 * @property int $status_ke_id
 * @property string $alasan
 * @property int|null $aktor_user_id
 * @property int|null $aktor_jabatan_id
 * @property CarbonInterface|null $dibuka_kembali_pada
 * @property int $jeda_ditambahkan_detik
 * @property CarbonInterface $terjadi_pada
 */
class StatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'riwayat_status';

    protected $fillable = [
        'surat_id',
        'siklus',
        'status_dari_id',
        'status_ke_id',
        'alasan',
        'aktor_user_id',
        'aktor_jabatan_id',
        'dibuka_kembali_pada',
        'jeda_ditambahkan_detik',
        'terjadi_pada',
    ];

    protected function casts(): array
    {
        return [
            'siklus' => 'integer',
            'jeda_ditambahkan_detik' => 'integer',
            'dibuka_kembali_pada' => 'datetime',
            'terjadi_pada' => 'datetime',
        ];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'surat_id');
    }

    public function statusDari(): BelongsTo
    {
        return $this->belongsTo(LetterStatus::class, 'status_dari_id');
    }

    public function statusKe(): BelongsTo
    {
        return $this->belongsTo(LetterStatus::class, 'status_ke_id');
    }
}
