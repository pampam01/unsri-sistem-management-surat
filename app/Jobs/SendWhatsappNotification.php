<?php

namespace App\Jobs;

use App\Contracts\WhatsappProvider;
use App\Models\Letter;
use App\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendWhatsappNotification implements ShouldQueue
{
    use Queueable;

    public const LEASE_TTL_SECONDS = 300;

    /**
     * @var array<string, string>
     */
    private const EVENT_LABELS = [
        'letter.transferred' => 'Ada disposisi/surat baru untuk ditindaklanjuti.',
        'letter.returned' => 'Ada surat yang dikembalikan untuk ditinjau.',
        'letter.taken_over' => 'Ada pembaruan penugasan antrean surat.',
        'letter.completed' => 'Status surat Anda telah selesai diproses.',
        'letter.reopened' => 'Surat telah dibuka kembali untuk peninjauan ulang.',
        'reply.stage.uploaded' => 'Ada pembaruan tahapan konsep/paraf balasan surat.',
        'letter.reminder' => 'Pengingat: ada surat yang menunggu tindak lanjut.',
    ];

    public function __construct(
        public readonly int $outboxId,
    ) {
        $this->afterCommit();
    }

    public function handle(WhatsappProvider $provider): void
    {
        $claim = $this->claimForProcessing();
        if ($claim === null) {
            return;
        }

        $messageId = $claim['id'];
        $kunciDedup = $claim['kunci_dedup'];
        $needsReconcile = $claim['needs_reconcile'];

        if ($needsReconcile) {
            try {
                $reconciled = $provider->reconcile($kunciDedup);
            } catch (Throwable) {
                $this->markUncertain($messageId, 'Rekonsiliasi status ke penyedia mengalami timeout.');

                return;
            }

            if ($reconciled['status'] === 'terkirim') {
                OutboxMessage::query()->whereKey($messageId)->update([
                    'status' => OutboxMessage::STATUS_TERKIRIM,
                    'id_pesan_penyedia' => $reconciled['provider_message_id'],
                    'diproses_pada' => now('UTC'),
                    'diambil_pada' => null,
                    'terakhir_error' => null,
                ]);

                return;
            }

            if ($reconciled['status'] === 'tidak_diketahui') {
                $this->markUncertain($messageId, 'Status pengiriman masih belum pasti saat rekonsiliasi.');

                return;
            }
        }

        $message = OutboxMessage::query()->find($messageId);
        if ($message === null) {
            return;
        }

        $destination = $this->resolveConsentedDestination($message);
        if ($destination === null) {
            $message->update([
                'status' => OutboxMessage::STATUS_DILEWATI,
                'diambil_pada' => null,
                'diproses_pada' => now('UTC'),
                'terakhir_error' => 'Penerima tidak menyetujui notifikasi WhatsApp atau nomor kosong.',
            ]);

            return;
        }

        if ($message->percobaan >= $message->maks_percobaan) {
            $message->update([
                'status' => OutboxMessage::STATUS_GAGAL,
                'diambil_pada' => null,
                'diproses_pada' => now('UTC'),
                'terakhir_error' => 'Batas maksimum percobaan pengiriman tercapai.',
            ]);

            return;
        }

        $safeText = $this->buildMinimalMessage($message);

        $message->update([
            'percobaan' => $message->percobaan + 1,
        ]);

        // External HTTP call happens outside DB transactions and row locks.
        try {
            $result = $provider->send($destination, $safeText, $kunciDedup);
        } catch (Throwable) {
            $this->markUncertain($messageId, 'Pengiriman ke penyedia mengalami gangguan atau timeout.');

            return;
        }

        $statusBaru = match ($result['status']) {
            'terkirim' => OutboxMessage::STATUS_TERKIRIM,
            'tidak_diketahui' => OutboxMessage::STATUS_TIDAK_DIKETAHUI,
            default => OutboxMessage::STATUS_GAGAL,
        };

        OutboxMessage::query()->whereKey($messageId)->update([
            'status' => $statusBaru,
            'id_pesan_penyedia' => $result['provider_message_id'],
            'diproses_pada' => now('UTC'),
            'diambil_pada' => null,
            'terakhir_error' => $statusBaru === OutboxMessage::STATUS_TERKIRIM
                ? null
                : $this->sanitizeError($result['error']),
        ]);
    }

    /**
     * @return array{id: int, kunci_dedup: string, needs_reconcile: bool}|null
     */
    private function claimForProcessing(): ?array
    {
        return DB::transaction(function (): ?array {
            $message = OutboxMessage::query()
                ->whereKey($this->outboxId)
                ->lockForUpdate()
                ->first();

            if ($message === null || $message->kanal !== OutboxMessage::KANAL_WHATSAPP) {
                return null;
            }

            if (in_array($message->status, [
                OutboxMessage::STATUS_TERKIRIM,
                OutboxMessage::STATUS_DILEWATI,
                OutboxMessage::STATUS_GAGAL,
            ], true)) {
                return null;
            }

            $now = now('UTC');

            if ($message->status === OutboxMessage::STATUS_DIPROSES) {
                $leaseExpired = $message->diambil_pada === null
                    || $message->diambil_pada->diffInSeconds($now, false) >= self::LEASE_TTL_SECONDS;

                if (! $leaseExpired) {
                    return null;
                }
            }

            $needsReconcile = $message->status === OutboxMessage::STATUS_TIDAK_DIKETAHUI
                || $message->status === OutboxMessage::STATUS_DIPROSES;

            $message->update([
                'status' => OutboxMessage::STATUS_DIPROSES,
                'diambil_pada' => $now,
            ]);

            return [
                'id' => $message->id,
                'kunci_dedup' => $message->kunci_dedup,
                'needs_reconcile' => $needsReconcile,
            ];
        }, 3);
    }

    private function resolveConsentedDestination(OutboxMessage $message): ?string
    {
        $payload = $message->payload_minimal_json ?? [];
        $suratId = isset($payload['surat_id']) ? (int) $payload['surat_id'] : null;

        if ($suratId !== null && $suratId > 0) {
            $surat = Letter::query()->find($suratId, ['id', 'setuju_whatsapp', 'nomor_whatsapp']);
            if ($surat === null || ! $surat->setuju_whatsapp) {
                return null;
            }

            $nomor = trim((string) ($surat->nomor_whatsapp ?? ''));

            return $nomor !== '' ? $nomor : null;
        }

        if (($payload['setuju_whatsapp'] ?? false) !== true) {
            return null;
        }

        $nomor = trim((string) ($payload['nomor_whatsapp'] ?? ''));

        return $nomor !== '' ? $nomor : null;
    }

    /**
     * Build a strict minimal message without attachments, private notes, or tracking tokens.
     */
    private function buildMinimalMessage(OutboxMessage $message): string
    {
        $body = self::EVENT_LABELS[$message->jenis_event] ?? 'Ada pembaruan pada E-Surat UNSRI.';
        $suratId = isset($message->payload_minimal_json['surat_id'])
            ? (int) $message->payload_minimal_json['surat_id']
            : null;

        if ($suratId !== null && $suratId > 0) {
            return "E-Surat UNSRI (#{$suratId}): {$body} Silakan masuk ke portal resmi untuk rincian.";
        }

        return "E-Surat UNSRI: {$body} Silakan masuk ke portal resmi untuk rincian.";
    }

    private function markUncertain(int $messageId, string $error): void
    {
        OutboxMessage::query()->whereKey($messageId)->update([
            'status' => OutboxMessage::STATUS_TIDAK_DIKETAHUI,
            'diambil_pada' => null,
            'diproses_pada' => now('UTC'),
            'terakhir_error' => $this->sanitizeError($error),
        ]);
    }

    private function sanitizeError(?string $error): string
    {
        $clean = trim((string) $error);
        if ($clean === '') {
            return 'Gagal mengirim notifikasi WhatsApp.';
        }

        // Mask long digit sequences so phone numbers cannot leak into stored errors.
        return mb_substr((string) preg_replace('/\d{6,}/', '[REDACTED]', $clean), 0, 250);
    }
}
