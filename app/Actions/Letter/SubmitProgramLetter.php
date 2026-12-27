<?php

namespace App\Actions\Letter;

use App\Models\Assignment;
use App\Models\Letter;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SubmitProgramLetter
{
    /**
     * Submit a new letter from Kaprodi; origin, faculty, program, sender, and operator
     * are always derived from active DB assignments (never trusted from caller input).
     *
     * @param  array{
     *     tujuan_awal_jabatan_id: int,
     *     sifat_id: int,
     *     klasifikasi_id?: int|null,
     *     nomor_asal?: string|null,
     *     tanggal_surat?: string|null,
     *     perihal: string,
     *     catatan_awal?: string|null,
     *     butuh_balasan?: bool,
     * }  $data
     */
    public function handle(User $kaprodi, Position $jabatanKaprodi, array $data): Letter
    {
        if (! $kaprodi->penugasanAktif($jabatanKaprodi)->exists()) {
            throw new DomainException('Pengaju tidak memiliki penugasan aktif pada jabatan tersebut.');
        }

        if ($jabatanKaprodi->jenis_jabatan !== 'program_head') {
            throw new DomainException('Hanya jabatan Kaprodi yang dapat memakai jalur pengajuan prodi.');
        }

        $prodi = Unit::query()->whereKey($jabatanKaprodi->unit_id)->where('aktif', true)->first();
        if ($prodi === null || $prodi->jenis !== Unit::JENIS_PRODI || $prodi->induk_id === null) {
            throw new DomainException('Jabatan Kaprodi harus berada pada unit prodi aktif yang memiliki fakultas.');
        }

        $statusAwal = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        return DB::transaction(function () use ($kaprodi, $prodi, $statusAwal, $data): Letter {
            $operatorAssignment = Assignment::query()
                ->aktif()
                ->whereHas('pegawai', fn (Builder $q): Builder => $q->where('aktif', true))
                ->whereHas('jabatan', function (Builder $q) use ($prodi): Builder {
                    return $q->where('unit_id', $prodi->id)
                        ->where('jenis_jabatan', 'program_operator')
                        ->where('aktif', true);
                })
                ->orderByDesc('utama')
                ->orderBy('id')
                ->first();

            $hasOperator = $operatorAssignment !== null;

            return Letter::create([
                'asal_unit_id' => $prodi->id,
                'fakultas_asal_id' => $prodi->induk_id,
                'prodi_asal_id' => $prodi->id,
                'pengirim_pegawai_id' => $kaprodi->pegawai_id,
                'operator_pegawai_id' => $hasOperator ? $operatorAssignment->pegawai_id : null,
                'tujuan_awal_jabatan_id' => $data['tujuan_awal_jabatan_id'],
                'pemegang_pra_registrasi_jabatan_id' => $hasOperator ? $operatorAssignment->jabatan_id : null,
                'sifat_id' => $data['sifat_id'],
                'klasifikasi_id' => $data['klasifikasi_id'] ?? null,
                'status_id' => $statusAwal->id,
                'kategori_pengirim' => 'internal_prodi',
                'nama_pengirim' => $kaprodi->pegawai?->nama_lengkap ?? $kaprodi->name,
                'instansi_pengirim' => $prodi->nama,
                'nomor_asal' => isset($data['nomor_asal']) ? trim($data['nomor_asal']) ?: null : null,
                'tanggal_surat' => $data['tanggal_surat'] ?? null,
                'diajukan_pada' => now('UTC'),
                'perihal' => trim($data['perihal']),
                'catatan_awal' => isset($data['catatan_awal']) ? trim($data['catatan_awal']) ?: null : null,
                'butuh_balasan' => (bool) ($data['butuh_balasan'] ?? false),
                'tahap_pra_registrasi' => $hasOperator ? Letter::TAHAP_MENUNGGU_OPERATOR : Letter::TAHAP_DRAFT,
                'perlu_penugasan_operator' => ! $hasOperator,
                'versi' => 1,
            ]);
        }, 3);
    }

    /**
     * Operator forwards initial submission to a chosen active PPID within the same faculty.
     * Origin, initial destination, subject, and notes remain locked.
     */
    public function forwardToPpid(Letter $surat, User $operator, Position $ppidTarget): Letter
    {
        return DB::transaction(function () use ($surat, $operator, $ppidTarget): Letter {
            $locked = Letter::query()->whereKey($surat->id)->lockForUpdate()->firstOrFail();

            if ($locked->tahap_pra_registrasi !== Letter::TAHAP_MENUNGGU_OPERATOR) {
                throw new DomainException('Pengajuan tidak berada pada tahap menunggu operator.');
            }

            if ($locked->operator_pegawai_id === null || $operator->pegawai_id !== $locked->operator_pegawai_id) {
                throw new DomainException('Hanya operator prodi yang ditugaskan yang dapat meneruskan pengajuan ini.');
            }

            $targetValid = Position::query()
                ->whereKey($ppidTarget->id)
                ->where('unit_id', $locked->fakultas_asal_id)
                ->where('jenis_jabatan', 'ppid')
                ->where('aktif', true)
                ->exists();

            if (! $targetValid) {
                throw new DomainException('Tujuan penerusan harus berupa jabatan PPID aktif pada fakultas yang sama.');
            }

            $locked->update([
                'pemegang_pra_registrasi_jabatan_id' => $ppidTarget->id,
                'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
                'versi' => $locked->versi + 1,
            ]);

            return $locked->fresh();
        }, 3);
    }
}
