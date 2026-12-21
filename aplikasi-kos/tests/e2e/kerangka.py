"""Kerangka pengujian UI/E2E dengan Playwright (Tugas 15, alat SQA: UI / E2E Testing).
Seluruh interaksi dilakukan lewat browser Chromium nyata; basis data hanya disiapkan (fixture) lewat SQL."""
import json, os, re, statistics, subprocess, sys, time
sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "blackbox"))
import jalankan_blackbox as bb  # noqa: E402  (hanya untuk reset_db / sql sebagai fixture)

B = bb.BASE                                   # server utama :8080
B_DBSALAH = bb.BASE_DB_SALAH                  # :8081 password DB salah
B_SUB = "http://127.0.0.1:8083/aplikasi-kos"  # aplikasi di subfolder
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
BUKTI = os.path.join(ROOT, "tests", "hasil", "e2e_bukti")
KELUARAN = os.path.join(ROOT, "tests", "hasil", "e2e_hasil.json")
HASIL = []
TOTAL_STATUS = {}


def tc(kode, kar, sub, deskripsi, pra, langkah, data, harapan, fn):
    """fn() -> (aktual:str, lulus: True|False|None). None = Blocked."""
    t0 = time.time()
    try:
        aktual, ok = fn()
    except Exception as e:
        aktual, ok = f"Galat pengujian: {type(e).__name__}: {str(e)[:160]}", False
    st = "Blocked" if ok is None else ("Pass" if ok else "Fail")
    HASIL.append(dict(id=kode, karakteristik=kar, sub=sub, deskripsi=deskripsi, precondition=pra, langkah=langkah,
                      data=data, expected=harapan, actual=aktual, status=st, detik=round(time.time() - t0, 1),
                      bukti=os.path.exists(os.path.join(BUKTI, kode + ".png"))))
    print(f"{st.upper():7} {kode} - {deskripsi}" + ("" if ok else f"  => {aktual}"))


def simpan():
    json.dump(HASIL, open(KELUARAN, "w"), ensure_ascii=False, indent=1)


def ss(page, kode, penuh=False):
    """Tangkapan layar bukti (satu per test case terpilih)."""
    page.screenshot(path=os.path.join(BUKTI, kode + ".png"), full_page=penuh)


def masuk(page, user, pw, base=B):
    page.goto(base + "/login.php")
    page.fill("input[name=username]", user); page.fill("input[name=password]", pw)
    page.click("button[type=submit]"); page.wait_for_load_state()


def F(aksi):  # form POST utama sebuah halaman
    return f"form[action='{aksi}'][method=post]"


def isi(page, aksi, data):
    for k, v in data.items():
        el = page.locator(f"{F(aksi)} [name={k}]")
        if el.evaluate("e => e.tagName") == "SELECT":
            val = page.evaluate("([s,t]) => { const o=[...document.querySelector(s).options].find(o=>o.text.includes(t)); return o ? o.value : null }", [f"{F(aksi)} [name={k}]", v])
            el.select_option(val)
        else:
            el.fill(str(v))


def kirim(page, aksi):
    page.click(f"{F(aksi)} button[type=submit]"); page.wait_for_load_state()


def teks(page):
    return page.inner_text("body")


def segar():
    bb.reset_db()


def timing(page):
    return page.evaluate("(() => { const n = performance.getEntriesByType('navigation')[0]; return [n.domContentLoadedEventEnd, n.loadEventEnd, n.transferSize]; })()")
