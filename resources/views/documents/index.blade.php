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
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">Dokumen Surat</h1>
                <p class="mt-1 text-sm text-ink-muted">{{ $surat->perihal }} · {{ $fakultas->nama }} · Tahap balasan: <strong class="text-ink">{{ $tahapLabel }}</strong></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button type="button" variant="primary" data-open-modal="modal-doc-upload">+ Unggah Berkas</x-button>
                <a href="{{ route('letters.incoming') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">
                    Kembali
                </a>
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
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Versi</th>
                            <th class="px-4 py-3">Nama Berkas</th>
                            <th class="px-4 py-3">Ukuran</th>
                            <th class="px-4 py-3">SHA-256</th>
                            <th class="px-4 py-3">Diunggah (WIB)</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($allVersions as $row)
                            @php
                                $dok = $row['dokumen'];
                                $ver = $row['versi'];
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $dok->jenis }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">v{{ $ver->nomor_versi }}</td>
                                <td class="px-4 py-3 text-ink">{{ $ver->nama_asli }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ number_format($ver->ukuran_byte / 1024, 1) }} KB</td>
                                <td class="px-4 py-3 font-mono text-xs text-ink-muted">{{ substr($ver->sha256, 0, 12) }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($ver->diunggah_pada) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('documents.download', ['versi' => $ver->id]) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-ink underline">
                                        Unduh
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>

    <x-modal id="modal-doc-upload" title="Unggah Berkas Baru" :open="$errors->any()" size="max-w-lg">
        <form method="POST" action="{{ route('documents.store', ['surat' => $surat->id]) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <p class="text-xs text-ink-muted">
                Berkas disimpan privat di luar direktori publik (maks. 10 MB). Format: Lampiran (PDF/DOC/DOCX/JPG/PNG), Konsep (DOCX), Paraf &amp; Final (PDF).
            </p>
            <div>
                <label for="jenis" class="block text-xs font-semibold text-ink-muted">Tahap / Jenis Berkas</label>
                <select id="jenis" name="jenis" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    <option value="lampiran_awal">Lampiran Surat</option>
                    <option value="konsep">Konsep Balasan (DOCX){{ $canDraft ? '' : ' - butuh izin reply.draft' }}</option>
                    <option value="paraf">Paraf Balasan (PDF){{ $canInitial ? '' : ' - butuh izin reply.initial' }}</option>
                    <option value="final">Balasan Final / TTD (PDF){{ $canSign ? '' : ' - butuh izin letter.sign' }}</option>
                </select>
            </div>
            <div>
                <label for="judul" class="block text-xs font-semibold text-ink-muted">Judul (opsional)</label>
                <input id="judul" name="judul" type="text" maxlength="180" placeholder="Mis. Lampiran Permohonan" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
            </div>
            <div>
                <label for="berkas" class="block text-xs font-semibold text-ink-muted">Pilih Berkas</label>
                <input id="berkas" name="berkas" type="file" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-button type="button" variant="secondary" data-close-modal="modal-doc-upload">Batal</x-button>
                <x-button type="submit" variant="primary">Unggah Berkas</x-button>
            </div>
        </form>
    </x-modal>
</x-layout.app>
