<?php
/**
 * LaporanController  (control pada SD-08 Lihat Laporan)
 *
 * Urutan pesan SD-08:
 *   LaporanUI -> getLaporan(jenis, periode)
 *     Laporan Penghuni   -> Sewa.getKamarTerisi
 *     Laporan Pembayaran -> Pembayaran.getByPeriode + hitungRekap
 * Kebutuhan SRS: FR-22, FR-23, FR-24
 */
class LaporanController
{
    public const JENIS_PENGHUNI   = 'penghuni';
    public const JENIS_PEMBAYARAN = 'pembayaran';

    private Sewa $sewa;
    private Pembayaran $pembayaran;

    public function __construct()
    {
        $this->sewa       = new Sewa();
        $this->pembayaran = new Pembayaran();
    }

    /**
     * Pesan 3-4 pada SD-08.
     *
     * @param array $periode ['awal' => 'Y-m-d', 'akhir' => 'Y-m-d'] (khusus Laporan Pembayaran)
     * @return array hasil() dengan data['baris'] dan data['rekap']
     */
    public function getLaporan(string $jenis, array $periode = []): array
    {
        switch ($jenis) {
            case self::JENIS_PENGHUNI:
                return $this->laporanPenghuni();
            case self::JENIS_PEMBAYARAN:
                return $this->laporanPembayaran($periode);
            default:
                return hasil(false, 'Jenis laporan tidak valid.');
        }
    }

    /** Daftar penghuni dan kamar yang sedang terisi (FR-24). */
    private function laporanPenghuni(): array
    {
        return hasil(true, '', [], [
            'jenis' => self::JENIS_PENGHUNI,
            'baris' => $this->sewa->getKamarTerisi(),
            'rekap' => null,
        ]);
    }

    /** Pembayaran per periode beserta rekap jumlah yang diterima (FR-22, FR-23). */
    private function laporanPembayaran(array $periode): array
    {
        $data  = bersihkanInput($periode, ['awal', 'akhir']);
        $galat = (new Validator($data))
            ->wajib('awal', 'Tanggal awal')
            ->tanggal('awal', 'Tanggal awal')
            ->wajib('akhir', 'Tanggal akhir')
            ->tanggal('akhir', 'Tanggal akhir')
            ->getGalat();

        if (!$galat && $data['akhir'] < $data['awal']) {
            $galat['akhir'] = 'Tanggal akhir tidak boleh sebelum tanggal awal.';
        }

        if ($galat) {
            return hasil(false, 'Periode laporan belum valid.', $galat);
        }

        return hasil(true, '', [], [
            'jenis' => self::JENIS_PEMBAYARAN,
            'baris' => $this->pembayaran->getByPeriode($data['awal'], $data['akhir']),
            'rekap' => $this->pembayaran->hitungRekap($data['awal'], $data['akhir']),
        ]);
    }
}
