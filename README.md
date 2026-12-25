# E-Surat UNSRI

Aplikasi web manajemen persuratan Universitas Sriwijaya (lingkup satu universitas, banyak fakultas dan program studi) berbasis **Laravel 13**, **MySQL InnoDB (`utf8mb4`)**, **Blade**, dan **Tailwind CSS v4**.

Dokumen acuan:
- Spesifikasi fungsional & teknis: [ESurat_UNSRI_v2/Spesifikasi_ESurat_UNSRI_v2.md](ESurat_UNSRI_v2/Spesifikasi_ESurat_UNSRI_v2.md)
- Panduan kerja agen & konvensi lokal: [AGENTS.md](AGENTS.md)
- Backlog tugas (`T01`–`T32`): [TASKS.md](TASKS.md)
- Daftar risiko & bug (`R01`–`R32`): [BUGS.md](BUGS.md)

## Konvensi Penamaan

- **Tabel, kolom, index, dan helper domain** memakai **Bahasa Indonesia** (`unit`, `jabatan`, `pegawai`, `peran`, `izin`, `peran_izin`, `penugasan`, `delegasi`, `instruksi_disposisi`, `sifat_surat`, `status_surat`, `klasifikasi_surat`, `asal_surat`).
- **Tabel/kolom inti Laravel** (`users`, `sessions`, `cache`, `jobs`, `password_reset_tokens`, `id`, `created_at`, `updated_at`), nama file, nama class, dan hook framework tetap **Bahasa Inggris**.
- **Timestamp** disimpan dalam **UTC** (`APP_TIMEZONE=UTC`) dan ditampilkan dalam **Asia/Jakarta (WIB)** (`config/esurat.php`).
- **Teks antarmuka** menggunakan **Bahasa Indonesia**.

## Kebutuhan Lingkungan

- Target spesifikasi: **PHP 8.4**, **MySQL 8.4 LTS**
- Lingkungan lokal terverifikasi (Laragon): **PHP 8.3.6**, **MySQL 8.0.30**, **Composer 2.7.2**, **Node 24.15.0**, **Laravel 13.49.0**

## Instalasi Lokal

1. Salin konfigurasi lingkungan (tanpa kredensial produksi):
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
2. Buat database MySQL:
   ```sql
   CREATE DATABASE IF NOT EXISTS esurat_unsri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE IF NOT EXISTS esurat_unsri_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Jalankan migrasi dan seeder data master:
   ```powershell
   php artisan migrate
   php artisan db:seed --class=MasterDataSeeder
   ```
4. (Opsional untuk aset frontend) Pasang dependensi Node lalu build:
   ```powershell
   npm install
   npm run build
   ```

## Pengujian & Pemeriksaan Kode

- Jalankan seluruh test suite terhadap MySQL `esurat_unsri_testing`:
  ```powershell
  php artisan test
  ```
- Cek format kode (Laravel Pint):
  ```powershell
  php vendor/bin/pint --test
  ```
- Perbaiki format kode:
  ```powershell
  php vendor/bin/pint
  ```

## Status Implementasi Saat Ini

- **Selesai (`T01`–`T07`):**
  - `T01` — Fondasi MySQL strict mode (`utf8mb4`, InnoDB, UTC/WIB)
  - `T02` — Organisasi (`unit`, `jabatan`, validasi hirarki & siklus)
  - `T03` — Akun & RBAC (`pegawai`, `peran`, `izin`, `peran_izin`, `penugasan`, policy & gate)
  - `T04` — Autentikasi (`login`, `logout`, rate limit, middleware `aktif.sesi`, redaksi log)
  - `T05` — Delegasi (`delegasi`, kunci baris jabatan, cek tumpang tindih & siklus)
  - `T06` — Design system dasar (palet UNSRI `#D8B447`, komponen Blade dasar, halaman login, logo transparan)
  - `T07` — Data master (`instruksi_disposisi` 19 pilihan, `sifat_surat` 4 pilihan, `status_surat` 5 status, `klasifikasi_surat`, `asal_surat`)
- **Belum dikerjakan (`T08`–`T32`):** Lihat [TASKS.md](TASKS.md).

## Catatan Terbuka

- `node_modules` belum dipasang; `npm run build` dan uji browser lintas viewport (`360`, `768`, `1440` px + zoom `200%`) belum dijalankan.
- Verifikasi ulang terhadap target **PHP 8.4** dan **MySQL 8.4 LTS** wajib dilakukan di CI/produksi.
- Folder `ESurat_UNSRI_v2/` dijaga tetap utuh sebagai sumber kebenaran spesifikasi.
