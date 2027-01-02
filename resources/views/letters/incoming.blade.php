@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $items */
    /** @var \Illuminate\Support\ViewErrorBag $errors */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Position> $positions */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Position> $facultyPositions */
    /** @var \Illuminate\Support\Collection<int, \App\Models\DispositionInstruction> $instructions */
    /** @var \Illuminate\Support\Collection<int, \App\Models\LetterStatus> $statuses */
    /** @var \Illuminate\Support\Collection<int, \App\Models\LetterStatus> $sendStatuses */
    /** @var \Illuminate\Support\Collection<int, \App\Models\LetterProperty> $properties */
    /** @var \Illuminate\Support\Collection<int, \App\Models\LetterClassification> $classifications */
    /** @var int|null $activePositionId */
    /** @var bool $canTransfer */
    /** @var bool $isPpid */
    /** @var bool $canDraft */
    /** @var bool $canInitial */
    /** @var bool $canSign */
    $activePositionId = $activePositionId ?? null;
    $canTransfer = (bool) ($canTransfer ?? false);
    $isPpid = (bool) ($isPpid ?? false);
    $isPpidUser = auth()->user()?->jabatanAktif?->jenis_jabatan === 'ppid';
    $canDraft = (bool) ($canDraft ?? false);
    $canInitial = (bool) ($canInitial ?? false);
    $canSign = (bool) ($canSign ?? false);
@endphp

<x-layout.app title="Surat Masuk">
    <div class="space-y-5">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Surat Masuk</h1>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-focus/30 bg-active-surface px-4 py-3 text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-focus bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            @if ($isPpidUser)
                <x-button type="button" variant="primary" data-open-modal="modal-incoming-create">
                    + Data
                </x-button>
            @endif
            <x-button type="button" variant="secondary" data-open-modal="modal-incoming-print">
                Cetak
            </x-button>
            <x-button type="button" variant="secondary" data-open-modal="modal-incoming-settings">
                Pengaturan
            </x-button>
        </div>

        <form method="GET" action="{{ route('letters.incoming') }}" class="flex flex-wrap items-center justify-between gap-3">
            <input type="hidden" name="dari_tanggal" value="{{ request('dari_tanggal') }}">
            <input type="hidden" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}">
            <input type="hidden" name="status_kode" value="{{ request('status_kode') }}">
            <input type="hidden" name="posisi_jabatan_id" value="{{ request('posisi_jabatan_id') }}">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label for="limit_inline" class="text-xs font-medium text-ink-muted">Baris</label>
                    <select id="limit_inline" name="limit" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        @foreach ([5, 10, 15, 20, 25] as $opt)
                            <option value="{{ $opt }}" @selected((int) request('limit', 25) === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="urut_inline" class="text-xs font-medium text-ink-muted">Urutan</label>
                    <select id="urut_inline" name="urut" onchange="this.form.submit()" class="field-control min-h-10 rounded-xl px-3 py-1.5 text-sm text-ink">
                        <option value="desc" @selected(request('urut', 'desc') === 'desc')>Terbaru</option>
                        <option value="asc" @selected(request('urut') === 'asc')>Terlama</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label for="q" class="sr-only">Cari nomor arsip, asal, atau perihal</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Cari surat..." class="field-control min-h-10 w-56 rounded-xl px-3.5 py-1.5 text-sm text-ink">
                <x-button type="submit" variant="secondary">Cari</x-button>
            </div>
        </form>

        @if ($items->isEmpty())
            <div class="surface-card rounded-2xl p-8 text-center text-sm text-ink-muted">
                Tidak ada surat masuk yang cocok dengan filter saat ini.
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
                        @foreach ($items as $reg)
                            @php
                                /** @var \App\Models\FacultyRegistration $reg */
                                /** @var \App\Models\Letter|null $surat */
                                $surat = $reg->surat;
                                /** @var \App\Models\LetterTransfer|null $openTransfer */
                                $openTransfer = $surat?->perpindahan?->firstWhere('keluar_pada', null);
                                $canSend = $canTransfer
                                    && $openTransfer !== null
                                    && $surat?->selesai_pada === null
                                    && (int) $openTransfer->penerima_jabatan_id === (int) ($activePositionId ?? 0);
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-active-surface/35">
                                <td class="px-4 py-3">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('letters.show', ['surat' => $reg->surat_id]) }}" class="btn-secondary inline-flex min-h-10 items-center rounded-xl px-2.5 text-xs font-medium text-ink no-underline">Detail</a>
                                        <button
                                            type="button"
                                            data-preview-title="{{ 'Lihat Dokumen: '.$reg->nomor_arsip }}"
                                            data-preview-files="{{ json_encode(\App\Support\DocumentPreview::forLetter($surat)) }}"
                                            class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink"
                                        >Lihat</button>
                                        <button type="button" data-open-modal="modal-log-{{ $reg->surat_id }}" class="btn-secondary inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-xs font-medium text-ink">Log</button>
                                        <a href="{{ route('reports.disposition.print', ['surat' => $reg->surat_id]) }}" class="btn-secondary inline-flex min-h-10 items-center rounded-xl px-2.5 text-xs font-medium text-ink no-underline">Cetak</a>
                                        @if ($canSend)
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
                                            @if ($openTransfer !== null)
                                                <span class="inline-flex items-center rounded-md border border-border bg-canvas px-2 py-0.5 text-ink-muted">
                                                    Posisi: {{ \App\Support\LetterTiming::formatDurasi(\App\Support\LetterTiming::durasiPenangananDetik($openTransfer)) }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold tabular-nums text-ink">{{ $reg->nomor_arsip }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($reg->terdaftar_pada) }}</td>
                                <td class="px-4 py-3 text-ink">{{ $surat?->nama_pengirim ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->sifat?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->nomor_asal ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $surat?->perihal ?? '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ $surat?->tanggal_surat?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->klasifikasi?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $surat?->tujuanAwal?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $openTransfer?->penerimaJabatan?->nama ?? ($surat?->selesai_pada ? 'Selesai' : '-') }}</td>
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
        @endif
    </div>

    <x-modal id="modal-incoming-settings" title="Pengaturan Filter Surat Masuk" size="max-w-lg">
        <form method="GET" action="{{ route('letters.incoming') }}" class="space-y-4">
            <input type="hidden" name="q" value="{{ request('q') }}">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="set_dari" class="block text-xs font-semibold text-ink-muted">Tanggal Awal (WIB)</label>
                    <input id="set_dari" name="dari_tanggal" type="date" value="{{ request('dari_tanggal') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
                <div>
                    <label for="set_sampai" class="block text-xs font-semibold text-ink-muted">Tanggal Akhir (WIB)</label>
                    <input id="set_sampai" name="sampai_tanggal" type="date" value="{{ request('sampai_tanggal') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
            </div>
            <div>
                <label for="set_status" class="block text-xs font-semibold text-ink-muted">Status Surat</label>
                <select id="set_status" name="status_kode" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    <option value="">Semua status</option>
                    @foreach ($statuses ?? [] as $st)
                        <option value="{{ $st->kode }}" @selected(request('status_kode') === $st->kode)>{{ $st->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="set_posisi" class="block text-xs font-semibold text-ink-muted">Posisi Surat</label>
                <select id="set_posisi" name="posisi_jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    <option value="">Semua posisi</option>
                    @foreach ($facultyPositions ?? [] as $pos)
                        <option value="{{ $pos->id }}" @selected((string) request('posisi_jabatan_id') === (string) $pos->id)>{{ $pos->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="set_limit" class="block text-xs font-semibold text-ink-muted">Jumlah Baris</label>
                <select id="set_limit" name="limit" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    @foreach ([25, 50, 75, 100, 500] as $opt)
                        <option value="{{ $opt }}" @selected((int) request('limit', 25) === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-button type="button" variant="secondary" data-close-modal="modal-incoming-settings">Batal</x-button>
                <x-button type="submit" variant="primary">Terapkan</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-incoming-print" title="Cetak Rekapitulasi Surat" size="max-w-md">
        <form method="GET" action="{{ route('reports.recap') }}" class="space-y-4">
            <div>
                <label for="print_bulan" class="block text-xs font-semibold text-ink-muted">Periode Bulan (WIB)</label>
                <input id="print_bulan" name="bulan" type="month" value="{{ now('Asia/Jakarta')->format('Y-m') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-button type="button" variant="secondary" data-close-modal="modal-incoming-print">Batal</x-button>
                <x-button type="submit" variant="primary">Cetak</x-button>
            </div>
        </form>
    </x-modal>

    @if ($isPpidUser)
        <x-modal id="modal-incoming-create" title="Tambah Surat Masuk" :open="$errors->any() && old('_modal') === 'modal-incoming-create'" size="max-w-3xl">
            <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="modal-incoming-create">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="in_kategori" class="block text-xs font-semibold text-ink-muted">Kategori Pengirim</label>
                        <select id="in_kategori" name="kategori_pengirim" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                            <option value="eksternal">Eksternal</option>
                            <option value="internal_fakultas">Internal Fakultas</option>
                            <option value="internal_prodi">Internal Prodi</option>
                        </select>
                    </div>
                    <div>
                        <label for="in_pengirim" class="block text-xs font-semibold text-ink-muted">Nama Pengirim</label>
                        <input id="in_pengirim" name="nama_pengirim" type="text" value="{{ old('nama_pengirim') }}" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="in_instansi" class="block text-xs font-semibold text-ink-muted">Instansi Pengirim (opsional)</label>
                        <input id="in_instansi" name="instansi_pengirim" type="text" value="{{ old('instansi_pengirim') }}" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="in_nomor" class="block text-xs font-semibold text-ink-muted">Nomor Surat (opsional)</label>
                        <input id="in_nomor" name="nomor_asal" type="text" value="{{ old('nomor_asal') }}" maxlength="100" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="in_tanggal" class="block text-xs font-semibold text-ink-muted">Tanggal di Atas Surat</label>
                        <input id="in_tanggal" name="tanggal_surat" type="date" value="{{ old('tanggal_surat') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="in_sifat" class="block text-xs font-semibold text-ink-muted">Sifat Surat</label>
                        <select id="in_sifat" name="sifat_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                            @foreach ($properties ?? [] as $prop)
                                <option value="{{ $prop->id }}">{{ $prop->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="in_klasifikasi" class="block text-xs font-semibold text-ink-muted">Klasifikasi (opsional)</label>
                        <select id="in_klasifikasi" name="klasifikasi_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="">Pilih klasifikasi</option>
                            @foreach ($classifications ?? [] as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->kode }} - {{ $cls->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="in_tujuan" class="block text-xs font-semibold text-ink-muted">Tujuan Surat</label>
                        <select id="in_tujuan" name="tujuan_jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($facultyPositions ?? [] as $pos)
                                <option value="{{ $pos->id }}" @selected((int) $activePositionId === (int) $pos->id)>{{ $pos->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="in_perihal" class="block text-xs font-semibold text-ink-muted">Perihal</label>
                    <input id="in_perihal" name="perihal" type="text" value="{{ old('perihal') }}" maxlength="255" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                </div>
                <div>
                    <label for="in_lampiran" class="block text-xs font-semibold text-ink-muted">Unggah Surat (opsional)</label>
                    <input id="in_lampiran" name="lampiran" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-2.5 py-1.5 text-sm text-ink file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-active-surface file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink">
                </div>
                <label class="inline-flex min-h-10 items-center gap-2.5 text-sm text-ink">
                    <input type="checkbox" name="butuh_balasan" value="1" class="h-4 w-4">
                    <span>Surat memerlukan balasan resmi</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-incoming-create">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @foreach ($items as $reg)
        @php
            /** @var \App\Models\FacultyRegistration $reg */
            /** @var \App\Models\Letter|null $surat */
            $surat = $reg->surat;
            $riwayat = $surat?->perpindahan ?? collect();
            /** @var \App\Models\LetterTransfer|null $openTransfer */
            $openTransfer = $riwayat->firstWhere('keluar_pada', null);
            $canSend = $canTransfer
                && $openTransfer !== null
                && $surat?->selesai_pada === null
                && (int) $openTransfer->penerima_jabatan_id === (int) ($activePositionId ?? 0);
        @endphp
        <x-modal :id="'modal-log-'.$reg->surat_id" :title="'Riwayat Surat '.$reg->nomor_arsip" size="max-w-xl">
            @if ($riwayat->isEmpty())
                <p class="text-sm text-ink-muted">Belum ada riwayat perjalanan setelah registrasi.</p>
            @else
                <ol class="space-y-2.5 text-sm">
                    @foreach ($riwayat as $t)
                        <li class="rounded-xl border border-border/70 bg-canvas/60 px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-ink">{{ $t->pengirimJabatan?->nama ?? 'Registrasi' }} &rarr; {{ $t->penerimaJabatan?->nama ?? '-' }}</span>
                                <span class="tabular-nums text-xs text-ink-muted">{{ \App\Support\LetterTiming::formatWib($t->diterima_pada) }}</span>
                            </div>
                            @if ($t->instruksi->isNotEmpty())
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

        @if ($canSend)
            @php
                // Reuse the already eager-loaded Letter graph so the drawer causes zero N+1 queries.
                $openTransfer->setRelation('surat', $surat);
            @endphp
            <x-disposition-dialog
                :transfer="$openTransfer"
                :positions="$positions ?? collect()"
                :instructions="$instructions ?? collect()"
                :statuses="$sendStatuses ?? collect()"
                :is-ppid="$isPpid"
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
                const first = el.querySelector('select, input:not([type="hidden"]), button');
                if (first) first.focus();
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
                btn.addEventListener('click', function () { openDialog(btn.getAttribute('data-open-dialog'), btn); });
            });
            document.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
                btn.addEventListener('click', function () { closeDialog(document.getElementById(btn.getAttribute('data-close-dialog'))); });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                document.querySelectorAll('.disposition-dialog:not(.hidden)').forEach(closeDialog);
            });
        })();
    </script>
</x-layout.app>
