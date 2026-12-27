<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $fakultas_id
 * @property string $jenis
 * @property string $periode
 * @property string $ruang_lingkup_bidang
 * @property int $nomor_terakhir
 * @property bool $dibekukan
 */
class NumberSeries extends Model
{
    protected $table = 'seri_nomor';

    protected $fillable = [
        'fakultas_id',
        'jenis',
        'periode',
        'ruang_lingkup_bidang',
        'nomor_terakhir',
        'dibekukan',
    ];

    protected function casts(): array
    {
        return [
            'nomor_terakhir' => 'integer',
            'dibekukan' => 'boolean',
        ];
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'fakultas_id');
    }

    public function alokasi(): HasMany
    {
        return $this->hasMany(NumberAllocation::class, 'seri_nomor_id');
    }
}
