<x-layout.app title="Rekap Bulanan">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">Rekap Bulanan Surat Masuk</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ $fakultas->nama }} · Periode {{ $range['label'] }} (batas tanggal WIB).
                </p>
            </div>
            <a
                href="{{ route('reports.recap.csv', ['bulan' => $range['bulan'], 'status_kode' => $filters['status_kode'] ?? null, 'jabatan_id' => $filters['jabatan_id'] ?? null]) }}"
                class="btn-gold inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-ink no-underline"
            >
                Ekspor CSV
            </a>
        </div>

        <form method="GET" action="{{ route('reports.recap') }}" class="surface-card grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <div>
                <label for="bulan" class="block text-xs font-medium text-ink-muted">Bulan (WIB)</label>
                <input
                    id="bulan"
                    name="bulan"
                    type="month"
                    value="{{ $range['bulan'] }}"
                    class="field-control mt-1 w-full"
                >
            </div>
            <div>
                <label for="status_kode" class="block text-xs font-medium text-ink-muted">Status</label>
                <select id="status_kode" name="status_kode" class="field-control mt-1 w-full">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->kode }}" @selected(($filters['status_kode'] ?? '') === $st->kode)>
                            {{ $st->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="jabatan_id" class="block text-xs font-medium text-ink-muted">Jabatan Tujuan</label>
                <select id="jabatan_id" name="jabatan_id" class="field-control mt-1 w-full">
                    <option value="">Semua jabatan</option>
                    @foreach ($positions as $pos)
                        <option value="{{ $pos->id }}" @selected((string) ($filters['jabatan_id'] ?? '') === (string) $pos->id)>
                            {{ $pos->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="limit" class="block text-xs font-medium text-ink-muted">Baris</label>
                <select id="limit" name="limit" class="field-control mt-1 w-full">
                    @foreach ([25, 50, 75, 100, 500] as $opt)
                        <option value="{{ $opt }}" @selected($limit === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-button type="submit" class="w-full">Terapkan</x-button>
            </div>
        </form>

        <div class="surface-card overflow-x-auto">
            @if ($items->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-ink">Tidak ada surat terdaftar pada periode {{ $range['label'] }}.</p>
                    <p class="mt-1 text-xs text-ink-muted">Ubah bulan atau filter status untuk melihat data lainnya.</p>
                </div>
            @else
                <table class="w-full min-w-195 border-collapse text-left text-sm">
                    <thead class="border-b border-border/70 bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Nomor Arsip</th>
                            <th class="px-4 py-3">Perihal</th>
                            <th class="px-4 py-3">Terdaftar (WIB)</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/70">
                        @foreach ($items as $reg)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $reg->nomor_arsip }}</td>
                                <td class="px-4 py-3 text-ink">{{ $reg->surat?->perihal ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ \App\Support\LetterTiming::formatWib($reg->terdaftar_pada) }}</td>
                                <td class="px-4 py-3">
                                    <x-status-badge :status="$reg->surat?->status?->kode ?? 'in_progress'" />
                                </td>
                                <td class="px-4 py-3">
                                    <a
                                        href="{{ route('reports.disposition.print', ['surat' => $reg->surat_id]) }}"
                                        class="inline-flex min-h-11 items-center text-sm font-medium text-ink underline"
                                    >
                                        Cetak Disposisi
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="border-t border-border/70 px-4 py-3">
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layout.app>
