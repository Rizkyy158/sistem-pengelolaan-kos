<?php
/**
 * sewa.php  (boundary SewaUI pada SD-05 dan SD-06, UI-04 Transaksi - Transaksi Sewa)
 * Membuat transaksi sewa dan melakukan check-out (FR-13 s.d. FR-18).
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_ADMIN);

$kontrol = new SewaController();

// Satu halaman, dua aksi: simpan transaksi baru atau check-out.
$hasilForm = prosesForm(function (array $input) use ($kontrol) {
    return ($input['aksi'] ?? '') === 'checkout'
        ? $kontrol->checkout((int) ($input['id_sewa'] ?? 0))
        : $kontrol->simpanSewa($input);
}, 'sewa.php');

$isian = $hasilForm !== null ? $_POST : ['mulai' => hariIni()];
$galat = $hasilForm['galat'] ?? [];

$dataForm = $kontrol->getDataForm();

$pilihanPenghuni = [];
foreach ($dataForm['penghuni'] as $penghuni) {
    $pilihanPenghuni[$penghuni['id_penghuni']] = $penghuni['nama'] . ' (' . $penghuni['no_hp'] . ')';
}

$pilihanKamar = [];
foreach ($dataForm['kamar'] as $kamar) {
    $pilihanKamar[$kamar['id_kamar']] = [
        'teks'  => $kamar['nomor'] . ' - ' . $kamar['tipe'],
        'harga' => (int) $kamar['harga'],
    ];
}

tampilkanHeader('Transaksi Sewa', 'sewa');

if ($hasilForm !== null) {
    tampilkanPesan('galat', $hasilForm['pesan']);
}
?>
<section class="kartu">
    <h2>Buat Transaksi Sewa</h2>
<?php if (!$pilihanKamar) : ?>
    <p class="kosong">Tidak ada kamar berstatus Tersedia. Transaksi baru hanya dapat dibuat untuk kamar Tersedia.</p>
<?php elseif (!$pilihanPenghuni) : ?>
    <p class="kosong">Belum ada data penghuni. Tambahkan penghuni terlebih dahulu pada menu Data Penghuni.</p>
<?php else : ?>
    <form method="post" action="sewa.php">
        <?= csrfField() ?>
        <input type="hidden" name="aksi" value="simpan">

        <div class="form-grid">
            <?php bidangPilih('Penghuni', 'id_penghuni', $pilihanPenghuni, (string) ($isian['id_penghuni'] ?? ''), $galat, ['placeholder' => '- Pilih penghuni -', 'atribut' => 'required']); ?>
            <?php bidangPilih('Kamar (hanya yang Tersedia)', 'id_kamar', $pilihanKamar, (string) ($isian['id_kamar'] ?? ''), $galat, ['placeholder' => '- Pilih kamar -', 'atribut' => 'required']); ?>
            <div class="bidang penuh"><div class="info-harga" id="info-harga">Pilih kamar untuk melihat harga sewa.</div></div>
            <?php bidangTeks('Tanggal Mulai', 'mulai', $isian, $galat, ['tipe' => 'date', 'atribut' => 'required']); ?>
            <?php bidangTeks('Tanggal Selesai', 'selesai', $isian, $galat, ['tipe' => 'date', 'atribut' => 'required']); ?>
        </div>

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-utama">Simpan Transaksi</button>
        </div>
    </form>
<?php endif; ?>
</section>

<section class="kartu">
    <h2>Daftar Transaksi Sewa</h2>
    <div class="tabel-bungkus">
        <table>
            <thead>
                <tr>
                    <th>Penghuni</th><th>Kamar</th><th>Masa Sewa</th><th class="angka">Total</th>
                    <th>Status Sewa</th><th>Pembayaran</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
<?php $daftarSewa = $kontrol->getDaftarSewa(); ?>
<?php if (!$daftarSewa) : ?>
                <tr><td colspan="7" class="kosong">Belum ada transaksi sewa.</td></tr>
<?php endif; ?>
<?php foreach ($daftarSewa as $sewa) : ?>
                <tr>
                    <td><strong><?= e($sewa['nama_penghuni']) ?></strong></td>
                    <td><?= e($sewa['nomor_kamar']) ?> <span class="bantuan">(<?= e($sewa['tipe_kamar']) ?>)</span></td>
                    <td><?= e(tanggalIndo($sewa['mulai'])) ?> - <?= e(tanggalIndo($sewa['selesai'])) ?></td>
                    <td class="angka"><?= e(rupiah($sewa['total'])) ?></td>
                    <td><?= badge($sewa['status_sewa']) ?></td>
                    <td><?= badge($sewa['status_bayar']) ?></td>
                    <td>
                        <div class="aksi-baris">
                            <a class="tombol tombol-garis tombol-kecil" href="pembayaran.php?sewa=<?= e($sewa['id_sewa']) ?>">Pembayaran</a>
<?php if ($sewa['status_sewa'] === Sewa::STATUS_AKTIF) : ?>
                            <form method="post" action="sewa.php" data-konfirmasi="Check-out kamar <?= e($sewa['nomor_kamar']) ?> atas nama <?= e($sewa['nama_penghuni']) ?>? Kamar akan kembali Tersedia.">
                                <?= csrfField() ?>
                                <input type="hidden" name="aksi" value="checkout">
                                <input type="hidden" name="id_sewa" value="<?= e($sewa['id_sewa']) ?>">
                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">Check-out</button>
                            </form>
<?php endif; ?>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php tampilkanFooter(); ?>
