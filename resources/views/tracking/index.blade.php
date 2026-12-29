<x-layout.app title="Lacak Surat">
    <div class="mx-auto max-w-2xl space-y-6 py-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Lacak Status Surat</h1>
            <p class="mt-1 text-sm text-ink-700">
                Masukkan nomor surat atau gunakan tautan QR resmi. Informasi internal, draf, dan kontak tidak ditampilkan ke publik.
            </p>
        </div>

        <form method="GET" action="{{ route('tracking.index') }}" class="surface-card space-y-4 p-5">
            <div>
                <label for="nomor" class="block text-sm font-medium text-ink-900">Nomor Surat atau Nomor Arsip</label>
                <input
                    id="nomor"
                    name="nomor"
                    type="text"
                    value="{{ $nomor }}"
                    placeholder="Contoh: 0001/UN9.FT/2026"
                    class="field-control mt-1 w-full"
                    required
                >
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="fakultas_kode" class="block text-sm font-medium text-ink-900">Kode Fakultas (opsional)</label>
                    <input
                        id="fakultas_kode"
                        name="fakultas_kode"
                        type="text"
                        value="{{ $fakultasKode }}"
                        placeholder="FT"
                        class="field-control mt-1 w-full"
                    >
                </div>
                <div>
                    <label for="tahun" class="block text-sm font-medium text-ink-900">Tahun (opsional)</label>
                    <input
                        id="tahun"
                        name="tahun"
                        type="text"
                        inputmode="numeric"
                        maxlength="4"
                        value="{{ $tahun }}"
                        placeholder="2026"
                        class="field-control mt-1 w-full"
                    >
                </div>
            </div>
            <div>
                <x-button type="submit">Lacak Surat</x-button>
            </div>
        </form>

        @if ($ambiguous)
            <div class="surface-card border-l-4 border-warning-700 p-4 text-sm text-ink-900" role="alert">
                Ditemukan lebih dari satu surat dengan nomor tersebut. Mohon lengkapi <strong>Kode Fakultas</strong> dan <strong>Tahun</strong>, atau gunakan tautan QR bukti pengajuan.
            </div>
        @elseif ($notFound)
            <div class="surface-card p-4 text-sm text-ink-700" role="status">
                Surat dengan parameter tersebut tidak ditemukan.
            </div>
        @elseif ($result !== null)
            <div class="surface-card space-y-3 p-5">
                <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-ink-700">Status</dt>
                        <dd class="mt-0.5 font-semibold text-ink-900">{{ $result['status_nama'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-700">Fakultas</dt>
                        <dd class="mt-0.5 text-ink-900">{{ $result['fakultas_kode'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-700">Pembaruan Terakhir (WIB)</dt>
                        <dd class="mt-0.5 text-ink-900">{{ $result['diperbarui_wib'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-700">Dokumen Hasil</dt>
                        <dd class="mt-0.5 text-ink-900">
                            @if ($result['rahasia'])
                                Rahasia (hubungi petugas berwenang)
                            @elseif ($result['unduh_url'] !== null)
                                <a href="{{ $result['unduh_url'] }}" class="font-medium underline text-ink-900">Unduh Hasil Final (PDF)</a>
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
