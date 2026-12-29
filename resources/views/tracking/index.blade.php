<x-layout.app title="Lacak Surat">
    <div class="mx-auto max-w-3xl space-y-6 py-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <span class="logo-crest inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl p-1.5">
                    <img
                        src="{{ asset('images/logo-unsri.png') }}"
                        alt="Logo Universitas Sriwijaya"
                        width="40"
                        height="40"
                        class="h-10 w-10 object-contain"
                    >
                </span>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-ink">E-Surat UNSRI</h1>
                    <p class="mt-0.5 text-sm text-ink-muted">
                        Pelacakan status surat berdasarkan nomor surat, nomor arsip, atau token QR resmi.
                    </p>
                </div>
            </div>

            @auth
                <a href="{{ route('dashboard') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">
                    Buka Ringkasan
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">
                    Masuk Pegawai
                </a>
            @endauth
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <form method="GET" action="{{ route('tracking.index') }}" class="surface-card space-y-4 rounded-2xl p-5">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Cari Nomor Surat</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Tambahkan kode fakultas dan tahun bila nomor sama di beberapa unit.</p>
                </div>
                <div>
                    <label for="nomor" class="block text-xs font-semibold text-ink-muted">Nomor Surat atau Nomor Arsip</label>
                    <input
                        id="nomor"
                        name="nomor"
                        type="text"
                        value="{{ $nomor }}"
                        placeholder="0001/ARS.FT/2026"
                        class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                        required
                    >
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="fakultas_kode" class="block text-xs font-semibold text-ink-muted">Fakultas (opsional)</label>
                        <input
                            id="fakultas_kode"
                            name="fakultas_kode"
                            type="text"
                            value="{{ $fakultasKode }}"
                            placeholder="FT"
                            class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                        >
                    </div>
                    <div>
                        <label for="tahun" class="block text-xs font-semibold text-ink-muted">Tahun (opsional)</label>
                        <input
                            id="tahun"
                            name="tahun"
                            type="text"
                            inputmode="numeric"
                            maxlength="4"
                            value="{{ $tahun }}"
                            placeholder="2026"
                            class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                        >
                    </div>
                </div>
                <x-button type="submit" variant="primary" class="w-full">Cari Surat</x-button>
            </form>

            <form
                id="qr-lookup-form"
                class="surface-card flex flex-col justify-between space-y-4 rounded-2xl p-5"
                onsubmit="event.preventDefault(); const t = document.getElementById('qr-token-input').value.trim(); if (t) { window.location.href = '{{ url('/lacak') }}/' + encodeURIComponent(t); }"
            >
                <div class="space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Scan QR Code</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Arahkan kamera ke kotak QR Code bukti surat, unggah foto/screenshot QR, atau tempel token.</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-button
                            type="button"
                            id="qr-scan-btn"
                            variant="primary"
                            data-tracking-base="{{ url('/lacak') }}"
                            class="flex-1"
                        >
                            Scan Kamera QR
                        </x-button>
                        <label
                            for="qr-file-input"
                            class="btn-secondary inline-flex min-h-11 flex-1 cursor-pointer items-center justify-center rounded-xl px-4 text-sm font-medium text-ink"
                        >
                            Unggah Gambar QR
                            <input id="qr-file-input" type="file" accept="image/*" class="sr-only">
                        </label>
                    </div>

                    <div id="qr-camera-panel" class="hidden space-y-2">
                        <div class="relative overflow-hidden rounded-2xl border border-border bg-ink">
                            <video id="qr-video" playsinline muted class="aspect-square w-full object-cover"></video>
                            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <div class="h-44 w-44 rounded-2xl border-2 border-primary"></div>
                            </div>
                        </div>
                        <x-button type="button" id="qr-stop-btn" variant="secondary" class="w-full">Tutup Kamera</x-button>
                    </div>

                    <p id="qr-scan-status" role="status" class="hidden rounded-xl bg-active-surface px-3 py-2 text-xs font-medium text-ink"></p>

                    <div class="border-t border-border/70 pt-3">
                        <label for="qr-token-input" class="block text-xs font-semibold text-ink-muted">Atau masukkan Token QR manual</label>
                        <div class="mt-1.5 flex gap-2">
                            <input
                                id="qr-token-input"
                                type="text"
                                placeholder="Token QR"
                                autocomplete="off"
                                class="field-control block min-h-11 min-w-0 flex-1 rounded-xl px-3.5 py-2 text-sm text-ink"
                                required
                            >
                            <x-button type="submit" variant="secondary">Buka</x-button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <p class="text-xs text-ink-muted">
            Demi privasi, halaman publik hanya menampilkan status minimum dan hasil akhir yang diizinkan. Draf, paraf, catatan internal, dan kontak tidak pernah ditampilkan.
        </p>

        @if ($ambiguous)
            <div class="surface-card rounded-2xl border-l-4 border-focus p-4 text-sm text-ink" role="alert">
                Ditemukan lebih dari satu surat dengan nomor tersebut. Mohon lengkapi <strong>Fakultas</strong> dan <strong>Tahun</strong>, atau gunakan tautan QR bukti pengajuan.
            </div>
        @elseif ($notFound)
            <div class="surface-card rounded-2xl p-4 text-sm text-ink-muted" role="status">
                Surat dengan parameter tersebut tidak ditemukan.
            </div>
        @elseif ($result !== null)
            <div class="surface-card space-y-3 rounded-2xl p-5">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Status</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $result['status_nama'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Fakultas</dt>
                        <dd class="mt-0.5 text-ink">{{ $result['fakultas_kode'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Pembaruan Terakhir (WIB)</dt>
                        <dd class="mt-0.5 tabular-nums text-ink">{{ $result['diperbarui_wib'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Dokumen Hasil</dt>
                        <dd class="mt-0.5 text-ink">
                            @if ($result['rahasia'])
                                Rahasia (hubungi petugas berwenang)
                            @elseif ($result['unduh_url'] !== null)
                                <a href="{{ $result['unduh_url'] }}" class="font-medium text-ink underline">Unduh Hasil Final (PDF)</a>
                            @elseif ($result['hasil_tersedia'])
                                Tersedia melalui tautan QR resmi
                            @else
                                Belum tersedia
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        @endif
    </div>
</x-layout.app>
