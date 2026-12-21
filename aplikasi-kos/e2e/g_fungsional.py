from kerangka import *
K = "Functional Suitability"

def jalankan(br):
    segar(); ctx = br.new_context(viewport={"width": 1280, "height": 800}); p = ctx.new_page(); masuk(p, "admin", "admin123")

    def e2e():
        p.goto(B + "/kamar.php"); isi(p, "kamar.php", {"nomor": "Z09", "tipe": "Standar", "harga": "900000"}); kirim(p, "kamar.php")
        a = "Z09" in p.inner_text("table")
        p.goto(B + "/penghuni.php"); isi(p, "penghuni.php", {"nama": "Dewi Uji", "nik": "3578016501990555", "no_hp": "081200000555", "alamat": "Jl. Uji 1"}); kirim(p, "penghuni.php")
        b = "Dewi Uji" in p.inner_text("table")
        p.goto(B + "/sewa.php"); isi(p, "sewa.php", {"id_penghuni": "Dewi Uji", "id_kamar": "Z09", "mulai": "2027-01-01", "selesai": "2027-04-01"}); kirim(p, "sewa.php")
        baris = p.locator("tr:has-text('Dewi Uji')").inner_text(); c = "Rp 2.700.000" in baris and "Aktif" in baris and "Belum Lunas" in baris
        p.goto(B + "/pembayaran.php"); p.click("tr:has-text('Dewi Uji') >> text=Catat Pembayaran"); p.wait_for_load_state()
        isi(p, "pembayaran.php", {"tanggal": "2027-01-02", "nominal": "2700000", "keterangan": "lunas"}); kirim(p, "pembayaran.php")
        p.goto(B + "/sewa.php"); d = "Lunas" in p.locator("tr:has-text('Dewi Uji')").inner_text()
        ss(p, "FS-01")
        p.once("dialog", lambda dlg: dlg.accept()); p.click("tr:has-text('Dewi Uji') >> text=Check-out"); p.wait_for_load_state()
        e = "Selesai" in p.locator("tr:has-text('Dewi Uji')").inner_text()
        p.goto(B + "/kamar.php"); f = "Tersedia" in p.locator("tr:has-text('Z09')").inner_text()
        return f"Kamar tambah={a}; penghuni={b}; sewa Rp 2.700.000/Aktif/Belum Lunas={c}; bayar->Lunas={d}; check-out->Selesai={e}; kamar kembali Tersedia={f}", all([a, b, c, d, e, f])
    tc("FS-01", K, "Functional completeness", "Alur lengkap Admin lewat UI: kamar, penghuni, sewa, bayar, check-out", "Data awal; login Admin",
       "Isi dan kirim form tiap tahap; periksa tabel hasil", "Z09 900.000; Dewi Uji; 1 Jan-1 Apr 2027; bayar 2.700.000", "Seluruh tahap berhasil tampil di UI; kamar kembali Tersedia (FR-05,09,13,16-20; BR-07)", e2e)

    def hitung():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/sewa.php")
        isi(q, "sewa.php", {"id_penghuni": "Rizky", "id_kamar": "B01", "mulai": "2027-01-01", "selesai": "2027-03-15"}); kirim(q, "sewa.php")
        t = q.locator("tr:has-text('Rizky')").inner_text(); ss(q, "FS-02"); q.close()
        return "Baris sewa: " + " ".join(t.split()), "Rp 3.600.000" in t
    tc("FS-02", K, "Functional correctness", "Total sewa dihitung 3 bulan untuk 2 bulan 14 hari", "B01 harga 1.200.000", "Buat sewa 1 Jan s.d. 15 Mar 2027 lewat form", "Rizky; B01", "Total Rp 3.600.000 tampil pada daftar sewa", hitung)

    def status():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123"); hasil = []
        for nom, ket in (("300000", "c1"), ("500000", "c2")):
            q.goto(B + "/pembayaran.php?sewa=2"); isi(q, "pembayaran.php", {"tanggal": "2026-12-01", "nominal": nom, "keterangan": ket}); kirim(q, "pembayaran.php")
            q.goto(B + "/pembayaran.php?sewa=2"); t = teks(q); hasil.append(" ".join(re.findall(r"SISA\s*\n?(Rp [\d.]+)", t)) + "/" + ("Lunas" if "Lunas" in q.locator("tr:has-text('Siti')").first.inner_text() and "Belum" not in q.locator("tr:has-text('Siti')").first.inner_text() else "Belum Lunas"))
        ss(q, "FS-03"); q.close()
        return f"Setelah 300.000: {hasil[0]}; setelah 500.000: {hasil[1]}", hasil[0].endswith("Belum Lunas") and "Rp 500.000" in hasil[0] and hasil[1].endswith("/Lunas")
    tc("FS-03", K, "Functional correctness", "Sisa tagihan dan status berubah mengikuti pembayaran", "Sewa Siti: total 1.600.000, terbayar 800.000", "Catat 300.000 lalu 500.000", "300.000; 500.000", "Sisa 500.000 (Belum Lunas), lalu Lunas (FR-20, BR-05)", status)

    def dash():
        segar(); q = br.new_context(viewport={"width": 1280, "height": 720}).new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/dashboard.php")
        a = q.locator(".stat:has(.label:text-is('Sewa Belum Lunas')) .angka").inner_text(); b = q.locator(".stat:has(.label:text-is('Total Tunggakan')) .angka").inner_text(); ss(q, "FS-04"); q.close()
        return f"Sewa Belum Lunas = {a}; Total Tunggakan = {b}", a.strip() == "1" and "800.000" in b
    tc("FS-04", K, "Functional correctness", "Dashboard menampilkan tunggakan (FR-25, MNT-P1)", "Data awal", "Buka Dashboard", "-", "Sewa Belum Lunas = 1; Total Tunggakan = Rp 800.000", dash)

    def lap():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123")
        q.goto(B + "/laporan.php"); q.select_option("select[name=jenis]", "pembayaran"); q.fill("input[name=awal]", "2026-09-01"); q.fill("input[name=akhir]", "2026-12-31"); q.click("form[method=get] button[type=submit]"); q.wait_for_load_state()
        t1 = teks(q); ss(q, "FS-05")
        q.goto(B + "/laporan.php?jenis=pembayaran&awal=2026-10-01&akhir=2026-10-31"); t2 = teks(q); q.close()
        return "Periode Sep-Des: " + ("Rp 3.200.000" if "Rp 3.200.000" in t1 else "?") + "; periode Okt: " + ("Rp 2.000.000" if "Rp 2.000.000" in t2 else "?"), "Rp 3.200.000" in t1 and "Rp 2.000.000" in t2
    tc("FS-05", K, "Functional correctness", "Rekap pembayaran per periode benar", "Data awal (3 pembayaran)", "Pilih Laporan Pembayaran, isi periode, Tampilkan", "1 Sep-31 Des; 1-31 Okt 2026", "Total 3.200.000 dan 2.000.000 (FR-22, FR-23)", lap)

    def penghuni_ui():
        q = br.new_context().new_page(); masuk(q, "budi.santoso", "penghuni123"); t = teks(q); ss(q, "FS-06"); q.close()
        return f"A01 tampil={'A01' in t}; A02 (Siti) tampil={'A02' in t}", "A01" in t and "A02" not in t
    tc("FS-06", K, "Functional appropriateness", "Penghuni hanya melihat data miliknya", "Akun budi.santoso", "Login sebagai Budi", "-", "Hanya sewa A01 (FR-21, BR-06)", penghuni_ui)

    def opsi():
        q = br.new_context().new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/sewa.php")
        o = q.evaluate("[...document.querySelectorAll('select[name=id_kamar] option')].map(o=>o.text)"); q.close()
        return f"Pilihan kamar pada form sewa: {o}", all("A01" not in x and "A02" not in x for x in o) and any("B01" in x for x in o)
    tc("FS-07", K, "Functional appropriateness", "Kamar yang sudah terisi tidak ditawarkan pada form sewa (BR-01)", "A01 dan A02 Terisi", "Buka form sewa, baca pilihan kamar", "-", "Hanya kamar Tersedia (B01)", opsi)

    def ubah():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/kamar.php"); q.click("tr:has-text('B01') >> text=Ubah"); q.wait_for_load_state()
        isi(q, "kamar.php", {"harga": "1300000"}); kirim(q, "kamar.php"); t = q.locator("tr:has-text('B01')").inner_text(); q.close()
        return "Baris B01: " + " ".join(t.split()), "Rp 1.300.000" in t
    tc("FS-08", K, "Functional correctness", "Ubah harga kamar lewat form ubah (FR-06)", "Kamar B01", "Klik Ubah, ganti harga, simpan", "harga 1.300.000", "Harga B01 berubah menjadi Rp 1.300.000", ubah)

    def cari():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/penghuni.php"); q.fill("input[name=q]", "Siti"); q.press("input[name=q]", "Enter"); q.wait_for_load_state()
        t = q.inner_text("table"); ss(q, "FS-09"); q.close()
        return f"Siti tampil={'Siti' in t}; Budi tampil={'Budi' in t}; Rizky tampil={'Rizky' in t}", "Siti" in t and "Budi" not in t and "Rizky" not in t
    tc("FS-09", K, "Functional correctness", "Pencarian penghuni memfilter hasil (FR-12)", "3 penghuni", "Ketik 'Siti' pada kotak cari, Enter", "q=Siti", "Hanya Siti tampil", cari)
    ctx.close()
