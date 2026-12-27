<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $pegawai_id
 * @property int $jabatan_id
 * @property int $peran_id
 * @property bool $utama
 */
class Assignment extends Model
{
    protected $table = 'penugasan';

    protected $fillable = [
        'pegawai_id',
        'jabatan_id',
        'peran_id',
        'utama',
        'mulai_pada',
        'berakhir_pada',
        'dicabut_pada',
    ];

    protected function casts(): array
    {
        return [
            'utama' => 'boolean',
            'mulai_pada' => 'datetime',
            'berakhir_pada' => 'datetime',
            'dicabut_pada' => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pegawai_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'jabatan_id');
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'peran_id');
    }

    public function scopeAktif(Builder $query, ?CarbonInterface $pada = null): Builder
    {
        $sekarang = ($pada ?? now('UTC'))->toDateTimeString();

        return $query
            ->whereNull('dicabut_pada')
            ->where('mulai_pada', '<=', $sekarang)
            ->where(function (Builder $q) use ($sekarang): void {
                $q->whereNull('berakhir_pada')->orWhere('berakhir_pada', '>', $sekarang);
            });
    }
}
