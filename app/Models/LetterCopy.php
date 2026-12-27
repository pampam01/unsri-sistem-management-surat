<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $perpindahan_id
 * @property int $jabatan_penerima_id
 * @property int|null $versi_dokumen_id
 * @property CarbonInterface|null $dibaca_pertama_pada
 * @property CarbonInterface $dibagikan_pada
 */
class LetterCopy extends Model
{
    protected $table = 'tembusan_surat';

    protected $fillable = [
        'perpindahan_id',
        'jabatan_penerima_id',
        'versi_dokumen_id',
        'dibaca_pertama_pada',
        'dibagikan_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pertama_pada' => 'datetime',
            'dibagikan_pada' => 'datetime',
        ];
    }

    public function perpindahan(): BelongsTo
    {
        return $this->belongsTo(LetterTransfer::class, 'perpindahan_id');
    }

    public function jabatanPenerima(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'jabatan_penerima_id');
    }
}
