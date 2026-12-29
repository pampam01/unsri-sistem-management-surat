<?php

namespace App\Models;

use App\Jobs\DispatchOutboxNotification;
use App\Jobs\SendWhatsappNotification;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $kunci_kejadian
 * @property string $kunci_dedup
 * @property string $kanal
 * @property int|null $penerima_user_id
 * @property int|null $penerima_jabatan_id
 * @property string $jenis_event
 * @property array<string, mixed>|null $payload_minimal_json
 * @property string $status
 * @property int $percobaan
 * @property int $maks_percobaan
 * @property string|null $terakhir_error
 * @property CarbonInterface|null $diproses_pada
 * @property CarbonInterface|null $diambil_pada
 * @property string|null $id_pesan_penyedia
 * @property CarbonInterface|null $dibaca_pada
 */
class OutboxMessage extends Model
{
    public const KANAL_WEB = 'web';

    public const KANAL_WHATSAPP = 'whatsapp';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_TIDAK_DIKETAHUI = 'tidak_diketahui';

    public const STATUS_GAGAL = 'gagal';

    public const STATUS_DILEWATI = 'dilewati';

    protected $table = 'outbox';

    protected $fillable = [
        'kunci_kejadian',
        'kunci_dedup',
        'kanal',
        'penerima_user_id',
        'penerima_jabatan_id',
        'jenis_event',
        'payload_minimal_json',
        'status',
        'percobaan',
        'maks_percobaan',
        'terakhir_error',
        'diproses_pada',
        'diambil_pada',
        'id_pesan_penyedia',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'payload_minimal_json' => 'array',
            'percobaan' => 'integer',
            'maks_percobaan' => 'integer',
            'diproses_pada' => 'datetime',
            'diambil_pada' => 'datetime',
            'dibaca_pada' => 'datetime',
        ];
    }

    public function penerimaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penerima_user_id');
    }

    public function penerimaJabatan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'penerima_jabatan_id');
    }

    public static function dedupKey(string $kunciKejadian, ?int $penerimaJabatanId, string $kanal): string
    {
        return hash('sha256', $kunciKejadian.'|'.($penerimaJabatanId ?? 0).'|'.$kanal);
    }

    /**
     * Record a deduplicated outbox entry and dispatch post-commit only.
     *
     * @param  array<string, mixed>  $payloadMinimal
     */
    public static function enqueueOnce(
        string $kunciKejadian,
        string $jenisEvent,
        ?int $penerimaJabatanId = null,
        ?int $penerimaUserId = null,
        string $kanal = self::KANAL_WEB,
        array $payloadMinimal = [],
    ): self {
        $dedup = self::dedupKey($kunciKejadian, $penerimaJabatanId, $kanal);

        $record = self::query()->firstOrCreate(
            ['kunci_dedup' => $dedup],
            [
                'kunci_kejadian' => $kunciKejadian,
                'kanal' => $kanal,
                'penerima_user_id' => $penerimaUserId,
                'penerima_jabatan_id' => $penerimaJabatanId,
                'jenis_event' => $jenisEvent,
                'payload_minimal_json' => $payloadMinimal,
                'status' => self::STATUS_MENUNGGU,
                'percobaan' => 0,
            ],
        );

        if ($record->wasRecentlyCreated) {
            DB::afterCommit(static function () use ($record, $kanal): void {
                if ($kanal === self::KANAL_WHATSAPP) {
                    SendWhatsappNotification::dispatch($record->id);
                } else {
                    DispatchOutboxNotification::dispatch($record->id);
                }
            });
        }

        return $record;
    }
}
