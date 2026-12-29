<?php

namespace App\Actions\Tracking;

use App\Models\AuditEvent;
use App\Models\Letter;
use App\Models\Position;
use App\Models\TrackingToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RotateTrackingToken
{
    /**
     * Issue a new random revocable tracking token stored only as SHA-256 hash.
     * Any previous active token for the same letter is revoked with an audit entry.
     *
     * @return array{token: string, record: TrackingToken}
     */
    public function handle(
        int $suratId,
        User $aktor,
        ?Position $jabatanAktor = null,
        string $alasan = 'Penerbitan ulang bukti pelacakan QR',
    ): array {
        $alasanBersih = trim($alasan) !== '' ? trim($alasan) : 'Penerbitan ulang bukti pelacakan QR';
        $plainToken = Str::random(40);
        $hash = hash('sha256', $plainToken);

        $record = DB::transaction(function () use ($suratId, $hash, $aktor, $jabatanAktor, $alasanBersih): TrackingToken {
            $surat = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();
            $now = now('UTC');

            $revokedCount = TrackingToken::query()
                ->where('surat_id', $surat->id)
                ->whereNull('dicabut_pada')
                ->update([
                    'dicabut_pada' => $now,
                    'alasan_cabut' => $alasanBersih,
                    'updated_at' => $now,
                ]);

            $created = TrackingToken::create([
                'surat_id' => $surat->id,
                'hash_token' => $hash,
                'diterbitkan_oleh_user_id' => $aktor->id,
            ]);

            AuditEvent::create([
                'tabel_sasaran' => 'token_pelacakan',
                'sasaran_id' => $created->id,
                'aksi' => 'tracking_token.rotated',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor?->id,
                'alasan' => $alasanBersih,
                'data_sebelum_json' => ['token_dicabut' => $revokedCount],
                'data_sesudah_json' => ['surat_id' => $surat->id, 'token_id' => $created->id],
                'terjadi_pada' => $now,
            ]);

            return $created;
        }, 3);

        return [
            'token' => $plainToken,
            'record' => $record,
        ];
    }
}
