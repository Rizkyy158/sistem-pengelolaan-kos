<?php
/**
 * Kamar  (Class Diagram: kelas Kamar, tabel kamar)
 *
 * Atribut : id_kamar, nomor, tipe, harga, status   -> properti private
 * Method  : tambahKamar, ubahKamar, ubahStatus,
 *           getDaftarKamar, getRingkasanKamar      -> sesuai diagram
 * Kebutuhan SRS: FR-05 s.d. FR-08 dan Dashboard (UI-02)
 */
class Kamar extends ModelDasar
{
    public const STATUS_TERSEDIA  = 'Tersedia';
    public const STATUS_TERISI    = 'Terisi';
    public const STATUS_PERBAIKAN = 'Perbaikan';
    public const DAFTAR_STATUS    = [self::STATUS_TERSEDIA, self::STATUS_TERISI, self::STATUS_PERBAIKAN];

    private int $idKamar = 0;
    private string $nomor = '';
    private string $tipe = '';
    private float $harga = 0.0;
    private string $status = self::STATUS_TERSEDIA;

    // ----------------------------------------------------------------
    // Getter
    // ----------------------------------------------------------------

    public function getIdKamar(): int
    {
        return $this->idKamar;
    }

    public function getNomor(): string
    {
        return $this->nomor;
    }

    public function getTipe(): string
    {
        return $this->tipe;
    }

    public function getHarga(): float
    {
        return $this->harga;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    // ----------------------------------------------------------------
    // Method pada Class Diagram
    // ----------------------------------------------------------------

    /** Menambah kamar baru (FR-05). */
    public function tambahKamar(array $data): bool
    {
        return $this->jalankan(
            'INSERT INTO kamar (nomor, tipe, harga, status) VALUES (?, ?, ?, ?)',
            [$data['nomor'], $data['tipe'], $data['harga'], $data['status']]
        ) > 0;
    }

    /** Mengubah nomor, tipe, dan harga kamar (FR-06). */
    public function ubahKamar(array $data): bool
    {
        $this->jalankan(
            'UPDATE kamar SET nomor = ?, tipe = ?, harga = ? WHERE id_kamar = ?',
            [$data['nomor'], $data['tipe'], $data['harga'], $data['id_kamar']]
        );
        return true;
    }

    /** Mengubah status kamar (FR-08, FR-16, FR-18). */
    public function ubahStatus(int $idKamar, string $status): bool
    {
        $this->jalankan('UPDATE kamar SET status = ? WHERE id_kamar = ?', [$status, $idKamar]);
        return true;
    }

    /** Daftar semua kamar beserta statusnya (FR-07). */
    public function getDaftarKamar(): array
    {
        return $this->ambilSemua('SELECT * FROM kamar ORDER BY nomor');
    }

    /** Jumlah kamar per status untuk Dashboard (UI-02). */
    public function getRingkasanKamar(): array
    {
        $baris = $this->ambilSatu(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'Tersedia'), 0)  AS tersedia,
                    COALESCE(SUM(status = 'Terisi'), 0)    AS terisi,
                    COALESCE(SUM(status = 'Perbaikan'), 0) AS perbaikan
             FROM kamar"
        );

        return array_map('intval', $baris);
    }

    // ----------------------------------------------------------------
    // Method pendukung
    // ----------------------------------------------------------------

    /** Hanya kamar berstatus Tersedia, untuk form transaksi sewa (BR-02). */
    public function getKamarTersedia(): array
    {
        return $this->ambilSemua(
            'SELECT * FROM kamar WHERE status = ? ORDER BY nomor',
            [self::STATUS_TERSEDIA]
        );
    }

    /**
     * Mencari kamar berdasarkan id. Jika $kunciBaris true, baris dikunci
     * sampai transaksi selesai agar dua Admin tidak menyewakan kamar yang sama.
     */
    public function cariById(int $idKamar, bool $kunciBaris = false): ?Kamar
    {
        $sql = 'SELECT * FROM kamar WHERE id_kamar = ?' . ($kunciBaris ? ' FOR UPDATE' : '');
        $baris = $this->ambilSatu($sql, [$idKamar]);

        return $baris === null ? null : $this->dariBaris($baris);
    }

    /** Apakah nomor kamar sudah dipakai kamar lain? */
    public function cekNomorSudahAda(string $nomor, int $kecualiIdKamar = 0): bool
    {
        return (int) $this->ambilNilai(
            'SELECT COUNT(*) FROM kamar WHERE nomor = ? AND id_kamar <> ?',
            [$nomor, $kecualiIdKamar]
        ) > 0;
    }

    private function dariBaris(array $baris): Kamar
    {
        $kamar          = new Kamar($this->db);
        $kamar->idKamar = (int) $baris['id_kamar'];
        $kamar->nomor   = $baris['nomor'];
        $kamar->tipe    = $baris['tipe'];
        $kamar->harga   = (float) $baris['harga'];
        $kamar->status  = $baris['status'];
        return $kamar;
    }
}
