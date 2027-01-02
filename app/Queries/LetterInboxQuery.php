<?php

namespace App\Queries;

use App\Models\FacultyRegistration;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class LetterInboxQuery
{
    public const ALLOWED_LIMITS = [5, 10, 15, 20, 25, 50, 75, 100, 500];

    /**
     * Active tasks held by the given position (excludes CC copies).
     *
     * @param  array{q?: string|null, status_kode?: string|null, limit?: int|null, urut?: string|null}  $filters
     */
    public function tugasSaya(User $user, Position $jabatan, array $filters = []): LengthAwarePaginator
    {
        $limit = $this->normalizeLimit($filters['limit'] ?? 25);
        $urut = ($filters['urut'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (! $user->penugasanAktif($jabatan)->exists()) {
            return LetterTransfer::query()->whereRaw('1 = 0')->paginate($limit);
        }

        $query = LetterTransfer::query()
            ->with([
                'surat.status:id,kode,nama',
                'surat.sifat:id,kode,nama',
                'surat.klasifikasi:id,kode,nama',
                'surat.tujuanAwal:id,nama',
                'surat.operator:id,nama_lengkap',
                'surat.registrasi:id,surat_id,fakultas_id,nomor_arsip,terdaftar_pada',
                'surat.dokumen:id,surat_id,jenis,judul',
                'surat.dokumen.versi:id,dokumen_id,nomor_versi,nama_asli,mime_type,diunggah_oleh_user_id,diunggah_pada',
                'surat.dokumen.versi.diunggahOleh:id,name',
                'surat.perpindahan.pengirimJabatan:id,nama',
                'surat.perpindahan.penerimaJabatan:id,nama',
                'surat.perpindahan.instruksi:id,nama',
                'pengirimJabatan:id,nama',
                'penerimaJabatan:id,nama',
            ])
            ->where('penerima_jabatan_id', $jabatan->id)
            ->whereNull('keluar_pada')
            ->whereHas('surat', function (Builder $s) use ($filters): void {
                if (! empty($filters['status_kode'])) {
                    $s->whereHas('status', fn (Builder $st): Builder => $st->where('kode', $filters['status_kode']));
                }

                $term = trim((string) ($filters['q'] ?? ''));
                if ($term !== '') {
                    $like = '%'.$term.'%';
                    $s->where(function (Builder $w) use ($like): void {
                        $w->where('perihal', 'like', $like)
                            ->orWhere('nomor_asal', 'like', $like);
                    });
                }
            })
            ->orderBy('diterima_pada', $urut)
            ->orderBy('id', $urut);

        return $query->paginate($limit)->withQueryString();
    }

    /**
     * Registered incoming letters scoped strictly to an authorized faculty unit.
     * Date filters are interpreted in Asia/Jakarta (WIB) and converted to UTC ranges.
     *
     * @param  array{q?: string|null, status_kode?: string|null, posisi_jabatan_id?: int|string|null, dari_tanggal?: string|null, sampai_tanggal?: string|null, limit?: int|null, urut?: string|null}  $filters
     */
    public function suratMasuk(User $user, Unit $fakultas, array $filters = []): LengthAwarePaginator
    {
        $limit = $this->normalizeLimit($filters['limit'] ?? 25);
        $urut = ($filters['urut'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (! $user->adalahSuperAdmin() && ! $user->bolehAksesUnit($fakultas)) {
            return FacultyRegistration::query()->whereRaw('1 = 0')->paginate($limit);
        }

        $tz = (string) config('esurat.display_timezone', 'Asia/Jakarta');

        $query = FacultyRegistration::query()
            ->with([
                'surat.status:id,kode,nama',
                'surat.sifat:id,kode,nama',
                'surat.klasifikasi:id,kode,nama',
                'surat.tujuanAwal:id,nama',
                'surat.operator:id,nama_lengkap',
                'surat.registrasi:id,surat_id,fakultas_id,nomor_arsip,terdaftar_pada',
                'surat.dokumen:id,surat_id,jenis,judul',
                'surat.dokumen.versi:id,dokumen_id,nomor_versi,nama_asli,mime_type,diunggah_oleh_user_id,diunggah_pada',
                'surat.dokumen.versi.diunggahOleh:id,name',
                'surat.perpindahan.pengirimJabatan:id,nama',
                'surat.perpindahan.penerimaJabatan:id,nama',
                'surat.perpindahan.instruksi:id,nama',
            ])
            ->where('fakultas_id', $fakultas->id);

        if (! empty($filters['dari_tanggal'])) {
            $startUtc = Carbon::parse($filters['dari_tanggal'], $tz)->startOfDay()->setTimezone('UTC');
            $query->where('terdaftar_pada', '>=', $startUtc);
        }

        if (! empty($filters['sampai_tanggal'])) {
            $endUtc = Carbon::parse($filters['sampai_tanggal'], $tz)->endOfDay()->setTimezone('UTC');
            $query->where('terdaftar_pada', '<=', $endUtc);
        }

        $query->whereHas('surat', function (Builder $s) use ($filters): void {
            if (! empty($filters['status_kode'])) {
                $s->whereHas('status', fn (Builder $st): Builder => $st->where('kode', $filters['status_kode']));
            }

            if (! empty($filters['posisi_jabatan_id'])) {
                $posisiId = (int) $filters['posisi_jabatan_id'];
                $s->whereHas('perpindahan', fn (Builder $t): Builder => $t->whereNull('keluar_pada')->where('penerima_jabatan_id', $posisiId));
            }
        });

        $term = trim((string) ($filters['q'] ?? ''));
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function (Builder $w) use ($like): void {
                $w->where('nomor_arsip', 'like', $like)
                    ->orWhereHas('surat', function (Builder $s) use ($like): void {
                        $s->where('perihal', 'like', $like)
                            ->orWhere('nomor_asal', 'like', $like);
                    });
            });
        }

        return $query
            ->orderBy('terdaftar_pada', $urut)
            ->orderBy('id', $urut)
            ->paginate($limit)
            ->withQueryString();
    }

    private function normalizeLimit(mixed $limit): int
    {
        $val = (int) $limit;

        return in_array($val, self::ALLOWED_LIMITS, true) ? $val : 25;
    }
}
