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
<body class="text-ink antialiased">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    @auth
        <div class="flex min-h-dvh w-full">
            <div
                id="sidebar-backdrop"
                class="fixed inset-0 z-30 hidden bg-ink/25 backdrop-blur-[2px] md:hidden"
                aria-hidden="true"
            ></div>

            <aside
                id="app-sidebar"
                aria-label="Menu aplikasi"
                class="surface-sidebar fixed inset-y-0 left-0 z-40 flex w-68 -translate-x-full flex-col transition-transform duration-200 md:static md:translate-x-0"
            >
                <div class="flex h-18 shrink-0 items-center justify-between border-b border-border/70 px-5">
                    <a href="{{ route('letters.tasks') }}" class="inline-flex min-h-11 items-center gap-3 text-ink no-underline">
                        <span class="logo-crest inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl p-1">
                            <img
                                src="{{ asset('images/logo-unsri.png') }}"
                                alt="Logo Universitas Sriwijaya"
                                width="32"
                                height="32"
                                class="h-8 w-8 object-contain"
                            >
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold tracking-tight text-ink">E-Surat UNSRI</span>
                            <span class="block truncate text-xs text-ink-muted">Sistem Persuratan</span>
                        </span>
                    </a>

                    <button
                        type="button"
                        id="sidebar-close"
                        aria-label="Tutup menu navigasi"
                        class="btn-secondary inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl px-2.5 text-sm font-medium md:hidden"
                    >
                        Tutup
                    </button>
                </div>

                <nav id="primary-nav" aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3.5 py-5">
                    @php
                        $isMasterOpen = request()->routeIs('admin.master*') || in_array(request()->route('tab'), ['peran', 'pegawai', 'users'], true);
                        $isOutgoingOpen = request()->routeIs('outgoing.*');
                        $isSystemOpen = request()->routeIs('admin.system*') && ! in_array(request()->route('tab'), ['peran', 'pegawai', 'users'], true);
                        $outgoingNavTypes = config('outgoing_registers.types', []);
                    @endphp
                    <ul class="space-y-1.5">
                        <li>
                            <a
                                href="{{ route('dashboard') }}"
                                @if (request()->routeIs('dashboard')) aria-current="page" @endif
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-ink no-underline transition-all duration-150',
                                    'nav-item-active border-l-4 border-primary' => request()->routeIs('dashboard'),
                                    'border border-transparent hover:bg-active-surface/60' => ! request()->routeIs('dashboard'),
                                ])
                            >
                                <span>Dashboard</span>
                            </a>
                        </li>

                        @if (auth()->user()->adalahSuperAdmin())
                            <li>
                                <details @if ($isMasterOpen) open @endif class="group">
                                    <summary
                                        @class([
                                            'flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-medium text-ink transition-all duration-150',
                                            'nav-item-active border-l-4 border-primary' => $isMasterOpen,
                                            'border border-transparent hover:bg-active-surface/60' => ! $isMasterOpen,
                                        ])
                                    >
                                        <span>Data Master</span>
                                        <span class="text-xs text-ink-muted transition-transform group-open:rotate-180">&#9662;</span>
                                    </summary>
                                    <ul class="mt-1 space-y-1 pl-4">
                                        @foreach ([
                                            ['label' => 'Asal Surat', 'url' => route('admin.master', ['jenis' => 'asal']), 'active' => request()->routeIs('admin.master*') && request()->route('jenis') === 'asal'],
                                            ['label' => 'Disposisi', 'url' => route('admin.master', ['jenis' => 'disposisi']), 'active' => request()->routeIs('admin.master*') && request()->route('jenis') === 'disposisi'],
                                            ['label' => 'Klasifikasi Surat', 'url' => route('admin.master', ['jenis' => 'klasifikasi']), 'active' => request()->routeIs('admin.master*') && request()->route('jenis') === 'klasifikasi'],
                                            ['label' => 'Peran', 'url' => route('admin.system', ['tab' => 'peran']), 'active' => request()->route('tab') === 'peran'],
                                            ['label' => 'Sifat Surat', 'url' => route('admin.master', ['jenis' => 'sifat']), 'active' => request()->routeIs('admin.master*') && request()->route('jenis') === 'sifat'],
                                            ['label' => 'Status Surat', 'url' => route('admin.master', ['jenis' => 'status']), 'active' => request()->routeIs('admin.master*') && request()->route('jenis') === 'status'],
                                            ['label' => 'Pegawai', 'url' => route('admin.system', ['tab' => 'pegawai']), 'active' => request()->route('tab') === 'pegawai'],
                                            ['label' => 'Pengguna Sistem', 'url' => route('admin.system', ['tab' => 'users']), 'active' => request()->route('tab') === 'users'],
                                        ] as $mLink)
                                            <li>
                                                <a
                                                    href="{{ $mLink['url'] }}"
                                                    @if ($mLink['active']) aria-current="page" @endif
                                                    @class([
                                                        'flex min-h-10 items-center rounded-xl px-3 py-1.5 text-sm text-ink no-underline transition-all duration-150',
                                                        'bg-active-surface font-semibold' => $mLink['active'],
                                                        'hover:bg-active-surface/60' => ! $mLink['active'],
                                                    ])
                                                >
                                                    {{ $mLink['label'] }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </li>
                        @endif

                        <li>
                            <a
                                href="{{ route('letters.tasks') }}"
                                @if (request()->routeIs('letters.tasks')) aria-current="page" @endif
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-ink no-underline transition-all duration-150',
                                    'nav-item-active border-l-4 border-primary' => request()->routeIs('letters.tasks'),
                                    'border border-transparent hover:bg-active-surface/60' => ! request()->routeIs('letters.tasks'),
                                ])
                            >
                                <span>Tugas Saya</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ route('letters.incoming') }}"
                                @if (request()->routeIs('letters.incoming')) aria-current="page" @endif
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-ink no-underline transition-all duration-150',
                                    'nav-item-active border-l-4 border-primary' => request()->routeIs('letters.incoming'),
                                    'border border-transparent hover:bg-active-surface/60' => ! request()->routeIs('letters.incoming'),
                                ])
                            >
                                <span>Surat Masuk</span>
                            </a>
                        </li>
                        <li>
                            <details @if ($isOutgoingOpen) open @endif class="group">
                                <summary
                                    @class([
                                        'flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-medium text-ink transition-all duration-150',
                                        'nav-item-active border-l-4 border-primary' => $isOutgoingOpen,
                                        'border border-transparent hover:bg-active-surface/60' => ! $isOutgoingOpen,
                                    ])
                                >
                                    <span>Surat Keluar</span>
                                    <span class="text-xs text-ink-muted transition-transform group-open:rotate-180">&#9662;</span>
                                </summary>
                                <ul class="mt-1 space-y-1 pl-4">
                                    @foreach ($outgoingNavTypes as $outKey => $outMeta)
                                        @php $outActive = $isOutgoingOpen && request()->route('jenis') === $outKey; @endphp
                                        <li>
                                            <a
                                                href="{{ route('outgoing.index', ['jenis' => $outKey]) }}"
                                                @if ($outActive) aria-current="page" @endif
                                                @class([
                                                    'flex min-h-10 items-center rounded-xl px-3 py-1.5 text-sm text-ink no-underline transition-all duration-150',
                                                    'bg-active-surface font-semibold' => $outActive,
                                                    'hover:bg-active-surface/60' => ! $outActive,
                                                ])
                                            >
                                                <span class="truncate">{{ $outMeta['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        </li>
                    </ul>

                    <p class="mt-5 px-3 pb-2 text-xs font-semibold text-ink-muted">Lainnya</p>
                    <ul class="space-y-1.5">
                        <li>
                            <a
                                href="{{ route('reports.recap') }}"
                                @if (request()->routeIs('reports.*')) aria-current="page" @endif
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-ink no-underline transition-all duration-150',
                                    'nav-item-active border-l-4 border-primary' => request()->routeIs('reports.*'),
                                    'border border-transparent hover:bg-active-surface/60' => ! request()->routeIs('reports.*'),
                                ])
                            >
                                <span>Rekap Bulanan</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ route('tracking.index') }}"
                                @if (request()->routeIs('tracking.*')) aria-current="page" @endif
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-ink no-underline transition-all duration-150',
                                    'nav-item-active border-l-4 border-primary' => request()->routeIs('tracking.*'),
                                    'border border-transparent hover:bg-active-surface/60' => ! request()->routeIs('tracking.*'),
                                ])
                            >
                                <span>Lacak Publik</span>
                            </a>
                        </li>
                    </ul>

                    @if (auth()->user()->adalahSuperAdmin())
                        <p class="mt-5 px-3 pb-2 text-xs font-semibold text-ink-muted">Kelola Sistem</p>
                        <ul class="space-y-1.5">
                            @foreach ([
                                ['label' => 'Unit', 'tab' => 'unit'],
                                ['label' => 'Jabatan', 'tab' => 'jabatan'],
                                ['label' => 'Delegasi', 'tab' => 'delegasi'],
                                ['label' => 'Antrean WA', 'tab' => 'antrean_wa'],
                            ] as $sysLink)
                                @php $sysActive = $isSystemOpen && request()->route('tab') === $sysLink['tab']; @endphp
                                <li>
                                    <a
                                        href="{{ route('admin.system', ['tab' => $sysLink['tab']]) }}"
                                        @if ($sysActive) aria-current="page" @endif
                                        @class([
                                            'flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-ink no-underline transition-all duration-150',
                                            'nav-item-active border-l-4 border-primary' => $sysActive,
                                            'border border-transparent hover:bg-active-surface/60' => ! $sysActive,
                                        ])
                                    >
                                        <span>{{ $sysLink['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </nav>
            </aside>

            <div class="flex min-h-dvh min-w-0 flex-1 flex-col">
                <header class="glass-topbar sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            id="mobile-nav-toggle"
                            aria-controls="app-sidebar"
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                            class="btn-secondary inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl px-3 text-sm font-medium md:hidden"
                        >
                            Menu
                        </button>
                        <span class="truncate text-sm font-semibold tracking-tight text-ink">{{ $title }}</span>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="hidden rounded-full border border-border/80 bg-panel/80 px-3 py-1 text-xs font-medium text-ink-muted sm:inline">
                            Asia/Jakarta (WIB)
                        </span>
                        <details class="relative">
                            <summary class="btn-secondary inline-flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-xl px-3 text-sm font-medium text-ink">
                                <span class="max-w-36 truncate">{{ auth()->user()->name }}</span>
                                <span class="text-xs text-ink-muted">&#9662;</span>
                            </summary>
                            <div class="surface-card absolute right-0 z-30 mt-2 w-56 rounded-2xl bg-panel p-3">
                                <div class="border-b border-border/70 pb-2.5">
                                    <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                                    @if (auth()->user()->jabatanAktif)
                                        <p class="truncate text-xs text-ink-muted">{{ auth()->user()->jabatanAktif->nama }}</p>
                                    @endif
                                </div>
                                <div class="mt-2.5 space-y-2">
                                    <a href="{{ route('security.index') }}" class="btn-secondary flex min-h-10 w-full items-center justify-center rounded-xl px-3 text-sm font-medium text-ink no-underline">
                                        Keamanan Akun
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary" class="w-full">Keluar</x-button>
                                    </form>
                                </div>
                            </div>
                        </details>
                    </div>
                </header>

                <main id="main-content" class="w-full flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    {{ $slot }}
                </main>

                <footer class="mt-auto border-t border-border/60 bg-panel/60 px-4 py-3.5 text-xs text-ink-muted sm:px-6 lg:px-8">
                    E-Surat UNSRI • Waktu ditampilkan dalam WIB (Asia/Jakarta).
                </footer>
            </div>
        </div>

        <script>
            // Force a fresh server check if the browser restores an authenticated page from bfcache.
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });

            (function () {
                const toggle = document.getElementById('mobile-nav-toggle');
                const closeBtn = document.getElementById('sidebar-close');
                const sidebar = document.getElementById('app-sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                if (!toggle || !sidebar || !backdrop) return;

                function setOpen(open) {
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (open) {
                        sidebar.classList.remove('-translate-x-full');
                        backdrop.classList.remove('hidden');
                        if (closeBtn) closeBtn.focus();
                    } else {
                        sidebar.classList.add('-translate-x-full');
                        backdrop.classList.add('hidden');
                        toggle.focus();
                    }
                }

                toggle.addEventListener('click', function () {
                    setOpen(toggle.getAttribute('aria-expanded') !== 'true');
                });
                if (closeBtn) {
                    closeBtn.addEventListener('click', function () { setOpen(false); });
                }
                backdrop.addEventListener('click', function () { setOpen(false); });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                        setOpen(false);
                    }
                });
            })();
        </script>
    @else
        <div class="flex min-h-dvh flex-col">
            <header class="glass-topbar sticky top-0 z-20">
                <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2.5 font-semibold text-ink no-underline">
                        <span class="logo-crest inline-flex h-9 w-9 items-center justify-center rounded-xl p-1">
                            <img
                                src="{{ asset('images/logo-unsri.png') }}"
                                alt="Logo Universitas Sriwijaya"
                                width="28"
                                height="28"
                                class="h-7 w-7 object-contain"
                            >
                        </span>
                        <span class="tracking-tight">E-Surat UNSRI</span>
                    </a>

                    <nav aria-label="Navigasi utama">
                        <a
                            href="{{ route('login') }}"
                            @class([
                                'inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline transition-all duration-150',
                                'nav-item-active' => request()->routeIs('login'),
                                'hover:bg-active-surface/60' => ! request()->routeIs('login'),
                            ])
                        >
                            Masuk
                        </a>
                    </nav>
                </div>
            </header>

            <main id="main-content" class="mx-auto flex w-full max-w-6xl flex-1 items-center justify-center px-4 py-10 sm:px-6">
                {{ $slot }}
            </main>

            <footer class="mt-auto border-t border-border/60 bg-panel/60">
                <div class="mx-auto max-w-6xl px-4 py-4 text-center text-xs text-ink-muted sm:px-6">
                    E-Surat UNSRI • Waktu ditampilkan dalam WIB (Asia/Jakarta).
                </div>
            </footer>
        </div>
    @endauth

    <script>
        (function () {
            let lastModalTrigger = null;

            function openModal(id, trigger) {
                const el = document.getElementById(id);
                if (!el) return;
                lastModalTrigger = trigger || null;
                el.classList.remove('hidden');
                el.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                const first = el.querySelector('input:not([type="hidden"]), select, textarea, button');
                if (first) first.focus();
            }

            function closeModal(el) {
                if (!el) return;
                el.classList.add('hidden');
                el.classList.remove('flex');
                if (!document.querySelector('.app-modal.flex')) {
                    document.body.classList.remove('overflow-hidden');
                }
                if (lastModalTrigger) {
                    lastModalTrigger.focus();
                    lastModalTrigger = null;
                }
            }

            document.addEventListener('click', function (e) {
                const opener = e.target.closest('[data-open-modal]');
                if (opener) {
                    openModal(opener.getAttribute('data-open-modal'), opener);
                    return;
                }
                const closer = e.target.closest('[data-close-modal]');
                if (closer) {
                    closeModal(document.getElementById(closer.getAttribute('data-close-modal')));
                    return;
                }
                if (e.target.hasAttribute && e.target.hasAttribute('data-modal-backdrop')) {
                    closeModal(e.target);
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.app-modal.flex').forEach(closeModal);
                    return;
                }

                if (e.key !== 'Tab') return;
                const openDialogs = document.querySelectorAll('.app-modal.flex, .disposition-dialog.flex');
                if (!openDialogs.length) return;
                const activeDialog = openDialogs[openDialogs.length - 1];
                const focusables = Array.from(activeDialog.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
                    .filter(function (el) { return el.offsetParent !== null; });
                if (!focusables.length) return;
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            });

            // Prevent accidental double submissions on POST forms.
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || String(form.method || '').toLowerCase() !== 'post') return;
                if (form.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = '1';
                setTimeout(function () {
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
                        btn.disabled = true;
                        btn.classList.add('opacity-60', 'cursor-not-allowed');
                    });
                }, 0);
            });
        })();
    </script>
</body>
</html>
