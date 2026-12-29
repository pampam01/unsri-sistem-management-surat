<?php

namespace Tests\Feature\Notification;

use App\Jobs\DispatchOutboxNotification;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\OutboxMessage;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class WebNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ftPos;

    private Position $fePos;

    private User $ftUser;

    private User $feUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);

        [$this->ftPos, $this->ftUser] = $this->makeActor($this->ft, 'PPID FT', 'ppid_ft_t26', $role);
        [$this->fePos, $this->feUser] = $this->makeActor($this->fe, 'PPID FE', 'ppid_fe_t26', $role);
    }

    public function test_rolled_back_transaction_emits_zero_outbox_rows_and_zero_jobs(): void
    {
        Queue::fake();

        try {
            DB::transaction(function (): void {
                OutboxMessage::enqueueOnce(
                    kunciKejadian: 'surat:1:kirim:1',
                    jenisEvent: 'letter.transferred',
                    penerimaJabatanId: $this->ftPos->id,
                    penerimaUserId: $this->ftUser->id,
                    payloadMinimal: ['surat_id' => 1],
                );

                throw new RuntimeException('Force rollback');
            });
        } catch (RuntimeException) {
            // Expected rollback.
        }

        $this->assertSame(0, OutboxMessage::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_deduplicates_outbox_dispatches_once_and_returns_accurate_unread_count(): void
    {
        Queue::fake();

        $first = OutboxMessage::enqueueOnce(
            kunciKejadian: 'surat:2:kirim:1',
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->ftPos->id,
            penerimaUserId: $this->ftUser->id,
            payloadMinimal: ['surat_id' => 2],
        );

        $duplicate = OutboxMessage::enqueueOnce(
            kunciKejadian: 'surat:2:kirim:1',
            jenisEvent: 'letter.transferred',
            penerimaJabatanId: $this->ftPos->id,
            penerimaUserId: $this->ftUser->id,
            payloadMinimal: ['surat_id' => 2],
        );

        $this->assertSame($first->id, $duplicate->id);
        $this->assertSame(1, OutboxMessage::query()->count());
        Queue::assertPushed(DispatchOutboxNotification::class, 1);

        // Execute job and verify status transitions cleanly.
        (new DispatchOutboxNotification($first->id))->handle();
        $first->refresh();
        $this->assertSame(OutboxMessage::STATUS_TERKIRIM, $first->status);
        $this->assertSame(1, $first->percobaan);
        $this->assertNotNull($first->diproses_pada);

        // Reconnect unread endpoint is strictly scoped to active position.
        $this->actingAs($this->ftUser)
            ->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJson(['jabatan_id' => $this->ftPos->id, 'belum_dibaca' => 1]);

        $this->actingAs($this->feUser)
            ->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJson(['jabatan_id' => $this->fePos->id, 'belum_dibaca' => 0]);

        // Cross-faculty broadcast channel subscription denied via PositionPolicy.
        $this->assertTrue(Gate::forUser($this->ftUser)->allows('subscribeChannel', $this->ftPos));
        $this->assertFalse(Gate::forUser($this->feUser)->allows('subscribeChannel', $this->ftPos));
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function makeActor(Unit $unit, string $nama, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => 'ppid', 'aktif' => true]);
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
