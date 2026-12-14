<?php
/**
 * Pembayaran  (Class Diagram: kelas Pembayaran, tabel pembayaran)
 *
 * Atribut : id_pembayaran, id_sewa, tanggal, nominal, keterangan -> properti private
 * Method  : catatPembayaran, getByPeriode, hitungRekap           -> sesuai diagram
 * Kebutuhan SRS: FR-19, FR-21, FR-22, FR-23; BR-04
 */
class Pembayaran extends ModelDasar
{
    private int $idPembayaran = 0;
    private int $idSewa = 0;
    private string $tanggal = '';
    private float $nominal = 0.0;
    private string $keterangan = '';

    // ----------------------------------------------------------------
    // Getter
    // ----------------------------------------------------------------

    public function getIdPembayaran(): int
    {
        return $this->idPembayaran;
    }

    public function getIdSewa(): int
    {
        return $this->idSewa;
    }

    public function getTanggal(): string
    {
        return $this->tanggal;
    }

    public function getNominal(): float
    {
        return $this->nominal;
    }

    public function getKeterangan(): string
    {
        return $this->keterangan;
    }

    // ----------------------------------------------------------------
    // Method pada Class Diagram
    // ----------------------------------------------------------------

    /** Mencatat pembayaran yang diterima Admin (FR-19, BR-04). */
    public function catatPembayaran(array $data): bool
    {
        return $this->jalankan(
            'INSERT INTO pembayaran (id_sewa, tanggal, nominal, keterangan) VALUES (?, ?, ?, ?)',
            [$data['id_sewa'], $data['tanggal'], $data['nominal'], $data['keterangan'] !== '' ? $data['keterangan'] : null]
        ) > 0;
    }

    /** Pembayaran yang diterima pada periode tertentu (FR-22). */
    public function getByPeriode(string $awal, string $akhir): array
    {
        return $this->ambilSemua(
            $this->sqlDasar() . ' WHERE b.tanggal BETWEEN ? AND ? ORDER BY b.tanggal, b.id_pembayaran',
            [$awal, $akhir]
        );
    }

    /** Jumlah uang yang diterima pada periode tertentu (FR-23). */
    public function hitungRekap(string $awal, string $akhir): float
    {
        return (float) $this->ambilNilai(
            'SELECT COALESCE(SUM(nominal), 0) FROM pembayaran WHERE tanggal BETWEEN ? AND ?',
            [$awal, $akhir]
        );
    }

    // ----------------------------------------------------------------
    // Method pendukung
    // ----------------------------------------------------------------

    /** Riwayat pembayaran satu transaksi sewa. */
    public function getBySewa(int $idSewa): array
    {
        return $this->ambilSemua(
            $this->sqlDasar() . ' WHERE b.id_sewa = ? ORDER BY b.tanggal, b.id_pembayaran',
            [$idSewa]
        );
    }

    /** Semua pembayaran milik satu penghuni (FR-21, BR-06). */
    public function getByPenghuni(int $idPenghuni): array
    {
        return $this->ambilSemua(
            $this->sqlDasar() . ' WHERE s.id_penghuni = ? ORDER BY b.tanggal DESC, b.id_pembayaran DESC',
            [$idPenghuni]
        );
    }

    /** Query dasar pembayaran digabung sewa, penghuni, dan kamar. */
    private function sqlDasar(): string
    {
        return 'SELECT b.id_pembayaran, b.id_sewa, b.tanggal, b.nominal, b.keterangan,
                       p.nama AS nama_penghuni, k.nomor AS nomor_kamar
                FROM pembayaran b
                JOIN sewa s     ON s.id_sewa     = b.id_sewa
                JOIN penghuni p ON p.id_penghuni = s.id_penghuni
                JOIN kamar k    ON k.id_kamar    = s.id_kamar';
    }
}
