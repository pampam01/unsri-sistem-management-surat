@php
    $bulanNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $typesConfig = config('outgoing_registers.types', []);
    $tahun = $summary['tahun'] ?? now('Asia/Jakarta')->format('Y');
    $masukPerBulan = $summary['masuk_per_bulan'] ?? array_fill(1, 12, 0);
    $keluarPerBulan = $summary['keluar_per_bulan'] ?? [];
@endphp

<x-layout.app title="Dashboard">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Ringkasan Persuratan</h1>
            <a href="{{ route('letters.tasks') }}" class="btn-gold inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-ink no-underline">
                Tugas Saya ({{ $summary['tugas_menunggu'] }})
            </a>
        </div>

        <section aria-label="Indikator utama" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="surface-card rounded-2xl p-5">
                <p class="text-sm font-semibold text-ink">Surat Masuk <span class="font-normal text-ink-muted">| {{ $tahun }}</span></p>
                <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $summary['masuk_tahun_ini'] }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ $summary['masuk_hari_ini'] }} Hari ini</p>
            </div>
            <div class="surface-card rounded-2xl p-5">
                <p class="text-sm font-semibold text-ink">Surat Keluar <span class="font-normal text-ink-muted">| {{ $tahun }}</span></p>
                <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $summary['keluar_tahun_ini'] }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ $summary['keluar_hari_ini'] }} Hari ini</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="min-w-0 space-y-6 lg:col-span-4">
                <section class="surface-card overflow-hidden rounded-2xl">
                    <div class="border-b border-border/70 px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Beban Tugas per Jabatan</h2>
                    </div>
                    @if (empty($summary['distribusi_jabatan']))
                        <p class="px-5 py-6 text-sm text-ink-muted">Tidak ada tugas terbuka saat ini.</p>
                    @else
                        <table class="w-full border-collapse text-left text-sm">
                            <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Jabatan</th>
                                    <th class="px-5 py-2.5 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/70">
                                @foreach ($summary['distribusi_jabatan'] as $row)
                                    <tr>
                                        <td class="px-5 py-2.5 text-ink">{{ $row['nama'] }}</td>
                                        <td class="px-5 py-2.5 text-right font-medium tabular-nums text-ink">{{ $row['jumlah'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>

                <section class="surface-card overflow-hidden rounded-2xl">
                    <div class="border-b border-border/70 px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Jumlah Surat per Status</h2>
                    </div>
                    @if (empty($summary['distribusi_status']))
                        <p class="px-5 py-6 text-sm text-ink-muted">Belum ada surat terdaftar pada fakultas ini.</p>
                    @else
                        <table class="w-full border-collapse text-left text-sm">
                            <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Status</th>
                                    <th class="px-5 py-2.5 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/70">
                                @foreach ($summary['distribusi_status'] as $row)
                                    <tr>
                                        <td class="px-5 py-2.5">
                                            <x-status-badge :status="$row['kode']" />
                                        </td>
                                        <td class="px-5 py-2.5 text-right font-medium tabular-nums text-ink">{{ $row['jumlah'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
            </div>

            <div class="min-w-0 space-y-6 lg:col-span-8">
                <section class="surface-card min-w-0 overflow-hidden rounded-2xl">
                    <div class="border-b border-border/70 px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Jumlah Surat Masuk Per Bulan</h2>
                    </div>
                    <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-5 py-2.5">Bulan</th>
                                <th class="px-5 py-2.5 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/70">
                            @foreach ($bulanNames as $m => $mLabel)
                                <tr>
                                    <td class="px-5 py-2 text-ink">{{ $mLabel }}</td>
                                    <td class="px-5 py-2 text-right tabular-nums text-ink">{{ $masukPerBulan[$m] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-border/80 bg-canvas/70 text-sm font-semibold text-ink">
                            <tr>
                                <td class="px-5 py-2.5">Jumlah</td>
                                <td class="px-5 py-2.5 text-right tabular-nums">{{ array_sum($masukPerBulan) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </section>

                <section class="surface-card min-w-0 overflow-hidden rounded-2xl">
                    <div class="border-b border-border/70 px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Jumlah Surat Keluar Per Bulan</h2>
                    </div>
                    @php
                        $colTotals = array_fill_keys(array_keys($typesConfig), 0);
                        $grandTotal = 0;
                    @endphp
                    <div class="overflow-x-auto">
                    <table class="min-w-max w-full border-collapse text-left text-xs">
                        <thead class="bg-canvas/70 font-semibold text-ink-muted">
                            <tr>
                                <th class="px-3 py-2.5">Bulan</th>
                                @foreach ($typesConfig as $meta)
                                    <th class="px-2.5 py-2.5 text-right">{{ $meta['kode_default'] }}</th>
                                @endforeach
                                <th class="px-3 py-2.5 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/70 text-sm">
                            @foreach ($bulanNames as $m => $mLabel)
                                @php $rowSum = 0; @endphp
                                <tr>
                                    <td class="px-3 py-2 text-ink">{{ $mLabel }}</td>
                                    @foreach ($typesConfig as $typeKey => $meta)
                                        @php
                                            $cnt = (int) ($keluarPerBulan[$m][$typeKey] ?? 0);
                                            $rowSum += $cnt;
                                            $colTotals[$typeKey] += $cnt;
                                        @endphp
                                        <td class="px-2.5 py-2 text-right tabular-nums text-ink-muted">{{ $cnt }}</td>
                                    @endforeach
                                    @php $grandTotal += $rowSum; @endphp
                                    <td class="px-3 py-2 text-right font-medium tabular-nums text-ink">{{ $rowSum }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-border/80 bg-canvas/70 text-sm font-semibold text-ink">
                            <tr>
                                <td class="px-3 py-2.5">Jumlah</td>
                                @foreach ($typesConfig as $typeKey => $meta)
                                    <td class="px-2.5 py-2.5 text-right tabular-nums">{{ $colTotals[$typeKey] }}</td>
                                @endforeach
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $grandTotal }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </section>
            </div>
        </div>

        <section class="surface-card min-w-0 overflow-hidden rounded-2xl">
            <div class="border-b border-border/70 px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Daftar Surat Masuk</h2>
            </div>
            @if (empty($summary['surat_terbaru']))
                <p class="px-5 py-8 text-sm text-ink-muted">Belum ada surat masuk terbaru.</p>
            @else
                <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-5 py-3">Nomor Arsip</th>
                            <th class="px-5 py-3">Perihal</th>
                            <th class="px-5 py-3">Terdaftar (WIB)</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($summary['surat_terbaru'] as $item)
                            <tr class="hover:bg-active-surface/35">
                                <td class="px-5 py-3 font-medium tabular-nums text-ink">{{ $item['nomor_arsip'] }}</td>
                                <td class="px-5 py-3 text-ink">
                                    <a href="{{ route('letters.show', ['surat' => $item['surat_id']]) }}" class="text-ink no-underline hover:underline">
                                        {{ $item['perihal'] }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $item['terdaftar_wib'] }}</td>
                                <td class="px-5 py-3">
                                    <x-status-badge :status="$item['status_kode']" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </section>
    </div>
</x-layout.app>
