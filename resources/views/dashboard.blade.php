<x-layout.app title="Ringkasan">
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">Ringkasan Persuratan</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    Statistik terisolasi sesuai fakultas dan jabatan aktif ({{ $summary['periode_label'] }}).
                </p>
            </div>
            <a href="{{ route('letters.tasks') }}" class="btn-gold inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-ink no-underline">
                Buka Tugas Saya
            </a>
        </div>

        <section aria-label="Indikator utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="surface-card p-4">
                <p class="text-xs font-medium text-ink-muted">Tugas Menunggu</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $summary['tugas_menunggu'] }}</p>
            </div>
            <div class="surface-card p-4">
                <p class="text-xs font-medium text-ink-muted">Masuk Hari Ini</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $summary['masuk_hari_ini'] }}</p>
            </div>
            <div class="surface-card p-4">
                <p class="text-xs font-medium text-ink-muted">Masuk Tahun Ini</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $summary['masuk_tahun_ini'] }}</p>
            </div>
            <div class="surface-card p-4">
                <p class="text-xs font-medium text-ink-muted">Keluar Hari Ini</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $summary['keluar_hari_ini'] }}</p>
            </div>
            <div class="surface-card p-4">
                <p class="text-xs font-medium text-ink-muted">Keluar Tahun Ini</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $summary['keluar_tahun_ini'] }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="surface-card overflow-hidden">
                <div class="border-b border-border/70 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Distribusi Status Surat Masuk</h2>
                </div>
                @if (empty($summary['distribusi_status']))
                    <p class="px-5 py-8 text-sm text-ink-muted">Belum ada surat terdaftar pada fakultas ini.</p>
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

            <section class="surface-card overflow-hidden">
                <div class="border-b border-border/70 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Beban Tugas Aktif per Jabatan</h2>
                </div>
                @if (empty($summary['distribusi_jabatan']))
                    <p class="px-5 py-8 text-sm text-ink-muted">Tidak ada tugas terbuka saat ini.</p>
                @else
                    <table class="w-full border-collapse text-left text-sm">
                        <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-5 py-2.5">Jabatan</th>
                                <th class="px-5 py-2.5 text-right">Aktif</th>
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
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="surface-card overflow-hidden">
                <div class="border-b border-border/70 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Rekap Surat Keluar Bulan Ini</h2>
                </div>
                @if (empty($summary['rekap_keluar_bulanan']))
                    <p class="px-5 py-8 text-sm text-ink-muted">Belum ada surat keluar diterbitkan bulan ini.</p>
                @else
                    <table class="w-full border-collapse text-left text-sm">
                        <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-5 py-2.5">Jenis Register</th>
                                <th class="px-5 py-2.5 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/70">
                            @foreach ($summary['rekap_keluar_bulanan'] as $row)
                                <tr>
                                    <td class="px-5 py-2.5 text-ink">{{ $row['label'] }}</td>
                                    <td class="px-5 py-2.5 text-right font-medium tabular-nums text-ink">{{ $row['jumlah'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section class="surface-card overflow-hidden">
                <div class="border-b border-border/70 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Surat Masuk Terbaru</h2>
                </div>
                @if (empty($summary['surat_terbaru']))
                    <p class="px-5 py-8 text-sm text-ink-muted">Belum ada surat masuk terbaru.</p>
                @else
                    <ul class="divide-y divide-border/70">
                        @foreach ($summary['surat_terbaru'] as $item)
                            <li class="px-5 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">{{ $item['perihal'] }}</p>
                                        <p class="mt-0.5 text-xs text-ink-muted">{{ $item['nomor_arsip'] }} · {{ $item['terdaftar_wib'] }}</p>
                                    </div>
                                    <x-status-badge :status="$item['status_kode']" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layout.app>
