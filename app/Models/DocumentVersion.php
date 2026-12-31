<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $dokumen_id
 * @property int $nomor_versi
 * @property string $disk
 * @property string $path_privat
 * @property string $nama_asli
 * @property string $mime_type
 * @property int $ukuran_byte
 * @property string $sha256
 * @property int|null $diunggah_oleh_user_id
 * @property int|null $diunggah_jabatan_id
 * @property string $status_pindai
 * @property CarbonInterface|null $dipindai_pada
 * @property CarbonInterface $diunggah_pada
 * @property bool $aktif_publik
 */
class DocumentVersion extends Model
{
    protected $table = 'versi_dokumen';

    protected $fillable = [
        'dokumen_id',
        'nomor_versi',
        'disk',
        'path_privat',
        'nama_asli',
        'mime_type',
        'ukuran_byte',
        'sha256',
        'diunggah_oleh_user_id',
        'diunggah_jabatan_id',
        'status_pindai',
        'dipindai_pada',
        'diunggah_pada',
        'aktif_publik',
    ];

    protected function casts(): array
    {
        return [
            'nomor_versi' => 'integer',
            'ukuran_byte' => 'integer',
            'aktif_publik' => 'boolean',
            'dipindai_pada' => 'datetime',
            'diunggah_pada' => 'datetime',
        ];
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'dokumen_id');
    }

    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh_user_id');
    }
}
