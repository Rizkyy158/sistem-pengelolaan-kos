<?php
/**
 * Bootstrap pengujian white-box.
 * Memuat kelas aplikasi seperti src/bootstrap.php, tanpa memulai session HTTP
 * dan tanpa pengendali galat global (agar galat terlihat sebagai kegagalan test).
 */
putenv('KOS_DB_USER=' . (getenv('KOS_DB_USER') ?: 'kos_uji'));
putenv('KOS_DB_PASS=' . (getenv('KOS_DB_PASS') ?: 'uji123'));

date_default_timezone_set('Asia/Jakarta');
$akar = dirname(__DIR__, 2);

require_once $akar . '/config/koneksi.php';
spl_autoload_register(function (string $kelas) use ($akar): void {
    foreach (['models', 'controllers', 'helpers'] as $folder) {
        $berkas = "$akar/src/$folder/$kelas.php";
        if (is_file($berkas)) {
            require_once $berkas;
            return;
        }
    }
});
require_once $akar . '/src/helpers/fungsi_umum.php';
require_once $akar . '/views/layout.php';

// Session untuk pengujian CLI: tanpa cookie
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.cache_limiter', '');
require_once __DIR__ . '/DasarUji.php';
