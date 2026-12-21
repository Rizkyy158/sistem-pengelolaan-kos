# CHANGELOG - Sistem Pengelolaan Data Penghuni dan Transaksi Sewa Hunian Kos

Format mengikuti Keep a Changelog; versi memakai Semantic Versioning (MAJOR.MINOR.PATCH).

## [1.1.1] - 2026-12-20  (Tugas 15: SQA dengan UI/E2E Testing, Playwright)

### Security
- SQA-D1: header keamanan HTTP ditambahkan di `src/bootstrap.php` (X-Frame-Options, X-Content-Type-Options,
  Referrer-Policy, Content-Security-Policy). Ditemukan oleh SC-07 (clickjacking) dan SC-09.
- SQA-D3: `.htaccess` baru untuk menolak akses browser ke folder internal (database, tests, src, config, views)
  dan berkas .sql/.md/.json. Berlaku di Apache/XAMPP; belum diverifikasi di Apache (SC-14 masih gagal di php -S).

### Documentation
- README memuat persyaratan lingkungan (PHP 8.x, MariaDB 10.11, browser yang diuji).

### Added
- 53 test case Playwright (UI/E2E) berbasis ISO/IEC 25010 di `tests/e2e/`; hasil di `tests/hasil/e2e_hasil.json`
  dan tangkapan layar bukti di `tests/hasil/e2e_bukti/`.

### Known issues (Open)
- SQA-D2: belum ada pembatasan percobaan login (brute force), ditemukan oleh SC-13.

## [1.1.0] - 2026-12-20  (Tugas 14: Perawatan Perangkat Lunak)

### Fixed (Corrective)
- MNT-C3: input berbentuk array (mis. `nama[]=x`, `nomor[]=x`, `keterangan[]=x`, `q[]=x`) tidak lagi
  tersimpan/ditampilkan sebagai teks "Array" dan tidak lagi memicu peringatan PHP
  "Array to string conversion". Fungsi baru `teksInput()` di `src/helpers/fungsi_umum.php`
  dipakai oleh `bersihkanInput()`, `Validator::nilai()`, `e()`, serta pembacaan `$_GET` pada
  `laporan.php`, `penghuni.php`, `sewa.php`; password pada `AuthController` dan
  `PenghuniController` hanya diterima bila bertipe string.

### Added (Perfective)
- MNT-P1 / FR-25: Dashboard menampilkan "Sewa Belum Lunas" dan "Total Tunggakan"
  (`Sewa::getRingkasanTagihan()`, `DashboardController::getRingkasan()`, `dashboard.php`,
  gaya `.stat.tunggakan` di `assets/style.css`).
- 15 test case black-box (BB-MN-01..15) dan 8 test PHPUnit (`tests/whitebox/PerawatanTest.php`).

### Changed
- `SesiDashboardTest::testDashboard` diperbarui: mengakses ringkasan lewat nama kunci,
  bukan urutan nilai, karena kunci ringkasan bertambah.

## [1.0.2] - Tugas 12 (Pengujian)
- MNT-C1: pencarian penghuni dengan `%` atau `_` diperlakukan literal (`addcslashes`).
- MNT-C2: total sewa dibatasi 9.999.999.999 agar tidak melampaui DECIMAL(12,2).

## [1.0.0] - Tugas 10 (Konstruksi dan Implementasi)
- Rilis awal: login, data kamar, data penghuni, transaksi sewa, pembayaran, laporan, halaman penghuni.
