<?php
/** White-box: PembayaranController, LaporanController dan model Pembayaran. */
class PembayaranLaporanTest extends DasarUji
{
    private function bayar(array $u = []): array
    {
        return (new PembayaranController())->simpanPembayaran($u + ['id_sewa' => '2', 'tanggal' => '2026-12-01', 'nominal' => '100000', 'keterangan' => 'Uji']);
    }

    public function testBayarBerhasilBelumLunas(): void
    {
        $h = $this->bayar();
        $this->assertTrue($h['sukses']);
        $this->assertStringContainsString('Belum Lunas', $h['pesan']);
        $this->assertSame(2, $h['data']['id_sewa']);
    }

    public function testBayarMenjadiLunas(): void
    {
        $this->assertStringContainsString('Status pembayaran: Lunas', $this->bayar(['nominal' => '800000'])['pesan']);
    }

    public function testValidasiSetiapCabang(): void
    {
        $this->assertArrayHasKey('id_sewa', $this->bayar(['id_sewa' => ''])['galat']);
        $this->assertSame('Transaksi sewa tidak ditemukan.', $this->bayar(['id_sewa' => '999'])['galat']['id_sewa']);
        $this->assertArrayHasKey('tanggal', $this->bayar(['tanggal' => ''])['galat']);
        $this->assertArrayHasKey('tanggal', $this->bayar(['tanggal' => '2026-02-30'])['galat']);
        $this->assertArrayHasKey('nominal', $this->bayar(['nominal' => '0'])['galat']);
        $this->assertArrayHasKey('keterangan', $this->bayar(['keterangan' => str_repeat('k', 101)])['galat']);
        $this->assertSame('3', $this->sql('SELECT COUNT(*) FROM pembayaran'), 'tidak ada yang tersimpan');
    }

    public function testRiwayatDanStatusPenghuni(): void
    {
        $c = new PembayaranController();
        $this->assertCount(2, $c->getRiwayat(1)['pembayaran']);
        $this->assertNotNull($c->getRiwayat(1)['sewa']);
        $this->assertCount(2, $c->getDaftarTransaksi());
        $d = $c->getStatusPembayaran(2); // siti
        $this->assertTrue($d['ada_penghuni']);
        $this->assertCount(1, $d['pembayaran']);
        $this->assertFalse($c->getStatusPembayaran(3)['ada_penghuni']);
    }

    public function testModelPembayaran(): void
    {
        $m = new Pembayaran();
        $this->assertCount(3, $m->getByPeriode('2026-01-01', '2026-12-31'));
        $this->assertCount(1, $m->getByPeriode('2026-10-01', '2026-10-01'), 'batas inklusif');
        $this->assertCount(0, $m->getByPeriode('2026-09-02', '2026-09-30'));
    }

    public function testLaporanPenghuni(): void
    {
        $h = (new LaporanController())->getLaporan('penghuni');
        $this->assertTrue($h['sukses']);
        $this->assertCount(2, $h['data']['baris']);
    }

    public function testLaporanPembayaran(): void
    {
        $h = (new LaporanController())->getLaporan('pembayaran', ['awal' => '2026-09-01', 'akhir' => '2026-12-31']);
        $this->assertTrue($h['sukses']);
        $this->assertCount(3, $h['data']['baris']);
        $this->assertNotEmpty($h['data']['rekap']);
    }

    public function testLaporanPembayaranTanggalTidakValid(): void
    {
        $c = new LaporanController();
        $this->assertArrayHasKey('awal', $c->getLaporan('pembayaran', ['awal' => '', 'akhir' => '2026-12-31'])['galat']);
        $this->assertArrayHasKey('akhir', $c->getLaporan('pembayaran', ['awal' => '2026-12-31', 'akhir' => 'x'])['galat']);
        $this->assertArrayHasKey('akhir', $c->getLaporan('pembayaran', ['awal' => '2026-12-31', 'akhir' => '2026-01-01'])['galat']);
        $this->assertTrue($c->getLaporan('pembayaran', ['awal' => '2026-10-01', 'akhir' => '2026-10-01'])['sukses'], 'awal = akhir');
    }

    public function testLaporanJenisTidakValid(): void
    {
        $h = (new LaporanController())->getLaporan('abc');
        $this->assertFalse($h['sukses']);
        $this->assertSame('Jenis laporan tidak valid.', $h['pesan']);
    }
}
