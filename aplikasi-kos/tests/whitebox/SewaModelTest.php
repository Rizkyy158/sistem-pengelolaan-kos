<?php
/** White-box: Sewa::hitungTotal, tentukanStatusBayar, getStatusBayar, kamarPunyaSewaAktif, checkOut. */
class SewaModelTest extends DasarUji
{
    private Sewa $sewa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sewa = new Sewa();
    }

    /** @dataProvider provTotal */
    public function testHitungTotal(string $mulai, string $selesai, float $harga, float $harapan): void
    {
        $this->assertSame($harapan, $this->sewa->hitungTotal($harga, $mulai, $selesai));
    }

    public static function provTotal(): array
    {
        return [
            'cabang d>0 false: tepat 3 bulan'      => ['2027-01-01', '2027-04-01', 1000.0, 3000.0],
            'cabang d>0 true: 1 bulan + 1 hari'    => ['2027-01-01', '2027-02-02', 1000.0, 2000.0],
            'max(1,..): selisih 0 bulan -> 1'      => ['2027-01-01', '2027-01-01', 1000.0, 1000.0],
            'kurang dari sebulan (hari saja)'      => ['2027-01-01', '2027-01-15', 1000.0, 1000.0],
            'lebih dari setahun (y*12)'            => ['2027-01-01', '2028-03-01', 1000.0, 14000.0],
            'tanggal tidak ada di bulan tujuan'    => ['2027-01-31', '2027-02-28', 1000.0, 1000.0],
        ];
    }

    /** @dataProvider provStatus */
    public function testTentukanStatusBayar(float $total, float $bayar, string $harapan): void
    {
        $this->assertSame($harapan, Sewa::tentukanStatusBayar($total, $bayar));
    }

    public static function provStatus(): array
    {
        return [
            'bayar < total (kondisi false)' => [1000.0, 999.0, Sewa::BELUM_LUNAS],
            'bayar = total (batas, true)'   => [1000.0, 1000.0, Sewa::LUNAS],
            'bayar > total (true)'          => [1000.0, 1001.0, Sewa::LUNAS],
            'belum bayar sama sekali'       => [1000.0, 0.0, Sewa::BELUM_LUNAS],
        ];
    }

    public function testGetStatusBayarDariDatabase(): void
    {
        $this->assertSame(Sewa::LUNAS, $this->sewa->getStatusBayar(1), 'sewa 1: 2.4jt dari 2.4jt');
        $this->assertSame(Sewa::BELUM_LUNAS, $this->sewa->getStatusBayar(2), 'sewa 2: 800rb dari 1.6jt');
        $this->assertSame(Sewa::BELUM_LUNAS, $this->sewa->getStatusBayar(999), 'baris null');
    }

    public function testGetStatusBayarTanpaPembayaranMemakaiCoalesce(): void
    {
        $this->sql('DELETE FROM pembayaran WHERE id_sewa = 2');
        $this->assertSame(Sewa::BELUM_LUNAS, $this->sewa->getStatusBayar(2));
    }

    public function testKamarPunyaSewaAktif(): void
    {
        $this->assertTrue($this->sewa->kamarPunyaSewaAktif(1));
        $this->assertFalse($this->sewa->kamarPunyaSewaAktif(3));
    }

    public function testCheckOut(): void
    {
        $this->assertTrue($this->sewa->checkOut(1));
        $this->assertFalse($this->sewa->checkOut(1), 'sudah Selesai');
        $this->assertFalse($this->sewa->checkOut(999), 'id tidak ada');
    }

    public function testCariByIdDanDetail(): void
    {
        $this->assertNull($this->sewa->cariById(999));
        $this->assertSame(1, $this->sewa->cariById(1)->getIdSewa());
        $this->assertNull($this->sewa->getDetailSewa(999));
        $this->assertNotNull($this->sewa->getDetailSewa(1));
    }

    public function testBuatSewaMemakaiTotalDariData(): void
    {
        $this->assertTrue($this->sewa->buatSewa(['id_penghuni' => 3, 'id_kamar' => 3,
            'mulai' => '2027-01-01', 'selesai' => '2027-02-01', 'total' => 1200000]));
        $this->assertSame('1200000.00', $this->sql('SELECT total FROM sewa ORDER BY id_sewa DESC LIMIT 1'));
    }
}
