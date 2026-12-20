<?php
/**
 * PenghuniController  (control pada SD-03 Tambah/Ubah dan SD-04 Cari Penghuni)
 *
 * Urutan pesan SD-03:
 *   DataPenghuniUI -> getDaftarPenghuni -> Penghuni
 *   DataPenghuniUI -> simpanPenghuni(data) -> validasi -> Penghuni.tambahPenghuni / ubahPenghuni
 * Urutan pesan SD-04:
 *   DataPenghuniUI -> cariPenghuni(kataKunci) -> Penghuni.cariPenghuni -> hasil / "tidak ditemukan"
 * Kebutuhan SRS: FR-09 s.d. FR-12; NFR-03
 *
 * Akun login Penghuni dibuat oleh Admin (SRS 2.6) lewat dua isian
 * opsional pada form penghuni: username dan password.
 */
class PenghuniController
{
    private const PASSWORD_MIN = 6;

    private Penghuni $penghuni;
    private User $user;

    public function __construct()
    {
        $this->penghuni = new Penghuni();
        $this->user     = new User();
    }

    /** Pesan 1 pada SD-03: daftar penghuni (FR-12). */
    public function getDaftarPenghuni(): array
    {
        return $this->penghuni->getDaftarPenghuni();
    }

    /** Pesan 3-4 pada SD-04: pencarian nama atau nomor HP (FR-11). */
    public function cariPenghuni(string $kataKunci): array
    {
        $kataKunci = trim($kataKunci);

        return $kataKunci === ''
            ? $this->penghuni->getDaftarPenghuni()
            : $this->penghuni->cariPenghuni($kataKunci);
    }

    /** Data penghuni untuk mengisi form ubah; array kosong jika tidak ada. */
    public function getDataForm(int $idPenghuni): array
    {
        $penghuni = $this->penghuni->cariById($idPenghuni);

        if ($penghuni === null) {
            return [];
        }

        $username = $penghuni->getIdUser() === null
            ? null
            : $this->user->getUsernameById($penghuni->getIdUser());

        return [
            'id_penghuni' => $penghuni->getIdPenghuni(),
            'nama'        => $penghuni->getNama(),
            'nik'         => $penghuni->getNik(),
            'no_hp'       => $penghuni->getNoHp(),
            'alamat'      => $penghuni->getAlamat(),
            'username'    => $username ?? '',
            'punya_akun'  => $username !== null,
        ];
    }

    /** Pesan 3 pada SD-03: tombol Simpan. */
    public function simpanPenghuni(array $input): array
    {
        $data        = bersihkanInput($input, ['id_penghuni', 'nama', 'nik', 'no_hp', 'alamat', 'username']);
        $password    = is_string($input['password'] ?? null) ? $input['password'] : '';
        $idPenghuni  = (int) $data['id_penghuni'];
        $lama        = $idPenghuni > 0 ? $this->penghuni->cariById($idPenghuni) : null;

        if ($idPenghuni > 0 && $lama === null) {
            return hasil(false, 'Data penghuni tidak ditemukan.');
        }

        $punyaAkun = $lama !== null && $lama->getIdUser() !== null;
        $galat     = $this->validasiData($data, $password, $idPenghuni, $punyaAkun);

        if ($galat) {
            return hasil(false, 'Data penghuni belum valid, periksa isian di bawah.', $galat);
        }

        Database::transaksi(function () use ($data, $password, $idPenghuni, $lama) {
            $data['id_user'] = $this->siapkanAkun($data['username'], $password, $lama);

            if ($idPenghuni > 0) {
                $this->penghuni->ubahPenghuni($data);
            } else {
                $this->penghuni->tambahPenghuni($data);
            }
        });

        $aksi = $idPenghuni > 0 ? 'diperbarui' : 'ditambahkan';
        return hasil(true, 'Data penghuni ' . $data['nama'] . ' berhasil ' . $aksi . '.');
    }

    /** Pesan 4 pada SD-03: validasi data penghuni. */
    public function validasiData(array $data, string $password, int $idPenghuni, bool $punyaAkun): array
    {
        $validator = (new Validator($data + ['password' => $password]))
            ->wajib('nama', 'Nama')
            ->panjangMaks('nama', 'Nama', 100)
            ->wajib('nik', 'NIK')
            ->digit('nik', 'NIK', 16, 16)
            ->tolakJika(
                $data['nik'] !== '' && $this->penghuni->cekNikSudahAda($data['nik'], $idPenghuni),
                'nik',
                'NIK sudah terdaftar pada penghuni lain.'
            )
            ->wajib('no_hp', 'Nomor HP')
            ->digit('no_hp', 'Nomor HP', 9, 15)
            ->wajib('alamat', 'Alamat')
            ->panjangMaks('alamat', 'Alamat', 255);

        return $this->validasiAkun($validator, $data, $password, $punyaAkun)->getGalat();
    }

    // ----------------------------------------------------------------
    // Pengelolaan akun login penghuni
    // ----------------------------------------------------------------

    /** Aturan isian akun: opsional, tetapi jika diisi harus lengkap dan valid. */
    private function validasiAkun(Validator $validator, array $data, string $password, bool $punyaAkun): Validator
    {
        $buatAkunBaru = !$punyaAkun && ($data['username'] !== '' || $password !== '');

        if ($buatAkunBaru) {
            $validator->wajib('username', 'Username')
                ->username('username', 'Username')
                ->tolakJika(
                    $data['username'] !== '' && $this->user->cekUsernameSudahAda($data['username']),
                    'username',
                    'Username sudah dipakai.'
                )
                ->tolakJika($password === '', 'password', 'Password wajib diisi untuk membuat akun.');
        }

        if ($password !== '') {
            $validator->tolakJika(
                mb_strlen($password) < self::PASSWORD_MIN,
                'password',
                'Password minimal ' . self::PASSWORD_MIN . ' karakter.'
            );
        }

        return $validator;
    }

    /**
     * Membuat akun baru atau memperbarui password akun yang ada.
     * @return int|null id_user yang terhubung ke penghuni (null = belum punya akun)
     */
    private function siapkanAkun(string $username, string $password, ?Penghuni $lama): ?int
    {
        $idUserLama = $lama === null ? null : $lama->getIdUser();

        if ($idUserLama !== null) {
            if ($password !== '') {
                $this->user->ubahPassword($idUserLama, $password);
            }
            return $idUserLama;
        }

        if ($username === '') {
            return null;
        }

        return $this->user->buatAkun($username, $password, User::ROLE_PENGHUNI);
    }
}
