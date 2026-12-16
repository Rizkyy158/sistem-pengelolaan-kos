<?php
/** White-box: SewaController (simpanSewa, validasiData, simpanDalamTransaksi, checkout, getDataSewa). */
class SewaControllerTest extends DasarUji
{
    private SewaController $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = new SewaController();
    }

    private function input(array $ubah = []): array
    {
        return $ubah + ['id_penghuni' => '3', 'id_kamar' => '3', 'mulai' => '2027-01-01', 'selesai' => '2027-04-01'];
    }

    // ---- validasiData: tiap kondisi ----
    public function testValidasiSemuaValid(): void
    {
        $this->assertSame([], $this->c->validasiData($this->input()));
    }

    public function testValidasiPenghuniKosongDanTidakAda(): void
    {
        $this->assertArrayHasKey('id_penghuni', $this->c->validasiData($this->input(['id_penghuni' => ''])));
        $this->assertSame('Penghuni tidak ditemukan.', $this->c->validasiData($this->input(['id_penghuni' => '999']))['id_penghuni']);
    }

    public function testValidasiKamarDanTanggal(): void
    {
        $this->assertArrayHasKey('id_kamar', $this->c->validasiData($this->input(['id_kamar' => ''])));
        $this->assertArrayHasKey('mulai', $this->c->validasiData($this->input(['mulai' => ''])));
        $this->assertArrayHasKey('selesai', $this->c->validasiData($this->input(['selesai' => '2027-13-01'])));
    }

    public function testValidasiUrutanTanggal(): void
    {
        $this->assertArrayHasKey('selesai', $this->c->validasiData($this->input(['selesai' => '2027-01-01'])), 'sama');
        $this->assertArrayHasKey('selesai', $this->c->validasiData($this->input(['selesai' => '2026-12-31'])), 'sebelum');
        $g = $this->c->validasiData($this->input(['mulai' => 'rusak', 'selesai' => '2020-01-01']));
        $this->assertArrayNotHasKey('selesai', $g, 'perbandingan dilewati bila tanggal tidak valid');
    }

    // ---- simpanSewa: cabang A, B, C, D ----
    public function testSimpanSewaBerhasil(): void
    {
        $h = $this->c->simpanSewa($this->input());
        $this->assertTrue($h['sukses'], $h['pesan']);
        $this->assertSame('Terisi', $this->sql('SELECT status FROM kamar WHERE id_kamar=3'));
        $this->assertSame('3600000.00', $this->sql('SELECT total FROM sewa ORDER BY id_sewa DESC LIMIT 1'));
    }

    public function testSimpanSewaDitolakValidasi(): void
    {
        $h = $this->c->simpanSewa($this->input(['mulai' => '']));
        $this->assertFalse($h['sukses']);
        $this->assertArrayHasKey('mulai', $h['galat']);
    }

    public function testSimpanSewaKamarTidakAda(): void
    {
        $h = $this->c->simpanSewa($this->input(['id_kamar' => '999']));
        $this->assertSame('Kamar tidak ditemukan.', $h['pesan']);
        $this->assertSame('2', $this->sql('SELECT COUNT(*) FROM sewa'));
    }

    /** @dataProvider provStatusKamar */
    public function testSimpanSewaKamarTidakTersedia(string $idKamar, string $statusAwal): void
    {
        $this->sql("UPDATE kamar SET status='$statusAwal' WHERE id_kamar=$idKamar");
        $h = $this->c->simpanSewa($this->input(['id_kamar' => $idKamar]));
        $this->assertFalse($h['sukses']);
        $this->assertStringContainsString('hanya dapat dibuat untuk kamar Tersedia', $h['pesan']);
        $this->assertSame('2', $this->sql('SELECT COUNT(*) FROM sewa'), 'rollback: tidak ada sewa baru');
    }

    public static function provStatusKamar(): array
    {
        return ['Terisi' => ['1', 'Terisi'], 'Perbaikan' => ['3', 'Perbaikan']];
    }

    public function testSimpanSewaTotalMelebihiBatas(): void
    {
        $this->sql('UPDATE kamar SET harga=999999999 WHERE id_kamar=3');
        $h = $this->c->simpanSewa($this->input(['selesai' => '2037-01-01']));
        $this->assertFalse($h['sukses']);
        $this->assertStringContainsString('Masa sewa terlalu panjang', $h['pesan']);
        $this->assertSame('Tersedia', $this->sql('SELECT status FROM kamar WHERE id_kamar=3'));
    }

    public function testSimpanSewaTotalTepatDiBatasMasihDiterima(): void
    {
        // 9 bulan x 1.111.111.111 = 9.999.999.999 (batas, tidak melebihi)
        $this->sql('UPDATE kamar SET harga=1111111111 WHERE id_kamar=3');
        $h = $this->c->simpanSewa($this->input(['selesai' => '2027-10-01']));
        $this->assertTrue($h['sukses'], $h['pesan']);
    }

    public function testSimpanSewaPelanggaranUniqueBr01(): void
    {
        // Menyimulasikan balapan: status kamar masih Tersedia, tetapi sudah ada sewa Aktif.
        $this->sql("INSERT INTO sewa (id_penghuni,id_kamar,mulai,selesai,total,status_sewa)
                    VALUES (3,3,'2027-01-01','2027-02-01',1200000,'Aktif')");
        $h = $this->c->simpanSewa($this->input());
        $this->assertFalse($h['sukses']);
        $this->assertSame('Kamar tersebut sudah memiliki transaksi sewa aktif.', $h['pesan']);
    }

    // ---- checkout ----
    public function testCheckoutBerhasil(): void
    {
        $h = $this->c->checkout(1);
        $this->assertTrue($h['sukses']);
        $this->assertSame('Selesai', $this->sql('SELECT status_sewa FROM sewa WHERE id_sewa=1'));
        $this->assertSame('Tersedia', $this->sql('SELECT status FROM kamar WHERE id_kamar=1'));
    }

    public function testCheckoutTidakAda(): void
    {
        $this->assertSame('Transaksi sewa tidak ditemukan.', $this->c->checkout(999)['pesan']);
    }

    public function testCheckoutSudahSelesai(): void
    {
        $this->c->checkout(1);
        $h = $this->c->checkout(1);
        $this->assertFalse($h['sukses']);
        $this->assertStringContainsString('sudah check-out', $h['pesan']);
    }

    // ---- getDataSewa ----
    public function testGetDataSewaMilikSendiri(): void
    {
        $d = $this->c->getDataSewa(1); // user budi
        $this->assertTrue($d['ada_penghuni']);
        $this->assertCount(1, $d['sewa']);
    }

    public function testGetDataSewaTanpaPenghuni(): void
    {
        $d = $this->c->getDataSewa(3); // admin tidak punya data penghuni
        $this->assertFalse($d['ada_penghuni']);
        $this->assertSame([], $d['sewa']);
    }

    public function testGetDataFormDanDaftar(): void
    {
        $this->assertArrayHasKey('penghuni', $this->c->getDataForm());
        $this->assertCount(2, $this->c->getDaftarSewa());
    }
}
