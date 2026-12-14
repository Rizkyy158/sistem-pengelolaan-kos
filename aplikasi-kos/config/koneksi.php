<?php
/**
 * koneksi.php
 *
 * Pengaturan koneksi database (artifact koneksi.php pada Deployment Diagram).
 * Nilai bawaan cocok untuk XAMPP: host localhost, user root, tanpa password.
 * Ubah nilai di bawah ini jika pengaturan MySQL berbeda.
 *
 * Nilai juga bisa diganti lewat variabel lingkungan (KOS_DB_HOST, dst.)
 * sehingga berkas ini tidak perlu diubah saat dipindah ke server lain.
 */

define('DB_HOST', getenv('KOS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('KOS_DB_PORT') ?: 3306));
define('DB_NAME', getenv('KOS_DB_NAME') ?: 'db_kos');
define('DB_USER', getenv('KOS_DB_USER') ?: 'root');
define('DB_PASS', getenv('KOS_DB_PASS') ?: '');

// Isi true hanya saat pengembangan agar pesan galat teknis ditampilkan.
define('MODE_DEBUG', false);

// Nama aplikasi yang ditampilkan pada judul halaman.
define('NAMA_APLIKASI', 'Sistem Kos');
