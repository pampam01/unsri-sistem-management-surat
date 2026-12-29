<?php

namespace App\Services\Whatsapp;

use App\Contracts\WhatsappProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class FakeWhatsappProvider implements WhatsappProvider
{
    private string $mode = 'terkirim';

    /**
     * @var array<string, array{status: 'terkirim'|'tidak_diketahui'|'belum_terkirim', provider_message_id: ?string}>
     */
    private array $reconcileMap = [];

    /**
     * @var list<array{idempotency_key: string, tujuan_masked: string, pesan: string}>
     */
    public array $sentMessages = [];

    /**
     * @var list<string>
     */
    public array $reconciledKeys = [];

    public int $sendAttempts = 0;

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
    }

    /**
     * @param  'terkirim'|'tidak_diketahui'|'belum_terkirim'  $status
     */
    public function setReconcileResult(string $idempotencyKey, string $status, ?string $providerMessageId = null): void
    {
        $this->reconcileMap[$idempotencyKey] = [
            'status' => $status,
            'provider_message_id' => $providerMessageId,
        ];
    }

    public function send(string $tujuan, string $pesan, string $idempotencyKey): array
    {
        $this->sendAttempts++;

        if ($this->mode === 'timeout') {
            throw new RuntimeException('Simulasi timeout penyedia WhatsApp.');
        }

        if ($this->mode === 'gagal') {
            return [
                'status' => 'gagal',
                'provider_message_id' => null,
                'error' => 'Penyedia menolak pengiriman sementara.',
            ];
        }

        if ($this->mode === 'tidak_diketahui') {
            return [
                'status' => 'tidak_diketahui',
                'provider_message_id' => null,
                'error' => 'Respons penyedia tidak dapat dipastikan.',
            ];
        }

        $messageId = 'fake-wa-'.Str::lower(Str::random(12));
        $masked = strlen($tujuan) > 4 ? str_repeat('*', strlen($tujuan) - 4).substr($tujuan, -4) : '****';

        $this->sentMessages[] = [
            'idempotency_key' => $idempotencyKey,
            'tujuan_masked' => $masked,
            'pesan' => $pesan,
        ];

        // Log metadata only; never leak plaintext phone numbers.
        Log::info('whatsapp.fake.sent', [
            'idempotency_key' => $idempotencyKey,
            'provider_message_id' => $messageId,
            'tujuan' => $masked,
        ]);

        return [
            'status' => 'terkirim',
            'provider_message_id' => $messageId,
            'error' => null,
        ];
    }

    public function reconcile(string $idempotencyKey): array
    {
        $this->reconciledKeys[] = $idempotencyKey;

        return $this->reconcileMap[$idempotencyKey] ?? [
            'status' => 'belum_terkirim',
            'provider_message_id' => null,
        ];
    }
}
