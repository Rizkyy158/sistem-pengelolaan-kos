<?php
/**
 * PembayaranController  (control pada SD-07 Catat Pembayaran dan SD-10 Lihat Status Pembayaran)
 *
 * Urutan pesan SD-07:
 *   PembayaranUI -> getDaftarTransaksi -> Sewa
 *   PembayaranUI -> simpanPembayaran(data) -> validasi -> Pembayaran.catatPembayaran
 *                -> hitung status Lunas / Belum Lunas -> daftar pembayaran
 * Urutan pesan SD-10:
 *   StatusPembayaranUI -> getStatusPembayaran(idUser) -> Pembayaran.getByPenghuni
 * Kebutuhan SRS: FR-19, FR-20, FR-21; BR-04, BR-05, BR-06
 */
class PembayaranController
{
    private Pembayaran $pembayaran;
    private Sewa $sewa;
    private Penghuni $penghuni;

    public function __construct()
    {
        $this->pembayaran = new Pembayaran();
        $this->sewa       = new Sewa();
        $this->penghuni   = new Penghuni();
    }

    /** Pesan 1 pada SD-07: daftar transaksi sewa beserta status bayarnya. */
    public function getDaftarTransaksi(): array
    {
        return $this->sewa->getDaftarSewa();
    }

    /** Pesan 2 pada SD-07: transaksi terpilih beserta riwayat pembayarannya. */
    public function getRiwayat(int $idSewa): array
    {
        return [
            'sewa'       => $this->sewa->getDetailSewa($idSewa),
            'pembayaran' => $this->pembayaran->getBySewa($idSewa),
        ];
    }

    /** Pesan 3-5 pada SD-07: tombol Simpan pembayaran (FR-19). */
    public function simpanPembayaran(array $input): array
    {
        $data  = bersihkanInput($input, ['id_sewa', 'tanggal', 'nominal', 'keterangan']);
        $galat = $this->validasiData($data);

        if ($galat) {
            return hasil(false, 'Data pembayaran belum valid, periksa isian di bawah.', $galat);
        }

        $this->pembayaran->catatPembayaran($data);

        // Status tidak disimpan, tetapi dihitung dari seluruh pembayaran (FR-20, BR-05).
        $status = $this->sewa->getStatusBayar((int) $data['id_sewa']);

        return hasil(
            true,
            'Pembayaran ' . rupiah($data['nominal']) . ' berhasil dicatat. Status pembayaran: ' . $status . '.',
            [],
            ['id_sewa' => (int) $data['id_sewa']]
        );
    }

    /** Pesan 4 pada SD-07: validasi data pembayaran. */
    public function validasiData(array $data): array
    {
        $validator = (new Validator($data))
            ->wajib('id_sewa', 'Transaksi sewa')
            ->wajib('tanggal', 'Tanggal pembayaran')
            ->tanggal('tanggal', 'Tanggal pembayaran')
            ->wajib('nominal', 'Nominal')
            ->angkaPositif('nominal', 'Nominal')
            ->panjangMaks('keterangan', 'Keterangan', 100);

        $sewaAda = $data['id_sewa'] !== '' && $this->sewa->cariById((int) $data['id_sewa']) !== null;

        return $validator
            ->tolakJika($data['id_sewa'] !== '' && !$sewaAda, 'id_sewa', 'Transaksi sewa tidak ditemukan.')
            ->getGalat();
    }

    /**
     * Pesan 2-3 pada SD-10: pembayaran dan status bayar milik penghuni
     * yang sedang login (NFR-04, BR-06, FR-21).
     */
    public function getStatusPembayaran(int $idUser): array
    {
        $penghuni = $this->penghuni->cariByIdUser($idUser);

        if ($penghuni === null) {
            return ['ada_penghuni' => false, 'sewa' => [], 'pembayaran' => []];
        }

        $idPenghuni = $penghuni->getIdPenghuni();

        return [
            'ada_penghuni' => true,
            'sewa'         => $this->sewa->getSewaByPenghuni($idPenghuni),
            'pembayaran'   => $this->pembayaran->getByPenghuni($idPenghuni),
        ];
    }
}
