<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int $unit_id
 * @property int|null $atasan_jabatan_id
 * @property string|null $kode
 * @property string $nama
 * @property string $jenis_jabatan
 * @property string|null $ruang_lingkup_bidang
 * @property bool $aktif
 */
class Position extends Model
{
    protected $table = 'jabatan';

    protected $fillable = [
        'unit_id',
        'atasan_jabatan_id',
        'kode',
        'nama',
        'jenis_jabatan',
        'ruang_lingkup_bidang',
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
        static::saving(function (self $jabatan): void {
            $jabatan->validasiRantaiAtasan();
        });
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'atasan_jabatan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(self::class, 'atasan_jabatan_id');
    }

    private function validasiRantaiAtasan(): void
    {
        if ($this->atasan_jabatan_id === null || $this->id === null) {
            return;
        }

        $cursorId = $this->atasan_jabatan_id;
        $visited = [$this->id => true];

        while ($cursorId !== null) {
            if (isset($visited[$cursorId])) {
                throw new InvalidArgumentException('Terdeteksi siklus pada rantai atasan jabatan.');
            }

            $visited[$cursorId] = true;
            $cursorId = self::query()->whereKey($cursorId)->value('atasan_jabatan_id');
        }
    }
}
