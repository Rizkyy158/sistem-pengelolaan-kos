<?php
/** White-box: Sesi (bagian tanpa exit), DashboardController, getter model. */
class SesiDashboardTest extends DasarUji
{
    /** @runInSeparateProcess
     *  @preserveGlobalState disabled */
    public function testSesiTokenFlashDanPeran(): void
    {
        session_id('wb' . uniqid());
        session_start();
        $this->assertFalse(Sesi::sudahLogin());
        $this->assertSame('', Sesi::role());
        $t1 = Sesi::tokenCsrf();
        $this->assertSame(64, strlen($t1));
        $this->assertSame($t1, Sesi::tokenCsrf(), 'token dipakai ulang dalam satu session');
        $this->assertNull(Sesi::ambilFlash());
        Sesi::setFlash('sukses', 'ok');
        $this->assertSame(['jenis' => 'sukses', 'pesan' => 'ok'], Sesi::ambilFlash());
        $this->assertNull(Sesi::ambilFlash(), 'flash hanya tampil sekali');

        $u = new User();
        $u->login('admin', 'admin123');
        Sesi::masuk($u);
        $this->assertTrue(Sesi::sudahLogin());
        $this->assertSame('Admin', Sesi::role());
        $this->assertSame('admin', Sesi::username());
        Sesi::wajibLogin(); // sudah login: tidak mengalihkan
        Sesi::wajibRole('Admin'); // peran cocok: tidak menolak
        Sesi::keluar();
        $this->assertFalse(Sesi::sudahLogin());
    }

    /** @runInSeparateProcess
     *  @preserveGlobalState disabled */
    public function testVerifikasiCsrfTokenBenar(): void
    {
        session_id('wb' . uniqid());
        session_start();
        $_POST['token_csrf'] = Sesi::tokenCsrf();
        Sesi::verifikasiCsrf();
        $this->assertTrue(true, 'tidak keluar (exit) bila token benar');
    }

    public function testDashboard(): void
    {
        $r = (new DashboardController())->getRingkasan();
        $this->assertSame([3, 1, 2, 0, 3], [$r['total_kamar'], $r['kamar_tersedia'], $r['kamar_terisi'], $r['kamar_perbaikan'], $r['jumlah_penghuni']]);
        $this->assertSame(1, $r['sewa_belum_lunas']);
        $this->assertSame(800000.0, $r['total_tunggakan']);
    }

    public function testGetterModel(): void
    {
        $s = (new Sewa())->cariById(1);
        $this->assertSame([1, 1, '2026-09-01', '2026-12-01', 2400000.0, 'Aktif'],
            [$s->getIdPenghuni(), $s->getIdKamar(), $s->getMulai(), $s->getSelesai(), $s->getTotal(), $s->getStatusSewa()]);
        $k = (new Kamar())->cariById(3);
        $this->assertSame(['B01', 'AC', 1200000.0, 'Tersedia'], [$k->getNomor(), $k->getTipe(), $k->getHarga(), $k->getStatus()]);
        $b = new Pembayaran();
        $b->catatPembayaran(['id_sewa' => 2, 'tanggal' => '2026-12-01', 'nominal' => 5000, 'keterangan' => 'k']);
        $this->assertSame(800000.0 + 5000.0, (float) array_sum(array_map(fn($x) => $x['nominal'], $b->getBySewa(2))));
        $this->assertSame(3200000.0, $b->hitungRekap('2026-01-01', '2026-09-30') + $b->hitungRekap('2026-10-01', '2026-10-31'));
    }
}
