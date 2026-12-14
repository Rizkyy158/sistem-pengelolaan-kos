<?php
/**
 * dashboard.php  (UI-02 Dashboard, hanya Admin)
 * Menampilkan jumlah kamar, kamar tersedia, kamar terisi, dan jumlah penghuni.
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_ADMIN);

$ringkasan = (new DashboardController())->getRingkasan();

tampilkanHeader('Dashboard', 'dashboard');
?>
<div class="statistik">
    <div class="stat">
        <div class="label">Jumlah Kamar</div>
        <div class="angka"><?= e($ringkasan['total_kamar']) ?></div>
        <div class="catatan"><?= e($ringkasan['kamar_perbaikan']) ?> kamar dalam perbaikan</div>
    </div>
    <div class="stat tersedia">
        <div class="label">Kamar Tersedia</div>
        <div class="angka"><?= e($ringkasan['kamar_tersedia']) ?></div>
    </div>
    <div class="stat terisi">
        <div class="label">Kamar Terisi</div>
        <div class="angka"><?= e($ringkasan['kamar_terisi']) ?></div>
    </div>
    <div class="stat penghuni">
        <div class="label">Jumlah Penghuni</div>
        <div class="angka"><?= e($ringkasan['jumlah_penghuni']) ?></div>
    </div>
</div>

<div class="kartu">
    <h2>Pintasan</h2>
    <div class="aksi-baris">
        <a class="tombol tombol-utama" href="sewa.php">Buat Transaksi Sewa</a>
        <a class="tombol tombol-garis" href="pembayaran.php">Catat Pembayaran</a>
        <a class="tombol tombol-garis" href="laporan.php">Lihat Laporan</a>
    </div>
</div>
<?php tampilkanFooter(); ?>
