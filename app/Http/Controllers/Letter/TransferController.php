<?php

namespace App\Http\Controllers\Letter;

use App\Actions\Letter\TransferLetter;
use App\Exceptions\VersionConflictException;
use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\Position;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function store(Request $request, Letter $surat, TransferLetter $action): RedirectResponse
    {
        $validated = $request->validate([
            'penerima_jabatan_id' => ['required', 'integer', 'exists:jabatan,id'],
            'expected_version' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'status_kode' => ['required', 'string', 'exists:status_surat,kode'],
            'instruksi_ids' => ['nullable', 'array'],
            'instruksi_ids.*' => ['integer', 'exists:instruksi_disposisi,id'],
            'tembusan_jabatan_ids' => ['nullable', 'array'],
            'tembusan_jabatan_ids.*' => ['integer', 'exists:jabatan,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $jabatanAktor = $user->jabatan_aktif_id !== null
            ? Position::query()->find($user->jabatan_aktif_id)
            : null;

        if ($jabatanAktor === null) {
            return back()->withErrors(['transfer' => 'Posisi aktif belum dipilih.']);
        }

        if (! $user->punyaIzinAktif('letter.transfer', $jabatanAktor)) {
            return back()->withErrors(['transfer' => 'Jabatan aktif Anda belum memiliki kewenangan untuk meneruskan surat.']);
        }

        $jabatanPenerima = Position::query()->findOrFail((int) $validated['penerima_jabatan_id']);

        try {
            $action->handle(
                suratId: $surat->id,
                aktor: $user,
                jabatanAktor: $jabatanAktor,
                jabatanPenerima: $jabatanPenerima,
                expectedVersion: (int) $validated['expected_version'],
                idempotencyKey: (string) $validated['idempotency_key'],
                instruksiIds: $validated['instruksi_ids'] ?? [],
                catatan: $validated['catatan'] ?? null,
                statusKode: (string) $validated['status_kode'],
                tembusanJabatanIds: $validated['tembusan_jabatan_ids'] ?? [],
            );
        } catch (VersionConflictException|DomainException $e) {
            return back()->withErrors(['transfer' => $e->getMessage()]);
        }

        return redirect()->route('letters.tasks')->with('status', 'Surat berhasil diteruskan.');
    }
}
