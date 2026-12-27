<?php

namespace App\Actions\Letter;

use App\Exceptions\VersionConflictException;
use App\Models\AuditEvent;
use App\Models\Letter;
use App\Models\Position;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TakeoverPendingLetter
{
    /**
     * Take over a pending pre-registration letter from another PPID in the same faculty.
     * Serialized by SELECT ... FOR UPDATE on surat and optimistic version match.
     */
    public function handle(
        int $suratId,
        User $aktor,
        Position $jabatanPpidBaru,
        int $expectedVersion,
        string $alasan,
    ): Letter {
        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new InvalidArgumentException('Alasan pengambilalihan wajib diisi.');
        }

        if (! $aktor->penugasanAktif($jabatanPpidBaru)->exists() || $jabatanPpidBaru->jenis_jabatan !== 'ppid') {
            throw new DomainException('Pengambil alih harus berupa petugas PPID aktif.');
        }

        return DB::transaction(function () use (
            $suratId,
            $aktor,
            $jabatanPpidBaru,
            $expectedVersion,
            $alasanBersih,
        ): Letter {
            $locked = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            if ($locked->versi !== $expectedVersion) {
                throw new VersionConflictException('Versi surat sudah berubah. Muat ulang antrean sebelum mengambil alih.');
            }

            if ($locked->tahap_pra_registrasi !== Letter::TAHAP_MENUNGGU_PPID) {
                throw new VersionConflictException('Pengambilalihan hanya diizinkan sebelum surat terdaftar.');
            }

            if ((int) $jabatanPpidBaru->unit_id !== (int) $locked->fakultas_asal_id) {
                throw new DomainException('Pengambilalihan hanya diizinkan antar-PPID dalam fakultas yang sama.');
            }

            if ((int) $locked->pemegang_pra_registrasi_jabatan_id === (int) $jabatanPpidBaru->id) {
                throw new DomainException('Surat sudah berada pada antrean Anda.');
            }

            $pemegangLamaId = $locked->pemegang_pra_registrasi_jabatan_id;
            $versiBaru = $locked->versi + 1;

            $locked->update([
                'pemegang_pra_registrasi_jabatan_id' => $jabatanPpidBaru->id,
                'versi' => $versiBaru,
            ]);

            AuditEvent::create([
                'tabel_sasaran' => 'surat',
                'sasaran_id' => $locked->id,
                'aksi' => 'ambil_alih_ppid',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanPpidBaru->id,
                'alasan' => $alasanBersih,
                'data_sebelum_json' => [
                    'pemegang_pra_registrasi_jabatan_id' => $pemegangLamaId,
                    'versi' => $expectedVersion,
                ],
                'data_sesudah_json' => [
                    'pemegang_pra_registrasi_jabatan_id' => $jabatanPpidBaru->id,
                    'versi' => $versiBaru,
                ],
                'terjadi_pada' => now('UTC'),
            ]);

            return $locked->fresh();
        }, 3);
    }
}
