<x-layout.app title="Masuk">
    <section class="mx-auto max-w-md rounded-lg border border-border bg-panel p-6 sm:p-8">
        <div class="mb-4 flex items-center gap-3">
            <img
                src="{{ asset('images/logo-unsri.png') }}"
                alt="Logo Universitas Sriwijaya"
                width="48"
                height="48"
                class="h-12 w-12 rounded-sm object-contain"
            >
            <div>
                <h1 class="text-xl font-semibold text-ink">Masuk ke E-Surat UNSRI</h1>
                <p class="mt-0.5 text-sm text-ink-muted">Gunakan username dan kata sandi akun pegawai Anda.</p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="mt-4 rounded-md border border-focus bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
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
                    class="mt-1 block min-h-11 w-full rounded-md border border-border bg-panel px-3 py-2 text-sm text-ink"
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
                    class="mt-1 block min-h-11 w-full rounded-md border border-border bg-panel px-3 py-2 text-sm text-ink"
                >
            </div>

            <x-button type="submit" variant="primary" class="w-full">
                Masuk
            </x-button>
        </form>
    </section>
</x-layout.app>
