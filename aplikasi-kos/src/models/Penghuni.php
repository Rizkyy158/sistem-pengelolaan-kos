<?php
/**
 * Penghuni  (Class Diagram: kelas Penghuni, tabel penghuni)
 *
 * Atribut : id_penghuni, id_user, nama, nik, no_hp, alamat -> properti private
 * Method  : tambahPenghuni, ubahPenghuni, cariPenghuni,
 *           getDaftarPenghuni, hitungJumlahPenghuni         -> sesuai diagram
 * Kebutuhan SRS: FR-09 s.d. FR-12 dan Dashboard (UI-02)
 */
class Penghuni extends ModelDasar
{
    private int $idPenghuni = 0;
    private ?int $idUser = null;
    private string $nama = '';
    private string $nik = '';
    private string $noHp = '';
    private string $alamat = '';

    // ----------------------------------------------------------------
    // Getter
    // ----------------------------------------------------------------

    public function getIdPenghuni(): int
    {
        return $this->idPenghuni;
    }

    public function getIdUser(): ?int
    {
        return $this->idUser;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getNik(): string
    {
        return $this->nik;
    }

    public function getNoHp(): string
    {
        return $this->noHp;
    }

    public function getAlamat(): string
    {
        return $this->alamat;
    }

    // ----------------------------------------------------------------
    // Method pada Class Diagram
    // ----------------------------------------------------------------

    /** Menambah penghuni baru (FR-09). $data['id_user'] boleh null. */
    public function tambahPenghuni(array $data): bool
    {
        return $this->jalankan(
            'INSERT INTO penghuni (id_user, nama, nik, no_hp, alamat) VALUES (?, ?, ?, ?, ?)',
            [$data['id_user'], $data['nama'], $data['nik'], $data['no_hp'], $data['alamat']]
        ) > 0;
    }

    /** Mengubah data penghuni (FR-10). */
    public function ubahPenghuni(array $data): bool
    {
        $this->jalankan(
            'UPDATE penghuni SET id_user = ?, nama = ?, nik = ?, no_hp = ?, alamat = ?
             WHERE id_penghuni = ?',
            [$data['id_user'], $data['nama'], $data['nik'], $data['no_hp'], $data['alamat'], $data['id_penghuni']]
        );
        return true;
    }

    /** Mencari penghuni berdasarkan nama atau nomor HP (FR-11). */
    public function cariPenghuni(string $kataKunci): array
    {
        // Karakter khusus LIKE (% _ \) dicari apa adanya, bukan sebagai wildcard.
        $pola = '%' . addcslashes($kataKunci, '%_\\') . '%';

        return $this->ambilSemua(
            $this->sqlDaftar() . ' WHERE p.nama LIKE ? OR p.no_hp LIKE ? ORDER BY p.nama',
            [$pola, $pola]
        );
    }

    /** Daftar semua penghuni yang tersimpan (FR-12). */
    public function getDaftarPenghuni(): array
    {
        return $this->ambilSemua($this->sqlDaftar() . ' ORDER BY p.nama');
    }

    /** Jumlah penghuni untuk Dashboard (UI-02). */
    public function hitungJumlahPenghuni(): int
    {
        return (int) $this->ambilNilai('SELECT COUNT(*) FROM penghuni');
    }

    // ----------------------------------------------------------------
    // Method pendukung
    // ----------------------------------------------------------------

    public function cariById(int $idPenghuni): ?Penghuni
    {
        $baris = $this->ambilSatu('SELECT * FROM penghuni WHERE id_penghuni = ?', [$idPenghuni]);
        return $baris === null ? null : $this->dariBaris($baris);
    }

    /**
     * Mencari penghuni milik akun yang sedang login.
     * Dipakai agar penghuni hanya melihat data miliknya sendiri (NFR-04, BR-06).
     */
    public function cariByIdUser(int $idUser): ?Penghuni
    {
        $baris = $this->ambilSatu('SELECT * FROM penghuni WHERE id_user = ?', [$idUser]);
        return $baris === null ? null : $this->dariBaris($baris);
    }

    /** Apakah NIK sudah terdaftar pada penghuni lain? */
    public function cekNikSudahAda(string $nik, int $kecualiIdPenghuni = 0): bool
    {
        return (int) $this->ambilNilai(
            'SELECT COUNT(*) FROM penghuni WHERE nik = ? AND id_penghuni <> ?',
            [$nik, $kecualiIdPenghuni]
        ) > 0;
    }

    /** Query dasar daftar penghuni, digabung dengan username akunnya. */
    private function sqlDaftar(): string
    {
        return 'SELECT p.*, u.username
                FROM penghuni p
                LEFT JOIN `user` u ON u.id_user = p.id_user';
    }

    private function dariBaris(array $baris): Penghuni
    {
        $penghuni             = new Penghuni($this->db);
        $penghuni->idPenghuni = (int) $baris['id_penghuni'];
        $penghuni->idUser     = $baris['id_user'] === null ? null : (int) $baris['id_user'];
        $penghuni->nama       = $baris['nama'];
        $penghuni->nik        = $baris['nik'];
        $penghuni->noHp       = $baris['no_hp'];
        $penghuni->alamat     = $baris['alamat'];
        return $penghuni;
    }
}
