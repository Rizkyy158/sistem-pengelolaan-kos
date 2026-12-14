<?php
/**
 * penghuni.php  (boundary DataPenghuniUI pada SD-03 dan SD-04, UI-03 Data Master - Data Penghuni)
 * Daftar, tambah, ubah, dan cari penghuni (FR-09 s.d. FR-12).
 * Admin juga dapat membuat akun login untuk penghuni (SRS 2.6).
 */
require __DIR__ . '/src/bootstrap.php';
Sesi::wajibRole(User::ROLE_ADMIN);

$kontrol   = new PenghuniController();
$hasilForm = prosesForm(fn(array $input) => $kontrol->simpanPenghuni($input), 'penghuni.php');

// Data penghuni yang sedang diubah (kosong jika menambah).
$idForm = (int) ($_POST['id_penghuni'] ?? $_GET['ubah'] ?? 0);
$asal   = $kontrol->getDataForm($idForm);
$isian  = $hasilForm !== null ? $_POST : $asal;
$galat  = $hasilForm['galat'] ?? [];

$sedangUbah = !empty($asal);
$punyaAkun  = $asal['punya_akun'] ?? false;

// Pencarian berdasarkan nama atau nomor HP (SD-04).
$kataKunci   = trim((string) ($_GET['q'] ?? ''));
$daftar      = $kontrol->cariPenghuni($kataKunci);

tampilkanHeader('Data Penghuni', 'penghuni');

if ($hasilForm !== null) {
    tampilkanPesan('galat', $hasilForm['pesan']);
}
?>
<section class="kartu">
    <h2><?= $sedangUbah ? 'Ubah Data Penghuni' : 'Tambah Penghuni' ?></h2>
    <form method="post" action="penghuni.php">
        <?= csrfField() ?>
        <input type="hidden" name="id_penghuni" value="<?= $sedangUbah ? e($asal['id_penghuni']) : '' ?>">

        <div class="form-grid">
            <?php bidangTeks('Nama Lengkap', 'nama', $isian, $galat, ['atribut' => 'required maxlength="100"']); ?>
            <?php bidangTeks('NIK', 'nik', $isian, $galat, ['atribut' => 'required inputmode="numeric" maxlength="16"', 'bantuan' => '16 digit angka']); ?>
            <?php bidangTeks('Nomor HP', 'no_hp', $isian, $galat, ['atribut' => 'required inputmode="numeric" maxlength="15"', 'bantuan' => 'Angka saja, 9-15 digit']); ?>
            <?php bidangTeks('Alamat', 'alamat', $isian, $galat, ['atribut' => 'required maxlength="255"', 'kelas' => 'penuh']); ?>
        </div>

        <h2 style="margin-top:1.4rem">Akun Login Penghuni <?= $punyaAkun ? '' : '(opsional)' ?></h2>
        <div class="form-grid">
<?php if ($punyaAkun) : ?>
            <?php bidangTeks('Username', 'username', $isian, $galat, ['atribut' => 'readonly']); ?>
            <?php bidangTeks('Password Baru', 'password', [], $galat, ['tipe' => 'password', 'atribut' => 'autocomplete="new-password"', 'bantuan' => 'Kosongkan jika password tidak diganti']); ?>
<?php else : ?>
            <?php bidangTeks('Username', 'username', $isian, $galat, ['atribut' => 'maxlength="30" autocomplete="off"', 'bantuan' => 'Kosongkan jika belum perlu akun']); ?>
            <?php bidangTeks('Password', 'password', [], $galat, ['tipe' => 'password', 'atribut' => 'autocomplete="new-password"', 'bantuan' => 'Minimal 6 karakter']); ?>
<?php endif; ?>
        </div>

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-utama">Simpan</button>
<?php if ($sedangUbah) : ?>
            <a class="tombol tombol-garis" href="penghuni.php">Batal</a>
<?php endif; ?>
        </div>
    </form>
</section>

<section class="kartu">
    <h2>Daftar Penghuni</h2>

    <form method="get" action="penghuni.php" class="baris-cari" style="margin-bottom:1rem">
        <div class="bidang">
            <label for="q">Cari berdasarkan nama atau nomor HP</label>
            <input type="text" id="q" name="q" value="<?= e($kataKunci) ?>" placeholder="Contoh: Budi atau 0812">
        </div>
        <button type="submit" class="tombol tombol-utama">Cari</button>
<?php if ($kataKunci !== '') : ?>
        <a class="tombol tombol-garis" href="penghuni.php">Reset</a>
<?php endif; ?>
    </form>

    <div class="tabel-bungkus">
        <table>
            <thead>
                <tr><th>Nama</th><th>NIK</th><th>No. HP</th><th>Alamat</th><th>Akun</th><th>Aksi</th></tr>
            </thead>
            <tbody>
<?php if (!$daftar) : ?>
                <tr><td colspan="6" class="kosong"><?= $kataKunci !== '' ? 'Data tidak ditemukan.' : 'Belum ada data penghuni.' ?></td></tr>
<?php endif; ?>
<?php foreach ($daftar as $penghuni) : ?>
                <tr>
                    <td><strong><?= e($penghuni['nama']) ?></strong></td>
                    <td><?= e($penghuni['nik']) ?></td>
                    <td><?= e($penghuni['no_hp']) ?></td>
                    <td><?= e($penghuni['alamat']) ?></td>
                    <td><?= $penghuni['username'] !== null ? e($penghuni['username']) : '<span class="badge badge-abu">Belum ada</span>' ?></td>
                    <td><a class="tombol tombol-garis tombol-kecil" href="penghuni.php?ubah=<?= e($penghuni['id_penghuni']) ?>">Ubah</a></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php tampilkanFooter(); ?>
