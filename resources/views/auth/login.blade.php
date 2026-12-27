<x-layout.app title="Masuk">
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
            <h1 class="text-xl font-semibold tracking-tight text-ink">Masuk ke E-Surat UNSRI</h1>
            <p class="mt-1 text-sm text-ink-muted">Gunakan username dan kata sandi akun pegawai Anda.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-focus/40 bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="block text-sm font-medium text-ink">Username</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    value="{{ old('username') }}"
                    required
                    autocomplete="username"
                    autofocus
                    class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink">Kata sandi</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                >
            </div>

            <div class="pt-1">
                <x-button type="submit" variant="primary" class="w-full">
                    Masuk
                </x-button>
            </div>
        </form>
    </section>
</x-layout.app>
