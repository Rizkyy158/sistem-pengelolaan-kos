<?php
/**
 * logout.php - mengakhiri session (FR-04).
 * Hanya menerima POST dengan token CSRF agar logout tidak bisa dipicu
 * dari situs lain.
 */
require __DIR__ . '/src/bootstrap.php';

if (!adalahPost()) {
    redirect('index.php');
}

Sesi::verifikasiCsrf();
(new AuthController())->logout();
redirect('login.php');
