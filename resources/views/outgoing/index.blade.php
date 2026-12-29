@php
    /** @var string $jenis */
    /** @var array<string, mixed> $registerConfig */
    /** @var array<string, array<string, mixed>> $allTypes */
    /** @var \Illuminate\Support\Collection<int, \App\Models\OutgoingLetter> $items */
    $label = (string) ($registerConfig['label'] ?? $jenis);
    $sopStatus = (string) ($registerConfig['sop_status'] ?? 'Menunggu konfirmasi SOP');
@endphp

<x-layout.app :title="$label.' - Register Surat Keluar'">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $label }}</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ $fakultas->nama ?? '' }} · Status SOP: {{ $sopStatus }}.
                </p>
            </div>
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

        <nav class="surface-card flex flex-wrap gap-2 rounded-2xl p-3" aria-label="Jenis register surat keluar">
            @foreach ($allTypes as $key => $meta)
                <a
                    href="{{ route('outgoing.index', ['jenis' => $key]) }}"
                    class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium no-underline transition {{ $key === $jenis ? 'nav-item-active border-l-4 border-primary text-ink' : 'text-ink-muted hover:bg-active-surface/60 hover:text-ink' }}"
                    @if ($key === $jenis) aria-current="page" @endif
                >
                    {{ $meta['label'] }}
                </a>
            @endforeach
        </nav>

        <details class="surface-card rounded-2xl p-5" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer list-none text-sm font-semibold text-ink">
                + Tambah {{ $label }} Baru (Alokasi Nomor Resmi Otomatis)
            </summary>
            <form method="POST" action="{{ route('outgoing.store', ['jenis' => $jenis]) }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="tanggal_keluar" class="block text-xs font-semibold text-ink-muted">Tanggal Keluar</label>
                        <input id="tanggal_keluar" name="tanggal_keluar" type="date" value="{{ old('tanggal_keluar', now('Asia/Jakarta')->toDateString()) }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="ruang_lingkup_bidang" class="block text-xs font-semibold text-ink-muted">Mode Seri Bidang</label>
                        <select id="ruang_lingkup_bidang" name="ruang_lingkup_bidang" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="ALL" @selected(old('ruang_lingkup_bidang') === 'ALL')>ALL (Gabungan)</option>
                            <option value="AF1" @selected(old('ruang_lingkup_bidang') === 'AF1')>AF1</option>
                            <option value="AF2" @selected(old('ruang_lingkup_bidang') === 'AF2')>AF2</option>
                        </select>
                    </div>
                    <div>
                        <label for="atas_permintaan" class="block text-xs font-semibold text-ink-muted">Atas Permintaan (opsional)</label>
                        <input id="atas_permintaan" name="atas_permintaan" type="text" value="{{ old('atas_permintaan') }}" maxlength="180" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="pengambil_nomor_pegawai_id" class="block text-xs font-semibold text-ink-muted">Pengambil Nomor</label>
                        <select id="pengambil_nomor_pegawai_id" name="pengambil_nomor_pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="">Otomatis (pegawai login)</option>
                            @foreach ($employees ?? [] as $emp)
                                <option value="{{ $emp->id }}" @selected((int) old('pengambil_nomor_pegawai_id') === $emp->id)>{{ $emp->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pembuat_naskah_pegawai_id" class="block text-xs font-semibold text-ink-muted">Pembuat Naskah (opsional)</label>
                        <select id="pembuat_naskah_pegawai_id" name="pembuat_naskah_pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="">Pilih pegawai</option>
                            @foreach ($employees ?? [] as $emp)
                                <option value="{{ $emp->id }}" @selected((int) old('pembuat_naskah_pegawai_id') === $emp->id)>{{ $emp->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="penandatangan_jabatan_id" class="block text-xs font-semibold text-ink-muted">Penandatangan (opsional)</label>
                        <select id="penandatangan_jabatan_id" name="penandatangan_jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="">Pilih jabatan</option>
                            @foreach ($positions ?? [] as $pos)
                                <option value="{{ $pos->id }}" @selected((int) old('penandatangan_jabatan_id') === $pos->id)>{{ $pos->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tentang" class="block text-xs font-semibold text-ink-muted">Tentang / Perihal</label>
                        <input id="tentang" name="tentang" type="text" value="{{ old('tentang') }}" maxlength="255" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="tujuan_teks" class="block text-xs font-semibold text-ink-muted">Tujuan Surat (opsional)</label>
                        <input id="tujuan_teks" name="tujuan_teks" type="text" value="{{ old('tujuan_teks') }}" maxlength="255" placeholder="Mis. Rektorat UNSRI / Instansi Tujuan" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                </div>
                <x-button type="submit" variant="primary">Simpan &amp; Terbitkan Nomor</x-button>
            </form>
        </details>

        <div class="surface-card overflow-x-auto rounded-2xl">
            @if ($items->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-ink">Belum ada data pada register {{ $label }}.</p>
                    <p class="mt-1 text-xs text-ink-muted">Gunakan tombol + Tambah di atas untuk mengalokasikan nomor surat resmi pertama.</p>
                </div>
            @else
                <table class="w-full min-w-[960px] border-collapse text-left text-sm">
                    <thead class="border-b border-border/70 bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Urut</th>
                            <th class="px-4 py-3">Nomor Surat</th>
                            <th class="px-4 py-3">Tentang</th>
                            <th class="px-4 py-3">Tgl. Keluar</th>
                            <th class="px-4 py-3">Pengambil No.</th>
                            <th class="px-4 py-3">Pembuat</th>
                            <th class="px-4 py-3">Permintaan</th>
                            <th class="px-4 py-3">Penandatangan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($items as $item)
                            <tr class="transition-colors duration-150 hover:bg-active-surface/35">
                                <td class="px-4 py-3 tabular-nums text-ink">{{ $item->nomor_urut ?? '-' }}</td>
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
                                <td class="px-4 py-3 text-right">
                                    <a
                                        href="{{ route('outgoing.show', ['outgoing' => $item->id]) }}"
                                        class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-ink no-underline"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-layout.app>
