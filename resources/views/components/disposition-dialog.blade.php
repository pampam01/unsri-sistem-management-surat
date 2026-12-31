@props([
    'transfer',
    'positions',
    'instructions',
    'statuses',
    'isPpid' => false,
    'canDraft' => false,
    'canInitial' => false,
    'canSign' => false,
])

@php
    $surat = $transfer->surat;
    $dialogId = 'dialog-kirim-'.$surat->id;
    $riwayat = $surat->perpindahan ?? collect();
    $reg = $surat->registrasi?->first();
    $dokByJenis = ($surat->dokumen ?? collect())->keyBy('jenis');
    $uploadBlocks = [
        [
            'jenis' => 'konsep',
            'judul' => 'Konsep Balasan (.docx)',
            'kolom' => 'Konseptor',
            'accept' => '.docx',
            'allowed' => (bool) $canDraft,
        ],
        [
            'jenis' => 'paraf',
            'judul' => 'Surat Sudah Diparaf (.pdf)',
            'kolom' => 'Paraf',
            'accept' => '.pdf',
            'allowed' => (bool) $canInitial,
        ],
        [
            'jenis' => 'final',
            'judul' => 'Surat Final Bertanda Tangan (.pdf)',
            'kolom' => 'Penandatangan',
            'accept' => '.pdf',
            'allowed' => (bool) $canSign,
        ],
    ];
@endphp

<div
    id="{{ $dialogId }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $dialogId }}-title"
    class="disposition-dialog fixed inset-0 z-50 hidden items-center justify-center bg-ink/35 p-3 backdrop-blur-[2px] sm:p-5"
>
    <div class="surface-card flex max-h-[92dvh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-panel">
        <div class="flex shrink-0 items-center justify-between gap-4 border-b border-border/70 px-5 py-4">
            <h2 id="{{ $dialogId }}-title" class="truncate text-lg font-semibold tracking-tight text-ink">
                Disposisi Surat
            </h2>
            <button
                type="button"
                data-close-dialog="{{ $dialogId }}"
                aria-label="Tutup dialog disposisi"
                class="btn-secondary inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-xl text-lg leading-none font-medium text-ink"
            >
                &times;
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5">
            <form method="POST" action="{{ route('letters.transfer', $surat) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="space-y-3 lg:col-span-8">
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-2.5 rounded-xl bg-canvas/70 p-4 text-xs ring-1 ring-ink/5 sm:grid-cols-2">
                            <div>
                                <dt class="font-medium text-ink-muted">No Arsip</dt>
                                <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $reg?->nomor_arsip ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Tanggal Jam Surat Diterima</dt>
                                <dd class="mt-0.5 tabular-nums text-ink">{{ $reg ? \App\Support\LetterTiming::formatWib($reg->terdaftar_pada) : '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Asal Surat</dt>
                                <dd class="mt-0.5 text-ink">{{ $surat->nama_pengirim ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Sifat Surat</dt>
                                <dd class="mt-0.5 text-ink">{{ $surat->sifat?->nama ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Tanggal Surat</dt>
                                <dd class="mt-0.5 tabular-nums text-ink">{{ $surat->tanggal_surat?->format('d/m/Y') ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Nomor Surat</dt>
                                <dd class="mt-0.5 text-ink">{{ $surat->nomor_asal ?? '-' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="font-medium text-ink-muted">Perihal</dt>
                                <dd class="mt-0.5 font-semibold text-ink">{{ $surat->perihal }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Klasifikasi</dt>
                                <dd class="mt-0.5 text-ink">{{ $surat->klasifikasi?->nama ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink-muted">Tujuan</dt>
                                <dd class="mt-0.5 text-ink">{{ $surat->tujuanAwal?->nama ?? '-' }}</dd>
                            </div>
                        </dl>

                        <div>
                            <label for="{{ $dialogId }}-recipient" class="block text-sm font-semibold text-ink">Teruskan Surat Ke</label>
                            <select
                                id="{{ $dialogId }}-recipient"
                                name="penerima_jabatan_id"
                                required
                                class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                            >
                                <option value="">Pilih jabatan tujuan</option>
                                @foreach ($positions as $pos)
                                    <option value="{{ $pos->id }}">
                                        {{ $pos->nama }}{{ $pos->unit ? ' — '.$pos->unit->kode : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <section aria-label="Riwayat perjalanan surat" class="lg:col-span-4">
                        <h3 class="text-sm font-semibold text-ink">Riwayat Perjalanan</h3>
                        @if ($riwayat->isEmpty())
                            <p class="mt-2 rounded-xl bg-canvas/60 px-3.5 py-3 text-xs text-ink-muted">Belum ada riwayat perjalanan tercatat.</p>
                        @else
                            <ol class="mt-2 max-h-80 space-y-2 overflow-y-auto pr-1">
                                @foreach ($riwayat as $step)
                                    <li class="rounded-xl border border-border/70 bg-canvas/60 px-3.5 py-2.5 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                            <span class="font-semibold text-ink">
                                                {{ $step->pengirimJabatan?->nama ?? 'Registrasi' }} &rarr; {{ $step->penerimaJabatan?->nama ?? '-' }}
                                            </span>
                                            <span class="tabular-nums text-ink-muted">
                                                {{ \App\Support\LetterTiming::formatWib($step->diterima_pada) }}
                                            </span>
                                        </div>
                                        @if ($step->instruksi && $step->instruksi->isNotEmpty())
                                            <p class="mt-1 font-medium text-ink">{{ $step->instruksi->pluck('nama')->implode(', ') }}</p>
                                        @endif
                                        @if ($step->catatan)
                                            <p class="mt-1 text-ink-muted">{{ $step->catatan }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </section>
                </div>

                @if (! $isPpid)
                    <fieldset>
                        <legend class="text-sm font-semibold text-ink">Isi Disposisi</legend>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($instructions as $ins)
                                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border border-border/80 bg-panel px-3 py-2 text-xs text-ink transition-colors hover:bg-active-surface/40">
                                    <input
                                        type="checkbox"
                                        name="instruksi_ids[]"
                                        value="{{ $ins->id }}"
                                        class="h-4 w-4 shrink-0 rounded border-border accent-focus"
                                    >
                                    <span>{{ $ins->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div>
                    <label for="{{ $dialogId }}-note" class="block text-sm font-semibold text-ink">Catatan</label>
                    <textarea
                        id="{{ $dialogId }}-note"
                        name="catatan"
                        rows="3"
                        placeholder="Tuliskan catatan atau arahan disposisi..."
                        class="field-control mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm text-ink"
                    ></textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-end">
                    <div>
                        <label for="{{ $dialogId }}-status" class="block text-sm font-semibold text-ink">Ubah Status Surat</label>
                        <select
                            id="{{ $dialogId }}-status"
                            name="status_kode"
                            required
                            class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                        >
                            @foreach ($statuses as $st)
                                <option value="{{ $st->kode }}" @selected($st->kode === 'forwarded')>{{ $st->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        <x-button type="button" variant="secondary" data-close-dialog="{{ $dialogId }}">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary">
                            Disposisi
                        </x-button>
                    </div>
                </div>
            </form>

            <div class="space-y-5 border-t border-border/70 pt-5">
                @foreach ($uploadBlocks as $blk)
                    @php
                        $docVersions = $dokByJenis->get($blk['jenis'])?->versi ?? collect();
                    @endphp
                    <section class="space-y-2.5">
                        <h3 class="text-sm font-semibold text-ink">{{ $blk['judul'] }}</h3>
                        @if ($blk['allowed'])
                            <form
                                method="POST"
                                action="{{ route('documents.store', ['surat' => $surat->id]) }}"
                                enctype="multipart/form-data"
                                class="flex flex-wrap items-center gap-2"
                            >
                                @csrf
                                <input type="hidden" name="jenis" value="{{ $blk['jenis'] }}">
                                <input
                                    type="file"
                                    name="berkas"
                                    accept="{{ $blk['accept'] }}"
                                    required
                                    class="field-control min-h-11 min-w-52 flex-1 rounded-xl px-2.5 py-1.5 text-sm text-ink file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-active-surface file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink"
                                >
                                <x-button type="submit" variant="secondary">Unggah</x-button>
                            </form>
                        @endif
                        <div class="overflow-x-auto rounded-xl border border-border/70">
                            <table class="min-w-full divide-y divide-border/70 text-left text-xs">
                                <thead class="bg-canvas/70 font-semibold text-ink-muted">
                                    <tr>
                                        <th class="px-3 py-2">{{ $blk['kolom'] }}</th>
                                        <th class="px-3 py-2">File</th>
                                        <th class="px-3 py-2">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border/60 bg-panel">
                                    @forelse ($docVersions as $ver)
                                        <tr>
                                            <td class="px-3 py-2 text-ink">{{ $ver->diunggahOleh?->name ?? '-' }}</td>
                                            <td class="px-3 py-2">
                                                <a href="{{ route('documents.download', ['versi' => $ver->id]) }}" class="font-medium text-ink underline">
                                                    {{ $ver->nama_asli }} (v{{ $ver->nomor_versi }})
                                                </a>
                                            </td>
                                            <td class="px-3 py-2 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($ver->diunggah_pada) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-3 py-2 text-ink-muted">Belum ada berkas.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</div>
