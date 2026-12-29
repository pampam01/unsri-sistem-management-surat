<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property string $hash_token
 * @property int|null $diterbitkan_oleh_user_id
 * @property CarbonInterface|null $dicabut_pada
 * @property string|null $alasan_cabut
 * @property CarbonInterface|null $terakhir_dipindai_pada
 */
class TrackingToken extends Model
{
    protected $table = 'token_pelacakan';

    protected $fillable = [
        'surat_id',
        'hash_token',
        'diterbitkan_oleh_user_id',
        'dicabut_pada',
        'alasan_cabut',
        'terakhir_dipindai_pada',
    ];

    protected function casts(): array
    {
        return [
            'dicabut_pada' => 'datetime',
            'terakhir_dipindai_pada' => 'datetime',
        ];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'surat_id');
    }
}
