<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $surat_id
 * @property string $jenis
 * @property string $judul
 */
class Document extends Model
{
    public const JENIS_LAMPIRAN_AWAL = 'lampiran_awal';

    public const JENIS_KONSEP = 'konsep';

    public const JENIS_PARAF = 'paraf';

    public const JENIS_FINAL = 'final';

    protected $table = 'dokumen';

    protected $fillable = [
        'surat_id',
        'jenis',
        'judul',
    ];

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'surat_id');
    }

    public function versi(): HasMany
    {
        return $this->hasMany(DocumentVersion::class, 'dokumen_id')
            ->orderByDesc('nomor_versi');
    }
}
