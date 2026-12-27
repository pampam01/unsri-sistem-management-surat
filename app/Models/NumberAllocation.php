<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $seri_nomor_id
 * @property int $nomor_urut
 * @property string $nomor_lengkap
 * @property int|null $dialokasikan_oleh_user_id
 * @property string|null $alasan_batal
 */
class NumberAllocation extends Model
{
    protected $table = 'alokasi_nomor';

    protected $fillable = [
        'seri_nomor_id',
        'nomor_urut',
        'nomor_lengkap',
        'dialokasikan_oleh_user_id',
        'dibatalkan_pada',
        'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'nomor_urut' => 'integer',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function seriNomor(): BelongsTo
    {
        return $this->belongsTo(NumberSeries::class, 'seri_nomor_id');
    }
}
