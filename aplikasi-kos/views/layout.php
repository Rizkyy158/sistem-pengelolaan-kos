<?php
/**
 * layout.php
 *
 * Kerangka tampilan yang dipakai semua halaman: kepala halaman, menu
 * samping, pesan flash, dan penutup. Menu dibuat dari satu daftar
 * (daftarMenu) sehingga tidak ada HTML menu yang ditulis berulang (DRY).
 */

/**
 * Daftar menu menurut peran. Admin memiliki 4 menu utama sesuai SRS 2.2:
 * Dashboard, Data Master, Transaksi, dan Laporan.
 */
function daftarMenu(string $role): array
{
    if ($role === User::ROLE_PENGHUNI) {
        return [
            ['judul' => 'Informasi Sewa', 'url' => 'halaman_penghuni.php', 'kunci' => 'penghuni'],
        ];
    }

    return [
        ['judul' => 'Dashboard', 'url' => 'dashboard.php', 'kunci' => 'dashboard'],
        ['judul' => 'Data Master', 'anak' => [
            ['judul' => 'Data Kamar', 'url' => 'kamar.php', 'kunci' => 'kamar'],
            ['judul' => 'Data Penghuni', 'url' => 'penghuni.php', 'kunci' => 'penghuni'],
        ]],
        ['judul' => 'Transaksi', 'anak' => [
            ['judul' => 'Transaksi Sewa', 'url' => 'sewa.php', 'kunci' => 'sewa'],
            ['judul' => 'Pembayaran', 'url' => 'pembayaran.php', 'kunci' => 'pembayaran'],
        ]],
        ['judul' => 'Laporan', 'url' => 'laporan.php', 'kunci' => 'laporan'],
    ];
}

/** Satu tautan menu; diberi kelas "aktif" jika halaman sedang dibuka. */
function tampilkanTautanMenu(array $menu, string $menuAktif): void
{
    $kelas = $menu['kunci'] === $menuAktif ? 'aktif' : '';
    echo '<a class="' . $kelas . '" href="' . e($menu['url']) . '">' . e($menu['judul']) . '</a>';
}

/** Awal dokumen HTML (dipakai oleh dua jenis kepala halaman di bawah). */
function mulaiDokumen(string $judul, string $kelasBody): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - <?= e(NAMA_APLIKASI) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= e($kelasBody) ?>">
<?php
}

/** Kepala halaman tanpa menu (halaman login dan halaman galat). */
function tampilkanHeaderPolos(string $judul): void
{
    mulaiDokumen($judul, 'halaman-polos');
    echo '<main class="polos">';
}

/** Kepala halaman lengkap dengan menu samping untuk pengguna yang login. */
function tampilkanHeader(string $judul, string $menuAktif): void
{
    mulaiDokumen($judul, 'halaman-aplikasi');
    ?>
<div class="aplikasi">
    <aside class="sidebar">
        <div class="merek"><?= e(NAMA_APLIKASI) ?></div>
        <nav class="menu" aria-label="Menu utama">
<?php foreach (daftarMenu(Sesi::role()) as $menu) : ?>
<?php if (isset($menu['anak'])) : ?>
            <div class="grup-menu">
                <span class="judul-grup"><?= e($menu['judul']) ?></span>
<?php foreach ($menu['anak'] as $anak) { tampilkanTautanMenu($anak, $menuAktif); } ?>
            </div>
<?php else : ?>
            <div class="grup-menu"><?php tampilkanTautanMenu($menu, $menuAktif); ?></div>
<?php endif; ?>
<?php endforeach; ?>
        </nav>
        <div class="pengguna">
            <div class="nama-pengguna"><?= e(Sesi::username()) ?><span><?= e(Sesi::role()) ?></span></div>
            <form method="post" action="logout.php">
                <?= csrfField() ?>
                <button type="submit" class="tombol tombol-garis tombol-kecil">Keluar</button>
            </form>
        </div>
    </aside>
    <main class="konten">
        <header class="judul-halaman"><h1><?= e($judul) ?></h1></header>
<?php
    $flash = Sesi::ambilFlash();
    if ($flash !== null) {
        tampilkanPesan($flash['jenis'], $flash['pesan']);
    }
}

/** Penutup halaman lengkap. */
function tampilkanFooter(): void
{
    ?>
    </main>
</div>
<script src="assets/script.js"></script>
</body>
</html>
<?php
}

/** Penutup halaman polos. */
function tampilkanFooterPolos(): void
{
    ?>
</main>
<script src="assets/script.js"></script>
</body>
</html>
<?php
}

/** Kotak pesan; $jenis: sukses atau galat. */
function tampilkanPesan(string $jenis, string $pesan): void
{
    if ($pesan === '') {
        return;
    }
    $kelas = $jenis === 'sukses' ? 'pesan-sukses' : 'pesan-galat';
    echo '<div class="pesan ' . $kelas . '" role="alert">' . e($pesan) . '</div>';
}

/** Halaman 403: peran pengguna tidak boleh membuka halaman ini (NFR-05). */
function tampilkanHalamanDilarang(): void
{
    $beranda = Sesi::role() === User::ROLE_ADMIN ? 'dashboard.php' : 'halaman_penghuni.php';

    tampilkanHeaderPolos('Akses Ditolak');
    ?>
    <div class="kartu kartu-tengah">
        <h1>Akses ditolak</h1>
        <p>Akun Anda tidak memiliki hak untuk membuka halaman ini.</p>
        <a class="tombol tombol-utama" href="<?= e($beranda) ?>">Kembali ke halaman saya</a>
    </div>
    <?php
    tampilkanFooterPolos();
}

/** Halaman 500: galat teknis. Detail hanya tampil saat MODE_DEBUG aktif. */
function tampilkanHalamanGalat(string $detail): void
{
    tampilkanHeaderPolos('Terjadi Kesalahan');
    ?>
    <div class="kartu kartu-tengah">
        <h1>Terjadi kesalahan</h1>
        <p>Sistem tidak dapat memproses permintaan. Pastikan MySQL sudah berjalan dan pengaturan pada config/koneksi.php benar.</p>
<?php if ($detail !== '') : ?>
        <pre class="detail-galat"><?= e($detail) ?></pre>
<?php endif; ?>
    </div>
    <?php
    tampilkanFooterPolos();
}

// ---------------------------------------------------------------------
// Pembuat field form (dipakai semua halaman form agar HTML tidak berulang)
// ---------------------------------------------------------------------

/**
 * Field isian satu baris: label + input + pesan galat.
 *
 * @param array $opsi tipe (text/password/number/date), atribut (mis. 'required maxlength="10"'),
 *                    bantuan (teks kecil di bawah field), kelas (mis. 'penuh'), kosongkan (true = nilai tidak diisi ulang)
 */
function bidangTeks(string $label, string $nama, array $isian, array $galat, array $opsi = []): void
{
    $tipe   = $opsi['tipe'] ?? 'text';
    $nilai  = !empty($opsi['kosongkan']) ? '' : nilaiLama($isian, $nama);
    $kelas  = trim('bidang ' . ($opsi['kelas'] ?? '') . (isset($galat[$nama]) ? ' ada-galat' : ''));

    echo '<div class="' . $kelas . '">';
    echo '<label for="' . e($nama) . '">' . e($label) . '</label>';
    echo '<input type="' . e($tipe) . '" id="' . e($nama) . '" name="' . e($nama) . '" value="' . $nilai . '" ' . ($opsi['atribut'] ?? '') . '>';
    if (!empty($opsi['bantuan'])) {
        echo '<span class="bantuan">' . e($opsi['bantuan']) . '</span>';
    }
    echo galatField($galat, $nama);
    echo '</div>';
}

/**
 * Field pilihan (dropdown): label + select + pesan galat.
 *
 * @param array $pilihan ['nilai' => 'Teks tampil'] atau ['nilai' => ['teks' => ..., 'data-harga' => ...]]
 */
function bidangPilih(string $label, string $nama, array $pilihan, string $terpilih, array $galat, array $opsi = []): void
{
    $kelas = trim('bidang ' . ($opsi['kelas'] ?? '') . (isset($galat[$nama]) ? ' ada-galat' : ''));

    echo '<div class="' . $kelas . '">';
    echo '<label for="' . e($nama) . '">' . e($label) . '</label>';
    echo '<select id="' . e($nama) . '" name="' . e($nama) . '" ' . ($opsi['atribut'] ?? '') . '>';

    if (!empty($opsi['placeholder'])) {
        echo '<option value="">' . e($opsi['placeholder']) . '</option>';
    }

    foreach ($pilihan as $nilai => $item) {
        $teks    = is_array($item) ? $item['teks'] : $item;
        $dataAttr = is_array($item) && isset($item['harga']) ? ' data-harga="' . e($item['harga']) . '"' : '';
        $dipilih  = (string) $nilai === $terpilih ? ' selected' : '';
        echo '<option value="' . e($nilai) . '"' . $dataAttr . $dipilih . '>' . e($teks) . '</option>';
    }

    echo '</select>';
    echo galatField($galat, $nama);
    echo '</div>';
}
