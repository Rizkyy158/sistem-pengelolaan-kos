<?php
/**
 * laporan.php  (boundary LaporanUI pada SD-08, UI-05 Laporan)
 * Laporan Penghuni (penghuni dan kamar terisi) dan Laporan Pembayaran
 * per periode beserta rekap (FR-22, FR-23, FR-24).
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_ADMIN);

$kontrol = new LaporanController();

$jenis   = teksInput($_GET['jenis'] ?? '');
$periode = [
    'awal'  => teksInput($_GET['awal'] ?? date('Y-m-01')),
    'akhir' => teksInput($_GET['akhir'] ?? hariIni()),
];

// Laporan hanya dibuat setelah Admin menekan tombol Tampilkan.
$laporan = $jenis !== '' ? $kontrol->getLaporan($jenis, $periode) : null;
$galat   = $laporan['galat'] ?? [];

$pilihanJenis = [
    LaporanController::JENIS_PENGHUNI   => 'Laporan Penghuni',
    LaporanController::JENIS_PEMBAYARAN => 'Laporan Pembayaran',
];

tampilkanHeader('Laporan', 'laporan');
?>
<section class="kartu tidak-dicetak">
    <h2>Pilih Laporan</h2>
    <form method="get" action="laporan.php">
        <div class="form-grid">
            <?php bidangPilih('Jenis Laporan', 'jenis', $pilihanJenis, $jenis, [], ['placeholder' => '- Pilih jenis laporan -', 'atribut' => 'required']); ?>
        </div>
        <div id="blok-periode" class="form-grid <?= $jenis === LaporanController::JENIS_PEMBAYARAN ? '' : 'tersembunyi' ?>" style="margin-top:1rem">
            <?php bidangTeks('Tanggal Awal', 'awal', $periode, $galat, ['tipe' => 'date']); ?>
            <?php bidangTeks('Tanggal Akhir', 'akhir', $periode, $galat, ['tipe' => 'date']); ?>
        </div>
        <div class="aksi-form">
            <button type="submit" class="tombol tombol-utama">Tampilkan</button>
        </div>
    </form>
</section>

<?php if ($laporan !== null && !$laporan['sukses']) : ?>
<?php tampilkanPesan('galat', $laporan['pesan']); ?>
<?php elseif ($laporan !== null) : ?>
<?php $baris = $laporan['data']['baris']; ?>
<section class="kartu">
<?php if ($laporan['data']['jenis'] === LaporanController::JENIS_PENGHUNI) : ?>
    <h2>Laporan Penghuni - Penghuni dan Kamar yang Sedang Terisi</h2>
<?php else : ?>
    <h2>Laporan Pembayaran: <?= e(tanggalIndo($periode['awal'])) ?> s.d. <?= e(tanggalIndo($periode['akhir'])) ?></h2>
<?php endif; ?>

<?php if (!$baris) : ?>
    <p class="kosong">Data tidak ditemukan.</p>
<?php elseif ($laporan['data']['jenis'] === LaporanController::JENIS_PENGHUNI) : ?>
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>No</th><th>Penghuni</th><th>Kamar</th><th>Masa Sewa</th><th>Pembayaran</th></tr></thead>
            <tbody>
<?php foreach ($baris as $urutan => $sewa) : ?>
                <tr>
                    <td><?= $urutan + 1 ?></td>
                    <td><strong><?= e($sewa['nama_penghuni']) ?></strong></td>
                    <td><?= e($sewa['nomor_kamar']) ?> (<?= e($sewa['tipe_kamar']) ?>)</td>
                    <td><?= e(tanggalIndo($sewa['mulai'])) ?> - <?= e(tanggalIndo($sewa['selesai'])) ?></td>
                    <td><?= badge($sewa['status_bayar']) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else : ?>
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>No</th><th>Tanggal</th><th>Penghuni</th><th>Kamar</th><th>Keterangan</th><th class="angka">Nominal</th></tr></thead>
            <tbody>
<?php foreach ($baris as $urutan => $bayar) : ?>
                <tr>
                    <td><?= $urutan + 1 ?></td>
                    <td><?= e(tanggalIndo($bayar['tanggal'])) ?></td>
                    <td><?= e($bayar['nama_penghuni']) ?></td>
                    <td><?= e($bayar['nomor_kamar']) ?></td>
                    <td><?= e($bayar['keterangan'] ?? '-') ?></td>
                    <td class="angka"><?= e(rupiah($bayar['nominal'])) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="5">Total pembayaran diterima</td><td class="angka"><?= e(rupiah($laporan['data']['rekap'])) ?></td></tr>
            </tfoot>
        </table>
    </div>
<?php endif; ?>

<?php if ($baris) : ?>
    <div class="aksi-form tidak-dicetak">
        <button type="button" class="tombol tombol-garis tombol-cetak">Cetak Laporan</button>
    </div>
<?php endif; ?>
</section>
<?php endif; ?>
<?php tampilkanFooter(); ?>
