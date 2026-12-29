@php
    /** @var \App\Models\OutgoingLetter $outgoing */
    /** @var array<string, mixed> $configMeta */
    /** @var bool $canEditMeta */
    /** @var bool $canCancel */
    $label = (string) ($configMeta['label'] ?? $outgoing->jenis_register);
    $sopStatus = (string) ($configMeta['sop_status'] ?? 'Menunggu konfirmasi SOP');
@endphp

<x-layout.app :title="$label.' - '.($outgoing->nomor_surat ?? 'Detail')">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $outgoing->nomor_surat ?? 'Belum bernomor' }}</h1>
                <p class="mt-1 text-sm text-ink-muted">{{ $label }} · {{ $outgoing->fakultas?->nama ?? '-' }} · SOP: {{ $sopStatus }}</p>
            </div>
            <a href="{{ route('outgoing.index', ['jenis' => $outgoing->jenis_register]) }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">
                Kembali ke Register
            </a>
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

        <section class="surface-card rounded-2xl p-5">
            <h2 class="mb-4 text-sm font-semibold text-ink">Rincian Surat Keluar</h2>
            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Nomor Surat Resmi (terkunci)</dt>
                    <dd class="mt-0.5 font-semibold text-ink">{{ $outgoing->nomor_surat ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Tanggal Keluar</dt>
                    <dd class="mt-0.5 tabular-nums text-ink">{{ $outgoing->tanggal_keluar?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Status</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $outgoing->dibatalkan_pada !== null ? 'Dibatalkan' : 'Aktif' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-ink-muted">Tentang</dt>
                    <dd class="mt-0.5 text-ink">{{ $outgoing->tentang }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Tujuan</dt>
                    <dd class="mt-0.5 text-ink">{{ $outgoing->tujuan_teks ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Pengambil Nomor</dt>
                    <dd class="mt-0.5 text-ink">{{ $outgoing->pengambilNomor?->nama_lengkap ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Pembuat Naskah</dt>
                    <dd class="mt-0.5 text-ink">{{ $outgoing->pembuatNaskah?->nama_lengkap ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Atas Permintaan</dt>
                    <dd class="mt-0.5 text-ink">{{ $outgoing->atas_permintaan ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Penandatangan</dt>
                    <dd class="mt-0.5 text-ink">{{ $outgoing->penandatangan?->nama ?? '-' }}</dd>
                </div>
                @if ($outgoing->versiFinal !== null)
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Berkas Final</dt>
                        <dd class="mt-0.5">
                            <a href="{{ route('documents.download', ['versi' => $outgoing->versiFinal->id]) }}" class="font-medium text-ink underline">
                                Unduh {{ $outgoing->versiFinal->nama_asli }} (v{{ $outgoing->versiFinal->nomor_versi }})
                            </a>
                        </dd>
                    </div>
                @endif
                @if ($outgoing->dibatalkan_pada !== null)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-ink-muted">Alasan Pembatalan</dt>
                        <dd class="mt-0.5 text-ink">{{ $outgoing->alasan_batal }} ({{ \App\Support\LetterTiming::formatWib($outgoing->dibatalkan_pada) }})</dd>
                    </div>
                @endif
            </dl>
        </section>

        @if ($canEditMeta || $canCancel)
            <div class="surface-card flex flex-wrap items-center justify-between gap-3 rounded-2xl p-5">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Aksi Surat Keluar</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Perubahan metadata dan pembatalan dilakukan melalui jendela dialog agar tampilan tetap rapi.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($canEditMeta)
                        <x-button type="button" variant="secondary" data-open-modal="modal-outgoing-edit">Ubah Metadata</x-button>
                    @endif
                    @if ($canCancel)
                        <x-button type="button" variant="secondary" data-open-modal="modal-outgoing-cancel">Batalkan Nomor</x-button>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @if ($canEditMeta)
        <x-modal id="modal-outgoing-edit" title="Ubah Metadata (Nomor Tetap Terkunci)" :open="old('_modal') === 'modal-outgoing-edit' || ($errors->any() && ! $errors->has('alasan_batal'))">
            <form method="POST" action="{{ route('outgoing.update-meta', ['outgoing' => $outgoing->id]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="modal-outgoing-edit">
                <div>
                    <label for="edit_tanggal" class="block text-xs font-semibold text-ink-muted">Tanggal Keluar</label>
                    <input id="edit_tanggal" name="tanggal_keluar" type="date" value="{{ old('tanggal_keluar', $outgoing->tanggal_keluar?->format('Y-m-d')) }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                </div>
                <div>
                    <label for="edit_tentang" class="block text-xs font-semibold text-ink-muted">Tentang</label>
                    <input id="edit_tentang" name="tentang" type="text" value="{{ old('tentang', $outgoing->tentang) }}" maxlength="255" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="edit_permintaan" class="block text-xs font-semibold text-ink-muted">Atas Permintaan</label>
                        <input id="edit_permintaan" name="atas_permintaan" type="text" value="{{ old('atas_permintaan', $outgoing->atas_permintaan) }}" maxlength="180" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="edit_tujuan" class="block text-xs font-semibold text-ink-muted">Tujuan</label>
                        <input id="edit_tujuan" name="tujuan_teks" type="text" value="{{ old('tujuan_teks', $outgoing->tujuan_teks) }}" maxlength="255" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                    </div>
                </div>
                <div>
                    <label for="edit_alasan" class="block text-xs font-semibold text-ink-muted">Alasan Perubahan (wajib)</label>
                    <input id="edit_alasan" name="alasan" type="text" value="{{ old('alasan') }}" placeholder="Contoh: Perbaikan ejaan perihal" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                </div>
                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-outgoing-edit">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($canCancel)
        <x-modal id="modal-outgoing-cancel" title="Batalkan Surat Keluar" :open="old('_modal') === 'modal-outgoing-cancel' || $errors->has('alasan_batal')">
            <form method="POST" action="{{ route('outgoing.cancel', ['outgoing' => $outgoing->id]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="modal-outgoing-cancel">
                <p class="text-xs text-ink-muted">Nomor yang sudah terbit tetap tersimpan sebagai arsip batal dan tidak akan dipakai ulang.</p>
                <div>
                    <label for="alasan_batal" class="block text-xs font-semibold text-ink-muted">Alasan Pembatalan (wajib)</label>
                    <textarea id="alasan_batal" name="alasan_batal" rows="3" class="field-control mt-1 block w-full rounded-xl px-3 py-2 text-sm text-ink" required>{{ old('alasan_batal') }}</textarea>
                </div>
                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-outgoing-cancel">Batal</x-button>
                    <x-button type="submit" variant="primary">Batalkan Nomor</x-button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layout.app>
