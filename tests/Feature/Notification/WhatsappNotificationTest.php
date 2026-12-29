<?php

namespace Tests\Feature\Notification;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Actions\Notification\RetryFailedWhatsappOutbox;
use App\Contracts\WhatsappProvider;
use App\Jobs\SendWhatsappNotification;
use App\Models\Assignment;
use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\OutboxMessage;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\Whatsapp\FakeWhatsappProvider;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WhatsappNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Position $ppidPos;

    private Position $deanPos;

    private Position $adminPos;

    private User $ppidUser;

    private User $deanUser;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $staffRole = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);
        $adminRole = Role::create(['kode' => 'super_admin', 'nama' => 'Super Administrator', 'admin_sistem' => true]);
        $permAdmin = Permission::create(['kode' => 'admin.global.manage', 'nama' => 'Kelola sistem global']);
        $adminRole->izin()->attach($permAdmin->id);

        [$this->ppidPos, $this->ppidUser] = $this->makeActor($this->ft, 'PPID FT', 'ppid', 'ppid_t27', $staffRole);
        [$this->deanPos, $this->deanUser] = $this->makeActor($this->ft, 'Dekan FT', 'dean', 'dean_t27', $staffRole);
        [$this->adminPos, $this->adminUser] = $this->makeActor($this->ft, 'Admin Global', 'admin', 'admin_t27', $adminRole);
    }

    public function test_u14_opt_out_and_consent_withdrawal_skip_provider_and_messages_are_minimal(): void
    {
        Queue::fake();
        $provider = new FakeWhatsappProvider;
        $optOutLetter = $this->makeLetter(setujuWa: false, nomorWa: '081200001111');

        $outboxOptOut = OutboxMessage::enqueueOnce(
            kunciKejadian: 'wa:optout:1',
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WHATSAPP,
            payloadMinimal: ['surat_id' => $optOutLetter->id, 'catatan' => 'RAHASIA-TIDAK-BOLEH-TERKIRIM'],
        );

        (new SendWhatsappNotification($outboxOptOut->id))->handle($provider);
        $this->assertSame(OutboxMessage::STATUS_DILEWATI, $outboxOptOut->fresh()->status);
        $this->assertSame(0, $provider->sendAttempts);

        // Opt-in initially, then withdrawn before worker runs -> must still skip!
        $withdrawnLetter = $this->makeLetter(setujuWa: true, nomorWa: '081200002222');
        $outboxWithdrawn = OutboxMessage::enqueueOnce(
            kunciKejadian: 'wa:withdrawn:1',
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WHATSAPP,
            payloadMinimal: ['surat_id' => $withdrawnLetter->id],
        );

        $withdrawnLetter->update(['setuju_whatsapp' => false]);
        (new SendWhatsappNotification($outboxWithdrawn->id))->handle($provider);
        $this->assertSame(OutboxMessage::STATUS_DILEWATI, $outboxWithdrawn->fresh()->status);
        $this->assertSame(0, $provider->sendAttempts);

        // Valid opt-in sends minimal safe message without private notes or attachments.
        $validLetter = $this->makeLetter(setujuWa: true, nomorWa: '081200003333');
        $outboxValid = OutboxMessage::enqueueOnce(
            kunciKejadian: 'wa:valid:1',
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WHATSAPP,
            payloadMinimal: [
                'surat_id' => $validLetter->id,
                'catatan' => 'CATATAN-PRIVAT-DILARANG',
                'lampiran' => '/secret/file.pdf',
            ],
        );

        (new SendWhatsappNotification($outboxValid->id))->handle($provider);
        $outboxValid->refresh();
        $this->assertSame(OutboxMessage::STATUS_TERKIRIM, $outboxValid->status);
        $this->assertSame(1, $provider->sendAttempts);
        $this->assertNotNull($outboxValid->id_pesan_penyedia);
        $this->assertStringNotContainsString('CATATAN-PRIVAT-DILARANG', $provider->sentMessages[0]['pesan']);
        $this->assertStringNotContainsString('/secret/file.pdf', $provider->sentMessages[0]['pesan']);
        $this->assertStringContainsString("#{$validLetter->id}", $provider->sentMessages[0]['pesan']);
    }

    public function test_u14_timeout_keeps_transfer_and_web_outbox_intact_and_reconciles_before_retry(): void
    {
        Queue::fake();

        $letter = $this->makeLetter(setujuWa: true, nomorWa: '081234567890');
        $reg = (new RegisterFacultyArchive)->handle($letter->id, $this->ppidUser, $this->ppidPos, 1, 'reg-t27', [], '2026');
        $sent = (new TransferLetter)->handle(
            suratId: $letter->id,
            aktor: $this->ppidUser,
            jabatanAktor: $this->ppidPos,
            jabatanPenerima: $this->deanPos,
            expectedVersion: $reg['versi'],
            idempotencyKey: 'send-t27',
        );

        $webOutbox = OutboxMessage::enqueueOnce(
            kunciKejadian: 'surat:'.$letter->id.':kirim:'.$sent['perpindahan_id'],
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WEB,
            payloadMinimal: ['surat_id' => $letter->id],
        );

        $waOutbox = OutboxMessage::enqueueOnce(
            kunciKejadian: 'surat:'.$letter->id.':kirim:'.$sent['perpindahan_id'],
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WHATSAPP,
            payloadMinimal: ['surat_id' => $letter->id],
        );

        $provider = new FakeWhatsappProvider;
        $provider->setMode('timeout');

        // Timeout does NOT throw out, keeps transfer & web outbox intact, marks WA tidak_diketahui.
        (new SendWhatsappNotification($waOutbox->id))->handle($provider);

        $waOutbox->refresh();
        $this->assertSame(OutboxMessage::STATUS_TIDAK_DIKETAHUI, $waOutbox->status);
        $this->assertSame(1, $waOutbox->percobaan);
        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $letter->id)->whereNull('keluar_pada')->count());
        $this->assertSame(OutboxMessage::STATUS_MENUNGGU, $webOutbox->fresh()->status);

        // Non-Super Admin cannot trigger manual retry.
        $denied = false;
        try {
            (new RetryFailedWhatsappOutbox)->handle($waOutbox->id, $this->ppidUser, $this->ppidPos);
        } catch (AuthorizationException) {
            $denied = true;
        }
        $this->assertTrue($denied);

        // Super Admin requests retry -> status stays tidak_diketahui so reconcile runs FIRST.
        (new RetryFailedWhatsappOutbox)->handle($waOutbox->id, $this->adminUser, $this->adminPos, 'Cek ulang setelah timeout');
        $this->assertSame(OutboxMessage::STATUS_TIDAK_DIKETAHUI, $waOutbox->fresh()->status);
        $this->assertSame(1, AuditEvent::query()->where('tabel_sasaran', 'outbox')->where('sasaran_id', $waOutbox->id)->count());

        // Provider reconciliation reveals the first send actually succeeded -> NO duplicate resend!
        $provider->setMode('terkirim');
        $provider->setReconcileResult($waOutbox->kunci_dedup, 'terkirim', 'fake-wa-reconciled-1');

        (new SendWhatsappNotification($waOutbox->id))->handle($provider);

        $waOutbox->refresh();
        $this->assertSame(OutboxMessage::STATUS_TERKIRIM, $waOutbox->status);
        $this->assertSame('fake-wa-reconciled-1', $waOutbox->id_pesan_penyedia);
        $this->assertSame(1, $provider->sendAttempts);
        $this->assertSame([$waOutbox->kunci_dedup], $provider->reconciledKeys);
    }

    public function test_u14_recovers_expired_worker_lease_and_respects_fresh_lease(): void
    {
        Queue::fake();
        $letter = $this->makeLetter(setujuWa: true, nomorWa: '081200009999');
        $provider = new FakeWhatsappProvider;

        $freshLease = OutboxMessage::enqueueOnce(
            kunciKejadian: 'wa:lease:fresh',
            jenisEvent: 'letter.reminder',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WHATSAPP,
            payloadMinimal: ['surat_id' => $letter->id],
        );
        $freshLease->update([
            'status' => OutboxMessage::STATUS_DIPROSES,
            'diambil_pada' => now('UTC')->subSeconds(30),
        ]);

        (new SendWhatsappNotification($freshLease->id))->handle($provider);
        $this->assertSame(OutboxMessage::STATUS_DIPROSES, $freshLease->fresh()->status);
        $this->assertSame(0, $provider->sendAttempts);

        // Abandoned lease (> 5 min) reconciles first and then sends safely when belum_terkirim.
        $expiredLease = OutboxMessage::enqueueOnce(
            kunciKejadian: 'wa:lease:expired',
            jenisEvent: 'letter.reminder',
            penerimaJabatanId: $this->deanPos->id,
            penerimaUserId: $this->deanUser->id,
            kanal: OutboxMessage::KANAL_WHATSAPP,
            payloadMinimal: ['surat_id' => $letter->id],
        );
        $expiredLease->update([
            'status' => OutboxMessage::STATUS_DIPROSES,
            'diambil_pada' => now('UTC')->subMinutes(10),
        ]);

        (new SendWhatsappNotification($expiredLease->id))->handle($provider);
        $this->assertSame(OutboxMessage::STATUS_TERKIRIM, $expiredLease->fresh()->status);
        $this->assertSame(1, $provider->sendAttempts);
        $this->assertSame([$expiredLease->kunci_dedup], $provider->reconciledKeys);

        // Verify DI binding resolves FakeWhatsappProvider by default.
        $this->assertInstanceOf(FakeWhatsappProvider::class, app(WhatsappProvider::class));
    }

    private function makeLetter(bool $setujuWa, ?string $nomorWa): Letter
    {
        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        return Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pemohon T27',
            'nomor_whatsapp' => $nomorWa,
            'setuju_whatsapp' => $setujuWa,
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Uji WhatsApp T27',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function makeActor(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => $jenis, 'aktif' => true]);
        $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
        $user = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
            'jabatan_aktif_id' => $pos->id,
        ]);

        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        return [$pos, $user];
    }
}
