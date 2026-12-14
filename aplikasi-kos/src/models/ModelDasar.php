<?php
/**
 * ModelDasar
 *
 * Kelas induk semua model. Berisi cara standar menjalankan query PDO
 * (prepared statement) agar setiap model tidak menulis ulang kode yang sama.
 * Semua nilai dari pengguna selalu dikirim sebagai parameter, tidak pernah
 * digabung langsung ke teks SQL (pencegah SQL injection).
 */
abstract class ModelDasar
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::koneksi();
    }

    /** @return array[] semua baris hasil query */
    protected function ambilSemua(string $sql, array $param = []): array
    {
        $perintah = $this->db->prepare($sql);
        $perintah->execute($param);
        return $perintah->fetchAll();
    }

    /** @return array|null satu baris pertama, atau null jika kosong */
    protected function ambilSatu(string $sql, array $param = []): ?array
    {
        $perintah = $this->db->prepare($sql);
        $perintah->execute($param);
        $baris = $perintah->fetch();
        return $baris === false ? null : $baris;
    }

    /** @return mixed nilai kolom pertama dari baris pertama */
    protected function ambilNilai(string $sql, array $param = [])
    {
        $perintah = $this->db->prepare($sql);
        $perintah->execute($param);
        return $perintah->fetchColumn();
    }

    /** Menjalankan INSERT/UPDATE/DELETE, mengembalikan jumlah baris terpengaruh. */
    protected function jalankan(string $sql, array $param = []): int
    {
        $perintah = $this->db->prepare($sql);
        $perintah->execute($param);
        return $perintah->rowCount();
    }

    protected function idTerakhir(): int
    {
        return (int) $this->db->lastInsertId();
    }
}
