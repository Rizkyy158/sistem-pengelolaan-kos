<?php
/**
 * login.php  (boundary LoginUI pada SD-01, UI-01)
 * Form username dan password untuk Admin dan Penghuni (FR-01).
 */
require __DIR__ . '/src/bootstrap.php';

$auth = new AuthController();

if (Sesi::sudahLogin()) {
    redirect($auth->halamanTujuan(Sesi::role()));
}

$hasilForm = prosesForm(
    fn(array $input) => $auth->validasiLogin($input),
    fn(array $hasil) => $auth->halamanTujuan($hasil['data']['role'])   // FR-03
);

$isian = $hasilForm !== null ? $_POST : [];
$galat = $hasilForm['galat'] ?? [];

tampilkanHeaderPolos('Masuk');
?>
<div class="kartu-login">
    <h1><?= e(NAMA_APLIKASI) ?></h1>
    <p class="sub">Pengelolaan data penghuni dan transaksi sewa kos</p>

<?php if ($hasilForm !== null) { tampilkanPesan('galat', $hasilForm['pesan']); } ?>

    <form method="post" action="login.php">
        <?= csrfField() ?>
        <?php bidangTeks('Username', 'username', $isian, $galat, ['atribut' => 'required autofocus autocomplete="username"']); ?>
        <?php bidangTeks('Password', 'password', [], $galat, ['tipe' => 'password', 'atribut' => 'required autocomplete="current-password"']); ?>
        <button type="submit" class="tombol tombol-utama">Masuk</button>
    </form>
</div>
<?php tampilkanFooterPolos(); ?>
