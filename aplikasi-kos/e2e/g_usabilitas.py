from kerangka import *
K = "Usability"

def jalankan(br):
    segar(); c = br.new_context(viewport={"width": 1280, "height": 800}); p = c.new_page(); masuk(p, "admin", "admin123")

    def label():
        tanpa = []
        for h in ["/kamar.php", "/penghuni.php", "/sewa.php", "/pembayaran.php?sewa=2", "/laporan.php"]:
            p.goto(B + h)
            n = p.evaluate("""() => [...document.querySelectorAll('main input:not([type=hidden]):not([type=submit]), main select, main textarea')]
                 .filter(e => !(e.labels && e.labels.length) && !e.getAttribute('aria-label')).map(e => e.name)""")
            if n: tanpa.append((h.split('?')[0], n))
        return f"Kolom tanpa label terhubung: {tanpa or 'tidak ada'} (5 halaman berformulir)", not tanpa
    tc("US-01", K, "Learnability", "Semua kolom form memiliki label yang terhubung (dapat dipilih lewat label)", "Login Admin", "Periksa e.labels pada seluruh input/select", "-", "Tidak ada kolom tanpa label (NFR-02)", label)

    def kosong():
        p.goto(B + "/penghuni.php"); p.evaluate("document.querySelector(\"form[action='penghuni.php'][method=post]\").noValidate = true"); kirim(p, "penghuni.php")
        t = teks(p); ss(p, "US-02")
        return f"Pesan 'wajib diisi' tampil={'wajib diisi' in t.lower()}; kolom bertanda galat={p.locator('.galat, .error, .is-invalid, .pesan-galat').count()}", "wajib diisi" in t.lower()
    tc("US-02", K, "User error protection", "Pesan galat berbahasa Indonesia tampil saat form kosong dikirim", "Login Admin", "Kosongkan form penghuni, nonaktifkan validasi browser, kirim", "isian kosong", "Pesan '... wajib diisi.' tampil di halaman", kosong)

    def html5():
        p.goto(B + "/kamar.php"); p.click(f"{F('kamar.php')} button[type=submit]")
        inval = p.evaluate("document.querySelectorAll(\"form[action='kamar.php'] :invalid\").length"); url = p.url
        return f"Kirim form kosong: {inval} kolom tertahan validasi browser; tetap di {url.replace(B, '')}", inval >= 3
    tc("US-03", K, "User error protection", "Kolom wajib dicegah di sisi browser sebelum kirim", "Login Admin", "Klik Simpan pada form kamar kosong", "-", ">= 3 kolom ditandai invalid, form tidak terkirim", html5)

    def pertahan():
        p.goto(B + "/penghuni.php"); isi(p, "penghuni.php", {"nama": "Nama Terisi", "nik": "123", "no_hp": "081", "alamat": "Jl. A"})
        p.evaluate("document.querySelector(\"form[action='penghuni.php'][method=post]\").noValidate = true"); kirim(p, "penghuni.php")
        v = p.input_value(f"{F('penghuni.php')} [name=nama]"); ss(p, "US-04")
        return f"Nama setelah galat NIK = '{v}'", v == "Nama Terisi"
    tc("US-04", K, "User error protection", "Isian dipertahankan saat validasi gagal", "Login Admin", "Isi nama valid dan NIK salah, kirim", "nama=Nama Terisi; nik=123", "Nama tetap terisi", pertahan)

    def sukses():
        p.goto(B + "/kamar.php"); isi(p, "kamar.php", {"nomor": "UX01", "tipe": "Standar", "harga": "700000"}); kirim(p, "kamar.php")
        t = teks(p); ss(p, "US-05")
        return f"Pesan 'berhasil' tampil={'berhasil' in t.lower()}", "berhasil" in t.lower()
    tc("US-05", K, "Operability", "Umpan balik sukses setelah simpan", "Login Admin", "Simpan kamar UX01", "UX01; Standar; 700000", "Pesan berhasil tampil", sukses)

    def konfirm():
        p.goto(B + "/sewa.php"); pesan = []
        def tolak(d): pesan.append(d.message); d.dismiss()
        p.once("dialog", tolak); p.click("tr:has-text('Siti') >> text=Check-out"); p.wait_for_load_state()
        masih = "Aktif" in p.locator("tr:has-text('Siti')").first.inner_text()
        return f"Dialog: '{pesan[0] if pesan else None}'; setelah Batal, sewa Siti masih Aktif={masih}", bool(pesan) and "A02" in pesan[0] and "Siti" in pesan[0] and masih
    tc("US-06", K, "User error protection", "Check-out meminta konfirmasi dan dapat dibatalkan", "Sewa Siti Aktif", "Klik Check-out lalu Batal pada dialog", "-", "Dialog menyebut kamar dan nama; Batal tidak mengubah data", konfirm)

    def kontras():
        p.goto(B + "/dashboard.php")
        ukur = p.evaluate("""() => { const o = [];
          for (const [n, s] of [['angka statistik','.stat .angka'],['label statistik','.stat .label'],['tombol utama','.tombol-utama'],['menu aktif','nav a.aktif']]) {
            const e = document.querySelector(s); if (!e) continue; const c = getComputedStyle(e); let bg = c.backgroundColor, el = e;
            while ((bg === 'rgba(0, 0, 0, 0)' || bg === 'transparent') && el.parentElement) { el = el.parentElement; bg = getComputedStyle(el).backgroundColor; }
            o.push([n, c.color, bg]); } return o; }""")
        def lum(c): 
            f = lambda v: (v/255)/12.92 if v/255 <= 0.03928 else (((v/255)+0.055)/1.055)**2.4
            return 0.2126*f(c[0]) + 0.7152*f(c[1]) + 0.0722*f(c[2])
        rgb = lambda s: [float(x) for x in re.findall(r"[\d.]+", s)[:3]]
        r = []
        for n, fg, bgc in ukur:
            a, b = sorted([lum(rgb(fg)), lum(rgb(bgc))], reverse=True); r.append((n, (a + .05) / (b + .05)))
        return "Rasio kontras: " + "; ".join(f"{n} {v:.1f}:1" for n, v in r), len(r) >= 3 and all(v >= 4.5 for _, v in r)
    tc("US-07", K, "Accessibility", "Kontras warna teks memenuhi WCAG AA (>= 4,5:1)", "Login Admin", "Baca warna komputasi komponen Dashboard dan hitung rasio", "-", "Semua rasio >= 4,5:1", kontras)

    def keyboard():
        q = br.new_context().new_page(); q.goto(B + "/login.php"); q.wait_for_function("document.activeElement && document.activeElement.name === 'username'"); q.keyboard.type("admin"); q.keyboard.press("Tab"); q.keyboard.type("admin123"); q.keyboard.press("Enter")
        try: q.wait_for_url("**/dashboard.php", timeout=5000)
        except Exception: pass
        ok = "dashboard" in q.url
        q.close(); return f"Login hanya dengan keyboard berhasil={ok}", ok
    tc("US-08", K, "Accessibility", "Login dapat diselesaikan hanya dengan keyboard", "Halaman login (username autofocus)", "Ketik username, Tab, ketik password, Enter", "admin / admin123", "Masuk ke Dashboard", keyboard)

    def kosongcari():
        p.goto(B + "/penghuni.php?q=zzzz_tidak_ada"); t = p.inner_text("table"); ss(p, "US-09")
        return f"Isi tabel: '{' '.join(t.split())[-60:]}'", "tidak ditemukan" in t.lower()
    tc("US-09", K, "Appropriateness recognizability", "Pesan jelas saat pencarian tanpa hasil", "Login Admin", "Cari 'zzzz_tidak_ada'", "q=zzzz_tidak_ada", "Pesan 'Data tidak ditemukan.'", kosongcari)

    def menu():
        salah = []
        for h, kata in (("/dashboard.php", "Dashboard"), ("/kamar.php", "Kamar"), ("/penghuni.php", "Penghuni"), ("/sewa.php", "Sewa"), ("/pembayaran.php", "Pembayaran"), ("/laporan.php", "Laporan")):
            p.goto(B + h); akt = p.locator("nav a.aktif").all_inner_texts()
            if len(akt) != 1 or kata.lower() not in akt[0].lower(): salah.append((h, akt))
        return f"Halaman dengan penanda menu aktif keliru: {salah or 'tidak ada'}", not salah
    tc("US-10", K, "Learnability", "Menu samping menandai halaman yang sedang dibuka", "Login Admin", "Buka tiap halaman; baca tautan menu ber-kelas aktif", "6 halaman", "Tepat satu menu aktif dan sesuai halaman", menu)
    c.close()
