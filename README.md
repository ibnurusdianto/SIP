# Sistem Informasi Perpustakaan (SIP)

Sistem Informasi Perpustakaan (SIP) adalah aplikasi web manajemen sirkulasi perpustakaan berbasis Laravel 12 yang dirancang untuk mengelola katalog buku fisik beserta kode buku otomatis, data inventaris eksemplar, kategori buku, keanggotaan mahasiswa, data staf administrator, siklus peminjaman dan pengembalian buku secara atomik, pemantauan dan pelunasan denda keterlambatan kalender objektif, pengaturan parameter sirkulasi dinamis, notifikasi otomatis maupun pengingat manual dalam aplikasi, serta ekspor laporan rekapitulasi transaksi ke format PDF dan CSV.

---

## Daftar Isi

- [1. Deskripsi Proyek](#1-deskripsi-proyek)
- [2. Teknologi yang Digunakan](#2-teknologi-yang-digunakan)
- [3. Fitur Utama Aplikasi](#3-fitur-utama-aplikasi)
- [4. Hak Akses dan Matriks Peran](#4-hak-akses-dan-matriks-peran)
- [5. Persyaratan Lingkungan Sistem](#5-persyaratan-lingkungan-sistem)
- [6. Panduan Instalasi Lokal](#6-panduan-instalasi-lokal)
- [7. Konfigurasi Environment](#7-konfigurasi-environment)
- [8. Menyiapkan Akun Administrator dan Data Demo](#8-menyiapkan-akun-administrator-dan-data-demo)
- [9. Panduan Penggunaan Aplikasi](#9-panduan-penggunaan-aplikasi)
- [10. Aturan Bisnis dan Sirkulasi](#10-aturan-bisnis-dan-sirkulasi)
- [11. Pengelolaan Foto Profil dan Penyimpanan Berkas](#11-pengelolaan-foto-profil-dan-penyimpanan-berkas)
- [12. Scheduler dan Background Process](#12-scheduler-dan-background-process)
- [13. Pengujian Otomatis (Test Suite)](#13-pengujian-otomatis-test-suite)
- [14. Struktur Direktori Proyek](#14-struktur-direktori-proyek)
- [15. Pemecahan Masalah (Troubleshooting)](#15-pemecahan-masalah-troubleshooting)
- [16. Keterbatasan Sistem dan Pengembangan Lanjutan](#16-keterbatasan-sistem-dan-pengembangan-lanjutan)
- [17. Lisensi](#17-lisensi)

---

## 1. Deskripsi Proyek

Sistem Informasi Perpustakaan (SIP) menyediakan platform terintegrasi untuk mendukung kegiatan operasional meja sirkulasi perpustakaan akademik. Ruang lingkup aplikasi mencakup:

- **Pengguna Utama:**
  - **Administrator Perpustakaan:** Mengelola master katalog buku dan arsip buku, kondisi fisik eksemplar, master kategori, master anggota, master data administrator sesama pengelola, pencatatan peminjaman meja sirkulasi, pengiriman pengingat keterlambatan manual, verifikasi penerimaan fisik pengembalian buku, manajemen pelunasan denda, pengaturan parameter peminjaman dan zona waktu, serta pencetakan laporan berkas PDF dan CSV.
  - **Anggota Perpustakaan (Mahasiswa):** Menjelajahi dan mengurutkan katalog buku yang tersedia, melakukan pengajuan peminjaman mandiri, memantau buku yang sedang dipinjam, melihat estimasi denda berjalan maupun status tagihan denda final, menerima notifikasi keterlambatan dan konfirmasi pelunasan denda in-app, serta memperbarui data profil pribadi.
  - **Pengunjung Umum (Tamu):** Mengakses halaman beranda publik beserta ringkasan layanan terpadu, melihat informasi umum perpustakaan, melakukan registrasi mandiri sebagai anggota mahasiswa, dan melakukan login ke dalam sistem.

---

## 2. Teknologi yang Digunakan

Komposisi teknologi yang terpasang dan berperan langsung dalam kode sumber aplikasi:

- **Backend Framework:** Laravel 12 (terpasang `laravel/framework` v12.72.0; batasan manifest `composer.json`: `^12.0`).
- **Bahasa Pemrograman:** PHP (batasan manifest: `^8.2`).
- **Basis Data:**
  - **Operasional & Pengembangan:** MySQL / MariaDB (mendukung engine InnoDB dengan transaksi ACID dan *row-level locking* `FOR UPDATE`).
  - **Pengujian Otomatis:** SQLite In-Memory (`:memory:`) untuk eksekusi pengujian cepat dan terisolasi.
- **Frontend & Antarmuka:**
  - **Panel Administrator:** AdminLTE v4 (v4.10.1, berbasis Bootstrap 5.3, Bootstrap Icons v1.13.1, dan OverlayScrollbars v2.16.0). Dependensi Bootstrap dan Bootstrap Icons sengaja dipertahankan pada area ini untuk mendukung stabilitas tata letak AdminLTE.
  - **Portal Anggota (Mahasiswa):** Blade Views berbasis Tailwind CSS v4 murni (`@tailwindcss/vite` v4.3.5 dan `tailwindcss` v4.3.5). Seluruh antarmuka area anggota telah dimigrasikan dari Bootstrap 5.3 ke Tailwind CSS, terbebas dari stylesheet dan bundle JS Bootstrap, serta menggunakan sistem ikon SVG lokal reusable.
  - **Halaman Beranda & Publik / Autentikasi:** Blade Views berbasis utilitas Tailwind CSS v4 (`home.blade.php`, `portals/login.blade.php`, `portals/daftar.blade.php`).
  - **Sistem Ikon Area Anggota:** Komponen Blade SVG lokal reusable (`resources/views/components/icon.blade.php`) tanpa CDN eksternal dan tanpa paket npm ikon besar.
- **Asset Bundler:** Vite 7 (terpasang `vite` v7.3.8, dikonfigurasi melalui `vite.config.js` dengan `laravel-vite-plugin` v2.0.0). Digunakan untuk mengompilasi aset Tailwind CSS dan JavaScript area anggota dan publik. Panel admin menggunakan aset statis terpisah di direktori `public/`.
- **PDF Generator:** `barryvdh/laravel-dompdf` (terpasang v3.1.2; batasan manifest: `^3.1`).
- **Framework Pengujian:** Pest PHP (terpasang `pestphp/pest` v3.8.7; batasan manifest: `^3.8`) bersama PHPUnit 11.

---

## 3. Fitur Utama Aplikasi

### A. Autentikasi, Keamanan, dan Manajemen Akun
- **Login & Logout:** Dilengkapi pengamanan token CSRF, normalisasi email (*trim* & huruf kecil), proteksi laju percobaan (*rate limiting* maksimal 5 percobaan gagal per email+IP dengan jeda 60 detik di controller serta batas 30 permintaan/menit per IP pada rute `throttle:login` dan `throttle:register`), dan invalidasi sesi saat keluar.
- **Pendaftaran Publik Mandiri:** Mahasiswa dapat mendaftar melalui formulir publik (`/daftar`) dengan input NIM (alfanumerik dan tanda hubung), program studi, nomor telepon opsional, serta foto profil opsional. Sistem secara otomatis menetapkan peran `member` dan menolak injeksi peran lain.
- **Pengalihan Berbasis Peran:** Pengguna yang berhasil login otomatis diarahkan ke dashboard masing-masing (`/admin/dashboard` untuk admin, `/member/dashboard` untuk anggota).
- **Header Keamanan HTTP Global:** Middleware `SecurityHeadersMiddleware` pada seluruh rute web menyertakan header `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Permissions-Policy: camera=(), microphone=(), geolocation=()`.
- **Pemeriksaan Status Akun Aktif/Nonaktif:** Akun berstatus nonaktif ditolak saat login. Jika status akun diubah menjadi nonaktif saat pengguna sedang login, sesi aktif langsung diputus seketika.
- **Pemeriksaan Status Pengarsipan Anggota:** Anggota yang profilnya diarsipkan ditolak saat login dan diarahkan untuk menghubungi admin, serta ditolak pada level layanan sirkulasi jika masih mencoba meminjam.
- **Profil Mandiri & Foto:** Admin dan anggota dapat mengedit informasi identitas (termasuk nomor telepon dan alamat), mengganti kata sandi dengan verifikasi kata sandi lama, serta mengunggah, mengganti, atau menghapus foto profil opsional.
- **Fallback Avatar:** Menampilkan inisial nama berlatar belakang warna dinamis apabila pengguna belum mengunggah foto profil.

### B. Panel Administrator
- **Dashboard Terintegrasi:**
  - Kartu ringkasan metrik: Judul Buku Aktif, Total Eksemplar, Eksemplar Tersedia, Anggota Aktif, Anggota Nonaktif, Anggota Diarsipkan, Peminjaman Aktif, Transaksi Selesai, dan Peminjaman Terlambat.
  - Kartu Akses Cepat menuju fungsi-fungsi operasional utama, termasuk pintasan ke **Denda & Pembayaran** dan **Pengaturan**.
  - Tabel Transaksi Peminjaman Terbaru (10 transaksi peminjaman terakhir dengan tampilan tabel pada desktop dan kartu adaptif pada mobile).
  - Panel Daftar Peminjaman Terlambat (5 transaksi aktif teratas yang telah melewati tanggal jatuh tempo beserta estimasi denda), tombol **Kirim Pengingat** untuk notifikasi keterlambatan manual, serta ringkasan **Denda Belum Lunas** yang tertaut ke halaman manajemen denda.
- **Pengelolaan Buku (CRUD), Kode Otomatis, Arsip, & Kondisi Eksemplar:**
  - **Kode Buku Otomatis & Tetap:** Kode buku dibuat otomatis secara atomik dengan format `BK-{TAHUN}-{5 digit urut}` (reset per tahun, misalnya `BK-2026-00001`) melalui mekanisme penguncian baris dan *retry* jika terjadi bentrok indeks unik. Input manual `book_code` diabaikan dan kode bersifat tetap (*immutable*) saat penyuntingan.
  - Tambah dan ubah buku dengan validasi FormRequest khusus (`StoreBookRequest` & `UpdateBookRequest`) mencakup judul, nama penulis, kategori, nomor ISBN unik, penerbit, tahun terbit, lokasi rak, jumlah stok total, deskripsi, status aktif katalog, dan berkas gambar sampul (disertai opsi **Hapus gambar sampul** saat menyunting).
  - Pembuatan nomor inventaris eksemplar otomatis (`BK-2026-00001-001`, `BK-2026-00001-002`, dst.) sesuai jumlah stok awal maupun saat penambahan stok, dengan proteksi anti-duplikasi kode inventaris.
  - **Manajemen Kondisi Eksemplar Fisik:** Pada halaman detail buku (`/admin/buku/{id}`), admin dapat memantau status sirkulasi tiap eksemplar dan mengubah kondisi fisik eksemplar (`circulating`/Layak Sirkulasi, `damaged`/Rusak, `lost`/Hilang, `retired`/Ditarik). Eksemplar yang sedang dipinjam aktif tidak dapat diubah ke status non-sirkulasi.
  - Validasi penurunan stok: stok total tidak dapat diturunkan di bawah jumlah eksemplar yang sedang berstatus dipinjam.
  - Proteksi penghapusan buku: buku yang sedang dipinjam aktif tidak dapat dihapus atau diarsipkan; buku dengan riwayat peminjaman otomatis dialihkan ke mekanisme arsip (*soft delete*); buku tanpa riwayat transaksi dihapus permanen beserta data eksemplar dan berkas sampulnya.
  - **Arsip & Pemulihan Buku (`/admin/buku/arsip`):** Halaman terpisah dengan tab navigasi untuk melihat buku yang diarsipkan, melakukan pencarian arsip, serta memulihkan buku kembali ke katalog utama dalam status aktif.
  - Pencarian lintas kolom (judul, kode buku, ISBN, nama penulis, nama penerbit), filter kategori, filter ketersediaan stok, pengurutan (`Terbaru`, `Judul A–Z`, `Stok Terbanyak`), dan paginasi fleksibel (`10`, `25`, atau `50` baris per halaman) dengan proteksi pengalihan otomatis jika nomor halaman melebihi batas.
- **Pengelolaan Kategori Buku (CRUD Penuh & Modal AJAX):**
  - Halaman khusus **Kelola Kategori** (`/admin/kategori`) dengan pencarian, paginasi (`10`, `25`, `50`), tambah kategori, ubah nama kategori, dan hapus kategori (kategori yang masih digunakan oleh buku aktif maupun arsip dilindungi dari penghapusan).
  - Modal AJAX pada formulir Tambah/Edit Buku tetap tersedia untuk menambahkan kategori baru secara instan tanpa memuat ulang halaman.
  - Dilengkapi normalisasi spasi teks, pengecekan keunikan *case-insensitive*, dan respons JSON/redirect yang ramah pengguna.
- **Pengelolaan Anggota (CRUD):**
  - Tambah anggota baru oleh admin, lengkapi data mahasiswa (NIM, nomor anggota, program studi, nomor telepon, alamat).
  - Detail anggota menampilkan data identitas dan seluruh riwayat transaksi peminjaman yang pernah dilakukan.
  - Edit data anggota (termasuk unggah, ganti, atau hapus foto profil anggota, nomor telepon, alamat, serta pengaturan kata sandi baru).
  - Aktivasi dan nonaktivasi instan (status nonaktif otomatis menghapus sesi login pengguna bersangkutan).
  - Pengarsipan anggota (*soft delete*): anggota hanya dapat diarsipkan jika seluruh peminjaman buku telah dikembalikan (tidak memiliki pinjaman aktif).
  - Pemulihan anggota dari arsip: mengembalikan anggota ke daftar utama dalam status nonaktif dengan memvalidasi keunikan email dan NIM terhadap data anggota aktif yang ada.
  - Pencarian, filter status, dan pilihan paginasi (`10`, `25`, `50`) pada daftar utama dan arsip anggota.
- **Pengelolaan Data Administrator (CRUD):**
  - Tambah administrator baru dengan hak kelola penuh.
  - Daftar administrator dengan pencarian, filter status aktif/nonaktif, dan pilihan paginasi (`10`, `25`, `50`).
  - Proteksi akun sendiri: admin tidak dapat menonaktifkan atau menghapus akun miliknya sendiri.
  - Proteksi admin aktif terakhir: sistem secara ketat mencegah penonaktifan atau penghapusan admin aktif terakhir demi menjaga akses administratif ke aplikasi.
  - Integritas riwayat sirkulasi: admin yang memiliki riwayat mencatat peminjaman atau menerima pengembalian buku dialihkan ke status nonaktif aman jika dihapus, bukan dihapus permanen.
- **Meja Sirkulasi Peminjaman & Pengembalian:**
  - Pencatatan peminjaman langsung untuk anggota aktif dengan alokasi eksemplar fisik buku (query dioptimalkan tanpa N+1 untuk daftar anggota dan buku).
  - Tombol **Kirim Pengingat Terlambat** (`POST /admin/peminjaman/kirim-pengingat`) untuk memicu pengiriman notifikasi peringatan keterlambatan ke anggota secara manual tanpa duplikasi.
  - Meja pengembalian buku dengan pencarian kode transaksi, nama/NIM anggota, atau judul buku serta pilihan paginasi (`10`, `25`, `50`).
  - Formulir konfirmasi pengembalian menghitung keterlambatan secara objektif, mengembalikan stok inventaris eksemplar (+1), dan mencatat denda final.
  - Detail transaksi menampilkan kode inventaris eksemplar fisik yang dipinjam dan status pelunasan denda beserta aksi cepat untuk menandai denda lunas.
- **Manajemen Denda & Pembayaran (`/admin/denda`):**
  - Kartu ringkasan: Tagihan Belum Lunas (jumlah transaksi dan total nominal), Total Denda Lunas, serta Total Akumulasi Denda.
  - Filter berdasarkan status pembayaran (`Belum Lunas` / `Lunas`), pencarian lintas transaksi/anggota/buku, dan pilihan paginasi (`10`, `25`, `50`).
  - Tombol **Lunasi** (`PATCH /admin/denda/{fine}/bayar`) untuk mencatat pelunasan denda secara atomik (`payment_status = paid` dan timestamp `paid_at`), mencegah pelunasan ganda, serta otomatis mengirimkan notifikasi konfirmasi pelunasan (`type = fine`) kepada anggota bersangkutan.
- **Laporan Peminjaman & Ekspor PDF / CSV:**
  - Filter dinamis berdasarkan rentang tanggal peminjaman, anggota peminjam (termasuk anggota yang diarsipkan), status transaksi (`borrowed`, `returned`, `overdue`), dan pilihan jumlah baris (`10`, `15`, `25`, `50`).
  - Rekapitulasi total transaksi, akumulasi denda final dari transaksi selesai, dan akumulasi estimasi denda berjalan dari transaksi terlambat aktif (dihitung efisien dengan *chunking*).
  - Ekspor dokumen **PDF** berorientasi A4 landscape lengkap dengan header resmi perpustakaan, identitas admin pencetak, stempel waktu pembuatan, dan rincian transaksi komprehensif.
  - Ekspor berkas **CSV** secara *streaming* (`GET /admin/laporan/csv`) dengan header UTF-8 BOM (kompatibel dengan Microsoft Excel), kolom status pembayaran denda, serta sanitasi sel untuk mencegah *CSV/Formula Injection*.
- **Pengaturan Parameter Peminjaman & Denda (`/admin/pengaturan`):**
  - Halaman konfigurasi global untuk mengatur durasi peminjaman (`1–365` hari), batas maksimum pinjaman aktif per anggota (`1–50` buku), tarif denda harian (`Rp 0–1.000.000`), dan zona waktu operasional perpustakaan (`Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`, `UTC`).
  - Pengaturan dicache pada cakupan permintaan (*scoped service*) dan otomatis diperbarui saat disimpan, tanpa memengaruhi snapshot tarif denda pada transaksi yang sudah berjalan.

### C. Portal Anggota (Mahasiswa)
Seluruh antarmuka area anggota dibangun dengan Tailwind CSS v4, tata letak Blade responsif mandiri (`layouts/member.blade.php`), serta komponen interaksi vanilla JavaScript (`resources/js/member.js`):
- **Tata Letak & Navigasi Responsif:**
  - Header dengan brand perpustakaan, navigasi desktop, menu laci (*mobile drawer menu*) untuk layar sempit, indikator jumlah notifikasi belum dibaca, serta dropdown profil anggota dengan navigasi cepat ke profil, riwayat, dan logout.
  - Peringatan sistem (*flash message*) sukses dan error dengan tombol tutup interaktif (*dismissible*) tanpa Bootstrap JS.
- **Dashboard Anggota (`/member/dashboard`):**
  - Banner status akun nonaktif dengan ikon peringatan dan deskripsi yang jelas.
  - Banner **Tagihan Denda Belum Lunas** apabila terdapat denda transaksi yang belum dibayar, menampilkan jumlah transaksi dan nominal totalnya beserta tautan rincian.
  - Banner hero selamat datang dengan sapaan nama anggota dan akses cepat ke katalog serta riwayat peminjaman.
  - Tiga kartu metrik ringkasan: Pinjaman Aktif (dibandingkan batas kuota), Buku Terlambat (dengan indikator warna dinamis), dan Estimasi Denda Berjalan.
  - Tabel responsif buku yang sedang dipinjam dilengkapi batas tanggal jatuh tempo, status, kalkulasi estimasi denda, serta tautan ke halaman detail transaksi.
  - Panel aturan peminjaman perpustakaan (durasi, batas kuota, tarif denda, dan prosedur pengembalian fisik).
  - Bagian **Koleksi Buku Baru**: Grid adaptif (1 kolom pada layar sempit, 2 hingga 4 kolom pada layar sedang dan lebar), rasio sampul buku proporsional tanpa distorsi, proteksi teks judul panjang (*line-clamp*), status ketersediaan stok eksemplar, serta tombol detail buku.
- **Katalog Buku Ilmiah (`/member/buku`):**
  - Bilah filter terintegrasi: pencarian lintas teks (judul, penulis, ISBN, kode), dropdown kategori, filter ketersediaan stok, pilihan pengurutan (`Terbaru`, `A–Z`, `Stok`), tombol terapkan filter, serta tombol reset filter aktif.
  - Grid kartu katalog buku dengan badge kategori, kode buku, sampul berbingkai, nama penulis, status stok, dan tombol detail.
  - Paginasi Tailwind mandiri (`resources/views/pagination/member.blade.php`) yang mempertahankan parameter filter pencarian (`withQueryString()`).
- **Detail Buku & Peminjaman Mandiri (`/member/buku/{id}`):**
  - Pratinjau sampul buku, badge ketersediaan eksemplar, dan kartu rincian katalog (kode, ISBN, kategori, penerbit, tahun, lokasi rak, total stok).
  - Deskripsi dan sinopsis buku lengkap beserta kotak ketentuan durasi dan denda.
  - Modal konfirmasi peminjaman buku mandiri yang dapat diakses dengan keyboard (tombol ESC, klik latar/backdrop, penanganan fokus, dan tombol batal) tanpa dependensi Bootstrap JavaScript.
- **Riwayat Peminjaman Saya (`/member/peminjaman`):**
  - Banner total tagihan denda belum lunas jika masih memiliki kewajiban pembayaran denda.
  - Tab navigasi filter status cepat: Semua Transaksi, Sedang Dipinjam, Terlambat, dan Sudah Dikembalikan.
  - Tabel riwayat transaksi dengan kode transaksi, judul buku, tanggal pinjam, batas jatuh tempo, tanggal kembali, status badge, informasi denda final beserta status pembayarannya (`Lunas` / `Belum Lunas`) atau estimasi berjalan, serta tombol rincian transaksi.
  - Paginasi Tailwind yang mendukung filter status aktif.
- **Rincian Transaksi Peminjaman (`/member/peminjaman/{id}`):**
  - Detail status transaksi, kronologi tanggal peminjaman, jatuh tempo, dan waktu pengembalian.
  - Kartu rincian denda: tarif denda harian, jumlah hari terlambat, status nominal (final vs berjalan), badge status pelunasan denda (`Lunas` beserta tanggal lunas atau `Belum Lunas`), dan total denda terformat.
  - Panduan prosedur pengembalian buku fisik ke meja sirkulasi perpustakaan.
- **Pusat Notifikasi (`/member/notifikasi`):**
  - Daftar pemberitahuan in-app (peringatan keterlambatan pengembalian buku bertipe `overdue` serta konfirmasi pelunasan denda bertipe `fine`) dengan penanda visual status belum dibaca (*unread indicator*).
  - Tombol tandai sudah dibaca per item notifikasi dan tombol tandai semua sudah dibaca sekaligus.

### D. Halaman Beranda Publik (`/`)
- Bagian hero pengenalan aplikasi beserta akses masuk portal dan pendaftaran anggota.
- Seksi **Layanan Sirkulasi Perpustakaan Terpadu** yang merangkum tiga pilar layanan: *Katalog & Stok Real-Time*, *Sirkulasi & Pengingat Otomatis*, serta *Rekapitulasi Denda & Laporan* (PDF dan CSV).
- **Pengelolaan Profil & Kata Sandi (`/member/profil`):**
  - Ringkasan data identitas mahasiswa (NIM, nomor anggota, program studi, tanggal bergabung).
  - Formulir pembaruan nama, email, program studi, nomor telepon, dan alamat domisili.
  - Unggah foto profil opsional dengan pratinjau instan (*real-time image preview*), tombol pembatalan pilihan berkas, dan opsi hapus foto profil.
  - Formulir pengubahan kata sandi mandiri dengan validasi kata sandi lama.

---

## 4. Hak Akses dan Matriks Peran

Sistem menerapkan pembagian peran tegas yang ditegakkan melalui `App\Http\Middleware\RoleMiddleware`:

| Fitur / Modul | Tamu (Guest) | Anggota (Mahasiswa) | Administrator |
|---|:---:|:---:|:---:|
| Halaman Beranda Publik (`/`) | Ya | Ya | Ya |
| Registrasi Akun Publik (`/daftar`) | Ya | — | — |
| Login & Logout Akun | Ya | Ya | Ya |
| Dashboard Anggota (`/member/dashboard`) | — | Ya | — |
| Dashboard Admin (`/admin/dashboard`) | — | — | Ya |
| Menjelajahi & Mengurutkan Katalog Buku | — | Ya | Ya |
| Pengajuan Peminjaman Mandiri | — | Ya (Sesuai kuota) | — |
| Pencatatan Peminjaman Meja Sirkulasi | — | — | Ya |
| Kirim Pengingat Keterlambatan Manual | — | — | Ya |
| Konfirmasi Pengembalian Fisik Buku | — | — (Wajib via petugas) | Ya |
| Melihat Riwayat Peminjaman Pribadi | — | Ya (Hanya miliknya) | Ya (Seluruh data) |
| Menerima Notifikasi Keterlambatan & Pelunasan Denda | — | Ya | — |
| Kelola Kategori Buku (CRUD Penuh & Modal AJAX) | — | — | Ya |
| CRUD Katalog, Arsip/Pulihkan Buku, & Kondisi Eksemplar | — | — | Ya |
| CRUD Data Anggota Perpustakaan | — | — | Ya |
| Aktivasi, Nonaktivasi, & Arsip Anggota | — | — | Ya |
| Pemulihan Anggota dari Arsip | — | — | Ya |
| CRUD Data Administrator Perpustakaan | — | — | Ya |
| Manajemen & Pelunasan Tagihan Denda | — | — | Ya |
| Pengaturan Parameter Peminjaman, Denda, & Zona Waktu | — | — | Ya |
| Filter & Ekspor Rekapitulasi Laporan PDF / CSV | — | — | Ya |
| Edit Profil Pribadi & Foto Profil | — | Ya | Ya |
| Ubah Kata Sandi Pribadi | — | Ya | Ya |

> [!NOTE]
> Sistem tidak memiliki peran khusus bernama "superadmin" atau peran berbasis nama perseorangan. Seluruh pengelola perpustakaan memiliki peran `admin`. Hak akses istimewa dilindungi melalui aturan bisnis kode (misalnya perlindungan akun sendiri dan pencegahan penonaktifan admin aktif terakhir).

---

## 5. Persyaratan Lingkungan Sistem

Sebelum menjalankan proyek, pastikan lingkungan server memenuhi persyaratan berikut:

- **PHP:** Versi 8.2 atau lebih baru (terverifikasi melalui batasan `composer.json`: `"php": "^8.2"`).
- **Ekstensi PHP Wajib:**
  - `pdo` dan driver `pdo_mysql` (untuk koneksi MySQL/MariaDB operasional).
  - `pdo_sqlite` (untuk eksekusi test suite in-memory).
  - `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`.
  - `fileinfo` (diperlukan untuk validasi berkas upload gambar sampul dan foto profil).
  - `gd` (diperlukan untuk pengolahan gambar dan rendering berkas PDF).
- **Package Manager Backend:** Composer 2.x.
- **Runtime & Package Manager Frontend:** Node.js dan npm (digunakan untuk mengompilasi aset Vite dan Tailwind CSS).
- **Basis Data Server:** MySQL 5.7+ / MariaDB 10.3+ (atau instalasi lokal paket XAMPP / Laragon).
- **Web Server:** Apache / Nginx / PHP Built-in Server (`php artisan serve`).

---

## 6. Panduan Instalasi Lokal

Ikuti langkah-langkah berikut untuk memasang aplikasi pada lingkungan pengembangan lokal:

### 1. Dapatkan Kode Sumber
Buka direktori proyek aplikasi pada terminal:
```bash
cd /path/to/SIP
```

### 2. Salin Berkas Konfigurasi Lingkungan
Salin berkas `.env.example` menjadi `.env`:
- **Windows (PowerShell):**
  ```powershell
  Copy-Item .env.example .env
  ```
- **Linux / macOS:**
  ```bash
  cp .env.example .env
  ```

### 3. Pasang Dependensi Backend
Jalankan Composer untuk mengunduh seluruh dependensi PHP yang dibutuhkan:
```bash
composer install
```

### 4. Buat Kunci Enkripsi Aplikasi
Generate application key unik untuk keamanan sesi dan enkripsi:
```bash
php artisan key:generate
```

### 5. Konfigurasi Basis Data
Buka berkas `.env` yang baru dibuat dan sesuaikan konfigurasi basis data Anda (misalnya menggunakan MySQL lokal):
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_anda
DB_USERNAME=root
DB_PASSWORD=
```
> Pastikan database dengan nama tersebut telah dibuat di server MySQL Anda sebelum menjalankan migrasi.

### 6. Jalankan Migrasi Basis Data
Jalankan perintah migrasi standar untuk membangun seluruh skema tabel:
```bash
php artisan migrate
```
> [!WARNING]
> Jangan menjalankan `php artisan migrate:fresh` pada basis data yang telah memiliki data operasional berharga karena perintah tersebut akan menghapus seluruh isi tabel.

### 7. Hubungkan Storage Link
Buat tautan simbolis (*symbolic link*) dari direktori penyimpanan publik agar sampul buku dan foto profil dapat diakses melalui browser:
```bash
php artisan storage:link
```

### 8. Pasang Dependensi Frontend & Kompilasi Aset
Pasang dependensi Node.js dan kompilasi aset frontend menggunakan Vite:
```bash
npm install
npm run build
```

### 9. Jalankan Server Aplikasi
Jalankan server pengembangan Laravel:
```bash
php artisan serve
```
Aplikasi kini dapat diakses melalui browser pada alamat: `http://127.0.0.1:8000`

> [!TIP]
> Proyek ini juga menyediakan script `composer run dev` yang dapat menjalankan server Laravel (`php artisan serve`), queue listener (`php artisan queue:listen`), dan Vite dev server (`npm run dev`) secara bersamaan menggunakan `concurrently`.

---

## 7. Konfigurasi Environment

Aplikasi membaca konfigurasi lingkungan melalui berkas `.env`. Berikut adalah variabel penting yang aktif digunakan:

| Variabel | Deskripsi | Nilai Contoh / Default |
|---|---|---|
| `APP_NAME` | Nama identitas aplikasi | `"Sistem Informasi Perpustakaan"` |
| `APP_ENV` | Lingkungan aplikasi | `local` / `production` |
| `APP_DEBUG` | Mode debug error | `true` (lokal) / `false` (produksi) |
| `APP_URL` | URL dasar aplikasi untuk pembuatan link aset & storage | `http://127.0.0.1:8000` |
| `DB_CONNECTION` | Driver koneksi basis data | `mysql` (operasional) / `sqlite` (testing) |
| `DB_HOST` | Host server database | `127.0.0.1` |
| `DB_PORT` | Port server database | `3306` |
| `DB_DATABASE` | Nama basis data | `sip_perpustakaan` |
| `DB_USERNAME` | Nama pengguna database | `root` |
| `DB_PASSWORD` | Kata sandi pengguna database | *(sesuai pengaturan server)* |
| `FILESYSTEM_DISK` | Driver disk berkas default | `local` *(berkas publik diarahkan ke disk `public`)* |
| `SESSION_DRIVER` | Driver penyimpanan sesi pengguna | `database` |
| `QUEUE_CONNECTION` | Driver antrean latar belakang | `database` (lokal) / `sync` (testing) |
| `CACHE_STORE` | Driver penyimpanan cache aplikasi | `database` |
| `ADMIN_NAME` | Nama admin awal saat menjalankan `UsersSeeder` | `Administrator` *(via `config/auth.php`)* |
| `ADMIN_EMAIL` | Email admin awal saat menjalankan seeder | `admin@perpustakaan.test` *(opsional pada demo seeder)* |
| `ADMIN_PASSWORD` | Password admin awal saat menjalankan seeder | *(disarankan diisi sebelum seeder)* |

> [!NOTE]
> Parameter operasional sirkulasi seperti **durasi pinjam** (`loan_duration_days`), **batas maksimal pinjaman aktif** (`max_active_loans`), **tarif denda harian** (`daily_fine_rate`), dan **zona waktu** (`timezone`) disimpan secara terpusat di tabel basis data `lending_settings` (model `App\Models\LendingSetting`), bukan di file `.env`. Nilai ini dapat diakses secara dinamis melalui `LendingSetting::current()` maupun diubah langsung melalui antarmuka admin **Pengaturan Peminjaman** (`/admin/pengaturan`).

---

## 8. Menyiapkan Akun Administrator dan Data Demo

### A. Menyiapkan Akun Administrator Saja via `UsersSeeder`
Jika Anda ingin menyiapkan lingkungan produksi atau basis data bersih yang hanya berisi akun administrator tanpa data buku maupun anggota demo, gunakan `UsersSeeder` (membaca konfigurasi `auth.admin` di `config/auth.php`):

1. Buka berkas `.env` dan atur variabel kredensial administrator:
   ```ini
   ADMIN_NAME="Administrator Perpustakaan"
   ADMIN_EMAIL=admin@perpustakaan.test
   ADMIN_PASSWORD=KataSandiAdminKuat!123
   ```
2. Jalankan perintah seeder khusus akun:
   ```bash
   php artisan db:seed --class=UsersSeeder
   ```
   Seeder ini menggunakan `updateOrCreate` berdasarkan email admin untuk memastikan akun bertipe `admin` dan berstatus aktif tanpa menduplikasi akun dan tanpa menambahkan data demo lainnya. Apabila `ADMIN_EMAIL` atau `ADMIN_PASSWORD` bernilai kosong, seeder akan melempar `InvalidArgumentException`.

### B. Menyiapkan Akun Administrator dan Data Demo via `LibraryDemoSeeder`
Proyek juga menyediakan seeder demo lengkap yang bersifat *idempotent* (menggunakan `firstOrCreate`), sehingga aman dijalankan untuk keperluan demo atau pengujian tanpa menduplikasi data:

1. Pastikan variabel `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` sudah disesuaikan jika ingin mengubah kredensial bawaan.
2. Jalankan perintah seeder demo perpustakaan:
   ```bash
   php artisan db:seed --class=LibraryDemoSeeder
   ```
   Seeder ini akan:
   - Membuat rekaman pengaturan sirkulasi default di `lending_settings` (durasi 7 hari, batas 3 buku, denda Rp 1.000/hari, timezone `Asia/Jakarta`).
   - Mendaftarkan akun administrator dengan peran `admin` sesuai nilai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` pada `.env`.
   - Mendaftarkan beberapa master kategori buku dan judul buku sampel dengan stok eksemplar terdaftar.
   - Mendaftarkan akun demo anggota mahasiswa beserta riwayat transaksi pinjaman sampel.

> [!IMPORTANT]
> Jangan pernah menggunakan kredensial default seeder pada server produksi. Selalu tentukan kata sandi yang kuat dan unik sebelum menjalankan seeder.

### C. Menambahkan Administrator Berikutnya Melalui Panel Admin
Setelah administrator awal berhasil masuk, pembuatan akun administrator baru dapat dilakukan langsung melalui panel dashboard tanpa perlu menyentuh basis data:
1. Masuk sebagai admin dan buka menu samping **Menu Utama > Data Admin** (`/admin/admins`).
2. Klik tombol **Tambah Admin**.
3. Isi formulir pendaftaran admin: Nama Lengkap, Alamat Email, Nomor Telepon, Alamat, Kata Sandi (minimal 8 karakter), Konfirmasi Kata Sandi, Status Akun (Aktif/Nonaktif), serta unggah berkas foto profil opsional.
4. Klik **Simpan Data Admin**. Akun admin baru langsung aktif dan siap digunakan.

---

## 9. Panduan Penggunaan Aplikasi

Berikut alur pengoperasian berdasarkan nama menu dan tombol yang tersedia di aplikasi:

### 1. Masuk ke Aplikasi (Login)
- Akses halaman login melalui tautan di pojok kanan atas beranda publik atau langsung ke URL `/login`.
- Masukkan alamat email dan kata sandi yang valid, lalu klik tombol **Masuk**.
- Sistem akan mengarahkan admin ke `/admin/dashboard` atau anggota ke `/member/dashboard`.

### 2. Menambahkan, Mengarsipkan, & Mengelola Kondisi Eksemplar Buku
- Admin membuka menu **Kelola Buku** (`/admin/buku`), kemudian menekan tombol **Tambah Buku**.
- Lengkapi kolom: Judul Buku, Nama Penulis, Kategori, ISBN, Penerbit, Tahun Terbit, Lokasi Rak, Stok Total, Deskripsi, Status Aktif, dan Gambar Sampul. **Kode Buku** tidak perlu diisi karena dihasilkan otomatis oleh sistem dengan format `BK-{TAHUN}-{00001}`.
- Tekan tombol **Simpan Data Buku**. Sistem secara otomatis mencatat buku dan menghasilkan nomor inventaris eksemplar sesuai stok total.
- Saat menyunting buku (`/admin/buku/{id}/edit`), kode buku ditampilkan *read-only*, dan admin dapat mencentang **Hapus gambar sampul saat ini** apabila ingin menghapus sampul.
- Untuk memantau atau memperbarui kondisi fisik eksemplar (`Layak`, `Rusak`, `Hilang`, `Ditarik`), buka halaman detail buku (`/admin/buku/{id}`) dan ubah status pada panel **Inventaris Eksemplar Fisik**.
- Untuk melihat dan memulihkan buku yang diarsipkan, klik tab **Arsip Buku** (`/admin/buku/arsip`), lalu tekan **Pulihkan**.

### 3. Mengelola Kategori Buku (Halaman Khusus & Modal Instan)
- **Halaman Khusus Kategori:** Buka menu samping **Kelola Kategori** (`/admin/kategori`) untuk mencari, menambah, mengubah nama, atau menghapus kategori yang belum terhubung dengan buku mana pun.
- **Modal Cepat dari Formulir Buku:** Pada formulir Tambah/Edit Buku, di samping kolom dropdown kategori, klik tombol **+ Kategori Baru**. Masukkan nama kategori baru pada modal dialog, lalu klik **Simpan Kategori**. Sistem mengirimkan request AJAX ke `/admin/kategori` dan langsung memilih kategori baru secara otomatis di dropdown tanpa memuat ulang halaman.

### 4. Mengelola Anggota Perpustakaan
- Admin membuka menu **Kelola Anggota** (`/admin/anggota`).
- Gunakan bilah pencarian atau filter status untuk menemukan anggota.
- Untuk menambah anggota: klik **Tambah Anggota** (`/admin/anggota/create`), lengkapi formulir identitas mahasiswa, foto profil opsional, status aktif, dan kata sandi, lalu simpan.
- Untuk menonaktifkan anggota: klik tombol **Nonaktifkan** pada baris anggota. Sesi aktif mahasiswa akan diputus seketika.
- Untuk mengarsipkan anggota: klik tombol **Arsipkan** (hanya diizinkan jika anggota tidak memiliki pinjaman aktif).
- Untuk melihat anggota yang diarsipkan atau memulihkannya: klik tombol **Data Arsip Anggota** (`/admin/anggota/arsip`), cari anggota bersangkutan, lalu klik **Pulihkan**.

### 5. Meminjamkan Buku di Meja Sirkulasi (Oleh Admin)
- Admin membuka menu **Peminjaman Buku** (`/admin/peminjaman`), lalu menekan tombol **Pinjamkan Buku** (`/admin/peminjaman/create`).
- Pilih anggota mahasiswa peminjam dari daftar anggota aktif.
- Pilih buku yang memiliki stok eksemplar tersedia.
- Masukkan catatan opsional, lalu klik **Simpan Transaksi Peminjaman**.
- Transaksi tercatat dengan batas jatuh tempo otomatis (7 hari ke depan) dan stok buku berkurang 1 eksemplar.

### 6. Peminjaman Mandiri oleh Anggota Mahasiswa
- Mahasiswa masuk ke portal anggota, lalu membuka menu **Katalog Buku** (`/member/buku`).
- Cari judul buku yang diinginkan, kemudian klik tombol **Detail Buku** (`/member/buku/{id}`).
- Jika memenuhi syarat (akun aktif, kuota belum mencapai 3 buku, buku belum sedang dipinjam, dan stok tersedia > 0), tombol **Pinjam Buku Ini** akan aktif.
- Klik tombol tersebut, masukkan catatan opsional pada modal konfirmasi, lalu klik **Konfirmasi Peminjaman**.

### 7. Memproses Pengembalian Buku Fisik
- Mahasiswa mengembalikan fisik buku ke meja sirkulasi perpustakaan.
- Admin membuka menu **Pengembalian Buku** (`/admin/pengembalian`).
- Cari transaksi peminjaman aktif berdasarkan kode transaksi, nama/NIM peminjam, atau judul buku.
- Klik tombol **Proses Pengembalian** (`/admin/pengembalian/{id}/create`).
- Sistem menampilkan rincian jatuh tempo, keterlambatan (hari), dan estimasi nominal denda.
- Admin memeriksa kondisi buku, lalu menekan tombol **Konfirmasi Pengembalian**.
- Status transaksi berubah menjadi `returned`, stok eksemplar kembali bertambah (+1), denda final dicatat secara permanen, dan transaksi dikunci.

### 8. Meninjau Riwayat Peminjaman
- **Admin:** Membuka menu **Peminjaman Buku** (`/admin/peminjaman`) atau melihat tab riwayat pada halaman detail buku dan detail anggota.
- **Anggota:** Membuka menu **Peminjaman Saya** (`/member/peminjaman`) untuk memantau buku yang sedang dipinjam maupun yang telah selesai dikembalikan.

### 9. Mengekspor Laporan Rekapitulasi PDF dan CSV
- Admin membuka menu **Laporan Peminjaman** (`/admin/laporan`).
- Tentukan filter yang diinginkan: rentang tanggal pinjam (`start_date` sampai `end_date`), filter anggota tertentu (termasuk anggota yang diarsipkan), filter status transaksi, serta jumlah baris per halaman.
- Layar menampilkan rekapitulasi data, total denda final, dan estimasi denda berjalan.
- Klik tombol **Ekspor Laporan PDF** (`/admin/laporan/pdf`) untuk mengunduh berkas laporan dalam format PDF berorientasi A4 landscape, atau klik **Ekspor CSV** (`/admin/laporan/csv`) untuk mengunduh data transaksi terformat UTF-8 BOM yang siap dibuka di Excel.

### 10. Mengelola Denda, Pengingat Keterlambatan, dan Pengaturan Sistem
- **Mengirim Pengingat Keterlambatan Manual:** Pada Dashboard Admin atau menu **Peminjaman Buku** (`/admin/peminjaman`), klik tombol **Kirim Pengingat** / **Kirim Pengingat Terlambat** untuk membuat notifikasi in-app bagi seluruh peminjaman aktif yang melewati jatuh tempo tanpa membuat duplikat.
- **Mencatat Pelunasan Denda:** Buka menu **Denda & Pembayaran** (`/admin/denda`) atau halaman detail transaksi peminjaman terkait. Untuk tagihan berstatus *Belum Lunas*, klik tombol **Lunasi** atau **Tandai Denda Lunas**. Status denda berubah menjadi *Lunas* dan anggota menerima notifikasi konfirmasi.
- **Mengubah Parameter Peminjaman & Denda:** Buka menu **Pengaturan Peminjaman** (`/admin/pengaturan`), sesuaikan durasi pinjam (hari), batas maksimal pinjaman aktif, tarif denda harian (Rp), serta zona waktu operasional perpustakaan, lalu klik **Simpan Pengaturan**.

### 11. Mengedit Profil Pribadi dan Foto
- Klik menu **Profil Saya** pada navigasi atas atau menu samping.
- Perbarui informasi nama lengkap dan email (serta prodi/telepon/alamat untuk anggota).
- Unggah berkas foto profil baru (format JPEG, PNG, WebP maksimal 2 MB) atau centang kotak **Hapus foto profil** untuk kembali ke avatar inisial default.
- Pada bagian bawah formulir, gunakan panel **Ubah Kata Sandi** untuk mengganti password dengan memasukkan kata sandi saat ini dan kata sandi baru.

---

## 10. Aturan Bisnis dan Sirkulasi

Aplikasi menerapkan aturan bisnis ketat untuk menjamin integritas data sirkulasi:

1. **Durasi Peminjaman & Konfigurasi Dinamis:** Nilai bawaan adalah 7 hari kalender sejak tanggal pencatatan transaksi (`loan_duration_days`), dan dapat dikonfigurasi secara dinamis oleh admin melalui **Pengaturan Peminjaman** (`/admin/pengaturan`) pada rentang 1–365 hari.
2. **Batas Maksimal Pinjaman Aktif:** Nilai bawaan adalah 3 eksemplar buku secara bersamaan per anggota (`max_active_loans`, dapat dikonfigurasi pada rentang 1–50 buku). Pengajuan pinjaman baru ditolak jika kuota telah tercapai.
3. **Larangan Pinjaman Duplikat:** Anggota tidak diperbolehkan meminjam buku dengan judul yang sama jika peminjaman sebelumnya atas buku tersebut masih berstatus aktif (`borrowed`).
4. **Kode Buku Otomatis & Tetap:** Setiap buku baru memperoleh kode otomatis berformat `BK-{TAHUN}-{5 digit urut}` (reset setiap pergantian tahun, misalnya `BK-2026-00001`). Generasi kode berjalan dalam transaksi ber-lock `lockForUpdate()` bersama `withTrashed()` dan *retry* bentrok indeks unik agar kode buku arsip tidak pernah dipakai ulang dan bersifat tetap (*immutable*).
5. **Manajemen Stok Eksemplar & Kondisi Fisik:**
   - Stok tersedia dihitung secara dinamis: `Stok Tersedia = Total Stok - Jumlah Pinjaman Aktif`.
   - Transaksi peminjaman dijalankan dalam *Database Transaction* dengan penguncian baris (*Row-Level Locking* `lockForUpdate()`) untuk mencegah *race condition*.
   - Saat peminjaman berhasil, stok berkurang 1 dan dialokasikan 1 rekaman `book_copies` berstatus `circulating`.
   - Saat pengembalian dikonfirmasi, stok inventaris bertambah kembali 1 eksemplar.
   - Penurunan stok total di formulir edit buku dilarang jika nilai baru lebih kecil dari jumlah eksemplar yang sedang dipinjam.
   - Kondisi eksemplar fisik mendukung status `circulating`, `damaged`, `lost`, dan `retired`; eksemplar yang sedang dipinjam aktif (`borrowed`) tidak boleh diubah ke status selain `circulating`.
6. **Kalkulasi Keterlambatan Kalender:**
   - Perhitungan mengacu pada zona waktu yang dikonfigurasi pada `lending_settings` (bawaan `Asia/Jakarta` WIB, mendukung `Asia/Makassar`, `Asia/Jayapura`, dan `UTC`) melalui `LendingService::getNow()`.
   - Rumus:
     $$\text{Hari Terlambat} = \max(0, \text{Tanggal Efektif Pengembalian} - \text{Tanggal Jatuh Tempo})$$
   - Pengembalian pada atau sebelum tanggal jatuh tempo menghasilkan 0 hari terlambat (Denda = Rp 0).
   - Pengembalian 1 hari setelah tanggal jatuh tempo dihitung terlambat 1 hari.
7. **Snapshot Tarif Denda:**
   - Besaran denda harian (bawaan Rp 1.000/hari, dapat dikonfigurasi pada rentang Rp 0–1.000.000) disimpan sebagai snapshot pada setiap baris item transaksi (`loan_items.daily_fine_rate`).
   - Jika pengelola mengubah konfigurasi tarif denda global di masa mendatang, nominal transaksi peminjaman lama tidak akan terpengaruh.
8. **Denda Berjalan, Denda Final, & Pelunasan Pembayaran:**
   - **Estimasi Denda Berjalan:** Nilai kalkulasi dinamis sementara pada transaksi berstatus `borrowed` yang telah melewati jatuh tempo. Nilai ini terus bertambah setiap pergantian hari kalender.
   - **Denda Final & Pelunasan:** Nilai nominal denda yang dihitung dan dikunci secara permanen ke dalam tabel `fines` saat admin menekan konfirmasi pengembalian buku fisik (`payment_status = unpaid` jika > 0). Admin dapat menandai denda sebagai lunas (`payment_status = paid`, mencatat `paid_at`) secara atomik sehingga anggota menerima notifikasi konfirmasi pelunasan (`type = fine`).
9. **Siklus Hidup Status Anggota:**
   - **Nonaktif:** Akun tidak dapat login ke sistem, namun seluruh data profil dan relasi transaksi tetap utuh di database. Sesi login yang sedang aktif langsung dihapus seketika.
   - **Arsip (*Soft Delete*):** Data anggota disembunyikan dari daftar utama dan dipindahkan ke tabel arsip (`members.deleted_at`). Anggota yang memiliki pinjaman aktif dilarang diarsipkan, dan anggota yang diarsipkan ditolak pada proses login maupun `LendingService::borrowBook()`.
   - **Pemulihan (*Restore*):** Anggota yang diarsipkan dapat dipulihkan ke daftar utama. Untuk alasan keamanan, anggota dipulihkan dalam status nonaktif dan sistem memvalidasi keunikan email serta NIM terhadap anggota aktif yang ada.
10. **Proteksi Akun Administrator:**
    - Administrator tidak dapat menonaktifkan atau menghapus akun miliknya sendiri.
    - Administrator aktif terakhir di dalam sistem dilindungi secara atomik sehingga tidak dapat dinonaktifkan atau dihapus.
    - Administrator yang memiliki riwayat mencatat sirkulasi (`processed_by` atau `received_by`) dialihkan ke status nonaktif jika dihapus, bukan dihapus permanen.

---

## 11. Pengelolaan Foto Profil dan Penyimpanan Berkas

Layanan foto profil dikelola terpusat melalui `App\Services\ProfilePhotoService`:

- **Sifat Unggahan:** Bersifat opsional saat registrasi publik, penambahan admin baru, maupun pembaruan profil mandiri.
- **Format yang Diterima:** `jpeg`, `png`, dan `webp`.
- **Ukuran Berkas Maksimal:** 2 MB (2.048 KB).
- **Dimensi Gambar Maksimal:** 4096 &times; 4096 piksel.
- **Lokasi Penyimpanan:** Disimpan pada disk `public` di bawah subdirektori `profile-photos/` (`storage/app/public/profile-photos/`).
- **Akses Publik Berkas:** Berkas foto diakses melalui URL publik menggunakan tautan simbolis (`Storage::disk('public')->url(...)`). Pastikan perintah `php artisan storage:link` telah dijalankan.
- **Pembersihan Berkas Otomatis:**
  - Saat pengguna mengunggah foto profil baru untuk menggantikan foto lama, berkas foto lama otomatis dihapus dari penyimpanan.
  - Saat pengguna memilih opsi hapus foto profil, berkas fisik dihapus dan kolom `profile_photo_path` di basis data disetel menjadi `null`.
  - Penghapusan berkas dilengkapi validasi pencegahan *directory traversal* (`..`) dan verifikasi awalan direktori `profile-photos/`.
- **Avatar Default (Fallback):** Jika profil pengguna belum memiliki foto atau berkas foto tidak ditemukan di storage, antarmuka secara otomatis menampilkan avatar lingkaran yang memuat inisial huruf pertama nama pengguna.

---

## 12. Scheduler dan Background Process

### A. Scheduler Pemantauan Keterlambatan
Sistem menyediakan perintah Artisan terpusat untuk mendeteksi transaksi peminjaman aktif yang melewati batas tanggal jatuh tempo:

```bash
php artisan library:check-overdue
```

- **Mekanisme Kerja:** Memanggil `LendingService::sendOverdueNotifications()` untuk memindai seluruh `loan_items` berstatus `borrowed` dengan `due_on < hari_ini` secara bertahap (`chunkById(100)`).
- **Deduplikasi Notifikasi:** Sistem memeriksa apakah rekaman notifikasi bertipe `overdue` untuk item peminjaman bersangkutan sudah pernah dibuat. Jika sudah ada, sistem tidak akan membuat notifikasi duplikat meskipun perintah atau tombol pengingat manual dijalankan berulang kali.
- **Jadwal Otomatis (`routes/console.php`):**
  ```php
  Schedule::command('library:check-overdue')
      ->dailyAt('00:01')
      ->timezone('Asia/Jakarta');
  ```
- **Menjalankan Scheduler di Lingkungan Lokal:**
  ```bash
  php artisan schedule:work
  ```
- **Menjalankan Scheduler di Server Produksi:**
  Tambahkan baris berikut ke konfigurasi crontab server:
  ```bash
  * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
  ```

### B. Antrean Pekerjaan (Queue Worker)
Konfigurasi queue default disetel ke driver `database` pada `.env.example`.
- **Menjalankan Queue Worker Lokal:**
  ```bash
  php artisan queue:listen --tries=1 --timeout=0
  ```
- **Pada Server Produksi:** Disarankan menggunakan process supervisor seperti **Supervisor** untuk menjaga proses `php artisan queue:work` tetap berjalan terus-menerus di latar belakang.

### C. Perintah Pembersihan Data (Purge Command)
Aplikasi menyediakan perintah untuk membersihkan data anggota mahasiswa dan transaksi peminjaman secara aman:
- **Simulasi Uji Coba (Dry-Run):**
  ```bash
  php artisan library:purge-members-loans --dry-run
  ```
- **Eksekusi Permanen Terkonfirmasi:**
  ```bash
  php artisan library:purge-members-loans --execute
  ```
  Perintah ini membersihkan akun anggota mahasiswa, data transaksi sirkulasi, denda, berkas foto profil anggota terkait, dan sesi aktif dalam transaksi basis data, dengan tetap mempertahankan data akun administrator, master buku, master kategori, dan eksemplar inventaris.

### D. Perintah Backfill Kode Buku (`books:backfill-codes`)
Aplikasi menyediakan perintah Artisan untuk mengisi `book_code` yang kosong pada data buku lama tanpa mengubah kode buku yang sudah ada atau sudah terikat dengan transaksi:
- **Simulasi Uji Coba (Dry-Run):**
  ```bash
  php artisan books:backfill-codes --dry-run
  ```
- **Eksekusi Pengisian Kode:**
  ```bash
  php artisan books:backfill-codes
  ```
  Perintah ini memproses buku (termasuk buku yang diarsipkan) yang nilai `book_code`-nya `NULL` atau string kosong dengan menghasilkan kode otomatis `BK-{TAHUN}-{00001}` berdasarkan tahun pembuatan buku secara aman dalam transaksi basis data.

---

## 13. Pengujian Otomatis (Test Suite)

Pengujian dibangun menggunakan **Pest PHP Framework** bersama PHPUnit untuk memverifikasi fungsionalitas dan keamanan sistem secara komprehensif.

### Konfigurasi Lingkungan Pengujian
Pengujian otomatis dikonfigurasi melalui berkas `phpunit.xml` dengan spesifikasi lingkungan terisolasi:
- Basis data: SQLite In-Memory (`DB_DATABASE=:memory:`).
- Driver antrean: `sync`.
- Driver sesi, cache, dan mail: `array`.
- Enkripsi password cepat: `BCRYPT_ROUNDS=4`.

### Menjalankan Pengujian
Jalankan seluruh rangkaian pengujian fitur:
```bash
php artisan test
```
Atau menggunakan test runner Pest secara langsung:
```bash
vendor/bin/pest
```
Untuk menjalankan pengujian pada berkas fitur tertentu:
```bash
vendor/bin/pest tests/Feature/LendingAndFineTest.php
```

### Cakupan Pengujian Utama:
1. **Otorisasi & Autentikasi (`AuthAndRoleTest`):** Registrasi publik selalu menghasilkan peran `member`, penolakan manipulasi peran formulir, pengalihan rute login sesuai peran, penolakan akses tamu dari rute internal, dan isolasi anggota dari rute panel admin.
2. **Seeder Administrator (`UsersSeederTest`):** Pengujian `UsersSeeder` untuk memastikan hanya membuat satu akun admin sesuai `config('auth.admin.*')`, pembaruan kredensial/status tanpa duplikasi, dan validasi penolakan jika `ADMIN_EMAIL` atau `ADMIN_PASSWORD` kosong.
3. **Manajemen Administrator (`AdminManagementTest`):** CRUD admin, proteksi akun sendiri, proteksi admin aktif terakhir, upload/ganti/hapus foto profil admin, serta penanganan admin dengan riwayat transaksi sirkulasi.
4. **Katalog, Kode Buku Otomatis, & Inventaris (`BookCrudTest`):** Generasi otomatis dan sekuensial `book_code` per tahun, penolakan input `book_code` manual dan proteksi saat update, mekanisme *retry* bentrok indeks unik tanpa salah tangani duplikat ISBN, perintah `books:backfill-codes`, batas penurunan stok, serta penghapusan aman (arsip vs hapus permanen).
5. **Kategori AJAX & Manajemen Kategori (`CategoryManagementTest`):** Penambahan kategori via modal, normalisasi teks, penanganan duplikasi *case-insensitive*, dan respons JSON.
6. **Ekstensi Katalog, Arsip Buku, Eksemplar, Ekspor CSV, & Keamanan (`ExtendedCatalogReportAndSecurityTest`):** Verifikasi header keamanan HTTP (`SecurityHeadersMiddleware`), arsip & pemulihan buku, hapus sampul buku, pembaruan status eksemplar fisik (beserta larangan ubah saat dipinjam), CRUD penuh kategori beserta proteksi hapus kategori terpakai, ekspor laporan CSV (filter, UTF-8 BOM, sanitasi anti formula injection), pengingat keterlambatan manual tanpa duplikasi, serta pencegahan query N+1 pada halaman buat peminjaman.
7. **Manajemen Denda & Pengaturan Sirkulasi (`FineAndSettingManagementTest`):** Pembatasan akses tamu dan anggota pada manajemen denda dan pengaturan, pelunasan denda beserta notifikasi konfirmasi `fine`, pencegahan pelunasan ganda, validasi serta pembaruan parameter peminjaman/denda/zona waktu dan penerapannya langsung pada transaksi baru.
8. **Siklus Anggota & Arsip (`MemberCrudTest`, `MemberCreateTest`, `MemberArchiveAndLifecycleTest`):** Validasi NIM unik, aktivasi/nonaktivasi instan pemutus sesi, pencegahan arsip jika memiliki pinjaman aktif, serta pemulihan aman dengan validasi benturan email/NIM.
9. **Sirkulasi Peminjaman & Denda (`LendingAndFineTest`):** Transaksi atomik peminjaman, batas kuota maksimal buku, penolakan pinjaman duplikat judul yang sama, penurunan stok saat pinjam, pengembalian stok saat selesai, kalkulasi denda keterlambatan kalender objektif, snapshot tarif denda harian, dan penguncian denda final.
10. **Antarmuka & Komponen Responsif (`DashboardRecentLoansAndSidebarBrandTest`, `MemberDashboardTest`, `PaginationAndResponsiveTest`):** Verifikasi tabel 10 transaksi terbaru, kartu 5 peminjaman terlambat, 4 koleksi buku baru, navigasi sidebar brand, serta pengalihan halaman otomatis jika nomor paginasi melebihi batas.
11. **Pengelolaan Profil & Foto (`ProfileManagementTest`, `ProfilePhotoTest`):** Validasi format dan ukuran foto (JPEG/PNG/WebP maks 2 MB), pembersihan berkas lama saat diganti, proteksi path traversal, dan pengubahan kata sandi.
12. **Laporan & Notifikasi (`ReportAndNotificationTest`):** Filter laporan peminjaman, pembuatan berkas PDF A4 landscape, serta deduplikasi notifikasi keterlambatan pada scheduler.
13. **Perintah Purge Data (`PurgeMembersAndLoansTest`):** Pengujian opsi `--dry-run` dan `--execute` penghapusan data anggota dan transaksi.
14. **Migrasi Tailwind Area Anggota (`MemberTailwindMigrationTest`):** Verifikasi bahwa seluruh antarmuka anggota (dashboard, katalog, detail buku, peminjaman, detail transaksi, notifikasi, profil) tidak memuat stylesheet atau bundle JS Bootstrap 5.3, tidak memuat CDN Bootstrap Icons, menggunakan modal dan navigasi tanpa atribut `data-bs-*`, menggunakan paginasi Tailwind mandiri, serta memastikan panel admin AdminLTE tetap berjalan normal tanpa regresi.

---

## 14. Struktur Direktori Proyek

Ringkasan struktur direktori utama aplikasi:

```text
SIP/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── BackfillBookCodesCommand.php     # Command pengisian book_code kosong pada data lama
│   │       ├── CheckOverdueLoansCommand.php     # Command scheduler pemantau keterlambatan
│   │       └── PurgeMembersAndLoansCommand.php  # Command pembersihan data anggota & sirkulasi
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                           # Controller panel administrator
│   │   │   │   ├── AdminUserController.php
│   │   │   │   ├── BookController.php
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── FineController.php
│   │   │   │   ├── LoanController.php
│   │   │   │   ├── MemberController.php
│   │   │   │   ├── ProfileController.php
│   │   │   │   ├── ReportController.php
│   │   │   │   ├── ReturnController.php
│   │   │   │   └── SettingController.php
│   │   │   ├── Member/                          # Controller portal anggota mahasiswa
│   │   │   │   ├── BookController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── LoanController.php
│   │   │   │   ├── NotificationController.php
│   │   │   │   └── ProfileController.php
│   │   │   ├── AuthController.php               # Login, registrasi publik, logout
│   │   │   └── Controller.php                   # Base controller & helper paginasi
│   │   ├── Middleware/
│   │   │   ├── RoleMiddleware.php               # Penegakan otorisasi peran admin & member
│   │   │   └── SecurityHeadersMiddleware.php    # Penambahan header keamanan HTTP standar
│   │   └── Requests/
│   │       └── Admin/                           # Form Request validasi katalog buku
│   │           ├── StoreBookRequest.php
│   │           └── UpdateBookRequest.php
│   ├── Models/
│   │   ├── Book.php                             # Model master buku, auto-kode, & stok
│   │   ├── BookCopy.php                         # Model eksemplar inventaris fisik buku
│   │   ├── Category.php                         # Model kategori buku
│   │   ├── Fine.php                             # Model denda final & status pembayaran
│   │   ├── LendingSetting.php                   # Model konfigurasi sirkulasi perpustakaan
│   │   ├── Loan.php                             # Model header transaksi peminjaman
│   │   ├── LoanItem.php                         # Model detail item peminjaman & kalkulasi denda
│   │   ├── Member.php                           # Model profil keanggotaan mahasiswa (SoftDeletes)
│   │   ├── Notification.php                     # Model notifikasi keterlambatan & denda in-app
│   │   └── User.php                             # Model akun pengguna & autentikasi
│   ├── Providers/
│   │   └── AppServiceProvider.php               # Scoped LendingService, invalidasi cache, & rate limiter
│   └── Services/
│       ├── LendingService.php                   # Layanan logika sirkulasi, stok, denda, & notifikasi
│       └── ProfilePhotoService.php              # Layanan upload, validasi, & hapus foto profil
├── bootstrap/
│   ├── app.php                                  # Konfigurasi routing, middleware, exceptions
│   └── providers.php
├── config/                                      # Berkas konfigurasi framework Laravel (termasuk auth.admin)
├── database/
│   ├── factories/                               # Factory model untuk pengujian
│   ├── migrations/                              # Berkas migrasi skema tabel basis data
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── LibraryDemoSeeder.php                # Seeder data awal & demo operasional
│       └── UsersSeeder.php                      # Seeder akun administrator saja
├── public/
│   ├── css/
│   │   ├── adminlte.css                         # Aset gaya AdminLTE v4
│   │   └── admin-components.css                 # Penyesuaian antarmuka panel admin
│   └── images/
│       └── book-placeholder.svg                 # Gambar pengganti sampul buku default
├── resources/
│   ├── css/
│   │   └── app.css                              # Entrypoint CSS Tailwind v4
│   ├── js/
│   │   ├── app.js                               # Entrypoint JavaScript aplikasi
│   │   ├── bootstrap.js
│   │   └── member.js                            # Skrip vanilla JS interaktif area anggota (menu, dropdown, modal, alert)
│   └── views/
│       ├── admin/                               # Tampilan panel administrator (AdminLTE v4)
│       │   ├── books/                           # Termasuk archive.blade.php (Arsip Buku)
│       │   ├── categories/                      # Kelola kategori buku (index.blade.php)
│       │   ├── fines/                           # Manajemen denda & pembayaran (index.blade.php)
│       │   └── settings/                        # Pengaturan peminjaman & denda (edit.blade.php)
│       ├── components/                          # Komponen Blade reusable
│       │   └── icon.blade.php                   # Komponen ikon SVG lokal mandiri anggota
│       ├── layouts/                             # Tata letak dasar (admin.blade.php & member.blade.php)
│       ├── member/                              # Tampilan portal anggota mahasiswa (Tailwind CSS)
│       ├── pagination/                          # Tampilan paginasi kustom
│       │   └── member.blade.php                 # Paginasi Tailwind mandiri area anggota
│       ├── portals/                             # Formulir login dan pendaftaran publik
│       └── home.blade.php                       # Beranda utama publik
├── routes/
│   ├── console.php                              # Definisi scheduler tugas harian
│   └── web.php                                  # Definisi rute web aplikasi
├── storage/
│   └── app/
│       └── public/                              # Target penyimpanan publik (covers & profile-photos)
├── tests/
│   ├── Feature/                                 # Kumpulan pengujian fitur Pest/PHPUnit
│   ├── Unit/
│   └── Pest.php
├── .env.example                                 # Template konfigurasi environment
├── composer.json                                # Definisi dependensi PHP
├── package.json                                 # Definisi dependensi JavaScript / Vite
├── phpunit.xml                                  # Konfigurasi lingkungan pengujian
└── vite.config.js                               # Konfigurasi Vite & Tailwind CSS
```

---

## 15. Pemecahan Masalah (Troubleshooting)

Berikut adalah panduan penyelesaian masalah umum pada konfigurasi dan operasional aplikasi:

### 1. Gambar Sampul Buku atau Foto Profil Tidak Tampil
- **Penyebab:** Tautan simbolis storage belum dibuat, atau variabel `APP_URL` pada `.env` tidak sesuai dengan alamat akses browser.
- **Solusi:**
  1. Jalankan perintah pembuatan symlink:
     ```bash
     php artisan storage:link
     ```
  2. Periksa berkas `.env`, pastikan nilai `APP_URL` sesuai dengan URL aplikasi lokal (misalnya `http://127.0.0.1:8000`).

### 2. Tampilan Frontend Berantakan atau "Unable to locate file in Vite manifest"
- **Penyebab:** Berkas manifes build Vite (`public/build/manifest.json`) belum terkompilasi, atau dev server Vite belum aktif.
- **Solusi:**
  - Untuk lingkungan produksi atau pengujian lokal standar, lakukan kompilasi aset:
    ```bash
    npm run build
    ```
  - Untuk mode pengembangan aktif dengan *hot-module-replacement*:
    ```bash
    npm run dev
    ```

### 3. Batas Ukuran Unggah Berkas Melebihi Kapasitas Server (HTTP 413)
- **Penyebab:** Batasan ukuran unggah PHP bawaan lebih kecil dari ukuran berkas gambar yang diunggah.
- **Solusi:**
  Buka berkas `php.ini` pada server/PHP Anda dan sesuaikan nilai berikut:
  ```ini
  upload_max_filesize = 5M
  post_max_size = 10M
  ```
  Kemudian restart web server atau PHP server Anda.

### 4. Gagal Terhubung ke Basis Data (*Database Connection Refused*)
- **Penyebab:** Server MySQL/MariaDB belum aktif, port salah, atau kredensial pada `.env` tidak sesuai.
- **Solusi:**
  1. Pastikan service MySQL/MariaDB pada XAMPP/Laragon dalam status aktif (*running*).
  2. Periksa parameter `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada file `.env`.
  3. Lakukan pengujian koneksi dan bersihkan cache konfigurasi:
     ```bash
     php artisan config:clear
     ```

### 5. Notifikasi Keterlambatan Otomatis Tidak Terbit
- **Penyebab:** Perintah scheduler belum dijalankan di server.
- **Solusi:**
  - Pada lingkungan lokal: pastikan menjalankan `php artisan schedule:work` di jendela terminal terpisah.
  - Pada server produksi: pastikan baris cron job scheduler Laravel telah ditambahkan ke crontab server pengguna web.
  - Untuk memeriksa eksekusi secara langsung: jalankan `php artisan library:check-overdue` secara manual di terminal.

### 6. Perubahan Pengaturan `.env` Tidak Berpengaruh
- **Penyebab:** Konfigurasi aplikasi tersimpan dalam cache Laravel.
- **Solusi:**
  Jalankan perintah pembersihan cache konfigurasi:
  ```bash
  php artisan config:clear
  php artisan cache:clear
  ```

---

## 16. Keterbatasan Sistem dan Pengembangan Lanjutan

Dokumentasi ini memetakan kondisi implementasi kode saat ini beserta batasan rancangan sistem:

1. **Penerimaan Pembayaran Denda Fisik:**
   Sistem menghitung keterlambatan secara otomatis, mencatat nominal denda final pada basis data saat pengembalian buku fisik, serta menyediakan fitur pencatatan pelunasan denda (`unpaid` ke `paid`) beserta notifikasi konfirmasi pelunasan. Namun, sistem saat ini belum terintegrasi dengan gateway pembayaran online (*payment gateway*) sehingga pembayaran tetap diverifikasi secara langsung oleh petugas di meja sirkulasi.
2. **Kanal Notifikasi:**
   Notifikasi keterlambatan pengembalian buku (`overdue`) maupun konfirmasi pelunasan denda (`fine`) diimplementasikan sebagai notifikasi dalam aplikasi (*in-app notification*) pada tabel `notifications`. Sistem belum menyertakan pengiriman notifikasi eksternal melalui gateway email, SMS, atau WhatsApp.
3. **Penyelesaian Transaksi Sirkulasi:**
   Proses pengembalian buku fisik diwajibkan melalui meja sirkulasi perpustakaan untuk diverifikasi keutuhan fisiknya oleh administrator perpustakaan. Mahasiswa tidak dapat melakukan penyelesaian pengembalian mandiri (*no self-return*).
4. **Ketergantungan Bootstrap pada Panel Admin:**
   Dependensi Bootstrap 5.3, Bootstrap Icons v1.13.1, dan OverlayScrollbars v2.16.0 sengaja dipertahankan secara khusus pada area panel administrator (`resources/views/layouts/admin.blade.php`) demi menjaga integritas tata letak AdminLTE v4. Area portal anggota dan halaman publik telah sepenuhnya terisolasi dan menggunakan Tailwind CSS v4 tanpa dependensi Bootstrap.
5. **Cakupan Verifikasi Tampilan:**
   Fungsionalitas tampilan, ketiadaan aset Bootstrap, struktur elemen HTML/ARIA, dan kelengkapan formulir diverifikasi melalui automated feature test suite (emulasi request/response HTTP) dan static analysis file. Verifikasi visual interaktif di peramban riil melalui Chrome DevTools belum dilakukan secara langsung.

---

## 17. Lisensi

Repositori aplikasi ini tidak menyertakan berkas lisensi tersendiri. Framework Laravel yang menjadi fondasi aplikasi ini merupakan perangkat lunak sumber terbuka di bawah lisensi [MIT License](https://opensource.org/licenses/MIT).
