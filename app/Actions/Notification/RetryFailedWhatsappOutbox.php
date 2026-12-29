<?php

namespace App\Actions\Notification;

use App\Jobs\SendWhatsappNotification;
use App\Models\AuditEvent;
use App\Models\OutboxMessage;
use App\Models\Position;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RetryFailedWhatsappOutbox
{
    /**
     * Queue a Super Admin manual retry for a failed or uncertain WhatsApp outbox row.
     * Uncertain rows keep status tidak_diketahui so the worker reconciles BEFORE resending.
     */
    public function handle(
        int $outboxId,
        User $aktor,
        ?Position $jabatanAktor = null,
        string $alasan = 'Percobaan ulang manual antrean WhatsApp',
    ): OutboxMessage {
        if (! Gate::forUser($aktor)->allows('manage-global-admin')) {
            throw new AuthorizationException('Hanya Super Administrator yang dapat mencoba ulang antrean WhatsApp.');
        }

        $alasanBersih = trim($alasan) !== '' ? trim($alasan) : 'Percobaan ulang manual antrean WhatsApp';

        return DB::transaction(function () use ($outboxId, $aktor, $jabatanAktor, $alasanBersih): OutboxMessage {
            $message = OutboxMessage::query()
                ->whereKey($outboxId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($message->kanal !== OutboxMessage::KANAL_WHATSAPP) {
                throw new DomainException('Aksi ini hanya berlaku untuk antrean kanal WhatsApp.');
            }

            if (! in_array($message->status, [
                OutboxMessage::STATUS_GAGAL,
                OutboxMessage::STATUS_TIDAK_DIKETAHUI,
            ], true)) {
                throw new DomainException("Antrean dengan status '{$message->status}' tidak dapat dicoba ulang.");
            }

            $statusSebelum = $message->status;

            // Preserve tidak_diketahui so SendWhatsappNotification reconciles first.
            if ($message->status === OutboxMessage::STATUS_GAGAL) {
                $message->status = OutboxMessage::STATUS_MENUNGGU;
            }

            if ($message->percobaan >= $message->maks_percobaan) {
                $message->maks_percobaan = $message->percobaan + 1;
            }

            $message->diambil_pada = null;
            $message->save();

            AuditEvent::create([
                'tabel_sasaran' => 'outbox',
                'sasaran_id' => $message->id,
                'aksi' => 'outbox.whatsapp.retry_requested',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor?->id,
                'alasan' => $alasanBersih,
                'data_sebelum_json' => ['status' => $statusSebelum, 'percobaan' => $message->percobaan],
                'data_sesudah_json' => ['status' => $message->status, 'maks_percobaan' => $message->maks_percobaan],
                'terjadi_pada' => now('UTC'),
            ]);

            DB::afterCommit(static function () use ($message): void {
                SendWhatsappNotification::dispatch($message->id);
            });

            return $message;
        }, 3);
    }
}
