<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property int|null $pegawai_id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property string $password
 * @property bool $aktif
 * @property int|null $jabatan_aktif_id
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property CarbonInterface|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property-read Employee|null $pegawai
 * @property-read Position|null $jabatanAktif
 */
#[Fillable(['pegawai_id', 'name', 'username', 'email', 'password', 'aktif', 'jabatan_aktif_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pegawai_id');
    }

    public function jabatanAktif(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'jabatan_aktif_id');
    }

    public function penugasanAktif(?Position $jabatan = null): Builder
    {
        if (! $this->aktif || $this->pegawai_id === null) {
            return Assignment::query()->whereRaw('1 = 0');
        }

        return Assignment::query()
            ->aktif()
            ->where('pegawai_id', $this->pegawai_id)
            ->whereHas('pegawai', fn (Builder $q): Builder => $q->where('aktif', true))
            ->whereHas('jabatan', function (Builder $q) use ($jabatan): Builder {
                $q->where('aktif', true)
                    ->whereHas('unit', fn (Builder $u): Builder => $u->where('aktif', true));

                if ($jabatan !== null) {
                    $q->whereKey($jabatan->id);
                }

                return $q;
            });
    }

    public function punyaIzinAktif(string $kodeIzin, ?Position $jabatan = null, ?CarbonInterface $pada = null): bool
    {
        if (
            $this->penugasanAktif($jabatan)
                ->whereHas('peran.izin', fn (Builder $q): Builder => $q->where('kode', $kodeIzin))
                ->exists()
        ) {
            return true;
        }

        if ($jabatan === null || ! $this->aktif || $this->pegawai_id === null) {
            return false;
        }

        return $this->delegasiAktif($jabatan, $pada)
            ->pluck('izin_terbatas')
            ->contains(fn (mixed $izin): bool => is_array($izin) && in_array($kodeIzin, $izin, true));
    }

    public function delegasiAktif(Position $jabatan, ?CarbonInterface $pada = null): Builder
    {
        if (! $this->aktif || $this->pegawai_id === null) {
            return Delegation::query()->whereRaw('1 = 0');
        }

        return Delegation::query()
            ->aktif($pada)
            ->where('jabatan_id', $jabatan->id)
            ->where('pengganti_pegawai_id', $this->pegawai_id)
            ->whereHas('pengganti', fn (Builder $q): Builder => $q->where('aktif', true))
            ->whereHas('jabatan', fn (Builder $q): Builder => $q->where('aktif', true)
                ->whereHas('unit', fn (Builder $u): Builder => $u->where('aktif', true)));
    }

    public function adalahSuperAdmin(): bool
    {
        return $this->penugasanAktif()
            ->whereHas('peran', function (Builder $q): Builder {
                return $q->where('admin_sistem', true)
                    ->whereHas('izin', fn (Builder $p): Builder => $p->where('kode', 'admin.global.manage'));
            })
            ->exists();
    }

    public function bolehAksesUnit(Unit $unit): bool
    {
        if (! Unit::query()->whereKey($unit->id)->where('aktif', true)->exists()) {
            return false;
        }

        return $this->penugasanAktif()
            ->whereHas('jabatan', function (Builder $q) use ($unit): Builder {
                $unitDiizinkan = [$unit->id];
                if ($unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null) {
                    $unitDiizinkan[] = $unit->induk_id;
                }

                return $q->whereIn('unit_id', $unitDiizinkan);
            })
            ->exists();
    }

    public function bolehLanggananKanalJabatan(Position $jabatan): bool
    {
        return $this->penugasanAktif($jabatan)->exists();
    }
}
