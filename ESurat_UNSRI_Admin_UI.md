---
name: esurat-unsri-admin-ui
description: Gunakan untuk mengaudit, menyelaraskan, mengimplementasikan atau menguji UI admin E-Surat FT UNSRI V2, terutama kesamaan letak tombol, dialog dan gulir dengan UI lama, Data Master, Kelola Sistem, posisi tombol Surat Masuk dan perbedaan akses Super Admin, PPID dan pemegang surat.
---

# Antarmuka administrasi E-Surat UNSRI

Gunakan bersama esurat-unsri dan Spesifikasi_ESurat_UNSRI_v2.md. Pertahankan keputusan terbaru pemilik proses. Gunakan panduan ini untuk mengatur antarmuka. Ikuti kebijakan domain induk untuk akses dan perubahan data.

## Mulai dari bukti

1. Tentukan apakah tugas berupa pemeriksaan atau implementasi. Untuk pemeriksaan, jangan mengubah data maupun kode. Baca AGENTS.md, status Git, TASKS.md, BUGS.md, routes/web.php, middleware, Policies, Blade, komponen dan pengujian relevan. Cocokkan rute dengan php artisan route:list di proyek yang tersedia.
2. Bedakan situs lama, demo lokal dan target V2. Pastikan aplikasi, jabatan, fakultas dan ukuran layar sesuai sebelum membandingkan. Gunakan akun demo hanya di aplikasi lokal yang telah dikenali. Jangan menyimpan kata sandi, sesi, QR, OTP atau isi surat. Hormati MFA. Jika hanya halaman login terlihat, tandai layar internal belum terverifikasi.
3. Untuk tiap layar catat sumber, peran, URL, lebar, urutan tab, posisi relatif terhadap judul/filter/tabel, label, urutan fokus, syarat tampil dan tujuan setiap tombol. Ambil bukti sebelum dan sesudah dengan data sintetis atau disamarkan. Tandai tiap temuan sebagai Teramati, Spesifikasi V2, Laporan implementasi, atau Usulan. Jangan simpulkan posisi visual dari daftar URL.
4. Gunakan posisi lama yang terverifikasi untuk peran yang sama sepanjang sesuai izin V2. Jika berbeda, dokumentasikan konflik dan pertahankan batas izin. Terapkan peta teramati di bawah untuk desktop. Warna, font, ikon dan radius boleh berubah. Pertahankan posisi relatif, urutan, pemicu, jenis dialog, pengelompokan dan alur gulir. Jangan menyalin data nyata ke fixture.

## Urutan pengerjaan

Sebelum perubahan, perbarui TASKS.md, BUGS.md dan tasks/Txx.md sesuai bagian 12 induk. Tambahkan subtugas pada ID terkait tanpa menimpa status atau menomori ulang. Hanya satu subtugas aktif. Selesaikan dan uji satu tab atau perilaku sebelum pindah. Gunakan bahasa Inggris untuk kode, tes dan catatan teknik, bahasa Indonesia untuk UI.

- T02–T05. Periksa unit, jabatan aktif, sesi, hak akses dan delegasi. Uji U01, U10 dan U17 sesuai induk.
- T06. Samakan navigasi, toolbar, formulir, tabel dan fokus. Uji pada tiga lebar layar.
- T07. Kerjakan masing-masing referensi. Pertahankan ID historis, 19 instruksi, empat sifat dan lima status pada data acuan. Jangan menambah data untuk memenuhi hitungan.
- T08–T17. Petakan pekerjaan Surat Masuk ke tugas induk yang tepat. Pisahkan filter, log, cetak dan kirim. Uji T17/U16 untuk dialog.
- Kaitkan izin, laporan, audit dan antrean dengan tugas terkait di backlog aktual. Catat dependensi bila urutan perlu berubah.

## Pola tampilan bersama

Gunakan Laravel 13, PHP 8.4, Blade, Tailwind, Alpine.js, Eloquent dan MySQL 8.4 sesuai proyek. Pertahankan monolit modular. Gunakan komponen bersama untuk navigasi, tabel, badge, dialog dan paginasi. Gunakan putih, aksen kuning keemasan lembut dan teks gelap. Pertahankan identitas kampus. Hindari kartu dekoratif, gradien mencolok dan teks pengantar berulang.

## Peta desktop teramati pada E-Surat FT lama 5.2.29

Acuan browser 1363 × 936 px. Angka sebagai titik pembanding, gunakan grid fleksibel dan hindari koordinat absolut. Nomor merujuk foto dalam arsip privat UNSRI_UI.zip. Baca galeri index.html secara lokal bila tersedia. Jangan memasukkan foto internal ke repositori.

### Kerangka dan beranda (01–03, 35–36)

- Header tetap di atas, identitas FT dan tombol lipat di kiri, tanggal dan waktu WIB lalu profil di kanan. Klik profil membuka Sign Out. Sidebar sekitar 300 px. Konten mulai x330 dengan judul y80 lalu breadcrumb Home. Panel putih di bawahnya, isi mulai x350. Judul panel di atas toolbar, tanpa aksi tambahan di kanan judul.
- Sidebar berurutan Dashboard, Data Master (submenu), Tugas Saya, Surat Masuk, Surat Keluar (submenu). Pertahankan tautan langsung ke rute V2 dari submenu lama. Untuk fitur baru seperti Unit, Jabatan, Delegasi dan Antrean WA gunakan Administrasi di bawah menu lama hanya bagi yang berizin. Jangan memindahkan seluruh menu lama ke sana.
- Dashboard menempatkan dua ringkasan sejajar Masuk lalu Keluar, tahun dan jumlah hari ini. Di bawahnya kolom kiri sepertiga untuk jumlah per pengguna lalu status. Kanan dua pertiga untuk tabel bulanan masuk lalu keluar per jenis. Daftar Surat Masuk selebar konten di bawah kedua kolom. Gulir sampai footer. Jangan mengganti tabel dengan grafik saja.
- Daftar menempatkan toolbar di kiri, baris berikutnya ukuran halaman di kiri dan cari di kanan. Opsi ukuran 5/10/15/20/25 terpisah dari limit pengaturan surat. Ringkasan jumlah kiri bawah, halaman kanan bawah. Tabel lebar memiliki gulir horizontal lokal.

### Dialog bersama

- Modal terpusat di atas halaman dengan latar redup, judul di kiri, X kanan atas. Bila ada, kotak informasi tepat di bawah judul. Aksi tutup lalu simpan/cetak di kanan bawah, kecuali Kirim mengikuti urutan tersendiri. Ikon wajib punya nama aksesibel. Pertahankan tab, halaman, pencarian dan scroll setelah tutup.
- Di ponsel ikuti U16 dan drawer penuh untuk Kirim, urutan bagian sama. Ini adaptasi V2, belum teramati di ponsel. Gunakan satu alur gulir vertikal modal dan area pratinjau tersendiri.
- Modal menampilkan objek yang dipilih, label permanen, error di dekat input dan footer Batal lalu Simpan. Fokus masuk ke dialog, tetap di dalamnya dan kembali ke pemicu setelah ditutup. Escape membatalkan tanpa menulis. Pertahankan input aman setelah validasi gagal. Cegah submit ganda. Tampilkan status kosong, gagal, memuat, offline dan konflik data.

## Administrasi

Periksa resources/views/admin/master.blade.php dan system.blade.php dalam direktori yang sama. Gunakan admin.global.manage sesuai middleware dan policy server. Pada akun demo hanya Super Admin melihat Administrasi. Uji pula penolakan URL dan mutasi langsung dari pengguna tanpa izin. Jangan memberi hak tanda tangan, registrasi atau pengiriman otomatis kepada admin.

### Data Master

Submenu lama berurutan Asal Surat, Disposisi, Klasifikasi Surat, Peran, Sifat Surat, Status Surat, Reset Surat Masuk, Pegawai, Pengguna Sistem. Reset hanya terlihat di navigasi, jangan jalankan atau aktifkan tanpa SOP. Hubungkan lima referensi ke /admin/master/{asal,disposisi,klasifikasi,sifat,status}. Peran, Pegawai dan Pengguna Sistem langsung menuju tab V2 terkait di /admin/sistem.

Foto 13–20. Toolbar kiri berurutan + Data dan Info, khusus Pengguna + User dan Info. Aksi paling kanan dalam tabel. Urutan lama ikon hapus lalu pensil. Untuk V2 pertahankan slot pertama untuk konfirmasi perubahan status bila diizinkan, gunakan ikon dan nama yang sesuai tindakan aktual. Pensil kedua untuk Edit berizin. Jangan menambahkan hapus permanen. Modal Tambah, Info, Edit, Konfirmasi berukuran kecil. Form referensi berurutan Nomor, Kode, nilai referensi, Keterangan atau Deskripsi. Peran memakai Kode, Nama, No. Whatsapp, Keterangan. Pegawai memakai Nama dan Telepon. Pengguna memakai Role, Pegawai, Status, Username, Password, Email. Jangan mengisi ulang kata sandi tersimpan. Pengguna Sistem menempatkan tabel di kiri dan dua kartu bertumpuk di kanan, Aktif di atas Tidak Aktif. Konfirmasi dengan nama objek. Pertahankan referensi lama pada riwayat dan keluarkan item nonaktif dari pilihan baru. Gunakan SaveReferenceMaster dan ToggleReferenceMaster bila tersedia. Jangan mengaktifkan Reset.

### Kelola Sistem

Pemetaan fungsi V2 berikut berlaku untuk /admin/sistem/{tab}. Pada halaman dengan padanan lama, gunakan posisi dan label toolbar lama di atas untuk fungsi tambah. Verifikasi kolom dengan model dan policy sebelum ditampilkan.

| Tab | Identitas baris | Aksi atas | Aksi baris dan kondisi |
|---|---|---|---|
| unit | Unit, induk, status | + Tambah | Edit, ubah status. Tolak siklus dan unit yatim |
| jabatan | Kode, jabatan, unit, status | + Tambah | Edit, ubah status. Bedakan kode P-10 dengan ID dan unit |
| pegawai | Nama, unit, penugasan, status | + Tambah | Edit, ubah status. Hindari data pribadi yang tidak diperlukan |
| users | Nama pengguna, pegawai, status | + Buat Akun | Aktifkan atau Nonaktifkan. Larang menonaktifkan diri sendiri di server |
| peran | Peran, matriks izin | Tidak ada | Lihat izin. Tampilkan Atur Izin hanya jika rute dan policy mengizinkan perubahan |
| delegasi | Pemberi, pengganti, awal, akhir, status | + Tambah Delegasi | Tampilkan WIB, simpan UTC. Tolak rentang terbalik dan tumpang tindih |
| antrean_wa | Waktu, status, percobaan, ringkasan gagal | Tidak ada | Coba Ulang hanya untuk kegagalan yang memenuhi syarat. Cegah pengiriman ganda |

Hitung dua kartu Pengguna dari seluruh lingkup berizin. Jangan menghitung hanya baris halaman aktif. Untuk izin tampilkan perubahan sebelum konfirmasi. Untuk antrean samarkan penerima dan gunakan penyedia palsu saat tes. Jangan mencoba ulang pesan nyata dalam audit.

## Surat Masuk dan tombol lintas halaman

Periksa resources/views/letters/incoming.blade.php, tasks.blade.php, show.blade.php dan resources/views/components/disposition-dialog.blade.php. Pertahankan jalur Tugas Saya serta Laporan.

- Foto 04–12. Pada /surat-masuk toolbar kiri satu baris y220. + Data (x350) membuka Tambah, Cetak (x439) membuka modal rekap XL, Pengaturan (x532) membuka Setting Parameter kecil. Data merupakan pemicu registrasi bagi PPID dengan letter.register. Jangan duplikasi tombol registrasi di kanan atau langsung pindah halaman. Gunakan kembali form /surat-masuk/baru dan layanan rekap yang ada. Tombol cetak akhir hanya dalam modal.
- Tambah (07a) modal besar. Pasangan Nomor Arsip dan Tanggal diterima, lalu Asal Surat dan Sifat Surat, No Surat dan Tanggal Surat, Perihal lebar penuh, Klasifikasi dan Tujuan Surat, Upload Surat. Pertahankan validasi asal dan pilihan tambahan sesuai form. Pengaturan (05a) berurutan Tanggal Awal, Tanggal Akhir, Status Surat, Posisi Surat, Limit Data 25/50/75/100/500. Validasi WIB dan rentang di server.
- Urutan header Surat Masuk dan Tugas Saya wajib Aksi, Umur Surat, No Arsip, Diterima, Asal Surat, Sifat Surat, No Surat, Perihal, Tanggal Surat, Klasifikasi, Tujuan, Posisi Surat, Operator, Status Surat. Area tabel terukur 988 px untuk isi 3056 px. Pastikan dapat digeser hingga Status Surat. Tugas Saya pada sesi ini kosong, jangan mengarang isi baris.
- Baris pertama desktop y370. Aksi paling kiri dalam satu baris berisi mata Detail, info Log, printer Cetak Disposisi, pesawat Kirim (x361/411/453/499). Jangan selipkan Dokumen ke urutan ini. Pertahankan akses dokumen V2 di dalam detail. Detail XL memiliki dua panel lipat Informasi Surat lalu Informasi Disposisi di atas PDF. Gulir modal hingga kaki dan bedakan dari gulir PDF. Log berupa dialog kecil berisi riwayat, bukan log audit admin. Cetak Disposisi menampilkan pratinjau XL dari layanan cetak berizin.
- Foto 32–34. Ikon Kirim membuka modal XL Disposisi Surat. Di kiri sekitar dua pertiga tampilkan ringkasan sembilan bidang surat dari Nomor Arsip sampai Tujuan lalu Teruskan Surat Ke. Di kanan atas letakkan riwayat perjalanan. Di bawahnya tampilkan 19 instruksi dalam beberapa kolom dan Catatan. Tombol Batal lalu Disposisi rata kanan area formulir, sebelum unggahan. Tiga blok vertikal berturut-turut draf DOCX, PDF paraf, final bertanda tangan. Setiap blok memiliki pemilih file, Unggah dan tabel pejabat, file, waktu. Akhiri dengan Ubah Status Surat dan Ubah. Tinggi contoh 1821 px pada viewport 936, scrollTop maksimum 885. Posisi y relatif awal dialog untuk Batal/Disposisi 1190, unggah 1282/1434/1586, Ubah 1722. Jangan memindahkannya ke satu footer tetap. Biarkan riwayat panjang dapat digulir sampai entri terakhir.
- Terapkan izin V2 pada setiap kontrol walau ikon terlihat di sistem lama. Kirim hanya oleh pemegang aktif berizin letter.transfer pada surat berjalan. Gunakan Action yang sama dengan Tugas Saya. Periksa kembali pemegang saat submit, tangani konflik. Tembusan hanya baca. Periksa izin unggah setiap tahap secara terpisah.
- Buka Kembali hanya di detail surat selesai untuk Super Admin berizin. Tampilkan alasan dan konfirmasi sesuai kontrak server. Jangan satukan dengan Kirim.

## Surat Keluar (21–31)

Pertahankan submenu persis urutan nomor foto. Gunakan satu template dengan konfigurasi letak Aksi per jenis. Tombol + Data di atas kiri membuka Tambah. Kolom utama No, Nomor Surat, Tentang, Tanggal Surat, Pengambil Nomor, Pembuat Naskah, Atas Permintaan, Penandatangan.

| Foto | Jenis | Sisipkan Aksi | Urutan ikon teramati |
|---|---|---|---|
| 21–22 | SK Dekan FT, Surat Tugas Biasa | Sesudah No | Sampah, mata, pensil |
| 23 | Surat Edaran | Sesudah No | Mata, pensil |
| 24–28 | Surat Keterangan, Surat Biasa (Ke Rektorat), Internal dalam Fakultas, Eksternal, Surat Undangan | Terakhir | Tidak ada baris aksi terlihat |
| 29–30 | Berita Acara, SKPI | Terakhir | Mata, pensil |
| 31 | Legalisir Ijazah | Terakhir | Tidak ada baris aksi terlihat |

Modal Tambah berurutan Nomor Urut, Kode, Nomor Surat, Tanggal Surat Keluar, Tentang Surat, empat pejabat sesuai tabel, Upload Surat. Edit mempertahankan nomor. Detail membuka pratinjau. Gunakan konfirmasi pembatalan beralasan hanya sesuai SOP. Pertahankan nomor terbit dan jenis baca saja. Pratinjau sampel 21–23 mengembalikan 403 di dalam dialog. Jangan tiru kegagalan itu atau melonggarkan otorisasi. Tampilkan pesan akses yang jelas.

## Bukti selesai

Uji regresi pada 1363 × 936 di samping ukuran induk. Cocokkan screenshot per menu, nama kontrol, urutan horizontal, kolom pertama/terakhir, panel terbuka, fokus, awal/tengah/akhir modal dan gulir horizontal. Gunakan perbandingan posisi elemen, abaikan selisih palet. Tolak hasil jika tombol berpindah sisi atau perlu klik tambahan. Audit lama hanya mencakup sesi desktop ini. Reset, edit kredensial, aksi tulis, cetak aktual dan layar peran lain tidak diuji.


Jalankan lint, build dan pengujian proyek pada data terisolasi. Jangan reset database pengguna. Verifikasi CSRF, otorisasi server dan pencatatan audit tanpa rahasia. Uji keyboard, 360/768/1440 px dan zoom 200%. Buka dan batalkan modal, periksa fokus dan pastikan footer tidak menutup riwayat. Uji halaman kosong, nomor panjang, pencarian tanpa hasil, perubahan izin dan klik ganda.

| Skenario demo | Hasil yang harus diuji |
|---|---|
| Super Admin FT | Dua menu admin, lima dan tujuh tab. Tidak otomatis mendapat tanda tangan atau Kirim |
| PPID FT, surat demo 2 | Registrasi tersedia. Kirim tersedia selama masih memegang surat. Administrasi ditolak |
| Dekan FT, surat demo 1 | Kirim sesuai kepemilikan, tanpa registrasi PPID |
| Wakil Dekan sebagai tembusan | Salinan hanya baca, tanpa Kirim dari salinan |
| PPID FE terhadap surat FT | Data tidak muncul dalam daftar, jumlah atau hasil filter. Detail, unduh, cetak dan perubahan ditolak |

Verifikasi kepemilikan fixture sebelum menguji. Laporkan tabel peran, layar, tombol, posisi lama, posisi V2, hasil, bukti dan selisih. Bedakan lulus, gagal, belum diuji dan terblokir. Cantumkan berkas yang berubah dan tes aktual. Jangan menutup temuan visual hanya karena tes HTTP lulus.
