<?php
/**
 * SewaController  (control pada SD-05 Buat Transaksi, SD-06 Check-out, SD-09 Lihat Data Sewa)
 *
 * Urutan pesan SD-05:
 *   SewaUI -> getDataForm (Penghuni + Kamar Tersedia, harga ikut terambil)
 *   SewaUI -> simpanSewa(data) -> validasi data dan status kamar
 *          -> Sewa.buatSewa -> Kamar.ubahStatus(Terisi) -> daftar transaksi
 * Urutan pesan SD-06:
 *   SewaUI -> checkout(idSewa) -> Sewa.checkOut -> Kamar.ubahStatus(Tersedia)
 * Urutan pesan SD-09:
 *   DataSewaUI -> getDataSewa(idUser) -> Sewa.getSewaByPenghuni
 * Kebutuhan SRS: FR-13 s.d. FR-18, FR-21; BR-01 s.d. BR-03, BR-06, BR-07
 */
class SewaController
{
    /** Batas kolom sewa.total DECIMAL(12,2). */
    private const TOTAL_MAKSIMUM = 9999999999;

    private Sewa $sewa;
    private Kamar $kamar;
    private Penghuni $penghuni;

    public function __construct()
    {
        $this->sewa     = new Sewa();
        $this->kamar    = new Kamar();
        $this->penghuni = new Penghuni();
    }

    /** Pesan 1-2 pada SD-05: pilihan penghuni dan kamar Tersedia beserta harganya (FR-15). */
    public function getDataForm(): array
    {
        return [
            'penghuni' => $this->penghuni->getDaftarPenghuni(),
            'kamar'    => $this->kamar->getKamarTersedia(),
        ];
    }

    /** Daftar semua transaksi sewa untuk halaman Transaksi Sewa. */
    public function getDaftarSewa(): array
    {
        return $this->sewa->getDaftarSewa();
    }

    /** Pesan 3-5 pada SD-05: tombol Simpan transaksi sewa. */
    public function simpanSewa(array $input): array
    {
        $data  = bersihkanInput($input, ['id_penghuni', 'id_kamar', 'mulai', 'selesai']);
        $galat = $this->validasiData($data);

        if ($galat) {
            return hasil(false, 'Data transaksi belum valid, periksa isian di bawah.', $galat);
        }

        try {
            $nomorKamar = Database::transaksi(fn() => $this->simpanDalamTransaksi($data));
        } catch (AturanBisnisException $pelanggaran) {
            return hasil(false, $pelanggaran->getMessage(), ['id_kamar' => $pelanggaran->getMessage()]);
        } catch (PDOException $galatDb) {
            // Kode 23000 = pelanggaran unique: kamar sudah punya sewa Aktif (BR-01).
            if ($galatDb->getCode() === '23000') {
                return hasil(false, 'Kamar tersebut sudah memiliki transaksi sewa aktif.');
            }
            throw $galatDb;
        }

        return hasil(true, "Transaksi sewa kamar $nomorKamar berhasil disimpan. Status kamar menjadi Terisi.");
    }

    /** Pesan 4 pada SD-05: validasi data transaksi (BR-03). */
    public function validasiData(array $data): array
    {
        $validator = (new Validator($data))
            ->wajib('id_penghuni', 'Penghuni')
            ->tolakJika(
                $data['id_penghuni'] !== '' && $this->penghuni->cariById((int) $data['id_penghuni']) === null,
                'id_penghuni',
                'Penghuni tidak ditemukan.'
            )
            ->wajib('id_kamar', 'Kamar')
            ->wajib('mulai', 'Tanggal mulai')
            ->tanggal('mulai', 'Tanggal mulai')
            ->wajib('selesai', 'Tanggal selesai')
            ->tanggal('selesai', 'Tanggal selesai');

        // Perbandingan tanggal hanya bermakna jika kedua tanggal sudah valid.
        $galat        = $validator->getGalat();
        $tanggalValid = !isset($galat['mulai']) && !isset($galat['selesai']);

        return $validator
            ->tolakJika(
                $tanggalValid && $data['selesai'] <= $data['mulai'],
                'selesai',
                'Tanggal selesai harus setelah tanggal mulai.'
            )
            ->getGalat();
    }

    /**
     * Pesan 5 pada SD-05, dijalankan dalam satu transaksi database agar
     * sewa dan status kamar selalu berubah bersamaan.
     *
     * @return string nomor kamar yang disewa
     */
    private function simpanDalamTransaksi(array $data): string
    {
        // Baris kamar dikunci supaya dua permintaan bersamaan tidak
        // menyewakan kamar yang sama.
        $kamar = $this->kamar->cariById((int) $data['id_kamar'], true);

        if ($kamar === null) {
            throw new AturanBisnisException('Kamar tidak ditemukan.');
        }

        if ($kamar->getStatus() !== Kamar::STATUS_TERSEDIA) {
            throw new AturanBisnisException(
                'Kamar ' . $kamar->getNomor() . ' berstatus ' . $kamar->getStatus()
                . '. Transaksi baru hanya dapat dibuat untuk kamar Tersedia.'
            );
        }

        $total = $this->sewa->hitungTotal($kamar->getHarga(), $data['mulai'], $data['selesai']);

        // Kolom sewa.total DECIMAL(12,2): lewat batas ini database melempar galat.
        if ($total > self::TOTAL_MAKSIMUM) {
            throw new AturanBisnisException(
                'Masa sewa terlalu panjang: total melebihi batas yang dapat dicatat (Rp 9.999.999.999).'
            );
        }

        $this->sewa->buatSewa($data + ['total' => $total]);
        $this->kamar->ubahStatus($kamar->getIdKamar(), Kamar::STATUS_TERISI); // FR-16

        return $kamar->getNomor();
    }

    /** Pesan 3-5 pada SD-06: tombol Check-out (FR-17, FR-18, BR-07). */
    public function checkout(int $idSewa): array
    {
        try {
            $idKamar = Database::transaksi(fn() => $this->checkoutDalamTransaksi($idSewa));
        } catch (AturanBisnisException $pelanggaran) {
            return hasil(false, $pelanggaran->getMessage());
        }

        $nomorKamar = $this->kamar->cariById($idKamar)->getNomor();
        return hasil(true, "Check-out berhasil. Kamar $nomorKamar kembali berstatus Tersedia.");
    }

    /** @return int id kamar yang dikosongkan */
    private function checkoutDalamTransaksi(int $idSewa): int
    {
        $sewa = $this->sewa->cariById($idSewa, true);

        if ($sewa === null) {
            throw new AturanBisnisException('Transaksi sewa tidak ditemukan.');
        }

        if ($sewa->getStatusSewa() !== Sewa::STATUS_AKTIF) {
            throw new AturanBisnisException('Transaksi sewa ini sudah selesai (sudah check-out).');
        }

        $this->sewa->checkOut($idSewa);
        $this->kamar->ubahStatus($sewa->getIdKamar(), Kamar::STATUS_TERSEDIA);

        return $sewa->getIdKamar();
    }

    /**
     * Pesan 2-3 pada SD-09: data sewa milik penghuni yang sedang login.
     * Identitas diambil dari session (idUser), bukan dari input pengguna,
     * sehingga penghuni tidak bisa melihat data penghuni lain (NFR-04, BR-06).
     */
    public function getDataSewa(int $idUser): array
    {
        $penghuni = $this->penghuni->cariByIdUser($idUser);

        if ($penghuni === null) {
            return ['ada_penghuni' => false, 'sewa' => []];
        }

        return [
            'ada_penghuni' => true,
            'sewa'         => $this->sewa->getSewaByPenghuni($penghuni->getIdPenghuni()),
        ];
    }
}
