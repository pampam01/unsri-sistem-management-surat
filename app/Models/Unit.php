<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int|null $induk_id
 * @property string $jenis
 * @property string $kode
 * @property string $nama
 * @property bool $aktif
 */
class Unit extends Model
{
    public const JENIS_FAKULTAS = 'fakultas';

    public const JENIS_PRODI = 'prodi';

    protected $table = 'unit';

    protected $fillable = [
        'induk_id',
        'jenis',
        'kode',
        'nama',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $unit): void {
            $unit->validasiHirarki();
        });
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function turunan(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id');
    }

    public function jabatan(): HasMany
    {
        return $this->hasMany(Position::class, 'unit_id');
    }

    private function validasiHirarki(): void
    {
        if (! in_array($this->jenis, [self::JENIS_FAKULTAS, self::JENIS_PRODI], true)) {
            throw new InvalidArgumentException("Jenis unit tidak didukung: {$this->jenis}.");
        }

        if ($this->jenis === self::JENIS_FAKULTAS && $this->induk_id !== null) {
            throw new InvalidArgumentException('Unit fakultas tidak boleh memiliki unit induk.');
        }

        if ($this->jenis === self::JENIS_PRODI) {
            if ($this->induk_id === null) {
                throw new InvalidArgumentException('Unit prodi wajib memiliki induk fakultas.');
            }

            $induk = self::query()->find($this->induk_id);
            if ($induk === null || $induk->jenis !== self::JENIS_FAKULTAS) {
                throw new InvalidArgumentException('Induk unit prodi harus berupa unit fakultas yang aktif/ada.');
            }
        }

        if ($this->induk_id === null || $this->id === null) {
            return;
        }

        $cursorId = $this->induk_id;
        $visited = [$this->id => true];

        while ($cursorId !== null) {
            if (isset($visited[$cursorId])) {
                throw new InvalidArgumentException('Terdeteksi siklus pada hirarki unit.');
            }

            $visited[$cursorId] = true;
            $cursorId = self::query()->whereKey($cursorId)->value('induk_id');
        }
    }
}
