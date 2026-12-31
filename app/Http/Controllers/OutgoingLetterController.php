<?php

namespace App\Http\Controllers;

use App\Actions\Numbering\AllocateOfficialNumber;
use App\Actions\Numbering\CancelNumberAllocation;
use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Unit;
use App\Queries\DashboardSummaryQuery;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class OutgoingLetterController extends Controller
{
    public function index(Request $request, string $jenis = 'sk_dekan'): View
    {
        $allTypes = config('outgoing_registers.types', []);
        if (! isset($allTypes[$jenis])) {
            abort(404, 'Jenis register surat keluar tidak dikenal.');
        }

        [, $fakultas] = $this->resolveAuthorizedFaculty($request);

        $limit = (int) $request->query('limit', 25);
        if (! in_array($limit, [10, 25, 50, 100], true)) {
            $limit = 25;
        }
        $urut = $request->query('urut') === 'asc' ? 'asc' : 'desc';
        $q = trim((string) $request->query('q', ''));

        $itemsQuery = OutgoingLetter::query()
            ->with([
                'pengambilNomor:id,nama_lengkap',
                'pembuatNaskah:id,nama_lengkap',
                'penandatangan:id,nama',
            ])
            ->where('fakultas_id', $fakultas->id)
            ->where('jenis_register', $jenis);

        if ($q !== '') {
            $like = '%'.$q.'%';
            $itemsQuery->where(function ($w) use ($like): void {
                $w->where('nomor_surat', 'like', $like)
                    ->orWhere('tentang', 'like', $like)
                    ->orWhere('atas_permintaan', 'like', $like);
            });
        }

        $items = $itemsQuery
            ->orderBy('tanggal_keluar', $urut)
            ->orderBy('id', $urut)
            ->paginate($limit)
            ->withQueryString();

        $unitIds = Unit::query()
            ->where('id', $fakultas->id)
            ->orWhere(function ($q) use ($fakultas): void {
                $q->where('jenis', Unit::JENIS_PRODI)->where('induk_id', $fakultas->id);
            })
            ->pluck('id')
            ->all();

        $employees = Employee::query()->where('aktif', true)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);
        $positions = Position::query()->whereIn('unit_id', $unitIds)->where('aktif', true)->orderBy('nama')->get(['id', 'nama']);

        return view('outgoing.index', [
            'jenis' => $jenis,
            'fakultas' => $fakultas,
            'registerConfig' => $allTypes[$jenis],
            'allTypes' => $allTypes,
            'items' => $items,
            'employees' => $employees,
            'positions' => $positions,
        ]);
    }

    public function store(Request $request, string $jenis, AllocateOfficialNumber $allocateNumber): RedirectResponse
    {
        $allTypes = config('outgoing_registers.types', []);
        if (! isset($allTypes[$jenis])) {
            abort(404, 'Jenis register surat keluar tidak dikenal.');
        }

        [, $fakultas] = $this->resolveAuthorizedFaculty($request);

        $validated = $request->validate([
            'tanggal_keluar' => ['required', 'date'],
            'tentang' => ['required', 'string', 'max:255'],
            'ruang_lingkup_bidang' => ['nullable', 'in:ALL,AF1,AF2'],
            'pengambil_nomor_pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'pembuat_naskah_pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'atas_permintaan' => ['nullable', 'string', 'max:180'],
            'penandatangan_jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'tujuan_teks' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $meta = $allTypes[$jenis];
        $kodeDefault = (string) ($meta['kode_default'] ?? 'SK');
        $periode = substr((string) $validated['tanggal_keluar'], 0, 4);
        $ruang = (string) ($validated['ruang_lingkup_bidang'] ?? 'ALL');

        try {
            $outgoing = DB::transaction(function () use (
                $allocateNumber,
                $fakultas,
                $jenis,
                $periode,
                $user,
                $ruang,
                $kodeDefault,
                $validated,
            ): OutgoingLetter {
                $alokasi = $allocateNumber->handle(
                    fakultas: $fakultas,
                    jenis: $jenis,
                    periode: $periode,
                    aktor: $user,
                    ruangLingkupBidang: $ruang,
                    kodeKlasifikasi: $kodeDefault,
                );

                return OutgoingLetter::create([
                    'fakultas_id' => $fakultas->id,
                    'jenis_register' => $jenis,
                    'alokasi_nomor_id' => $alokasi->id,
                    'nomor_urut' => $alokasi->nomor_urut,
                    'kode' => $kodeDefault,
                    'nomor_surat' => $alokasi->nomor_lengkap,
                    'tanggal_keluar' => $validated['tanggal_keluar'],
                    'tentang' => $validated['tentang'],
                    'pengambil_nomor_pegawai_id' => ! empty($validated['pengambil_nomor_pegawai_id']) ? (int) $validated['pengambil_nomor_pegawai_id'] : $user->pegawai_id,
                    'pembuat_naskah_pegawai_id' => ! empty($validated['pembuat_naskah_pegawai_id']) ? (int) $validated['pembuat_naskah_pegawai_id'] : null,
                    'atas_permintaan' => $validated['atas_permintaan'] ?? null,
                    'penandatangan_jabatan_id' => ! empty($validated['penandatangan_jabatan_id']) ? (int) $validated['penandatangan_jabatan_id'] : null,
                    'tujuan_teks' => $validated['tujuan_teks'] ?? null,
                ]);
            }, 3);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $fakultasId = $fakultas->id;
        DB::afterCommit(static function () use ($fakultasId): void {
            DashboardSummaryQuery::invalidateUnit($fakultasId);
        });

        return redirect()
            ->route('outgoing.show', ['outgoing' => $outgoing->id])
            ->with('status', "Surat keluar berhasil dibuat dengan nomor {$outgoing->nomor_surat}.");
    }

    public function show(Request $request, OutgoingLetter $outgoing): View
    {
        if (! Gate::forUser($request->user())->allows('view', $outgoing)) {
            abort(403, 'Anda tidak memiliki izin melihat surat keluar ini.');
        }

        $outgoing->load([
            'fakultas:id,kode,nama',
            'pengambilNomor:id,nama_lengkap',
            'pembuatNaskah:id,nama_lengkap',
            'penandatangan:id,nama',
            'versiFinal:id,nama_asli,nomor_versi,ukuran_byte',
        ]);

        $unitIds = Unit::query()
            ->where('id', $outgoing->fakultas_id)
            ->orWhere(function ($q) use ($outgoing): void {
                $q->where('jenis', Unit::JENIS_PRODI)->where('induk_id', $outgoing->fakultas_id);
            })
            ->pluck('id')
            ->all();

        $user = $request->user();

        return view('outgoing.show', [
            'outgoing' => $outgoing,
            'configMeta' => $outgoing->capabilityConfig(),
            'canEditMeta' => Gate::forUser($user)->allows('updateMetadata', $outgoing),
            'canCancel' => Gate::forUser($user)->allows('cancel', $outgoing),
            'employees' => Employee::query()->where('aktif', true)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
            'positions' => Position::query()->whereIn('unit_id', $unitIds)->where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function updateMetadata(Request $request, OutgoingLetter $outgoing): RedirectResponse
    {
        if (! Gate::forUser($request->user())->allows('updateMetadata', $outgoing)) {
            abort(403, 'Jenis register ini tidak mengizinkan pengubahan metadata atau sudah dibatalkan.');
        }

        $validated = $request->validate([
            'tanggal_keluar' => ['required', 'date'],
            'tentang' => ['required', 'string', 'max:255'],
            'pengambil_nomor_pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'pembuat_naskah_pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'atas_permintaan' => ['nullable', 'string', 'max:180'],
            'penandatangan_jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'tujuan_teks' => ['nullable', 'string', 'max:255'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        // nomor_surat is intentionally NEVER assignable here (immutable after issue).
        $sebelum = [
            'tanggal_keluar' => $outgoing->tanggal_keluar?->format('Y-m-d'),
            'tentang' => $outgoing->tentang,
            'atas_permintaan' => $outgoing->atas_permintaan,
            'tujuan_teks' => $outgoing->tujuan_teks,
        ];

        $outgoing->update([
            'tanggal_keluar' => $validated['tanggal_keluar'],
            'tentang' => $validated['tentang'],
            'pengambil_nomor_pegawai_id' => ! empty($validated['pengambil_nomor_pegawai_id']) ? (int) $validated['pengambil_nomor_pegawai_id'] : null,
            'pembuat_naskah_pegawai_id' => ! empty($validated['pembuat_naskah_pegawai_id']) ? (int) $validated['pembuat_naskah_pegawai_id'] : null,
            'atas_permintaan' => $validated['atas_permintaan'] ?? null,
            'penandatangan_jabatan_id' => ! empty($validated['penandatangan_jabatan_id']) ? (int) $validated['penandatangan_jabatan_id'] : null,
            'tujuan_teks' => $validated['tujuan_teks'] ?? null,
        ]);

        AuditEvent::create([
            'tabel_sasaran' => 'surat_keluar',
            'sasaran_id' => $outgoing->id,
            'aksi' => 'outgoing.metadata_updated',
            'aktor_user_id' => $request->user()->id,
            'aktor_jabatan_id' => $request->user()->jabatan_aktif_id,
            'alasan' => trim((string) $validated['alasan']),
            'data_sebelum_json' => $sebelum,
            'data_sesudah_json' => [
                'tanggal_keluar' => $outgoing->tanggal_keluar?->format('Y-m-d'),
                'tentang' => $outgoing->tentang,
                'atas_permintaan' => $outgoing->atas_permintaan,
                'tujuan_teks' => $outgoing->tujuan_teks,
            ],
            'terjadi_pada' => now('UTC'),
        ]);

        DashboardSummaryQuery::invalidateUnit($outgoing->fakultas_id);

        return back()->with('status', 'Metadata surat keluar berhasil diperbarui (nomor resmi tetap tidak berubah).');
    }

    public function cancel(Request $request, OutgoingLetter $outgoing, CancelNumberAllocation $cancelNumber): RedirectResponse
    {
        if (! Gate::forUser($request->user())->allows('cancel', $outgoing)) {
            abort(403, 'Jenis register ini tidak mengizinkan pembatalan atau sudah dibatalkan.');
        }

        $validated = $request->validate([
            'alasan_batal' => ['required', 'string', 'max:255'],
        ]);

        $alasan = trim((string) $validated['alasan_batal']);
        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->find($user->jabatan_aktif_id) : null;

        try {
            DB::transaction(function () use ($outgoing, $cancelNumber, $user, $position, $alasan): void {
                $locked = OutgoingLetter::query()->whereKey($outgoing->id)->lockForUpdate()->firstOrFail();
                if ($locked->dibatalkan_pada !== null) {
                    throw new DomainException('Surat keluar sudah dibatalkan sebelumnya.');
                }

                if ($locked->alokasi_nomor_id !== null) {
                    $cancelNumber->handle($locked->alokasi_nomor_id, $user, $alasan, $position);
                }

                $now = now('UTC');
                $locked->update([
                    'dibatalkan_pada' => $now,
                    'alasan_batal' => $alasan,
                ]);

                AuditEvent::create([
                    'tabel_sasaran' => 'surat_keluar',
                    'sasaran_id' => $locked->id,
                    'aksi' => 'outgoing.cancelled',
                    'aktor_user_id' => $user->id,
                    'aktor_jabatan_id' => $position?->id,
                    'alasan' => $alasan,
                    'data_sesudah_json' => ['nomor_surat' => $locked->nomor_surat, 'alasan_batal' => $alasan],
                    'terjadi_pada' => $now,
                ]);
            }, 3);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        DashboardSummaryQuery::invalidateUnit($outgoing->fakultas_id);

        return back()->with('status', 'Surat keluar dibatalkan. Nomor yang sudah terbit tetap tersimpan dan tidak dipakai ulang.');
    }

    /**
     * @return array{0: Position, 1: Unit}
     */
    private function resolveAuthorizedFaculty(Request $request): array
    {
        $user = $request->user();
        if ($user === null || $user->jabatan_aktif_id === null) {
            abort(403, 'Jabatan aktif belum dipilih.');
        }

        $position = Position::query()->with('unit')->find($user->jabatan_aktif_id);
        if ($position === null || ! $user->penugasanAktif($position)->exists()) {
            abort(403, 'Penugasan aktif tidak ditemukan.');
        }

        $unit = $position->unit;
        if ($unit === null || ! $unit->aktif) {
            abort(403, 'Unit kerja tidak aktif.');
        }

        $fakultas = $unit->jenis === Unit::JENIS_PRODI && $unit->induk_id !== null
            ? Unit::query()->find($unit->induk_id)
            : $unit;

        if ($fakultas === null || ! $fakultas->aktif) {
            abort(403, 'Fakultas tidak aktif.');
        }

        return [$position, $fakultas];
    }
}
