# Sistem Pengelolaan Data Penghuni dan Transaksi Sewa Kos

Implementasi (Tugas 10 - Konstruksi dan Implementasi PL) berdasarkan SRS, Use Case,
Activity/Sequence, State Machine, Class/Object, dan Deployment Diagram proyek.
Teknologi: **PHP + MySQL** (sesuai SRS 2.4 dan 3.3), dijalankan dengan **XAMPP**.

## Cara menjalankan (XAMPP)
1. Salin folder `aplikasi-kos` ke `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` > **Import** > pilih `database/db_kos.sql` > **Go**.
4. Buka `http://localhost/aplikasi-kos/` di browser.
5. Jika MySQL memakai password/user lain, ubah `config/koneksi.php`.

## Akun contoh
| Peran    | Username      | Password     |
|----------|---------------|--------------|
| Admin    | admin         | admin123     |
| Penghuni | budi.santoso  | budi123      |
| Penghuni | siti.rahma    | siti123      |

Ganti password ini jika dipakai di luar keperluan tugas.

## Struktur
```
aplikasi-kos/
  index.php, login.php, logout.php          pintu masuk dan autentikasi
  dashboard.php                             UI-02
  kamar.php, penghuni.php                   UI-03 Data Master
  sewa.php, pembayaran.php                  UI-04 Transaksi
  laporan.php                               UI-05
  halaman_penghuni.php                      UI-06
  config/koneksi.php                        pengaturan database
  database/db_kos.sql                       skema 5 tabel + data contoh
  src/models/        User, Kamar, Penghuni, Sewa, Pembayaran   (Class Diagram)
  src/controllers/   Auth, Dashboard, Kamar, Penghuni, Sewa, Pembayaran, Laporan (Sequence Diagram)
  src/helpers/       Database, Sesi, Validator, fungsi_umum
  views/layout.php                          kerangka tampilan dan menu
  assets/style.css, script.js
```
