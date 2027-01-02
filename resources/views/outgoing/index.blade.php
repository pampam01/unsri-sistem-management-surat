@php
    /** @var string $jenis */
    /** @var array<string, mixed> $registerConfig */
    /** @var array<string, array<string, mixed>> $allTypes */
    /** @var \Illuminate\Pagination\LengthAwarePaginator<int, \App\Models\OutgoingLetter> $items */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Employee> $employees */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Position> $positions */
    /** @var \Illuminate\Support\ViewErrorBag $errors */
    $label = (string) ($registerConfig['label'] ?? $jenis);
    $aksiPosisi = (string) ($registerConfig['aksi_posisi'] ?? 'end');
    $canTypeEdit = ! empty($registerConfig['can_edit_meta']);
    $canTypeCancel = ! empty($registerConfig['can_cancel']);
@endphp

<x-layout.app :title="$label.' - Register Surat Keluar'">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $label }}</h1>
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

        <div class="flex flex-wrap gap-2">
            <x-button type="button" variant="primary" data-open-modal="modal-outgoing-create">
                + Data
            </x-button>
        </div>

        <form method="GET" action="{{ route('outgoing.index', ['jenis' => $jenis]) }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label for="out_limit" class="text-xs font-medium text-ink-muted">Baris</label>
                    <select id="out_limit" name="limit" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        @foreach ([10, 25, 50, 100] as $opt)
                            <option value="{{ $opt }}" @selected((int) request('limit', 25) === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="out_urut" class="text-xs font-medium text-ink-muted">Urutan</label>
                    <select id="out_urut" name="urut" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        <option value="desc" @selected(request('urut', 'desc') === 'desc')>Terbaru</option>
                        <option value="asc" @selected(request('urut') === 'asc')>Terlama</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label for="out_q" class="sr-only">Cari nomor atau tentang</label>
                <input id="out_q" name="q" type="search" value="{{ request('q') }}" placeholder="Cari surat..." class="field-control min-h-10 w-56 rounded-xl px-3.5 py-1.5 text-sm text-ink">
                <x-button type="submit" variant="secondary">Cari</x-button>
            </div>
        </form>

        <div class="surface-card overflow-x-auto rounded-2xl">
            @if ($items->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-ink">Belum ada data pada register {{ $label }}.</p>
                </div>
            @else
                <table class="w-full min-w-240 border-collapse text-left text-sm">
                    <thead class="border-b border-border/70 bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            @if ($aksiPosisi === 'after_no')
                                <th class="px-4 py-3">Aksi</th>
                            @endif
                            <th class="px-4 py-3">Nomor Surat</th>
                            <th class="px-4 py-3">Tentang</th>
                            <th class="px-4 py-3">Tgl. Keluar</th>
                            <th class="px-4 py-3">Pengambil No.</th>
                            <th class="px-4 py-3">Pembuat</th>
                            <th class="px-4 py-3">Permintaan</th>
                            <th class="px-4 py-3">Penandatangan</th>
                            <th class="px-4 py-3">Status</th>
                            @if ($aksiPosisi !== 'after_no')
                                <th class="px-4 py-3">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($items as $item)
                            @php
                                /** @var \App\Models\OutgoingLetter $item */
                                $rowCanCancel = $canTypeCancel && $item->dibatalkan_pada === null;
                                $rowCanEdit = $canTypeEdit && $item->dibatalkan_pada === null;
                                $actionsCell = function () use ($item, $rowCanCancel, $rowCanEdit): string {
                                    $html = '<div class="inline-flex flex-wrap items-center gap-1.5">';
                                    if ($rowCanCancel) {
                                        $html .= '<button type="button" data-open-modal="modal-out-cancel-'.$item->id.'" class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink">Batal</button>';
                                    }
                                    $html .= '<a href="'.e(route('outgoing.show', ['outgoing' => $item->id])).'" class="btn-secondary inline-flex min-h-10 items-center rounded-xl px-2.5 text-xs font-medium text-ink no-underline">Detail</a>';
                                    $previewFiles = e(json_encode(\App\Support\DocumentPreview::forOutgoing($item)));
                                    $previewTitle = e('Lihat Dokumen: '.($item->nomor_surat ?? $item->tentang));
                                    $html .= '<button type="button" data-preview-title="'.$previewTitle.'" data-preview-files="'.$previewFiles.'" class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink">Lihat</button>';
                                    if ($rowCanEdit) {
                                        $html .= '<button type="button" data-open-modal="modal-out-edit-'.$item->id.'" class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink">Edit</button>';
                                    }
                                    $html .= '</div>';

                                    return $html;
                                };
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-active-surface/35">
                                <td class="px-4 py-3 tabular-nums text-ink">{{ $item->nomor_urut ?? '-' }}</td>
                                @if ($aksiPosisi === 'after_no')
                                    <td class="px-4 py-3">{!! $actionsCell() !!}</td>
                                @endif
                                <td class="px-4 py-3 font-medium text-ink">{{ $item->nomor_surat ?? 'Belum bernomor' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $item->tentang }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ $item->tanggal_keluar?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $item->pengambilNomor?->nama_lengkap ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $item->pembuatNaskah?->nama_lengkap ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $item->atas_permintaan ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $item->penandatangan?->nama ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($item->dibatalkan_pada !== null)
                                        <span class="inline-flex items-center rounded-md border border-dashed border-focus bg-panel px-2 py-0.5 text-xs font-medium text-ink">
                                            Dibatalkan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-ink bg-active-surface px-2 py-0.5 text-xs font-medium text-ink">
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                @if ($aksiPosisi !== 'after_no')
                                    <td class="px-4 py-3">{!! $actionsCell() !!}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        @if ($items->isNotEmpty())
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </div>

    <x-modal id="modal-outgoing-create" :title="'Tambah '.$label" :open="old('_modal') === 'modal-outgoing-create' || ($errors->any() && old('_modal') === null)" size="max-w-2xl">
        <form method="POST" action="{{ route('outgoing.store', ['jenis' => $jenis]) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal" value="modal-outgoing-create">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_keluar" class="block text-xs font-semibold text-ink-muted">Tanggal Keluar</label>
                    <input id="tanggal_keluar" name="tanggal_keluar" type="date" value="{{ old('tanggal_keluar', now('Asia/Jakarta')->toDateString()) }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                </div>
                <div>
                    <label for="ruang_lingkup_bidang" class="block text-xs font-semibold text-ink-muted">Seri Penomoran</label>
                    <select id="ruang_lingkup_bidang" name="ruang_lingkup_bidang" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        <option value="ALL" @selected(old('ruang_lingkup_bidang') === 'ALL')>Umum (Gabungan)</option>
                        <option value="AF1" @selected(old('ruang_lingkup_bidang') === 'AF1')>AF1</option>
                        <option value="AF2" @selected(old('ruang_lingkup_bidang') === 'AF2')>AF2</option>
                    </select>
                </div>
                <div>
                    <label for="pengambil_nomor_pegawai_id" class="block text-xs font-semibold text-ink-muted">Pengambil Nomor</label>
                    <select id="pengambil_nomor_pegawai_id" name="pengambil_nomor_pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        <option value="">Otomatis (pegawai login)</option>
                        @foreach ($employees as $empRow)
                            @php /** @var \App\Models\Employee $emp */ $emp = $empRow; @endphp
                            <option value="{{ $emp->id }}" @selected((int) old('pengambil_nomor_pegawai_id') === $emp->id)>{{ $emp->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pembuat_naskah_pegawai_id" class="block text-xs font-semibold text-ink-muted">Pembuat Naskah (opsional)</label>
                    <select id="pembuat_naskah_pegawai_id" name="pembuat_naskah_pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        <option value="">Pilih pegawai</option>
                        @foreach ($employees as $empRow)
                            @php /** @var \App\Models\Employee $emp */ $emp = $empRow; @endphp
                            <option value="{{ $emp->id }}" @selected((int) old('pembuat_naskah_pegawai_id') === $emp->id)>{{ $emp->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="atas_permintaan" class="block text-xs font-semibold text-ink-muted">Atas Permintaan (opsional)</label>
                    <input id="atas_permintaan" name="atas_permintaan" type="text" value="{{ old('atas_permintaan') }}" maxlength="180" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
                <div>
                    <label for="penandatangan_jabatan_id" class="block text-xs font-semibold text-ink-muted">Penandatangan (opsional)</label>
                    <select id="penandatangan_jabatan_id" name="penandatangan_jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        <option value="">Pilih jabatan</option>
                        @foreach ($positions as $posRow)
                            @php /** @var \App\Models\Position $pos */ $pos = $posRow; @endphp
                            <option value="{{ $pos->id }}" @selected((int) old('penandatangan_jabatan_id') === $pos->id)>{{ $pos->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="tentang" class="block text-xs font-semibold text-ink-muted">Tentang / Perihal</label>
                <input id="tentang" name="tentang" type="text" value="{{ old('tentang') }}" maxlength="255" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
            </div>
            <div>
                <label for="tujuan_teks" class="block text-xs font-semibold text-ink-muted">Tujuan Surat (opsional)</label>
                <input id="tujuan_teks" name="tujuan_teks" type="text" value="{{ old('tujuan_teks') }}" maxlength="255" placeholder="Mis. Rektorat UNSRI / Instansi Tujuan" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
            </div>
            <div>
                <label for="berkas" class="block text-xs font-semibold text-ink-muted">Upload Surat (opsional, PDF/DOC/DOCX/JPG/PNG maks. 10 MB)</label>
                <input id="berkas" name="berkas" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-2.5 py-1.5 text-sm text-ink file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-active-surface file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-button type="button" variant="secondary" data-close-modal="modal-outgoing-create">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan &amp; Terbitkan Nomor</x-button>
            </div>
        </form>
    </x-modal>

    @foreach ($items as $row)
        @php
            /** @var \App\Models\OutgoingLetter $item */
            $item = $row;
        @endphp
        @if ($canTypeEdit && $item->dibatalkan_pada === null)
            @php $editId = 'modal-out-edit-'.$item->id; @endphp
            <x-modal :id="$editId" :title="'Edit '.$item->nomor_surat" :open="old('_modal') === $editId">
                <form method="POST" action="{{ route('outgoing.update-meta', ['outgoing' => $item->id]) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $editId }}">
                    <div>
                        <label for="edit_tgl_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Tanggal Keluar</label>
                        <input id="edit_tgl_{{ $item->id }}" name="tanggal_keluar" type="date" value="{{ old('_modal') === $editId ? old('tanggal_keluar', $item->tanggal_keluar?->format('Y-m-d')) : $item->tanggal_keluar?->format('Y-m-d') }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="edit_tentang_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Tentang</label>
                        <input id="edit_tentang_{{ $item->id }}" name="tentang" type="text" value="{{ old('_modal') === $editId ? old('tentang', $item->tentang) : $item->tentang }}" maxlength="255" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="edit_req_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Atas Permintaan</label>
                            <input id="edit_req_{{ $item->id }}" name="atas_permintaan" type="text" value="{{ old('_modal') === $editId ? old('atas_permintaan', $item->atas_permintaan) : $item->atas_permintaan }}" maxlength="180" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                        </div>
                        <div>
                            <label for="edit_tuj_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Tujuan</label>
                            <input id="edit_tuj_{{ $item->id }}" name="tujuan_teks" type="text" value="{{ old('_modal') === $editId ? old('tujuan_teks', $item->tujuan_teks) : $item->tujuan_teks }}" maxlength="255" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                        </div>
                    </div>
                    <div>
                        <label for="edit_alasan_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Alasan Perubahan</label>
                        <input id="edit_alasan_{{ $item->id }}" name="alasan" type="text" placeholder="Contoh: Perbaikan ejaan perihal" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="{{ $editId }}">Batal</x-button>
                        <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                    </div>
                </form>
            </x-modal>
        @endif

        @if ($canTypeCancel && $item->dibatalkan_pada === null)
            @php $cancelId = 'modal-out-cancel-'.$item->id; @endphp
            <x-modal :id="$cancelId" :title="'Batalkan '.$item->nomor_surat" :open="old('_modal') === $cancelId">
                <form method="POST" action="{{ route('outgoing.cancel', ['outgoing' => $item->id]) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $cancelId }}">
                    <p class="text-xs text-ink-muted">Nomor yang sudah terbit tetap tersimpan sebagai arsip batal dan tidak dipakai ulang.</p>
                    <div>
                        <label for="batal_alasan_{{ $item->id }}" class="block text-xs font-semibold text-ink-muted">Alasan Pembatalan</label>
                        <textarea id="batal_alasan_{{ $item->id }}" name="alasan_batal" rows="3" class="field-control mt-1 block w-full rounded-xl px-3 py-2 text-sm text-ink" required></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="{{ $cancelId }}">Batal</x-button>
                        <x-button type="submit" variant="primary">Batalkan Nomor</x-button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach

    <x-document-preview-modal />
</x-layout.app>
