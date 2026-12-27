<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $surat_id
 * @property int|null $pengirim_jabatan_id
 * @property int $penerima_jabatan_id
 * @property int|null $aktor_user_id
 * @property int|null $aktor_jabatan_id
 * @property string $jenis_aksi
 * @property string|null $catatan
 * @property CarbonInterface $diterima_pada
 * @property CarbonInterface|null $dibaca_pertama_pada
 * @property CarbonInterface|null $keluar_pada
 */
class LetterTransfer extends Model
{
    public const AKSI_TERUSKAN = 'teruskan';

    public const AKSI_KEMBALI = 'kembali';

    public const AKSI_AWAL = 'distribusi_awal';

    protected $table = 'perpindahan_surat';

    // surat_terbuka_id is a MySQL generated column and must never be assigned here.
    protected $fillable = [
        'surat_id',
        'pengirim_jabatan_id',
        'penerima_jabatan_id',
        'aktor_user_id',
        'aktor_jabatan_id',
        'jenis_aksi',
        'catatan',
        'diterima_pada',
        'dibaca_pertama_pada',
        'keluar_pada',
    ];

    protected function casts(): array
    {
        return [
            'diterima_pada' => 'datetime',
            'dibaca_pertama_pada' => 'datetime',
            'keluar_pada' => 'datetime',
        ];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'surat_id');
    }

    public function pengirimJabatan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'pengirim_jabatan_id');
    }

    public function penerimaJabatan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'penerima_jabatan_id');
    }

    public function instruksi(): BelongsToMany
    {
        return $this->belongsToMany(
            DispositionInstruction::class,
            'perpindahan_instruksi',
            'perpindahan_id',
            'instruksi_id',
        );
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->whereNull('keluar_pada');
    }
}
