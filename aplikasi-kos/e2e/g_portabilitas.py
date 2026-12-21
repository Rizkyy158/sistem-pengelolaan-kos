from kerangka import *
K = "Portability"

def jalankan(br):
    segar()
    def sub():
        c = br.new_context(viewport={"width": 1280, "height": 720}); q = c.new_page(); masuk(q, "admin", "admin123", B_SUB)
        ok = "/aplikasi-kos/dashboard.php" in q.url
        warna = q.evaluate("getComputedStyle(document.querySelector('.sidebar')).backgroundColor"); css_ok = warna not in ("rgba(0, 0, 0, 0)", "transparent")
        q.click("nav a:has-text('Kamar')"); q.wait_for_load_state(); nav = "/aplikasi-kos/kamar.php" in q.url
        ss(q, "PT-01"); c.close()
        return f"Login di /aplikasi-kos: {ok}; CSS dimuat (warna sidebar {warna})={css_ok}; menu Kamar membuka halaman benar={nav}", ok and css_ok and nav
    tc("PT-01", K, "Installability", "Aplikasi berjalan dari subfolder (seperti htdocs/aplikasi-kos di XAMPP)", "Server dokumen akar di folder induk", "Login lewat /aplikasi-kos/login.php, klik menu Kamar", "-", "Redirect, CSS, dan menu memakai jalur yang benar", sub)

    def lokal():
        c = br.new_context(locale="en-US", timezone_id="America/New_York"); q = c.new_page(); masuk(q, "admin", "admin123"); q.goto(B + "/sewa.php")
        t = q.locator("tr:has-text('Siti')").inner_text(); ss(q, "PT-02"); c.close()
        return "Baris Siti pada browser berlokal en-US dan zona waktu New York: " + " ".join(t.split())[:90], "1 Okt 2026" in t and "Rp 1.600.000" in t
    tc("PT-02", K, "Adaptability", "Tampilan tanggal dan rupiah tidak bergantung pada lokal/zona waktu browser", "-", "Buka Sewa dengan locale en-US dan timezone America/New_York", "-", "Tanggal tetap '1 Okt 2026' dan 'Rp 1.600.000'", lokal)
