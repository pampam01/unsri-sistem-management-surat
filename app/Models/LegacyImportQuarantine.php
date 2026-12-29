<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $tabel_asal
 * @property string $id_lama
 * @property string|null $nomor_asli
 * @property string|null $checksum_berkas
 * @property string $alasan_karantina
 * @property array<string, mixed> $payload_json
 * @property string $status
 * @property CarbonInterface $ditemukan_pada
 */
class LegacyImportQuarantine extends Model
{
    public const STATUS_DIKARANTINA = 'dikarantina';

    public const STATUS_DISELESAIKAN = 'diselesaikan';

    protected $table = 'karantina_impor_lama';

    protected $fillable = [
        'tabel_asal',
        'id_lama',
        'nomor_asli',
        'checksum_berkas',
        'alasan_karantina',
        'payload_json',
        'status',
        'ditemukan_pada',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'ditemukan_pada' => 'datetime',
        ];
    }
}
