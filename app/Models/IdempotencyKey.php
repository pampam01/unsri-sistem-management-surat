<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int $jabatan_id
 * @property string $operasi
 * @property string $kunci
 * @property string $hash_payload
 * @property array<string, mixed>|null $hasil_json
 */
class IdempotencyKey extends Model
{
    protected $table = 'kunci_idempotensi';

    protected $fillable = [
        'user_id',
        'jabatan_id',
        'operasi',
        'kunci',
        'hash_payload',
        'hasil_json',
    ];

    protected function casts(): array
    {
        return [
            'hasil_json' => 'array',
        ];
    }
}
