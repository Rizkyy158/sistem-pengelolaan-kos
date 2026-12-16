<?php
/** White-box: KamarController (simpanKamar, validasiData, tambah, ubah) dan model Kamar. */
class KamarControllerTest extends DasarUji
{
    private KamarController $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = new KamarController();
    }

    private function in(array $u = []): array
    {
        return $u + ['id_kamar' => '', 'nomor' => 'Z01', 'tipe' => 'Standar', 'harga' => '500000', 'status' => 'Tersedia'];
    }

    public function testTambahBerhasil(): void
    {
        $h = $this->c->simpanKamar($this->in());
        $this->assertTrue($h['sukses']);
        $this->assertSame('4', $this->sql('SELECT COUNT(*) FROM kamar'));
    }

    public function testValidasiGagalTidakMenyimpan(): void
    {
        $h = $this->c->simpanKamar($this->in(['harga' => '0']));
        $this->assertFalse($h['sukses']);
        $this->assertArrayHasKey('harga', $h['galat']);
        $this->assertSame('3', $this->sql('SELECT COUNT(*) FROM kamar'));
    }

    public function testValidasiNomorGandaTambahDanUbah(): void
    {
        $this->assertArrayHasKey('nomor', $this->c->validasiData($this->in(['nomor' => 'A01']), 0));
        $this->assertArrayHasKey('nomor', $this->c->validasiData($this->in(['nomor' => 'A01']), 3), 'milik kamar lain');
        $this->assertSame([], $this->c->validasiData($this->in(['nomor' => 'B01']), 3), 'milik sendiri');
        $this->assertArrayHasKey('nomor', $this->c->validasiData($this->in(['nomor' => '']), 0));
        $this->assertArrayHasKey('status', $this->c->validasiData($this->in(['status' => 'Rusak']), 0));
        $this->assertArrayHasKey('tipe', $this->c->validasiData($this->in(['tipe' => str_repeat('x', 31)]), 0));
    }

    public function testUbahIdTidakAda(): void
    {
        $h = $this->c->simpanKamar($this->in(['id_kamar' => '999']));
        $this->assertSame('Data kamar tidak ditemukan.', $h['pesan']);
    }

    public function testUbahTanpaPerubahanStatus(): void
    {
        $h = $this->c->simpanKamar($this->in(['id_kamar' => '3', 'nomor' => 'B01', 'tipe' => 'AC', 'harga' => '1300000', 'status' => 'Tersedia']));
        $this->assertTrue($h['sukses']);
        $this->assertSame('1300000.00', $this->sql('SELECT harga FROM kamar WHERE id_kamar=3'));
    }

    public function testUbahStatusKamarTersedia(): void
    {
        $h = $this->c->simpanKamar($this->in(['id_kamar' => '3', 'nomor' => 'B01', 'tipe' => 'AC', 'harga' => '1200000', 'status' => 'Perbaikan']));
        $this->assertTrue($h['sukses']);
        $this->assertSame('Perbaikan', $this->sql('SELECT status FROM kamar WHERE id_kamar=3'));
    }

    public function testUbahStatusKamarYangDisewaDitolak(): void
    {
        $h = $this->c->simpanKamar($this->in(['id_kamar' => '1', 'nomor' => 'A01', 'harga' => '800000', 'status' => 'Perbaikan']));
        $this->assertFalse($h['sukses']);
        $this->assertSame('Terisi', $this->sql('SELECT status FROM kamar WHERE id_kamar=1'));
    }

    public function testUbahKamarDisewaTanpaMengubahStatusBoleh(): void
    {
        $h = $this->c->simpanKamar($this->in(['id_kamar' => '1', 'nomor' => 'A01', 'harga' => '850000', 'status' => 'Terisi']));
        $this->assertTrue($h['sukses']);
    }

    public function testModelKamar(): void
    {
        $k = new Kamar();
        $this->assertCount(3, $k->getDaftarKamar());
        $this->assertCount(1, $k->getKamarTersedia());
        $r = $k->getRingkasanKamar();
        $this->assertSame([3, 1, 2], [(int) $r['total'], (int) $r['tersedia'], (int) $r['terisi']]);
        $this->assertNull($k->cariById(999));
        $this->assertTrue($k->cekNomorSudahAda('a01'));
        $this->assertFalse($k->cekNomorSudahAda('A01', 1));
        $this->assertFalse($k->cekNomorSudahAda('ZZZ'));
        $this->assertCount(3, $this->c->getDaftarKamar());
    }

    public function testGetDataForm(): void
    {
        $this->assertEmpty(array_filter($this->c->getDataForm(999) ?? []));
        $this->assertNotEmpty($this->c->getDataForm(1));
    }
}
