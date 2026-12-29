# E-Surat UNSRI — Runbook Pemulihan, Backup, dan Rilis (Non-VPS / VPS)

Dokumen ini merangkum langkah operasional aman untuk rilis, pencadangan, pemulihan, dan *rollback* aplikasi **E-Surat UNSRI**.

## 1. Prasyarat Lingkungan Target
- Target spesifikasi: **PHP 8.4**, **MySQL 8.4 LTS** (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`, `strict => true`), Composer 2, Node 20+.
- Catatan lingkungan pengembangan lokal (Laragon): **PHP 8.3.6**, **MySQL 8.0.30** — wajib verifikasi ulang pada CI/staging PHP 8.4 + MySQL 8.4 LTS sebelum produksi.
- Zona waktu: simpan di **UTC** (`APP_TIMEZONE=UTC`), tampilkan di **Asia/Jakarta (WIB)** (`ESURAT_DISPLAY_TIMEZONE=Asia/Jakarta`).
- Variabel produksi wajib: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=info`, `FILESYSTEM_DISK=local`, `QUEUE_CONNECTION=database`.

## 2. Operasional Hosting Non-VPS (Shared Hosting / cPanel)
- **Notifikasi Web:** gunakan polling ringan ke `GET /notifikasi/belum-dibaca` (interval 30 detik); tidak memerlukan daemon WebSocket/Reverb.
- **Antrian `outbox` & WhatsApp:** pasang Cron Job setiap 1 menit:
  ```bash
  php /path/ke/artisan queue:work --stop-when-empty --tries=3 --max-time=50
  ```
- **Penyimpanan File Privat:** pastikan `storage/app/private` berada **di luar** `public_html` dan hanya diunduh melalui controller terotorisasi (`DocumentDownloadController`, `PublicTrackingController`).

## 3. Pencadangan Gabungan (Database + Berkas Privat)
Selalu cadangkan database dan penyimpanan privat **pada titik waktu yang sama**:
```bash
# 1. Backup database MySQL (InnoDB konsisten tanpa lock panjang)
mysqldump --single-transaction --routines --triggers -u <user> -p esurat_unsri > backup_esurat_YYYYMMDD.sql

# 2. Backup berkas privat
tar -czf backup_private_YYYYMMDD.tar.gz storage/app/private
```
Simpan arsip di lokasi terpisah yang terenkripsi; jangan menyimpan dump database atau file privat di dalam folder publik/git.

## 4. Uji Pemulihan (*Restore*)
1. Pulihkan dump ke database uji terpisah (`esurat_unsri_restore_test`), **jangan** langsung menimpa produksi.
2. Ekstrak `backup_private_YYYYMMDD.tar.gz` ke direktori staging terpisah.
3. Jalankan pemeriksaan konsistensi:
   - Cocokkan jumlah baris `surat`, `registrasi_fakultas`, `perpindahan_surat`, `surat_keluar`, `versi_dokumen`, `log_audit`.
   - Verifikasi checksum `SHA-256` sampel file privat terhadap kolom `versi_dokumen.sha256`.
   - Pastikan **tidak** ada `outbox` terkirim ulang saat aplikasi staging dihidupkan (`QUEUE_CONNECTION=sync` hanya di test, jangan di produksi).

## 5. Prosedur Rilis & Rollback
1. Aktifkan mode pemeliharaan (`php artisan down`).
2. Buat backup gabungan DB + file privat.
3. Jalankan `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
4. Mulai ulang queue worker (`php artisan queue:restart`).
5. Buka kembali aplikasi (`php artisan up`) dan cek `GET /up`, login, `/dashboard`, `/tugas-saya`, `/laporan/rekap-bulanan`, dan `/lacak`.
6. **Rollback bila gagal:** jalankan `php artisan down`, jalankan `php artisan migrate:rollback --step=<n> --force` (hanya bila migrasi aman di-rollback), kembalikan rilis kode sebelumnya, jalankan `php artisan queue:restart`, lalu `php artisan up`.

## 6. Daftar Asumsi Belum Terverifikasi (`UNVERIFIED`)
1. **Versi target runtime:** Uji lokal memakai PHP `8.3.6` & MySQL `8.0.30`; verifikasi PHP `8.4` & MySQL `8.4 LTS` masih menunggu CI/staging.
2. **Pemindaian antivirus eksternal:** `status_pindai` baru berupa metadata siap integrasi (ClamAV/layanan scan belum terhubung).
3. **Gateway WhatsApp produksi:** Baru menggunakan `FakeWhatsappProvider`; kredensial & webhook provider resmi belum diintegrasikan.
4. **Enam jenis register surat keluar tanpa bukti izin lama:** `surat_keterangan`, `surat_biasa_rektorat`, `surat_biasa_internal`, `surat_biasa_eksternal`, `surat_undangan`, dan `legalisir_ijazah` sengaja dipertahankan *view-only* hingga SOP resmi dikonfirmasi.
5. **Skala penuh beban produksi:** Load test **100.000 surat / 500.000 perpindahan / 50 sesi konkuren / 60s warmup + 10 mnt steady load**, `p50/p95/p99`, tampilan 500 baris, dan *Core Web Vitals* (`LCP`/`INP`/`CLS`) belum dijalankan di infrastruktur produksi/staging.
6. **Impor data lama asli:** `esurat:import-legacy` baru diuji dengan snapshot JSON sintetis (`U15`); rekonsiliasi terhadap dump DB legacy asli belum dilakukan.
7. **Uji visual manual lintas ukuran layar:** Tampilan baru (T21, T25, T28, T29) belum diaudit manual di browser pada `360`/`768`/`1440` px dan zoom `200%`.
8. **Stress-test konkuren multi-proses OS penuh:** Pengujian balapan dua koneksi terpisah sudah ada di `T10`; stress-test paralel multi-proses penuh untuk `T11`/`T12`/`T20`/`T23` masih perlu dijalankan pada staging.
