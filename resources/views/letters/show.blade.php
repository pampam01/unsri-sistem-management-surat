@php
    /** @var \App\Models\Letter $surat */
    /** @var \App\Models\Unit $fakultas */
    /** @var \App\Models\FacultyRegistration|null $registrasi */
    $registrasi = $registrasi ?? null;
    $tahapLabel = match ($surat->tahap_balasan) {
        'konsep' => 'Konsep diunggah',
        'paraf' => 'Sudah diparaf',
        'perlu_paraf_ulang' => 'Perlu paraf ulang',
        'final' => 'Balasan final sah',
        default => 'Belum ada balasan',
    };
@endphp

<x-layout.app :title="'Detail - '.$surat->perihal">
    @if (session('qr_token_once'))
        @php
            $qrPrintUrl = route('tracking.token', ['token' => session('qr_token_once')]);
        @endphp
        <div id="qr-receipt-card" aria-hidden="true">
            <div style="display:flex;align-items:center;justify-content:center;gap:10px;border-bottom:1.5px solid #20252D;padding-bottom:12px;margin-bottom:16px;">
                <img src="{{ asset('images/logo-unsri.png') }}" alt="Logo Universitas Sriwijaya" width="40" height="40" style="width:40px;height:40px;object-fit:contain;">
                <div style="text-align:left;">
                    <div style="font-size:14px;font-weight:700;color:#20252D;">E-SURAT UNSRI</div>
                    <div style="font-size:11px;color:#515B68;">Bukti Pelacakan QR · {{ $fakultas->nama }}</div>
                </div>
            </div>
            <div style="font-size:16px;font-weight:700;color:#20252D;">{{ $registrasi?->nomor_arsip ?? '-' }}</div>
            <div style="font-size:12px;color:#20252D;margin-top:4px;">{{ $surat->perihal }}</div>
            <div style="font-size:11px;color:#515B68;margin-top:2px;">Terdaftar: {{ $registrasi ? \App\Support\LetterTiming::formatWib($registrasi->terdaftar_pada) : '-' }}</div>
            <div style="display:inline-flex;padding:12px;margin:16px auto;border:1px solid #D9DEE5;border-radius:12px;background:#fff;">
                {!! \App\Support\QrSvg::render($qrPrintUrl, 220) !!}
            </div>
            <div style="font-size:11px;color:#20252D;font-weight:600;">Pindai QR Code untuk melacak status surat</div>
            <div style="font-size:10px;color:#515B68;margin-top:6px;word-break:break-all;">{{ $qrPrintUrl }}</div>
        </div>
    @endif

    <div class="no-qr-print space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="min-w-0 text-2xl font-semibold tracking-tight text-ink">{{ $surat->perihal }}</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('documents.index', ['surat' => $surat->id]) }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">Dokumen</a>
                @if ($registrasi !== null)
                    <a href="{{ route('reports.disposition.print', ['surat' => $surat->id]) }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">Cetak Disposisi</a>
                @endif
                <a href="{{ route('letters.incoming') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">Kembali</a>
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

        @if (session('qr_token_once'))
            @php
                $qrUrl = route('tracking.token', ['token' => session('qr_token_once')]);
            @endphp
            <div role="status" class="surface-card rounded-2xl border-l-4 border-primary p-5 text-sm text-ink">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div class="inline-flex shrink-0 flex-col items-center rounded-2xl border border-border bg-panel p-3">
                        {!! \App\Support\QrSvg::render($qrUrl, 180) !!}
                        <span class="mt-2 text-xs font-medium text-ink-muted">Pindai untuk lacak</span>
                    </div>
                    <div class="min-w-0 space-y-2">
                        <p class="font-semibold">Bukti QR Code Pelacakan</p>
                        <p class="text-xs text-ink-muted">Simpan atau cetak kode QR ini sekarang. Setelah halaman dimuat ulang, kode QR ini tidak dapat ditampilkan kembali.</p>
                        <p class="break-all">
                            <a href="{{ $qrUrl }}" class="font-medium text-ink underline">{{ $qrUrl }}</a>
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button
                                type="button"
                                id="btn-download-qr-png"
                                data-filename="qr-{{ \Illuminate\Support\Str::slug($registrasi?->nomor_arsip ?? 'surat-'.$surat->id) }}.png"
                                class="btn-gold inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-ink"
                            >
                                Simpan QR (PNG)
                            </button>
                            <button
                                type="button"
                                onclick="document.body.classList.add('print-qr-only'); window.print();"
                                class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink"
                            >
                                Cetak
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    const dlBtn = document.getElementById('btn-download-qr-png');
                    if (dlBtn) {
                        dlBtn.addEventListener('click', function () {
                            const svg = document.querySelector('#qr-receipt-card svg');
                            if (!svg) return;
                            const clone = svg.cloneNode(true);
                            clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
                            clone.setAttribute('width', '448');
                            clone.setAttribute('height', '448');

                            const svgString = new XMLSerializer().serializeToString(clone);
                            const blob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
                            const url = URL.createObjectURL(blob);
                            const img = new Image();

                            img.onload = function () {
                                // Fixed 512x512 square PNG with white quiet-zone padding for reliable scanning.
                                const canvas = document.createElement('canvas');
                                canvas.width = 512;
                                canvas.height = 512;
                                const ctx = canvas.getContext('2d');
                                ctx.fillStyle = '#FFFFFF';
                                ctx.fillRect(0, 0, 512, 512);
                                ctx.drawImage(img, 32, 32, 448, 448);
                                URL.revokeObjectURL(url);

                                canvas.toBlob(function (pngBlob) {
                                    if (!pngBlob) return;
                                    const link = document.createElement('a');
                                    link.href = URL.createObjectURL(pngBlob);
                                    link.download = dlBtn.getAttribute('data-filename') || 'qr-surat.png';
                                    document.body.appendChild(link);
                                    link.click();
                                    link.remove();
                                    setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
                                }, 'image/png');
                            };

                            img.src = url;
                        });
                    }

                    window.addEventListener('afterprint', function () {
                        document.body.classList.remove('print-qr-only');
                    });
                })();
            </script>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-focus bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="surface-card rounded-2xl p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-ink">Informasi Surat</h2>
                <div class="flex items-center gap-2">
                    <x-status-badge :status="$surat->status?->kode ?? 'in_progress'" />
                    @if ($isPpid)
                        <form method="POST" action="{{ route('letters.rotate-qr', ['surat' => $surat->id]) }}">
                            @csrf
                            <x-button type="submit" variant="secondary">Terbitkan Ulang QR</x-button>
                        </form>
                    @endif
                </div>
            </div>
            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Nomor Arsip</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $registrasi?->nomor_arsip ?? 'Belum terdaftar' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Fakultas / Versi</dt>
                    <dd class="mt-0.5 text-ink">{{ $fakultas->nama }} · v{{ $surat->versi }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Pengirim</dt>
                    <dd class="mt-0.5 text-ink">{{ $surat->nama_pengirim }}@if ($surat->instansi_pengirim) ({{ $surat->instansi_pengirim }}) @endif</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Nomor Surat Asal</dt>
                    <dd class="mt-0.5 text-ink">{{ $surat->nomor_asal ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Tanggal di Atas Surat</dt>
                    <dd class="mt-0.5 tabular-nums text-ink">{{ $surat->tanggal_surat?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Diajukan (WIB)</dt>
                    <dd class="mt-0.5 tabular-nums text-ink">{{ \App\Support\LetterTiming::formatWib($surat->diajukan_pada) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Terdaftar (WIB)</dt>
                    <dd class="mt-0.5 tabular-nums text-ink">{{ $registrasi ? \App\Support\LetterTiming::formatWib($registrasi->terdaftar_pada) : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Umur Global</dt>
                    <dd class="mt-0.5 tabular-nums text-ink">{{ \App\Support\LetterTiming::formatDurasi(\App\Support\LetterTiming::umurGlobalDetik($surat)) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Sifat / Klasifikasi</dt>
                    <dd class="mt-0.5 text-ink">{{ $surat->sifat?->nama ?? '-' }} / {{ $surat->klasifikasi?->nama ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Kebutuhan Balasan</dt>
                    <dd class="mt-0.5 text-ink">{{ $surat->butuh_balasan ? 'Ya (wajib PDF final)' : 'Tidak wajib' }} · {{ $tahapLabel }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Selesai (WIB)</dt>
                    <dd class="mt-0.5 tabular-nums text-ink">{{ $surat->selesai_pada ? \App\Support\LetterTiming::formatWib($surat->selesai_pada) : 'Belum selesai' }}</dd>
                </div>
            </dl>
        </section>

        @if ($isPpid || ($isActiveHolder && $surat->selesai_pada === null) || ($isSuperAdmin && $surat->selesai_pada !== null))
            <div class="surface-card flex flex-wrap items-center gap-3 rounded-2xl p-4">
                @if ($isPpid)
                    <x-button type="button" variant="secondary" data-open-modal="modal-letter-correct">Koreksi Metadata</x-button>
                @endif
                @if ($isActiveHolder && $surat->selesai_pada === null)
                    <x-button type="button" variant="primary" data-open-modal="modal-letter-complete">Tandai Selesai</x-button>
                @endif
                @if ($isSuperAdmin && $surat->selesai_pada !== null)
                    <x-button type="button" variant="secondary" data-open-modal="modal-letter-reopen">Buka Kembali</x-button>
                @endif
            </div>
        @endif

        <section class="surface-card overflow-x-auto rounded-2xl">
            <div class="border-b border-border/70 px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Riwayat Perjalanan / Disposisi</h2>
            </div>
            @if ($surat->perpindahan->isEmpty())
                <p class="px-5 py-6 text-sm text-ink-muted">Belum ada riwayat perjalanan setelah registrasi.</p>
            @else
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Diterima (WIB)</th>
                            <th class="px-4 py-3">Dari &rarr; Kepada</th>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Instruksi</th>
                            <th class="px-4 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($surat->perpindahan as $t)
                            @php
                                $aksiLabel = match ($t->jenis_aksi) {
                                    'teruskan' => 'Diteruskan',
                                    'kembalikan' => 'Dikembalikan',
                                    'eskalasi' => 'Eskalasi',
                                    'ambil_alih' => 'Diambil alih',
                                    'ajukan' => 'Diajukan',
                                    default => ucfirst(str_replace('_', ' ', (string) $t->jenis_aksi)),
                                };
                            @endphp
                            <tr>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($t->diterima_pada) }}</td>
                                <td class="px-4 py-3 text-ink">{{ $t->pengirimJabatan?->nama ?? '-' }} &rarr; {{ $t->penerimaJabatan?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $aksiLabel }}</td>
                                <td class="px-4 py-3 text-ink">{{ $t->instruksi->pluck('nama')->implode(', ') ?: '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $t->catatan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        @if ($statusHistory->isNotEmpty())
            <section class="surface-card overflow-x-auto rounded-2xl">
                <div class="border-b border-border/70 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Riwayat Siklus Pembukaan Kembali</h2>
                </div>
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Siklus</th>
                            <th class="px-4 py-3">Perubahan Status</th>
                            <th class="px-4 py-3">Durasi Jeda</th>
                            <th class="px-4 py-3">Alasan</th>
                            <th class="px-4 py-3">Waktu (WIB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($statusHistory as $h)
                            <tr>
                                <td class="px-4 py-3 tabular-nums text-ink">{{ $h->siklus }}</td>
                                <td class="px-4 py-3 text-ink">{{ $h->statusDari?->nama ?? '-' }} &rarr; {{ $h->statusKe?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatDurasi((int) $h->jeda_ditambahkan_detik) }}</td>
                                <td class="px-4 py-3 text-ink">{{ $h->alasan }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($h->terjadi_pada) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        <section class="surface-card overflow-x-auto rounded-2xl">
            <div class="border-b border-border/70 px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Log Audit</h2>
            </div>
            @if ($auditLogs->isEmpty())
                <p class="px-5 py-6 text-sm text-ink-muted">Belum ada catatan audit.</p>
            @else
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Waktu (WIB)</th>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Aktor</th>
                            <th class="px-4 py-3">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($auditLogs as $log)
                            @php
                                $auditLabel = match ($log->aksi) {
                                    'letter.registered' => 'Surat didaftarkan',
                                    'letter.metadata_corrected' => 'Metadata dikoreksi',
                                    'letter.completed' => 'Surat diselesaikan',
                                    'letter.reopened' => 'Surat dibuka kembali',
                                    'letter.takeover' => 'Antrean diambil alih',
                                    'tracking.token_rotated' => 'Kode QR diterbitkan ulang',
                                    'teruskan' => 'Surat diteruskan',
                                    'kembalikan' => 'Surat dikembalikan',
                                    'eskalasi' => 'Surat dieskalasi',
                                    'document.uploaded' => 'Berkas diunggah',
                                    'outgoing.metadata_updated' => 'Metadata surat keluar diubah',
                                    'outgoing.cancelled' => 'Surat keluar dibatalkan',
                                    default => ucfirst(str_replace(['.', '_'], ' ', (string) $log->aksi)),
                                };
                            @endphp
                            <tr>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($log->terjadi_pada) }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $auditLabel }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $log->aktorUser?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $log->alasan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>

    @if ($isPpid)
        <x-modal id="modal-letter-correct" title="Koreksi Metadata (Khusus PPID)" :open="old('_modal') === 'modal-letter-correct' || ($errors->any() && old('_modal') === null && ! $errors->has('catatan_selesai') && $surat->selesai_pada === null)">
            <form method="POST" action="{{ route('letters.correct', ['surat' => $surat->id]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="modal-letter-correct">
                <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="koreksi_nomor_asal" class="block text-xs font-semibold text-ink-muted">Nomor Asal</label>
                        <input id="koreksi_nomor_asal" name="nomor_asal" type="text" value="{{ old('nomor_asal', $surat->nomor_asal) }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="koreksi_tanggal" class="block text-xs font-semibold text-ink-muted">Tanggal Surat Asli</label>
                        <input id="koreksi_tanggal" name="tanggal_surat" type="date" value="{{ old('tanggal_surat', $surat->tanggal_surat?->format('Y-m-d')) }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                    </div>
                </div>
                <div>
                    <label for="koreksi_perihal" class="block text-xs font-semibold text-ink-muted">Perihal</label>
                    <input id="koreksi_perihal" name="perihal" type="text" value="{{ old('perihal', $surat->perihal) }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                </div>
                <div>
                    <label for="koreksi_alasan" class="block text-xs font-semibold text-ink-muted">Alasan Koreksi (wajib)</label>
                    <input id="koreksi_alasan" name="alasan" type="text" value="{{ old('alasan') }}" placeholder="Contoh: Salah ketik nomor surat asal" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                </div>
                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-letter-correct">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan Koreksi</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($isActiveHolder && $surat->selesai_pada === null)
        <x-modal id="modal-letter-complete" title="Selesaikan Surat" :open="old('_modal') === 'modal-letter-complete' || $errors->has('catatan_selesai')">
            <form method="POST" action="{{ route('letters.complete', ['surat' => $surat->id]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="modal-letter-complete">
                <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                <p class="text-xs text-ink-muted">
                    @if ($surat->butuh_balasan)
                        Surat ini membutuhkan PDF balasan final sah sebelum dapat diselesaikan.
                    @else
                        Surat ini dapat diselesaikan dengan catatan penyelesaian wajib.
                    @endif
                </p>
                <div>
                    <label for="catatan_selesai" class="block text-xs font-semibold text-ink-muted">Catatan Penyelesaian (wajib)</label>
                    <textarea id="catatan_selesai" name="catatan_selesai" rows="3" class="field-control mt-1 block w-full rounded-xl px-3 py-2 text-sm text-ink" required>{{ old('catatan_selesai') }}</textarea>
                </div>
                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-letter-complete">Batal</x-button>
                    <x-button type="submit" variant="primary">Tandai Selesai</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($isSuperAdmin && $surat->selesai_pada !== null)
        <x-modal id="modal-letter-reopen" title="Buka Kembali Surat (Khusus Super Admin)" :open="old('_modal') === 'modal-letter-reopen' || ($errors->any() && old('_modal') === null && $surat->selesai_pada !== null)">
            <form method="POST" action="{{ route('letters.reopen', ['surat' => $surat->id]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="modal-letter-reopen">
                <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                <p class="text-xs text-ink-muted">Akses hasil publik lama akan dicabut dan durasi jeda selesai tidak dihitung ke umur aktif.</p>
                <div>
                    <label for="alasan_buka_kembali" class="block text-xs font-semibold text-ink-muted">Alasan Buka Kembali (wajib)</label>
                    <textarea id="alasan_buka_kembali" name="alasan" rows="3" class="field-control mt-1 block w-full rounded-xl px-3 py-2 text-sm text-ink" required>{{ old('alasan') }}</textarea>
                </div>
                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-letter-reopen">Batal</x-button>
                    <x-button type="submit" variant="primary">Buka Kembali</x-button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layout.app>
