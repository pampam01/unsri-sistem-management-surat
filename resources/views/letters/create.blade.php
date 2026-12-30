<x-layout.app title="Registrasi Surat Masuk">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Registrasi Surat Masuk Baru</h1>
            <a href="{{ route('letters.incoming') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">
                Kembali
            </a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-focus bg-active-surface px-4 py-3 text-sm text-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data" class="surface-card space-y-5 rounded-2xl p-5 sm:p-6">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori_pengirim" class="block text-xs font-semibold text-ink-muted">Kategori Pengirim</label>
                    <select id="kategori_pengirim" name="kategori_pengirim" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        <option value="eksternal" @selected(old('kategori_pengirim') === 'eksternal')>Eksternal</option>
                        <option value="internal_fakultas" @selected(old('kategori_pengirim') === 'internal_fakultas')>Internal Fakultas</option>
                        <option value="internal_prodi" @selected(old('kategori_pengirim') === 'internal_prodi')>Internal Prodi</option>
                    </select>
                </div>
                <div>
                    <label for="nama_pengirim" class="block text-xs font-semibold text-ink-muted">Nama Pengirim</label>
                    <input id="nama_pengirim" name="nama_pengirim" type="text" value="{{ old('nama_pengirim') }}" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                </div>
                <div>
                    <label for="instansi_pengirim" class="block text-xs font-semibold text-ink-muted">Instansi Pengirim (opsional)</label>
                    <input id="instansi_pengirim" name="instansi_pengirim" type="text" value="{{ old('instansi_pengirim') }}" maxlength="150" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
                <div>
                    <label for="nomor_asal" class="block text-xs font-semibold text-ink-muted">Nomor Surat Asal (opsional)</label>
                    <input id="nomor_asal" name="nomor_asal" type="text" value="{{ old('nomor_asal') }}" maxlength="100" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
                <div>
                    <label for="tanggal_surat" class="block text-xs font-semibold text-ink-muted">Tanggal di Atas Surat</label>
                    <input id="tanggal_surat" name="tanggal_surat" type="date" value="{{ old('tanggal_surat') }}" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
                <div>
                    <label for="tujuan_jabatan_id" class="block text-xs font-semibold text-ink-muted">Tujuan Awal</label>
                    <select id="tujuan_jabatan_id" name="tujuan_jabatan_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        @foreach ($positions as $pos)
                            <option value="{{ $pos->id }}" @selected((int) old('tujuan_jabatan_id', $defaultPositionId) === $pos->id)>
                                {{ $pos->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sifat_id" class="block text-xs font-semibold text-ink-muted">Sifat Surat</label>
                    <select id="sifat_id" name="sifat_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
                        @foreach ($properties as $prop)
                            <option value="{{ $prop->id }}" @selected((int) old('sifat_id') === $prop->id)>{{ $prop->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="klasifikasi_id" class="block text-xs font-semibold text-ink-muted">Klasifikasi (opsional)</label>
                    <select id="klasifikasi_id" name="klasifikasi_id" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                        <option value="">Pilih klasifikasi</option>
                        @foreach ($classifications as $cls)
                            <option value="{{ $cls->id }}" @selected((int) old('klasifikasi_id') === $cls->id)>{{ $cls->kode }} - {{ $cls->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="perihal" class="block text-xs font-semibold text-ink-muted">Perihal</label>
                <input id="perihal" name="perihal" type="text" value="{{ old('perihal') }}" maxlength="255" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink" required>
            </div>

            <div>
                <label for="catatan_awal" class="block text-xs font-semibold text-ink-muted">Catatan Awal (opsional)</label>
                <textarea id="catatan_awal" name="catatan_awal" rows="3" class="field-control mt-1.5 block w-full rounded-xl px-3.5 py-2 text-sm text-ink">{{ old('catatan_awal') }}</textarea>
            </div>

            <div>
                <label for="lampiran" class="block text-xs font-semibold text-ink-muted">Lampiran Awal (opsional)</label>
                <input id="lampiran" name="lampiran" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="field-control mt-1.5 block min-h-11 w-full rounded-xl px-2.5 py-1.5 text-sm text-ink file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-active-surface file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink">
                <p class="mt-1.5 text-xs text-ink-muted">Format: PDF, DOC, DOCX, JPG, atau PNG (maks. 10 MB).</p>
            </div>

            <div class="grid grid-cols-1 gap-4 rounded-xl bg-canvas/70 p-4 sm:grid-cols-2">
                <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink">
                    <input type="checkbox" name="butuh_balasan" value="1" @checked(old('butuh_balasan')) class="h-4 w-4">
                    <span>Surat memerlukan balasan resmi (PDF final)</span>
                </label>
                <div class="space-y-2">
                    <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink">
                        <input type="checkbox" name="setuju_whatsapp" value="1" @checked(old('setuju_whatsapp')) class="h-4 w-4">
                        <span>Pengirim setuju notifikasi WhatsApp</span>
                    </label>
                    <input id="nomor_whatsapp" name="nomor_whatsapp" type="text" value="{{ old('nomor_whatsapp') }}" placeholder="0812xxxxxxxx (opsional)" maxlength="30" class="field-control block min-h-11 w-full rounded-xl px-3.5 py-2 text-sm text-ink">
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <x-button type="submit" variant="primary">Simpan &amp; Terbitkan Nomor Arsip</x-button>
                <a href="{{ route('letters.incoming') }}" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">Batal</a>
            </div>
        </form>
    </div>
</x-layout.app>
