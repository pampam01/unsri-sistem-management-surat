@props([
    'title' => 'E-Surat UNSRI',
])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — E-Surat UNSRI</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unsri.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <header class="border-b border-border bg-panel">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-ink no-underline">
                <img
                    src="{{ asset('images/logo-unsri.png') }}"
                    alt="Logo Universitas Sriwijaya"
                    width="32"
                    height="32"
                    class="h-8 w-8 rounded-sm object-contain"
                >
                <span>E-Surat UNSRI</span>
            </a>

            <button
                type="button"
                id="mobile-nav-toggle"
                aria-controls="primary-nav"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-border bg-panel px-3 text-sm font-medium text-ink hover:bg-active-surface md:hidden"
            >
                Menu
            </button>

            <nav id="primary-nav" aria-label="Navigasi utama" class="hidden md:flex md:items-center md:gap-2">
                @auth
                    <a
                        href="{{ route('me') }}"
                        class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-medium text-ink hover:bg-active-surface"
                    >
                        Akun Saya
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="secondary">Keluar</x-button>
                    </form>
                @else
                    <a
                        href="{{ route('login') }}"
                        @class([
                            'inline-flex min-h-[44px] items-center rounded-md px-3 text-sm font-medium text-ink',
                            'bg-active-surface font-semibold' => request()->routeIs('login'),
                            'hover:bg-active-surface' => ! request()->routeIs('login'),
                        ])
                    >
                        Masuk
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-border bg-panel">
        <div class="mx-auto max-w-6xl px-4 py-4 text-sm text-ink-muted sm:px-6">
            E-Surat UNSRI • Waktu ditampilkan dalam WIB (Asia/Jakarta).
        </div>
    </footer>

    <script>
        (function () {
            const toggle = document.getElementById('mobile-nav-toggle');
            const nav = document.getElementById('primary-nav');
            if (!toggle || !nav) return;

            function setOpen(open) {
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    nav.classList.remove('hidden');
                    nav.classList.add('flex', 'flex-col', 'w-full', 'pt-2');
                } else {
                    nav.classList.add('hidden');
                    nav.classList.remove('flex', 'flex-col', 'w-full', 'pt-2');
                }
            }

            toggle.addEventListener('click', function () {
                const isOpen = toggle.getAttribute('aria-expanded') === 'true';
                setOpen(!isOpen);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                    setOpen(false);
                    toggle.focus();
                }
            });
        })();
    </script>
</body>
</html>
