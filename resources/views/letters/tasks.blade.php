<x-layout.app title="Tugas Saya">
    <div class="space-y-5">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Tugas Saya</h1>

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

        <form method="GET" action="{{ route('letters.tasks') }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label for="limit" class="text-xs font-medium text-ink-muted">Baris</label>
                    <select id="limit" name="limit" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        @foreach ([5, 10, 15, 20, 25] as $opt)
                            <option value="{{ $opt }}" @selected((int) request('limit', 25) === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="urut" class="text-xs font-medium text-ink-muted">Urutan</label>
                    <select id="urut" name="urut" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        <option value="desc" @selected(request('urut', 'desc') === 'desc')>Terbaru</option>
                        <option value="asc" @selected(request('urut') === 'asc')>Terlama</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label for="q" class="sr-only">Cari perihal atau nomor asal</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Cari surat..." class="field-control min-h-10 w-56 rounded-xl px-3.5 py-1.5 text-sm text-ink">
                <x-button type="submit" variant="secondary">Cari</x-button>
            </div>
        </form>

        @if ($items->isEmpty())
            <div class="surface-card rounded-2xl p-8 text-center text-sm text-ink-muted">
                Belum ada tugas aktif pada posisi ini.
            </div>
        @else
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-max w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3.5">Aksi</th>
                            <th class="px-4 py-3.5">Umur Surat</th>
                            <th class="px-4 py-3.5">No Arsip</th>
                            <th class="px-4 py-3.5">Diterima</th>
                            <th class="px-4 py-3.5">Asal Surat</th>
                            <th class="px-4 py-3.5">Sifat Surat</th>
                            <th class="px-4 py-3.5">No Surat</th>
                            <th class="px-4 py-3.5">Perihal</th>
                            <th class="px-4 py-3.5">Tanggal Surat</th>
                            <th class="px-4 py-3.5">Klasifikasi</th>
                            <th class="px-4 py-3.5">Tujuan</th>
                            <th class="px-4 py-3.5">Posisi Surat</th>
                            <th class="px-4 py-3.5">Operator</th>
                            <th class="px-4 py-3.5">Status Surat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($items as $item)
                            @php
                                $surat = $item->surat;
                                $reg = $surat?->registrasi?->first();
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-active-surface/35">
                                <td class="px-4 py-3">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('letters.show', ['surat' => $surat->id]) }}" class="btn-secondary inline-flex min-h-10 items-center rounded-xl px-2.5 text-xs font-medium text-ink no-underline">Detail</a>
                                        <button
                                            type="button"
                                            data-preview-title="{{ 'Lihat Dokumen: '.($reg?->nomor_arsip ?? $surat->perihal) }}"
                                            data-preview-files="{{ json_encode(\App\Support\DocumentPreview::forLetter($surat)) }}"
                                            class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink"
                                        >Lihat</button>
                                        <button type="button" data-open-modal="modal-task-log-{{ $surat->id }}" class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink">Log</button>
                                        <a href="{{ route('reports.disposition.print', ['surat' => $surat->id]) }}" class="btn-secondary inline-flex min-h-10 items-center rounded-xl px-2.5 text-xs font-medium text-ink no-underline">Cetak</a>
                                        @if ($canTransfer ?? false)
                                            <button type="button" data-open-dialog="dialog-kirim-{{ $surat->id }}" class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink">Kirim</button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-xs">
                                    @if ($surat)
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center rounded-md border border-focus/50 bg-active-surface px-2 py-0.5 font-semibold text-ink">
                                                Global: {{ \App\Support\LetterTiming::formatDurasi(\App\Support\LetterTiming::umurGlobalDetik($surat)) }}
                                            </span>
                                            <span class="inline-flex items-center rounded-md border border-border bg-canvas px-2 py-0.5 text-ink-muted">
                                                Posisi: {{ \App\Support\LetterTiming::formatDurasi(\App\Support\LetterTiming::durasiPenangananDetik($item)) }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold tabular-nums text-ink">{{ $reg?->nomor_arsip ?? '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($item->diterima_pada) }}</td>
                                <td class="px-4 py-3 text-ink">{{ $surat?->nama_pengirim ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->sifat?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->nomor_asal ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">
                                    {{ $surat?->perihal ?? '-' }}
                                    @if ($item->dibaca_pertama_pada === null)
                                        <span class="ml-1.5 inline-flex items-center rounded-md border border-focus/40 bg-active-surface px-1.5 py-0.5 text-[11px] font-medium text-ink">Belum dibaca</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ $surat?->tanggal_surat?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->klasifikasi?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->tujuanAwal?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $item->penerimaJabatan?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->operator?->nama_lengkap ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <x-status-badge :status="$surat?->status?->kode ?? 'in_progress'" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $items->links() }}</div>

            @foreach ($items as $item)
                @php
                    $surat = $item->surat;
                    $riwayat = $surat?->perpindahan ?? collect();
                @endphp
                <x-modal :id="'modal-task-log-'.$surat->id" :title="'Riwayat Surat '.$surat->perihal" size="max-w-xl">
                    @if ($riwayat->isEmpty())
                        <p class="text-sm text-ink-muted">Belum ada riwayat perjalanan tercatat.</p>
                    @else
                        <ol class="space-y-2.5 text-sm">
                            @foreach ($riwayat as $t)
                                <li class="rounded-xl border border-border/70 bg-canvas/60 px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-ink">{{ $t->pengirimJabatan?->nama ?? 'Registrasi' }} &rarr; {{ $t->penerimaJabatan?->nama ?? '-' }}</span>
                                        <span class="tabular-nums text-xs text-ink-muted">{{ \App\Support\LetterTiming::formatWib($t->diterima_pada) }}</span>
                                    </div>
                                    @if ($t->instruksi && $t->instruksi->isNotEmpty())
                                        <p class="mt-1 text-xs text-ink">{{ $t->instruksi->pluck('nama')->implode(', ') }}</p>
                                    @endif
                                    @if ($t->catatan)
                                        <p class="mt-1 text-xs text-ink-muted">{{ $t->catatan }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-modal>

                @if ($canTransfer ?? false)
                    <x-disposition-dialog
                        :transfer="$item"
                        :positions="$positions"
                        :instructions="$instructions"
                        :statuses="$statuses"
                        :is-ppid="$isPpid ?? false"
                        :can-draft="$canDraft ?? false"
                        :can-initial="$canInitial ?? false"
                        :can-sign="$canSign ?? false"
                    />
                @endif
            @endforeach

            <x-document-preview-modal />

            <script>
                (function () {
                    let lastTrigger = null;

                    function openDialog(id, trigger) {
                        const el = document.getElementById(id);
                        if (!el) return;
                        lastTrigger = trigger || null;
                        el.classList.remove('hidden');
                        el.classList.add('flex');
                        const firstControl = el.querySelector('select, input:not([type="hidden"]), button');
                        if (firstControl) firstControl.focus();
                    }

                    function closeDialog(el) {
                        if (!el) return;
                        el.classList.add('hidden');
                        el.classList.remove('flex');
                        if (lastTrigger) {
                            lastTrigger.focus();
                            lastTrigger = null;
                        }
                    }

                    document.querySelectorAll('[data-open-dialog]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            openDialog(btn.getAttribute('data-open-dialog'), btn);
                        });
                    });

                    document.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            closeDialog(document.getElementById(btn.getAttribute('data-close-dialog')));
                        });
                    });

                    document.addEventListener('keydown', function (event) {
                        if (event.key !== 'Escape') return;
                        document.querySelectorAll('.disposition-dialog:not(.hidden)').forEach(closeDialog);
                    });
                })();
            </script>
        @endif
    </div>
</x-layout.app>
