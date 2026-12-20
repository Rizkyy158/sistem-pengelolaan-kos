<?php
/**
 * fungsi_umum.php
 *
 * Fungsi kecil yang dipakai di banyak halaman. Dikumpulkan di sini agar
 * tidak ditulis ulang (prinsip DRY). Setiap fungsi hanya mengerjakan
 * satu tugas.
 */

// ---------------------------------------------------------------------
// Keluaran aman dan format tampilan
// ---------------------------------------------------------------------

/** Mengamankan teks sebelum dicetak ke HTML (pencegah XSS). */
function e($teks): string
{
    // Nilai non-skalar (mis. array dari "q[]=x") dianggap kosong, bukan teks "Array".
    return htmlspecialchars(is_scalar($teks) ? (string) $teks : '', ENT_QUOTES, 'UTF-8');
}

/**
 * Mengubah nilai input apa pun menjadi string yang aman.
 * Array/objek (mis. dari "nama[]=x") menjadi string kosong sehingga
 * ditolak oleh validasi "wajib", tidak tersimpan sebagai teks "Array". (MNT-C3)
 */
function teksInput($nilai): string
{
    return is_scalar($nilai) ? trim((string) $nilai) : '';
}

/** 1200000 -> "Rp 1.200.000" */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/** "2026-09-01" -> "1 Sep 2026" */
function tanggalIndo(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }

    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $waktu = strtotime($tanggal);

    return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
}

/** Nama kelas CSS untuk lencana status (Tersedia, Lunas, dst.). */
function kelasBadge(string $status): string
{
    $peta = [
        'Tersedia'    => 'badge-hijau',
        'Lunas'       => 'badge-hijau',
        'Terisi'      => 'badge-biru',
        'Aktif'       => 'badge-biru',
        'Perbaikan'   => 'badge-kuning',
        'Belum Lunas' => 'badge-merah',
        'Selesai'     => 'badge-abu',
    ];

    return $peta[$status] ?? 'badge-abu';
}

/** Mencetak lencana status berwarna. */
function badge(string $status): string
{
    return '<span class="badge ' . kelasBadge($status) . '">' . e($status) . '</span>';
}

// ---------------------------------------------------------------------
// Navigasi dan pengolahan form
// ---------------------------------------------------------------------

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function adalahPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Field <input type="hidden"> berisi token CSRF untuk form POST. */
function csrfField(): string
{
    return '<input type="hidden" name="token_csrf" value="' . e(Sesi::tokenCsrf()) . '">';
}

/**
 * Format hasil proses yang dipakai semua controller, sehingga halaman
 * cukup memeriksa satu bentuk data.
 *
 * @param array $galat galat per field: ['nama' => 'Nama wajib diisi.']
 * @param array $data  data tambahan (mis. role pengguna)
 */
function hasil(bool $sukses, string $pesan = '', array $galat = [], array $data = []): array
{
    return [
        'sukses' => $sukses,
        'pesan'  => $pesan,
        'galat'  => $galat,
        'data'   => $data,
    ];
}

/**
 * Mengambil beberapa field dari input lalu memangkas spasi di tepinya.
 * Field yang tidak dikirim diisi string kosong.
 */
function bersihkanInput(array $input, array $daftarField): array
{
    $bersih = [];
    foreach ($daftarField as $field) {
        $bersih[$field] = teksInput($input[$field] ?? '');
    }
    return $bersih;
}

/** Nilai input lama untuk mengisi ulang form saat validasi gagal. */
function nilaiLama(array $input, string $kunci, string $bawaan = ''): string
{
    return e($input[$kunci] ?? $bawaan);
}

/** Pesan galat kecil di bawah sebuah field form. */
function galatField(array $galat, string $field): string
{
    if (!isset($galat[$field])) {
        return '';
    }
    return '<small class="galat">' . e($galat[$field]) . '</small>';
}

/**
 * Pola yang sama di setiap halaman form (Post-Redirect-Get):
 *   - bukan POST          -> tidak melakukan apa-apa (return null)
 *   - POST + berhasil     -> simpan pesan flash lalu redirect
 *   - POST + gagal        -> kembalikan hasil agar form tampil lagi
 *                            lengkap dengan pesan galat
 *
 * @param callable        $aksi         fungsi(array $input): array hasil()
 * @param string|callable $urlRedirect  tujuan setelah sukses, atau fungsi(array $hasil): string
 */
function prosesForm(callable $aksi, $urlRedirect): ?array
{
    if (!adalahPost()) {
        return null;
    }

    Sesi::verifikasiCsrf();
    $hasil = $aksi($_POST);

    if ($hasil['sukses']) {
        if ($hasil['pesan'] !== '') {
            Sesi::setFlash('sukses', $hasil['pesan']);
        }
        redirect(is_callable($urlRedirect) ? $urlRedirect($hasil) : $urlRedirect);
    }

    return $hasil;
}

/** Tanggal hari ini (zona waktu Asia/Jakarta) format Y-m-d. */
function hariIni(): string
{
    return date('Y-m-d');
}
