<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveReferenceMaster;
use App\Actions\Admin\ToggleReferenceMaster;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class ReferenceMasterController extends Controller
{
    public function index(Request $request, string $jenis = 'asal'): View
    {
        $this->authorizeAdmin($request);

        if (! isset(SaveReferenceMaster::REGISTRY[$jenis])) {
            abort(404, 'Jenis master data tidak dikenal.');
        }

        $modelClass = SaveReferenceMaster::REGISTRY[$jenis]['model'];
        $limit = (int) $request->query('limit', 25);
        if (! in_array($limit, [10, 25, 50, 100], true)) {
            $limit = 25;
        }
        $urut = $request->query('urut') === 'asc' ? 'asc' : 'desc';
        $q = trim((string) $request->query('q', ''));

        $itemsQuery = $modelClass::query();
        if ($q !== '') {
            $like = '%'.$q.'%';
            $itemsQuery->where(function ($w) use ($like): void {
                $w->where('kode', 'like', $like)
                    ->orWhere('nama', 'like', $like);
            });
        }

        return view('admin.master', [
            'jenis' => $jenis,
            'masters' => SaveReferenceMaster::REGISTRY,
            'meta' => SaveReferenceMaster::REGISTRY[$jenis],
            'items' => $itemsQuery->orderBy('id', $urut)->paginate($limit)->withQueryString(),
        ]);
    }

    public function store(Request $request, string $jenis, SaveReferenceMaster $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:40'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'rahasia' => ['nullable', 'boolean'],
            'bisa_dipilih_kirim' => ['nullable', 'boolean'],
        ]);

        try {
            $action->handle($jenis, $validated);
        } catch (InvalidArgumentException $e) {
            abort(404, $e->getMessage());
        } catch (Throwable) {
            return back()->withInput()->with('error', 'Gagal menyimpan master data (kemungkinan kode sudah ada).');
        }

        return back()->with('status', SaveReferenceMaster::REGISTRY[$jenis]['label'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $jenis, int $id, SaveReferenceMaster $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:40'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'rahasia' => ['nullable', 'boolean'],
            'bisa_dipilih_kirim' => ['nullable', 'boolean'],
        ]);

        try {
            $action->update($jenis, $id, $validated);
        } catch (InvalidArgumentException $e) {
            abort(404, $e->getMessage());
        } catch (Throwable) {
            return back()->withInput()->with('error', 'Gagal memperbarui master data (kemungkinan kode sudah digunakan).');
        }

        return back()->with('status', SaveReferenceMaster::REGISTRY[$jenis]['label'].' berhasil diperbarui.');
    }

    public function toggle(Request $request, string $jenis, int $id, ToggleReferenceMaster $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        try {
            $action->handle($jenis, $id);
        } catch (InvalidArgumentException $e) {
            abort(404, $e->getMessage());
        }

        return back()->with('status', 'Status aktif berhasil diperbarui (data historis tetap utuh).');
    }

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        if ($user === null || ! Gate::forUser($user)->allows('manage-global-admin')) {
            abort(403, 'Hanya Super Administrator yang dapat mengakses menu Data Master.');
        }
    }
}
