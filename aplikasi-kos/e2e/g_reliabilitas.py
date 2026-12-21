from kerangka import *
K = "Reliability"

def jalankan(br):
    segar()
    def dua():
        ca = br.new_context(); cp = br.new_context(); a = ca.new_page(); q = cp.new_page(); masuk(a, "admin", "admin123"); masuk(q, "siti.rahma", "penghuni123")
        before = "Belum Lunas" in teks(q)
        a.goto(B + "/pembayaran.php?sewa=2"); isi(a, "pembayaran.php", {"tanggal": "2026-12-01", "nominal": "800000", "keterangan": "lunas"}); kirim(a, "pembayaran.php")
        q.reload(); after = teks(q); ss(q, "RL-01")
        ca.close(); cp.close()
        return f"Sebelum: Belum Lunas={before}; setelah Admin mencatat 800.000 dan Penghuni memuat ulang: Lunas={'Lunas' in after and 'Belum Lunas' not in after}", before and "Lunas" in after and "Belum Lunas" not in after
    tc("RL-01", K, "Availability", "Dua pengguna aktif bersamaan; perubahan Admin langsung terlihat oleh Penghuni", "Dua konteks browser terpisah", "Admin catat pelunasan Siti; Penghuni Siti reload", "800.000", "Penghuni melihat status Lunas", dua)

    def dbmati():
        c = br.new_context(); q = c.new_page(); resp = q.goto(B_DBSALAH + "/login.php"); t = teks(q); ss(q, "RL-02"); c.close()
        bocor = [x for x in ("uji123", "SQLSTATE", "PDOException", "stack trace", "kos_uji", "/home/claude", "Access denied") if x.lower() in t.lower()]
        return f"HTTP {resp.status}; halaman galat ramah tampil={'Terjadi' in t}; detail teknis bocor={bocor or 'tidak ada'}", resp.status == 500 and "Terjadi" in t and not bocor
    tc("RL-02", K, "Fault tolerance", "Basis data tidak dapat diakses: pengguna melihat halaman galat umum", "Server dengan password DB salah", "Buka halaman login lewat browser", "-", "Halaman galat umum tanpa detail teknis", dbmati)

    def dobel():
        segar(); c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/pembayaran.php?sewa=2")
        isi(q, "pembayaran.php", {"tanggal": "2026-12-01", "nominal": "100000", "keterangan": "dobel"})
        q.dblclick(f"{F('pembayaran.php')} button[type=submit]"); q.wait_for_load_state(); time.sleep(0.5)
        n = bb.sql("SELECT COUNT(*) FROM pembayaran WHERE keterangan='dobel'"); ss(q, "RL-03"); c.close()
        return f"Klik ganda tombol Simpan menghasilkan {n} pembayaran", n == "1"
    tc("RL-03", K, "Fault tolerance", "Klik ganda tombol Simpan tidak membuat pembayaran ganda", "Form pembayaran Siti terisi", "Klik dua kali cepat pada Simpan Pembayaran", "100.000", "Tepat 1 pembayaran tersimpan", dobel)

    def reload():
        segar(); c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/kamar.php"); isi(q, "kamar.php", {"nomor": "RLD1", "tipe": "Standar", "harga": "600000"}); kirim(q, "kamar.php")
        q.reload(); q.wait_for_load_state(); n = bb.sql("SELECT COUNT(*) FROM kamar WHERE nomor='RLD1'"); c.close()
        return f"Setelah simpan lalu F5: {n} kamar RLD1 (pola redirect-after-POST)", n == "1"
    tc("RL-04", K, "Fault tolerance", "Muat ulang setelah simpan tidak mengirim ulang form", "Login Admin", "Simpan kamar RLD1 lalu tekan F5", "RLD1", "Tetap 1 data", reload)

    def sesi():
        c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); q.reload(); a = "dashboard" in q.url
        t2 = c.new_page(); t2.goto(B + "/kamar.php"); b = "kamar.php" in t2.url and "Data Kamar" in teks(t2); c.close()
        return f"Sesi bertahan setelah reload={a}; tab baru langsung terautentikasi={b}", a and b
    tc("RL-05", K, "Maturity", "Sesi login bertahan saat reload dan tab baru", "Login Admin", "Reload; buka tab baru ke halaman terlindungi", "-", "Tetap login", sesi)

    def simpan_lagi():
        segar(); c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/sewa.php")
        isi(q, "sewa.php", {"id_penghuni": "Rizky", "id_kamar": "B01", "mulai": "2027-02-01", "selesai": "2027-01-01"}); kirim(q, "sewa.php")
        n = bb.sql("SELECT COUNT(*) FROM sewa"); t = teks(q); ss(q, "RL-06"); c.close()
        return f"Tanggal selesai sebelum mulai: sewa tersimpan {n} (awal 2); pesan galat tampil={'harus' in t.lower() or 'setelah' in t.lower() or 'wajib' in t.lower() or 'tidak' in t.lower()}", n == "2"
    tc("RL-06", K, "Fault tolerance", "Input tanggal tidak logis ditolak tanpa merusak data", "B01 Tersedia", "Isi sewa dengan selesai < mulai", "2027-02-01 s.d. 2027-01-01", "Ditolak; jumlah sewa tetap 2", simpan_lagi)
