@props([
    'transfer',
    'positions',
    'instructions',
    'statuses',
])

@php
    $surat = $transfer->surat;
    $dialogId = 'dialog-kirim-'.$surat->id;
    $riwayat = $surat->perpindahan ?? collect();
@endphp

<div
    id="{{ $dialogId }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $dialogId }}-title"
    class="disposition-dialog fixed inset-0 z-50 hidden items-stretch justify-end bg-ink/35 backdrop-blur-[2px]"
>
    <div class="surface-card flex h-dvh w-full max-w-xl flex-col overflow-hidden bg-panel sm:rounded-l-2xl">
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-border/70 px-5 py-4">
            <div class="min-w-0">
                <h2 id="{{ $dialogId }}-title" class="truncate text-lg font-semibold tracking-tight text-ink">
                    Kirim &amp; Disposisi
                </h2>
                <p class="mt-0.5 truncate text-sm text-ink-muted">{{ $surat->perihal }}</p>
            </div>
            <button
                type="button"
                data-close-dialog="{{ $dialogId }}"
                aria-label="Tutup dialog kirim"
                class="btn-secondary inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-xl px-3 text-sm font-medium"
            >
                Batal
            </button>
        </div>

        <form
            method="POST"
            action="{{ route('letters.transfer', $surat) }}"
            class="flex min-h-0 flex-1 flex-col"
        >
            @csrf
            <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 pb-10">
                <div class="rounded-xl bg-canvas/80 px-4 py-3 text-xs text-ink-muted ring-1 ring-ink/5">
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        <span>Nomor asal: <strong class="text-ink">{{ $surat->nomor_asal ?? '-' }}</strong></span>
                        <span>Tgl. surat: <strong class="tabular-nums text-ink">{{ $surat->tanggal_surat?->format('d/m/Y') ?? '-' }}</strong></span>
                        <span>Umur global: <strong class="tabular-nums text-ink">{{ \App\Support\LetterTiming::formatDurasi(\App\Support\LetterTiming::umurGlobalDetik($surat)) }}</strong></span>
                    </div>
                </div>

                <div>
                    <label for="{{ $dialogId }}-recipient" class="block text-sm font-semibold text-ink">Penerima utama</label>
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

                <div>
                    <label for="{{ $dialogId }}-status" class="block text-sm font-semibold text-ink">Ubah status</label>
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

                <fieldset>
                    <legend class="text-sm font-semibold text-ink">Instruksi disposisi (boleh pilih lebih dari satu)</legend>
                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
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

                <div>
                    <label class="block text-sm font-semibold text-ink">Tembusan (opsional, baca saja)</label>
                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ($positions as $pos)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border border-border/70 bg-canvas/50 px-3 py-2 text-xs text-ink hover:bg-active-surface/35">
                                <input
                                    type="checkbox"
                                    name="tembusan_jabatan_ids[]"
                                    value="{{ $pos->id }}"
                                    class="h-4 w-4 shrink-0 rounded border-border accent-focus"
                                >
                                <span>{{ $pos->nama }}{{ $pos->unit ? ' ('.$pos->unit->kode.')' : '' }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <section aria-label="Riwayat perjalanan surat" class="border-t border-border/70 pt-4">
                    <h3 class="text-sm font-semibold text-ink">Riwayat perjalanan</h3>
                    @if ($riwayat->isEmpty())
                        <p class="mt-2 text-xs text-ink-muted">Belum ada riwayat perjalanan tercatat.</p>
                    @else
                        <ol class="mt-2 space-y-2 pb-4">
                            @foreach ($riwayat as $step)
                                <li class="rounded-xl border border-border/70 bg-canvas/60 px-3.5 py-2.5 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-ink">
                                            {{ $step->pengirimJabatan?->nama ?? 'Registrasi' }} → {{ $step->penerimaJabatan?->nama ?? '-' }}
                                        </span>
                                        <span class="tabular-nums text-ink-muted">
                                            {{ \App\Support\LetterTiming::formatWib($step->diterima_pada) }}
                                        </span>
                                    </div>
                                    @if ($step->catatan)
                                        <p class="mt-1 text-ink-muted">{{ $step->catatan }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            <div class="flex shrink-0 items-center justify-end gap-3 border-t border-border/70 bg-panel px-5 py-3.5">
                <x-button type="button" variant="secondary" data-close-dialog="{{ $dialogId }}">
                    Batal
                </x-button>
                <x-button type="submit" variant="primary">
                    Disposisi &amp; Kirim
                </x-button>
            </div>
        </form>
    </div>
</div>
