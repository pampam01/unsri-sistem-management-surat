# Pemetaan Arsitektur Lengkap — E-Surat FT UNSRI (`surat.ft.unsri.ac.id`)

Dokumen ini memetakan **seluruh sistem** berdasarkan pembacaan [GRAPH_REPORT.md](file:///d:/tugas%20kuliah/unsri/surat.ft.unsri.ac.id/surat.ft.unsri.ac.id/graphify-out/GRAPH_REPORT.md) ditambah pemindaian manual terhadap seluruh file PHP, `.htaccess`, CSS, laporan PDF, direktori upload, serta sub-aplikasi yang berada di dalam repo ini.

> [!NOTE]
> Aplikasi ini adalah **Aplikasi Tata Naskah Persuratan (E-Surat) Fakultas Teknik Universitas Sriwijaya** berbasis PHP prosedural + MySQL (`mysqli`) + template **NiceAdmin (Bootstrap v5.3.2)**. Kredensial database di `inc/conn.php` sengaja **disamarkan** dalam dokumen ini.

---

## 1. Yang Terbaca vs Tidak Terbaca oleh `graphify-out/`

### Yang terbaca (`graphify-out/graph.json`, `GRAPH_REPORT.md`, `graph.html`)
- Cakupan: **244 file kode** (root PHP, `inc/`, `mod/`, `js/`, `themes/`), ~128.653 kata.
- Hasil AST: **335 node, 151 edge, 249 komunitas** (100% `EXTRACTED`, 0 token LLM).
- Hanya **7 komunitas multi-node** yang terbentuk:
  - 6 komunitas dari **`js/jquery.min.js`** (library pihak ketiga yang ter-minify: `nodeName()`, `find()`, `matcherFromTokens()`, `select()`, `done()`, dll.) — menyumbang semua 10 *god nodes* dan semua 4 *surprising connections*.
  - 1 komunitas PHP dari [fungsi.php](file:///d:/tugas%20kuliah/unsri/surat.ft.unsri.ac.id/surat.ft.unsri.ac.id/inc/fungsi.php) (6 node: `formatBytes()`, `tanggal_indo()`, `tanggal_saja()`, `rupiah()`, `persen()`).

### Yang **tidak terbaca** oleh `graphify-out/`
1. **Relasi antar-file PHP prosedural** — `include`/`require`, routing `?mod=...`, redirect `header('location:...')`, form `action="admin.php?mod=...&act=..."`, dan join tabel SQL. Akibatnya **242 dari 243 file PHP berdiri sendiri** sebagai node tunggal.
2. **Direktori di luar cakupan AST awal**:
   - `report/` (453 file: cetak PDF via `Spipu\Html2Pdf` + `tecnickcom/tcpdf`)
   - `files/` (127 file PDF arsip aktif + `.htaccess` keamanan)
   - `lib/` (99 file: `phpqrcode`, `WebCodeCamJS`)
   - `assets/` (486 file: CSS/JS/SCSS/vendor NiceAdmin, Summernote, Bootstrap, dll.)
   - `vendor/` (947 file: `phpoffice/phpspreadsheet` dan dependensinya)
   - `img/` (2 file: `garuda.png`, `images.jpg`)
   - `prediksi/` (1.657 file: **aplikasi terpisah** untuk prediksi kekasaran/kekerasan permesinan)
   - `old/` (6.212 file: **snapshot backup penuh** aplikasi lama)
   - `.htaccess` (routing URL bersih & aturan blokir file statis sensitif)
   - `error_log` (~2,9 MB)
3. **178 file sensitif** yang otomatis dilewati `graphify`.

---

## 2. Struktur Web & Direktori Lengkap

```text
surat.ft.unsri.ac.id/
├── .htaccess                  # Rewrite URL bersih + blokir .txt/.html/.bak/.sql/.zip/.tar/.gz
├── index.php                  # Redirect otomatis ke /admin.php
├── login.php                  # Halaman login publik (username + MD5(user+paswd))
├── autentikasi.php            # Halaman verifikasi OTP 6 digit (tahap 2 login)
├── admin.php                  # Front-controller utama (cek session, query user+unit, render shell NiceAdmin)
├── searching.php              # Halaman publik pelacakan Surat Masuk berdasarkan No. Surat / No. Arsip
├── error_log                  # Log error PHP produksi (~2,93 MB)
│
├── inc/
│   ├── conn.php               # Koneksi MySQL (mysqli_connect, DB: lovs5233_5nr4t)
│   ├── fungsi.php             # Helper: formatBytes, tanggal_indo, tanggal_saja, rupiah, persen
│   └── logout.php             # session_destroy() -> redirect ke /login
│
├── themes/                    # Kerangka UI NiceAdmin
│   ├── header.php             # <head>, Google Fonts, Bootstrap/NiceAdmin/Summernote/DataTables CDN, jQuery
│   ├── navbar.php             # Topbar fixed: logo + inisial/nama unit, jam WIB, dropdown profil & Sign Out
│   ├── slidebar.php           # Sidebar kiri (menu role-based untuk Data Master)
│   ├── content.php            # Router dinamis: load mod/<mod>/admin/admin_<mod>.php (blokir "..")
│   ├── footer.php             # Copyright 2025 Fakultas Teknik UNSRI
│   ├── script_js.php          # Bundle JS (ApexCharts, Chart.js, ECharts, TinyMCE, Quill, DataTables, WebCodeCamJS, Summernote)
│   ├── normal_admin.php       # Fallback saat ?mod kosong -> redirect ke /dashboard
│   └── 404.php                # Halaman error 404
│
├── mod/                       # 37 folder (21 modul aktif + 16 folder backup/varian)
│   ├── dashboard/             # Ringkasan statistik, rekap bulanan, tabel semua surat masuk
│   ├── tugas_saya/            # Inbox disposisi khusus untuk pegawai yang sedang login
│   ├── surat_masuk/           # CRUD Surat Masuk, disposisi, draft/paraf/TTD, log, setting, cetak PDF
│   ├── [Data Master - 8 mod]  # asal, disposisi, klasifikasi, peran, sifat, status, pegawai, users
│   ├── [Surat Keluar - 11]    # sk_dekan, surat_tugas_biasa, surat_edaran, surat_keterangan,
│   │                          # surat_biasa_rektorat, surat_internal, surat_eksternal,
│   │                          # surat_undangan, berita_acara, skpi, legalisir_ijazah
│   └── [Backup/Varian - 15]   # *_1, surat_masuk_2, surat_masuk_adm (salinan lama, tidak dirutekan .htaccess)
│
├── report/                    # Generator PDF (Html2Pdf + TCPDF)
│   ├── disposisi.php          # Wrapper PDF A4 Portrait -> cetak/r_disposisi.php
│   ├── cetak_rekap_sm.php     # Wrapper PDF A4 Landscape -> cetak/r_rekap_sm.php
│   ├── cetak/
│   │   ├── r_disposisi.php    # Template Lembar Disposisi Surat (kop FT UNSRI + tabel riwayat disposisi)
│   │   └── r_rekap_sm.php     # Template Rekapitulasi Surat Masuk & Keluar tahunan
│   ├── css/
│   └── vendor/                # spipu/html2pdf, tecnickcom/tcpdf
│
├── files/                     # Penyimpanan file upload + proteksi .htaccess (Options -Indexes, blokir eksekusi skrip)
│   ├── surat_masuk/           # 103 file (scan PDF surat masuk)
│   ├── surat_paraf/           # 17 file (PDF surat diparaf)
│   ├── surat_draft/           # 10 file (DOCX draft surat balasan)
│   ├── surat_ttd/             # 9 file (PDF surat final bertanda tangan)
│   └── [11 folder keluar]     # berita_acara, legalisir_ijazah, skpi, surat_biasa_rektorat, surat_edaran,
│                              # surat_eksternal, surat_internal, surat_keputusan, surat_keterangan,
│                              # surat_tugas_biasa, surat_undangan (masing-masing saat ini 1 file = .htaccess)
│
├── assets/                    # Aset statis NiceAdmin (css, scss, js, img, vendor)
├── js/                        # jquery.min.js (1 file)
├── img/                       # garuda.png, images.jpg (kop surat PDF)
├── lib/                       # phpqrcode & WebCodeCamJS (QR/barcode library)
├── vendor/                    # phpoffice/phpspreadsheet (tidak dipakai langsung di core mod aktif)
├── tmp/                       # Direktori sementara
├── graphify-out/              # Output AST graphify
├── prediksi/                  # Sub-aplikasi TERPISAH (DB: topb8223_prediksi_ade)
└── old/                       # Backup penuh sistem lama (DB: lovs5233_5nr4t_old)
```

### Peta Routing URL (`.htaccess`)

| URL Bersih | Target Internal | Keterangan |
|---|---|---|
| `/login` | `login.php` | Form login |
| `/auth` | `autentikasi.php` | Verifikasi OTP |
| `/exit` | `inc/logout.php` | Logout & destroy session |
| `/search` | `searching.php` | Pencarian surat publik |
| `/admin` | `admin.php` | Front controller (fallback ke `/dashboard`) |
| `/dashboard` | `admin.php?mod=dashboard` | Dashboard utama |
| `/tugas_saya` | `admin.php?mod=tugas_saya` | Inbox disposisi user aktif |
| `/surat_masuk` | `admin.php?mod=surat_masuk` | Manajemen surat masuk |
| `/asal`, `/disposisi`, `/klasifikasi`, `/peran`, `/sifat`, `/status` | `admin.php?mod=<nama>` | Data Master referensi |
| `/pegawai`, `/users` | `admin.php?mod=pegawai` / `users` | Data pegawai & pengguna sistem |
| `/sk` | `admin.php?mod=sk_dekan` | SK Dekan FT |
| `/st_biasa` | `admin.php?mod=surat_tugas_biasa` | Surat Tugas Biasa |
| `/se` | `admin.php?mod=surat_edaran` | Surat Edaran |
| `/sket` | `admin.php?mod=surat_keterangan` | Surat Keterangan |
| `/sb_rektorat` | `admin.php?mod=surat_biasa_rektorat` | Surat Biasa (Ke Rektorat) |
| `/sb_internal` | `admin.php?mod=surat_internal` | Surat Biasa Internal dalam Fakultas |
| `/sb_eksternal` | `admin.php?mod=surat_eksternal` | Surat Biasa Eksternal |
| `/undangan` | `admin.php?mod=surat_undangan` | Surat Undangan |
| `/ba` | `admin.php?mod=berita_acara` | Berita Acara |
| `/skpi` | `admin.php?mod=skpi` | SKPI |
| `/leges` | `admin.php?mod=legalisir_ijazah` | Legalisir Ijazah |
| `/daftar`, `/lupa-password`, `/recovery`, `/sent_activation`, `/e(*)f2`, `/versi`, `/menu`, `/*.html` | File/modul tidak ada di root | **Rute sisa template** (akan 404 di app utama; beberapa hanya ada di `prediksi/`) |

---

## 3. Arsitektur Alur Aplikasi & Disposisi Surat Masuk

```mermaid
flowchart TD
    A["index.php"] --> B["admin.php"]
    B -->|Belum ada session otp| C["login.php"]
    C -->|"POST user + paswd<br/>md5(user.paswd) & status=1"| D["Generate OTP 6 digit<br/>simpan ke mod_user.otp"]
    D --> E["autentikasi.php (/auth)<br/>Verifikasi OTP"]
    E -->|"OTP cocok -> set $_SESSION['otp']"| F["admin.php?mod=dashboard"]
    C -.->|"Link 'Cari Surat'"| S["searching.php (/search)<br/>Lacak No. Surat / No. Arsip"]

    F --> SM["Surat Masuk (/surat_masuk)<br/>INSERT mod_surat_masuk (id_status=2)"]
    SM -->|"Upload PDF"| FM["files/surat_masuk/"]
    SM -->|"Disposisi -> INSERT mod_disposisi<br/>UPDATE id_status=3, id_dispo2"| TS["Tugas Saya (/tugas_saya)<br/>Diterima user tujuan"]
    TS -->|"Upload Draft (.docx)"| FD["files/surat_draft/ -> mod_draft_surat"]
    TS -->|"Upload Paraf (.pdf)"| FP["files/surat_paraf/ -> mod_paraf_surat"]
    TS -->|"Upload TTD Final (.pdf)"| FT["files/surat_ttd/ -> mod_ttd_surat"]
    TS -->|"Teruskan ulang"| TS
    SM -->|"Admin ubah status"| ST["4: Diarsipkan / 5: Selesai / Dikembalikan"]
    SM -->|"Cetak PDF"| R1["report/disposisi.php<br/>report/cetak_rekap_sm.php"]
```

### Status Surat Masuk (`tbl_status` — dipakai di `crud.php` & `r_rekap_sm.php`)
| `id_status` | Nama (dari `r_rekap_sm.php`) | Perilaku di Aplikasi |
|---|---|---|
| `2` | **Diproses** | Status awal saat surat masuk dibuat/diubah. Tombol Kirim, Edit, dan Hapus masih aktif. |
| `3` | **Diteruskan** | Di-set otomatis saat surat didisposisikan (`create_dispo`). Muncul di `Tugas Saya` penerima & dihitung pada tabel *Jumlah Surat terdisposisi* di Dashboard. |
| `4` | **Diarsipkan** | Disembunyikan dari `Tugas Saya` & tombol forward non-admin dikunci. |
| `5` | **Selesai** | Disembunyikan dari `Tugas Saya` & tombol forward non-admin dikunci. |
| *(lainnya)* | **Dikembalikan** | Ditampilkan di rekapitulasi PDF (`r_rekap_sm.php`), ID pastinya diambil dari isi tabel `tbl_status` di DB. |

### 19 Opsi Checklist `isi_dispo_1` s.d. `isi_dispo_19` (pada modal Disposisi)
1. Untuk Diproses Segera
2. Untuk Diproses Sesuai Aturan
3. Untuk Di telaah & Di Pelajari
4. Untuk Diselesaikan
5. Untuk Dijawab
6. Untuk Disimpan
7. Untuk Dipedomani
8. Untuk Dilaksanakan
9. Untuk Diperhatikan
10. Untuk Diketahui
11. Siapkan Konsep Jawaban
12. Setuju
13. Untuk Dimanfaatkan
14. Dihadiri
15. Ucapan Selamat
16. Harap Tanggapan
17. Untuk diedarkan
18. Untuk Diolah
19. Mewakili

---

## 4. Tingkatan User / Role (`mod_user.level`)

Berdasarkan [admin_users.php](file:///d:/tugas%20kuliah/unsri/surat.ft.unsri.ac.id/surat.ft.unsri.ac.id/mod/users/admin/admin_users.php) dan [create.php](file:///d:/tugas%20kuliah/unsri/surat.ft.unsri.ac.id/surat.ft.unsri.ac.id/mod/users/admin/action/create.php), terdapat **7 tingkatan user**:

| No | `level` | Badge UI (di `/users`) | Perbedaan Hak Akses Nyata di Kode |
|---|---|---|---|
| 1 | `Administrator` | Hijau (`bg-success`) | **Akses penuh**: melihat menu **Data Master** di sidebar (`asal`, `disposisi`, `klasifikasi`, `peran`, `sifat`, `status`, `pegawai`, `users`, plus link mati `surat_masuk_reset`). Satu-satunya role yang lolos query guard `level='Administrator'` di seluruh modul Data Master dan satu-satunya yang melihat tombol **ubah status manual** (`#status`) di `Surat Masuk`. |
| 2 | `Dekan` | Kuning (`bg-warning`) | Akses Dashboard, Tugas Saya, Surat Masuk (bisa disposisi + checklist 19 opsi, draft, paraf, TTD), dan semua 11 modul Surat Keluar. Tidak melihat menu Data Master. |
| 3 | `Wakil Dekan` | Kuning (`bg-warning`) | Sama secara pengecekan kode dengan `Dekan`. |
| 4 | `Koor TU` | Biru (`bg-primary`) | Sama secara pengecekan kode dengan `Dekan` / `Wakil Dekan`. |
| 5 | `Subko TU` | Merah (`bg-danger`) | Sama secara pengecekan kode dengan `Dekan` / `Wakil Dekan`. |
| 6 | `Admin Simak TU` | Hitam (`bg-black`) | Sama secara pengecekan kode dengan `Dekan` / `Wakil Dekan`. |
| 7 | `PPID` | Hitam (`bg-black`) | Sama seperti user non-admin lain, **kecuali** pada modal Disposisi (`fwd.php` & `fwd_status.php`): blok checklist **19 opsi Isi Disposisi disembunyikan** (`if ($data1['level']!="PPID")`), sehingga PPID hanya memilih tujuan penerusan dan mengisi catatan / unggah file. |

### Mekanisme Autentikasi & Session
1. **`login.php`**: Cek `mod_user` dengan `user = '$admin_name'`, `paswd = md5($user.$paswd)`, dan `status = 1` (Aktif). Jika cocok, generate `rand(100000,999999)` ke `mod_user.otp`, simpan `$_SESSION['user']`, `$_SESSION['paswd']`, `$_SESSION['email']`, lalu redirect ke `/auth`.
2. **`autentikasi.php`**: Menampilkan kode OTP langsung di judul kartu form (`<?php echo $row['otp']; ?>`), lalu mencocokkannya dengan input `otp` user. Jika cocok, set `$_SESSION['otp']` lalu redirect ke `/dashboard`.
3. **`admin.php`**: Validasi `$_SESSION['otp']` dan melakukan `INNER JOIN` antara `mod_user`, `mod_pegawai` (`id_peg`), dan `tbl_unit` (`tbl_unit.idUnit = mod_user.kd_unit`). Pembuatan user baru di `mod/users/admin/function/crud.php` selalu memberi default `kd_unit = 50`.
4. **Catatan penting otorisasi**: Di modul `dashboard`, `tugas_saya`, `surat_masuk`, dan 11 modul surat keluar, **tidak ada pemisahan akses antar `Dekan`, `Wakil Dekan`, `Koor TU`, `Subko TU`, dan `Admin Simak TU`** di level kode PHP — semuanya dapat mengakses modul tersebut. Perbedaan alur kerja mereka terjadi lewat **tujuan disposisi (`id_peran_dispo`)** per pegawai.

---

## 5. Database & Skema Lengkap

### Database Utama: `lovs5233_5nr4t` (MySQL / `mysqli`)
Terdapat **28 tabel** (19 tabel `mod_*` + 9 tabel `tbl_*`):

```mermaid
erDiagram
    mod_pegawai ||--o| mod_user : "id_peg"
    tbl_unit ||--o{ mod_user : "idUnit = kd_unit"
    mod_user ||--o{ mod_admin_menu : "id_user = hak_akses"

    tbl_asal ||--o{ mod_surat_masuk : "id_asal"
    tbl_sifat ||--o{ mod_surat_masuk : "id_sifat"
    tbl_klasifikasi ||--o{ mod_surat_masuk : "id_klasifikasi"
    tbl_status ||--o{ mod_surat_masuk : "id_status"
    tbl_peran ||--o{ mod_surat_masuk : "id_peran = tujuan"
    mod_pegawai ||--o{ mod_surat_masuk : "id_dispo1 / id_dispo2"

    mod_surat_masuk ||--o{ mod_disposisi : "id_arsip_in"
    mod_pegawai ||--o{ mod_disposisi : "id_peran / id_peran_dispo"
    mod_surat_masuk ||--o{ mod_draft_surat : "id_arsip_in"
    mod_surat_masuk ||--o{ mod_paraf_surat : "id_arsip_in"
    mod_surat_masuk ||--o{ mod_ttd_surat : "id_arsip_in"
```

#### A. Tabel Sistem, Pengguna & Konfigurasi (5 tabel)
| Tabel | Kolom yang Teridentifikasi di Kode | Fungsi |
|---|---|---|
| `mod_user` | `id_user` (PK), `id_peg` (FK), `user`, `paswd` (MD5 `user.paswd`), `level`, `status` (1=Aktif, 0=Tidak Aktif), `email`, `kd_unit` (default `50`), `otp`, `parameter_tahun`, `parameter_tgl_awal`, `parameter_tgl_akhir`, `limit_data`, `status_data`, `filter_posisi_surat` | Akun login, role, OTP, dan **preferensi filter per user** pada tabel Surat Masuk |
| `mod_pegawai` | `id_peg` (PK), `nm_pegawai`, `no_hp` | Data pegawai (catatan: `id_peg=1` & `id_peg=189` dikecualikan di dropdown disposisi & widget dashboard) |
| `mod_admin_menu` | `menu`, `hak_akses` (FK ke `mod_user.id_user`) | Registry judul & breadcrumb modul (di-JOIN pada hampir setiap halaman modul) |
| `tbl_unit` | `idUnit` (PK), `inisial`, `namaUnit` | Identitas unit di header/navbar (FK dari `mod_user.kd_unit`) |
| `tbl_versi` | `id_versi` (PK), `thn_ke`, `bln`, `tgl` | Versi aplikasi yang tampil di halaman `login.php` & `autentikasi.php` |

#### B. Tabel Referensi / Master Data (7 tabel)
| Tabel | Kolom yang Teridentifikasi di Kode | Fungsi |
|---|---|---|
| `tbl_asal` | `id_asal` (PK), `no_asal`, `kd_asal`, `desc_asal`, `ket_asal` | Master instansi/asal surat (`id_asal=0` = input bebas via kolom `lainnya`) |
| `tbl_disposisi` | `id_disposisi` (PK), `no_disposisi`, `kd_disposisi`, `isi_disposisi`, `ket_disposisi` | Master teks disposisi (saat ini form disposisi masih hardcode 19 checkbox) |
| `tbl_klasifikasi` | `id_klasifikasi` (PK), `kd_klasifikasi`, `kd_surat`, `klasifikasi`, `desc_klasifikasi` | Kode klasifikasi persuratan |
| `tbl_peran` | `id_peran` (PK), `kd_peran`, `nm_peran`, `no_wa`, `ket_peran` | Jabatan/unit tujuan surat masuk |
| `tbl_sifat` | `id_sifat` (PK), `no_sifat`, `kd_sifat`, `desc_sifat`, `ket_sifat` | Sifat surat (Biasa, Rahasia, Segera, dll.) |
| `tbl_status` | `id_status` (PK), `no_status`, `kd_status`, `desc_status`, `ket_status` | Status siklus hidup surat masuk |
| `tbl_bulan` | `id_bulan` (PK), `nm_bulan`, `tgl_awal`, `tgl_akhir` | Rentang tanggal bulanan untuk rekap Dashboard & PDF `r_rekap_sm.php` |

#### C. Tabel Surat Masuk & Alur Disposisi (5 tabel)
| Tabel | Kolom yang Teridentifikasi di Kode | Fungsi |
|---|---|---|
| `mod_surat_masuk` | `id_arsip_in` (PK), `no_arsip_in` (auto `%05d`), `tgl_diterima`, `id_asal`, `lainnya`, `id_sifat`, `no_surat`, `tgl_surat`, `perihal`, `id_klasifikasi`, `tujuan` (`tbl_peran.id_peran`), `id_dispo`, `id_dispo1` (operator penginput), `id_dispo2` (penerima disposisi terakhir), `id_status`, `file_in` (PDF di `files/surat_masuk/`) | Tabel transaksi utama surat masuk |
| `mod_disposisi` | `id_dispo` (PK), `id_arsip_in` (FK), `id_peran` (pengirim), `id_peran_dispo` (penerima), `tgl_dikirim_dispo`, `tgl_diterima_dispo`, `isi_dispo_1`..`isi_dispo_19`, `catatan` | Riwayat berantai setiap disposisi surat masuk |
| `mod_draft_surat` | `id_arsip_in` (FK), `id_peran_draft` (`id_peg`), `nm_file_draft` (`.docx`), `tgl_kirim_draft` | Unggahan draft surat balasan (`files/surat_draft/`) |
| `mod_paraf_surat` | `id_arsip_in` (FK), `id_peran_paraf` (`id_peg`), `nm_file_paraf` (`.pdf`) | Unggahan surat berparaf (`files/surat_paraf/`) |
| `mod_ttd_surat` | `id_arsip_in` (FK), `id_peran_ttd` (`id_peg`), `nm_file_ttd` (`.pdf`) | Unggahan surat final bertanda tangan (`files/surat_ttd/`) — juga di-JOIN oleh `searching.php` |

#### D. Tabel Surat Keluar (11 tabel — skema identik)
Semua 11 tabel surat keluar memakai struktur kolom yang **seragam**:
`id_arsip_out` (PK), `no_arsip_out`, `no_surat`, `perihal`, `tgl_surat`, `pengambil_no`, `pembuat_surat`, `permintaan`, `penandatangan`, `file_out`.

| Modul (`mod/`) | Rute URL | Nama Tabel DB | Label Menu |
|---|---|---|---|
| `sk_dekan` | `/sk` | `mod_surat_keluar` | SK Dekan FT |
| `surat_tugas_biasa` | `/st_biasa` | `mod_surat_tugas_biasa` | Surat Tugas Biasa |
| `surat_edaran` | `/se` | `mod_surat_edaran` | Surat Edaran |
| `surat_keterangan` | `/sket` | `mod_surat_keterangan` | Surat Keterangan |
| `surat_biasa_rektorat` | `/sb_rektorat` | `mod_surat_biasa_rektorat` | Surat Biasa (Ke Rektorat) |
| `surat_internal` | `/sb_internal` | `mod_surat_internal` | Surat Biasa Internal dalam Fakultas |
| `surat_eksternal` | `/sb_eksternal` | `mod_surat_eksternal` | Surat Biasa Eksternal |
| `surat_undangan` | `/undangan` | `mod_surat_undangan` | Surat Undangan |
| `berita_acara` | `/ba` | `mod_surat_berita_acara` | Berita Acara |
| `skpi` | `/skpi` | `mod_surat_skpi` | SKPI |
| `legalisir_ijazah` | `/leges` | `mod_legalisir_ijazah` | Legalisir Ijazah |

### Database Sub-Aplikasi / Backup (di luar aplikasi utama)
- **`lovs5233_5nr4t_old`** — dipakai oleh folder backup `old/` (identik daftar modulnya dengan `mod/` saat ini).
- **`topb8223_prediksi_ade`** — dipakai oleh sub-aplikasi **`prediksi/`** (24 tabel: `mod_admin_menu`, `mod_control_seleksi`, `mod_hasil_nk`, `mod_pegawai`, `mod_user`, `tbl_cairanpotong`, `tbl_cepat_potong`, `tbl_dalammakan`, `tbl_diameterpahat`, `tbl_fasilitasi`, `tbl_gerakmakan`, `tbl_instansi`, `tbl_jmh_flutepahat`, `tbl_jns_mesin`, `tbl_jnspahat`, `tbl_material`, `tbl_panjang_pahat`, `tbl_rpm`, `tbl_sesi`, `tbl_sudut_helixpahat`, `tbl_tekniklumas`, `tbl_tilok`, `tbl_unit`, `tbl_versi`).

---

## 6. Tata Letak UI Lengkap (NiceAdmin Bootstrap v5.3.2)

### Sistem Desain (dari `assets/css/style.css` & `themes/header.php`)
- **Font**: `Open Sans` (body), `Nunito`, `Poppins` (`card-title` / heading).
- **Palet warna**:
  - Background halaman: `#f6f9ff` (biru sangat muda)
  - Teks utama: `#444444`
  - Biru tua heading / sidebar non-aktif: `#012970`
  - Aksen biru aktif sidebar: `#4154f1` (background `#f6f9ff`)
  - Header & card: `#ffffff` dengan bayangan halus `rgba(1, 41, 112, 0.1)`
- **Dimensi kerangka tetap**:
  - Topbar (`.header`): `height: 60px`, fixed-top, z-index `997`.
  - Sidebar (`.sidebar`): `width: 300px`, fixed kiri `top: 60px; bottom: 0`, scrollable, dapat di-collapse via tombol hamburger (`.toggle-sidebar-btn`).
  - Konten utama (`#main`): `margin-top: 60px`, `padding: 20px 30px` (mobile `20px`).
  - Kartu (`.card`): `border: none; border-radius: 5px; margin-bottom: 30px`.

### Wireframe Halaman Utama

#### A. Shell Admin (`admin.php`)
```text
+------------------------------------------------------------------------+
| [Logo] INISIAL / namaUnit  [≡]          Senin, dd mmmm yyyy - HH:ii:ss |
|                                                  [Avatar] nm_pegawai ▾ |
+------------------------+-----------------------------------------------+
| SIDEBAR (300px)        | #main (margin-top: 60px, padding: 20px 30px)  |
|  ▪ Dashboard           |                                               |
|  ▾ Data Master*        |   Pagetitle (H1) + Breadcrumb: Home / <Modul> |
|     ○ Asal Surat       |   -----------------------------------------   |
|     ○ Disposisi        |                                               |
|     ○ Klasifikasi      |   [Konten modul: Card / Widget / DataTable]   |
|     ○ Peran            |                                               |
|     ○ Sifat Surat      |                                               |
|     ○ Status Surat     |                                               |
|     ○ Reset Surat*     |                                               |
|     ○ Pegawai          |                                               |
|     ○ Pengguna Sistem  |                                               |
|  ▪ Tugas Saya          |                                               |
|  ▪ Surat Masuk         |                                               |
|  ▾ Surat Keluar        |                                               |
|     ○ SK Dekan FT      |                                               |
|     ○ Surat Tugas...   |                                               |
|     ○ ... (11 item)    |   -----------------------------------------   |
|                        |   Footer: Copyright © 2025 FT UNSRI           |
+------------------------+-----------------------------------------------+
* Data Master hanya tampil jika $data['level'] == "Administrator".
```

#### B. Halaman Dashboard (`/dashboard`)
```text
[Row 1]  [ Card: Surat Masuk | <Tahun> (total + hari ini) ] [ Card: Surat Keluar | <Tahun> (gabungan 11 tabel + hari ini) ]

[Row 2]  [ col-md-4 ]                                     [ col-md-8 ]
         +----------------------------------------+       +----------------------------------------------------+
         | Tabel: Surat terdisposisi per Pegawai  |       | Tabel: Jumlah Surat Masuk Per Bulan (tbl_bulan)    |
         | (id_status=3, exclude id_peg 1 & 189)  |       +----------------------------------------------------+
         +----------------------------------------+       +----------------------------------------------------+
         | Tabel: Jumlah Surat per Status         |       | Tabel: Jumlah Surat Keluar Per Bulan               |
         | (semua baris tbl_status)               |       | (11 kolom jenis surat + kolom Jumlah + footer)     |
         +----------------------------------------+       +----------------------------------------------------+

[Row 3]  [ col-md-12 ]
         +------------------------------------------------------------------------------------------------------+
         | DataTable: Daftar Surat Masuk                                                                        |
         | Kolom: Tgl Masuk | No Surat | Asal | Sifat | Status | Posisi (badge) | Operator | Umur Surat (badge) |
         +------------------------------------------------------------------------------------------------------+
```

#### C. Halaman Surat Masuk (`/surat_masuk`) & Tugas Saya (`/tugas_saya`)
- Toolbar atas kartu: tombol **+ Data** (`#create`), **Cetak** (`#print` — embed PDF `report/cetak_rekap_sm.php`), **Pengaturan** (`#setting` — filter tanggal, status, posisi, limit data tersimpan di `mod_user`). *(Di `Tugas Saya` tidak ada tombol toolbar — langsung tabel inbox pribadi).*
- Tabel DataTable `table-hover text-nowrap table-bordered table-sm` dengan 14 kolom:
  `Aksi | Umur Surat | No Arsip | Diterima | Asal Surat | Sifat Surat | No Surat | Perihal | Tanggal Surat | Klasifikasi | Tujuan | Posisi Surat | Operator | Status Surat`.
- Tombol aksi per baris (modal Bootstrap `modal-xl` / `modal-lg`):
  - **Eye** (`#read`): accordion *Informasi Surat* + timeline *Informasi Disposisi* + preview file.
  - **Info** (`#log`): log histori surat.
  - **Printer** (`#print_dispo`): embed PDF `report/disposisi.php?id_arsip_in=...` (tampil jika sudah ada disposisi).
  - **Send kuning** (`#send`): modal Disposisi multi-form (**Teruskan**, 19 checkbox isi disposisi kecuali `PPID`, **Upload Draft `.docx`**, **Upload Paraf `.pdf`**, **Upload TTD `.pdf`**).
  - **Pencil hijau** (`#update`) & **Trash merah** (`#delete`): hanya tampil saat `id_status == 2`.
  - **Send merah** (`#status`): khusus `Administrator` untuk ubah status & edit disposisi (`fwd_status.php`).

#### D. Halaman Pengguna (`/users`)
- Layout `col-md-9` (kiri: toolbar `+ User` & `Info`, DataTable `# | Nama Pegawai | Username | Role (badge warna) | Aksi`) + `col-md-3` (kanan: 2 kartu widget jumlah **Pengguna Aktif** dan **Pengguna Tidak Aktif**).

#### E. Halaman 11 Modul Surat Keluar & Data Master
- Pola seragam `col-md-12` full-width: pagetitle + breadcrumb → card berisi tombol `+ Data` → DataTable dengan kolom tombol aksi (`Delete`, `Read`, `Update` berbasis modal Bootstrap per baris).
- Kolom DataTable 11 Surat Keluar: `No | Aksi | Nomor Surat | Tentang | Tanggal Surat | Pengambil Nomor | Pembuat Naskah | Atas Permintaan | Penandatangan`.

#### F. Halaman Publik (tanpa sidebar/navbar)
- **`login.php`**: Background gelap (`bg-dark`), logo FT UNSRI di tengah, judul *"APLIKASI TATA NASKAH PERSURATAN"*, card kuning (`bg-warning bg-gradient`), input Username + Password, tombol hijau `Login`, link **Cari Surat** (`/search`), label versi dari `tbl_versi`.
- **`autentikasi.php`**: Layout identik `login.php`, menampilkan **kode OTP 6 digit langsung di layar** (`fs-1`), input `number` OTP, tombol `Enter`.
- **`searching.php`**: Layout 2 kolom — kiri (`col-md-4`) kotak pencarian Nomor Surat / Nomor Arsip, kanan (`col-md-8`) tabel hasil pelacakan posisi & status surat lengkap dengan tautan unduh `files/surat_ttd/<nm_file_ttd>`.

---

## 7. Sub-Aplikasi Terpisah di Dalam Repo

### `prediksi/` (bukan bagian dari E-Surat)
- Aplikasi NiceAdmin terpisah dengan database sendiri: **`topb8223_prediksi_ade`**.
- Fitur: prediksi/pencarian parameter **permesinan & kekerasan/kekasaran material** (`data_material`, `data_rpm`, `data_gerak_makan`, `data_kedalaman_makan`, `data_cairan_pemotong`, `data_diameter_pahat`, `data_jenis_mesin`, `data_jenis_pahat`, `data_jumlah_flute_pahat`, `data_kecepatan_potong`, `data_panjang_pahat`, `data_sudut_helix_pahat`, `data_teknk_pelumasan`, `import_nilai_kekerasan`, `search_kekasaran`, `search_permesinan`).
- Level user hanya 2: `Administrator` dan `Viewer`.
- Menggunakan `phpoffice/phpspreadsheet ^2.0` (`import.php`, `Format.xlsx`) serta punya halaman `register.php`, `forgot-password.php`, `new-password.php`.

### `old/`
- Salinan penuh aplikasi E-Surat versi sebelumnya (6.212 file, DB: `lovs5233_5nr4t_old`). Daftar direktori `old/mod/` identik dengan `mod/` saat ini.

---

## 8. Temuan Bug, Celah Keamanan & Anomali Kode

> [!CAUTION]
> Item di bawah ini ditemukan langsung selama pembacaan kode — sangat penting jika aplikasi ini masih aktif di produksi atau sedang diaudit untuk tugas/pengembangan.

1. **Keamanan Autentikasi & OTP**:
   - `autentikasi.php` menampilkan angka OTP **secara langsung di HTML** (`$row['otp']`), sehingga tidak berfungsi sebagai verifikasi 2FA sesungguhnya.
   - Password memakai **`md5($user . $paswd)`** (bukan `password_hash()`).
   - Kredensial DB tersimpan plaintext di `inc/conn.php`, `prediksi/inc/conn.php`, dan `old/inc/conn.php`.
2. **SQL Injection & XSS luas**:
   - Hampir seluruh query di `admin.php`, `searching.php`, `mod/*/admin/*.php`, `mod/*/function/crud.php`, dan `report/cetak/r_disposisi.php` menyisipkan `$_POST`/`$_GET` langsung ke string SQL tanpa prepared statement, dan menampilkan output DB tanpa `htmlspecialchars()`.
3. **Upload File Tanpa Validasi Tipe Server-Side**:
   - `crud.php` langsung menjalankan `move_uploaded_file()` berdasarkan nama file asli (hanya menghapus spasi). Atribut `accept=".pdf"` / `accept=".docx"` hanya berlaku di browser. Untungnya direktori `files/` sudah dilengkapi `.htaccess` untuk memblokir eksekusi `.php`/skrip.
4. **Bug & Kode Mati**:
   - **Link rusak di sidebar**: `themes/slidebar.php` menautkan ke `surat_masuk_reset`, tetapi tidak ada rewrite rule maupun folder `mod/surat_masuk_reset/`.
   - **Bug `mod/surat_masuk/admin/function/crud.php` (branch `update`)**: urutan variabel terbalik (`$vfile_upload = $vdir_upload . $nama_file_unik;` dipakai **sebelum** `$vdir_upload` diisi!).
   - **Bug `mod/surat_masuk/admin/function/crud1.php`**: syntax error PHP (`str_replace(" ", "-" $nama_file)` kurang koma). File ini tampaknya versi cadangan dan tidak di-`include`.
   - **Bug `mod/users/admin/function/crud.php` (branch `update`)**: jika admin mengubah data user tanpa mengisi password baru, password akan tertimpa menjadi `md5($user . "")`. Branch `set_parameter` juga masih merujuk ke redirect sisa proyek lain (`pengeluaran_keuangan`).
   - **Bug `searching.php`**: memakai `INNER JOIN mod_ttd_surat`, sehingga surat masuk yang **belum memiliki file TTD final tidak akan muncul** di hasil pencarian publik.
   - **Bug `mod/surat_masuk/admin/action/fwd.php` & `read.php`**: di `admin_surat_masuk.php` baris 129-130 memakai variabel `$row['tgl_diterima_dispo']` yang tidak terdefinisi (seharusnya `$r1`), dan kondisi `elseif ($r['tgl_diterima']==$r['tgl_diterima'])` selalu bernilai `true`.
   - **Bug `report/cetak/r_rekap_sm.php` & `r_disposisi.php`**: di `report/cetak_rekap_sm.php` nama file output tertulis `'Disposisi.pdf'` (copy-paste dari `disposisi.php`).
   - **Bug `themes/script_js.php`**: masih memuat `WebCodeCamJS` yang redirect ke route `'bmn'` (sisa aplikasi aset/BMN sebelumnya) dan referensi `plugins/chart.js/Chart.min.js` yang tidak ada di root, serta duplikasi jQuery (lokal di `header.php` + CDN jQuery 3.7.0 di `script_js.php`).
   - **Bug `mod/surat_masuk/admin/admin_surat_masuk.php` & `mod/dashboard`**: query `SELECT * FROM mod_admin_menu ...` tidak selalu memfilter `user='$user'` (misalnya di `dashboard`, `tugas_saya`, `sk_dekan`).
   - **Hardcoded pengecualian**: `WHERE id_peg!=1 AND id_peg!=189` muncul di `dashboard` dan `fwd.php`.
   - **Folder duplikat**: 15 folder `mod/*_1`, `surat_masuk_2`, `surat_masuk_adm` serta `old/` (6.212 file) masih berada di dalam webroot.
