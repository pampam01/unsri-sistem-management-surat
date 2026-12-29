<?php

namespace App\Jobs;

use App\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DispatchOutboxNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $outboxId,
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $message = OutboxMessage::query()->find($this->outboxId);
        if ($message === null || $message->status === OutboxMessage::STATUS_TERKIRIM) {
            return;
        }

        $message->percobaan = $message->percobaan + 1;
        $message->status = OutboxMessage::STATUS_TERKIRIM;
        $message->diproses_pada = now('UTC');
        $message->terakhir_error = null;
        $message->save();
    }
}
