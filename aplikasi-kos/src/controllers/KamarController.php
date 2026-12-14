<?php
/**
 * KamarController  (control pada SD-02 Kelola Kamar)
 *
 * Urutan pesan SD-02:
 *   DataKamarUI -> getDaftarKamar -> Kamar
 *   DataKamarUI -> simpanKamar(data) -> validasiData -> Kamar.tambahKamar / ubahKamar / ubahStatus
 * Kebutuhan SRS: FR-05 s.d. FR-08
 */
class KamarController
{
    private Kamar $kamar;
    private Sewa $sewa;

    public function __construct()
    {
        $this->kamar = new Kamar();
        $this->sewa  = new Sewa();
    }

    /** Pesan 1 pada SD-02: daftar kamar dan statusnya (FR-07). */
    public function getDaftarKamar(): array
    {
        return $this->kamar->getDaftarKamar();
    }

    /** Data kamar untuk mengisi form ubah; array kosong jika tidak ada. */
    public function getDataForm(int $idKamar): array
    {
        $kamar = $this->kamar->cariById($idKamar);

        if ($kamar === null) {
            return [];
        }

        return [
            'id_kamar' => $kamar->getIdKamar(),
            'nomor'    => $kamar->getNomor(),
            'tipe'     => $kamar->getTipe(),
            'harga'    => (string) (int) $kamar->getHarga(),
            'status'   => $kamar->getStatus(),
        ];
    }

    /**
     * Pesan 3 pada SD-02: tombol Simpan.
     * Menambah kamar baru jika id_kamar kosong, selain itu mengubah kamar.
     */
    public function simpanKamar(array $input): array
    {
        $data     = bersihkanInput($input, ['id_kamar', 'nomor', 'tipe', 'harga', 'status']);
        $idKamar  = (int) $data['id_kamar'];
        $galat    = $this->validasiData($data, $idKamar);

        if ($galat) {
            return hasil(false, 'Data kamar belum valid, periksa isian di bawah.', $galat);
        }

        return $idKamar > 0
            ? $this->ubahDataKamar($idKamar, $data)
            : $this->tambahDataKamar($data);
    }

    /** Pesan 4 pada SD-02: validasi data kamar. */
    public function validasiData(array $data, int $idKamar): array
    {
        return (new Validator($data))
            ->wajib('nomor', 'Nomor kamar')
            ->panjangMaks('nomor', 'Nomor kamar', 10)
            ->tolakJika(
                $data['nomor'] !== '' && $this->kamar->cekNomorSudahAda($data['nomor'], $idKamar),
                'nomor',
                'Nomor kamar sudah dipakai kamar lain.'
            )
            ->wajib('tipe', 'Tipe kamar')
            ->panjangMaks('tipe', 'Tipe kamar', 30)
            ->wajib('harga', 'Harga sewa')
            ->angkaPositif('harga', 'Harga sewa')
            ->wajib('status', 'Status')
            ->pilihan('status', 'Status', Kamar::DAFTAR_STATUS)
            ->getGalat();
    }

    private function tambahDataKamar(array $data): array
    {
        $this->kamar->tambahKamar($data);
        return hasil(true, 'Kamar ' . $data['nomor'] . ' berhasil ditambahkan.');
    }

    private function ubahDataKamar(int $idKamar, array $data): array
    {
        $lama = $this->kamar->cariById($idKamar);

        if ($lama === null) {
            return hasil(false, 'Data kamar tidak ditemukan.');
        }

        $statusBerubah = $lama->getStatus() !== $data['status'];

        // Kamar yang sedang disewa tidak boleh diubah statusnya secara manual.
        // Status baru kembali otomatis melalui check-out (BR-01, BR-07).
        if ($statusBerubah && $this->sewa->kamarPunyaSewaAktif($idKamar)) {
            return hasil(false, 'Status kamar tidak dapat diubah karena masih ada sewa aktif. Lakukan check-out terlebih dahulu.', ['status' => 'Kamar sedang disewa.']);
        }

        Database::transaksi(function () use ($idKamar, $data, $statusBerubah) {
            $this->kamar->ubahKamar($data + ['id_kamar' => $idKamar]);

            if ($statusBerubah) {
                $this->kamar->ubahStatus($idKamar, $data['status']);
            }
        });

        return hasil(true, 'Data kamar ' . $data['nomor'] . ' berhasil diperbarui.');
    }
}
