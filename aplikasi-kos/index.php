<?php
/**
 * index.php - pintu masuk aplikasi.
 * Pengguna yang sudah login diarahkan ke halaman sesuai perannya,
 * yang belum login diarahkan ke halaman login.
 */
require __DIR__ . '/src/bootstrap.php';

redirect(
    Sesi::sudahLogin()
        ? (new AuthController())->halamanTujuan(Sesi::role())
        : 'login.php'
);
