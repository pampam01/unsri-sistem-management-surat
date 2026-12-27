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

class CorrectLetterMetadata
{
    private const ALLOWED_FIELDS = ['nomor_asal', 'tanggal_surat', 'perihal', 'instansi_pengirim', 'nama_pengirim'];

    /**
     * Post-registration metadata correction by PPID with mandatory reason and before/after audit trail.
     *
     * @param  array<string, mixed>  $changes
     */
    public function handle(
        int $suratId,
        User $aktor,
        Position $jabatanPpid,
        int $expectedVersion,
        array $changes,
        string $alasan,
    ): Letter {
        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new InvalidArgumentException('Alasan koreksi wajib diisi.');
        }

        if (! $aktor->penugasanAktif($jabatanPpid)->exists() || $jabatanPpid->jenis_jabatan !== 'ppid') {
            throw new DomainException('Koreksi pasca-registrasi hanya dapat dilakukan oleh petugas PPID aktif.');
        }

        $filtered = array_intersect_key($changes, array_flip(self::ALLOWED_FIELDS));
        if ($filtered === []) {
            throw new InvalidArgumentException('Tidak ada field metadata yang dapat dikoreksi.');
        }

        return DB::transaction(function () use ($suratId, $aktor, $jabatanPpid, $expectedVersion, $filtered, $alasanBersih): Letter {
            $surat = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            if ($surat->versi !== $expectedVersion) {
                throw new VersionConflictException('Versi surat sudah berubah. Muat ulang sebelum koreksi.');
            }

            if ($surat->tahap_pra_registrasi !== Letter::TAHAP_TERDAFTAR) {
                throw new DomainException('Koreksi pasca-registrasi hanya berlaku untuk surat yang sudah terdaftar.');
            }

            $before = [];
            foreach (array_keys($filtered) as $field) {
                $val = $surat->getAttribute($field);
                $before[$field] = $val instanceof \DateTimeInterface ? $val->format('Y-m-d') : $val;
            }

            $filtered['versi'] = $surat->versi + 1;
            $surat->update($filtered);

            $after = [];
            foreach (array_keys($before) as $field) {
                $val = $surat->getAttribute($field);
                $after[$field] = $val instanceof \DateTimeInterface ? $val->format('Y-m-d') : $val;
            }

            AuditEvent::create([
                'tabel_sasaran' => 'surat',
                'sasaran_id' => $surat->id,
                'aksi' => 'koreksi_metadata',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanPpid->id,
                'alasan' => $alasanBersih,
                'data_sebelum_json' => $before,
                'data_sesudah_json' => $after,
                'terjadi_pada' => now('UTC'),
            ]);

            return $surat->fresh();
        }, 3);
    }
}
