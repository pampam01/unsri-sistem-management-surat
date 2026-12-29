<x-layout.app title="Surat Masuk">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Surat Masuk</h1>
            <p class="mt-1 text-sm text-ink-muted">Arsip surat masuk terdaftar pada fakultas yang Anda akses (waktu ditampilkan WIB).</p>
        </div>
        @if (auth()->user()?->jabatanAktif?->jenis_jabatan === 'ppid')
            <a href="{{ route('letters.create') }}" class="btn-gold inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-ink no-underline">
                + Registrasi Surat
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('letters.incoming') }}" class="surface-card mb-5 flex flex-wrap items-end gap-3 rounded-2xl p-4 sm:p-5">
        <div class="min-w-45 flex-1">
            <label for="q" class="block text-xs font-semibold text-ink-muted">Cari nomor arsip, asal, atau perihal</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
        </div>
        <div>
            <label for="dari_tanggal" class="block text-xs font-semibold text-ink-muted">Dari tanggal (WIB)</label>
            <input id="dari_tanggal" name="dari_tanggal" type="date" value="{{ request('dari_tanggal') }}" class="field-control mt-1.5 block min-h-11 rounded-xl px-3.5 py-2 text-sm text-ink">
        </div>
        <div>
            <label for="sampai_tanggal" class="block text-xs font-semibold text-ink-muted">Sampai tanggal (WIB)</label>
            <input id="sampai_tanggal" name="sampai_tanggal" type="date" value="{{ request('sampai_tanggal') }}" class="field-control mt-1.5 block min-h-11 rounded-xl px-3.5 py-2 text-sm text-ink">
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
            Tidak ada surat masuk yang cocok dengan filter saat ini. Ubah rentang tanggal atau kata kunci untuk menampilkan arsip lain.
        </div>
    @else
        <div class="surface-card overflow-x-auto rounded-2xl">
            <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5">Nomor Arsip</th>
                        <th class="px-5 py-3.5">Perihal</th>
                        <th class="px-5 py-3.5">Tgl. Surat</th>
                        <th class="px-5 py-3.5">Terdaftar (WIB)</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60 bg-panel">
                    @foreach ($items as $reg)
                        @php $surat = $reg->surat; @endphp
                        <tr class="transition-colors duration-150 hover:bg-active-surface/35">
                            <td class="px-5 py-4 font-semibold tabular-nums text-ink">{{ $reg->nomor_arsip }}</td>
                            <td class="px-5 py-4 text-ink">{{ $surat?->perihal }}</td>
                            <td class="px-5 py-4 tabular-nums text-ink-muted">{{ $surat?->tanggal_surat?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-4 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($reg->terdaftar_pada) }}</td>
                            <td class="px-5 py-4">
                                <x-status-badge :status="$surat?->status?->kode ?? 'in_progress'" />
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-2">
                                    <a
                                        href="{{ route('letters.show', ['surat' => $reg->surat_id]) }}"
                                        class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-ink no-underline"
                                    >
                                        Detail
                                    </a>
                                    <a
                                        href="{{ route('documents.index', ['surat' => $reg->surat_id]) }}"
                                        class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-ink no-underline"
                                    >
                                        Dokumen
                                    </a>
                                    <a
                                        href="{{ route('reports.disposition.print', ['surat' => $reg->surat_id]) }}"
                                        class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-ink no-underline"
                                    >
                                        Cetak
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
</x-layout.app>
