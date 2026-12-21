"""Suite UI/E2E Playwright untuk Tugas 15 (SQA, ISO/IEC 25010). Prasyarat: lihat tests/README.md."""
import collections, os, time
from playwright.sync_api import sync_playwright
from kerangka import *
import g_fungsional, g_performa_compat, g_usabilitas, g_reliabilitas, g_keamanan, g_portabilitas

if __name__ == "__main__":
    t0 = time.time()
    with sync_playwright() as pw:
        nama = os.environ.get('KOS_BROWSER', 'chromium'); br = getattr(pw, nama).launch(); g_performa_compat.pw_devices = pw.devices
        print("Chromium", br.version)
        for m in (g_fungsional, g_performa_compat, g_usabilitas, g_reliabilitas, g_keamanan, g_portabilitas): m.jalankan(br)
        br.close()
    segar(); simpan()
    c = collections.Counter(x["status"] for x in HASIL)
    print(f"\nRINGKASAN E2E: {len(HASIL)} test case | Pass {c['Pass']} | Fail {c['Fail']} | Blocked {c['Blocked']} | {time.time()-t0:.0f} detik")
    per = collections.defaultdict(collections.Counter)
    for x in HASIL: per[x["karakteristik"]][x["status"]] += 1
    for k, v in per.items(): print(f"  {k}: " + ", ".join(f"{s} {n}" for s, n in v.items()))
