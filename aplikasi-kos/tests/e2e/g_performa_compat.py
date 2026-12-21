import subprocess
from kerangka import *
HAL = ["/dashboard.php", "/kamar.php", "/penghuni.php", "/sewa.php", "/pembayaran.php", "/laporan.php?jenis=pembayaran&awal=2026-01-01&akhir=2026-12-31"]

def jalankan(br):
    K = "Performance Efficiency"; segar()
    ctx = br.new_context(viewport={"width": 1280, "height": 800}); p = ctx.new_page(); masuk(p, "admin", "admin123")

    def muat():
        res = []
        for h in HAL:
            w = []
            for _ in range(10):
                p.goto(B + h); w.append(timing(p)[1])
            res.append((h.split("?")[0].strip("/").split(".")[0], statistics.median(w), max(w)))
        return "Median load (ms): " + "; ".join(f"{n} {m:.0f}" for n, m, _ in res) + f"; terlama {max(x[2] for x in res):.0f}", max(x[2] for x in res) < 3000
    tc("PE-01", K, "Time behaviour", "Waktu muat halaman di browser (load event) kurang dari 3 detik", "Login Admin; data awal", "Buka tiap halaman 10 kali; baca Navigation Timing", "6 halaman admin", "Seluruh muat < 3.000 ms (NFR-01)", muat)

    def volume():
        for q in ["INSERT INTO penghuni (nama,nik,no_hp,alamat) SELECT CONCAT('Massal ',seq), LPAD(seq+1000000000,16,'3'), CONCAT('0812',LPAD(seq,8,'0')), 'Jl. Massal' FROM seq_1_to_2000;",
                  "INSERT INTO kamar (nomor,tipe,harga,status) SELECT CONCAT('M',seq),'Standar',800000,'Tersedia' FROM seq_1_to_500;",
                  "INSERT INTO sewa (id_penghuni,id_kamar,mulai,selesai,total,status_sewa) SELECT 3+seq, 3+seq, '2026-01-01','2026-04-01',2400000, IF(seq<=400,'Aktif','Selesai') FROM seq_1_to_500;",
                  "INSERT INTO pembayaran (id_sewa,tanggal,nominal,keterangan) SELECT 2+seq,'2026-02-01',1000000,'massal' FROM seq_1_to_500;"]:
            r = subprocess.run(["mysql", "-uroot", "db_kos", "-e", q], capture_output=True, text=True)
            if r.returncode: return "Gagal menyiapkan data: " + r.stderr[:120], False
        res = []
        for h in ["/dashboard.php", "/sewa.php", "/penghuni.php", "/pembayaran.php"]:
            w = []
            for _ in range(5):
                p.goto(B + h); w.append(timing(p)[1])
            res.append((h.strip("/").split(".")[0], statistics.median(w)))
        p.goto(B + "/sewa.php"); ss(p, "PE-02")
        segar()
        return "2.003 penghuni, 502 sewa, 503 pembayaran. Median load (ms): " + "; ".join(f"{n} {m:.0f}" for n, m in res), max(m for _, m in res) < 3000
    tc("PE-02", K, "Capacity", "Halaman tetap cepat pada data besar", "Data massal dibuat dengan SQL", "Buka Dashboard, Sewa, Penghuni, Pembayaran 5 kali", "2.000 penghuni; 500 sewa", "Median < 3.000 ms", volume)

    def ringan():
        rinci = []
        for h in HAL[:5]:
            n = [0, 0]
            def on(r, n=n): n[0] += 1; n[1] += len(r.body()) if r.ok else 0
            p.on("response", on); p.goto(B + h); p.wait_for_load_state("networkidle"); p.remove_listener("response", on)
            rinci.append((h.strip("/").split(".")[0], n[0], n[1] / 1024))
        return "Permintaan dan ukuran total: " + "; ".join(f"{a} {b} req/{c:.1f} KB" for a, b, c in rinci), all(b <= 6 and c < 200 for _, b, c in rinci)
    tc("PE-03", K, "Resource utilization", "Jumlah permintaan dan ukuran total per halaman ringan", "Login Admin", "Hitung respons yang dimuat tiap halaman", "5 halaman", "Maksimal 6 permintaan dan di bawah 200 KB per halaman", ringan)
    ctx.close()

    # ---------------- Compatibility ----------------
    K = "Compatibility"; segar()
    for kode, (w, h) in zip(("CO-01", "CO-02", "CO-03", "CO-04"), ((375, 740), (768, 1024), (1024, 700), (1920, 1080))):
        def vp(w=w, h=h, kode=kode):
            c = br.new_context(viewport={"width": w, "height": h}); q = c.new_page(); masuk(q, "admin", "admin123"); luap = []
            for hh in HAL:
                q.goto(B + hh); sw, cw = q.evaluate("[document.documentElement.scrollWidth, document.documentElement.clientWidth]")
                if sw > cw + 1: luap.append(f"{hh.split('?')[0].strip('/')} ({sw}>{cw})")
            q.goto(B + "/sewa.php"); ss(q, kode); c.close()
            return f"Halaman dengan gulir horizontal: {luap or 'tidak ada'}", not luap
        tc(kode, K, "Interoperability / responsif", f"Tata letak tidak meluap pada layar {w}px", "Login Admin", f"Set viewport {w}x{h}; buka 6 halaman", f"{w}x{h}", "Tidak ada gulir horizontal", vp)

    def konsol():
        c = br.new_context(); q = c.new_page(); galat = []; gagal = []
        q.on("console", lambda m: galat.append(m.text) if m.type in ("error", "warning") else None); q.on("pageerror", lambda e: galat.append(str(e)))
        q.on("requestfailed", lambda r: gagal.append(r.url))
        masuk(q, "admin", "admin123")
        for h in HAL: q.goto(B + h)
        c.close()
        return f"Galat/peringatan konsol: {len(galat)}; permintaan gagal: {len(gagal)}", not galat and not gagal
    tc("CO-05", K, "Co-existence", "Tidak ada galat JavaScript, pelanggaran CSP, atau permintaan gagal di konsol", "Login Admin", "Buka 6 halaman sambil menyadap konsol", "-", "0 galat/peringatan; 0 permintaan gagal", konsol)

    def hp():
        from playwright.sync_api import sync_playwright
        hasil = []
        for nama in ("iPhone 13", "Pixel 7"):
            d = pw_devices[nama]; c = br.new_context(**d); q = c.new_page(); masuk(q, "admin", "admin123")
            ok = "dashboard" in q.url and q.locator(".stat").count() >= 4
            sw, cw = q.evaluate("[document.documentElement.scrollWidth, document.documentElement.clientWidth]"); hasil.append(f"{nama}: dashboard={ok}, lebar {cw}, gulir horizontal={sw > cw + 1}")
            if nama == "iPhone 13": ss(q, "CO-06")
            c.close()
        return "; ".join(hasil) + " (emulasi viewport/UA di mesin Chromium, bukan perangkat asli)", all("dashboard=True" in x and "horizontal=False" in x for x in hasil)
    tc("CO-06", K, "Interoperability", "Emulasi ponsel iPhone 13 dan Pixel 7 (viewport, sentuh, user agent)", "-", "Login dan buka Dashboard pada profil perangkat", "iPhone 13; Pixel 7", "Dashboard tampil lengkap tanpa gulir horizontal", hp)

    def cetak():
        c = br.new_context(viewport={"width": 1100, "height": 800}); q = c.new_page(); masuk(q, "admin", "admin123")
        q.goto(B + "/laporan.php?jenis=pembayaran&awal=2026-01-01&akhir=2026-12-31"); q.emulate_media(media="print")
        sisi = q.locator("aside.sidebar").is_visible(); tabel = q.locator("table").first.is_visible(); ss(q, "CO-07"); c.close()
        return f"Mode cetak: sidebar terlihat={sisi}; tabel terlihat={tabel}", (not sisi) and tabel
    tc("CO-07", K, "Interoperability", "Tampilan cetak laporan menyembunyikan menu dan menampilkan tabel", "Laporan Pembayaran terbuka", "Emulasi media print, periksa elemen", "-", "Sidebar tersembunyi; tabel tampil", cetak)

    tc("CO-08", K, "Co-existence", "Kompatibilitas Firefox dan Safari (WebKit) memakai Playwright", "Browser Firefox/WebKit terpasang", "Jalankan suite yang sama pada Firefox dan WebKit", "-", "Hasil sama dengan Chromium",
       lambda: ("Tidak dapat dijalankan: lingkungan uji hanya memiliki Chromium 158 (playwright install firefox/webkit tidak tersedia). Di mesin kelompok jalankan ulang suite dengan KOS_BROWSER=firefox atau KOS_BROWSER=webkit (setelah playwright install)", None))

pw_devices = {}
