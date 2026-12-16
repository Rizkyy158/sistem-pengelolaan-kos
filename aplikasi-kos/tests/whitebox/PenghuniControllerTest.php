<?php
/** White-box: PenghuniController dan model Penghuni (pencarian, akun login). */
class PenghuniControllerTest extends DasarUji
{
    private PenghuniController $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = new PenghuniController();
    }

    private function in(array $u = []): array
    {
        return $u + ['id_penghuni' => '', 'nama' => 'Dewi', 'nik' => '3578016501990001', 'no_hp' => '081200000001',
            'alamat' => 'Jl. A', 'username' => '', 'password' => ''];
    }

    public function testTambahTanpaAkun(): void
    {
        $h = $this->c->simpanPenghuni($this->in());
        $this->assertTrue($h['sukses']);
        $this->assertSame('NULL', $this->sql("SELECT IFNULL(id_user,'NULL') FROM penghuni WHERE nama='Dewi'"));
    }

    public function testTambahDenganAkun(): void
    {
        $h = $this->c->simpanPenghuni($this->in(['username' => 'dewi.l', 'password' => 'rahasia1']));
        $this->assertTrue($h['sukses'], $h['pesan']);
        $this->assertSame('Penghuni', $this->sql("SELECT role FROM user WHERE username='dewi.l'"));
    }

    public function testValidasiAkunSemuaCabang(): void
    {
        $g = fn(array $u) => $this->c->simpanPenghuni($this->in($u))['galat'];
        $this->assertArrayHasKey('password', $g(['username' => 'dewi.l']), 'username tanpa password');
        $this->assertArrayHasKey('username', $g(['password' => 'rahasia1']), 'password tanpa username');
        $this->assertArrayHasKey('username', $g(['username' => 'abc', 'password' => 'rahasia1']));
        $this->assertArrayHasKey('username', $g(['username' => 'admin', 'password' => 'rahasia1']), 'sudah dipakai');
        $this->assertArrayHasKey('password', $g(['username' => 'dewi.l', 'password' => '12345']), 'password pendek');
    }

    public function testValidasiDataPokok(): void
    {
        $g = fn(array $u) => $this->c->simpanPenghuni($this->in($u))['galat'];
        $this->assertArrayHasKey('nama', $g(['nama' => '']));
        $this->assertArrayHasKey('nama', $g(['nama' => str_repeat('n', 101)]));
        $this->assertArrayHasKey('nik', $g(['nik' => '123']));
        $this->assertArrayHasKey('nik', $g(['nik' => '3174012501040001']), 'NIK ganda');
        $this->assertArrayHasKey('no_hp', $g(['no_hp' => '0812']));
        $this->assertArrayHasKey('alamat', $g(['alamat' => str_repeat('a', 256)]));
    }

    public function testUbahIdTidakAda(): void
    {
        $this->assertSame('Data penghuni tidak ditemukan.', $this->c->simpanPenghuni($this->in(['id_penghuni' => '999']))['pesan']);
    }

    public function testUbahPenghuniTanpaAkunDanDenganAkun(): void
    {
        // penghuni 3 (Rizky) tanpa akun: tetap tanpa akun
        $h = $this->c->simpanPenghuni($this->in(['id_penghuni' => '3', 'nik' => '3201031207020003']));
        $this->assertTrue($h['sukses'], $h['pesan']);
        $this->assertSame('NULL', $this->sql("SELECT IFNULL(id_user,'NULL') FROM penghuni WHERE id_penghuni=3"));
        // penghuni 3 dibuatkan akun saat diubah
        $h = $this->c->simpanPenghuni($this->in(['id_penghuni' => '3', 'nik' => '3201031207020003', 'username' => 'rizky.k', 'password' => 'rahasia1']));
        $this->assertTrue($h['sukses'], $h['pesan']);
        $this->assertNotSame('NULL', $this->sql("SELECT IFNULL(id_user,'NULL') FROM penghuni WHERE id_penghuni=3"));
    }

    public function testUbahPenghuniBerakunTanpaDanDenganPasswordBaru(): void
    {
        $dasar = ['id_penghuni' => '1', 'nik' => '3174012501040001', 'nama' => 'Budi Santoso'];
        $hashLama = $this->sql("SELECT password FROM user WHERE username='budi.santoso'");
        $this->c->simpanPenghuni($this->in($dasar));
        $this->assertSame($hashLama, $this->sql("SELECT password FROM user WHERE username='budi.santoso'"), 'password kosong = tidak berubah');
        $this->c->simpanPenghuni($this->in($dasar + ['password' => 'baruBaru1']));
        $this->assertNotSame($hashLama, $this->sql("SELECT password FROM user WHERE username='budi.santoso'"));
    }

    public function testNikGandaMencegahPembuatanAkun(): void
    {
        $this->sql("INSERT INTO penghuni (nama,nik,no_hp,alamat) VALUES ('X','3578016501990001','081200000001','y')");
        $h = $this->c->simpanPenghuni($this->in(['username' => 'rollback1', 'password' => 'rahasia1']));
        $this->assertFalse($h['sukses']);
        $this->assertSame('0', $this->sql("SELECT COUNT(*) FROM user WHERE username='rollback1'"));
    }

    public function testPencarian(): void
    {
        $nama = fn(array $baris) => array_map(fn($b) => is_array($b) ? $b['nama'] : $b->getNama(), $baris);
        $this->assertSame(['Budi Santoso'], $nama($this->c->cariPenghuni('bud')));
        $this->assertSame(['Siti Rahma'], $nama($this->c->cariPenghuni('0856')));
        $this->assertCount(3, $this->c->cariPenghuni('   '), 'kata kunci kosong -> semua');
        $this->assertSame([], $this->c->cariPenghuni('zzz'));
        $this->assertSame([], $this->c->cariPenghuni('%'), 'wildcard dicari apa adanya');
        $this->assertSame([], $this->c->cariPenghuni('_'));
        $this->assertSame([], $this->c->cariPenghuni("' OR '1'='1"));
        $this->assertCount(3, $this->c->getDaftarPenghuni());
    }

    public function testPencarianKarakterKhususYangAdaDiData(): void
    {
        $this->sql("INSERT INTO penghuni (nama,nik,no_hp,alamat) VALUES ('Diskon 50%','3578016501990009','081200000009','y')");
        $this->assertCount(1, $this->c->cariPenghuni('50%'));
        $this->assertSame([], $this->c->cariPenghuni('\\'), 'backslash dicari apa adanya');
    }

    public function testGetDataForm(): void
    {
        $this->assertSame([], $this->c->getDataForm(999));
        $d = $this->c->getDataForm(1);
        $this->assertTrue($d['punya_akun']);
        $this->assertSame('budi.santoso', $d['username']);
        $d = $this->c->getDataForm(3);
        $this->assertFalse($d['punya_akun']);
        $this->assertSame('', $d['username']);
    }

    public function testModelPenghuni(): void
    {
        $m = new Penghuni();
        $this->assertSame(3, $m->hitungJumlahPenghuni());
        $this->assertNull($m->cariById(999));
        $this->assertNull($m->cariByIdUser(3));
        $this->assertTrue($m->cekNikSudahAda('3174012501040001'));
        $this->assertFalse($m->cekNikSudahAda('3174012501040001', 1));
    }
}
