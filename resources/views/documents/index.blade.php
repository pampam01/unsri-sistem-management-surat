@php
    /** @var \App\Models\Letter $surat */
    /** @var \App\Models\Unit $fakultas */
    /** @var bool $canDraft */
    /** @var bool $canInitial */
    /** @var bool $canSign */
    $tahapLabel = match ($surat->tahap_balasan) {
        'konsep' => 'Konsep diunggah',
        'paraf' => 'Sudah diparaf',
        'perlu_paraf_ulang' => 'Perlu paraf ulang',
        'final' => 'Balasan final sah',
        default => 'Belum ada balasan',
    };
@endphp

<x-layout.app :title="'Dokumen - '.$surat->perihal">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Dokumen Surat</h1>
            <a href="{{ route('letters.incoming') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">
                Kembali
            </a>
        </div>

        <div class="flex flex-wrap gap-2">
            <x-button type="button" variant="primary" data-open-modal="modal-doc-upload">+ Unggah Berkas</x-button>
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

        <section class="surface-card overflow-x-auto rounded-2xl">
            <div class="border-b border-border/70 px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Riwayat Versi Dokumen</h2>
            </div>

            @php
                $allVersions = collect();
                foreach ($surat->dokumen as $dok) {
                    foreach ($dok->versi as $ver) {
                        $allVersions->push(['dokumen' => $dok, 'versi' => $ver]);
                    }
                }
            @endphp

            @if ($allVersions->isEmpty())
                <p class="px-5 py-8 text-sm text-ink-muted">Belum ada berkas yang diunggah untuk surat ini.</p>
            @else
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Jenis Berkas</th>
                            <th class="px-4 py-3">Versi</th>
                            <th class="px-4 py-3">Nama Berkas</th>
                            <th class="px-4 py-3">Ukuran</th>
                            <th class="px-4 py-3">Diunggah (WIB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($allVersions as $row)
                            @php
                                $dok = $row['dokumen'];
                                $ver = $row['versi'];
                                $jenisLabel = match ($dok->jenis) {
                                    'lampiran_awal' => 'Lampiran Surat',
                                    'konsep' => 'Konsep Balasan',
                                    'paraf' => 'Sudah Diparaf',
                                    'final' => 'Final Bertanda Tangan',
                                    default => $dok->jenis,
                                };
                            @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('documents.download', ['versi' => $ver->id]) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-ink underline">
                                        Unduh
                                    </a>
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $jenisLabel }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">v{{ $ver->nomor_versi }}</td>
                                <td class="px-4 py-3 text-ink">{{ $ver->nama_asli }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ number_format($ver->ukuran_byte / 1024, 1) }} KB</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($ver->diunggah_pada) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>

    @php
        $uploadOptions = [
            ['value' => 'lampiran_awal', 'label' => 'Lampiran Surat', 'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png', 'hint' => 'Format: PDF, DOC, DOCX, JPG, atau PNG (maks. 10 MB).'],
        ];
        if ($canDraft) {
            $uploadOptions[] = ['value' => 'konsep', 'label' => 'Konsep Balasan', 'accept' => '.docx', 'hint' => 'Format: Word .docx (maks. 10 MB).'];
        }
        if ($canInitial) {
            $uploadOptions[] = ['value' => 'paraf', 'label' => 'Surat Sudah Diparaf', 'accept' => '.pdf', 'hint' => 'Format: PDF (maks. 10 MB).'];
        }
        if ($canSign) {
            $uploadOptions[] = ['value' => 'final', 'label' => 'Surat Final Bertanda Tangan', 'accept' => '.pdf', 'hint' => 'Format: PDF (maks. 10 MB).'];
        }
    @endphp

    <x-modal id="modal-doc-upload" title="Unggah Berkas" :open="$errors->any()" size="max-w-lg">
        <form method="POST" action="{{ route('documents.store', ['surat' => $surat->id]) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if (count($uploadOptions) === 1)
                <div>
                    <span class="block text-xs font-semibold text-ink-muted">Jenis Berkas</span>
                    <p class="mt-1.5 rounded-xl bg-canvas/80 px-3.5 py-2.5 text-sm font-medium text-ink">Lampiran Surat</p>
                    <input type="hidden" name="jenis" value="lampiran_awal">
                </div>
            @else
                <div>
                    <label for="jenis" class="block text-xs font-semibold text-ink-muted">Jenis Berkas</label>
                    <select id="jenis" name="jenis" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        @foreach ($uploadOptions as $opt)
                            <option
                                value="{{ $opt['value'] }}"
                                data-accept="{{ $opt['accept'] }}"
                                data-hint="{{ $opt['hint'] }}"
                            >{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="judul" class="block text-xs font-semibold text-ink-muted">Keterangan (opsional)</label>
                <input id="judul" name="judul" type="text" maxlength="180" placeholder="Contoh: Undangan asli / Revisi 1" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
            </div>
            <div>
                <label for="berkas" class="block text-xs font-semibold text-ink-muted">Pilih Berkas</label>
                <input
                    id="berkas"
                    name="berkas"
                    type="file"
                    accept="{{ $uploadOptions[0]['accept'] }}"
                    class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-2.5 py-1.5 text-sm text-ink file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-active-surface file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink"
                    required
                >
                <p id="berkas-hint" class="mt-1.5 text-xs text-ink-muted">{{ $uploadOptions[0]['hint'] }}</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-button type="button" variant="secondary" data-close-modal="modal-doc-upload">Batal</x-button>
                <x-button type="submit" variant="primary">Unggah Berkas</x-button>
            </div>
        </form>
    </x-modal>

    @if (count($uploadOptions) > 1)
        <script>
            (function () {
                const select = document.getElementById('jenis');
                const fileInput = document.getElementById('berkas');
                const hint = document.getElementById('berkas-hint');
                if (!select || !fileInput || !hint) return;
                function syncFileMeta() {
                    const opt = select.options[select.selectedIndex];
                    if (!opt) return;
                    fileInput.setAttribute('accept', opt.getAttribute('data-accept') || '');
                    hint.textContent = opt.getAttribute('data-hint') || '';
                }
                select.addEventListener('change', syncFileMeta);
                syncFileMeta();
            })();
        </script>
    @endif
</x-layout.app>
