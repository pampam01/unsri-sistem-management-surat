<?php

namespace App\Contracts;

interface WhatsappProvider
{
    /**
     * Send a minimal text-only notification message (no attachments or private notes).
     *
     * @return array{status: 'terkirim'|'tidak_diketahui'|'gagal', provider_message_id: ?string, error: ?string}
     */
    public function send(string $tujuan, string $pesan, string $idempotencyKey): array;

    /**
     * Check whether a previously uncertain delivery already reached the provider
     * before issuing any retry.
     *
     * @return array{status: 'terkirim'|'tidak_diketahui'|'belum_terkirim', provider_message_id: ?string}
     */
    public function reconcile(string $idempotencyKey): array;
}
