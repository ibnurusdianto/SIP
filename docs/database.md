# Dokumentasi Teknis dan Kamus Data Basis Data Sistem Informasi Perpustakaan (SIP)

---

## A. Judul dan Ruang Lingkup

### 1. Informasi Dokumen
- **Nama Dokumen:** Dokumentasi Teknis dan Kamus Data Basis Data Sistem Informasi Perpustakaan
- **Berkas Sumber Analisis:** `db/hasna.sql` (jalur Windows: `db\hasna.sql`)
- **Lokasi Dokumentasi:** `docs/database.md`
- **Bahasa Dokumentasi:** Bahasa Indonesia

### 2. Metadata Dump SQL Aktual
Berdasarkan pembacaan langsung pada header berkas `db/hasna.sql`, berikut adalah metadata teknis yang tercantum pada dump:
- **Alat Ekspor (Dump Utility):** phpMyAdmin SQL Dump (versi 5.2.1)
- **Host Server Asal:** `127.0.0.1`
- **Waktu Pembuatan Dump (Generation Time):** 16 November 2026 pukul 13:33 UTC (16 Nov 2026, 20:33:06 WIB)
- **Versi Server Basis Data:** `10.4.32-MariaDB`
- **Versi Rilis PHP pada Host Asal:** `8.2.12`
- **SQL Mode:** `NO_AUTO_VALUE_ON_ZERO`
- **Zona Waktu Dump:** `+00:00` (UTC)
- **Karakter Set Dump (Encoding):** `utf8mb4`
- **Nama Basis Data:** `hasna` (tercantum eksplisit pada komentar `-- Database: hasna`)

### 3. Tujuan Dokumentasi
Dokumentasi ini disusun untuk menyediakan spesifikasi teknis pangkalan data (database technical specification) yang sistematis, akurat, dan komprehensif bagi pengembang perangkat lunak, *database administrator* (DBA), analis sistem, serta pembaca laporan ilmiah/akademik (seperti skripsi atau tugas akhir). Dokumen ini memetakan arsitektur penyimpanan fisik, aturan integritas referensial, kendala (*constraints*), prosedur pemicu (*triggers*), kamus data setiap tabel, relasi antarentitas, serta korelasi antara skema fisik SQL dengan lapisan logika aplikasi framework Laravel.

### 4. Metode Pemeriksaan
Pemeriksaan dilakukan secara statis dan non-destruktif terhadap artefak proyek tanpa melakukan modifikasi basis data, eksekusi query DDL/DML, pemanggilan migration, maupun manipulasi berkas dump. Metode investigasi mencakup:
1. **Analisis Statis Berkas SQL (`db/hasna.sql`):** Pembacaan seluruh perintah `CREATE TABLE`, `ALTER TABLE` (klausul penambahan *Primary Key*, *Unique Key*, *Index*, *Auto-Increment*, dan *Foreign Key Constraint*), `CREATE TRIGGER`, serta blok `INSERT INTO`.
2. **Pemeriksaan Metadata Snapshot Schema:** Penelusuran metadata inspeksi skema MariaDB aktif yang tersimpan pada payload serialisasi cache internal di tabel `cache`.
3. **Verifikasi Silang Berkas Migrasi Laravel (`database/migrations`):** Komparasi terperinci terhadap 10 berkas migrasi untuk mengidentifikasi deviasi struktural atau evolusi skema.
4. **Verifikasi Silang Model Eloquent (`app/Models`):** Pengecekan definisi relasi (`belongsTo`, `hasMany`, `hasOne`, `hasManyThrough`), *casting* tipe data, *fillable attributes*, *soft deletes*, dan *accessor/mutator*.
5. **Verifikasi Silang Lapisan Logika Layanan (`app/Services`) dan Perintah Konsol (`app/Console/Commands`):** Pengecekan alur transaksi peminjaman, kalkulasi denda, otomasi pemeriksaan keterlambatan, dan pembersihan data berjenjang.

### 5. Batasan Ruang Lingkup
- Dokumentasi ini mencerminkan keadaan basis data yang termuat dalam berkas `db/hasna.sql`. Kondisi ini merupakan representasi *snapshot* pada saat dump diekspor dan belum tentu identik dengan pangkalan data produksi aktif yang terus bergerak dinamis.
- Data pengguna, nilai hash sandi (*password hash*), token sesi, dan *payload* otentikasi yang terdapat pada perintah `INSERT` tidak disalin ke dalam dokumen ini untuk menjaga kerahasiaan dan privasi data (*data protection & privacy*).
- Jumlah rekaman (*record count*) yang dicantumkan merupakan jumlah baris data yang ada pada berkas dump, bukan batasan kapasitas atau kondisi database *live*.

---

## B. Ringkasan Basis Data

### 1. Peran Basis Data dalam Sistem Informasi Perpustakaan (SIP)
Basis data `hasna` berperan sebagai repositori data utama yang melayani Sistem Informasi Perpustakaan (SIP). Tanggung jawab fungsional pangkalan data ini meliputi:
1. **Manajemen Identitas & Hak Akses:** Menyimpan akun pengguna dengan pemisahan peran (*role-based access control*: `admin` dan `member`), data otentikasi sandi, sesi pengguna aktif, dan riwayat reset sandi.
2. **Master Keanggotaan Perpustakaan:** Mengelola data profil keanggotaan mahasiswa/sivitas akademika yang terhubung langsung dengan akun pengguna.
3. **Katalogisasi Buku Multi-Kategori:** Menyimpan metadata bibliografi buku (judul, pengarang, penerbit, nomor ISBN, lokasi rak, deskripsi, tautan gambar sampul) beserta pengelompokan kategori.
4. **Inventarisasi Eksemplar Fisik Individual:** Melacak setiap fisik buku melalui kode barcode/inventaris (*inventory code*) yang unik dan status kelayakan sirkulasi (*circulating*, *damaged*, *lost*, *retired*).
5. **Sirkulasi Peminjaman & Pengembalian:** Mencatat transaksi peminjaman secara *header-detail* (`loans` dan `loan_items`), pelacakan batas waktu pengembalian (*due date*), pencatatan staf pemroses (*processed_by*) dan staf penerima pengembalian (*received_by*).
6. **Penegakan Integritas Sirkulasi & Finansial:** Mencegah peminjaman ganda atas eksemplar yang sama secara fisik melalui *stored generated column* dan *unique index*, memvalidasi integritas perubahan status melalui *trigger*, serta menghitung dan mencatat denda keterlambatan final pada tabel `fines`.
7. **Pemberitahuan Sistem (Notifikasi):** Menyimpan notifikasi otomatis terkait keterlambatan dan informasi denda untuk anggota perpustakaan.
8. **Infrastruktur Operasional Framework Laravel:** Mendukung *caching*, kunci atomik (*cache locks*), antrean pekerjaan asinkron (*queue jobs* & *job batches*), pencatatan kegagalan antrean (*failed jobs*), dan pencatatan migrasi skema (*migrations*).

### 2. Metrik Kuantitatif Skema Basis Data
Berdasarkan hasil inventarisasi menyeluruh pada `db/hasna.sql`:
- **Nama Basis Data:** `hasna`
- **Total Tabel:** 18 tabel
- **Total Kolom Terdefinisi:** 138 kolom
- **Total Foreign Key Fisik (Relasi Database):** 11 constraint FOREIGN KEY
- **Total Trigger Basis Data:** 3 trigger aktif (`trg_fines_before_insert`, `trg_fines_before_update`, `trg_loan_items_before_update`)
- **Total View:** 0 (tidak ada view)
- **Total Stored Procedure / Stored Function:** 0 (tidak ada prosedur/fungsi tersimpan)
- **Total Scheduled Event:** 0 (tidak ada event basis data terdaftar)
- **Storage Engine:** `InnoDB` untuk seluruh tabel
- **Karakter Set & Collation:**
  - Koneksi & Ekspor: `utf8mb4` dengan collation koneksi `utf8mb4_unicode_ci`
  - Tabel bawaan Laravel standard (`cache`, `cache_locks`, `failed_jobs`, `jobs`, `job_batches`, `loans`, `migrations`, `password_reset_tokens`, `sessions`) secara eksplisit mendeklarasikan `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.
  - Tabel spesifik domain perpustakaan (`books`, `book_copies`, `categories`, `fines`, `lending_settings`, `loan_items`, `members`, `notifications`, `users`) diakhiri sintaks `) ;` pada dump MariaDB phpMyAdmin, yang mewarisi konfigurasi default database MariaDB host (`ENGINE=InnoDB`, collation `utf8mb4_general_ci` / `utf8mb4_unicode_ci`).

### 3. Pengelompokan Tabel Berdasarkan Fungsi Terverifikasi

```mermaid
graph TD
    subgraph "1. Akun & Autentikasi"
        U[users]
        M[members]
        PRT[password_reset_tokens]
        S[sessions]
    end

    subgraph "2. Data Master Perpustakaan"
        CAT[categories]
        B[books]
        BC[book_copies]
        LS[lending_settings]
    end

    subgraph "3. Transaksi Sirkulasi & Finansial"
        L[loans]
        LI[loan_items]
        F[fines]
    end

    subgraph "4. Komunikasi & Notifikasi"
        N[notifications]
    end

    subgraph "5. Infrastruktur Laravel"
        C[cache]
        CL[cache_locks]
        J[jobs]
        JB[job_batches]
        FJ[failed_jobs]
        MIG[migrations]
    end

    U --> M
    CAT --> B
    B --> BC
    M --> L
    L --> LI
    BC --> LI
    U -.->|processed_by / received_by| LI
    LI --> F
    U --> N
    LI -.->|opsional| N
```

#### Kelompok 1: Akun, Autentikasi, dan Keanggotaan
1. `users`: Menyimpan kredensial otentikasi utama, alamat email, sandi terenkripsi, pembagian hak akses (`admin` atau `member`), status keaktifan akun, dan foto profil.
2. `members`: Menyimpan profil identitas keanggotaan mahasiswa/anggota perpustakaan (NIM/NPM, nomor anggota, program studi, kontak, tanggal bergabung, soft delete).
3. `password_reset_tokens`: Menyimpan pasangan email dan token acak untuk mekanisme lupa/reset kata sandi.
4. `sessions`: Menyimpan data sesi login pengguna berbasis tabel database untuk keamanan multi-perangkat.

#### Kelompok 2: Data Master Perpustakaan & Pengaturan
1. `categories`: Klasifikasi taksonomi koleksi buku.
2. `books`: Data bibliografis buku (katalog induk), mencakup nomor ISBN, pengarang, penerbit, tahun terbit, nomor rak, deskripsi, berkas cover, total eksemplar, dan status soft delete.
3. `book_copies`: Data inventarisasi fisik individual dari setiap eksemplar buku, memiliki kode inventaris unik serta status kondisi sirkulasi (*circulating*, *damaged*, *lost*, *retired*).
4. `lending_settings`: Parameter operasional global sirkulasi perpustakaan (durasi peminjaman standar, kuota maksimal buku per anggota, tarif denda harian, dan zona waktu). Menggunakan pola *singleton record* (`id = 1`).

#### Kelompok 3: Transaksi Peminjaman & Finansial
1. `loans`: Header berkas transaksi peminjaman buku yang diajukan oleh anggota pada waktu tertentu.
2. `loan_items`: Detail item peminjaman spesifik per eksemplar buku, mencatat riwayat persetujuan peminjaman, tanggal jatuh tempo, tanggal pengembalian aktual, staf pemroses, tarif denda berlaku, serta pencegahan peminjaman ganda via *stored generated column*.
3. `fines`: Catatan tagihan denda keterlambatan final yang tercipta secara otomatis saat buku terlambat dikembalikan, divalidasi keakuratannya melalui database trigger.

#### Kelompok 4: Notifikasi
1. `notifications`: Notifikasi internal aplikasi yang dikirimkan kepada pengguna terkait peringatan keterlambatan pengembalian buku atau rincian denda.

#### Kelompok 5: Infrastruktur & Antrean Laravel
1. `cache`: Penyimpanan pasangan kunci-nilai (*key-value*) untuk sistem cache aplikasi.
2. `cache_locks`: Kunci atomik konkurensi untuk mencegah race condition pada eksekusi proses cache.
3. `jobs`: Antrean pemrosesan tugas latar belakang (*background workers*).
4. `job_batches`: Manajemen pengelompokan eksekusi antrean tugas.
5. `failed_jobs`: Catatan kegagalan tugas antrean beserta jejak pengecualian (*exception stack trace*).
6. `migrations`: Rekam jejak berkas migrasi database Laravel yang telah dieksekusi beserta nomor batch-nya.

---

## C. Inventaris Seluruh Tabel

Tabel berikut menyajikan daftar lengkap 18 tabel pada basis data `hasna.sql` beserta ringkasan fungsinya:

| No | Nama Tabel | Kelompok / Modul | Fungsi Utama | Primary Key | Foreign Key Keluar | Jumlah Kolom | Jumlah Baris (Dump) | Catatan Khusus |
|:--:|:---|:---|:---|:---|:---|:---:|:---:|:---|
| 1 | `books` | Data Master | Katalog judul buku dan metadata bibliografi | `id` | `category_id` $\to$ `categories.id` | 16 | 3 | Memiliki `deleted_at` (soft deletes), unique pada `isbn`, index pada `title` & `author_name`. |
| 2 | `book_copies` | Data Master | Inventaris eksemplar fisik buku individual | `id` | `book_id` $\to$ `books.id` | 6 | 10 | Unique pada `inventory_code`, tipe status `enum('circulating', 'damaged', 'lost', 'retired')`. |
| 3 | `cache` | Infrastruktur | Cache data aplikasi berbasis database | `key` | *Tidak ada* | 3 | 5 | Kunci primer bertipe string `varchar(255)`. Menyimpan skema cache Boost MCP dan login throttling. |
| 4 | `cache_locks` | Infrastruktur | Kunci sinkronisasi atomik cache | `key` | *Tidak ada* | 3 | 0 | Kunci primer string `varchar(255)`. |
| 5 | `categories` | Data Master | Kategori klasifikasi buku | `id` | *Tidak ada* | 4 | 5 | Unique key pada kolom `name`. |
| 6 | `failed_jobs` | Infrastruktur | Riwayat kegagalan antrean background job | `id` | *Tidak ada* | 7 | 0 | Unique key pada `uuid`. |
| 7 | `fines` | Transaksi | Catatan denda final keterlambatan pengembalian | `id` | `loan_item_id` $\to$ `loan_items.id` | 7 | 4 | Unique pada `loan_item_id` (1-to-1). Dilindungi 2 trigger: `trg_fines_before_insert` & `trg_fines_before_update`. |
| 8 | `jobs` | Infrastruktur | Antrean pekerjaan latar belakang aktif | `id` | *Tidak ada* | 7 | 0 | Indeks pada kolom antrean `queue`. |
| 9 | `job_batches` | Infrastruktur | Kelompok antrean tugas terstruktur | `id` | *Tidak ada* | 10 | 0 | Kunci primer string `varchar(255)`. |
| 10 | `lending_settings` | Data Master | Parameter operasional sirkulasi dan denda | `id` | *Tidak ada* | 7 | 1 | Tabel singleton (`chk_lending_settings_singleton`: `id = 1`). Tanpa auto-increment. |
| 11 | `loans` | Transaksi | Header transaksi peminjaman perpustakaan | `id` | `member_id` $\to$ `members.id` | 7 | 4 | Relasi fisik ke anggota peminjam. Indeks komposit `(member_id, requested_at)`. |
| 12 | `loan_items` | Transaksi | Rincian eksemplar buku yang dipinjam | `id` | - `book_copy_id` $\to$ `book_copies.id`<br>- `loan_id` $\to$ `loans.id`<br>- `processed_by` $\to$ `users.id`<br>- `received_by` $\to$ `users.id` | 15 | 4 | Kolom `book_id` tanpa constraint FK fisik. Memiliki stored generated column `active_book_copy_id` ber-index unique. Dilindungi trigger `trg_loan_items_before_update`. |
| 13 | `members` | Akun & Member | Data identitas keanggotaan mahasiswa | `id` | `user_id` $\to$ `users.id` | 11 | 2 | Unique pada `user_id` (1-to-1 dengan user), `membership_number`, dan `student_number`. Memiliki soft delete `deleted_at`. |
| 14 | `migrations` | Infrastruktur | Rekam eksekusi migrasi skema Laravel | `id` | *Tidak ada* | 3 | 10 | Mengatur versi skema hingga batch 4. |
| 15 | `notifications` | Notifikasi | Pesan peringatan jatuh tempo dan denda | `id` | - `loan_item_id` $\to$ `loan_items.id`<br>- `user_id` $\to$ `users.id` | 9 | 0 | Indeks komposit `(user_id, read_at, created_at)`. Tipe notifikasi `enum('overdue', 'fine')`. |
| 16 | `password_reset_tokens`| Akun & Member | Token sementara reset kata sandi | `email` | *Tidak ada* | 3 | 0 | Kunci primer berbasis email pengguna tanpa constraint FK fisik. |
| 17 | `sessions` | Akun & Member | Sesi penjelajahan dan otentikasi login | `id` | *Tidak ada* | 6 | 1 | Kolom `user_id` memiliki indeks biasa tanpa constraint FK fisik. |
| 18 | `users` | Akun & Member | Akun pengguna utama dan hak akses | `id` | *Tidak ada* | 14 | 3 | Dualitas kolom `password` dan `password_hash`. Unique key pada `email`. Role berstatus `enum('admin', 'member')`. |

---

## D. Kamus Data Setiap Tabel

### 1. Tabel `books`
- **Fungsi Tabel:** Menyimpan katalog data bibliografi induk seluruh koleksi buku pada perpustakaan. Setiap baris mewakili satu judul karya ilmiah/pustaka secara konseptual.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik buku (kunci primer). |
| `category_id` | `bigint(20) UNSIGNED` | NULL | `NULL` | MUL (FK) | Kunci tamu mengacu ke `categories.id`. Menentukan klasifikasi buku. Opsional jika kategori belum ditentukan. |
| `book_code` | `varchar(50)` | NULL | `NULL` | *None* | Kode inventaris/klasifikasi buku (misal: `BK-001`). Tidak memiliki unique constraint fisik pada SQL dump. |
| `isbn` | `varchar(20)` | NULL | `NULL` | UNI | Nomor ISBN unik (*International Standard Book Number*). Dibatasi maksimal 20 karakter. |
| `title` | `varchar(255)` | NOT NULL | *None* | MUL (Index) | Judul lengkap buku. Wajib diisi dan diindeks untuk percepatan pencarian kata kunci. |
| `author_name` | `varchar(255)` | NOT NULL | *None* | MUL (Index) | Nama penulis/pengarang buku. Wajib diisi dan diindeks untuk pencarian katalog. |
| `publisher` | `varchar(200)` | NULL | `NULL` | *None* | Nama badan/lembaga penerbit buku. |
| `publication_year` | `smallint(5) UNSIGNED` | NULL | `NULL` | *None* | Tahun penerbitan buku (nilai numerik 4 digit). |
| `shelf_location` | `varchar(100)` | NULL | `NULL` | *None* | Informasi posisi fisik buku pada rak perpustakaan (misal: `Rak A-01`). |
| `description` | `text` | NULL | `NULL` | *None* | Sinopsis atau deskripsi ringkas mengenai materi bahasan buku. |
| `cover_image` | `varchar(255)` | NULL | `NULL` | *None* | Jalur relatif berkas gambar sampul buku pada penyimpanan lokal/storage. |
| `total_stock` | `int(10) UNSIGNED` | NOT NULL | `0` | *None* | Jumlah total eksemplar fisik yang dimiliki perpustakaan untuk judul ini. |
| `is_active` | `tinyint(1)` | NOT NULL | `1` | *None* | Status keaktifan katalog (1 = Aktif dapat dipinjam, 0 = Nonaktif/Diarsipkan). |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembuatan baris rekaman pada database. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaharuan baris rekaman (otomatis terbarui saat UPDATE). |
| `deleted_at` | `timestamp` | NULL | `NULL` | *None* | Penanda waktu penghapusan lunak (*soft delete*). Jika berisi timestamp, buku dianggap terhapus dari katalog publik. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `uq_books_isbn`:** `(`isbn`)` — Menjamin tidak ada nomor ISBN ganda.
- **INDEX `idx_books_category`:** `(`category_id`)` — Mengoptimasi query filter berdasarkan kategori.
- **INDEX `idx_books_title`:** `(`title`)` — Mengoptimasi pencarian judul buku.
- **INDEX `idx_books_author`:** `(`author_name`)` — Mengoptimasi pencarian nama pengarang.
- **FOREIGN KEY CONSTRAINT `fk_books_category`:** `category_id` $\to$ `categories` (`id`) dengan klausul default `RESTRICT`.
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_books_isbn`: `isbn IS NULL OR CHAR_LENGTH(TRIM(isbn)) > 0`
  - `chk_books_title`: `CHAR_LENGTH(TRIM(title)) > 0`
  - `chk_books_author`: `CHAR_LENGTH(TRIM(author_name)) > 0`
  - `chk_books_publication_year`: `publication_year IS NULL OR publication_year BETWEEN 1 AND 9999`
  - `chk_books_active`: `is_active IN (0, 1)`

#### Relasi & Peran Aplikasi
- **Relasi:** Induk dari `book_copies` (`1 : N`) dan secara logis dirujuk oleh `loan_items.book_id` (`1 : N`). Anak dari `categories` (`N : 1`).
- **Peran Proses:** Ditampilkan pada etalase katalog buku bagi anggota dan admin. Stok tersedia (*available stock*) dihitung dinamis di aplikasi dengan rumus: `total_stock - (jumlah loan_items berstatus borrowed)`.

---

### 2. Tabel `book_copies`
- **Fungsi Tabel:** Menyimpan rekaman data eksemplar fisik individual yang dimiliki perpustakaan. Setiap satu judul pada tabel `books` dapat memiliki banyak eksemplar fisik pada tabel ini.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik eksemplar fisik. |
| `book_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | MUL (FK) | Kunci tamu mengacu ke `books.id`. Menghubungkan eksemplar ke judul buku induknya. |
| `inventory_code` | `varchar(100)` | NOT NULL | *None* | UNI | Kode inventaris fisik/barcode eksemplar (misal: `BK-001-001`). Bersifat unik secara global. |
| `inventory_status` | `enum('circulating','damaged','lost','retired')` | NOT NULL | `'circulating'` | MUL (Index) | Status kelayakan sirkulasi eksemplar: `circulating` (layak pinjam), `damaged` (rusak), `lost` (hilang), `retired` (ditarik dari sirkulasi). |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pencatatan eksemplar ke pangkalan data. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaharuan data eksemplar (otomatis terbarui saat UPDATE). |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `uq_book_copies_inventory_code`:** `(`inventory_code`)` — Mencegah barcode fisik ganda.
- **COMPOSITE INDEX `idx_book_copies_book_status`:** `(`book_id`, `inventory_status`)` — Mengoptimasi pencarian eksemplar buku yang siap dipinjam (`circulating`).
- **FOREIGN KEY CONSTRAINT `fk_book_copies_book`:** `book_id` $\to$ `books` (`id`) dengan klausul default `RESTRICT`.
- **CHECK Constraint (Metadata MariaDB):**
  - `chk_book_copies_inventory_code`: `CHAR_LENGTH(TRIM(inventory_code)) > 0`

#### Relasi & Peran Aplikasi
- **Relasi:** Anak dari `books` (`N : 1`), induk dari `loan_items` (`1 : N`).
- **Peran Proses:** Saat peminjaman disetujui, satu eksemplar berstatus `circulating` yang sedang tidak dipinjam akan dialokasikan ke `loan_items.book_copy_id`.

---

### 3. Tabel `cache`
- **Fungsi Tabel:** Menyimpan nilai cache sementara sistem Laravel ketika menggunakan driver cache database (`CACHE_STORE=database`).
- **Primary Key:** `key` (`varchar(255)`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `key` | `varchar(255)` | NOT NULL | *None* | PRIMARY KEY | Kunci unik pengenal data cache. |
| `value` | `mediumtext` | NOT NULL | *None* | *None* | Nilai data cache ter-serialize (maksimal 16 MB). |
| `expiration` | `int(11)` | NOT NULL | *None* | MUL (Index) | Waktu kedaluwarsa cache dalam format epoch timestamp Unix. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`key`)`
- **INDEX `cache_expiration_index`:** `(`expiration`)` — Mengoptimasi query pembersihan cache kedaluwarsa.

#### Relasi & Peran Aplikasi
- **Relasi:** Mandiri (infrastruktur internal Laravel). Tidak memiliki relasi fisik ke tabel lain.
- **Peran Proses:** Menyimpan data session throttling, limitasi login per IP/email, dan hasil query frekuen untuk performa.

---

### 4. Tabel `cache_locks`
- **Fungsi Tabel:** Menyimpan mekanisme penguncian atomik (*atomic lock*) untuk mencegah race condition pada operasi paralel di level cache Laravel.
- **Primary Key:** `key` (`varchar(255)`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `key` | `varchar(255)` | NOT NULL | *None* | PRIMARY KEY | Nama unik kunci lock. |
| `owner` | `varchar(255)` | NOT NULL | *None* | *None* | Token pengenal proses yang memegang hak kunci lock. |
| `expiration` | `int(11)` | NOT NULL | *None* | MUL (Index) | Batas waktu kedaluwarsa pelepasan kunci dalam timestamp Unix. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`key`)`
- **INDEX `cache_locks_expiration_index`:** `(`expiration`)`

---

### 5. Tabel `categories`
- **Fungsi Tabel:** Menyimpan klasifikasi bidang ilmu atau genre dari buku perpustakaan.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik kategori. |
| `name` | `varchar(100)` | NOT NULL | *None* | UNI | Nama kategori buku (misal: "Rekayasa Perangkat Lunak"). Bersifat unik. |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembuatan data kategori. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaharuan data kategori. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `uq_categories_name`:** `(`name`)`
- **CHECK Constraint (Metadata MariaDB):**
  - `chk_categories_name`: `CHAR_LENGTH(TRIM(name)) > 0`

#### Relasi & Peran Aplikasi
- **Relasi:** Induk dari `books` (`1 : N`).
- **Peran Proses:** Digunakan untuk pengelompokan buku dan navigasi filter pencarian pada modul admin dan anggota.

---

### 6. Tabel `failed_jobs`
- **Fungsi Tabel:** Menyimpan log kegagalan eksekusi tugas antrean latar belakang (*queue worker*) pada Laravel.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | ID unik rekaman kegagalan tugas. |
| `uuid` | `varchar(255)` | NOT NULL | *None* | UNI | UUID unik yang merepresentasikan pekerjaan antrean terkait. |
| `connection` | `text` | NOT NULL | *None* | *None* | Nama koneksi antrean (misal: `database`, `redis`). |
| `queue` | `text` | NOT NULL | *None* | *None* | Nama pipa antrean (misal: `default`). |
| `payload` | `longtext` | NOT NULL | *None* | *None* | Serialisasi objek tugas (job class & data parameter). |
| `exception` | `longtext` | NOT NULL | *None* | *None* | Jejak kesalahan (*stack trace*) penyebab kegagalan eksekusi. |
| `failed_at` | `timestamp` | NOT NULL | `current_timestamp()` | *None* | Waktu terjadinya kegagalan eksekusi. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `failed_jobs_uuid_unique`:** `(`uuid`)`

---

### 7. Tabel `fines`
- **Fungsi Tabel:** Menyimpan rekaman tagihan denda keterlambatan final atas item peminjaman buku yang telah dikembalikan melewati batas jatuh tempo.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik denda. |
| `loan_item_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | UNI (FK) | Kunci tamu mengacu ke `loan_items.id`. Bersifat unik (satu item pinjam hanya memiliki satu catatan denda final). |
| `final_amount` | `decimal(18,2)` | NOT NULL | *None* | *None* | Total nominal denda final yang harus dibayar (Rupiah). Tidak boleh negatif. |
| `payment_status` | `enum('unpaid','paid')` | NOT NULL | `'unpaid'` | MUL (Index) | Status pelunasan denda: `unpaid` (belum dibayar) atau `paid` (lunas). |
| `paid_at` | `datetime` | NULL | `NULL` | *None* | Waktu pelunasan pembayaran denda oleh anggota. Terisi jika status `paid`. |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pencatatan penetapan denda. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaruan status pembayaran denda. |

#### Indeks, Triggers, dan Constraints
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `uq_fines_loan_item`:** `(`loan_item_id`)` — Menegakkan kardinalitas relasi 1-to-1 dengan item peminjaman.
- **COMPOSITE INDEX `idx_fines_payment_status`:** `(`payment_status`, `created_at`)` — Mengoptimasi pencarian daftar denda yang belum dibayar (*unpaid*) pada laporan keuangan.
- **FOREIGN KEY CONSTRAINT `fk_fines_loan_item`:** `loan_item_id` $\to$ `loan_items` (`id`) dengan klausul default `RESTRICT`.
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_fines_amount`: `final_amount >= 0`
  - `chk_fines_payment`: `(payment_status = 'unpaid' AND paid_at IS NULL AND final_amount > 0) OR (payment_status = 'paid' AND paid_at IS NOT NULL)`
- **Database Trigger 1 (`trg_fines_before_insert` - BEFORE INSERT):**
  Memastikan bahwa denda final hanya dapat dicatat setelah buku dikembalikan (`status = 'returned'` dan `returned_at IS NOT NULL`), serta memvalidasi kesesuaian formula:
  $$\text{final\_amount} = \max(\text{DATEDIFF}(\text{DATE}(returned\_at), due\_on), 0) \times daily\_fine\_rate$$
  Jika tidak sesuai, trigger menolak transaksi dengan `SIGNAL SQLSTATE '45000'`.
- **Database Trigger 2 (`trg_fines_before_update` - BEFORE UPDATE):**
  Mengunci integritas rekaman agar kolom `loan_item_id` dan `final_amount` tidak dapat diubah setelah denda dicatat (`SIGNAL SQLSTATE '45000'`).

---

### 8. Tabel `jobs`
- **Fungsi Tabel:** Menyimpan antrean pekerjaan pemrosesan asinkron pada Laravel (driver antrean database).
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator tugas antrean. |
| `queue` | `varchar(255)` | NOT NULL | *None* | MUL (Index) | Nama antrean tugas (misal: `default`, `notifications`). |
| `payload` | `longtext` | NOT NULL | *None* | *None* | Data tugas ter-serialize. |
| `attempts` | `tinyint(3) UNSIGNED` | NOT NULL | *None* | *None* | Jumlah percobaan eksekusi yang telah dilakukan. |
| `reserved_at` | `int(10) UNSIGNED` | NULL | `NULL` | *None* | Timestamp Unix saat tugas dikunci oleh worker yang sedang memproses. |
| `available_at` | `int(10) UNSIGNED` | NOT NULL | *None* | *None* | Timestamp Unix waktu tugas mulai siap dieksekusi worker. |
| `created_at` | `int(10) UNSIGNED` | NOT NULL | *None* | *None* | Timestamp Unix saat tugas dimasukkan ke antrean. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **INDEX `jobs_queue_index`:** `(`queue`)`

---

### 9. Tabel `job_batches`
- **Fungsi Tabel:** Menyimpan status pemrosesan kelompok tugas antrean paralel (*batched queue jobs*).
- **Primary Key:** `id` (`varchar(255)`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `varchar(255)` | NOT NULL | *None* | PRIMARY KEY | ID UUID unik batch antrean. |
| `name` | `varchar(255)` | NOT NULL | *None* | *None* | Nama identifikasi kelompok tugas. |
| `total_jobs` | `int(11)` | NOT NULL | *None* | *None* | Total seluruh pekerjaan di dalam batch. |
| `pending_jobs` | `int(11)` | NOT NULL | *None* | *None* | Sisa pekerjaan yang belum selesai. |
| `failed_jobs` | `int(11)` | NOT NULL | *None* | *None* | Jumlah pekerjaan dalam batch yang gagal dieksekusi. |
| `failed_job_ids` | `longtext` | NOT NULL | *None* | *None* | JSON/teks daftar ID pekerjaan yang gagal. |
| `options` | `mediumtext` | NULL | `NULL` | *None* | Opsi konfigurasi batch serialize (callback onSuccess, onFailure, dll.). |
| `cancelled_at` | `int(11)` | NULL | `NULL` | *None* | Timestamp Unix pembatalan eksekusi batch. |
| `created_at` | `int(11)` | NOT NULL | *None* | *None* | Timestamp Unix pembuatan batch. |
| `finished_at` | `int(11)` | NULL | `NULL` | *None* | Timestamp Unix saat seluruh pekerjaan dalam batch tuntas. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`

---

### 10. Tabel `lending_settings`
- **Fungsi Tabel:** Menyimpan konfigurasi operasional global aturan peminjaman buku perpustakaan. Menerapkan pola desain *singleton configuration table* (hanya boleh ada 1 baris rekaman dengan `id = 1`).
- **Primary Key:** `id` (`tinyint(3) UNSIGNED`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `tinyint(3) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Kunci primer singleton. Dibatasi bernilai tepat 1 melalui CHECK constraint. |
| `loan_duration_days` | `smallint(5) UNSIGNED` | NOT NULL | `7` | *None* | Durasi standar masa pinjam buku dalam satuan hari (default: 7 hari). |
| `max_active_loans` | `smallint(5) UNSIGNED` | NOT NULL | `3` | *None* | Kuota maksimal jumlah buku aktif yang dapat dipinjam bersamaan oleh satu anggota (default: 3 buku). |
| `daily_fine_rate` | `decimal(12,2)` | NOT NULL | *None* | *None* | Tarif denda keterlambatan per buku per hari dalam Rupiah (default: Rp 1.000,00). |
| `timezone` | `varchar(50)` | NOT NULL | `'Asia/Jakarta'` | *None* | Basis zona waktu perhitungan operasional tanggal perpustakaan. |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu penetapan awal konfigurasi. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu perubahan konfigurasi terakhir. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_lending_settings_singleton`: `id = 1` — Menjamin tidak dapat ditambahkan baris kedua ke dalam tabel ini.
  - `chk_lending_settings_fine_rate`: `daily_fine_rate >= 0` — Tarif denda tidak boleh bernilai negatif.

---

### 11. Tabel `loans`
- **Fungsi Tabel:** Menyimpan data *header* transaksi peminjaman perpustakaan. Mewakili satu berkas formulir permohonan peminjaman yang diajukan oleh seorang anggota pada waktu tertentu.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator transaksi peminjaman. |
| `loan_code` | `varchar(50)` | NULL | `NULL` | *None* | Kode unik transaksi (misal: `PJ-20261116-0001`). Digenerasi dinamis oleh aplikasi. |
| `member_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | MUL (FK) | Kunci tamu mengacu ke `members.id`. Menentukan anggota perpustakaan yang meminjam. |
| `requested_at` | `datetime` | NOT NULL | `current_timestamp()` | MUL (Index) | Waktu pengajuan transaksi peminjaman dilakukan. |
| `notes` | `text` | NULL | `NULL` | *None* | Catatan atau keperluan peminjaman dari anggota (misal: "Keperluan Tugas Akhir"). |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pencatatan rekaman. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaruan rekaman. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **COMPOSITE INDEX `idx_loans_member_requested`:** `(`member_id`, `requested_at`)` — Mengoptimasi query riwayat peminjaman per anggota terurut waktu.
- **INDEX `idx_loans_requested`:** `(`requested_at`)` — Mengoptimasi filter transaksi berdasarkan tanggal pengajuan.
- **FOREIGN KEY CONSTRAINT `fk_loans_member`:** `member_id` $\to$ `members` (`id`) dengan klausul default `RESTRICT`.

#### Relasi & Peran Aplikasi
- **Relasi:** Anak dari `members` (`N : 1`), induk dari `loan_items` (`1 : N`).

---

### 12. Tabel `loan_items`
- **Fungsi Tabel:** Menyimpan rincian eksemplar buku individual dalam setiap transaksi peminjaman (*detail table*). Mengontrol siklus hidup sirkulasi buku (pengajuan, peminjaman aktif, pengembalian, penolakan, atau pembatalan).
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik item peminjaman. |
| `loan_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | MUL (FK) | Kunci tamu mengacu ke `loans.id` (*header* transaksi). |
| `book_id` | `bigint(20) UNSIGNED` | NULL | `NULL` | *None* | Kunci rujukan logis ke `books.id` (denormalisasi untuk performa query). Tidak memiliki FK fisik pada SQL. |
| `book_copy_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | MUL (FK) | Kunci tamu mengacu ke `book_copies.id` (eksemplar fisik yang dipinjam). |
| `status` | `enum('requested','borrowed','returned','rejected','cancelled')` | NOT NULL | `'requested'` | MUL (Index) | Status siklus sirkulasi item buku. |
| `processed_by` | `bigint(20) UNSIGNED` | NULL | `NULL` | MUL (FK) | Kunci tamu mengacu ke `users.id` (staf/admin yang menyetujui peminjaman). |
| `processed_at` | `datetime` | NULL | `NULL` | *None* | Waktu saat peminjaman diproses/disetujui oleh staf. |
| `borrowed_at` | `datetime` | NULL | `NULL` | MUL (Index) | Waktu awal buku mulai resmi dipinjamkan dan dibawa anggota. |
| `due_on` | `date` | NULL | `NULL` | MUL (Index) | Batas tanggal jatuh tempo buku harus dikembalikan. |
| `returned_at` | `datetime` | NULL | `NULL` | MUL (Index) | Waktu aktual buku fisik diserahkan kembali ke perpustakaan. |
| `received_by` | `bigint(20) UNSIGNED` | NULL | `NULL` | MUL (FK) | Kunci tamu mengacu ke `users.id` (staf/admin yang menerima pengembalian buku). |
| `daily_fine_rate` | `decimal(12,2)` | NULL | `NULL` | *None* | Snapshot tarif denda harian yang berlaku saat transaksi disetujui (Rupiah). |
| `active_book_copy_id` | `bigint(20) UNSIGNED` | NULL | *Generated* | UNI (Generated) | Kolom komputasi tersimpan (*STORED Generated Column*): `CASE WHEN status = 'borrowed' THEN book_copy_id ELSE NULL END`. |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pencatatan baris rekaman. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu perubahan baris rekaman. |

#### Indeks, Triggers, dan Constraints
- **PRIMARY KEY:** `(`id`)`
- **COMPOSITE UNIQUE KEY `uq_loan_items_loan_copy`:** `(`loan_id`, `book_copy_id`)` — Mencegah eksemplar fisik yang sama dicatat dua kali dalam satu berkas peminjaman yang sama.
- **UNIQUE KEY `uq_loan_items_active_copy`:** `(`active_book_copy_id`)` — **Mekanisme proteksi mutlak pada level mesin database.** Karena `active_book_copy_id` bernilai `book_copy_id` saat status `'borrowed'` dan bernilai `NULL` saat status lain, unique index ini secara fisik mencegah satu eksemplar buku dipinjam oleh lebih dari satu transaksi aktif secara bersamaan (karena dalam MySQL/MariaDB nilai non-NULL pada kolom unique harus unik).
- **INDEX `idx_loan_items_copy`:** `(`book_copy_id`)`
- **INDEX `idx_loan_items_processed_by`:** `(`processed_by`)`
- **INDEX `idx_loan_items_received_by`:** `(`received_by`)`
- **COMPOSITE INDEX `idx_loan_items_status_due`:** `(`status`, `due_on`)` — Mengoptimasi deteksi keterlambatan peminjaman aktif.
- **INDEX `idx_loan_items_borrowed`:** `(`borrowed_at`)`
- **INDEX `idx_loan_items_returned`:** `(`returned_at`)`
- **FOREIGN KEY CONSTRAINTS (4 Fisik):**
  1. `fk_loan_items_copy`: `book_copy_id` $\to$ `book_copies` (`id`) [RESTRICT]
  2. `fk_loan_items_loan`: `loan_id` $\to$ `loans` (`id`) [RESTRICT]
  3. `fk_loan_items_processed_by`: `processed_by` $\to$ `users` (`id`) [RESTRICT]
  4. `fk_loan_items_received_by`: `received_by` $\to$ `users` (`id`) [RESTRICT]
- **Database Trigger (`trg_loan_items_before_update` - BEFORE UPDATE):**
  1. Melarang perubahan pada `loan_id` atau `book_copy_id` jika data telah dibuat.
  2. Melarang pembaruan status apa pun jika status sebelumnya sudah final (`returned`, `rejected`, `cancelled`).
  3. Memastikan peminjaman yang sedang `borrowed` hanya boleh beralih status ke `returned`.
  4. Mengunci riwayat integritas: jika status `borrowed` atau `returned`, maka nilai `borrowed_at`, `due_on`, `daily_fine_rate`, `processed_by`, dan `processed_at` tidak boleh diubah lagi.
  5. Jika status sudah `returned`, nilai `returned_at` tidak boleh dimanipulasi lagi.
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_loan_items_fine_rate`: `daily_fine_rate IS NULL OR daily_fine_rate >= 0`
  - `chk_loan_items_processing`: `(processed_by IS NULL AND processed_at IS NULL) OR (processed_by IS NOT NULL AND processed_at IS NOT NULL)`
  - `chk_loan_items_state`: Validasi konsistensi status operasional (memastikan kolom waktu pinjam, jatuh tempo, staf, dan tarif terisi lengkap jika `borrowed`/`returned`, dan harus kosong saat status `requested`/`rejected`/`cancelled`).
  - `chk_loan_items_due_date`: `due_on IS NULL OR borrowed_at IS NULL OR due_on >= CAST(borrowed_at AS DATE)`
  - `chk_loan_items_return_time`: `returned_at IS NULL OR (borrowed_at IS NOT NULL AND returned_at >= borrowed_at)`
  - `chk_loan_items_processing_time`: `borrowed_at IS NULL OR (processed_at IS NOT NULL AND borrowed_at >= processed_at)`

---

### 13. Tabel `members`
- **Fungsi Tabel:** Menyimpan profil biodata spesifik mahasiswa/anggota perpustakaan yang memperluas data akun otentikasi pada tabel `users`.
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik anggota. |
| `user_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | UNI (FK) | Kunci tamu mengacu ke `users.id`. Memiliki constraint unique (relasi 1-to-1). |
| `membership_number` | `varchar(50)` | NOT NULL | *None* | UNI | Nomor induk keanggotaan perpustakaan. Wajib unik. |
| `student_number` | `varchar(50)` | NOT NULL | *None* | UNI | Nomor Induk Mahasiswa (NIM/NPM). Wajib unik. |
| `study_program` | `varchar(150)` | NULL | `NULL` | *None* | Program studi / jurusan mahasiswa. |
| `phone_number` | `varchar(30)` | NULL | `NULL` | *None* | Nomor telepon/WhatsApp anggota. |
| `address` | `text` | NULL | `NULL` | *None* | Alamat domisili tempat tinggal anggota. |
| `joined_on` | `date` | NOT NULL | *None* | *None* | Tanggal resmi pendaftaran anggota perpustakaan. |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembuatan rekaman anggota. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaruan data anggota. |
| `deleted_at` | `timestamp` | NULL | `NULL` | *None* | Penanda waktu penghapusan lunak (*soft delete* keanggotaan). |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `uq_members_user`:** `(`user_id`)` — Memastikan 1 akun user hanya memiliki 1 profil member.
- **UNIQUE KEY `uq_members_membership_number`:** `(`membership_number`)`
- **UNIQUE KEY `uq_members_student_number`:** `(`student_number`)`
- **FOREIGN KEY CONSTRAINT `fk_members_user`:** `user_id` $\to$ `users` (`id`) [RESTRICT]
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_members_membership_number`: `CHAR_LENGTH(TRIM(membership_number)) > 0`
  - `chk_members_student_number`: `CHAR_LENGTH(TRIM(student_number)) > 0`

---

### 14. Tabel `migrations`
- **Fungsi Tabel:** Mencatat riwayat eksekusi berkas migrasi skema basis data Laravel.
- **Primary Key:** `id` (`int(10) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `int(10) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Nomor urut eksekusi migrasi. |
| `migration` | `varchar(255)` | NOT NULL | *None* | *None* | Nama berkas migrasi tanpa ekstensi `.php`. |
| `batch` | `int(11)` | NOT NULL | *None* | *None* | Nomor kelompok tahapan eksekusi saat perintah `php artisan migrate` dijalankan. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`

---

### 15. Tabel `notifications`
- **Fungsi Tabel:** Menyimpan pesan pemberitahuan resmi dari sistem kepada pengguna (misal: pengingat jatuh tempo pinjaman atau informasi penetapan denda).
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik pesan notifikasi. |
| `user_id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | MUL (FK) | Kunci tamu mengacu ke `users.id` (penerima pesan notifikasi). |
| `loan_item_id` | `bigint(20) UNSIGNED` | NULL | `NULL` | MUL (FK) | Kunci tamu mengacu ke `loan_items.id` (transaksi item yang memicu notifikasi). Opsional. |
| `type` | `enum('overdue','fine')` | NOT NULL | *None* | *None* | Tipe kategori notifikasi: `overdue` (peringatan terlambat) atau `fine` (informasi denda). |
| `title` | `varchar(200)` | NOT NULL | *None* | *None* | Judul ringkas pesan pemberitahuan. |
| `message` | `text` | NOT NULL | *None* | *None* | Isi lengkap penjelasan pesan pemberitahuan. |
| `read_at` | `datetime` | NULL | `NULL` | MUL (Index) | Waktu saat pengguna membuka/membaca notifikasi. Bernilai `NULL` jika belum dibaca (*unread*). |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | MUL (Index) | Waktu pembuatan notifikasi. |
| `updated_at` | `datetime` | NULL | `NULL` | *None* | Waktu pembaruan notifikasi. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **COMPOSITE INDEX `idx_notifications_user_read_created`:** `(`user_id`, `read_at`, `created_at`)` — Mengoptimasi query daftar notifikasi yang belum dibaca per pengguna.
- **INDEX `idx_notifications_loan_item`:** `(`loan_item_id`)`
- **FOREIGN KEY CONSTRAINTS (2 Fisik):**
  1. `fk_notifications_user`: `user_id` $\to$ `users` (`id`) [RESTRICT]
  2. `fk_notifications_loan_item`: `loan_item_id` $\to$ `loan_items` (`id`) [RESTRICT]
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_notifications_title`: `CHAR_LENGTH(TRIM(title)) > 0`
  - `chk_notifications_message`: `CHAR_LENGTH(TRIM(message)) > 0`
  - `chk_notifications_read_time`: `read_at IS NULL OR read_at >= created_at`

---

### 16. Tabel `password_reset_tokens`
- **Fungsi Tabel:** Menyimpan token kriptografis sementara untuk proses pengaturan ulang sandi akun (*password reset*).
- **Primary Key:** `email` (`varchar(255)`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `email` | `varchar(255)` | NOT NULL | *None* | PRIMARY KEY | Alamat email pemohon reset sandi (kunci primer). |
| `token` | `varchar(255)` | NOT NULL | *None* | *None* | Token acak terenkripsi (hash). |
| `created_at` | `timestamp` | NULL | `NULL` | *None* | Waktu permohonan token dibuat. Digunakan untuk validasi masa berlaku (misal: kedaluwarsa dalam 60 menit). |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`email`)`

---

### 17. Tabel `sessions`
- **Fungsi Tabel:** Menyimpan status sesi pengguna ketika Laravel dikonfigurasi menggunakan driver sesi basis data (`SESSION_DRIVER=database`).
- **Primary Key:** `id` (`varchar(255)`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `varchar(255)` | NOT NULL | *None* | PRIMARY KEY | String acak unik pengenal sesi cookie (*session ID*). |
| `user_id` | `bigint(20) UNSIGNED` | NULL | `NULL` | MUL (Index) | ID pengguna yang sedang login (`users.id`). Bernilai NULL jika sesi tamu/belum login. Tanpa constraint FK fisik. |
| `ip_address` | `varchar(45)` | NULL | `NULL` | *None* | Alamat IP penjelajah klien (mendukung format IPv4 maupun IPv6). |
| `user_agent` | `text` | NULL | `NULL` | *None* | Informasi string identitas peramban (*browser user agent*). |
| `payload` | `longtext` | NOT NULL | *None* | *None* | Data variabel sesi terenkripsi base64/serialized. |
| `last_activity` | `int(11)` | NOT NULL | *None* | MUL (Index) | Waktu interaksi terakhir pengguna dalam epoch timestamp Unix. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **INDEX `sessions_user_id_index`:** `(`user_id`)`
- **INDEX `sessions_last_activity_index`:** `(`last_activity`)`

---

### 18. Tabel `users`
- **Fungsi Tabel:** Menyimpan akun utama pengguna sistem, mencakup hak akses hak istimewa (Admin) maupun anggota perpustakaan (Member).
- **Primary Key:** `id` (`bigint(20) UNSIGNED`, `AUTO_INCREMENT`)

#### Struktur Kolom
| Nama Kolom | Tipe Data Lengkap | Nullable | Nilai Default | Key / Constraint | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---:|:---|
| `id` | `bigint(20) UNSIGNED` | NOT NULL | *None* | PRIMARY KEY | Identifikator unik pengguna. |
| `name` | `varchar(150)` | NOT NULL | *None* | *None* | Nama lengkap pengguna. |
| `email` | `varchar(254)` | NOT NULL | *None* | UNI | Alamat surel aktif yang digunakan untuk login. Wajib unik. |
| `phone_number` | `varchar(30)` | NULL | `NULL` | *None* | Nomor kontak pengguna (telepon/WhatsApp). |
| `address` | `text` | NULL | `NULL` | *None* | Alamat tempat tinggal lengkap pengguna. |
| `profile_photo_path` | `varchar(2048)` | NULL | `NULL` | *None* | Lokasi jalur relatif berkas gambar foto profil di media penyimpanan. |
| `email_verified_at` | `timestamp` | NULL | `NULL` | *None* | Waktu verifikasi alamat surel (opsional). |
| `password` | `varchar(255)` | NULL | `NULL` | *None* | Hash kata sandi standar Laravel (Bcrypt/Argon2). |
| `password_hash` | `varchar(255)` | NOT NULL | *None* | *None* | Hash kata sandi spesifik schema. Disinkronkan otomatis oleh model User dengan kolom `password`. |
| `role` | `enum('admin','member')` | NOT NULL | `'member'` | MUL (Index) | Hak akses peran pengguna: `admin` (petugas/pengelola) atau `member` (anggota peminjam). |
| `is_active` | `tinyint(1)` | NOT NULL | `1` | MUL (Index) | Status akun: `1` (aktif diizinkan masuk sistem) atau `0` (dinonaktifkan/diblokir). |
| `created_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pendaftaran akun dibuat. |
| `updated_at` | `datetime` | NOT NULL | `current_timestamp()` | *None* | Waktu pembaruan profil/data akun. |
| `remember_token` | `varchar(100)` | NULL | `NULL` | *None* | Token acak untuk fitur autentikasi otomatis *"Remember Me"*. |

#### Indeks dan Constraint
- **PRIMARY KEY:** `(`id`)`
- **UNIQUE KEY `uq_users_email`:** `(`email`)` — Menolak registrasi email ganda.
- **COMPOSITE INDEX `idx_users_role_active`:** `(`role`, `is_active`)` — Mengoptimasi query filter daftar admin aktif atau member aktif.
- **CHECK Constraints (Metadata MariaDB):**
  - `chk_users_name`: `CHAR_LENGTH(TRIM(name)) > 0`
  - `chk_users_email`: `CHAR_LENGTH(TRIM(email)) > 0`
  - `chk_users_password_hash`: `CHAR_LENGTH(TRIM(password_hash)) > 0`
  - `chk_users_active`: `is_active IN (0, 1)`

#### Relasi & Peran Aplikasi
- **Relasi:** Induk dari `members` (`1 : 1`), induk dari `notifications` (`1 : N`), dan dirujuk oleh `loan_items.processed_by` serta `loan_items.received_by`.

---

## 4. Seluruh Relasi Antartabel

### A. Relasi Fisik (Foreign Key Berbasis SQL Dump)
Terdapat **11 constraint FOREIGN KEY fisik** yang terdaftar resmi pada bagian *ALTER TABLE Constraints* di berkas `db/hasna.sql`. Seluruh relasi ini ditegakkan langsung oleh mesin basis data InnoDB.

| No | Tabel Induk (*Parent*) | Kolom Induk | Tabel Anak (*Child*) | Kolom Anak | Nama Constraint FK | Kardinalitas | Optionality Anak | Aksi ON DELETE | Aksi ON UPDATE | Dasar Kesimpulan |
|:--:|:---|:---|:---|:---|:---|:---:|:---:|:---:|:---:|:---|
| 1 | `categories` | `id` | `books` | `category_id` | `fk_books_category` | $1 : N$ | Opsional (`category_id` NULLable) | `RESTRICT` | `RESTRICT` | SQL Dump baris 762 |
| 2 | `books` | `id` | `book_copies` | `book_id` | `fk_book_copies_book` | $1 : N$ | Wajib (`book_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 768 |
| 3 | `members` | `id` | `loans` | `member_id` | `fk_loans_member` | $1 : N$ | Wajib (`member_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 780 |
| 4 | `loans` | `id` | `loan_items` | `loan_id` | `fk_loan_items_loan` | $1 : N$ | Wajib (`loan_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 787 |
| 5 | `book_copies` | `id` | `loan_items` | `book_copy_id` | `fk_loan_items_copy` | $1 : N$ (historis)<br>$1 : 1$ (saat pinjam aktif) | Wajib (`book_copy_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 786 & Unique Generated Index |
| 6 | `users` | `id` | `loan_items` | `processed_by` | `fk_loan_items_processed_by` | $1 : N$ | Opsional (Wajib jika status pinjam) | `RESTRICT` | `RESTRICT` | SQL Dump baris 788 |
| 7 | `users` | `id` | `loan_items` | `received_by` | `fk_loan_items_received_by` | $1 : N$ | Opsional (Wajib saat kembali) | `RESTRICT` | `RESTRICT` | SQL Dump baris 789 |
| 8 | `loan_items` | `id` | `fines` | `loan_item_id` | `fk_fines_loan_item` | $1 : 1$ | Wajib (`loan_item_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 774 & Unique Key |
| 9 | `users` | `id` | `members` | `user_id` | `fk_members_user` | $1 : 1$ | Wajib (`user_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 795 & Unique Key |
| 10 | `users` | `id` | `notifications` | `user_id` | `fk_notifications_user` | $1 : N$ | Wajib (`user_id` NOT NULL) | `RESTRICT` | `RESTRICT` | SQL Dump baris 802 |
| 11 | `loan_items` | `id` | `notifications` | `loan_item_id` | `fk_notifications_loan_item` | $1 : N$ | Opsional (`loan_item_id` NULLable) | `RESTRICT` | `RESTRICT` | SQL Dump baris 801 |

> [!IMPORTANT]
> **Catatan Klausul ON DELETE dan ON UPDATE:**
> Pada berkas SQL `db/hasna.sql`, seluruh klausa `ADD CONSTRAINT` didefinisikan tanpa mendeklarasikan `ON DELETE` atau `ON UPDATE` secara eksplisit. Sesuai standar SQL dan arsitektur mesin penyimpanan MySQL/MariaDB InnoDB, jika klausa aksi tidak dituliskan, sistem secara otomatis menerapkan perilaku **`RESTRICT`** (ekuivalen dengan `NO ACTION`). Hal ini mencegah penghapusan data induk jika masih ada rekaman anak yang mereferensikannya.

### B. Relasi Logis / Lapisan Aplikasi (Tanpa Foreign Key Fisik)
Beberapa entitas terhubung secara konseptual dan didukung oleh kode model Eloquent, namun tidak memiliki constraint fisik `FOREIGN KEY` pada berkas `db/hasna.sql`:

1. **`loan_items.book_id` $\to$ `books.id` ($N : 1$):**
   - **Kondisi:** Kolom `book_id` ada pada tabel `loan_items` (`bigint(20) UNSIGNED DEFAULT NULL`), tetapi **tidak memiliki foreign key constraint fisik** dan **tidak memiliki indeks**.
   - **Kode Pendukung:** Model `LoanItem` memiliki relasi `$this->belongsTo(Book::class, 'book_id')->withTrashed()`, dan model `Book` memiliki `$this->hasMany(LoanItem::class, 'book_id')`.
   - **Tujuan Logis:** Berfungsi sebagai *shortcut* denormalisasi data agar aplikasi dapat mengetahui judul buku tanpa melakukan *join* perantara melalui tabel `book_copies`.
2. **`sessions.user_id` $\to$ `users.id` ($N : 1$):**
   - **Kondisi:** Kolom `user_id` bertipe `bigint(20) UNSIGNED DEFAULT NULL` dan memiliki indeks biasa `sessions_user_id_index`, namun tidak memiliki constraint FK fisik.
   - **Kode Pendukung:** Bawaan mekanisme session handler Laravel. Integritas dijaga saat sesi kedaluwarsa atau pengguna logout.
3. **`password_reset_tokens.email` $\to$ `users.email` ($N : 1$):**
   - **Kondisi:** Menghubungkan token ke akun pengguna berdasarkan alamat string email. Tanpa FK fisik.
   - **Kode Pendukung:** Dikelola oleh Password Broker framework Laravel.
4. **`members` $\to$ `loan_items` via `loans` ($1 : N$):**
   - **Kondisi:** Relasi tidak langsung (*indirect relation*).
   - **Kode Pendukung:** Model `Member` mendefinisikan relasi `hasManyThrough(LoanItem::class, Loan::class, 'member_id', 'loan_id')` untuk memudahkan penarikan seluruh riwayat item buku yang dipinjam anggota.
5. **`lending_settings` $\to$ `loan_items` ($1 : N$ secara konfigurasi):**
   - **Kondisi:** Tidak ada kolom referensi ke `lending_settings.id`.
   - **Kode Pendukung:** Saat peminjaman disetujui, `LendingService` membaca tarif `lending_settings.daily_fine_rate` dan menyalin nilainya (*snapshot*) ke dalam kolom `loan_items.daily_fine_rate`.

### C. Relasi Polimorfik
- **Status Evaluasi:** **Tidak Ditemukan Relasi Polimorfik.**
- **Dasar Pemeriksaan:** Tidak terdapat pasangan kolom berkonvensi polimorfik Eloquent (seperti `[name]_type` bertipe varchar dan `[name]_id` bertipe integer) pada seluruh skema tabel di `db/hasna.sql`. Kolom `notifications.type` adalah tipe `enum('overdue', 'fine')` murni untuk klasifikasi internal, bukan penunjuk model Eloquent polimorfik.

### D. Matriks Relasi Menyeluruh
Matriks berikut merangkum seluruh hubungan antar-tabel baik fisik maupun logis:

| No | Tabel Induk | Tabel Anak | Kolom Hubungan | Jenis Relasi | Dasar Relasi | Perilaku Hapus / Ubah | Implikasi Integritas |
|:--:|:---|:---|:---|:---|:---|:---|:---|
| 1 | `categories` | `books` | `category_id` | Fisik (FK) | SQL Dump | RESTRICT | Kategori tidak dapat dihapus jika masih ada buku yang bernaung di bawahnya. |
| 2 | `books` | `book_copies` | `book_id` | Fisik (FK) | SQL Dump | RESTRICT | Buku tidak dapat dihapus fisik jika memiliki eksemplar terdaftar. |
| 3 | `members` | `loans` | `member_id` | Fisik (FK) | SQL Dump | RESTRICT | Profil anggota terlindungi dari penghapusan selama memiliki arsip transaksi pinjam. |
| 4 | `loans` | `loan_items` | `loan_id` | Fisik (FK) | SQL Dump | RESTRICT | Header transaksi tidak dapat dihapus jika memiliki item rincian buku. |
| 5 | `book_copies` | `loan_items` | `book_copy_id` | Fisik (FK) | SQL Dump | RESTRICT | Eksemplar tidak dapat dihapus fisik jika memiliki riwayat sirkulasi. |
| 6 | `users` | `loan_items` | `processed_by` | Fisik (FK) | SQL Dump | RESTRICT | Akun petugas pemroses peminjaman terlindungi dari penghapusan langsung. |
| 7 | `users` | `loan_items` | `received_by` | Fisik (FK) | SQL Dump | RESTRICT | Akun petugas penerima pengembalian terlindungi dari penghapusan langsung. |
| 8 | `loan_items` | `fines` | `loan_item_id` | Fisik (FK) | SQL Dump | RESTRICT | Rincian peminjaman tidak dapat dihapus jika memiliki catatan tagihan denda. |
| 9 | `users` | `members` | `user_id` | Fisik (FK) | SQL Dump | RESTRICT | Akun pengguna terlindungi dari penghapusan jika profil anggota masih aktif. |
| 10 | `users` | `notifications` | `user_id` | Fisik (FK) | SQL Dump | RESTRICT | Akun pengguna tidak dapat dihapus jika masih memiliki rekaman notifikasi. |
| 11 | `loan_items` | `notifications` | `loan_item_id` | Fisik (FK) | SQL Dump | RESTRICT | Item pinjam tidak dapat dihapus jika ada notifikasi yang terikat padanya. |
| 12 | `books` | `loan_items` | `book_id` | Logis | Kode Eloquent | Tanpa Aksi DB | Bergantung pada integritas level aplikasi (potensi *orphan* jika buku dihapus paksa via SQL). |
| 13 | `users` | `sessions` | `user_id` | Logis | Driver Sesi | Tanpa Aksi DB | Sesi lama dibersihkan secara periodik melalui mekanisme *garbage collector* Laravel. |
| 14 | `users` | `password_reset_tokens` | `email` | Logis | Auth Broker | Tanpa Aksi DB | Pembersihan token ditangani saat reset sandi selesai atau kedaluwarsa. |

---

## 5. Diagram ERD Mermaid

Berikut disajikan diagram keterhubungan entitas (*Entity-Relationship Diagram*). Notasi kardinalitas mencerminkan hasil verifikasi terhadap kunci unik, kendala nullability, dan batasan constraint fisik.

### Diagram 1: ERD Modul Sirkulasi Perpustakaan & Finansial (Relasi Fisik Terverifikasi)

```mermaid
erDiagram
    CATEGORIES ||--o{ BOOKS : "memiliki klasifikasi (1:N)"
    BOOKS ||--|{ BOOK_COPIES : "memiliki eksemplar fisik (1:N)"
    USERS ||--o| MEMBERS : "memiliki profil keanggotaan (1:1)"
    MEMBERS ||--o{ LOANS : "mengajukan peminjaman (1:N)"
    LOANS ||--|{ LOAN_ITEMS : "memiliki rincian item (1:N)"
    BOOK_COPIES ||--o{ LOAN_ITEMS : "dialokasikan ke item (1:N)"
    USERS ||--o{ LOAN_ITEMS : "memproses pinjam (processed_by)"
    USERS ||--o{ LOAN_ITEMS : "menerima kembali (received_by)"
    LOAN_ITEMS ||--o| FINES : "menimbulkan denda (1:1)"
    USERS ||--o{ NOTIFICATIONS : "menerima pesan (1:N)"
    LOAN_ITEMS ||--o{ NOTIFICATIONS : "menjadi sumber pesan (1:N)"

    CATEGORIES {
        bigint id PK
        varchar name UK
        datetime created_at
        datetime updated_at
    }

    BOOKS {
        bigint id PK
        bigint category_id FK
        varchar book_code
        varchar isbn UK
        varchar title
        varchar author_name
        int total_stock
        tinyint is_active
        timestamp deleted_at
    }

    BOOK_COPIES {
        bigint id PK
        bigint book_id FK
        varchar inventory_code UK
        enum inventory_status
    }

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        enum role
        tinyint is_active
    }

    MEMBERS {
        bigint id PK
        bigint user_id FK, UK
        varchar membership_number UK
        varchar student_number UK
        date joined_on
        timestamp deleted_at
    }

    LOANS {
        bigint id PK
        varchar loan_code
        bigint member_id FK
        datetime requested_at
    }

    LOAN_ITEMS {
        bigint id PK
        bigint loan_id FK
        bigint book_id "Logis"
        bigint book_copy_id FK
        enum status
        bigint processed_by FK
        bigint received_by FK
        date due_on
        datetime returned_at
        decimal daily_fine_rate
        bigint active_book_copy_id UK "Generated"
    }

    FINES {
        bigint id PK
        bigint loan_item_id FK, UK
        decimal final_amount
        enum payment_status
        datetime paid_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint loan_item_id FK
        enum type
        varchar title
        datetime read_at
    }
```

### Diagram 2: ERD Hubungan Logis & Infrastruktur Autentikasi

```mermaid
erDiagram
    USERS ||..o{ SESSIONS : "sesi aktif (logis via user_id)"
    USERS ||..o{ PASSWORD_RESET_TOKENS : "token sandi (logis via email)"
    BOOKS ||..o{ LOAN_ITEMS : "denormalisasi (logis via book_id)"

    USERS {
        bigint id PK
        varchar email UK
        varchar name
    }

    SESSIONS {
        varchar id PK
        bigint user_id "Index (Logis)"
        varchar ip_address
        text user_agent
        int last_activity
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }

    BOOKS {
        bigint id PK
        varchar title
    }

    LOAN_ITEMS {
        bigint id PK
        bigint book_id "Tanpa FK Fisik"
    }
```

---

## 6. Alur Data Aplikasi

Berdasarkan analisis terpadu terhadap kode controller, service layer (`LendingService`), model Eloquent, console command, dan struktur basis data SQL, berikut adalah alur data operasional yang didukung secara resmi oleh sistem:

### 1. Alur Pembuatan Akun & Pembagian Role (*Role Assignment*)
- **Tabel Terlibat:** `users`, `members`.
- **Relasi Digunakan:** `fk_members_user` (`users.id` $\to$ `members.user_id`).
- **Data yang Dibuat/Diperbarui:**
  - Baris baru pada `users` dibuat dengan `role = 'member'` atau `role = 'admin'`, `is_active = 1`, serta sinkronisasi nilai hash sandi pada kolom `password` dan `password_hash`.
  - Jika pengguna adalah mahasiswa (`role = 'member'`), maka sistem secara otomatis membuat rekaman profil pada `members` yang memuat `user_id`, `membership_number`, `student_number` (NIM), `study_program`, dan `joined_on`.
- **Aturan Integritas Database:** Unique constraint `uq_users_email`, `uq_members_user`, `uq_members_membership_number`, `uq_members_student_number`, serta CHECK constraint `chk_users_active` dan panjang string.
- **Aturan Kode Aplikasi:** Registrasi anggota publik otomatis menetapkan role `member`. Penambahan role `admin` hanya dapat dilakukan oleh admin terotentikasi melalui antarmuka `AdminUserController`.

### 2. Alur Pengelolaan Profil & Unggah Foto Profil
- **Tabel Terlibat:** `users`, `members`.
- **Data yang Dibuat/Diperbarui:**
  - Pembaruan berkas foto profil disimpan pada disk publik (`storage/app/public/profile-photos/...`), dan jalur relatif stringnya disimpan ke `users.profile_photo_path`.
  - Pembaruan kontak dan alamat diperbarui pada `users.phone_number`, `users.address`, atau `members.phone_number`, `members.address`.
- **Aturan Integritas:** Database membatasi panjang path maksimal 2048 karakter. Penghapusan foto lama pada filesystem ditangani oleh `ProfilePhotoService`.

### 3. Alur Pencatatan Buku, Kategori, & Eksemplar Fisik
- **Tabel Terlibat:** `categories`, `books`, `book_copies`.
- **Data yang Dibuat/Diperbarui:**
  - Admin membuat kategori pada `categories`.
  - Admin mendaftarkan buku baru pada `books` (`title`, `isbn`, `author_name`, `total_stock`, dll.).
  - Sistem atau admin membangkitkan rekaman fisik individual pada `book_copies` dengan kode unik `inventory_code` (format: `[KodeBuku]-[NomorEksemplar]`) dan status `inventory_status = 'circulating'`.
- **Perhitungan Stok:** Nilai `total_stock` pada `books` adalah nilai angka total fisik eksemplar yang **disimpan secara persisten**. Sedangkan **stok yang tersedia untuk dipinjam (*available stock*) dihitung secara dinamis** melalui ekspresi:
  $$\text{available\_stock} = \text{total\_stock} - \text{COUNT}(\text{loan\_items WHERE status = 'borrowed'}) $$

### 4. Alur Sirkulasi Peminjaman (*Borrowing Flow*)
- **Tabel Terlibat:** `lending_settings`, `loans`, `loan_items`, `book_copies`, `books`, `users`, `members`.
- **Relasi Digunakan:** `fk_loans_member`, `fk_loan_items_loan`, `fk_loan_items_copy`, `fk_loan_items_processed_by`.
- **Tahapan & Data:**
  1. Anggota memilih buku yang memiliki `available_stock > 0`.
  2. Sistem memeriksa kuota pinjaman aktif anggota melalui query transaksi: jika jumlah `loan_items` berstatus `'borrowed'` milik anggota $\ge$ `lending_settings.max_active_loans` (default 3), transaksi ditolak.
  3. Sistem memeriksa apakah anggota sudah memiliki peminjaman aktif untuk judul buku yang sama (mencegah peminjaman ganda judul yang sama).
  4. Sistem mengunci baris eksemplar (`book_copies`) yang berstatus `'circulating'` dan tidak sedang dipinjam menggunakan query `FOR UPDATE`.
  5. Dibuat baris header pada `loans` (`loan_code`, `member_id`, `requested_at = NOW()`).
  6. Dibuat baris detail pada `loan_items`:
     - `status = 'borrowed'`
     - `borrowed_at = NOW()`
     - `due_on = NOW() + loan_duration_days` (default +7 hari)
     - `daily_fine_rate` **disimpan sebagai snapshot nilai** dari `lending_settings.daily_fine_rate` (Rp 1.000,00).
     - `processed_by = ID Admin/User`
     - Kolom `active_book_copy_id` terisi otomatis oleh database dengan nilai `book_copy_id`.
- **Aturan Database yang Menegakkan:**
  - Unique constraint `uq_loan_items_active_copy` pada generated column `active_book_copy_id` menjamin eksemplar fisik tidak bisa dipinjam ganda secara bersamaan.
  - CHECK constraint `chk_loan_items_state` memvalidasi kelengkapan tanggal pinjam dan staf pemroses.

### 5. Alur Pengembalian Buku (*Return Flow*)
- **Tabel Terlibat:** `loan_items`, `fines`, `users`.
- **Relasi Digunakan:** `fk_loan_items_received_by`, `fk_fines_loan_item`.
- **Tahapan & Data:**
  1. Staf/Admin menerima fisik buku dan memproses pengembalian melalui `ReturnController` / `LendingService::returnBook`.
  2. Data `loan_items` diperbarui:
     - `status = 'returned'`
     - `returned_at = NOW()`
     - `received_by = ID Staf Penerima`
     - Nilai generated column `active_book_copy_id` otomatis berubah menjadi `NULL`, sehingga eksemplar fisik tersebut kembali berstatus bebas pinjam.
- **Aturan Database yang Menegakkan:**
  - Trigger `trg_loan_items_before_update` memeriksa apakah status sebelumnya adalah `'borrowed'`. Jika status sebelumnya sudah `'returned'` atau `'cancelled'`, trigger melempar eksepsi error `SIGNAL SQLSTATE '45000'`.
  - Trigger juga mengunci nilai `borrowed_at`, `due_on`, dan `daily_fine_rate` agar riwayat kesepakatan awal tidak dapat dipalsukan.

### 6. Alur Keterlambatan dan Denda (*Late Return & Fine Calculation*)
- **Tabel Terlibat:** `loan_items`, `fines`.
- **Karakteristik Nilai Denda (Dinamis vs Snapshot Tersimpan):**
  - **Denda Berjalan (Sedang Dipinjam):** Selama buku masih dipinjam (`status = 'borrowed'`) dan melewati tanggal `due_on`, nilai denda **dihitung secara dinamis** oleh aplikasi setiap kali halaman diakses menggunakan selisih hari tanggal sekarang terhadap `due_on`. Nilai ini **tidak disimpan** pada tabel `fines`.
  - **Denda Final (Telah Dikembalikan):** Saat buku dikembalikan (`status = 'returned'`), denda final **dihitung dan disimpan permanen** pada tabel `fines.final_amount`.
- **Kalkulasi & Verifikasi Trigger:**
  - Rumus: $\text{hari\_terlambat} = \max(\text{DATE}(returned\_at) - due\_on, 0)$
  - $\text{final\_amount} = \text{hari\_terlambat} \times daily\_fine\_rate$
  - Jika $\text{final\_amount} = 0$: `payment_status = 'paid'`, `paid_at = returned_at`.
  - Jika $\text{final\_amount} > 0$: `payment_status = 'unpaid'`, `paid_at = NULL`.
  - Trigger `trg_fines_before_insert` pada database memverifikasi bahwa `final_amount` tepat sama dengan formula selisih hari. Jika ada selisih nilai, database membatalkan transaksi.
  - Trigger `trg_fines_before_update` mengunci nilai `final_amount` dan referensi `loan_item_id` agar tidak bisa dimanipulasi saat staf memproses pembayaran pelunasan.

### 7. Alur Notifikasi Sistem
- **Tabel Terlibat:** `loan_items`, `notifications`, `users`, `members`.
- **Mekanisme Eksekusi:** Perintah terjadwal `CheckOverdueLoansCommand` (`php artisan library:check-overdue`).
- **Data yang Dibuat:**
  - Mengidentifikasi seluruh `loan_items` aktif (`status = 'borrowed'`) yang memiliki `due_on < TODAY`.
  - Memeriksa apakah notifikasi untuk item dan user tersebut sudah pernah dibuat sebelumnya (mencegah spam duplikasi).
  - Jika belum ada, membuat rekaman baru pada `notifications` dengan `type = 'overdue'`, judul peringatan, dan pesan rincian nominal estimasi denda berjalan.
  - Anggota dapat melihat daftar notifikasi dan menandai status telah dibaca (`read_at = NOW()`) melalui antarmuka `NotificationController`.

### 8. Alur Pelaporan Manajerial & Ekspor PDF
- **Tabel Terlibat:** `loan_items`, `loans`, `members`, `users`, `books`, `fines`.
- **Peran:** Controller `ReportController` melakukan agregasi data multi-tabel dengan filter rentang tanggal, anggota spesifik, dan status transaksi.
- **Agregasi Metrik:**
  - Total transaksi dihitung dari `COUNT(loan_items.id)`.
  - Total denda final terealisasi dihitung dari `SUM(fines.final_amount)` pada item berstatus `'returned'`.
  - Total estimasi denda berjalan diakumulasikan secara dinamis dari item berstatus `'borrowed'` yang telah melewati jatuh tempo.
  - Laporan dapat diunduh dalam format PDF berbasis cetak A4 lanskap (*barryvdh/laravel-dompdf*).

### 9. Alur Penonaktifan dan Penghapusan (*Soft Deletes & Purge*)
- **Penonaktifan Akun:** Pengubahan nilai `users.is_active = 0` memblokir akses login secara instan tanpa menghapus rekaman fisik pengguna.
- **Penghapusan Lunak (*Soft Delete*):**
  - Entitas `books` dan `members` menggunakan trait `SoftDeletes` (`deleted_at`). Data yang dihapus tidak muncul di katalog/daftar aktif, tetapi riwayat sirkulasi dan integritas referensial foreign key tetap terjaga secara utuh.
- **Pembersihan Permanen Terstruktur (*Purge*):**
  Perintah konsol `PurgeMembersAndLoansCommand` (`php artisan library:purge-members-loans`) mendemonstrasikan penghapusan berjenjang yang aman terhadap constraint `RESTRICT` basis data dalam satu transaksi `DB::transaction`:
  1. Hapus `notifications` yang terkait `loan_items` / `users`.
  2. Hapus `fines` yang terikat pada `loan_items`.
  3. Hapus `loan_items`.
  4. Hapus `loans`.
  5. Hapus `sessions` milik anggota.
  6. Force delete `members`.
  7. Hapus `users` berstatus `role = 'member'`.
  8. Hapus berkas fisik foto profil dari media penyimpanan lokal.
  (Data akun administrator, master buku, eksemplar, dan kategori dipertahankan secara utuh).

---

## 7. Integritas dan Temuan

Evaluasi teknis terhadap rancangan arsitektur basis data `db/hasna.sql` dikelompokkan secara objektif ke dalam temuan terverifikasi, potensi risiko, dan rekomendasi arsitektural:

### 1. Temuan Terverifikasi (*Verified Findings*)
1. **Penerapan Stored Generated Column untuk Menjamin Integritas Fisik Sirkulasi:**
   Tabel `loan_items` memanfaatkan fitur mutakhir MariaDB/MySQL berupa *stored generated column* pada `active_book_copy_id`:
   ```sql
   `active_book_copy_id` bigint(20) UNSIGNED GENERATED ALWAYS AS (case when `status` = 'borrowed' then `book_copy_id` else NULL end) STORED
   ```
   Dipadukan dengan indeks unik `uq_loan_items_active_copy (`active_book_copy_id`)`. Pola ini secara elegan memecahkan masalah klasik sistem perpustakaan: **mencegah satu eksemplar buku fisik dipinjam oleh dua transaksi aktif secara bersamaan langsung di level mesin basis data**, tanpa bergantung semata-mata pada validasi kode PHP.
2. **Penegakan Aturan Bisnis Melalui Database Triggers:**
   Basis data tidak pasif, melainkan memiliki 3 trigger cerdas:
   - `trg_loan_items_before_update`: Mengunci *state machine* transaksi peminjaman agar transaksi yang sudah selesai (`returned`/`rejected`/`cancelled`) tidak dapat dihidupkan kembali, serta melindungi histori persetujuan dan tarif denda.
   - `trg_fines_before_insert`: Memastikan denda tidak dapat dicatat sebelum buku berstatus returned, dan memastikan akurasi formula perhitungan hari denda.
   - `trg_fines_before_update`: Mencegah manipulasi nominal denda dan pengubahan relasi transaksi denda.
3. **Penerapan Pola Singleton Record pada Pengaturan:**
   Tabel `lending_settings` menggunakan CHECK constraint `chk_lending_settings_singleton: id = 1` untuk memastikan tabel parameter sistem hanya memiliki tepat satu baris rekaman konfigurasi global.
4. **Ketahanan Referensial `RESTRICT` Baku:**
   Seluruh foreign key yang aktif secara fisik menerapkan aksi default `RESTRICT`. Hal ini mencegah terjadinya *accidental cascading delete* yang dapat memusnahkan riwayat transaksi masa lalu ketika data master dihapus.

### 2. Potensi Risiko (*Potential Risks*)
1. **Ketiadaan Constraint Fisik dan Indeks pada `loan_items.book_id`:**
   Kolom `loan_items.book_id` merupakan denormalisasi untuk mempermudah pelaporan judul buku. Namun, kolom ini **tidak memiliki foreign key fisik** dan **tidak memiliki indeks**. Potensi risiko: jika terjadi manipulasi data di luar aplikasi (misal query SQL langsung), nilai `book_id` dapat berbeda dengan `book_copies.book_id`, atau mengarah ke ID buku yang tidak eksis.
2. **Ketiadaan Foreign Key pada Tabel Sesi (`sessions.user_id`):**
   Kolom `sessions.user_id` tidak memiliki FK ke `users.id`. Jika akun pengguna dihapus langsung dari database, rekaman sesinya di tabel `sessions` berpotensi menjadi *orphan records* hingga sesi tersebut dibersihkan oleh waktu kedaluwarsa.
3. **Redundansi Hash Sandi (`password` dan `password_hash`):**
   Pada tabel `users`, terdapat dua kolom untuk menyimpan hash sandi: `password` (bawaan Laravel) dan `password_hash` (kustom). Meskipun model `User` melakukan sinkronisasi otomatis pada event `saving`, pemeliharaan dua kolom identik menimbulkan redundansi ruang penyimpanan dan risiko desinkronisasi jika data diubah secara langsung via SQL raw query.
4. **Perbedaan Presisi Nominal Moneter:**
   Tabel `fines.final_amount` didefinisikan dengan tipe presisi tinggi `decimal(18,2)` dan `loan_items.daily_fine_rate` menggunakan `decimal(12,2)`. Namun, pada model Eloquent `Fine` dan `LoanItem`, atribut tersebut di-cast ke tipe `integer` (`'final_amount' => 'integer'`). Untuk mata uang Rupiah yang tidak menggunakan sen saat ini hal ini aman, tetapi inkonsisten secara tipe terhadap definisi skema database.

### 3. Rekomendasi (*Recommendations*)
1. **Penambahan Indeks pada `loan_items.book_id`:**
   Disarankan menambahkan indeks pada kolom `loan_items.book_id` untuk meningkatkan performa query filter laporan peminjaman per buku (`SELECT ... WHERE book_id = ?`).
2. **Konsistensi Definisi Aksi Foreign Key Antara Migrasi dan SQL:**
   Pada berkas migrasi awal Laravel (`2026_11_16_000001_...` dan `2026_11_16_000004_...`), beberapa relasi seperti `members.user_id` dan `notifications.user_id` ditulis menggunakan `cascadeOnDelete()`. Namun, pada dump SQL aktual `hasna.sql`, seluruh relasi tersebut berstatus `RESTRICT`. Disarankan untuk menyelaraskan dokumentasi migrasi agar konsisten menggunakan `restrictOnDelete()` sesuai struktur dump fisik.
3. **Penyatuan Kolom Sandi Pengguna:**
   Pada iterasi pemeliharaan skema mendatang, disarankan untuk mengonsolidasikan kolom sandi ke satu kolom standar `password` dan meniadakan `password_hash` melalui proses migrasi yang teruji, guna mengeliminasi redundansi.

---

## 8. Perbedaan SQL dan Kode Aplikasi

Tabel berikut mendokumentasikan secara transparan perbedaan terverifikasi antara struktur fisik yang tercantum dalam `db/hasna.sql` terhadap kode migrasi dan model Eloquent Laravel:

| Objek | Kondisi pada `db/hasna.sql` | Kondisi pada Migration / Model Kode | Dampak Teknis & Operasional | Catatan Verifikasi |
|:---|:---|:---|:---|:---|
| **Aksi Hapus `members.user_id`** | Berperilaku `RESTRICT` (tanpa klausul `ON DELETE CASCADE`). | Berkas migrasi `...000001_...members...` mendefinisikan `cascadeOnDelete()`. | Database menolak penghapusan pengguna jika data member masih ada. Aplikasi mengatasinya dengan penghapusan berurutan di `PurgeMembersAndLoansCommand`. | SQL dump menggunakan DDL tanpa klausul CASCADE, sehingga default engine adalah RESTRICT. |
| **Aksi Hapus `notifications.user_id`** | Berperilaku `RESTRICT`. | Berkas migrasi `...000004_...notifications...` mendefinisikan `cascadeOnDelete()`. | Database menolak penghapusan user jika notifikasi masih ada. | Kode aplikasi menangani penghapusan notifikasi secara manual sebelum menghapus user. |
| **Tipe Kolom `users.role`** | Didefinisikan sebagai `enum('admin','member') NOT NULL DEFAULT 'member'`. | Berkas migrasi mendefinisikan `$table->string('role', 20)->default('member')`. | Basis data menolak nilai role selain `admin` dan `member` pada level DDL mesin. | SQL dump lebih ketat daripada migrasi Laravel. |
| **Tipe Kolom `book_copies.inventory_status`** | Didefinisikan sebagai `enum('circulating','damaged','lost','retired') NOT NULL DEFAULT 'circulating'`. | Berkas migrasi mendefinisikan `$table->string('inventory_status', 30)->default('circulating')`. | Nilai status fisik di database terkunci pada 4 pilihan ENUM yang valid. | SQL dump menerapkan kendala tipe data yang lebih presisi. |
| **Tipe Kolom `loan_items.status`** | Didefinisikan sebagai `enum('requested','borrowed','returned','rejected','cancelled') NOT NULL DEFAULT 'requested'`. | Berkas migrasi mendefinisikan `$table->string('status', 30)->default('borrowed')`. | Status transaksi diatur ketat oleh ENUM database dan divalidasi oleh trigger. | SQL dump memiliki nilai default `'requested'` sedangkan migrasi mencatat `'borrowed'`. |
| **Tipe Kolom `fines.payment_status`** | Didefinisikan sebagai `enum('unpaid','paid') NOT NULL DEFAULT 'unpaid'`. | Berkas migrasi mendefinisikan `$table->string('payment_status', 20)->default('unpaid')`. | Integritas status pembayaran terjamin pada level database. | SQL dump menggunakan ENUM 2 nilai. |
| **Constraint `loan_items.active_book_copy_id`** | Terdefinisi sebagai `STORED Generated Column` dengan indeks unik `uq_loan_items_active_copy`. | Tidak ditemukan deklarasinya pada berkas migrasi PHP `2026_11_16_000003_...`. | Mencegah double-booking eksemplar buku secara fisik di level MariaDB/MySQL. | Fitur ini ditambahkan langsung pada skema database atau migrasi raw DDL terpisah. |
| **Database Triggers (`fines` & `loan_items`)** | Terdapat 3 trigger aktif (`trg_fines_before_insert`, `trg_fines_before_update`, `trg_loan_items_before_update`). | Tidak tercantum di dalam berkas migrasi standar Laravel. | Integritas data sirkulasi dan kalkulasi denda diproteksi mutlak dari intervensi luar. | Trigger aktif tercantum lengkap pada baris 194, 223, dan 355 berkas SQL. |
| **CHECK Constraints** | Terdapat 21 CHECK constraint aktif (pada tabel `books`, `book_copies`, `categories`, `fines`, `lending_settings`, `loan_items`, `members`, `notifications`, `users`). | Tidak didefinisikan secara eksplisit pada Blueprint migrasi Laravel standar. | Menolak data string kosong atau nilai numerik di luar batas valid. | Metadata terekam pada snapshot inspeksi MariaDB di cache skema. |
| **Kolom `books.isbn` Length** | Bertipe `varchar(20)`. | Berkas migrasi mendefinisikan `string('isbn', 30)`. | Nomor ISBN dibatasi maksimal 20 karakter pada SQL. | Nilai 20 karakter sangat mencukupi untuk format ISBN-10 (10 char) maupun ISBN-13 (17 char ber-strip). |
| **Casting Moneter pada Model Eloquent** | Database menggunakan `decimal(18,2)` dan `decimal(12,2)`. | Model `Fine` dan `LoanItem` meng-cast nilai denda ke tipe `'integer'`. | Angka desimal sen dibulatkan menjadi integer saat dibaca melalui model Eloquent. | Tidak menimbulkan masalah fungsional untuk mata uang Rupiah bulat. |

---

## 9. Glosarium

Berikut adalah glosarium terminologi rekayasa basis data yang digunakan dalam dokumen ini beserta representasi faktualnya pada database `hasna`:

- **Primary Key (Kunci Primer):** Satu atau gabungan kolom yang nilainya secara unik mengidentifikasi setiap baris rekaman dalam suatu tabel, bernilai mutlak NOT NULL.  
  *Contoh Aktual:* Kolom `id` pada tabel `books`, atau kolom `key` pada tabel `cache`.
- **Foreign Key (Kunci Tamu):** Kolom atau kombinasi kolom yang merujuk pada kunci primer tabel lain, berfungsi untuk menegakkan integritas referensial antartabel.  
  *Contoh Aktual:* Kolom `loan_items.book_copy_id` yang merujuk ke `book_copies.id` melalui constraint `fk_loan_items_copy`.
- **Unique Constraint (Kendala Keunikan):** Batasan integritas yang menjamin bahwa semua nilai dalam suatu kolom (atau kombinasi kolom) berbeda satu sama lain, meskipun nilai NULL umumnya diizinkan lebih dari satu pada standar SQL tertentu.  
  *Contoh Aktual:* Kolom `books.isbn` dengan constraint `uq_books_isbn`, atau `users.email` dengan `uq_users_email`.
- **Index (Indeks):** Struktur data pembantu (biasanya B-Tree) yang dibangun di atas kolom basis data untuk mempercepat laju pencarian dan pemilahan data tanpa harus membaca seluruh isi tabel (*full table scan*).  
  *Contoh Aktual:* Indeks `idx_books_title` pada kolom `books.title`.
- **Composite Index (Indeks Komposit):** Indeks B-Tree yang dibangun menggunakan kombinasi dua kolom atau lebih sekaligus untuk mengoptimasi query multi-kriteria.  
  *Contoh Aktual:* Indeks `idx_loan_items_status_due` pada kombinasi kolom `(`status`, `due_on`)`.
- **Nullable / NOT NULL:** Karakteristik kolom yang menentukan apakah kolom tersebut boleh dibiarkan tidak memiliki nilai (*NULL*) atau wajib selalu memiliki nilai data (*NOT NULL*).  
  *Contoh Aktual:* Kolom `books.description` berstatus NULLable, sedangkan `books.title` berstatus NOT NULL.
- **Default Value (Nilai Bawaan):** Nilai otomatis yang ditetapkan ke suatu kolom ketika operasi penambahan baris (`INSERT`) tidak menyertakan nilai secara eksplisit untuk kolom tersebut.  
  *Contoh Aktual:* `total_stock` bernilai default `0`, dan `created_at` bernilai default `current_timestamp()`.
- **Generated Column (Kolom Terkomputasi / Virtual / Stored):** Kolom khusus yang nilainya dihitung secara otomatis oleh mesin database berdasarkan ekspresi atau nilai dari kolom lain dalam baris yang sama. Tipe `STORED` berarti nilainya disimpan secara fisik di disk penyimpanan dan dapat diindeks.  
  *Contoh Aktual:* Kolom `loan_items.active_book_copy_id` yang bernilai `book_copy_id` saat status `'borrowed'` dan `NULL` saat status lainnya.
- **Database Trigger (Pemicu Basis Data):** Sekumpulan blok kode SQL prosedural yang tersimpan di server basis data dan dieksekusi secara otomatis saat terjadi operasi DML tertentu (`INSERT`, `UPDATE`, `DELETE`) pada suatu tabel.  
  *Contoh Aktual:* Trigger `trg_fines_before_insert` yang memvalidasi keabsahan status pengembalian buku dan formula denda sebelum data dimasukkan ke tabel `fines`.
- **CHECK Constraint (Kendala Pengecekan):** Kondisi logika predikat yang harus bernilai benar (*TRUE*) untuk setiap baris data yang dimasukkan atau diperbarui ke dalam tabel.  
  *Contoh Aktual:* `chk_lending_settings_singleton` yang memastikan `id = 1` pada tabel `lending_settings`.
- **One-to-Many (1 : N):** Relasi di mana satu rekaman di tabel induk dapat terhubung dengan nol, satu, atau banyak rekaman di tabel anak.  
  *Contoh Aktual:* Satu judul pada `books` memiliki banyak eksemplar fisik pada `book_copies`.
- **One-to-One (1 : 1):** Relasi di mana satu rekaman di tabel induk hanya dapat berhubungan dengan maksimal satu rekaman di tabel anak.  
  *Contoh Aktual:* Satu akun pada `users` berhubungan dengan tepat satu profil mahasiswa pada `members` (ditegakkan oleh constraint unique `uq_members_user`).
- **Many-to-Many (N : M):** Relasi di mana banyak rekaman pada suatu entitas berhubungan dengan banyak rekaman entitas lain, yang dalam pemodelan relasional diwujudkan melalui tabel penghubung (*pivot / junction table*).  
  *Contoh Aktual:* Hubungan konseptual antara peminjaman `loans` dan koleksi `books`, yang dihubungkan melalui tabel junction/transaksi `loan_items`.
- **Soft Delete (Penghapusan Lunak):** Pola perancangan perangkat lunak di mana baris data tidak benar-benar dihapus secara permanen dari pangkalan data melalui perintah `DELETE`, melainkan hanya ditandai dengan mengisi stempel waktu pada kolom penanda (seperti `deleted_at`).  
  *Contoh Aktual:* Penggunaan kolom `deleted_at` pada tabel `books` dan `members`.
- **RESTRICT (No Action):** Aksi integritas referensial yang menolak atau membatalkan operasi penghapusan atau pembaruan pada baris tabel induk jika masih ada baris pada tabel anak yang merujuk kepadanya.  
  *Contoh Aktual:* Seluruh 11 foreign key fisik pada database `hasna` menerapkan perilaku `RESTRICT`.

---

## 10. Pemeriksaan Akhir & Rekonsiliasi

Sebagai penutup tahapan audit dokumentasi, berikut adalah rekonsiliasi akhir terhadap seluruh parameter pengujian yang disyaratkan:

1. **Rekonsiliasi Jumlah Tabel:**  
   - Jumlah tabel fisik pada `db/hasna.sql`: **18 tabel**.  
   - Jumlah tabel yang diinventarisasi dan dijelaskan pada kamus data dokumen ini: **18 tabel** (100% tercakup tanpa pengecualian).
2. **Rekonsiliasi Jumlah Kolom:**  
   - Total kolom pada skema `hasna.sql`: **138 kolom**.  
   - Seluruh 138 kolom tercatat lengkap pada tabel struktur Bagian D dengan spesifikasi tipe data, nullability, default value, dan constraint.
3. **Rekonsiliasi Foreign Key & Constraint:**  
   - Total foreign key fisik yang dideklarasikan pada ALTER TABLE: **11 constraint**.  
   - Seluruh 11 constraint terpetakan secara presisi pada matriks relasi dan diagram ERD Bagian 4 dan Bagian 5.
4. **Pembedaan Relasi Fisik vs Relasi Logis:**  
   - Relasi fisik (memiliki FOREIGN KEY fisik di SQL) dan relasi logis (dikelola oleh kode aplikasi Laravel tanpa foreign key di SQL, seperti `loan_items.book_id`) telah dipisahkan secara tegas dan transparan.
5. **Kepatuhan Privasi & Keamanan Data:**  
   - Dokumen ini **tidak menampilkan** data pribadi sensitif pengguna (seperti alamat email pribadi mahasiswa, nomor telepon pribadi), string hash kata sandi Bcrypt (`$2y$12$...`), payload sesi terenkripsi, maupun token otentikasi dari blok `INSERT`.
6. **Integritas Berkas Proyek:**  
   - Berkas pangkalan data `db/hasna.sql` **sama sekali tidak diubah** (panjang berkas tetap 59.880 bytes).
   - Seluruh kode aplikasi Laravel, migrasi, model, controller, service, dan berkas lingkungan konfigurasi `.env` tetap berada dalam kondisi orisinal tanpa modifikasi apa pun.
