<x-layout.app title="Tugas Saya">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Tugas Saya</h1>
            <p class="mt-1 text-sm text-ink-muted">Daftar surat yang sedang dipegang oleh posisi aktif Anda.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('letters.tasks') }}" class="surface-card mb-5 flex flex-wrap items-end gap-3 rounded-2xl p-4 sm:p-5">
        <div class="min-w-[200px] flex-1">
            <label for="q" class="block text-xs font-semibold text-ink-muted">Cari perihal atau nomor asal</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
        </div>
        <div>
            <label for="limit" class="block text-xs font-semibold text-ink-muted">Baris</label>
            <select id="limit" name="limit" class="field-control mt-1.5 block min-h-11 rounded-xl px-3.5 py-2 text-sm text-ink">
                @foreach ([25, 50, 75, 100, 500] as $opt)
                    <option value="{{ $opt }}" @selected((int) request('limit', 25) === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
        <x-button type="submit" variant="primary">Terapkan</x-button>
    </form>

    @if ($items->isEmpty())
        <div class="surface-card rounded-2xl p-8 text-center text-sm text-ink-muted">
            Belum ada tugas aktif pada posisi ini. Surat yang baru dikirim ke posisi Anda akan muncul di sini.
        </div>
    @else
        <div class="surface-card overflow-x-auto rounded-2xl">
            <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5">Perihal</th>
                        <th class="px-5 py-3.5">Dari</th>
                        <th class="px-5 py-3.5">Diterima (WIB)</th>
                        <th class="px-5 py-3.5">Status Baca</th>
                        <th class="px-5 py-3.5">Umur Global</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60 bg-panel">
                    @foreach ($items as $item)
                        @php
                            $surat = $item->surat;
                            $unread = $item->dibaca_pertama_pada === null;
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-active-surface/35">
                            <td class="px-5 py-4 font-semibold text-ink">{{ $surat?->perihal }}</td>
                            <td class="px-5 py-4 text-ink-muted">{{ $item->pengirimJabatan?->nama ?? '-' }}</td>
                            <td class="px-5 py-4 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($item->diterima_pada) }}</td>
                            <td class="px-5 py-4 text-ink">{{ $unread ? 'Belum dibaca' : 'Sudah dibaca' }}</td>
                            <td class="px-5 py-4 tabular-nums text-ink-muted">{{ $surat ? \App\Support\LetterTiming::formatDurasi(\App\Support\LetterTiming::umurGlobalDetik($surat)) : '-' }}</td>
                            <td class="px-5 py-4">
                                <x-status-badge :status="$surat?->status?->kode ?? 'in_progress'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
</x-layout.app>
