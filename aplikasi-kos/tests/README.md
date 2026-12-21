# Pengujian (Tugas 12, diperbarui Tugas 14)

- `blackbox/jalankan_blackbox.py` : 176 test case (161 + 15 kasus perawatan BB-MN-01..15) black-box (HTTP). Butuh aplikasi di http://127.0.0.1:8080, server kedua di :8081 dengan password DB salah (untuk BB-HA-08), dan `mysql -uroot` untuk reset data.
- `whitebox/` : 91 test PHPUnit (83 + 8 pada `PerawatanTest.php`) (butuh Xdebug untuk cakupan). Konfigurasi: `phpunit.xml`.
- `hasil/` : keluaran nyata (JSON, cakupan, testdox, catatan temuan).

Jalankan: `python3 tests/blackbox/jalankan_blackbox.py` dan
`cd tests && XDEBUG_MODE=coverage phpunit -c phpunit.xml --coverage-text --path-coverage`.
Variabel KOS_DB_USER / KOS_DB_PASS mengatur akun database.

## SQA dengan UI/E2E Testing - Playwright (Tugas 15)

- `e2e/jalankan_e2e.py` : 53 test case untuk 7 karakteristik ISO/IEC 25010 (modul `g_*.py` per karakteristik).
  Maintainability tidak dicakup karena termasuk kategori Static Analysis, bukan UI/E2E.
- Prasyarat: Python + `playwright` (Chromium), server utama `php -S 127.0.0.1:8080`, server password DB salah di :8081,
  dan `php -S 127.0.0.1:8083 -t <folder induk>` dengan berkas `tests/e2e/kontrol_iframe.html` disalin ke folder induk (uji subfolder dan clickjacking).
- Jalankan: `python3 tests/e2e/jalankan_e2e.py` (browser lain: `KOS_BROWSER=firefox` atau `webkit`).
- Keluaran: `hasil/e2e_hasil.json`, `hasil/e2e_bukti/*.png`. `hasil/e2e_sebelum_perbaikan_header.json` adalah hasil
  SC-07 dan SC-09 saat header keamanan sengaja dimatikan (kondisi sebelum SQA-D1).
