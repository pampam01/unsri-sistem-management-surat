<x-layout.app title="Verifikasi Dua Langkah">
    <section class="surface-card w-full max-w-md rounded-2xl p-7 sm:p-9">
        <div class="mb-6 flex flex-col items-center text-center">
            <span class="logo-crest mb-4 inline-flex h-16 w-16 items-center justify-center rounded-2xl p-2">
                <img
                    src="{{ asset('images/logo-unsri.png') }}"
                    alt="Logo Universitas Sriwijaya"
                    width="48"
                    height="48"
                    class="h-12 w-12 object-contain"
                >
            </span>
            <h1 class="text-xl font-semibold tracking-tight text-ink">Verifikasi Dua Langkah</h1>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-focus/40 bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
            @csrf

            <div>
                <label for="code" class="block text-sm font-medium text-ink">Kode Google Authenticator atau Kode Cadangan</label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    inputmode="text"
                    autocomplete="one-time-code"
                    placeholder="Contoh: 123456 atau ABCD-1234"
                    maxlength="20"
                    required
                    autofocus
                    class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-center text-base font-medium tracking-widest text-ink"
                >
            </div>

            <div class="pt-1">
                <x-button type="submit" variant="primary" class="w-full">
                    Verifikasi &amp; Masuk
                </x-button>
            </div>
        </form>

        <div class="mt-4 text-center">
            <a href="{{ route('login') }}" class="text-xs font-medium text-ink-muted underline hover:text-ink">
                Kembali ke halaman login
            </a>
        </div>
    </section>
</x-layout.app>
