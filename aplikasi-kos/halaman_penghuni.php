<?php
/**
 * halaman_penghuni.php  (boundary DataSewaUI pada SD-09 dan StatusPembayaranUI pada SD-10, UI-06)
 * Penghuni melihat informasi sewa dan status pembayaran miliknya sendiri
 * (FR-21, NFR-04, BR-06). Identitas diambil dari session, bukan dari URL,
 * sehingga penghuni tidak dapat membuka data penghuni lain.
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_PENGHUNI);

$idUser    = Sesi::idUser();
$dataSewa  = (new SewaController())->getDataSewa($idUser);
$dataBayar = (new PembayaranController())->getStatusPembayaran($idUser);

tampilkanHeader('Informasi Sewa dan Status Pembayaran', 'penghuni');

if (!$dataSewa['ada_penghuni']) {
    tampilkanPesan('galat', 'Akun Anda belum terhubung dengan data penghuni. Silakan hubungi Admin.');
    tampilkanFooter();
    exit;
}
?>
<section class="kartu">
    <h2>Informasi Sewa</h2>
<?php if (!$dataSewa['sewa']) : ?>
    <p class="kosong">Belum ada data sewa.</p>
<?php else : ?>
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>Kamar</th><th>Tipe</th><th>Tanggal Mulai</th><th>Tanggal Selesai</th><th>Status Sewa</th></tr></thead>
            <tbody>
<?php foreach ($dataSewa['sewa'] as $sewa) : ?>
                <tr>
                    <td><strong><?= e($sewa['nomor_kamar']) ?></strong></td>
                    <td><?= e($sewa['tipe_kamar']) ?></td>
                    <td><?= e(tanggalIndo($sewa['mulai'])) ?></td>
                    <td><?= e(tanggalIndo($sewa['selesai'])) ?></td>
                    <td><?= badge($sewa['status_sewa']) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<section class="kartu">
    <h2>Status Pembayaran</h2>
<?php if (!$dataBayar['sewa']) : ?>
    <p class="kosong">Belum ada data pembayaran.</p>
<?php else : ?>
    <div class="tabel-bungkus">
        <table>
            <thead>
                <tr><th>Kamar</th><th class="angka">Total Tagihan</th><th class="angka">Sudah Dibayar</th><th class="angka">Sisa</th><th>Status</th></tr>
            </thead>
            <tbody>
<?php foreach ($dataBayar['sewa'] as $sewa) : ?>
                <tr>
                    <td><strong><?= e($sewa['nomor_kamar']) ?></strong></td>
                    <td class="angka"><?= e(rupiah($sewa['total'])) ?></td>
                    <td class="angka"><?= e(rupiah($sewa['total_bayar'])) ?></td>
                    <td class="angka"><?= e(rupiah($sewa['sisa'])) ?></td>
                    <td><?= badge($sewa['status_bayar']) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<section class="kartu">
    <h2>Riwayat Pembayaran</h2>
<?php if (!$dataBayar['pembayaran']) : ?>
    <p class="kosong">Belum ada data pembayaran.</p>
<?php else : ?>
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>Tanggal</th><th>Kamar</th><th class="angka">Nominal</th><th>Keterangan</th></tr></thead>
            <tbody>
<?php foreach ($dataBayar['pembayaran'] as $bayar) : ?>
                <tr>
                    <td><?= e(tanggalIndo($bayar['tanggal'])) ?></td>
                    <td><?= e($bayar['nomor_kamar']) ?></td>
                    <td class="angka"><?= e(rupiah($bayar['nominal'])) ?></td>
                    <td><?= e($bayar['keterangan'] ?? '-') ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>
<?php tampilkanFooter(); ?>
