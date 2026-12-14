/**
 * script.js
 *
 * Perilaku halaman di sisi browser. Seluruh aturan bisnis tetap dijalankan
 * di server (PHP); berkas ini hanya mempermudah pemakaian.
 */
document.addEventListener('DOMContentLoaded', function () {
    pasangKonfirmasi();
    pasangInfoHargaKamar();
    pasangPilihanLaporan();
    pasangTombolCetak();
});

/** Form dengan atribut data-konfirmasi meminta persetujuan sebelum dikirim. */
function pasangKonfirmasi() {
    document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (peristiwa) {
            if (!window.confirm(form.dataset.konfirmasi)) {
                peristiwa.preventDefault();
            }
        });
    });
}

/** Menampilkan harga sewa dari kamar yang dipilih pada form transaksi (FR-15). */
function pasangInfoHargaKamar() {
    var pilihKamar = document.getElementById('id_kamar');
    var kotakInfo = document.getElementById('info-harga');

    if (!pilihKamar || !kotakInfo) {
        return;
    }

    function perbarui() {
        var terpilih = pilihKamar.options[pilihKamar.selectedIndex];
        var harga = terpilih ? terpilih.dataset.harga : '';

        kotakInfo.textContent = harga
            ? 'Harga sewa: ' + formatRupiah(harga) + ' per bulan. Total dihitung otomatis dari lama sewa.'
            : 'Pilih kamar untuk melihat harga sewa.';
    }

    pilihKamar.addEventListener('change', perbarui);
    perbarui();
}

/** Isian periode hanya muncul untuk Laporan Pembayaran. */
function pasangPilihanLaporan() {
    var pilihJenis = document.getElementById('jenis');
    var blokPeriode = document.getElementById('blok-periode');

    if (!pilihJenis || !blokPeriode) {
        return;
    }

    function perbarui() {
        blokPeriode.classList.toggle('tersembunyi', pilihJenis.value !== 'pembayaran');
    }

    pilihJenis.addEventListener('change', perbarui);
    perbarui();
}

/** Tombol dengan kelas tombol-cetak membuka dialog cetak browser. */
function pasangTombolCetak() {
    document.querySelectorAll('.tombol-cetak').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            window.print();
        });
    });
}

/** "1200000" -> "Rp 1.200.000" */
function formatRupiah(angka) {
    return 'Rp ' + Number(angka).toLocaleString('id-ID');
}
