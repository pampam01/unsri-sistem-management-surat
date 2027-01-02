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
        'unit' => ['id' => 'modal-sys-unit', 'btn' => '+ Tambah'],
        'jabatan' => ['id' => 'modal-sys-jabatan', 'btn' => '+ Tambah'],
        'pegawai' => ['id' => 'modal-sys-pegawai', 'btn' => '+ Data'],
        'users' => ['id' => 'modal-sys-users', 'btn' => '+ User'],
        'delegasi' => ['id' => 'modal-sys-delegasi', 'btn' => '+ Tambah Delegasi'],
        default => null,
    };
@endphp

<x-layout.app :title="'Kelola Sistem - '.($tabs[$tab] ?? $tab)">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Kelola Sistem: {{ $tabs[$tab] ?? $tab }}</h1>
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

        @if ($modalMeta !== null)
            <div class="flex flex-wrap gap-2">
                <x-button type="button" variant="primary" data-open-modal="{{ $modalMeta['id'] }}">
                    {{ $modalMeta['btn'] }}
                </x-button>
            </div>
        @endif

        @if ($tab === 'unit')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Induk</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($units as $u)
                            <tr>
                                <td class="px-4 py-3 text-ink-muted">{{ ucfirst($u->jenis) }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $u->kode }}</td>
                                <td class="px-4 py-3 text-ink">{{ $u->nama }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $u->induk?->kode ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-unit-toggle-'.$u->id }}">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                        <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-unit-edit-'.$u->id }}">Edit</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-unit" title="Tambah Unit" :open="old('_modal') === 'modal-sys-unit' || ($errors->any() && old('_modal') === null)" size="max-w-lg">
                <form method="POST" action="{{ route('admin.units.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="modal-sys-unit">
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

            @foreach ($units as $u)
                @php $unitModalId = 'modal-unit-edit-'.$u->id; @endphp
                <x-modal :id="$unitModalId" :title="'Edit Unit '.$u->kode" :open="old('_modal') === $unitModalId" size="max-w-lg">
                    <form method="POST" action="{{ route('admin.units.update', ['unit' => $u->id]) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="{{ $unitModalId }}">
                        <div>
                            <label for="unit_jenis_{{ $u->id }}" class="block text-xs font-semibold text-ink-muted">Jenis</label>
                            <select id="unit_jenis_{{ $u->id }}" name="jenis" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                                <option value="fakultas" @selected($u->jenis === 'fakultas')>Fakultas</option>
                                <option value="prodi" @selected($u->jenis === 'prodi')>Prodi</option>
                            </select>
                        </div>
                        <div>
                            <label for="unit_kode_{{ $u->id }}" class="block text-xs font-semibold text-ink-muted">Kode</label>
                            <input id="unit_kode_{{ $u->id }}" name="kode" type="text" maxlength="32" value="{{ old('_modal') === $unitModalId ? old('kode', $u->kode) : $u->kode }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div>
                            <label for="unit_nama_{{ $u->id }}" class="block text-xs font-semibold text-ink-muted">Nama Unit</label>
                            <input id="unit_nama_{{ $u->id }}" name="nama" type="text" maxlength="150" value="{{ old('_modal') === $unitModalId ? old('nama', $u->nama) : $u->nama }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div>
                            <label for="unit_induk_{{ $u->id }}" class="block text-xs font-semibold text-ink-muted">Induk (untuk Prodi)</label>
                            <select id="unit_induk_{{ $u->id }}" name="induk_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                                <option value="">Tanpa induk</option>
                                @foreach ($faculties as $fac)
                                    @if ((int) $fac->id !== (int) $u->id)
                                        <option value="{{ $fac->id }}" @selected((int) $u->induk_id === (int) $fac->id)>{{ $fac->kode }} - {{ $fac->nama }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-button type="button" variant="secondary" data-close-modal="{{ $unitModalId }}">Batal</x-button>
                            <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                        </div>
                    </form>
                </x-modal>
                <x-confirm-modal
                    :id="'modal-unit-toggle-'.$u->id"
                    :title="($u->aktif ? 'Nonaktifkan Unit ' : 'Aktifkan Unit ').$u->kode"
                    :message="($u->aktif ? 'Nonaktifkan ' : 'Aktifkan ').$u->nama.'? Data riwayat lama tetap tersimpan.'"
                    :action="route('admin.units.toggle', ['unit' => $u->id])"
                    :confirm-label="$u->aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                />
            @endforeach
        @elseif ($tab === 'jabatan')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">Unit</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama Jabatan</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($positions as $p)
                            <tr>
                                <td class="px-4 py-3 text-ink-muted">{{ $p->unit?->kode ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $p->kode ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $p->nama }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $p->jenis_jabatan }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-pos-toggle-'.$p->id }}">{{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                        <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-pos-edit-'.$p->id }}">Edit</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-jabatan" title="Tambah Jabatan" :open="old('_modal') === 'modal-sys-jabatan' || ($errors->any() && old('_modal') === null)" size="max-w-lg">
                <form method="POST" action="{{ route('admin.positions.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="modal-sys-jabatan">
                    <div>
                        <label for="pos_unit" class="block text-xs font-semibold text-ink-muted">Unit</label>
                        <select id="pos_unit" name="unit_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->kode }} - {{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pos_kode" class="block text-xs font-semibold text-ink-muted">Kode Jabatan (opsional)</label>
                        <input id="pos_kode" name="kode" type="text" maxlength="40" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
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

            @foreach ($positions as $p)
                @php $posModalId = 'modal-pos-edit-'.$p->id; @endphp
                <x-modal :id="$posModalId" :title="'Edit Jabatan '.$p->nama" :open="old('_modal') === $posModalId" size="max-w-lg">
                    <form method="POST" action="{{ route('admin.positions.update', ['position' => $p->id]) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="{{ $posModalId }}">
                        <div>
                            <label for="pos_unit_{{ $p->id }}" class="block text-xs font-semibold text-ink-muted">Unit</label>
                            <select id="pos_unit_{{ $p->id }}" name="unit_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}" @selected((int) $p->unit_id === (int) $u->id)>{{ $u->kode }} - {{ $u->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pos_kode_{{ $p->id }}" class="block text-xs font-semibold text-ink-muted">Kode Jabatan (opsional)</label>
                            <input id="pos_kode_{{ $p->id }}" name="kode" type="text" maxlength="40" value="{{ old('_modal') === $posModalId ? old('kode', $p->kode) : $p->kode }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        </div>
                        <div>
                            <label for="pos_nama_{{ $p->id }}" class="block text-xs font-semibold text-ink-muted">Nama Jabatan</label>
                            <input id="pos_nama_{{ $p->id }}" name="nama" type="text" maxlength="150" value="{{ old('_modal') === $posModalId ? old('nama', $p->nama) : $p->nama }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div>
                            <label for="pos_jenis_{{ $p->id }}" class="block text-xs font-semibold text-ink-muted">Jenis Jabatan</label>
                            <input id="pos_jenis_{{ $p->id }}" name="jenis_jabatan" type="text" maxlength="40" value="{{ old('_modal') === $posModalId ? old('jenis_jabatan', $p->jenis_jabatan) : $p->jenis_jabatan }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-button type="button" variant="secondary" data-close-modal="{{ $posModalId }}">Batal</x-button>
                            <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                        </div>
                    </form>
                </x-modal>
                <x-confirm-modal
                    :id="'modal-pos-toggle-'.$p->id"
                    :title="($p->aktif ? 'Nonaktifkan Jabatan' : 'Aktifkan Jabatan')"
                    :message="($p->aktif ? 'Nonaktifkan ' : 'Aktifkan ').$p->nama.'? Data riwayat lama tetap tersimpan.'"
                    :action="route('admin.positions.toggle', ['position' => $p->id])"
                    :confirm-label="$p->aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                />
            @endforeach
        @elseif ($tab === 'pegawai')
            <div class="surface-card overflow-x-auto rounded-2xl">
                <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                    <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                        <tr><th class="px-4 py-3">NIP</th><th class="px-4 py-3">Nama Lengkap</th><th class="px-4 py-3">Setuju WA</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($employees as $emp)
                            <tr>
                                <td class="px-4 py-3 text-ink-muted">{{ $emp->nip ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $emp->nama_lengkap }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $emp->setuju_whatsapp ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $emp->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-emp-toggle-'.$emp->id }}">{{ $emp->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                        <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-emp-edit-'.$emp->id }}">Edit</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-modal id="modal-sys-pegawai" title="Tambah Pegawai" :open="old('_modal') === 'modal-sys-pegawai' || ($errors->any() && old('_modal') === null)" size="max-w-lg">
                <form method="POST" action="{{ route('admin.employees.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="modal-sys-pegawai">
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

            @foreach ($employees as $emp)
                @php $empModalId = 'modal-emp-edit-'.$emp->id; @endphp
                <x-modal :id="$empModalId" :title="'Edit Pegawai '.$emp->nama_lengkap" :open="old('_modal') === $empModalId" size="max-w-lg">
                    <form method="POST" action="{{ route('admin.employees.update', ['employee' => $emp->id]) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="{{ $empModalId }}">
                        <div>
                            <label for="emp_nip_{{ $emp->id }}" class="block text-xs font-semibold text-ink-muted">NIP (opsional)</label>
                            <input id="emp_nip_{{ $emp->id }}" name="nip" type="text" maxlength="40" value="{{ old('_modal') === $empModalId ? old('nip', $emp->nip) : $emp->nip }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        </div>
                        <div>
                            <label for="emp_nama_{{ $emp->id }}" class="block text-xs font-semibold text-ink-muted">Nama Lengkap</label>
                            <input id="emp_nama_{{ $emp->id }}" name="nama_lengkap" type="text" maxlength="150" value="{{ old('_modal') === $empModalId ? old('nama_lengkap', $emp->nama_lengkap) : $emp->nama_lengkap }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        </div>
                        <div>
                            <label for="emp_hp_{{ $emp->id }}" class="block text-xs font-semibold text-ink-muted">No. Telepon (opsional)</label>
                            <input id="emp_hp_{{ $emp->id }}" name="nomor_telepon" type="text" maxlength="30" value="{{ old('_modal') === $empModalId ? old('nomor_telepon', $emp->nomor_telepon) : $emp->nomor_telepon }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        </div>
                        <label class="inline-flex min-h-11 items-center gap-2 text-sm text-ink">
                            <input type="checkbox" name="setuju_whatsapp" value="1" class="h-4 w-4" @checked($emp->setuju_whatsapp)>
                            <span>Setuju notifikasi WhatsApp</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-button type="button" variant="secondary" data-close-modal="{{ $empModalId }}">Batal</x-button>
                            <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                        </div>
                    </form>
                </x-modal>
                <x-confirm-modal
                    :id="'modal-emp-toggle-'.$emp->id"
                    :title="($emp->aktif ? 'Nonaktifkan Pegawai' : 'Aktifkan Pegawai')"
                    :message="($emp->aktif ? 'Nonaktifkan ' : 'Aktifkan ').$emp->nama_lengkap.'? Data riwayat lama tetap tersimpan.'"
                    :action="route('admin.employees.toggle', ['employee' => $emp->id])"
                    :confirm-label="$emp->aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                />
            @endforeach
        @elseif ($tab === 'users')
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="surface-card overflow-x-auto rounded-2xl lg:col-span-9">
                    <table class="min-w-full divide-y divide-border/70 text-left text-sm">
                        <thead class="bg-canvas/70 text-xs font-semibold text-ink-muted">
                            <tr><th class="px-4 py-3">Username</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Jabatan Aktif</th><th class="px-4 py-3">2FA</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                        </thead>
                        <tbody class="divide-y divide-border/60 bg-panel">
                            @foreach ($users as $usr)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $usr->username }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $usr->name }}</td>
                                    <td class="px-4 py-3 text-ink-muted">{{ $usr->jabatanAktif?->nama ?? '-' }}</td>
                                    <td class="px-4 py-3 text-ink-muted">{{ $usr->hasTwoFactorEnabled() ? 'Aktif' : 'Nonaktif' }}</td>
                                    <td class="px-4 py-3 text-ink-muted">{{ $usr->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex flex-wrap justify-end gap-1.5">
                                            @if ($usr->hasTwoFactorEnabled())
                                                <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-usr-reset-2fa-'.$usr->id }}">Reset 2FA</x-button>
                                            @endif
                                            @if ((int) $usr->id !== (int) auth()->id())
                                                <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-usr-toggle-'.$usr->id }}">{{ $usr->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="space-y-4 lg:col-span-3">
                    <div class="surface-card rounded-2xl p-5">
                        <p class="text-sm font-semibold text-ink">Pengguna <span class="font-normal text-ink-muted">| Aktif</span></p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $activeUsersCount }}</p>
                    </div>
                    <div class="surface-card rounded-2xl p-5">
                        <p class="text-sm font-semibold text-ink">Pengguna <span class="font-normal text-ink-muted">| Tidak Aktif</span></p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $inactiveUsersCount }}</p>
                    </div>
                </div>
            </div>

            @foreach ($users as $usr)
                @if ($usr->hasTwoFactorEnabled())
                    @php $reset2faId = 'modal-usr-reset-2fa-'.$usr->id; @endphp
                    <x-modal :id="$reset2faId" :title="'Reset 2FA '.$usr->username" size="max-w-md">
                        <form method="POST" action="{{ route('admin.users.reset-2fa', ['user' => $usr->id]) }}" class="space-y-4">
                            @csrf
                            <p class="text-sm text-ink-muted">Hanya lakukan setelah identitas pegawai diverifikasi. Pengguna akan diminta mengaktifkan ulang Google Authenticator.</p>
                            <div>
                                <label for="reset_2fa_alasan_{{ $usr->id }}" class="block text-xs font-semibold text-ink-muted">Alasan Reset (wajib)</label>
                                <input id="reset_2fa_alasan_{{ $usr->id }}" name="alasan" type="text" maxlength="255" placeholder="Contoh: HP hilang, sudah diverifikasi" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <x-button type="button" variant="secondary" data-close-modal="{{ $reset2faId }}">Batal</x-button>
                                <x-button type="submit" variant="primary">Ya, Reset 2FA</x-button>
                            </div>
                        </form>
                    </x-modal>
                @endif
                @if ((int) $usr->id !== (int) auth()->id())
                    <x-confirm-modal
                        :id="'modal-usr-toggle-'.$usr->id"
                        :title="($usr->aktif ? 'Nonaktifkan Akun ' : 'Aktifkan Akun ').$usr->username"
                        :message="($usr->aktif ? 'Nonaktifkan akun ' : 'Aktifkan akun ').$usr->username.' ('.$usr->name.')? Akun nonaktif tidak dapat masuk ke sistem.'"
                        :action="route('admin.users.toggle', ['user' => $usr->id])"
                        :confirm-label="$usr->aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                    />
                @endif
            @endforeach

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
                        <tr><th class="px-4 py-3">Nama Peran</th><th class="px-4 py-3">Admin Sistem</th><th class="px-4 py-3">Hak Akses</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 bg-panel">
                        @foreach ($roles as $r)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $r->nama }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $r->admin_sistem ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3 text-xs text-ink-muted">{{ $r->izin->pluck('nama')->implode(', ') ?: '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <x-button type="button" variant="secondary" data-open-modal="{{ 'modal-role-izin-'.$r->id }}">Atur Izin</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @foreach ($roles as $r)
                @php
                    $roleModalId = 'modal-role-izin-'.$r->id;
                    $rolePermIds = $r->izin->pluck('id')->map(static fn ($id): int => (int) $id)->all();
                @endphp
                <x-modal :id="$roleModalId" :title="'Atur Izin: '.$r->nama" :open="old('_modal') === $roleModalId" size="max-w-2xl">
                    <form method="POST" action="{{ route('admin.roles.sync-permissions', ['role' => $r->id]) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="{{ $roleModalId }}">
                        <p class="text-xs text-ink-muted">Centang kewenangan yang dimiliki peran <strong>{{ $r->nama }}</strong>.</p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($permissions as $perm)
                                <label class="inline-flex min-h-11 items-center gap-2.5 rounded-xl border border-border px-3 py-2 text-xs text-ink">
                                    <input type="checkbox" name="izin_ids[]" value="{{ $perm->id }}" class="h-4 w-4 shrink-0" @checked(in_array((int) $perm->id, $rolePermIds, true))>
                                    <span class="min-w-0 font-medium">{{ $perm->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-ink-muted">Perubahan hak akses langsung berlaku bagi seluruh pengguna dengan peran ini.</p>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-button type="button" variant="secondary" data-close-modal="{{ $roleModalId }}">Batal</x-button>
                            <x-button type="submit" variant="primary">Simpan Izin</x-button>
                        </div>
                    </form>
                </x-modal>
            @endforeach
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
                        <span class="block text-xs font-semibold text-ink-muted">Kewenangan yang Didelegasikan</span>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($permissions as $perm)
                                <label class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-border px-3 text-xs text-ink">
                                    <input type="checkbox" name="izin_terbatas[]" value="{{ $perm->kode }}" class="h-4 w-4">
                                    <span>{{ $perm->nama }}</span>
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
                            @php
                                $waStatusLabel = match ($row->status) {
                                    'menunggu' => 'Menunggu',
                                    'diproses' => 'Diproses',
                                    'terkirim' => 'Terkirim',
                                    'gagal' => 'Gagal',
                                    'tidak_diketahui' => 'Perlu Dicek',
                                    'dilewati' => 'Dilewati',
                                    default => ucfirst(str_replace('_', ' ', (string) $row->status)),
                                };
                                $waEventLabel = match ($row->jenis_event) {
                                    'letter.transferred' => 'Surat diteruskan',
                                    'letter.completed' => 'Surat diselesaikan',
                                    'letter.registered' => 'Surat didaftarkan',
                                    default => ucfirst(str_replace(['.', '_'], ' ', (string) $row->jenis_event)),
                                };
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $waEventLabel }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $waStatusLabel }}</td>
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
