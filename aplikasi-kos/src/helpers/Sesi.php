<?php
/**
 * Sesi
 *
 * Mengelola session login, hak akses (NFR-05), token CSRF, dan pesan flash.
 * Seluruh akses ke $_SESSION dikumpulkan di kelas ini.
 */
class Sesi
{
    public static function mulai(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    // ----------------------------------------------------------------
    // Login dan hak akses
    // ----------------------------------------------------------------

    /** Menyimpan identitas pengguna setelah login berhasil. */
    public static function masuk(User $user): void
    {
        session_regenerate_id(true); // cegah session fixation
        $_SESSION['id_user']  = $user->getIdUser();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role']     = $user->cekHakAkses();
    }

    /** Menghapus seluruh data session (logout). */
    public static function keluar(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function sudahLogin(): bool
    {
        return isset($_SESSION['id_user']);
    }

    public static function idUser(): int
    {
        return (int) ($_SESSION['id_user'] ?? 0);
    }

    public static function username(): string
    {
        return (string) ($_SESSION['username'] ?? '');
    }

    public static function role(): string
    {
        return (string) ($_SESSION['role'] ?? '');
    }

    /** Halaman hanya untuk pengguna yang sudah login (FR-03). */
    public static function wajibLogin(): void
    {
        if (!self::sudahLogin()) {
            redirect('login.php');
        }
    }

    /** Halaman hanya untuk peran tertentu (NFR-05, BR-06). */
    public static function wajibRole(string $role): void
    {
        self::wajibLogin();

        if (self::role() !== $role) {
            http_response_code(403);
            tampilkanHalamanDilarang();
            exit;
        }
    }

    // ----------------------------------------------------------------
    // Token CSRF untuk setiap form POST
    // ----------------------------------------------------------------

    public static function tokenCsrf(): string
    {
        if (empty($_SESSION['token_csrf'])) {
            $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['token_csrf'];
    }

    public static function verifikasiCsrf(): void
    {
        $dikirim = (string) ($_POST['token_csrf'] ?? '');

        if (!hash_equals(self::tokenCsrf(), $dikirim)) {
            http_response_code(400);
            exit('Permintaan tidak valid (token keamanan salah). Muat ulang halaman lalu coba lagi.');
        }
    }

    // ----------------------------------------------------------------
    // Pesan flash: tampil sekali setelah redirect
    // ----------------------------------------------------------------

    public static function setFlash(string $jenis, string $pesan): void
    {
        $_SESSION['flash'] = ['jenis' => $jenis, 'pesan' => $pesan];
    }

    /** @return array{jenis:string,pesan:string}|null */
    public static function ambilFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
