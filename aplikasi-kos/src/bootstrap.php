<?php
/**
 * bootstrap.php
 *
 * Dimuat di baris pertama setiap halaman. Menyiapkan konfigurasi,
 * pemuat kelas otomatis (autoload), fungsi umum, tampilan, dan session.
 */

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/koneksi.php';

// Autoload: kelas dicari pada folder models, controllers, dan helpers
// berdasarkan nama kelas (User -> models/User.php).
spl_autoload_register(function (string $namaKelas): void {
    foreach (['models', 'controllers', 'helpers'] as $folder) {
        $berkas = __DIR__ . '/' . $folder . '/' . $namaKelas . '.php';
        if (is_file($berkas)) {
            require_once $berkas;
            return;
        }
    }
});

require_once __DIR__ . '/helpers/fungsi_umum.php';
require_once __DIR__ . '/../views/layout.php';

// Galat teknis (mis. database mati) dicatat ke log server dan tidak
// ditampilkan mentah kepada pengguna, karena dapat membocorkan konfigurasi.
ini_set('display_errors', MODE_DEBUG ? '1' : '0');
set_exception_handler(function (Throwable $galat): void {
    error_log('[Sistem Kos] ' . $galat->getMessage() . ' @ ' . $galat->getFile() . ':' . $galat->getLine());
    http_response_code(500);
    tampilkanHalamanGalat(MODE_DEBUG ? $galat->getMessage() : '');
});

Sesi::mulai();
