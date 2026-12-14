<?php
/**
 * pembayaran.php  (boundary PembayaranUI pada SD-07, UI-04 Transaksi - Pembayaran)
 * Admin memilih transaksi sewa lalu mencatat pembayaran yang diterima (FR-19, FR-20).
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_ADMIN);

$kontrol = new PembayaranController();

$hasilForm = prosesForm(
    fn(array $input) => $kontrol->simpanPembayaran($input),
    fn(array $hasil) => 'pembayaran.php?sewa=' . $hasil['data']['id_sewa']
);

// Transaksi yang dipilih: dari tautan (?sewa=ID) atau dari form yang gagal disimpan.
$idSewa   = (int) ($_POST['id_sewa'] ?? $_GET['sewa'] ?? 0);
$riwayat  = $idSewa > 0 ? $kontrol->getRiwayat($idSewa) : ['sewa' => null, 'pembayaran' => []];
$terpilih = $riwayat['sewa'];

$isian = $hasilForm !== null
    ? $_POST
    : ['tanggal' => hariIni(), 'nominal' => $terpilih && $terpilih['sisa'] > 0 ? (string) (int) $terpilih['sisa'] : ''];
$galat = $hasilForm['galat'] ?? [];

tampilkanHeader('Pembayaran', 'pembayaran');

if ($hasilForm !== null) {
    tampilkanPesan('galat', $hasilForm['pesan']);
}
?>
<section class="kartu">
    <h2>1. Pilih Transaksi Sewa</h2>
    <div class="tabel-bungkus">
        <table>
            <thead>
                <tr><th>Penghuni</th><th>Kamar</th><th class="angka">Total</th><th class="angka">Dibayar</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
<?php $daftarTransaksi = $kontrol->getDaftarTransaksi(); ?>
<?php if (!$daftarTransaksi) : ?>
                <tr><td colspan="6" class="kosong">Belum ada transaksi sewa.</td></tr>
<?php endif; ?>
<?php foreach ($daftarTransaksi as $sewa) : ?>
                <tr class="<?= (int) $sewa['id_sewa'] === $idSewa ? 'terpilih' : '' ?>">
                    <td><strong><?= e($sewa['nama_penghuni']) ?></strong></td>
                    <td><?= e($sewa['nomor_kamar']) ?></td>
                    <td class="angka"><?= e(rupiah($sewa['total'])) ?></td>
                    <td class="angka"><?= e(rupiah($sewa['total_bayar'])) ?></td>
                    <td><?= badge($sewa['status_bayar']) ?></td>
                    <td><a class="tombol tombol-garis tombol-kecil" href="pembayaran.php?sewa=<?= e($sewa['id_sewa']) ?>">Catat Pembayaran</a></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($terpilih !== null) : ?>
<section class="kartu">
    <h2>2. Catat Pembayaran</h2>
    <dl class="ringkasan">
        <div><dt>Penghuni</dt><dd><?= e($terpilih['nama_penghuni']) ?></dd></div>
        <div><dt>Kamar</dt><dd><?= e($terpilih['nomor_kamar']) ?> (<?= e($terpilih['tipe_kamar']) ?>)</dd></div>
        <div><dt>Total Tagihan</dt><dd><?= e(rupiah($terpilih['total'])) ?></dd></div>
        <div><dt>Sudah Dibayar</dt><dd><?= e(rupiah($terpilih['total_bayar'])) ?></dd></div>
        <div><dt>Sisa</dt><dd><?= e(rupiah($terpilih['sisa'])) ?></dd></div>
        <div><dt>Status</dt><dd><?= badge($terpilih['status_bayar']) ?></dd></div>
    </dl>

    <form method="post" action="pembayaran.php">
        <?= csrfField() ?>
        <input type="hidden" name="id_sewa" value="<?= e($terpilih['id_sewa']) ?>">

        <div class="form-grid">
            <?php bidangTeks('Tanggal Pembayaran', 'tanggal', $isian, $galat, ['tipe' => 'date', 'atribut' => 'required']); ?>
            <?php bidangTeks('Nominal (Rp)', 'nominal', $isian, $galat, ['tipe' => 'number', 'atribut' => 'required min="1" step="1"']); ?>
            <?php bidangTeks('Keterangan', 'keterangan', $isian, $galat, ['atribut' => 'maxlength="100"', 'bantuan' => 'Contoh: Cicilan 1, Bulan 1']); ?>
        </div>
        <?= galatField($galat, 'id_sewa') ?>

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-utama">Simpan Pembayaran</button>
        </div>
    </form>
</section>

<section class="kartu">
    <h2>Riwayat Pembayaran</h2>
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>Tanggal</th><th class="angka">Nominal</th><th>Keterangan</th></tr></thead>
            <tbody>
<?php if (!$riwayat['pembayaran']) : ?>
                <tr><td colspan="3" class="kosong">Belum ada pembayaran untuk transaksi ini.</td></tr>
<?php endif; ?>
<?php foreach ($riwayat['pembayaran'] as $bayar) : ?>
                <tr>
                    <td><?= e(tanggalIndo($bayar['tanggal'])) ?></td>
                    <td class="angka"><?= e(rupiah($bayar['nominal'])) ?></td>
                    <td><?= e($bayar['keterangan'] ?? '-') ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php tampilkanFooter(); ?>
