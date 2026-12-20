<?php
/**
 * AuthController  (control pada SD-01 Login)
 *
 * Urutan pesan SD-01:
 *   LoginUI -> validasiLogin(username, password) -> User.login -> loginBerhasil(role) / loginGagal()
 * Kebutuhan SRS: FR-01 s.d. FR-04; NFR-03
 */
class AuthController
{
    private User $user;

    public function __construct()
    {
        $this->user = new User();
    }

    /**
     * Pesan 3-6 pada SD-01.
     * Berhasil  -> hasil(true) dengan data['role']      (loginBerhasil)
     * Gagal     -> hasil(false) dengan pesan galat       (loginGagal, FR-02)
     */
    public function validasiLogin(array $input): array
    {
        $data  = bersihkanInput($input, ['username']);
        $galat = (new Validator($data + ['password' => $input['password'] ?? '']))
            ->wajib('username', 'Username')
            ->wajib('password', 'Password')
            ->getGalat();

        if ($galat) {
            return hasil(false, 'Username dan password wajib diisi.', $galat);
        }

        // Password tidak di-trim: spasi bisa menjadi bagian dari password.
        if (!$this->user->login($data['username'], is_string($input['password'] ?? null) ? $input['password'] : '')) {
            return hasil(false, 'Username atau password salah.');
        }

        Sesi::masuk($this->user);
        return hasil(true, '', [], ['role' => $this->user->cekHakAkses()]);
    }

    /** Halaman tujuan setelah login sesuai peran (FR-03). */
    public function halamanTujuan(string $role): string
    {
        return $role === User::ROLE_ADMIN ? 'dashboard.php' : 'halaman_penghuni.php';
    }

    /** Logout (FR-04). */
    public function logout(): void
    {
        $this->user->logout();
    }
}
