# Pengujian (Tugas 12, diperbarui Tugas 14)

- `blackbox/jalankan_blackbox.py` : 176 test case (161 + 15 kasus perawatan BB-MN-01..15) black-box (HTTP). Butuh aplikasi di http://127.0.0.1:8080, server kedua di :8081 dengan password DB salah (untuk BB-HA-08), dan `mysql -uroot` untuk reset data.
- `whitebox/` : 91 test PHPUnit (83 + 8 pada `PerawatanTest.php`) (butuh Xdebug untuk cakupan). Konfigurasi: `phpunit.xml`.
- `hasil/` : keluaran nyata (JSON, cakupan, testdox, catatan temuan).

Jalankan: `python3 tests/blackbox/jalankan_blackbox.py` dan
`cd tests && XDEBUG_MODE=coverage phpunit -c phpunit.xml --coverage-text --path-coverage`.
Variabel KOS_DB_USER / KOS_DB_PASS mengatur akun database.
