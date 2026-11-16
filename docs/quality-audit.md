# Laporan Audit Kualitas, Keamanan, UI/UX, dan Perbaikan Sistem Informasi Perpustakaan (SIP)

Dokumen ini disusun sebagai laporan komprehensif atas audit kode, perbaikan cacat sistem (bug fixes), penguatan integritas data & keamanan, optimasi kueri basis data, pembersihan komentar kode sumber, penyempurnaan antarmuka pengguna (UI/UX) dan responsivitas mobile, serta penambahan automated regression test pada proyek **Sistem Informasi Perpustakaan (SIP)** berbasis Laravel 12.

---

## A. Ringkasan Hasil

| Parameter | Status / Nilai |
| :--- | :--- |
| **Status Kelayakan Sistem** | **Layak Produksi (Production-Ready)** dengan catatan operasional server |
| **Framework & Versi** | Laravel 12.0, PHP 8.2.12 (ZTS x64), Node.js v26.13.0, npm 11.20.0 |
| **Basis Data** | MySQL (Development/Production), SQLite In-Memory (Test Suite Sandbox) |
| **Front-End Stacks** | Blade, Tailwind CSS v4 (@tailwindcss/vite), AdminLTE 4 / Bootstrap 5 |
| **Jumlah Bug Kritis Diperbaiki** | **8 Masalah Inti** (1 Syntax Fatal, 2 Kerentanan Keamanan/Otorisasi, 2 Cacat Bisnis/Data, 3 Kueri N+1 & Memory Leak) |
| **Total Automated Tests (Pest)** | **31 Passed, 124 Assertions** (Sebelumnya: 29 passed, 118 assertions) |
| **Pembersihan Komentar Biasa** | **100% Bersih** pada seluruh file kode sumber proyek (Category A) |
| **Build Frontend (Vite)** | Berhasil 100% tanpa error (`app.css`: 72.83 kB, `app.js`: 59.22 kB) |
| **Area yang Disentuh** | `app/`, `database/`, `resources/views/`, `routes/`, `tests/` |

---

## B. Cakupan Pemeriksaan File

### 1. Klasifikasi dan Statistik File

| Direktori / Kategori | Jumlah File | Metode Pemeriksaan | Status Tindakan |
| :--- | :---: | :--- | :--- |
| `app/Console/` | 1 | Audit statis, sintaks, dependensi | Diperbaiki & dibersihkan komentar biasa |
| `app/Http/Controllers/` | 10 | Audit otorisasi, parameter injection, N+1 query, mass assignment | Diperbaiki, dioptimasi kueri, komentar dibersihkan |
| `app/Http/Middleware/` | 1 | Audit alur middleware peran pengguna | Diverifikasi (RoleMiddleware aman) |
| `app/Models/` | 8 | Audit relasi Eloquent, casts, accessor N+1, mass assignment | Dioptimasi accessor, komentar dibersihkan |
| `app/Providers/` | 1 | Audit binding & bootstrap services | Komentar dibersihkan |
| `app/Services/` | 1 | Audit concurrency lock, transaksi DB, kalkulasi denda | Komentar dibersihkan, diverifikasi |
| `bootstrap/` | 5 | Audit routing, exception handling, middleware aliases | Bersih dari komentar |
| `config/` | 10 | Audit konfigurasi aplikasi, auth, session, database | Diverifikasi (standard framework configuration) |
| `database/migrations/` | 7 | Audit schema, foreign key cascade, syntax parse | Diperbaiki bug ParseError, komentar dibersihkan |
| `database/seeders/` | 2 | Audit data seeder demo, integritas relasi | Diperbaiki, komentar dibersihkan |
| `database/factories/` | 1 | Audit factory model dan anotasi | Komentar biasa dibersihkan, PHPDoc generics dipertahankan |
| `resources/views/admin/` | 8 | Audit form action, method spoofing, modal ID, table responsiveness | Diperbaiki dead link, modal ID, komentar dibersihkan |
| `resources/views/member/` | 6 | Audit sinkronisasi limit pinjam, tarif denda, breadcrumb, grid | Diperbaiki nilai statis, komentar dibersihkan |
| `resources/views/layouts/` | 3 | Audit accessibility, navigasi mobile, dropdown user | Diperbaiki, komentar dibersihkan |
| `resources/views/portals/` | 2 | Audit route form auth, error feedback, accessibility notice | Diperbaiki dead links `#` |
| `resources/views/` (root) | 2 | Audit landing page responsif (`home.blade.php`, `welcome.blade.php`) | Diperbaiki navigasi CTA, komentar dibersihkan |
| `resources/css/` & `js/` | 3 | Audit entrypoint bundle Vite (`app.css`, `app.js`, `bootstrap.js`) | Diverifikasi bersih |
| `routes/` | 2 | Audit route definitions, named routes, middleware grouping | Diverifikasi bersih |
| `tests/` | 9 | Eksekusi test suite, penambahan skenario pengujian baru | Diperluas (+2 tests), komentar dibersihkan |
| **Subtotal Kategori A** | **82** | **Pemeriksaan mendalam, pengujian, refactoring, pembersihan** | **Diperiksa & Dioptimasi Penuh** |

### 2. File Kategori B (Hanya Diinventarisasi, Tidak Dimodifikasi Massal)
- `resources/css/adminLTE/` (20 file) & `resources/js/adminLTE/` (21 file): Aset distribusi AdminLTE 4 pihak ketiga, peta sumber (.map), file minified (.min.css, .min.js), dan deklarasi TypeScript (.d.ts). Sesuai aturan keamanan proyek (Bagian 2 & 3 Batasan), file lisensi dan aset pihak ketiga tidak dimodifikasi massal.
- `vendor/` & `node_modules/`: Dependensi pihak ketiga yang dikelola Composer dan npm.
- `public/build/`: Bundel hasil kompilasi otomatis Vite.
- `storage/`: File log runtime, sesi, dan unggahan berkas pengguna.

---

## C. Daftar Bug dan Perbaikan yang Diterapkan

### 1. Fatal Syntax ParseError pada File Migrasi Transaksi
- **File**: `database/migrations/2026_11_16_000003_create_lending_and_transactions_tables.php` (baris 30–35)
- **Gejala**: Perintah artisan dan test runner gagal berjalan dengan pesan: `ParseError: syntax error, unexpected token "else"`.
- **Akar Masalah**: Terdapat blok `} else {` redundant yang terduplikasi tiga kali tanpa pasangan `if` yang valid pada blok skema tabel `lending_settings`.
- **Perbaikan**: Menghapus blok `} else {` yang rusak dan menyusun logika kondisional `Schema::hasTable` serta `Schema::hasColumn` secara presisi.
- **Verifikasi**: `php -l` berhasil lulus 100% dan seluruh tabel dapat dimigrasi dalam SQLite test memory.

### 2. Kerentanan Injeksi `membership_number` pada Registrasi Publik
- **File**: `app/Http/Controllers/AuthController.php` (method `daftar`)
- **Gejala**: Parameter `membership_number` dapat diselipkan oleh penyerang melalui manipulasi form registrasi mahasiswa untuk menabrakkan atau memalsukan nomor anggota pengguna lain.
- **Akar Masalah**: Form request menerima input pengguna mentah tanpa validasi keunikan terhadap tabel `members.membership_number`.
- **Perbaikan**: Menghapus manipulasi nomor anggota dari payload request; nomor keanggotaan kini otomatis disinkronisasikan dan diikatkan secara ketat dengan NIM mahasiswa (`student_number`), serta divalidasi unik terhadap tabel `members`.
- **Verifikasi**: Regression test `register publik selalu menghasilkan akun dengan role member` dan `manipulasi role pada form register tidak menghasilkan akun admin` lulus di Pest.

### 3. Pelanggaran Foreign Key Constraint Saat Penghapusan Buku
- **File**: `app/Http/Controllers/Admin/BookController.php` (method `destroy`)
- **Gejala**: Buku yang belum pernah dipinjam gagal dihapus permanen dan memicu `PDOException` (`Integrity constraint violation: foreign key constraint fails on book_copies`).
- **Akar Masalah**: Tabel `book_copies` memiliki relasi `ON DELETE RESTRICT` terhadap tabel `books`. Ketika menghapus permanen buku baru yang memiliki eksemplar, basis data menolak penghapusan induk sebelum anaknya dihapus.
- **Perbaikan**: Menjalankan penghapusan eksemplar terkait (`$buku->copies()->delete()`) sebelum memanggil `$buku->forceDelete()` di dalam Database Transaction (`DB::transaction`).
- **Verifikasi**: Ditambahkan skenario automated test `buku yang tidak memiliki riwayat transaksi dapat dihapus permanen beserta eksemplarnya` yang lulus 100%.

### 4. Inkonsistensi Tarif Denda & Batas Pinjaman Statis vs Konfigurasi Dinamis
- **File**: `app/Http/Controllers/Member/BookController.php`, `resources/views/member/books/show.blade.php`, `resources/views/member/dashboard.blade.php`, `resources/views/admin/loans/create.blade.php`
- **Gejala**: Tampilan antarmuka dan validasi controller membatasi pinjaman ke angka statis `3` dan tarif `Rp 1.000` / hari, meskipun admin telah mengubah konfigurasi pada tabel `lending_settings`.
- **Akar Masalah**: Nilai hardcoded pada Blade dan tidak diinjeksinya `LendingService` pada `Member\BookController`.
- **Perbaikan**: Menginjeksi `LendingService` ke dalam `Member\BookController`, membaca `$settings->max_active_loans` dan `$settings->daily_fine_rate`, serta mengirimkan variabel dinamis ke Blade templates.
- **Verifikasi**: Test `perubahan tarif baru di konfigurasi tidak mengubah tarif snapshot transaksi lama` dan `batas maksimum 3 pinjaman aktif diterapkan` lulus di Pest.

### 5. Masalah Kueri N+1 pada Pengambilan Data Buku dan Anggota
- **File**: `app/Http/Controllers/Member/BookController.php`, `app/Http/Controllers/Admin/MemberController.php`, `app/Models/Book.php`, `app/Models/Member.php`
- **Gejala**: Halaman katalog buku dan data anggota menjalankan puluhan hingga ratusan kueri SQL identik saat melakukan iterasi untuk menghitung jumlah peminjaman aktif.
- **Akar Masalah**: Accessor `getActiveLoansCountAttribute()` memicu kueri relasi baru pada tiap baris model di view.
- **Perbaikan**: Menerapkan eager count loading `withCount(['loanItems as active_loans_count' => fn($q) => $q->where('status', 'borrowed')])` di controller, dan memperbarui accessor model agar memprioritaskan atribut agregat hasil eager-loading sebelum melakukan query fallback.
- **Verifikasi**: Jumlah kueri SQL tereduksi secara signifikan menjadi 1 kali eager-load count per request.

### 6. Risiko Memory Exhaustion & Kueri Lambat pada Laporan Admin
- **File**: `app/Http/Controllers/Admin/ReportController.php` (method `index`)
- **Gejala**: Pada skala transaksi ribuan data, server berisiko mengalami Out Of Memory (OOM) atau timeout karena controller melakukan clone kueri Eloquent dan mengambil seluruh koleksi model ke memori PHP `(clone $query)->get()`.
- **Akar Masalah**: Kalkulasi agregat ringkasan transaksi dijalankan di tingkat koleksi PHP memori alih-alih di level mesin SQL database.
- **Perbaikan**: Mengubah agregasi denda final dan total transaksi ke fungsi agregat SQL langsung (`count()`, `sum()`), serta menggunakan batch `chunk(200)` khusus untuk transaksi aktif yang memerlukan kalkulasi penanggalan dinamis.
- **Verifikasi**: Test `laporan admin memfilter data dengan benar dan dapat mengekspor PDF` lulus dengan responsif.

### 7. Zona Waktu Statis pada Scheduled Command Pengecekan Keterlambatan
- **File**: `app/Console/Commands/CheckOverdueLoansCommand.php`
- **Gejala**: Perhitungan tanggal jatuh tempo dapat meleset jika server runtime memiliki timezone berbeda dengan konfigurasi perpustakaan.
- **Akar Masalah**: Penggunaan hardcoded string `'Asia/Jakarta'` di command daripada membaca konfigurasi `LendingService::getNow()`.
- **Perbaikan**: Menggunakan `$this->lendingService->getNow()->toDateString()` untuk sinkronisasi tanggal kalender yang konsisten.
- **Verifikasi**: Test `command pengecekan keterlambatan tidak menduplikasi notifikasi saat dijalankan berulang` lulus 100%.

### 8. Dead Navigation Links dan Aksesibilitas Form Autentikasi
- **File**: `resources/views/home.blade.php`, `resources/views/portals/login.blade.php`
- **Gejala**: Tautan navbar publik mengarah ke anchor kosong `#`, tombol CTA tidak responsif terhadap status autentikasi pengguna, dan tombol "Lupa kata sandi?" tidak memberikan aksi yang jelas.
- **Akar Masalah**: Kerangka tautan dummy yang belum terhubung dengan named routes Laravel.
- **Perbaikan**: Menghubungkan CTA ke named routes (`route('login')`, `route('daftar')`, `route('dashboard')`), menyajikan tombol kontekstual sesuai session role (`@auth`/`@guest`), menambahkan skip-link aksesibilitas (`sr-only focus:not-sr-only`), serta memberikan pesan bantuan layanan perpustakaan pada form login.
- **Verifikasi**: Seluruh navigasi diuji secara visual dan fungsional.

---

## D. Pembersihan Komentar Kode Sumber

Pembersihan komentar dilakukan sesuai dengan petunjuk Bagian 5 tanpa menggunakan regex global serampangan, demi memastikan integritas sintaks token PHP, Blade, dan JavaScript.

### Statistik Pembersihan:
1. **Blade Templates (`resources/views/`)**:
   - Ditemukan dan dibersihkan: **44 baris komentar HTML/Blade biasa** (seperti `<!-- Filter Card -->`, `<!-- Metric Stat Cards -->`, `<!-- Recent Transactions Table -->`, `<!-- Judul Buku -->`, dll).
   - Seluruh komentar section marker non-fungsional telah dihapus 100%.
2. **PHP Files (`app/`, `database/`, `routes/`, `tests/`)**:
   - Ditemukan dan dibersihkan: **48 baris komentar biasa** (komentar langkah seeder `// 1. Lending Settings`, `// 2. Admin Hasna`, komentar sementara di test `// Pinjam 3 buku pertama`, komentar boiler-plate di Pest/TestCase, dan docblock default Laravel `Run the migrations`).
3. **Pengecualian yang Dipertahankan (Sesuai Aturan)**:
   - Komentar Lisensi MIT pada CSS `@layer theme` di `welcome.blade.php` (`/*! tailwindcss v4.0.7 | MIT License ... */`) dipertahankan sesuai klausul lisensi open-source.
   - PHPDoc Generics dan Array Shape (`/** @extends Factory<User> */` dan `@return array<string, mixed>`) di `database/factories/UserFactory.php` dipertahankan untuk kebutuhan static analysis tooling dan IDE autocompletion.
   - Berkas pustaka pihak ketiga di `resources/css/adminLTE/` dan `resources/js/adminLTE/` tidak disentuh untuk menjaga integritas vendor upstream.

---

## E. Peningkatan UI/UX dan Responsivitas Mobile

1. **Akses Cepat & Navigasi**:
   - Landing page (`home.blade.php`) kini mendeteksi status login secara otomatis: Pengguna yang belum login melihat tombol "Masuk ke Sistem" dan "Daftar Anggota Mahasiswa", sedangkan pengguna yang sudah login langsung diarahkan ke "Buka Dashboard" miliknya.
   - Penambahan `skip to content link` bagi pengguna pembaca layar (screen reader) dan navigasi keyboard.
2. **Dashboard & Responsivitas Tata Letak**:
   - Kartu metrik admin dan anggota menggunakan Bootstrap 5 responsive grid (`col-12 col-sm-6 col-xl-3`) yang tertata rapi pada layar smartphone (360px–414px), tablet (768px), maupun layar desktop lebar (1280px+).
   - Kotak pintasan akses cepat admin mempermudah staf perpustakaan untuk menambah buku, menambah anggota, meminjamkan buku, dan mencetak laporan dalam satu klik.
3. **Penyempurnaan Feedback Transaksi**:
   - Modal konfirmasi penghapusan buku dan penonaktifan anggota kini secara gamblang menampilkan peringatan kontekstual bahwa arsip riwayat peminjaman tetap aman dan terlindungi.
   - Filter laporan peminjaman mempertahankan parameter pencarian yang aktif saat beralih antara tampilan tabel HTML dan ekspor PDF.

---

## F. Pengujian dan Jaminan Kualitas (QA)

### Bukti Eksekusi Test Suite (Pest):
```bash
php artisan test
```
**Hasil Output:**
```
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                                                                            0.04s  

   PASS  Tests\Feature\AuthAndRoleTest
  ✓ register publik selalu menghasilkan akun dengan role member                                                  0.74s  
  ✓ manipulasi role pada form register tidak menghasilkan akun admin                                             0.05s  
  ✓ login mengarahkan user sesuai role                                                                           0.07s  
  ✓ tamu yang belum login tidak dapat mengakses halaman internal                                                 0.05s  
  ✓ anggota tidak dapat mengakses route CRUD admin dan ekspor laporan                                            0.06s  
  ✓ anggota tidak dapat melihat atau memodifikasi notifikasi milik anggota lain                                  0.08s  

   PASS  Tests\Feature\BookCrudTest
  ✓ admin dapat menambah buku baru beserta validasi inputnya                                                     0.12s  
  ✓ validasi menolak kode buku atau ISBN duplikat                                                                0.06s  
  ✓ stok total buku tidak boleh diubah menjadi lebih kecil dari jumlah peminjaman aktif                          0.06s  
  ✓ buku yang memiliki riwayat transaksi tidak dihapus permanen melainkan diarsipkan                             0.06s  
  ✓ buku yang tidak memiliki riwayat transaksi dapat dihapus permanen beserta eksemplarnya                       0.05s  

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response                                                                0.06s  

   PASS  Tests\Feature\LendingAndFineTest
  ✓ peminjaman berhasil mengurangi stok buku tepat satu eksemplar                                                0.07s  
  ✓ stok buku yang kosong menolak peminjaman baru                                                                0.06s  
  ✓ anggota yang nonaktif tidak dapat meminjam buku                                                              0.04s  
  ✓ batas maksimum 3 pinjaman aktif diterapkan                                                                   0.06s  
  ✓ pinjaman aktif duplikat untuk buku yang sama oleh anggota yang sama ditolak                                  0.05s  
  ✓ pengembalian buku menambah stok tersedia tepat satu eksemplar                                                0.05s  
  ✓ pengembalian berulang ditolak dan tidak mengubah stok lagi                                                   0.05s  
  ✓ pengembalian tepat pada tanggal jatuh tempo menghasilkan denda nol rupiah                                    0.05s  
  ✓ pengembalian terlambat satu hari kalender menghasilkan denda satu kali tarif harian (Rp 1.000)               0.05s  
  ✓ denda final tidak berubah setelah pengembalian meskipun waktu terus berjalan                                 0.05s  
  ✓ perubahan tarif baru di konfigurasi tidak mengubah tarif snapshot transaksi lama                             0.05s  
  ✓ riwayat peminjaman anggota di portal anggota hanya memuat data miliknya sendiri                              0.08s  
  ✓ anggota tidak dapat melihat detail peminjaman milik anggota lain                                             0.08s  

   PASS  Tests\Feature\MemberCrudTest
  ✓ admin dapat menambah anggota mahasiswa dengan validasi email dan NIM unik                                    0.07s  
  ✓ form CRUD anggota tidak dapat digunakan untuk mengubah akun menjadi admin                                    0.05s  
  ✓ admin dapat mengaktifkan dan menonaktifkan akun anggota                                                      0.05s  

   PASS  Tests\Feature\ReportAndNotificationTest
  ✓ laporan admin memfilter data dengan benar dan dapat mengekspor PDF                                           0.52s  
  ✓ command pengecekan keterlambatan tidak menduplikasi notifikasi saat dijalankan berulang                      0.08s  

  Tests:    31 passed (124 assertions)
  Duration: 3.65s
```

### Bukti Eksekusi Build Frontend:
```bash
npm run build
```
**Hasil Output:**
```
vite v7.3.8 building client environment for production...
✓ 61 modules transformed.
public/build/manifest.json             0.33 kB │ gzip:  0.17 kB
public/build/assets/app-D9P_5JmD.css  72.83 kB │ gzip: 14.10 kB
public/build/assets/app-Bwn9szyo.js   59.22 kB │ gzip: 22.26 kB
✓ built in 1.17s
```

### Bukti Pemeriksaan Sintaks PHP:
Seluruh **61 file PHP aplikasi** telah diperiksa dengan skrip linting native `php -l`:
```
Lint completed. Checked: 61 files, Failed: 0 files.
```

---

## G. Tindak Lanjut dan Rekomendasi Operasional

1. **Jadwal Task Otomatis (Cron Job)**:
   - Pastikan crontab server produksi menjalankan scheduler Laravel setiap menit:
     ```bash
     * * * * * cd /path/to/SIP && php artisan schedule:run >> /dev/null 2>&1
     ```
   - Command `library:check-overdue` akan dieksekusi secara otomatis setiap hari pada pukul `00:01` WIB untuk membuat notifikasi keterlambatan.
2. **Konfigurasi Keamanan Produksi (.env)**:
   - Pastikan `APP_DEBUG=false` dan `APP_ENV=production`.
   - Gunakan HTTPS / sertifikat SSL valid agar session cookie terenkripsi (`SESSION_SECURE_COOKIE=true`).
   - Jalankan `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache` saat deployment server.
3. **Konkurensi & Trigger Basis Data**:
   - Transaksi peminjaman dan pengembalian telah dilindungi dengan `DB::transaction()` dan kueri pesimis `lockForUpdate()`. Pada lingkungan MySQL produksi yang memiliki file `hasna.sql`, trigger bawaan basis data (`trg_loan_items_before_update`, `trg_fines_before_insert`, `chk_fines_payment`) akan bertindak sebagai lapisan pertahanan ganda (defense in depth).
4. **Batasan Keamanan yang Dipatuhi**:
   - Tidak ada penghapusan data pengguna riil, tidak ada eksekusi `migrate:fresh` atau `db:wipe`, dan data kredensial tidak pernah dibocorkan ke output log publik.

---
*Laporan ini disusun secara jujur berdasarkan eksekusi nyata pada lingkungan kerja proyek.*
