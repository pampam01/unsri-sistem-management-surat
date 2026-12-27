<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property int $fakultas_id
 * @property int $seri_nomor_id
 * @property int $alokasi_nomor_id
 * @property string $nomor_arsip
 */
class FacultyRegistration extends Model
{
    protected $table = 'registrasi_fakultas';

    protected $fillable = [
        'surat_id',
        'fakultas_id',
        'seri_nomor_id',
        'alokasi_nomor_id',
        'nomor_arsip',
        'terdaftar_pada',
        'didaftarkan_oleh_user_id',
        'didaftarkan_jabatan_id',
    ];

    protected function casts(): array
    {
        return [
            'terdaftar_pada' => 'datetime',
        ];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'surat_id');
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'fakultas_id');
    }

    public function alokasiNomor(): BelongsTo
    {
        return $this->belongsTo(NumberAllocation::class, 'alokasi_nomor_id');
    }
}
