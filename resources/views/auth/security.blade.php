@php
    /** @var \App\Models\User $user */
    /** @var bool $twoFactorEnabled */
    /** @var int $remainingRecoveryCount */
    /** @var array{secret: string, uri: string, qr_svg: string}|null $setup */
    /** @var list<string>|null $recoveryCodes */
@endphp

<x-layout.app title="Keamanan Akun">
    <div class="mx-auto max-w-2xl space-y-6">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Keamanan Akun</h1>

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

        @if (is_array($recoveryCodes) && count($recoveryCodes) > 0)
            <section class="surface-card rounded-2xl border border-focus/50 p-5" aria-label="Kode cadangan sekali tampil">
                <h2 class="text-base font-semibold text-ink">Simpan Kode Cadangan Anda</h2>
                <p class="mt-2 text-sm text-ink-muted">Kode di bawah hanya tampil satu kali. Simpan di tempat aman untuk berjaga-jaga jika HP atau Google Authenticator hilang.</p>
                <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($recoveryCodes as $rc)
                        <code class="rounded-xl border border-border/80 bg-canvas px-3 py-2 text-center text-sm font-semibold tabular-nums text-ink">{{ $rc }}</code>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="surface-card rounded-2xl p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-ink">Google Authenticator (2FA)</h2>
                    <p class="mt-1 text-sm text-ink-muted">
                        Status:
                        <strong class="text-ink">{{ $twoFactorEnabled ? 'Aktif' : 'Belum aktif' }}</strong>
                        @if ($twoFactorEnabled)
                            (sisa kode cadangan: {{ $remainingRecoveryCount }})
                        @endif
                    </p>
                </div>

                @if ($twoFactorEnabled)
                    <x-button type="button" variant="secondary" data-open-modal="modal-2fa-disable">
                        Nonaktifkan 2FA
                    </x-button>
                @else
                    <x-button type="button" variant="primary" data-open-modal="modal-2fa-enable">
                        Aktifkan 2FA
                    </x-button>
                @endif
            </div>
        </section>
    </div>

    @if (! $twoFactorEnabled && $setup !== null)
        <x-modal id="modal-2fa-enable" title="Aktifkan Google Authenticator" :open="session('error') !== null || $errors->has('code')" size="max-w-lg">
            <form method="POST" action="{{ route('security.2fa.confirm') }}" class="space-y-4">
                @csrf
                <ol class="list-decimal space-y-1.5 pl-5 text-sm text-ink-muted">
                    <li>Buka aplikasi Google Authenticator di HP Anda.</li>
                    <li>Pilih tombol tambah (+) lalu pindai kode QR di bawah.</li>
                    <li>Masukkan 6 digit angka yang muncul untuk mengaktifkan 2FA.</li>
                </ol>

                <div class="flex justify-center rounded-2xl border border-border/70 bg-panel p-4">
                    <div class="h-[210px] w-[210px]">{!! $setup['qr_svg'] !!}</div>
                </div>

                <div class="rounded-xl border border-border/70 bg-canvas/70 px-3.5 py-2.5 text-center">
                    <span class="block text-xs font-medium text-ink-muted">Kunci manual (jika tidak bisa pindai)</span>
                    <code class="mt-0.5 block break-all text-sm font-semibold tracking-wider text-ink">{{ $setup['secret'] }}</code>
                </div>

                <div>
                    <label for="setup_code" class="block text-xs font-semibold text-ink-muted">Kode Konfirmasi 6 Digit</label>
                    <input
                        id="setup_code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="123456"
                        required
                        class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-center text-base font-medium tracking-widest text-ink"
                    >
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-2fa-enable">Batal</x-button>
                    <x-button type="submit" variant="primary">Konfirmasi &amp; Aktifkan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($twoFactorEnabled)
        <x-modal id="modal-2fa-disable" title="Nonaktifkan Google Authenticator" :open="session('error') !== null || $errors->has('current_password')" size="max-w-md">
            <form method="POST" action="{{ route('security.2fa.disable') }}" class="space-y-4">
                @csrf
                <p class="text-sm text-ink-muted">Masukkan kata sandi akun Anda untuk mematikan verifikasi dua langkah.</p>
                <div>
                    <label for="disable_password" class="block text-xs font-semibold text-ink-muted">Kata Sandi Saat Ini</label>
                    <input
                        id="disable_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink"
                    >
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" data-close-modal="modal-2fa-disable">Batal</x-button>
                    <x-button type="submit" variant="primary">Ya, Nonaktifkan</x-button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layout.app>
