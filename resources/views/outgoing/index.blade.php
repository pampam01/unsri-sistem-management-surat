@php
    $label = (string) ($registerConfig['label'] ?? $jenis);
    $canEditMeta = (bool) ($registerConfig['can_edit_meta'] ?? false);
    $canCancel = (bool) ($registerConfig['can_cancel'] ?? false);
    $sopStatus = (string) ($registerConfig['sop_status'] ?? 'Menunggu konfirmasi SOP');
@endphp

<x-layout.app :title="$label.' - Register Surat Keluar'">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink-900">{{ $label }}</h1>
                <p class="mt-1 text-sm text-ink-700">
                    Register surat keluar fakultas aktif. Status SOP: {{ $sopStatus }}.
                </p>
            </div>
        </div>

        <nav class="surface-card flex flex-wrap gap-2 p-3" aria-label="Jenis register surat keluar">
            @foreach ($allTypes as $key => $meta)
                <a
                    href="{{ route('outgoing.index', ['jenis' => $key]) }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm font-medium transition {{ $key === $jenis ? 'nav-item-active text-ink-900' : 'text-ink-700 hover:bg-surface-100' }}"
                    @if ($key === $jenis) aria-current="page" @endif
                >
                    {{ $meta['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="surface-card overflow-x-auto">
            @if ($items->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-ink-900">Belum ada data pada register {{ $label }}.</p>
                    <p class="mt-1 text-xs text-ink-700">Entri baru akan muncul setelah nomor surat resmi dialokasikan atau didaftarkan.</p>
                </div>
            @else
                <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                    <thead class="border-b border-line-200 bg-surface-100 text-xs font-semibold text-ink-700">
                        <tr>
                            <th class="px-4 py-3">Urut</th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nomor Surat</th>
                            <th class="px-4 py-3">Tanggal Keluar</th>
                            <th class="px-4 py-3">Tentang</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @foreach ($items as $item)
                            <tr class="hover:bg-surface-100/60">
                                <td class="px-4 py-3 text-ink-900">{{ $item->nomor_urut ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-700">{{ $item->kode ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink-900">{{ $item->nomor_surat ?? 'Belum bernomor' }}</td>
                                <td class="px-4 py-3 text-ink-700">{{ $item->tanggal_keluar?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-ink-900">{{ $item->tentang }}</td>
                                <td class="px-4 py-3">
                                    @if ($item->dibatalkan_pada !== null)
                                        <span class="inline-flex items-center rounded-md border border-dashed border-danger-700 bg-surface-0 px-2 py-0.5 text-xs font-medium text-danger-700">
                                            Dibatalkan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-success-700 bg-surface-0 px-2 py-0.5 text-xs font-medium text-success-700">
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2 text-xs">
                                        <span class="text-ink-700">Lihat</span>
                                        @if ($canEditMeta && $item->dibatalkan_pada === null)
                                            <span class="text-ink-900 font-medium">Ubah Meta</span>
                                        @endif
                                        @if ($canCancel && $item->dibatalkan_pada === null)
                                            <span class="text-danger-700 font-medium">Batalkan</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-layout.app>
