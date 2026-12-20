<?php
/**
 * Sewa  (Class Diagram: kelas Sewa, tabel sewa)
 *
 * Atribut : id_sewa, id_penghuni, id_kamar, mulai, selesai, total,
 *           status_sewa                                 -> properti private
 * Method  : buatSewa, hitungTotal, checkOut, getStatusBayar,
 *           getSewaByPenghuni, getKamarTerisi           -> sesuai diagram
 * Kebutuhan SRS: FR-13 s.d. FR-18, FR-20, FR-21, FR-24; BR-01 s.d. BR-03, BR-05, BR-07
 */
class Sewa extends ModelDasar
{
    public const STATUS_AKTIF   = 'Aktif';
    public const STATUS_SELESAI = 'Selesai';

    public const LUNAS       = 'Lunas';
    public const BELUM_LUNAS = 'Belum Lunas';

    private int $idSewa = 0;
    private int $idPenghuni = 0;
    private int $idKamar = 0;
    private string $mulai = '';
    private string $selesai = '';
    private float $total = 0.0;
    private string $statusSewa = self::STATUS_AKTIF;

    // ----------------------------------------------------------------
    // Getter
    // ----------------------------------------------------------------

    public function getIdSewa(): int
    {
        return $this->idSewa;
    }

    public function getIdPenghuni(): int
    {
        return $this->idPenghuni;
    }

    public function getIdKamar(): int
    {
        return $this->idKamar;
    }

    public function getMulai(): string
    {
        return $this->mulai;
    }

    public function getSelesai(): string
    {
        return $this->selesai;
    }

    public function getTotal(): float
    {
        return $this->total;
    }

    public function getStatusSewa(): string
    {
        return $this->statusSewa;
    }

    // ----------------------------------------------------------------
    // Method pada Class Diagram
    // ----------------------------------------------------------------

    /** Menyimpan transaksi sewa baru dengan status Aktif (FR-13, FR-14). */
    public function buatSewa(array $data): bool
    {
        return $this->jalankan(
            'INSERT INTO sewa (id_penghuni, id_kamar, mulai, selesai, total, status_sewa)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $data['id_penghuni'],
                $data['id_kamar'],
                $data['mulai'],
                $data['selesai'],
                $data['total'],
                self::STATUS_AKTIF,
            ]
        ) > 0;
    }

    /**
     * Total sewa = harga per bulan x lama sewa dalam bulan.
     * Sisa hari dihitung sebagai satu bulan penuh; minimal satu bulan.
     * Contoh: 1 Sep s.d. 1 Des 2026 = 3 bulan.
     */
    public function hitungTotal(float $hargaPerBulan, string $mulai, string $selesai): float
    {
        $selisih = (new DateTime($mulai))->diff(new DateTime($selesai));
        $bulan   = $selisih->y * 12 + $selisih->m + ($selisih->d > 0 ? 1 : 0);

        return $hargaPerBulan * max(1, $bulan);
    }

    /** Mengakhiri sewa yang masih Aktif (FR-17). false jika bukan sewa Aktif. */
    public function checkOut(int $idSewa): bool
    {
        return $this->jalankan(
            'UPDATE sewa SET status_sewa = ? WHERE id_sewa = ? AND status_sewa = ?',
            [self::STATUS_SELESAI, $idSewa, self::STATUS_AKTIF]
        ) > 0;
    }

    /** Status pembayaran satu sewa: Lunas atau Belum Lunas (FR-20, BR-05). */
    public function getStatusBayar(int $idSewa): string
    {
        $baris = $this->ambilSatu(
            'SELECT s.total,
                    COALESCE((SELECT SUM(b.nominal) FROM pembayaran b WHERE b.id_sewa = s.id_sewa), 0) AS total_bayar
             FROM sewa s WHERE s.id_sewa = ?',
            [$idSewa]
        );

        return $baris === null
            ? self::BELUM_LUNAS
            : self::tentukanStatusBayar((float) $baris['total'], (float) $baris['total_bayar']);
    }

    /** Semua sewa milik satu penghuni (FR-21, BR-06). */
    public function getSewaByPenghuni(int $idPenghuni): array
    {
        return $this->ambilDenganStatusBayar(
            ' WHERE s.id_penghuni = ? ORDER BY s.mulai DESC, s.id_sewa DESC',
            [$idPenghuni]
        );
    }

    /** Penghuni dan kamar yang sedang terisi / sewa Aktif (FR-24). */
    public function getKamarTerisi(): array
    {
        return $this->ambilDenganStatusBayar(
            ' WHERE s.status_sewa = ? ORDER BY k.nomor',
            [self::STATUS_AKTIF]
        );
    }

    // ----------------------------------------------------------------
    // Method pendukung
    // ----------------------------------------------------------------

    /**
     * Aturan tunggal penentu Lunas / Belum Lunas. Dipakai di semua tempat
     * (DRY): lunas jika jumlah dibayar sama dengan atau melebihi total.
     */
    public static function tentukanStatusBayar(float $total, float $totalBayar): string
    {
        return $totalBayar >= $total ? self::LUNAS : self::BELUM_LUNAS;
    }

    /** Apakah kamar ini masih punya sewa Aktif? (BR-01) */
    public function kamarPunyaSewaAktif(int $idKamar): bool
    {
        return (int) $this->ambilNilai(
            'SELECT COUNT(*) FROM sewa WHERE id_kamar = ? AND status_sewa = ?',
            [$idKamar, self::STATUS_AKTIF]
        ) > 0;
    }

    /** Semua transaksi sewa; yang Aktif ditampilkan lebih dulu. */
    public function getDaftarSewa(): array
    {
        return $this->ambilDenganStatusBayar(
            " ORDER BY (s.status_sewa = 'Aktif') DESC, s.mulai DESC, s.id_sewa DESC"
        );
    }

    /**
     * Ringkasan tunggakan untuk Dashboard (FR-25, MNT-P1): jumlah sewa Belum Lunas
     * dan total sisa tagihannya. Memakai aturan status bayar yang sama dengan
     * daftar sewa (DRY), sehingga angkanya selalu konsisten dengan halaman Sewa.
     */
    public function getRingkasanTagihan(): array
    {
        $jumlah = 0;
        $sisa   = 0.0;
        foreach ($this->getDaftarSewa() as $baris) {
            if ($baris['status_bayar'] === self::BELUM_LUNAS) {
                $jumlah++;
                $sisa += $baris['sisa'];
            }
        }
        return ['jumlah_belum_lunas' => $jumlah, 'total_tunggakan' => $sisa];
    }

    /** Satu transaksi lengkap dengan nama, kamar, dan status bayar. */
    public function getDetailSewa(int $idSewa): ?array
    {
        $daftar = $this->ambilDenganStatusBayar(' WHERE s.id_sewa = ?', [$idSewa]);
        return $daftar[0] ?? null;
    }

    /** Objek Sewa berdasarkan id. $kunciBaris true = kunci baris sampai transaksi selesai. */
    public function cariById(int $idSewa, bool $kunciBaris = false): ?Sewa
    {
        $sql   = 'SELECT * FROM sewa WHERE id_sewa = ?' . ($kunciBaris ? ' FOR UPDATE' : '');
        $baris = $this->ambilSatu($sql, [$idSewa]);

        return $baris === null ? null : $this->dariBaris($baris);
    }

    /**
     * Query dasar sewa digabung penghuni, kamar, dan total pembayaran.
     * Status Lunas / Belum Lunas dan sisa tagihan dihitung di satu tempat
     * ini, sehingga semua daftar menampilkan angka yang sama (DRY).
     */
    private function ambilDenganStatusBayar(string $sqlLanjutan, array $param = []): array
    {
        $sql = 'SELECT s.id_sewa, s.id_penghuni, s.id_kamar, s.mulai, s.selesai, s.total, s.status_sewa,
                       p.nama AS nama_penghuni, k.nomor AS nomor_kamar, k.tipe AS tipe_kamar,
                       COALESCE((SELECT SUM(b.nominal) FROM pembayaran b WHERE b.id_sewa = s.id_sewa), 0) AS total_bayar
                FROM sewa s
                JOIN penghuni p ON p.id_penghuni = s.id_penghuni
                JOIN kamar k    ON k.id_kamar    = s.id_kamar';

        $daftar = $this->ambilSemua($sql . $sqlLanjutan, $param);

        foreach ($daftar as &$baris) {
            $baris['status_bayar'] = self::tentukanStatusBayar((float) $baris['total'], (float) $baris['total_bayar']);
            $baris['sisa']         = max(0, (float) $baris['total'] - (float) $baris['total_bayar']);
        }
        unset($baris);

        return $daftar;
    }

    private function dariBaris(array $baris): Sewa
    {
        $sewa             = new Sewa($this->db);
        $sewa->idSewa     = (int) $baris['id_sewa'];
        $sewa->idPenghuni = (int) $baris['id_penghuni'];
        $sewa->idKamar    = (int) $baris['id_kamar'];
        $sewa->mulai      = $baris['mulai'];
        $sewa->selesai    = $baris['selesai'];
        $sewa->total      = (float) $baris['total'];
        $sewa->statusSewa = $baris['status_sewa'];
        return $sewa;
    }
}
