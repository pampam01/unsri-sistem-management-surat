<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delegation extends Model
{
    protected $table = 'delegasi';

    protected $fillable = [
        'jabatan_id',
        'pemberi_pegawai_id',
        'pengganti_pegawai_id',
        'izin_terbatas',
        'mulai_pada',
        'berakhir_pada',
        'alasan',
        'dibuat_oleh_user_id',
        'dicabut_pada',
    ];

    protected function casts(): array
    {
        return [
            'izin_terbatas' => 'array',
            'mulai_pada' => 'datetime',
            'berakhir_pada' => 'datetime',
            'dicabut_pada' => 'datetime',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'jabatan_id');
    }

    public function pemberi(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pemberi_pegawai_id');
    }

    public function pengganti(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pengganti_pegawai_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh_user_id');
    }

    public function scopeAktif(Builder $query, ?CarbonInterface $pada = null): Builder
    {
        $sekarang = ($pada ?? now('UTC'))->toDateTimeString();

        return $query
            ->whereNull('dicabut_pada')
            ->where('mulai_pada', '<=', $sekarang)
            ->where('berakhir_pada', '>', $sekarang);
    }
}
