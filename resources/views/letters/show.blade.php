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
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $surat->perihal }}</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ $registrasi?->nomor_arsip ?? 'Belum terdaftar di fakultas ini' }} · {{ $fakultas->nama }} · Versi {{ $surat->versi }}
                </p>
            </div>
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
            <div role="status" class="surface-card rounded-2xl border-l-4 border-primary p-4 text-sm text-ink">
                <p class="font-semibold">Token QR Pelacakan (tampil sekali, disimpan sebagai hash SHA-256):</p>
                <p class="mt-1 break-all font-mono text-xs text-ink-muted">{{ session('qr_token_once') }}</p>
                <p class="mt-2">
                    Tautan pelacakan:
                    <a href="{{ route('tracking.token', ['token' => session('qr_token_once')]) }}" class="font-medium underline text-ink">
                        {{ route('tracking.token', ['token' => session('qr_token_once')]) }}
                    </a>
                </p>
            </div>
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
                    <dt class="text-xs font-medium text-ink-muted">Pengirim</dt>
                    <dd class="mt-0.5 text-ink">{{ $surat->nama_pengirim }}@if ($surat->instansi_pengirim) ({{ $surat->instansi_pengirim }}) @endif</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Nomor Surat Asal</dt>
                    <dd class="mt-0.5 text-ink">{{ $surat->nomor_asal ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Tanggal Surat Asli</dt>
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

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            @if ($isPpid)
                <form method="POST" action="{{ route('letters.correct', ['surat' => $surat->id]) }}" class="surface-card space-y-3 rounded-2xl p-5">
                    @csrf
                    <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                    <h2 class="text-sm font-semibold text-ink">Koreksi Metadata (Khusus PPID)</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="koreksi_nomor_asal" class="block text-xs font-semibold text-ink-muted">Nomor Asal</label>
                            <input id="koreksi_nomor_asal" name="nomor_asal" type="text" value="{{ $surat->nomor_asal }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                        </div>
                        <div>
                            <label for="koreksi_tanggal" class="block text-xs font-semibold text-ink-muted">Tanggal Surat Asli</label>
                            <input id="koreksi_tanggal" name="tanggal_surat" type="date" value="{{ $surat->tanggal_surat?->format('Y-m-d') }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                        </div>
                    </div>
                    <div>
                        <label for="koreksi_perihal" class="block text-xs font-semibold text-ink-muted">Perihal</label>
                        <input id="koreksi_perihal" name="perihal" type="text" value="{{ $surat->perihal }}" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="koreksi_alasan" class="block text-xs font-semibold text-ink-muted">Alasan Koreksi (wajib)</label>
                        <input id="koreksi_alasan" name="alasan" type="text" placeholder="Contoh: Salah ketik nomor surat asal" class="field-control mt-1 block min-h-11 w-full rounded-xl px-3 py-2 text-sm text-ink" required>
                    </div>
                    <x-button type="submit" variant="secondary">Simpan Koreksi</x-button>
                </form>
            @endif

            @if ($isActiveHolder && $surat->selesai_pada === null)
                <form method="POST" action="{{ route('letters.complete', ['surat' => $surat->id]) }}" class="surface-card space-y-3 rounded-2xl p-5">
                    @csrf
                    <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                    <h2 class="text-sm font-semibold text-ink">Selesaikan Surat</h2>
                    <p class="text-xs text-ink-muted">
                        @if ($surat->butuh_balasan)
                            Surat ini membutuhkan PDF balasan final sah sebelum dapat diselesaikan.
                        @else
                            Surat ini dapat diselesaikan dengan catatan penyelesaian wajib.
                        @endif
                    </p>
                    <div>
                        <label for="catatan_selesai" class="block text-xs font-semibold text-ink-muted">Catatan Penyelesaian (wajib)</label>
                        <textarea id="catatan_selesai" name="catatan_selesai" rows="3" class="field-control mt-1 block w-full rounded-xl px-3 py-2 text-sm text-ink" required></textarea>
                    </div>
                    <x-button type="submit" variant="primary">Tandai Selesai</x-button>
                </form>
            @endif

            @if ($isSuperAdmin && $surat->selesai_pada !== null)
                <form method="POST" action="{{ route('letters.reopen', ['surat' => $surat->id]) }}" class="surface-card space-y-3 rounded-2xl p-5">
                    @csrf
                    <input type="hidden" name="expected_version" value="{{ $surat->versi }}">
                    <h2 class="text-sm font-semibold text-ink">Buka Kembali Surat (Khusus Super Admin)</h2>
                    <p class="text-xs text-ink-muted">Akses hasil publik lama akan dicabut dan durasi jeda selesai tidak dihitung ke umur aktif.</p>
                    <div>
                        <label for="alasan_buka_kembali" class="block text-xs font-semibold text-ink-muted">Alasan Buka Kembali (wajib)</label>
                        <textarea id="alasan_buka_kembali" name="alasan" rows="3" class="field-control mt-1 block w-full rounded-xl px-3 py-2 text-sm text-ink" required></textarea>
                    </div>
                    <x-button type="submit" variant="secondary">Buka Kembali</x-button>
                </form>
            @endif
        </div>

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
                            <tr>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($t->diterima_pada) }}</td>
                                <td class="px-4 py-3 text-ink">{{ $t->pengirimJabatan?->nama ?? '-' }} &rarr; {{ $t->penerimaJabatan?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $t->jenis_aksi }}</td>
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
                            <th class="px-4 py-3">Jeda (dtk)</th>
                            <th class="px-4 py-3">Alasan</th>
                            <th class="px-4 py-3">Waktu (WIB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($statusHistory as $h)
                            <tr>
                                <td class="px-4 py-3 tabular-nums text-ink">{{ $h->siklus }}</td>
                                <td class="px-4 py-3 text-ink">{{ $h->statusDari?->nama ?? '-' }} &rarr; {{ $h->statusKe?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ $h->jeda_ditambahkan_detik }}</td>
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
                            <tr>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ \App\Support\LetterTiming::formatWib($log->terjadi_pada) }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $log->aksi }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $log->aktorUser?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $log->alasan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</x-layout.app>
