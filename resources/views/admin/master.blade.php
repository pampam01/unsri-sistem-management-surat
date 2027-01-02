@php
    /** @var string $jenis */
    /** @var array<string, array{label: string, model: class-string}> $masters */
    /** @var array{label: string, model: class-string} $meta */
    /** @var \Illuminate\Pagination\LengthAwarePaginator $items */
@endphp

<x-layout.app :title="'Data Master - '.$meta['label']">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Data Master: {{ $meta['label'] }}</h1>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-focus/30 bg-active-surface px-4 py-3 text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl border border-focus bg-active-surface px-4 py-3 text-sm font-medium text-ink">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-focus bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <nav class="surface-card flex flex-wrap gap-2 rounded-2xl p-3" aria-label="Menu data master">
            @foreach ($masters as $key => $info)
                <a
                    href="{{ route('admin.master', ['jenis' => $key]) }}"
                    class="inline-flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium no-underline transition {{ $key === $jenis ? 'nav-item-active border-l-4 border-primary text-ink' : 'text-ink-muted hover:bg-active-surface/60 hover:text-ink' }}"
                    @if ($key === $jenis) aria-current="page" @endif
                >
                    {{ $info['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="flex flex-wrap gap-2">
            <x-button type="button" variant="primary" data-open-modal="modal-master-create">
                + Data
            </x-button>
            <x-button type="button" variant="secondary" data-open-modal="modal-master-info">
                Info
            </x-button>
        </div>

        <form method="GET" action="{{ route('admin.master', ['jenis' => $jenis]) }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label for="m_limit" class="text-xs font-medium text-ink-muted">Baris</label>
                    <select id="m_limit" name="limit" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        @foreach ([10, 25, 50, 100] as $opt)
                            <option value="{{ $opt }}" @selected((int) request('limit', 25) === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="m_urut" class="text-xs font-medium text-ink-muted">Urutan</label>
                    <select id="m_urut" name="urut" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        <option value="desc" @selected(request('urut', 'desc') === 'desc')>Terbaru</option>
                        <option value="asc" @selected(request('urut') === 'asc')>Terlama</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label for="m_q" class="sr-only">Cari kode atau nama</label>
                <input id="m_q" name="q" type="search" value="{{ request('q') }}" placeholder="Cari data..." class="field-control min-h-10 w-56 rounded-xl px-3.5 py-1.5 text-sm text-ink">
                <x-button type="submit" variant="secondary">Cari</x-button>
            </div>
        </form>

        <div class="surface-card overflow-x-auto rounded-2xl">
            <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60 bg-panel">
                    @forelse ($items as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink">{{ $item->kode }}</td>
                            <td class="px-4 py-3 text-ink">{{ $item->nama }}</td>
                            <td class="px-4 py-3 text-ink-muted">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-2">
                                    <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-master-toggle-'.$item->id }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                    <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-master-edit-'.$item->id }}">Edit</x-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-ink-muted">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->isNotEmpty())
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </div>

    <x-modal id="modal-master-info" :title="'Informasi '.$meta['label']" size="max-w-md">
        <div class="space-y-2 text-sm text-ink">
            <p>Gunakan <strong>+ Data</strong> untuk menambah referensi baru pada {{ $meta['label'] }}.</p>
            <p class="text-ink-muted">Data yang sudah dipakai surat lama tidak dihapus permanen. Gunakan tombol <strong>Nonaktifkan</strong> agar riwayat surat tetap utuh sementara pilihan tersebut disembunyikan dari input baru.</p>
        </div>
        <div class="mt-4 flex justify-end">
            <x-button type="button" variant="secondary" data-close-modal="modal-master-info">Tutup</x-button>
        </div>
    </x-modal>

    <x-modal id="modal-master-create" :title="'Tambah '.$meta['label']" :open="old('_modal') === 'modal-master-create' || ($errors->any() && old('_modal') === null)" size="max-w-lg">
        <form method="POST" action="{{ route('admin.master.store', ['jenis' => $jenis]) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal" value="modal-master-create">
            <div>
                <label for="kode" class="block text-xs font-semibold text-ink-muted">Kode</label>
                <input id="kode" name="kode" type="text" maxlength="40" value="{{ old('kode') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
            </div>
            <div>
                <label for="nama" class="block text-xs font-semibold text-ink-muted">Nama</label>
                <input id="nama" name="nama" type="text" maxlength="150" value="{{ old('nama') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
            </div>
            @if ($jenis === 'asal')
                <div>
                    <label for="kategori" class="block text-xs font-semibold text-ink-muted">Kategori</label>
                    <input id="kategori" name="kategori" type="text" maxlength="40" value="{{ old('kategori', 'eksternal') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
            @endif
            @if (in_array($jenis, ['disposisi', 'sifat', 'status'], true))
                <div>
                    <label for="urutan" class="block text-xs font-semibold text-ink-muted">Urutan</label>
                    <input id="urutan" name="urutan" type="number" min="0" value="{{ old('urutan', 0) }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
            @endif
            @if ($jenis === 'sifat')
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="rahasia" value="1" class="h-4 w-4">
                    <span>Rahasia</span>
                </label>
            @endif
            @if ($jenis === 'status')
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="bisa_dipilih_kirim" value="1" class="h-4 w-4">
                    <span>Tampil di dialog Kirim</span>
                </label>
            @endif
            <div class="flex justify-end gap-2 pt-2">
                <x-button type="button" variant="secondary" data-close-modal="modal-master-create">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan</x-button>
            </div>
        </form>
    </x-modal>

    @foreach ($items as $item)
        @php $editModalId = 'modal-master-edit-'.$item->id; @endphp
        <x-modal :id="$editModalId" :title="'Edit '.$meta['label']" :open="old('_modal') === $editModalId" size="max-w-lg">
            <form method="POST" action="{{ route('admin.master.update', ['jenis' => $jenis, 'id' => $item->id]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="{{ $editModalId }}">
                <div>
                    <label for="kode_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Kode</label>
                    <input id="kode_{{ $item->id }}" name="kode" type="text" maxlength="40" value="{{ old('_modal') === $editModalId ? old('kode', $item->kode) : $item->kode }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                </div>
                <div>
                    <label for="nama_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Nama</label>
                    <input id="nama_{{ $item->id }}" name="nama" type="text" maxlength="150" value="{{ old('_modal') === $editModalId ? old('nama', $item->nama) : $item->nama }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                </div>
                @if ($jenis === 'asal')
                    <div>
                        <label for="kategori_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Kategori</label>
                        <input id="kategori_{{ $item->id }}" name="kategori" type="text" maxlength="40" value="{{ old('_modal') === $editModalId ? old('kategori', $item->kategori ?? 'eksternal') : ($item->kategori ?? 'eksternal') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                @endif
                @if (in_array($jenis, ['disposisi', 'sifat', 'status'], true))
                    <div>
                        <label for="urutan_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Urutan</label>
                        <input id="urutan_{{ $item->id }}" name="urutan" type="number" min="0" value="{{ old('_modal') === $editModalId ? old('urutan', $item->urutan ?? 0) : ($item->urutan ?? 0) }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                @endif
                @if ($jenis === 'sifat')
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="rahasia" value="1" class="h-4 w-4" @checked($item->rahasia ?? false)>
                        <span>Rahasia</span>
                    </label>
                @endif
                @if ($jenis === 'status')
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="bisa_dipilih_kirim" value="1" class="h-4 w-4" @checked($item->bisa_dipilih_kirim ?? false)>
                        <span>Tampil di dialog Kirim</span>
                    </label>
                @endif
                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="{{ $editModalId }}">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-modal>
        <x-confirm-modal
            :id="'modal-master-toggle-'.$item->id"
            :title="($item->aktif ? 'Nonaktifkan ' : 'Aktifkan ').$meta['label']"
            :message="($item->aktif ? 'Nonaktifkan ' : 'Aktifkan ').$item->nama.'? Data riwayat lama tetap tersimpan dan tidak dihapus.'"
            :action="route('admin.master.toggle', ['jenis' => $jenis, 'id' => $item->id])"
            :confirm-label="$item->aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
        />
    @endforeach
</x-layout.app>
