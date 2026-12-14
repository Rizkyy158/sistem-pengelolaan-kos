<?php
/**
 * kamar.php  (boundary DataKamarUI pada SD-02, UI-03 Data Master - Data Kamar)
 * Daftar kamar, tambah kamar, ubah data kamar, dan ubah status (FR-05 s.d. FR-08).
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_ADMIN);

$kontrol   = new KamarController();
$hasilForm = prosesForm(fn(array $input) => $kontrol->simpanKamar($input), 'kamar.php');

// Isi form: input yang gagal divalidasi, atau data kamar yang akan diubah, atau kosong.
$isian = $hasilForm !== null ? $_POST : $kontrol->getDataForm((int) ($_GET['ubah'] ?? 0));
$galat = $hasilForm['galat'] ?? [];

$sedangUbah    = !empty($isian['id_kamar']);
$statusDipilih = $isian['status'] ?? Kamar::STATUS_TERSEDIA;
$pilihanStatus = array_combine(Kamar::DAFTAR_STATUS, Kamar::DAFTAR_STATUS);

tampilkanHeader('Data Kamar', 'kamar');

if ($hasilForm !== null) {
    tampilkanPesan('galat', $hasilForm['pesan']);
}
?>
<section class="kartu">
    <h2><?= $sedangUbah ? 'Ubah Data Kamar' : 'Tambah Kamar' ?></h2>
    <form method="post" action="kamar.php">
        <?= csrfField() ?>
        <input type="hidden" name="id_kamar" value="<?= nilaiLama($isian, 'id_kamar') ?>">

        <div class="form-grid">
            <?php bidangTeks('Nomor Kamar', 'nomor', $isian, $galat, ['atribut' => 'required maxlength="10"']); ?>
            <?php bidangTeks('Tipe Kamar', 'tipe', $isian, $galat, ['atribut' => 'required maxlength="30" list="daftar-tipe"', 'bantuan' => 'Contoh: Standar, AC']); ?>
            <?php bidangTeks('Harga Sewa per Bulan (Rp)', 'harga', $isian, $galat, ['tipe' => 'number', 'atribut' => 'required min="1" step="1"']); ?>
            <?php bidangPilih('Status', 'status', $pilihanStatus, $statusDipilih, $galat, ['atribut' => 'required']); ?>
        </div>
        <datalist id="daftar-tipe"><option value="Standar"><option value="AC"><option value="VIP"></datalist>

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-utama">Simpan</button>
<?php if ($sedangUbah) : ?>
            <a class="tombol tombol-garis" href="kamar.php">Batal</a>
<?php endif; ?>
        </div>
    </form>
</section>

<section class="kartu">
    <h2>Daftar Kamar</h2>
    <div class="tabel-bungkus">
        <table>
            <thead>
                <tr><th>Nomor</th><th>Tipe</th><th class="angka">Harga Sewa</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
<?php foreach ($kontrol->getDaftarKamar() as $kamar) : ?>
                <tr>
                    <td><strong><?= e($kamar['nomor']) ?></strong></td>
                    <td><?= e($kamar['tipe']) ?></td>
                    <td class="angka"><?= e(rupiah($kamar['harga'])) ?></td>
                    <td><?= badge($kamar['status']) ?></td>
                    <td><a class="tombol tombol-garis tombol-kecil" href="kamar.php?ubah=<?= e($kamar['id_kamar']) ?>">Ubah</a></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php tampilkanFooter(); ?>
