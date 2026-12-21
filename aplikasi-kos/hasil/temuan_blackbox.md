# Catatan Hasil Black-Box (jalan pertama: 154/161 PASS, 7 FAIL)

| Kode | Penyebab | Jenis |
|---|---|---|
| BB-PH-41, BB-PH-42 | Pencarian '%' dan '_' dianggap wildcard LIKE, semua penghuni tampil | BUG aplikasi -> diperbaiki di Penghuni::cariPenghuni (addcslashes) |
| BB-SW-12 | Sewa s.d. 9999-12-31 -> total melebihi DECIMAL(12,2) -> HTTP 500 | BUG aplikasi -> diperbaiki di SewaController::simpanDalamTransaksi (batas total + pesan) |
| BB-SW-13 | Ekspektasi penguji salah: 100 tahun = Rp 1.440.000.000 masih muat | Kesalahan desain test case -> ekspektasi dikoreksi |
| BB-LP-02/03/05 | Penghitung baris penguji ikut menghitung baris <tfoot> | Kesalahan skrip penguji -> penghitung dikoreksi |

Jalan ulang setelah perbaikan: 161/161 PASS.
