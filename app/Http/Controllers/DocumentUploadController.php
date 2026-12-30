<?php

namespace App\Http\Controllers;

use App\Actions\Document\StorePrivateDocumentVersion;
use App\Actions\Document\UploadFinalReply;
use App\Actions\Document\UploadReplyStage;
use App\Models\Document;
use App\Models\FacultyRegistration;
use App\Models\Letter;
use App\Models\Position;
use App\Models\Unit;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class DocumentUploadController extends Controller
{
    public function index(Request $request, Letter $surat): View
    {
        [$position, $fakultas] = $this->resolveAuthorizedContext($request, $surat);

        $surat->load([
            'status:id,kode,nama',
            'sifat:id,kode,nama',
            'dokumen.versi' => fn ($q) => $q->orderByDesc('nomor_versi'),
        ]);

        $user = $request->user();

        return view('documents.index', [
            'surat' => $surat,
            'fakultas' => $fakultas,
            'canDraft' => $user->punyaIzinAktif('reply.draft', $position),
            'canInitial' => $user->punyaIzinAktif('reply.initial', $position),
            'canSign' => $user->punyaIzinAktif('letter.sign', $position),
        ]);
    }

    public function store(
        Request $request,
        Letter $surat,
        StorePrivateDocumentVersion $storePrivate,
        UploadReplyStage $uploadStage,
        UploadFinalReply $uploadFinal,
    ): RedirectResponse {
        [$position] = $this->resolveAuthorizedContext($request, $surat);

        $validated = $request->validate([
            'jenis' => ['required', 'in:lampiran_awal,konsep,paraf,final'],
            'judul' => ['nullable', 'string', 'max:180'],
            'berkas' => ['required', 'file', 'max:10240'],
        ]);

        $user = $request->user();
        $jenis = (string) $validated['jenis'];
        $judul = trim((string) ($validated['judul'] ?? '')) ?: null;
        $file = $request->file('berkas');

        try {
            if ($jenis === Document::JENIS_LAMPIRAN_AWAL) {
                $doc = Document::query()->firstOrCreate(
                    ['surat_id' => $surat->id, 'jenis' => Document::JENIS_LAMPIRAN_AWAL],
                    ['judul' => $judul ?? 'Lampiran Surat'],
                );
                $versi = $storePrivate->handle($doc, $file, $user, $position);
                $msg = "Lampiran versi {$versi->nomor_versi} berhasil diunggah.";
            } elseif ($jenis === Document::JENIS_FINAL) {
                $res = $uploadFinal->handle($surat->id, $file, $user, $position);
                $msg = "Surat final versi {$res['versi']->nomor_versi} berhasil diunggah ({$res['surat_keluar']->nomor_surat}).";
            } else {
                $label = $jenis === Document::JENIS_KONSEP ? 'Konsep balasan' : 'Surat sudah diparaf';
                $versi = $uploadStage->handle($surat->id, $jenis, $file, $user, $position, $judul);
                $msg = "{$label} versi {$versi->nomor_versi} berhasil diunggah.";
            }
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $msg);
    }

    /**
     * @return array{0: Position, 1: Unit}
     */
    private function resolveAuthorizedContext(Request $request, Letter $surat): array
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

        $registered = FacultyRegistration::query()
            ->where('surat_id', $surat->id)
            ->where('fakultas_id', $fakultas->id)
            ->exists();

        if (! $registered) {
            abort(403, 'Anda tidak memiliki izin mengakses dokumen surat lintas fakultas ini.');
        }

        return [$position, $fakultas];
    }
}
