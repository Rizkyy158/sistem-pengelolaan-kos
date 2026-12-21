from kerangka import *
K = "Security"

def jalankan(br):
    segar(); ctx = br.new_context(); p = ctx.new_page(); masuk(p, "admin", "admin123")
    dialogs = []; p.on("dialog", lambda d: (dialogs.append(d.message), d.dismiss()))

    def xss():
        for pay, nik in (("<img src=x onerror=alert('x1')>", "3578016501990881"), ("<script>alert('x2')</script>", "3578016501990882")):
            p.goto(B + "/penghuni.php"); isi(p, "penghuni.php", {"nama": pay, "nik": nik, "no_hp": "0812000" + nik[-4:], "alamat": "Jl. XSS"}); kirim(p, "penghuni.php")
        p.goto(B + "/penghuni.php"); p.wait_for_timeout(500)
        t = p.inner_text("table"); p.locator("table").screenshot(path=os.path.join(BUKTI, "SC-01.png"))
        return f"Dialog alert terpicu: {len(dialogs)}; payload tampil sebagai teks literal={'<script>' in t and '<img' in t}", not dialogs and "<script>" in t and "<img" in t
    tc("SC-01", K, "Integrity", "Stored XSS: tag HTML pada nama penghuni tidak dieksekusi", "Login Admin", "Simpan 2 payload XSS sebagai nama, buka daftar, sadap dialog", "<img onerror>, <script>", "Tidak ada alert; payload tampil sebagai teks", xss)

    def xss2():
        n0 = len(dialogs); p.goto(B + "/penghuni.php?q=" + "<script>alert('r1')</script>"); p.wait_for_timeout(400)
        v = p.input_value("input[name=q]")
        return f"Dialog baru: {len(dialogs) - n0}; nilai kotak cari = '{v}'", len(dialogs) == n0 and v == "<script>alert('r1')</script>"
    tc("SC-02", K, "Integrity", "Reflected XSS: parameter pencarian tidak dieksekusi", "Login Admin", "Buka /penghuni.php?q=<script>...", "q=<script>alert('r1')</script>", "Tidak ada alert; nilai tampil literal", xss2)

    def csrf():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/kamar.php"); isi(q, "kamar.php", {"nomor": "CSRF1", "tipe": "Standar", "harga": "500000"})
        q.evaluate("document.querySelectorAll(\"form[action='kamar.php'] input[name=token_csrf]\").forEach(e => e.remove())"); kirim(q, "kamar.php")
        n = bb.sql("SELECT COUNT(*) FROM kamar WHERE nomor='CSRF1'"); ss(q, "SC-03")
        return f"Token CSRF dihapus lewat DevTools: kamar tersimpan={n}; pesan: '{' '.join(teks(q).split())[:80]}'", n == "0"
    tc("SC-03", K, "Integrity", "CSRF: form tanpa token ditolak", "Login Admin", "Hapus input token_csrf dari DOM lalu kirim", "CSRF1", "Data tidak tersimpan", csrf)

    def tamper():
        segar(); q = br.new_context().new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/pembayaran.php?sewa=2"); isi(q, "pembayaran.php", {"tanggal": "2026-12-01", "nominal": "100", "keterangan": "tamper"})
        q.evaluate("document.querySelector(\"form[action='pembayaran.php'] [name=id_sewa]\").value = '9999'"); kirim(q, "pembayaran.php")
        a = bb.sql("SELECT COUNT(*) FROM pembayaran WHERE keterangan='tamper'")
        q.goto(B + "/pembayaran.php?sewa=2"); isi(q, "pembayaran.php", {"tanggal": "2026-12-01", "nominal": "100", "keterangan": "negatif"})
        q.evaluate("(() => { const f = document.querySelector(\"form[action='pembayaran.php'][method=post]\"); f.noValidate = true; f.querySelector('[name=nominal]').removeAttribute('min'); f.querySelector('[name=nominal]').type='text'; f.querySelector('[name=nominal]').value='-500000'; })()"); kirim(q, "pembayaran.php")
        b = bb.sql("SELECT COUNT(*) FROM pembayaran WHERE keterangan='negatif'")
        return f"id_sewa dipalsukan: tersimpan={a}; nominal negatif: tersimpan={b}", a == "0" and b == "0"
    tc("SC-04", K, "Integrity", "Manipulasi field tersembunyi dan nominal negatif lewat DevTools ditolak server", "Form pembayaran terbuka", "Ubah id_sewa ke 9999; ubah nominal ke -500000; kirim", "id_sewa=9999; nominal=-500000", "Keduanya ditolak", tamper)

    def vert():
        c = br.new_context(); q = c.new_page(); masuk(q, "budi.santoso", "penghuni123"); terbuka = []
        for h in ("/dashboard.php", "/kamar.php", "/penghuni.php", "/sewa.php", "/pembayaran.php", "/laporan.php"):
            q.goto(B + h)
            if h.strip("/") in q.url and "Data" in teks(q) or q.locator("table").count() and "kamar.php" in q.url: terbuka.append(h)
        q.goto(B + "/kamar.php"); ss(q, "SC-05"); c.close()
        return f"Halaman admin yang terbuka bagi Penghuni: {terbuka or 'tidak ada'}", not terbuka
    tc("SC-05", K, "Authenticity", "Penghuni mengetik URL halaman admin langsung: ditolak (NFR-05)", "Login sebagai Budi", "Ketik 6 URL admin pada address bar", "-", "Tidak ada halaman admin yang terbuka", vert)

    def anon():
        c = br.new_context(); q = c.new_page(); bad = []
        for h in ("/dashboard.php", "/kamar.php", "/sewa.php", "/halaman_penghuni.php"):
            q.goto(B + h)
            if "login" not in q.url: bad.append(h)
        c.close(); return f"Halaman yang terbuka tanpa login: {bad or 'tidak ada'}", not bad
    tc("SC-06", K, "Authenticity", "Pengunjung tanpa login dialihkan ke halaman login", "Tanpa sesi", "Buka halaman terlindungi", "-", "Redirect ke login", anon)

    def klik():
        c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123")   # cookie sesi berlaku untuk 127.0.0.1 (semua port)
        q.goto("http://127.0.0.1:8083/kontrol_iframe.html")                      # halaman "penyerang" beda origin dan tanpa CSP
        q.evaluate("document.body.insertAdjacentHTML('beforeend', `<h3>situs penyerang</h3><p>Kontrol (halaman statis):</p><iframe id=k src='http://127.0.0.1:8083/kontrol_iframe.html' width=420 height=70></iframe><p>Halaman aplikasi (sesi Admin aktif):</p><iframe id=f src='" + B + "/kamar.php' width=700 height=260></iframe>`)")
        q.wait_for_timeout(1500); teks_f = {}; url_f = {}
        for f in q.frames:
            if f == q.main_frame: continue
            idf = f.frame_element().get_attribute("id"); url_f[idf] = f.url
            try: teks_f[idf] = f.inner_text("body")
            except Exception: teks_f[idf] = ""
        ss(q, "SC-07"); c.close()
        kontrol = "KONTROL TAMPIL" in teks_f.get("k", ""); bocor = "Data Kamar" in teks_f.get("f", "")
        return f"Iframe kontrol tampil={kontrol} (harness valid); iframe aplikasi: {'terbuka' if bocor else 'diblokir browser (' + url_f.get('f', '?').split('//')[0] + ')'}", kontrol and not bocor
    tc("SC-07", K, "Integrity", "Clickjacking: halaman aplikasi tidak dapat ditanam di iframe situs lain", "Login Admin; halaman kontrol statis di server lain", "Tanam 2 iframe: halaman kontrol dan /kamar.php", "-", "Kontrol tampil; iframe aplikasi diblokir (X-Frame-Options/CSP)", klik)

    def cookie():
        c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); ck = [x for x in c.cookies() if x["name"] == "PHPSESSID"][0]
        js = q.evaluate("document.cookie"); c.close()
        return f"PHPSESSID httpOnly={ck['httpOnly']}, sameSite={ck['sameSite']}, secure={ck['secure']}; terbaca JavaScript={'PHPSESSID' in js}", ck["httpOnly"] and ck["sameSite"] in ("Lax", "Strict") and "PHPSESSID" not in js
    tc("SC-08", K, "Confidentiality", "Cookie session tidak terbaca JavaScript dan memakai SameSite", "Login Admin", "Baca cookie lewat API browser dan document.cookie", "-", "HttpOnly, SameSite=Lax/Strict (Secure hanya relevan di HTTPS)", cookie)

    def header():
        c = br.new_context(); q = c.new_page(); r = q.goto(B + "/login.php"); h = {k.lower(): v for k, v in r.headers.items()}; c.close()
        ada = {n: n in h for n in ("x-frame-options", "x-content-type-options", "content-security-policy", "referrer-policy")}
        return "Header: " + ", ".join(f"{k}={'ada' if v else 'tidak ada'}" for k, v in ada.items()), all(ada.values())
    tc("SC-09", K, "Integrity", "Header keamanan HTTP terpasang pada respons halaman", "-", "Baca header respons /login.php", "-", "X-Frame-Options, X-Content-Type-Options, CSP, Referrer-Policy", header)

    def kembali():
        c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/kamar.php")
        q.click("form[action='logout.php'] button[type=submit]"); q.wait_for_load_state(); q.go_back(); q.wait_for_timeout(600)
        tampil = "Data Kamar" in teks(q) and "A01" in teks(q); ss(q, "SC-10")
        q.reload(); q.wait_for_load_state(); aman = "login" in q.url; c.close()
        return f"Setelah logout lalu tombol Kembali: data admin terlihat dari cache={tampil}; setelah reload dialihkan ke login={aman}", (not tampil) and aman
    tc("SC-10", K, "Confidentiality", "Setelah logout, tombol Kembali tidak menampilkan data admin dari cache", "Login Admin", "Buka Data Kamar, Logout, klik Kembali browser", "-", "Data tidak tampil; reload ke login (Cache-Control no-store)", kembali)

    def fiksasi():
        c = br.new_context(); q = c.new_page(); q.goto(B + "/login.php"); a = [x["value"] for x in c.cookies() if x["name"] == "PHPSESSID"]
        masuk(q, "admin", "admin123"); b = [x["value"] for x in c.cookies() if x["name"] == "PHPSESSID"]; c.close()
        return f"ID session berubah setelah login={a != b}", a != b and bool(b)
    tc("SC-11", K, "Authenticity", "Session fixation: ID session baru setelah login", "-", "Bandingkan PHPSESSID sebelum dan sesudah login", "-", "ID berbeda", fiksasi)

    def generik():
        c = br.new_context(); q = c.new_page(); pesan = []
        for u, pw in (("tidak_ada_user", "x"), ("admin", "salah_banget")):
            masuk(q, u, pw); pesan.append(" ".join(q.locator(".pesan, .alert, .flash, .galat").all_inner_texts()) or " ".join(teks(q).split())[-90:])
        ss(q, "SC-12"); c.close()
        return f"Pesan user tak dikenal: '{pesan[0][:60]}'; pesan password salah: '{pesan[1][:60]}'", pesan[0] == pesan[1] and pesan[0] != ""
    tc("SC-12", K, "Confidentiality", "Pesan gagal login tidak membedakan username salah atau password salah", "-", "Login dengan user tak dikenal, lalu password salah", "-", "Pesan identik", generik)

    def brute():
        c = br.new_context(); q = c.new_page()
        for i in range(12): masuk(q, "admin", f"salah{i}")
        masuk(q, "admin", "admin123"); ok = "dashboard" in q.url; c.close()
        return f"12 login salah lewat UI lalu login benar: {'berhasil (tidak ada pembatasan)' if ok else 'ditolak (ada pembatasan)'}", not ok
    tc("SC-13", K, "Authenticity", "Pembatasan percobaan login (brute force)", "Akun admin", "12 kali login salah lalu login benar", "-", "Akun dibatasi sementara (SQA-D2)", brute)

    def berkas():
        c = br.new_context(); q = c.new_page(); terbuka = []; unduh = []
        q.on("download", lambda d: unduh.append(d.suggested_filename))
        for u in ("/database/db_kos.sql", "/tests/README.md", "/CHANGELOG.md"):
            n0 = len(unduh)
            try:
                r = q.goto(B + u)
                if r.status == 200: terbuka.append(u)
            except Exception as e:
                if "Download is starting" in str(e): terbuka.append(u + " (diunduh)")
        q.goto(B + "/tests/README.md"); ss(q, "SC-14"); c.close()
        return f"Berkas internal yang dapat dibuka di browser: {terbuka or 'tidak ada'}", not terbuka
    tc("SC-14", K, "Confidentiality", "Berkas internal tidak dapat dibuka lewat address bar", "-", "Ketik URL db_kos.sql, README, CHANGELOG", "-", "HTTP 403/404 (SQA-D3: .htaccess hanya efektif di Apache)", berkas)

    def galaturl():
        c = br.new_context(); q = c.new_page(); masuk(q, "admin", "admin123"); t = ""
        for u in ("/kamar.php?ubah=abc'%22", "/penghuni.php?ubah=99999999999999999999", "/pembayaran.php?sewa=-1"):
            q.goto(B + u); t += teks(q)
        c.close(); bocor = [x for x in ("SQLSTATE", "PDOException", "Stack trace", "Warning:", "Fatal error", "Notice:") if x in t]
        return f"Detail teknis pada 3 URL tak wajar: {bocor or 'tidak ada'}", not bocor
    tc("SC-15", K, "Confidentiality", "URL dengan parameter tak wajar tidak membocorkan detail teknis", "Login Admin", "Buka 3 URL dengan parameter aneh", "ubah=abc'\", ubah=99999999999999999999, sewa=-1", "Tidak ada pesan SQL/stack trace/warning", galaturl)
    ctx.close()
