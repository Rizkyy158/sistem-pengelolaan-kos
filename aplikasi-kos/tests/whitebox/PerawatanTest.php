<?php
/** White-box Tugas 14: regresi perbaikan MNT-C3 (input array) dan fitur MNT-P1 (tunggakan Dashboard). */
class PerawatanTest extends DasarUji
{
    public function testTeksInputSkalarDanNonSkalar(): void
    {
        $this->assertSame('abc', teksInput('  abc  '));
        $this->assertSame('12', teksInput(12));
        $this->assertSame('', teksInput(['x']), 'array menjadi kosong, bukan "Array"');
        $this->assertSame('', teksInput(null));
        $this->assertSame('', teksInput(new stdClass()));
    }

    public function testEscapeNonSkalar(): void
    {
        $this->assertSame('', e(['x']));
        $this->assertSame('&lt;b&gt;', e('<b>'));
        $this->assertSame('5', e(5));
    }

    public function testBersihkanInputArray(): void
    {
        $this->assertSame(['nama' => '', 'nik' => '123'], bersihkanInput(['nama' => ['x'], 'nik' => ' 123 '], ['nama', 'nik']));
    }

    public function testValidatorArrayDianggapKosong(): void
    {
        $g = (new Validator(['nama' => ['x']]))->wajib('nama', 'Nama')->getGalat();
        $this->assertArrayHasKey('nama', $g);
    }

    public function testKamarArrayDitolakTidakTersimpan(): void
    {
        $sebelum = count((new Kamar())->getDaftarKamar());
        $hasil = (new KamarController())->simpanKamar(['id_kamar' => '', 'nomor' => ['x'], 'tipe' => 'Standar', 'harga' => '800000', 'status' => 'Tersedia']);
        $this->assertFalse($hasil['sukses']);
        $this->assertArrayHasKey('nomor', $hasil['galat']);
        $this->assertSame($sebelum, count((new Kamar())->getDaftarKamar()));
    }

    public function testTunggakanDashboard(): void
    {
        $t = (new Sewa())->getRingkasanTagihan();
        $this->assertSame(1, $t['jumlah_belum_lunas']);
        $this->assertSame(800000.0, $t['total_tunggakan']);
    }

    public function testTunggakanBerubahSetelahPelunasan(): void
    {
        (new Pembayaran())->catatPembayaran(['id_sewa' => 2, 'tanggal' => '2026-12-01', 'nominal' => 800000, 'keterangan' => 'lunas']);
        $t = (new Sewa())->getRingkasanTagihan();
        $this->assertSame(0, $t['jumlah_belum_lunas']);
        $this->assertSame(0.0, $t['total_tunggakan']);
    }

    public function testTunggakanSebagian(): void
    {
        (new Pembayaran())->catatPembayaran(['id_sewa' => 2, 'tanggal' => '2026-12-01', 'nominal' => 300000, 'keterangan' => 'cicil']);
        $t = (new Sewa())->getRingkasanTagihan();
        $this->assertSame(1, $t['jumlah_belum_lunas']);
        $this->assertSame(500000.0, $t['total_tunggakan']);
    }
}
