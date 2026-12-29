@php
    /** @var string $tab */
    /** @var array<string, string> $tabs */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Unit> $units */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Unit> $faculties */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Position> $positions */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Employee> $employees */
    /** @var \Illuminate\Support\Collection<int, \App\Models\User> $users */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Role> $roles */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Permission> $permissions */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Delegation> $delegations */
    /** @var \Illuminate\Support\Collection<int, \App\Models\OutboxMessage> $waQueue */
    $modalMeta = match ($tab) {
        'unit' => ['id' => 'modal-sys-unit', 'btn' => '+ Tambah Unit'],
        'jabatan' => ['id' => 'modal-sys-jabatan', 'btn' => '+ Tambah Jabatan'],
        'pegawai' => ['id' => 'modal-sys-pegawai', 'btn' => '+ Tambah Pegawai'],
        'users' => ['id' => 'modal-sys-users', 'btn' => '+ Buat Akun'],
        'delegasi' => ['id' => 'modal-sys-delegasi', 'btn' => '+ Tambah Delegasi'],
        default => null,
    };
@endphp

<x-layout.app :title="'Kelola Sistem - '.($tabs[$tab] ?? $tab)">
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">Kelola Sistem: {{ $tabs[$tab] ?? $tab }}</h1>
                <p class="mt-1 text-sm text-ink-muted">Khusus Super Administrator. Seluruh waktu ditampilkan dalam WIB.</p>
            </div>
            @if ($modalMeta !== null)
                <x-button type="button" variant="primary" :data-open-modal="$modalMeta['id']">
                    {{ $modalMeta['btn'] }}
                </x-button>
            @endif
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

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-focus bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <nav class="surface-card flex flex-wrap gap-2 rounded-2xl p-3" aria-label="Menu kelola sistem">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('admin.system', ['tab' => $key]) }}"
                    class="inline-flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium no-underline transition {{ $key === $tab ? 'nav-item-active border-l-4 border-primary text-ink' : 'text-ink-muted hover:bg-active-surface/60 hover:text-ink' }}"
                    @if ($key === $tab) aria-current="page" @endif
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        @if ($tab === 'unit')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Induk</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($units as $u)
                            <tr>
                                <td class="px-4 py-3 text-ink-muted">{{ $u->jenis }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $u->kode }}</td>
                                <td class="px-4 py-3 text-ink">{{ $u->nama }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $u->induk?->kode ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-unit" title="Tambah Unit" :open="$errors->any()" size="max-w-lg">
                <form method="POST" action="{{ route('admin.units.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="unit_jenis" class="block text-xs font-semibold text-ink-muted">Jenis</label>
                        <select id="unit_jenis" name="jenis" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="fakultas">Fakultas</option>
                            <option value="prodi">Prodi</option>
                        </select>
                    </div>
                    <div>
                        <label for="unit_kode" class="block text-xs font-semibold text-ink-muted">Kode</label>
                        <input id="unit_kode" name="kode" type="text" maxlength="32" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="unit_nama" class="block text-xs font-semibold text-ink-muted">Nama Unit</label>
                        <input id="unit_nama" name="nama" type="text" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="unit_induk" class="block text-xs font-semibold text-ink-muted">Induk (untuk Prodi)</label>
                        <select id="unit_induk" name="induk_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            <option value="">Tanpa induk</option>
                            @foreach ($faculties as $fac)
                                <option value="{{ $fac->id }}">{{ $fac->kode }} - {{ $fac->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="modal-sys-unit">Batal</x-button>
                        <x-button type="submit" variant="primary">Simpan Unit</x-button>
                    </div>
                </form>
            </x-modal>
        @elseif ($tab === 'jabatan')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Unit</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama Jabatan</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($positions as $p)
                            <tr>
                                <td class="px-4 py-3 text-ink-muted">{{ $p->unit?->kode ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $p->kode ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $p->nama }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $p->jenis_jabatan }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-jabatan" title="Tambah Jabatan" :open="$errors->any()" size="max-w-lg">
                <form method="POST" action="{{ route('admin.positions.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="pos_unit" class="block text-xs font-semibold text-ink-muted">Unit</label>
                        <select id="pos_unit" name="unit_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->kode }} - {{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pos_kode" class="block text-xs font-semibold text-ink-muted">Kode (boleh sama, contoh P-10)</label>
                        <input id="pos_kode" name="kode" type="text" maxlength="40" placeholder="P-10" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="pos_nama" class="block text-xs font-semibold text-ink-muted">Nama Jabatan</label>
                        <input id="pos_nama" name="nama" type="text" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="pos_jenis" class="block text-xs font-semibold text-ink-muted">Jenis Jabatan</label>
                        <input id="pos_jenis" name="jenis_jabatan" type="text" maxlength="40" value="staff" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="modal-sys-jabatan">Batal</x-button>
                        <x-button type="submit" variant="primary">Simpan Jabatan</x-button>
                    </div>
                </form>
            </x-modal>
        @elseif ($tab === 'pegawai')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">NIP</th><th class="px-4 py-3">Nama Lengkap</th><th class="px-4 py-3">Setuju WA</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($employees as $emp)
                            <tr>
                                <td class="px-4 py-3 text-ink-muted">{{ $emp->nip ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $emp->nama_lengkap }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $emp->setuju_whatsapp ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $emp->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-pegawai" title="Tambah Pegawai" :open="$errors->any()" size="max-w-lg">
                <form method="POST" action="{{ route('admin.employees.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="emp_nip" class="block text-xs font-semibold text-ink-muted">NIP (opsional)</label>
                        <input id="emp_nip" name="nip" type="text" maxlength="40" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="emp_nama" class="block text-xs font-semibold text-ink-muted">Nama Lengkap</label>
                        <input id="emp_nama" name="nama_lengkap" type="text" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="emp_hp" class="block text-xs font-semibold text-ink-muted">No. Telepon (opsional)</label>
                        <input id="emp_hp" name="nomor_telepon" type="text" maxlength="30" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                    </div>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="setuju_whatsapp" value="1" class="h-4 w-4">
                        <span>Setuju notifikasi WhatsApp</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="modal-sys-pegawai">Batal</x-button>
                        <x-button type="submit" variant="primary">Simpan Pegawai</x-button>
                    </div>
                </form>
            </x-modal>
        @elseif ($tab === 'users')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Username</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Jabatan Aktif</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($users as $usr)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $usr->username }}</td>
                                <td class="px-4 py-3 text-ink">{{ $usr->name }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $usr->jabatanAktif?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $usr->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ((int) $usr->id !== (int) auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle', ['user' => $usr->id]) }}">
                                            @csrf
                                            <x-button type="submit" variant="secondary">{{ $usr->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-users" title="Buat Akun Pengguna" :open="$errors->any()" size="max-w-lg">
                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="usr_emp" class="block text-xs font-semibold text-ink-muted">Pegawai</label>
                        <select id="usr_emp" name="pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="usr_username" class="block text-xs font-semibold text-ink-muted">Username</label>
                            <input id="usr_username" name="username" type="text" maxlength="80" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div>
                            <label for="usr_email" class="block text-xs font-semibold text-ink-muted">Email</label>
                            <input id="usr_email" name="email" type="email" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                    </div>
                    <div>
                        <label for="usr_password" class="block text-xs font-semibold text-ink-muted">Password (min. 8 karakter)</label>
                        <input id="usr_password" name="password" type="password" minlength="8" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <label for="usr_pos" class="block text-xs font-semibold text-ink-muted">Jabatan Aktif</label>
                        <select id="usr_pos" name="jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($positions as $p)
                                <option value="{{ $p->id }}">{{ $p->unit?->kode }} - {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="usr_role" class="block text-xs font-semibold text-ink-muted">Peran</label>
                        <select id="usr_role" name="peran_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="modal-sys-users">Batal</x-button>
                        <x-button type="submit" variant="primary">Buat Akun</x-button>
                    </div>
                </form>
            </x-modal>
        @elseif ($tab === 'peran')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama Peran</th><th class="px-4 py-3">Admin Sistem</th><th class="px-4 py-3">Izin</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($roles as $r)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $r->kode }}</td>
                                <td class="px-4 py-3 text-ink">{{ $r->nama }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $r->admin_sistem ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3 text-xs text-ink-muted">{{ $r->izin->pluck('kode')->implode(', ') ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif ($tab === 'delegasi')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Jabatan</th><th class="px-4 py-3">Pemberi &rarr; Pengganti</th><th class="px-4 py-3">Periode (WIB)</th><th class="px-4 py-3">Alasan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @forelse ($delegations as $d)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $d->jabatan?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $d->pemberi?->nama_lengkap ?? '-' }} &rarr; {{ $d->pengganti?->nama_lengkap ?? '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-xs text-ink-muted">{{ \App\Support\LetterTiming::formatWib($d->mulai_pada) }} s.d. {{ \App\Support\LetterTiming::formatWib($d->berakhir_pada) }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $d->alasan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-ink-muted">Belum ada delegasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-delegasi" title="Tambah Delegasi / Plt" :open="$errors->any()" size="max-w-xl">
                <form method="POST" action="{{ route('admin.delegations.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="del_pos" class="block text-xs font-semibold text-ink-muted">Jabatan</label>
                        <select id="del_pos" name="jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($positions as $p)
                                <option value="{{ $p->id }}">{{ $p->unit?->kode }} - {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="del_from" class="block text-xs font-semibold text-ink-muted">Pemberi</label>
                            <select id="del_from" name="pemberi_pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="del_to" class="block text-xs font-semibold text-ink-muted">Pengganti</label>
                            <select id="del_to" name="pengganti_pegawai_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="del_start" class="block text-xs font-semibold text-ink-muted">Mulai (WIB)</label>
                            <input id="del_start" name="mulai_pada" type="datetime-local" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div>
                            <label for="del_end" class="block text-xs font-semibold text-ink-muted">Berakhir (WIB)</label>
                            <input id="del_end" name="berakhir_pada" type="datetime-local" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                    </div>
                    <div>
                        <label for="del_alasan" class="block text-xs font-semibold text-ink-muted">Alasan</label>
                        <input id="del_alasan" name="alasan" type="text" maxlength="255" placeholder="Cuti dinas" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-ink-muted">Izin Terbatas</span>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($permissions as $perm)
                                <label class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-border px-3 text-xs text-ink">
                                    <input type="checkbox" name="izin_terbatas[]" value="{{ $perm->kode }}" class="h-4 w-4">
                                    <span>{{ $perm->kode }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" data-close-modal="modal-sys-delegasi">Batal</x-button>
                        <x-button type="submit" variant="primary">Simpan Delegasi</x-button>
                    </div>
                </form>
            </x-modal>
        @elseif ($tab === 'antrean_wa')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Event</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Percobaan</th><th class="px-4 py-3">Error</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @forelse ($waQueue as $row)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $row->jenis_event }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $row->status }}</td>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ $row->percobaan }} / {{ $row->maks_percobaan }}</td>
                                <td class="px-4 py-3 text-xs text-ink-muted">{{ $row->terakhir_error ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if (in_array($row->status, ['gagal', 'tidak_diketahui'], true))
                                        <form method="POST" action="{{ route('admin.wa.retry', ['outbox' => $row->id]) }}">
                                            @csrf
                                            <x-button type="submit" variant="secondary">Coba Ulang</x-button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-ink-muted">Tidak ada antrean WhatsApp saat ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layout.app>
