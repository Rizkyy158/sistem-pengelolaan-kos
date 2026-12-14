<?php
/**
 * User  (Class Diagram: kelas User, tabel `user`)
 *
 * Atribut : id_user, username, password, role      -> properti private
 * Method  : login, logout, cekHakAkses             -> sesuai diagram
 * Tambahan: getUser, buatAkun, ubahPassword, dll.  -> pendukung FR akun
 *           (akun pengguna dibuat oleh Admin, SRS 2.6)
 */
class User extends ModelDasar
{
    public const ROLE_ADMIN    = 'Admin';
    public const ROLE_PENGHUNI = 'Penghuni';

    /** Hash bcrypt tiruan agar waktu proses sama saat username tidak ditemukan. */
    private const HASH_TIRUAN = '$2y$10$hydqBrsj4qUUIC6OgQO2JeJ8ZwVO82NoHDEaXUGdj5Bdn99se6EDy';

    private int $idUser = 0;
    private string $username = '';
    private string $password = '';
    private string $role = '';

    // ----------------------------------------------------------------
    // Getter
    // ----------------------------------------------------------------

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    // ----------------------------------------------------------------
    // Method pada Class Diagram
    // ----------------------------------------------------------------

    /**
     * Memeriksa username dan password (FR-01, FR-02).
     * Jika cocok, atribut objek ini diisi dengan data akun.
     */
    public function login(string $username, string $password): bool
    {
        $baris = $this->getUser($username);

        // password_verify tetap dijalankan walau akun tidak ada,
        // supaya penyerang tidak bisa menebak username dari lama respon.
        $cocok = password_verify($password, $baris['password'] ?? self::HASH_TIRUAN);

        if ($baris === null || !$cocok) {
            return false;
        }

        $this->isiAtribut($baris);
        return true;
    }

    /** Mengakhiri session pengguna (FR-04). */
    public function logout(): void
    {
        Sesi::keluar();
    }

    /** Peran akun ini: Admin atau Penghuni (FR-03, NFR-05). */
    public function cekHakAkses(): string
    {
        return $this->role;
    }

    // ----------------------------------------------------------------
    // Method pendukung
    // ----------------------------------------------------------------

    /** Mengambil satu akun berdasarkan username. */
    public function getUser(string $username): ?array
    {
        return $this->ambilSatu(
            'SELECT id_user, username, password, role FROM `user` WHERE username = ?',
            [$username]
        );
    }

    /** Username akun berdasarkan id; null jika akun tidak ada. */
    public function getUsernameById(int $idUser): ?string
    {
        $username = $this->ambilNilai('SELECT username FROM `user` WHERE id_user = ?', [$idUser]);
        return $username === false ? null : (string) $username;
    }

    /** Membuat akun baru; password disimpan sebagai hash (NFR-03). */
    public function buatAkun(string $username, string $password, string $role): int
    {
        $this->jalankan(
            'INSERT INTO `user` (username, password, role) VALUES (?, ?, ?)',
            [$username, password_hash($password, PASSWORD_DEFAULT), $role]
        );
        return $this->idTerakhir();
    }

    /** Mengganti password akun (disimpan sebagai hash). */
    public function ubahPassword(int $idUser, string $passwordBaru): bool
    {
        return $this->jalankan(
            'UPDATE `user` SET password = ? WHERE id_user = ?',
            [password_hash($passwordBaru, PASSWORD_DEFAULT), $idUser]
        ) > 0;
    }

    /** Apakah username sudah dipakai akun lain? */
    public function cekUsernameSudahAda(string $username, int $kecualiIdUser = 0): bool
    {
        return (int) $this->ambilNilai(
            'SELECT COUNT(*) FROM `user` WHERE username = ? AND id_user <> ?',
            [$username, $kecualiIdUser]
        ) > 0;
    }

    private function isiAtribut(array $baris): void
    {
        $this->idUser   = (int) $baris['id_user'];
        $this->username = $baris['username'];
        $this->password = $baris['password'];
        $this->role     = $baris['role'];
    }
}
