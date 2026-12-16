<?php
/**
 * White-box: User::login (condition coverage), AuthController::validasiLogin,
 * Sesi (CLI), fungsi_umum.
 */
class AuthUserTest extends DasarUji
{
    /** Kondisi: ($baris === null) || !$cocok -> 3 kombinasi yang dapat terjadi. */
    public function testUserLoginKombinasiKondisi(): void
    {
        $u = new User();
        $this->assertTrue($u->login('admin', 'admin123'), 'baris ada, cocok -> (F || F)');
        $this->assertSame('Admin', $u->cekHakAkses());
        $this->assertFalse((new User())->login('admin', 'salah'), 'baris ada, tidak cocok -> (F || T)');
        $this->assertFalse((new User())->login('tidakada', 'apa'), 'baris null -> (T || T)');
    }

    public function testUserLainnya(): void
    {
        $u = new User();
        $this->assertNull($u->getUser('tidakada'));
        $this->assertSame('admin', $u->getUsernameById(3));
        $this->assertNull($u->getUsernameById(999));
        $this->assertTrue($u->cekUsernameSudahAda('admin'));
        $this->assertFalse($u->cekUsernameSudahAda('admin', 3));
        $id = $u->buatAkun('baru.baru', 'rahasia1', 'Penghuni');
        $this->assertTrue($u->ubahPassword($id, 'lain12345'));
        $this->assertTrue($u->login('baru.baru', 'lain12345'));
    }

    public function testValidasiLogin(): void
    {
        $a = new AuthController();
        $h = $a->validasiLogin(['username' => '', 'password' => '']);
        $this->assertFalse($h['sukses']);
        $this->assertArrayHasKey('username', $h['galat']);
        $this->assertFalse($a->validasiLogin(['username' => 'admin', 'password' => ''])['sukses']);
        $this->assertSame('Username atau password salah.', $a->validasiLogin(['username' => 'admin', 'password' => 'x'])['pesan']);
        $this->assertSame('Username atau password salah.', $a->validasiLogin(['username' => 'admin', 'password' => 'admin123 '])['pesan']);
    }

    /** @runInSeparateProcess
     *  @preserveGlobalState disabled */
    public function testValidasiLoginBerhasilDanTujuan(): void
    {
        session_id('wbtest' . uniqid());
        session_start();
        $a = new AuthController();
        $h = $a->validasiLogin(['username' => 'budi.santoso', 'password' => 'penghuni123']);
        $this->assertTrue($h['sukses']);
        $this->assertSame('Penghuni', $h['data']['role']);
        $this->assertSame('halaman_penghuni.php', $a->halamanTujuan('Penghuni'));
        $this->assertSame('dashboard.php', $a->halamanTujuan('Admin'));
        $this->assertTrue(Sesi::sudahLogin());
        $this->assertSame(1, Sesi::idUser());
        $a->logout();
        $this->assertFalse(Sesi::sudahLogin());
    }

    public function testFungsiUmum(): void
    {
        $this->assertSame('&lt;b&gt;', e('<b>'));
        $this->assertSame('Rp 1.200.000', rupiah(1200000));
        $this->assertSame('', e(null));
        $this->assertSame(['a' => 'x', 'b' => ''], bersihkanInput(['a' => ' x '], ['a', 'b']));
    }
}
