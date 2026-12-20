"""
Black-Box Testing - Sistem Pengelolaan Data Penghuni dan Transaksi Sewa Kos

Penguji hanya memberi INPUT lewat HTTP (seperti browser) dan memeriksa OUTPUT
(halaman yang tampil dan isi database). Kode PHP tidak dibaca oleh skrip ini.
Ekspektasi tiap test case diturunkan dari SRS (FR, NFR, BR), bukan dari kode.

Teknik: EP  = Equivalence Partitioning
        BVA = Boundary Value Analysis
        DT  = Decision Table Testing
        UC  = Use Case Testing

Prasyarat : aplikasi berjalan di BASE, database db_kos dapat diakses lewat
            perintah `mysql -uroot` (untuk reset data dan memeriksa isi tabel).
Menjalankan: python3 tests/blackbox/jalankan_blackbox.py
"""
import html
import json
import os
import re
import subprocess
import sys

import requests

BASE = os.environ.get("KOS_BASE", "http://127.0.0.1:8080")
BASE_DB_SALAH = os.environ.get("KOS_BASE_DB_SALAH", "http://127.0.0.1:8081")
SQL_AWAL = os.path.join(os.path.dirname(__file__), "..", "..", "database", "db_kos.sql")
KELUARAN = os.path.join(os.path.dirname(__file__), "..", "hasil", "blackbox_hasil.json")

HASIL = []


# ----------------------------------------------------------------------
# Pembantu
# ----------------------------------------------------------------------
def sql(query):
    out = subprocess.run(["mysql", "-uroot", "db_kos", "-N", "-e", query], capture_output=True, text=True)
    return out.stdout.strip()


def reset_db():
    subprocess.run(f"mysql -uroot < {SQL_AWAL}", shell=True, check=True)


def teks(resp):
    """Teks yang terlihat pengguna (tanpa tag HTML)."""
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", resp.text)))


class Klien:
    """Satu 'browser': menyimpan cookie session dan token CSRF."""

    def __init__(self, base=BASE):
        self.base = base
        self.s = requests.Session()
        self._token = None

    def get(self, path, **kw):
        return self.s.get(self.base + path, allow_redirects=kw.pop("allow_redirects", True), **kw)

    def token(self):
        if self._token is None:
            r = self.get("/login.php") if "id_user" not in self.s.cookies.get_dict() and not self._login else self.get("/dashboard.php")
            m = re.search(r'name="token_csrf" value="([0-9a-f]+)"', r.text)
            if not m:
                r = self.get("/login.php")
                m = re.search(r'name="token_csrf" value="([0-9a-f]+)"', r.text)
            self._token = m.group(1)
        return self._token

    _login = False

    def post(self, path, data, csrf=True, allow_redirects=True):
        data = dict(data)
        if csrf:
            data["token_csrf"] = self._ambil_token(path)
        return self.s.post(self.base + path, data=data, allow_redirects=allow_redirects)

    def _ambil_token(self, path):
        # Token disimpan di session; ambil dari halaman yang memuat form.
        r = self.get("/login.php" if not self._login else "/kamar.php" if self._peran == "Admin" else "/halaman_penghuni.php")
        m = re.search(r'name="token_csrf" value="([0-9a-f]+)"', r.text)
        return m.group(1) if m else ""

    _peran = ""

    def masuk(self, user, pw):
        self.get("/login.php")
        r = self.post("/login.php", {"username": user, "password": pw})
        ok = "/login.php" not in r.url
        self._login = ok
        if ok:
            self._peran = "Admin" if "dashboard" in r.url else "Penghuni"
        return r


def admin():
    k = Klien()
    k.masuk("admin", "admin123")
    return k


def penghuni(user="budi.santoso", pw="penghuni123"):
    k = Klien()
    k.masuk(user, pw)
    return k


def ditolak(r):
    return r.status_code < 500 and ('pesan-galat' in r.text or 'class="galat"' in r.text)


def diterima(r):
    return r.status_code < 500 and 'pesan-sukses' in r.text


def cat(kode, teknik, fitur, input_, ekspektasi, fn):
    """Menjalankan satu test case dan mencatat hasil sebenarnya."""
    try:
        aktual, lulus = fn()
    except Exception as e:  # galat tak terduga = test case gagal
        aktual, lulus = f"Terjadi galat pada penguji: {e}", False
    HASIL.append({"kode": kode, "teknik": teknik, "fitur": fitur, "input": input_,
                  "ekspektasi": ekspektasi, "aktual": aktual, "hasil": "PASS" if lulus else "FAIL"})
    print(("PASS " if lulus else "FAIL ") + kode, "-", input_)


def kamar_form(nomor, tipe="Standar", harga="800000", status="Tersedia", id_kamar=""):
    return {"id_kamar": id_kamar, "nomor": nomor, "tipe": tipe, "harga": harga, "status": status}


def penghuni_form(nama="Uji Coba", nik="3578016501990001", no_hp="081200000001", alamat="Jl. Uji No. 1",
                  username="", password="", id_penghuni=""):
    return {"id_penghuni": id_penghuni, "nama": nama, "nik": nik, "no_hp": no_hp, "alamat": alamat,
            "username": username, "password": password}


def sewa_form(id_penghuni, id_kamar, mulai, selesai):
    return {"aksi": "simpan", "id_penghuni": id_penghuni, "id_kamar": id_kamar, "mulai": mulai, "selesai": selesai}


def bayar_form(id_sewa, tanggal="2026-12-01", nominal="100000", ket="Uji"):
    return {"id_sewa": id_sewa, "tanggal": tanggal, "nominal": nominal, "keterangan": ket}


def n(tabel, where="1=1"):
    return sql(f"select count(*) from {tabel} where {where}")


# ======================================================================
# 1. LOGIN  (FR-01 s.d. FR-04, NFR-03)  -  EP dan Decision Table
# ======================================================================
def grup_login():
    reset_db()
    T, F = "EP", "Login"

    def valid_admin():
        k = Klien(); r = k.masuk("admin", "admin123")
        return f"URL akhir {r.url.replace(BASE, '')}", r.url.endswith("dashboard.php")
    cat("BB-LG-01", T, F, "username=admin, password benar", "Masuk ke Dashboard Admin", valid_admin)

    def valid_penghuni():
        k = Klien(); r = k.masuk("budi.santoso", "penghuni123")
        return f"URL akhir {r.url.replace(BASE, '')}", r.url.endswith("halaman_penghuni.php")
    cat("BB-LG-02", T, F, "username=budi.santoso, password benar", "Masuk ke Halaman Penghuni", valid_penghuni)

    def salah():
        k = Klien(); r = k.masuk("admin", "salahsalah")
        return "Pesan: " + ("'Username atau password salah' tampil" if "Username atau password salah" in r.text else "tidak tampil"), \
            "Username atau password salah" in r.text and "/login.php" in r.url
    cat("BB-LG-03", "DT", F, "Username valid, password salah", "Ditolak, tetap di halaman login, pesan galat", salah)

    def tak_terdaftar():
        k = Klien(); r = k.masuk("tidakada", "admin123")
        return "Pesan galat tampil" if ditolak(r) else "Tidak ditolak", ditolak(r) and "/login.php" in r.url
    cat("BB-LG-04", "DT", F, "Username tidak terdaftar, password valid milik akun lain", "Ditolak dengan pesan galat", tak_terdaftar)

    def sama_sama_salah():
        k = Klien(); r = k.masuk("tidakada", "salah")
        return "Pesan galat tampil" if ditolak(r) else "Tidak ditolak", ditolak(r)
    cat("BB-LG-05", "DT", F, "Username tidak terdaftar, password salah", "Ditolak dengan pesan galat", sama_sama_salah)

    def user_kosong():
        k = Klien(); r = k.masuk("", "admin123")
        return "Pesan 'wajib diisi' tampil" if "wajib diisi" in r.text else "Tidak ada pesan", "wajib diisi" in r.text and "/login.php" in r.url
    cat("BB-LG-06", T, F, "Username kosong", "Ditolak, pesan username wajib diisi", user_kosong)

    def pw_kosong():
        k = Klien(); r = k.masuk("admin", "")
        return "Pesan 'wajib diisi' tampil" if "wajib diisi" in r.text else "Tidak ada pesan", "wajib diisi" in r.text and "/login.php" in r.url
    cat("BB-LG-07", T, F, "Password kosong", "Ditolak, pesan password wajib diisi", pw_kosong)

    def dua_kosong():
        k = Klien(); r = k.masuk("", "")
        return "Pesan 'wajib diisi' tampil" if "wajib diisi" in r.text else "Tidak ada pesan", "wajib diisi" in r.text
    cat("BB-LG-08", T, F, "Username dan password kosong", "Ditolak, pesan wajib diisi", dua_kosong)

    def sqli_user():
        k = Klien(); r = k.masuk("' OR '1'='1' -- ", "apa saja")
        return "Tidak login" if "/login.php" in r.url else "BERHASIL LOGIN (celah)", "/login.php" in r.url and r.status_code < 500
    cat("BB-LG-09", "EP", F, "Username berisi SQL injection ' OR '1'='1' --", "Ditolak, tidak ada akses", sqli_user)

    def sqli_pw():
        k = Klien(); r = k.masuk("admin", "' OR '1'='1")
        return "Tidak login" if "/login.php" in r.url else "BERHASIL LOGIN (celah)", "/login.php" in r.url and r.status_code < 500
    cat("BB-LG-10", "EP", F, "Password berisi SQL injection ' OR '1'='1", "Ditolak, tidak ada akses", sqli_pw)

    def pw_spasi():
        k = Klien(); r = k.masuk("admin", "admin123 ")
        return "Tidak login" if "/login.php" in r.url else "Login berhasil", "/login.php" in r.url
    cat("BB-LG-11", "BVA", F, "Password benar ditambah spasi di akhir ('admin123 ')", "Ditolak (password harus sama persis)", pw_spasi)

    def hash_db():
        h = sql("select password from user where username='admin'")
        return f"Awal hash: {h[:7]}", h.startswith("$2y$") and "admin123" not in h
    cat("BB-LG-12", "EP", F, "Periksa kolom password di database", "Berupa hash, bukan teks biasa (NFR-03)", hash_db)

    def logout():
        k = admin(); k.post("/logout.php", {})
        r = k.get("/dashboard.php")
        return f"Setelah logout, /dashboard.php -> {r.url.replace(BASE, '')}", "/login.php" in r.url
    cat("BB-LG-13", "UC", F, "Admin login lalu klik Keluar, lalu buka Dashboard", "Diarahkan ke halaman login (FR-04)", logout)

    def logout_get():
        k = admin(); k.get("/logout.php")
        r = k.get("/dashboard.php")
        return f"Setelah GET /logout.php, /dashboard.php -> {r.url.replace(BASE, '')}", r.url.endswith("dashboard.php")
    cat("BB-LG-14", "EP", F, "Membuka /logout.php lewat tautan biasa (GET) tanpa token", "Tidak logout (pencegahan CSRF logout)", logout_get)

    def sudah_login_buka_login():
        k = admin(); r = k.get("/login.php")
        return f"URL akhir {r.url.replace(BASE, '')}", r.url.endswith("dashboard.php")
    cat("BB-LG-15", "UC", F, "Admin yang sudah login membuka /login.php lagi", "Diarahkan ke Dashboard", sudah_login_buka_login)


# ======================================================================
# 2. DATA KAMAR  (FR-05 s.d. FR-08)  -  EP dan BVA
# ======================================================================
def grup_kamar():
    reset_db()
    a = admin()

    def tambah(kode, teknik, input_, form, harapan_ok, ekspektasi):
        def uji():
            sebelum = int(n("kamar"))
            r = a.post("/kamar.php", form)
            sesudah = int(n("kamar"))
            if r.status_code >= 500:
                return f"HTTP {r.status_code} (galat server)", False
            if harapan_ok:
                return f"Jumlah kamar {sebelum}->{sesudah}; " + ("pesan sukses" if diterima(r) else "tanpa pesan sukses"), sesudah == sebelum + 1 and diterima(r)
            return f"Jumlah kamar {sebelum}->{sesudah}; " + ("pesan galat tampil" if ditolak(r) else "tanpa pesan galat"), sesudah == sebelum and ditolak(r)
        cat(kode, teknik, "Data Kamar", input_, ekspektasi, uji)

    # nomor kamar (maks 10 karakter)
    tambah("BB-KM-01", "EP", "Nomor 'E01', data lain valid", kamar_form("E01"), True, "Kamar tersimpan (FR-05)")
    tambah("BB-KM-02", "EP", "Nomor kosong", kamar_form(""), False, "Ditolak")
    tambah("BB-KM-03", "BVA", "Nomor 10 karakter (batas atas)", kamar_form("ABCDEFGHIJ"), True, "Tersimpan")
    tambah("BB-KM-04", "BVA", "Nomor 11 karakter (di atas batas)", kamar_form("ABCDEFGHIJK"), False, "Ditolak")
    tambah("BB-KM-05", "EP", "Nomor sama dengan kamar yang ada ('A01')", kamar_form("A01"), False, "Ditolak (nomor unik)")
    tambah("BB-KM-06", "EP", "Nomor sama dengan huruf kecil ('a01')", kamar_form("a01"), False, "Ditolak (A01 dan a01 dianggap sama)")
    # tipe (maks 30)
    tambah("BB-KM-07", "EP", "Tipe kosong", kamar_form("F01", tipe=""), False, "Ditolak")
    tambah("BB-KM-08", "BVA", "Tipe 30 karakter", kamar_form("F02", tipe="T" * 30), True, "Tersimpan")
    tambah("BB-KM-09", "BVA", "Tipe 31 karakter", kamar_form("F03", tipe="T" * 31), False, "Ditolak")
    # harga (angka bulat > 0, maks 9 digit)
    tambah("BB-KM-10", "BVA", "Harga 1 (batas bawah valid)", kamar_form("G01", harga="1"), True, "Tersimpan")
    tambah("BB-KM-11", "BVA", "Harga 0", kamar_form("G02", harga="0"), False, "Ditolak")
    tambah("BB-KM-12", "BVA", "Harga -1500", kamar_form("G03", harga="-1500"), False, "Ditolak")
    tambah("BB-KM-13", "EP", "Harga berisi huruf 'abc'", kamar_form("G04", harga="abc"), False, "Ditolak")
    tambah("BB-KM-14", "BVA", "Harga 999999999 (9 digit, batas atas)", kamar_form("G05", harga="999999999"), True, "Tersimpan")
    tambah("BB-KM-15", "BVA", "Harga 1000000000 (10 digit)", kamar_form("G06", harga="1000000000"), False, "Ditolak")
    tambah("BB-KM-16", "EP", "Harga desimal '1200.50'", kamar_form("G07", harga="1200.50"), False, "Ditolak")
    tambah("BB-KM-17", "EP", "Harga kosong", kamar_form("G08", harga=""), False, "Ditolak")
    # status
    tambah("BB-KM-18", "EP", "Status 'Perbaikan' saat tambah", kamar_form("H01", status="Perbaikan"), True, "Tersimpan dengan status Perbaikan (FR-08)")
    tambah("BB-KM-19", "EP", "Status di luar daftar ('Rusak') lewat pengiriman langsung", kamar_form("H02", status="Rusak"), False, "Ditolak")

    def xss():
        a.post("/kamar.php", kamar_form("X01", tipe="<script>alert(1)</script>"))
        r = a.get("/kamar.php")
        aman = "<script>alert(1)</script>" not in r.text and "&lt;script&gt;" in r.text
        return "Tag ditampilkan sebagai teks" if aman else "Tag script lolos ke HTML", aman
    cat("BB-KM-20", "EP", "Data Kamar", "Tipe berisi tag <script>", "Tampil sebagai teks biasa (tidak dieksekusi)", xss)

    # ubah
    def ubah_harga():
        a.post("/kamar.php", kamar_form("B01", tipe="AC", harga="1300000", status="Tersedia", id_kamar="3"))
        h = sql("select harga from kamar where id_kamar=3")
        return f"Harga di database = {h}", h.startswith("1300000")
    cat("BB-KM-21", "EP", "Data Kamar", "Ubah harga kamar B01 menjadi 1300000", "Tersimpan (FR-06)", ubah_harga)

    def ubah_nomor_ganda():
        r = a.post("/kamar.php", kamar_form("A01", id_kamar="3"))
        nomor = sql("select nomor from kamar where id_kamar=3")
        return f"Nomor kamar 3 tetap {nomor}", ditolak(r) and nomor == "B01"
    cat("BB-KM-22", "EP", "Data Kamar", "Ubah nomor kamar B01 menjadi 'A01' (sudah dipakai)", "Ditolak, nomor tidak berubah", ubah_nomor_ganda)

    def ubah_nomor_sendiri():
        r = a.post("/kamar.php", kamar_form("B01", tipe="AC", harga="1300000", status="Tersedia", id_kamar="3"))
        return "Tersimpan tanpa dianggap ganda" if diterima(r) else "Ditolak", diterima(r)
    cat("BB-KM-23", "EP", "Data Kamar", "Simpan ulang kamar B01 tanpa mengubah nomor", "Diterima (bukan dianggap ganda)", ubah_nomor_sendiri)

    def status_kamar_disewa():
        r = a.post("/kamar.php", kamar_form("A01", harga="800000", status="Perbaikan", id_kamar="1"))
        st = sql("select status from kamar where id_kamar=1")
        return f"Status A01 tetap {st}", ditolak(r) and st == "Terisi"
    cat("BB-KM-24", "DT", "Data Kamar", "Ubah status kamar A01 (sedang disewa) menjadi Perbaikan", "Ditolak, status tetap Terisi (BR-01, BR-07)", status_kamar_disewa)

    def status_siklus():
        a.post("/kamar.php", kamar_form("B01", tipe="AC", harga="1300000", status="Perbaikan", id_kamar="3"))
        s1 = sql("select status from kamar where id_kamar=3")
        a.post("/kamar.php", kamar_form("B01", tipe="AC", harga="1300000", status="Tersedia", id_kamar="3"))
        s2 = sql("select status from kamar where id_kamar=3")
        return f"Status: {s1} lalu {s2}", s1 == "Perbaikan" and s2 == "Tersedia"
    cat("BB-KM-25", "EP", "Data Kamar", "Ubah status B01: Tersedia -> Perbaikan -> Tersedia", "Status berubah sesuai pilihan (FR-08)", status_siklus)

    def ubah_id_tak_ada():
        r = a.post("/kamar.php", kamar_form("Q99", id_kamar="9999"))
        return "Pesan galat tampil" if ditolak(r) else "Tidak ditolak", ditolak(r) and n("kamar", "nomor='Q99'") == "0"
    cat("BB-KM-26", "EP", "Data Kamar", "Ubah kamar dengan id yang tidak ada (9999)", "Ditolak, tidak ada data baru", ubah_id_tak_ada)

    def daftar():
        r = a.get("/kamar.php")
        return "A01, A02, B01 tampil dengan statusnya", all(x in r.text for x in ["A01", "A02", "B01", "Terisi", "Tersedia"])
    cat("BB-KM-27", "UC", "Data Kamar", "Buka halaman Data Kamar", "Daftar kamar dan statusnya tampil (FR-07)", daftar)


# ======================================================================
# 3. DATA PENGHUNI  (FR-09 s.d. FR-12)  -  EP dan BVA
# ======================================================================
def grup_penghuni():
    reset_db()
    a = admin()

    def tambah(kode, teknik, input_, form, harapan_ok, ekspektasi):
        def uji():
            sebelum = int(n("penghuni"))
            r = a.post("/penghuni.php", form)
            sesudah = int(n("penghuni"))
            if r.status_code >= 500:
                return f"HTTP {r.status_code} (galat server)", False
            if harapan_ok:
                return f"Jumlah penghuni {sebelum}->{sesudah}", sesudah == sebelum + 1 and diterima(r)
            return f"Jumlah penghuni {sebelum}->{sesudah}; " + ("pesan galat tampil" if ditolak(r) else "tanpa pesan galat"), sesudah == sebelum and ditolak(r)
        cat(kode, teknik, "Data Penghuni", input_, ekspektasi, uji)

    seq = iter(range(1, 1000))

    def nik():
        return "35780165019" + f"{next(seq):05d}"

    def hp():
        return "0812" + f"{next(seq):08d}"

    tambah("BB-PH-01", "EP", "Semua isian valid", penghuni_form(nik=nik(), no_hp=hp()), True, "Tersimpan (FR-09)")
    tambah("BB-PH-02", "EP", "Nama kosong", penghuni_form(nama="", nik=nik(), no_hp=hp()), False, "Ditolak")
    tambah("BB-PH-03", "BVA", "Nama 100 karakter", penghuni_form(nama="N" * 100, nik=nik(), no_hp=hp()), True, "Tersimpan")
    tambah("BB-PH-04", "BVA", "Nama 101 karakter", penghuni_form(nama="N" * 101, nik=nik(), no_hp=hp()), False, "Ditolak")
    # NIK = 16 digit
    tambah("BB-PH-05", "BVA", "NIK 15 digit", penghuni_form(nik="357801650199001", no_hp=hp()), False, "Ditolak")
    tambah("BB-PH-06", "BVA", "NIK 16 digit", penghuni_form(nik=nik(), no_hp=hp()), True, "Tersimpan")
    tambah("BB-PH-07", "BVA", "NIK 17 digit", penghuni_form(nik="35780165019900012", no_hp=hp()), False, "Ditolak")
    tambah("BB-PH-08", "EP", "NIK berisi huruf (16 karakter)", penghuni_form(nik="35780165019900AB", no_hp=hp()), False, "Ditolak")
    tambah("BB-PH-09", "EP", "NIK sama dengan penghuni lain (3174012501040001)", penghuni_form(nik="3174012501040001", no_hp=hp()), False, "Ditolak (NIK unik)")
    tambah("BB-PH-10", "EP", "NIK diawali angka 0 ('0123456789012345')", penghuni_form(nik="0123456789012345", no_hp=hp()), True, "Tersimpan, angka 0 di depan tidak hilang")
    # Nomor HP = 9..15 digit
    tambah("BB-PH-11", "BVA", "Nomor HP 8 digit", penghuni_form(nik=nik(), no_hp="08123456"), False, "Ditolak")
    tambah("BB-PH-12", "BVA", "Nomor HP 9 digit", penghuni_form(nik=nik(), no_hp="081234567"), True, "Tersimpan")
    tambah("BB-PH-13", "BVA", "Nomor HP 15 digit", penghuni_form(nik=nik(), no_hp="081234567890123"), True, "Tersimpan")
    tambah("BB-PH-14", "BVA", "Nomor HP 16 digit", penghuni_form(nik=nik(), no_hp="0812345678901234"), False, "Ditolak")
    tambah("BB-PH-15", "EP", "Nomor HP berawalan '+62'", penghuni_form(nik=nik(), no_hp="+62812345678"), False, "Ditolak (hanya angka)")
    tambah("BB-PH-16", "EP", "Nomor HP berisi huruf", penghuni_form(nik=nik(), no_hp="08123abc89"), False, "Ditolak")
    # Alamat (maks 255)
    tambah("BB-PH-17", "EP", "Alamat kosong", penghuni_form(nik=nik(), no_hp=hp(), alamat=""), False, "Ditolak")
    tambah("BB-PH-18", "BVA", "Alamat 255 karakter", penghuni_form(nik=nik(), no_hp=hp(), alamat="A" * 255), True, "Tersimpan")
    tambah("BB-PH-19", "BVA", "Alamat 256 karakter", penghuni_form(nik=nik(), no_hp=hp(), alamat="A" * 256), False, "Ditolak")
    # Akun login (opsional; username 4-30, password min 6)
    tambah("BB-PH-20", "BVA", "Username 3 karakter + password valid", penghuni_form(nik=nik(), no_hp=hp(), username="abc", password="rahasia1"), False, "Ditolak")
    tambah("BB-PH-21", "BVA", "Username 4 karakter + password valid", penghuni_form(nik=nik(), no_hp=hp(), username="abcd", password="rahasia1"), True, "Tersimpan beserta akun")
    tambah("BB-PH-22", "BVA", "Username 30 karakter", penghuni_form(nik=nik(), no_hp=hp(), username="u" * 30, password="rahasia1"), True, "Tersimpan beserta akun")
    tambah("BB-PH-23", "BVA", "Username 31 karakter", penghuni_form(nik=nik(), no_hp=hp(), username="u" * 31, password="rahasia1"), False, "Ditolak")
    tambah("BB-PH-24", "EP", "Username berisi spasi ('ab cd')", penghuni_form(nik=nik(), no_hp=hp(), username="ab cd", password="rahasia1"), False, "Ditolak")
    tambah("BB-PH-25", "DT", "Username diisi, password kosong", penghuni_form(nik=nik(), no_hp=hp(), username="tanpapw"), False, "Ditolak")
    tambah("BB-PH-26", "DT", "Password diisi, username kosong", penghuni_form(nik=nik(), no_hp=hp(), password="rahasia1"), False, "Ditolak")
    tambah("BB-PH-27", "BVA", "Password 5 karakter", penghuni_form(nik=nik(), no_hp=hp(), username="pendek5", password="12345"), False, "Ditolak")
    tambah("BB-PH-28", "BVA", "Password 6 karakter", penghuni_form(nik=nik(), no_hp=hp(), username="pas6kar", password="123456"), True, "Tersimpan")
    tambah("BB-PH-29", "EP", "Username sama dengan akun lain ('admin')", penghuni_form(nik=nik(), no_hp=hp(), username="admin", password="rahasia1"), False, "Ditolak (username unik)")

    def akun_baru_login():
        k = Klien(); r = k.masuk("pas6kar", "123456")
        return f"URL akhir {r.url.replace(BASE, '')}", r.url.endswith("halaman_penghuni.php")
    cat("BB-PH-30", "UC", "Data Penghuni", "Login memakai akun yang baru dibuat Admin (BB-PH-28)", "Masuk ke Halaman Penghuni", akun_baru_login)

    def ubah_penghuni():
        a.post("/penghuni.php", penghuni_form(nama="Rizky R.", nik="3201031207020003", no_hp="087712345678", alamat="Jl. Baru 9", id_penghuni="3"))
        row = sql("select nama,alamat from penghuni where id_penghuni=3")
        return f"Database: {row}", "Rizky R." in row and "Jl. Baru 9" in row
    cat("BB-PH-31", "EP", "Data Penghuni", "Ubah nama dan alamat penghuni Rizky", "Tersimpan (FR-10)", ubah_penghuni)

    def ubah_nik_ganda():
        r = a.post("/penghuni.php", penghuni_form(nama="Rizky R.", nik="3174012501040001", no_hp="087712345678", alamat="x", id_penghuni="3"))
        v = sql("select nik from penghuni where id_penghuni=3")
        return f"NIK Rizky tetap {v}", ditolak(r) and v == "3201031207020003"
    cat("BB-PH-32", "EP", "Data Penghuni", "Ubah NIK Rizky menjadi NIK milik Budi", "Ditolak, NIK tidak berubah", ubah_nik_ganda)

    def reset_password():
        a.post("/penghuni.php", penghuni_form(nama="Budi Santoso", nik="3174012501040001", no_hp="081234567890", alamat="Jl. Melati No. 5, Jakarta", password="baruBaru1", id_penghuni="1"))
        lama = Klien(); r1 = lama.masuk("budi.santoso", "penghuni123")
        baru = Klien(); r2 = baru.masuk("budi.santoso", "baruBaru1")
        return f"Password lama: {'ditolak' if '/login.php' in r1.url else 'masih bisa'}; baru: {'bisa' if '/login.php' not in r2.url else 'ditolak'}", \
            "/login.php" in r1.url and "/login.php" not in r2.url
    cat("BB-PH-33", "UC", "Data Penghuni", "Admin mengisi password baru pada penghuni yang sudah punya akun", "Password lama tidak berlaku, yang baru berlaku", reset_password)

    # Pencarian (FR-11)
    def cari(kode, teknik, input_, q, harapan, ekspektasi):
        def uji():
            r = a.get("/penghuni.php", params={"q": q})
            tbl = r.text.split("<tbody>")[-1] if "<tbody>" in r.text else r.text
            nama = [x for x in ["Budi Santoso", "Siti Rahma", "Rizky"] if x in tbl]
            ada_kosong = "Data tidak ditemukan" in r.text
            aktual = f"Hasil: {', '.join(nama) if nama else '-'}" + ("; pesan 'Data tidak ditemukan'" if ada_kosong else "")
            return aktual, harapan(nama, ada_kosong)
        cat(kode, teknik, "Data Penghuni", input_, ekspektasi, uji)

    cari("BB-PH-34", "EP", "Cari nama lengkap 'Siti Rahma'", "Siti Rahma", lambda nm, k: nm == ["Siti Rahma"], "Hanya Siti")
    cari("BB-PH-35", "EP", "Cari sebagian nama 'bud'", "bud", lambda nm, k: nm == ["Budi Santoso"], "Budi muncul")
    cari("BB-PH-36", "EP", "Cari dengan huruf besar 'BUDI'", "BUDI", lambda nm, k: nm == ["Budi Santoso"], "Budi muncul (tidak peka huruf besar)")
    cari("BB-PH-37", "EP", "Cari sebagian nomor HP '0856'", "0856", lambda nm, k: nm == ["Siti Rahma"], "Siti muncul")
    cari("BB-PH-38", "EP", "Cari kata yang tidak ada 'zzzz'", "zzzz", lambda nm, k: nm == [] and k, "Pesan 'Data tidak ditemukan'")
    cari("BB-PH-39", "EP", "Kata kunci kosong", "", lambda nm, k: len(nm) == 3, "Semua penghuni tampil")
    cari("BB-PH-40", "EP", "Kata kunci SQL injection \"' OR '1'='1\"", "' OR '1'='1", lambda nm, k: nm == [], "Tidak ada data bocor")
    cari("BB-PH-41", "EP", "Kata kunci '%' (karakter khusus)", "%", lambda nm, k: nm == [] and k, "Dicari apa adanya: tidak ada penghuni bernama '%'")
    cari("BB-PH-42", "EP", "Kata kunci '_' (karakter khusus)", "_", lambda nm, k: nm == [] and k, "Dicari apa adanya: tidak ada penghuni bernama '_'")

    def xss():
        a.post("/penghuni.php", penghuni_form(nama="<img src=x onerror=alert(1)>", nik="3578016501991111", no_hp="081200009999"))
        r = a.get("/penghuni.php")
        aman = "<img src=x" not in r.text
        return "Tag ditampilkan sebagai teks" if aman else "Tag lolos ke HTML", aman
    cat("BB-PH-43", "EP", "Data Penghuni", "Nama berisi tag <img onerror=...>", "Tampil sebagai teks biasa", xss)


# ======================================================================
# 4. TRANSAKSI SEWA & CHECK-OUT  (FR-13 s.d. FR-18, BR-01 s.d. BR-03, BR-07)
# ======================================================================
def grup_sewa():
    a = admin()

    def buat(kode, teknik, input_, form, harapan_ok, ekspektasi, total=None, siapkan=None):
        def uji():
            reset_db()
            if siapkan:
                siapkan()
            sebelum = int(n("sewa"))
            r = a.post("/sewa.php", form)
            sesudah = int(n("sewa"))
            if r.status_code >= 500:
                return f"HTTP {r.status_code} (galat server, halaman error)", False
            if harapan_ok:
                tot = sql("select total from sewa order by id_sewa desc limit 1").split(".")[0]
                kamar = sql(f"select status from kamar where id_kamar={form['id_kamar']}")
                ok = sesudah == sebelum + 1 and kamar == "Terisi" and (total is None or tot == str(total))
                return f"Sewa {sebelum}->{sesudah}; total={tot}; status kamar={kamar}", ok
            return f"Sewa {sebelum}->{sesudah}; " + ("pesan galat tampil" if ditolak(r) else "tanpa pesan galat"), sesudah == sebelum and ditolak(r)
        cat(kode, teknik, "Transaksi Sewa", input_, ekspektasi, uji)

    # Tanggal (BR-03). Kamar 3 = B01 harga 1.200.000/bulan
    buat("BB-SW-01", "BVA", "Selesai = mulai (2027-01-01)", sewa_form(3, 3, "2027-01-01", "2027-01-01"), False, "Ditolak (selesai harus setelah mulai)")
    buat("BB-SW-02", "BVA", "Selesai 1 hari sebelum mulai", sewa_form(3, 3, "2027-01-02", "2027-01-01"), False, "Ditolak")
    buat("BB-SW-03", "BVA", "Selesai 1 hari setelah mulai", sewa_form(3, 3, "2027-01-01", "2027-01-02"), True, "Diterima, total = 1 bulan = 1.200.000", total=1200000)
    buat("BB-SW-04", "BVA", "Tepat 1 bulan (1 Jan - 1 Feb)", sewa_form(3, 3, "2027-01-01", "2027-02-01"), True, "Total = 1 bulan = 1.200.000", total=1200000)
    buat("BB-SW-05", "BVA", "1 bulan lebih 1 hari (1 Jan - 2 Feb)", sewa_form(3, 3, "2027-01-01", "2027-02-02"), True, "Total = 2 bulan = 2.400.000", total=2400000)
    buat("BB-SW-06", "BVA", "Tepat 3 bulan (1 Jan - 1 Apr)", sewa_form(3, 3, "2027-01-01", "2027-04-01"), True, "Total = 3.600.000", total=3600000)
    buat("BB-SW-07", "BVA", "Tepat 12 bulan", sewa_form(3, 3, "2027-01-01", "2028-01-01"), True, "Total = 14.400.000", total=14400000)
    buat("BB-SW-08", "EP", "Tanggal mulai kosong", sewa_form(3, 3, "", "2027-02-01"), False, "Ditolak")
    buat("BB-SW-09", "EP", "Tanggal selesai kosong", sewa_form(3, 3, "2027-01-01", ""), False, "Ditolak")
    buat("BB-SW-10", "EP", "Tanggal tidak ada di kalender (2027-02-30)", sewa_form(3, 3, "2027-02-30", "2027-04-01"), False, "Ditolak")
    buat("BB-SW-11", "EP", "Format tanggal salah (31-12-2027)", sewa_form(3, 3, "31-12-2027", "2028-01-31"), False, "Ditolak")
    buat("BB-SW-12", "BVA", "Masa sewa sangat panjang (2027-01-01 s.d. 9999-12-31)", sewa_form(3, 3, "2027-01-01", "9999-12-31"), False, "Ditolak dengan pesan galat, bukan halaman error")
    buat("BB-SW-13", "BVA", "Masa sewa 100 tahun (2027-01-01 s.d. 2127-01-01)", sewa_form(3, 3, "2027-01-01", "2127-01-01"), True, "Diterima, total 1.200 bulan = 1.440.000.000 (SRS tidak membatasi lama sewa; masih muat di kolom total)", total=1440000000)

    # Decision table: penghuni valid? x status kamar x tanggal valid?
    buat("BB-SW-14", "DT", "R1: penghuni valid, kamar Tersedia, tanggal valid", sewa_form(3, 3, "2027-01-01", "2027-04-01"), True, "Disimpan; kamar menjadi Terisi (FR-16)", total=3600000)
    buat("BB-SW-15", "DT", "R2: penghuni valid, kamar Terisi (A01), tanggal valid", sewa_form(3, 1, "2027-01-01", "2027-04-01"), False, "Ditolak (BR-02)")
    buat("BB-SW-16", "DT", "R3: penghuni valid, kamar Perbaikan, tanggal valid", sewa_form(3, 3, "2027-01-01", "2027-04-01"), False, "Ditolak (BR-02)",
         siapkan=lambda: sql("update kamar set status='Perbaikan' where id_kamar=3"))
    buat("BB-SW-17", "DT", "R4: penghuni tidak ada (id 999), kamar Tersedia", sewa_form(999, 3, "2027-01-01", "2027-04-01"), False, "Ditolak")
    buat("BB-SW-18", "DT", "R5: kamar tidak ada (id 999)", sewa_form(3, 999, "2027-01-01", "2027-04-01"), False, "Ditolak")
    buat("BB-SW-19", "DT", "R6: penghuni belum dipilih", sewa_form("", 3, "2027-01-01", "2027-04-01"), False, "Ditolak")
    buat("BB-SW-20", "DT", "R7: kamar belum dipilih", sewa_form(3, "", "2027-01-01", "2027-04-01"), False, "Ditolak")
    buat("BB-SW-21", "DT", "R8: penghuni sudah punya sewa aktif, kamar lain Tersedia", sewa_form(1, 3, "2027-01-01", "2027-04-01"), True, "Diterima (SRS tidak melarang satu penghuni menyewa lebih dari satu kamar)", total=3600000)

    def dua_kali():
        reset_db()
        a.post("/sewa.php", sewa_form(3, 3, "2027-01-01", "2027-04-01"))
        r = a.post("/sewa.php", sewa_form(1, 3, "2027-02-01", "2027-05-01"))
        aktif = n("sewa", "id_kamar=3 and status_sewa='Aktif'")
        return f"Sewa aktif kamar B01 = {aktif}", aktif == "1" and ditolak(r)
    cat("BB-SW-22", "DT", "Transaksi Sewa", "Dua transaksi berurutan untuk kamar B01", "Yang kedua ditolak; hanya satu sewa aktif per kamar (BR-01)", dua_kali)

    def form_hanya_tersedia():
        reset_db()
        r = a.get("/sewa.php")
        opsi = re.findall(r'<option value="(\d+)"[^>]*>([^<]+)</option>', r.text.split('id="id_kamar"')[1].split("</select>")[0])
        nama = [o[1] for o in opsi]
        return f"Pilihan kamar: {nama}", nama == ["B01 - AC"]
    cat("BB-SW-23", "DT", "Transaksi Sewa", "Buka form transaksi (A01, A02 Terisi; B01 Tersedia)", "Pilihan kamar hanya B01 (BR-02)", form_hanya_tersedia)

    # Check-out (FR-17, FR-18, BR-07)
    def checkout_ok():
        reset_db()
        r = a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "1"})
        st, km = sql("select status_sewa from sewa where id_sewa=1"), sql("select status from kamar where id_kamar=1")
        return f"Sewa 1 = {st}; kamar A01 = {km}", st == "Selesai" and km == "Tersedia" and diterima(r)
    cat("BB-SW-24", "EP", "Check-out", "Check-out sewa aktif milik Budi (A01)", "Sewa Selesai dan kamar A01 Tersedia (FR-17, FR-18, BR-07)", checkout_ok)

    def checkout_belum_lunas():
        reset_db()
        r = a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "2"})
        return f"Sewa 2 (Belum Lunas) = {sql('select status_sewa from sewa where id_sewa=2')}", sql("select status_sewa from sewa where id_sewa=2") == "Selesai"
    cat("BB-SW-25", "EP", "Check-out", "Check-out sewa Siti yang masih Belum Lunas", "Diperbolehkan (SRS tidak melarang)", checkout_belum_lunas)

    def checkout_dua_kali():
        reset_db()
        a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "1"})
        r = a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "1"})
        return "Pesan galat tampil" if ditolak(r) else "Tidak ditolak", ditolak(r)
    cat("BB-SW-26", "EP", "Check-out", "Check-out ulang pada sewa yang sudah Selesai", "Ditolak dengan pesan", checkout_dua_kali)

    def checkout_tak_ada():
        r = a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "9999"})
        return "Pesan galat tampil" if ditolak(r) else f"HTTP {r.status_code}", ditolak(r)
    cat("BB-SW-27", "EP", "Check-out", "Check-out id sewa yang tidak ada (9999)", "Ditolak dengan pesan", checkout_tak_ada)

    def checkout_huruf():
        r = a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "abc"})
        return f"HTTP {r.status_code}; " + ("pesan galat tampil" if ditolak(r) else "tanpa pesan"), ditolak(r)
    cat("BB-SW-28", "EP", "Check-out", "Check-out dengan id berisi huruf 'abc'", "Ditolak, tidak terjadi galat server", checkout_huruf)

    def sewa_ulang():
        reset_db()
        a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "1"})
        r = a.post("/sewa.php", sewa_form(3, 1, "2027-01-01", "2027-02-01"))
        km = sql("select status from kamar where id_kamar=1")
        return f"Kamar A01 setelah disewa ulang = {km}", diterima(r) and km == "Terisi" and n("sewa", "id_kamar=1") == "2"
    cat("BB-SW-29", "UC", "Check-out", "Check-out A01 lalu A01 disewa penghuni lain", "Diterima; riwayat sewa lama tetap ada (BR-07)", sewa_ulang)


# ======================================================================
# 5. PEMBAYARAN  (FR-19, FR-20, BR-04, BR-05)
# ======================================================================
def grup_pembayaran():
    a = admin()

    def bayar(kode, teknik, input_, form, harapan_ok, ekspektasi, setelah=None):
        def uji():
            reset_db()
            sebelum = int(n("pembayaran"))
            r = a.post("/pembayaran.php", form)
            sesudah = int(n("pembayaran"))
            if r.status_code >= 500:
                return f"HTTP {r.status_code} (galat server)", False
            if harapan_ok:
                tambahan = ""
                ok = sesudah == sebelum + 1 and diterima(r)
                if setelah:
                    st = re.search(r"Status pembayaran: ([A-Za-z ]+)\.", teks(r))
                    st = st.group(1).strip() if st else "?"
                    tambahan = f"; status = {st}"
                    ok = ok and st == setelah
                return f"Pembayaran {sebelum}->{sesudah}{tambahan}", ok
            return f"Pembayaran {sebelum}->{sesudah}; " + ("pesan galat tampil" if ditolak(r) else "tanpa pesan galat"), sesudah == sebelum and ditolak(r)
        cat(kode, teknik, "Pembayaran", input_, ekspektasi, uji)

    # nominal
    bayar("BB-PB-01", "BVA", "Nominal 1 (batas bawah valid)", bayar_form(2, nominal="1"), True, "Tersimpan (FR-19)")
    bayar("BB-PB-02", "BVA", "Nominal 0", bayar_form(2, nominal="0"), False, "Ditolak")
    bayar("BB-PB-03", "BVA", "Nominal -50000", bayar_form(2, nominal="-50000"), False, "Ditolak")
    bayar("BB-PB-04", "EP", "Nominal berisi huruf", bayar_form(2, nominal="seratus"), False, "Ditolak")
    bayar("BB-PB-05", "EP", "Nominal kosong", bayar_form(2, nominal=""), False, "Ditolak")
    bayar("BB-PB-06", "BVA", "Nominal 999999999 (9 digit)", bayar_form(2, nominal="999999999"), True, "Tersimpan")
    bayar("BB-PB-07", "BVA", "Nominal 1000000000 (10 digit)", bayar_form(2, nominal="1000000000"), False, "Ditolak")
    bayar("BB-PB-08", "EP", "Nominal desimal '100000.5'", bayar_form(2, nominal="100000.5"), False, "Ditolak")
    # tanggal
    bayar("BB-PB-09", "EP", "Tanggal kosong", bayar_form(2, tanggal=""), False, "Ditolak")
    bayar("BB-PB-10", "EP", "Tanggal tidak valid (2026-13-45)", bayar_form(2, tanggal="2026-13-45"), False, "Ditolak")
    # keterangan (opsional, maks 100)
    bayar("BB-PB-11", "EP", "Keterangan kosong (opsional)", bayar_form(2, ket=""), True, "Tersimpan")
    bayar("BB-PB-12", "BVA", "Keterangan 100 karakter", bayar_form(2, ket="K" * 100), True, "Tersimpan")
    bayar("BB-PB-13", "BVA", "Keterangan 101 karakter", bayar_form(2, ket="K" * 101), False, "Ditolak")
    bayar("BB-PB-14", "EP", "Transaksi sewa tidak ada (id 9999)", bayar_form(9999), False, "Ditolak")
    bayar("BB-PB-15", "EP", "Transaksi sewa belum dipilih", bayar_form(""), False, "Ditolak")
    # status Lunas / Belum Lunas, sewa 2: total 1.600.000, sudah dibayar 800.000 (sisa 800.000)
    bayar("BB-PB-16", "BVA", "Tambah 799.999 (total bayar = total - 1)", bayar_form(2, nominal="799999"), True, "Status tetap Belum Lunas (BR-05)", setelah="Belum Lunas")
    bayar("BB-PB-17", "BVA", "Tambah 800.000 (total bayar = total)", bayar_form(2, nominal="800000"), True, "Status Lunas (BR-05)", setelah="Lunas")
    bayar("BB-PB-18", "BVA", "Tambah 800.001 (total bayar = total + 1)", bayar_form(2, nominal="800001"), True, "Status Lunas (SRS: jumlah sama atau lebih besar)", setelah="Lunas")
    bayar("BB-PB-19", "EP", "Pembayaran untuk sewa Budi yang sudah Lunas", bayar_form(1, nominal="100000"), True, "Tersimpan, status tetap Lunas", setelah="Lunas")

    def bayar_dua_cicilan():
        reset_db()
        a.post("/pembayaran.php", bayar_form(2, nominal="300000"))
        r = a.post("/pembayaran.php", bayar_form(2, nominal="500000"))
        st = sql("select sum(nominal) from pembayaran where id_sewa=2").split(".")[0]
        return f"Total dibayar sewa 2 = {st}", st == "1600000" and "Status pembayaran: Lunas" in teks(r)
    cat("BB-PB-20", "UC", "Pembayaran", "Dua kali cicilan 300.000 + 500.000 pada sewa Siti (sisa 800.000)", "Total bayar 1.600.000 dan status Lunas (cicilan terakumulasi)", bayar_dua_cicilan)

    def bayar_sewa_selesai():
        reset_db()
        a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "2"})
        r = a.post("/pembayaran.php", bayar_form(2, nominal="800000"))
        return f"Pembayaran sewa 2 = {n('pembayaran', 'id_sewa=2')}", diterima(r) and n("pembayaran", "id_sewa=2") == "2"
    cat("BB-PB-21", "EP", "Pembayaran", "Pelunasan dicatat setelah penghuni check-out", "Tersimpan (SRS tidak melarang)", bayar_sewa_selesai)

    def tampil_riwayat():
        reset_db()
        r = a.get("/pembayaran.php", params={"sewa": "1"})
        t = teks(r)
        return "Riwayat Cicilan 1 dan Cicilan 2 tampil", "Cicilan 1" in t and "Cicilan 2" in t and "Lunas" in t
    cat("BB-PB-22", "UC", "Pembayaran", "Buka pembayaran sewa Budi (?sewa=1)", "Ringkasan dan riwayat pembayaran tampil, status Lunas", tampil_riwayat)


# ======================================================================
# 6. LAPORAN & DASHBOARD  (FR-22 s.d. FR-24, UI-02, UI-05)
# ======================================================================
def grup_laporan():
    reset_db()
    a = admin()

    def lap(kode, teknik, input_, params, harapan, ekspektasi):
        def uji():
            r = a.get("/laporan.php", params=params)
            t = teks(r)
            return harapan(r, t)
        cat(kode, teknik, "Laporan", input_, ekspektasi, uji)

    def baris_tabel(r):
        tb = r.text.split("<tbody>")
        return tb[1].split("</tbody>")[0].count("<tr>") if len(tb) > 1 else 0

    lap("BB-LP-01", "EP", "Laporan Penghuni", {"jenis": "penghuni"},
        lambda r, t: (f"{baris_tabel(r)} baris: " + ("Budi, Siti" if "Budi Santoso" in t and "Siti Rahma" in t else "?"), baris_tabel(r) == 2 and "Rizky" not in t),
        "2 penghuni dengan sewa aktif (FR-24)")
    lap("BB-LP-02", "EP", "Laporan Pembayaran 1 Sep - 31 Des 2026", {"jenis": "pembayaran", "awal": "2026-09-01", "akhir": "2026-12-31"},
        lambda r, t: (f"{baris_tabel(r)} baris; rekap {'Rp 3.200.000' if 'Rp 3.200.000' in t else 'lain'}", baris_tabel(r) == 3 and "Rp 3.200.000" in t),
        "3 pembayaran, rekap Rp 3.200.000 (FR-22, FR-23)")
    lap("BB-LP-03", "BVA", "Periode 1 Okt s.d. 1 Okt (satu hari, tepat tanggal bayar)", {"jenis": "pembayaran", "awal": "2026-10-01", "akhir": "2026-10-01"},
        lambda r, t: (f"{baris_tabel(r)} baris; " + ("Rp 1.200.000" if "Rp 1.200.000" in t else "?"), baris_tabel(r) == 1 and "Rp 1.200.000" in t),
        "Tanggal batas ikut dihitung: 1 pembayaran Rp 1.200.000")
    lap("BB-LP-04", "BVA", "Periode 2 Sep s.d. 30 Sep (1 hari setelah dan sebelum tanggal bayar)", {"jenis": "pembayaran", "awal": "2026-09-02", "akhir": "2026-09-30"},
        lambda r, t: ("Pesan 'Data tidak ditemukan'" if "Data tidak ditemukan" in t else f"{baris_tabel(r)} baris", "Data tidak ditemukan" in t),
        "Tidak ada pembayaran, pesan 'Data tidak ditemukan'")
    lap("BB-LP-05", "BVA", "Periode 1 Sep s.d. 1 Sep", {"jenis": "pembayaran", "awal": "2026-09-01", "akhir": "2026-09-01"},
        lambda r, t: (f"{baris_tabel(r)} baris", baris_tabel(r) == 1 and "Rp 1.200.000" in t), "1 pembayaran (batas awal ikut dihitung)")
    lap("BB-LP-06", "EP", "Periode tanpa data (2020)", {"jenis": "pembayaran", "awal": "2020-01-01", "akhir": "2020-01-31"},
        lambda r, t: ("Pesan 'Data tidak ditemukan'" if "Data tidak ditemukan" in t else "tidak ada pesan", "Data tidak ditemukan" in t), "Pesan 'Data tidak ditemukan'")
    lap("BB-LP-07", "BVA", "Tanggal awal setelah tanggal akhir", {"jenis": "pembayaran", "awal": "2026-12-31", "akhir": "2026-01-01"},
        lambda r, t: ("Pesan galat periode" if ditolak(r) else "Tidak ditolak", ditolak(r)), "Ditolak dengan pesan")
    lap("BB-LP-08", "EP", "Tanggal awal kosong", {"jenis": "pembayaran", "awal": "", "akhir": "2026-12-31"},
        lambda r, t: ("Pesan galat tampil" if ditolak(r) else "Tidak ditolak", ditolak(r)), "Ditolak dengan pesan")
    lap("BB-LP-09", "EP", "Tanggal tidak valid (2026-02-30)", {"jenis": "pembayaran", "awal": "2026-02-30", "akhir": "2026-12-31"},
        lambda r, t: ("Pesan galat tampil" if ditolak(r) else "Tidak ditolak", ditolak(r)), "Ditolak dengan pesan")
    lap("BB-LP-10", "EP", "Jenis laporan tidak dikenal ('abc')", {"jenis": "abc"},
        lambda r, t: ("Pesan galat tampil" if ditolak(r) else f"HTTP {r.status_code}", ditolak(r)), "Ditolak dengan pesan 'Jenis laporan tidak valid'")

    def dashboard_awal():
        r = a.get("/dashboard.php")
        t = teks(r)
        ok = all(x in t for x in ["Jumlah Kamar 3", "Kamar Tersedia 1", "Kamar Terisi 2", "Jumlah Penghuni 3"])
        return "Jumlah Kamar 3, Tersedia 1, Terisi 2, Penghuni 3" if ok else t[:120], ok
    cat("BB-LP-11", "EP", "Dashboard", "Buka Dashboard pada data awal", "3 kamar, 1 tersedia, 2 terisi, 3 penghuni (UI-02)", dashboard_awal)

    def dashboard_dinamis():
        reset_db()
        a.post("/sewa.php", sewa_form(3, 3, "2027-01-01", "2027-02-01"))
        t1 = teks(a.get("/dashboard.php"))
        a.post("/sewa.php", {"aksi": "checkout", "id_sewa": "3"})
        t2 = teks(a.get("/dashboard.php"))
        ok1 = "Kamar Tersedia 0" in t1 and "Kamar Terisi 3" in t1
        ok2 = "Kamar Tersedia 1" in t2 and "Kamar Terisi 2" in t2
        return f"Setelah sewa: {'0/3' if ok1 else '?'}; setelah check-out: {'1/2' if ok2 else '?'}", ok1 and ok2
    cat("BB-LP-12", "UC", "Dashboard", "Sewa kamar B01 lalu check-out; Dashboard dilihat tiap langkah", "Angka tersedia/terisi mengikuti transaksi", dashboard_dinamis)


# ======================================================================
# 7. HAK AKSES DAN KEAMANAN  (FR-03, NFR-04, NFR-05, BR-06)
# ======================================================================
HALAMAN_ADMIN = ["/dashboard.php", "/kamar.php", "/penghuni.php", "/sewa.php", "/pembayaran.php", "/laporan.php"]


def grup_akses():
    reset_db()

    def anon():
        k = Klien(); gagal = []
        for h in HALAMAN_ADMIN + ["/halaman_penghuni.php"]:
            r = k.get(h)
            if "/login.php" not in r.url:
                gagal.append(h)
        return ("Semua 7 halaman diarahkan ke login" if not gagal else f"Terbuka tanpa login: {gagal}"), not gagal
    cat("BB-HA-01", "DT", "Hak Akses", "Tanpa login membuka 7 halaman aplikasi", "Semua diarahkan ke halaman login", anon)

    def penghuni_ke_admin():
        k = penghuni(); gagal = []
        for h in HALAMAN_ADMIN:
            r = k.get(h)
            if r.status_code != 403:
                gagal.append(f"{h}={r.status_code}")
        return ("Semua 6 halaman Admin mengembalikan 403" if not gagal else f"Tidak ditolak: {gagal}"), not gagal
    cat("BB-HA-02", "DT", "Hak Akses", "Penghuni membuka 6 halaman Admin", "Semua ditolak 403 (NFR-05)", penghuni_ke_admin)

    def admin_ke_penghuni():
        k = admin(); r = k.get("/halaman_penghuni.php")
        return f"HTTP {r.status_code}", r.status_code == 403
    cat("BB-HA-03", "DT", "Hak Akses", "Admin membuka halaman khusus Penghuni", "Ditolak 403", admin_ke_penghuni)

    def penghuni_post_langsung():
        k = penghuni(); sebelum = n("kamar")
        k.post("/kamar.php", kamar_form("HACK1"), csrf=False)
        t = k.get("/halaman_penghuni.php")
        tok = re.search(r'name="token_csrf" value="([0-9a-f]+)"', t.text).group(1)
        r = k.s.post(BASE + "/kamar.php", data={**kamar_form("HACK2"), "token_csrf": tok})
        return f"HTTP {r.status_code}; kamar HACK2 di database = {n('kamar', chr(39) + 'HACK2' + chr(39) + ' = nomor')}", r.status_code == 403 and n("kamar") == sebelum
    cat("BB-HA-04", "EP", "Hak Akses", "Penghuni mengirim form tambah kamar langsung (dengan token valid)", "Ditolak 403, tidak ada data tersimpan", penghuni_post_langsung)

    def tanpa_token():
        k = admin(); sebelum = n("kamar")
        r = k.post("/kamar.php", kamar_form("CSRF1"), csrf=False)
        return f"HTTP {r.status_code}; jumlah kamar {sebelum}->{n('kamar')}", r.status_code == 400 and n("kamar") == sebelum
    cat("BB-HA-05", "EP", "Keamanan", "Admin mengirim form tanpa token CSRF", "Ditolak 400, tidak ada data tersimpan", tanpa_token)

    def token_salah():
        k = admin(); sebelum = n("kamar")
        r = k.s.post(BASE + "/kamar.php", data={**kamar_form("CSRF2"), "token_csrf": "0" * 64})
        return f"HTTP {r.status_code}", r.status_code == 400 and n("kamar") == sebelum
    cat("BB-HA-06", "EP", "Keamanan", "Admin mengirim form dengan token CSRF palsu", "Ditolak 400", token_salah)

    def parameter_url():
        k = penghuni()
        r = k.get("/halaman_penghuni.php", params={"id_penghuni": 2, "id_user": 2, "id": 2})
        t = teks(r)
        return "Hanya data Budi (A01)" if "A01" in t and "A02" not in t and "Siti" not in t else "Data penghuni lain terlihat", "A01" in t and "A02" not in t
    cat("BB-HA-07", "EP", "Keamanan", "Penghuni Budi menambah ?id_penghuni=2&id_user=2 pada URL", "Tetap hanya data Budi (NFR-04, BR-06)", parameter_url)

    def error_db():
        k = Klien(BASE_DB_SALAH); r = k.get("/login.php")
        bocor = any(x in r.text for x in ["SQLSTATE", "Access denied", "kos_uji", "PDOException", "/home/"])
        return f"HTTP {r.status_code}; detail teknis {'bocor' if bocor else 'tidak ditampilkan'}", r.status_code == 500 and not bocor and "Terjadi kesalahan" in r.text
    cat("BB-HA-08", "EP", "Keamanan", "Aplikasi dijalankan dengan password database salah", "Halaman 'Terjadi kesalahan' tanpa membocorkan detail teknis", error_db)

    def tanpa_logout_cookie():
        k = admin(); cookie = dict(k.s.cookies)
        k.post("/logout.php", {})
        k2 = Klien(); k2.s.cookies.update(cookie)
        r = k2.get("/dashboard.php")
        return f"Memakai cookie lama -> {r.url.replace(BASE, '')}", "/login.php" in r.url
    cat("BB-HA-09", "EP", "Keamanan", "Memakai kembali cookie session setelah logout", "Tidak berlaku, diarahkan ke login", tanpa_logout_cookie)


# ======================================================================
# 8. USE CASE TESTING  -  alur pengguna dari awal sampai akhir
# ======================================================================
def grup_use_case():
    reset_db()

    def alur_admin():
        langkah = []
        a = admin()
        r = a.post("/penghuni.php", penghuni_form(nama="Dewi Lestari", nik="3578016501990004", no_hp="081355500001", alamat="Jl. Alur 1", username="dewi.l", password="dewi1234"))
        langkah.append(("1 Tambah penghuni + akun", diterima(r)))
        r = a.post("/kamar.php", kamar_form("C01", tipe="VIP", harga="1500000"))
        langkah.append(("2 Tambah kamar C01", diterima(r)))
        idk = sql("select id_kamar from kamar where nomor='C01'"); idp = sql("select id_penghuni from penghuni where nama='Dewi Lestari'")
        r = a.post("/sewa.php", sewa_form(idp, idk, "2027-01-01", "2027-03-01"))
        langkah.append(("3 Buat sewa 2 bulan", diterima(r) and sql("select total from sewa order by id_sewa desc limit 1").startswith("3000000")))
        ids = sql("select max(id_sewa) from sewa")
        r = a.post("/pembayaran.php", bayar_form(ids, nominal="1000000", ket="Cicilan 1"))
        langkah.append(("4 Bayar 1.000.000 -> Belum Lunas", "Belum Lunas" in teks(r)))
        d = penghuni("dewi.l", "dewi1234")
        t = teks(d.get("/halaman_penghuni.php"))
        langkah.append(("5 Dewi login: melihat C01, Belum Lunas, sisa 2.000.000", "C01" in t and "Belum Lunas" in t and "Rp 2.000.000" in t))
        r = a.post("/pembayaran.php", bayar_form(ids, nominal="2000000", ket="Pelunasan"))
        langkah.append(("6 Bayar sisa -> Lunas", "Status pembayaran: Lunas" in teks(r)))
        t = teks(d.get("/halaman_penghuni.php"))
        langkah.append(("7 Dewi melihat status Lunas", "Lunas" in t and "Belum Lunas" not in t))
        r = a.post("/sewa.php", {"aksi": "checkout", "id_sewa": ids})
        langkah.append(("8 Check-out -> kamar Tersedia", diterima(r) and sql(f"select status from kamar where id_kamar={idk}") == "Tersedia"))
        t = teks(a.get("/laporan.php", params={"jenis": "pembayaran", "awal": "2026-12-01", "akhir": "2027-12-31"}))
        langkah.append(("9 Laporan memuat Dewi dan rekap Rp 3.000.000", "Dewi Lestari" in t and "Rp 3.000.000" in t))
        a.post("/logout.php", {})
        langkah.append(("10 Logout", "/login.php" in a.get("/dashboard.php").url))
        gagal = [l for l, ok in langkah if not ok]
        return ("Semua 10 langkah berhasil" if not gagal else "Langkah gagal: " + "; ".join(gagal)), not gagal
    cat("BB-UC-01", "UC", "Alur Admin", "Penghuni baru -> kamar baru -> sewa -> cicilan -> lunas -> check-out -> laporan -> logout (10 langkah)", "Seluruh alur berhasil dan data konsisten di tiap langkah", alur_admin)

    def alur_penghuni():
        reset_db()
        k = penghuni("siti.rahma", "penghuni123"); t = teks(k.get("/halaman_penghuni.php"))
        ok = all(x in t for x in ["A02", "Belum Lunas", "Rp 800.000", "Bulan 1"]) and "Budi" not in t and "A01" not in t
        k.post("/logout.php", {})
        return "Siti melihat A02, Belum Lunas, sisa 800.000, riwayat 'Bulan 1', tanpa data Budi", ok and "/login.php" in k.get("/halaman_penghuni.php").url
    cat("BB-UC-02", "UC", "Alur Penghuni", "Siti login -> lihat sewa -> lihat status pembayaran -> logout", "Hanya data miliknya tampil (FR-21)", alur_penghuni)

    def penghuni_tanpa_sewa():
        reset_db()
        sql("update penghuni set id_user=NULL where id_penghuni=2")
        sql("insert into penghuni (id_user,nama,nik,no_hp,alamat) values (2,'Siti Baru','3500000000000001','081200000099','x')")
        sql("delete from sewa where id_penghuni=2")
        k = penghuni("siti.rahma", "penghuni123"); t = teks(k.get("/halaman_penghuni.php"))
        return "Pesan 'Belum ada data sewa' dan 'Belum ada data pembayaran'" if "Belum ada data sewa" in t else t[:100], "Belum ada data sewa" in t and "Belum ada data pembayaran" in t
    cat("BB-UC-03", "UC", "Alur Penghuni", "Penghuni login yang belum punya transaksi sewa", "Pesan belum ada data sewa dan pembayaran (Activity AD-09, AD-10)", penghuni_tanpa_sewa)

    def akun_tanpa_penghuni():
        reset_db()
        sql("update penghuni set id_user=NULL where id_penghuni=1")
        k = penghuni("budi.santoso", "penghuni123"); r = k.get("/halaman_penghuni.php")
        t = teks(r)
        return "Pesan akun belum terhubung" if "belum terhubung" in t else f"HTTP {r.status_code}", "belum terhubung" in t and r.status_code == 200
    cat("BB-UC-04", "UC", "Alur Penghuni", "Akun Penghuni login tetapi belum terhubung ke data penghuni", "Pesan 'belum terhubung', tanpa galat", akun_tanpa_penghuni)


# ======================================================================
# 9. PERAWATAN (Tugas 14) - regresi untuk perbaikan corrective dan fitur perfective
# ======================================================================
def grup_perawatan():
    reset_db()
    a = admin()

    def array_ditolak(kode, input_, path, form, tabel, kolom, gejala):
        def uji():
            sebelum = n(tabel)
            r = a.post(path, form)
            sesudah = n(tabel)
            ada = n(tabel, f"{kolom}='Array'")
            if r.status_code >= 500:
                return f"HTTP {r.status_code}", False
            return f"Jumlah baris {sebelum}->{sesudah}; baris berisi 'Array' = {ada}", ada == "0" and sesudah == sebelum and ditolak(r)
        cat(kode, "EP", "Perawatan Corrective", input_, "Ditolak dengan pesan galat; tidak ada data berisi teks 'Array' (" + gejala + ")", uji)

    array_ditolak("BB-MN-01", "Nomor kamar dikirim sebagai array (nomor[]=x)", "/kamar.php",
                  {"id_kamar": "", "nomor[]": "x", "tipe": "Standar", "harga": "800000", "status": "Tersedia"}, "kamar", "nomor", "nomor kamar 'Array'")
    array_ditolak("BB-MN-02", "Tipe kamar dikirim sebagai array (tipe[]=x)", "/kamar.php",
                  {"id_kamar": "", "nomor": "MN02", "tipe[]": "x", "harga": "800000", "status": "Tersedia"}, "kamar", "tipe", "tipe 'Array'")
    array_ditolak("BB-MN-03", "Nama penghuni dikirim sebagai array (nama[]=x)", "/penghuni.php",
                  {"id_penghuni": "", "nama[]": "x", "nik": "3578016501990101", "no_hp": "081200000101", "alamat": "Jl. A"}, "penghuni", "nama", "nama 'Array'")
    array_ditolak("BB-MN-04", "Alamat penghuni dikirim sebagai array (alamat[]=x)", "/penghuni.php",
                  {"id_penghuni": "", "nama": "Uji Array", "nik": "3578016501990102", "no_hp": "081200000102", "alamat[]": "x"}, "penghuni", "alamat", "alamat 'Array'")

    def keterangan_array():
        sebelum = n("pembayaran")
        r = a.post("/pembayaran.php", {"id_sewa": "2", "tanggal": "2026-12-01", "nominal": "1000", "keterangan[]": "x"})
        ada = n("pembayaran", "keterangan='Array'")
        return f"Pembayaran {sebelum}->{n('pembayaran')}; keterangan 'Array' = {ada}", r.status_code < 500 and ada == "0"
    cat("BB-MN-05", "EP", "Perawatan Corrective", "Keterangan pembayaran dikirim sebagai array (keterangan[]=x)",
        "Tidak ada data berisi teks 'Array' (ditolak atau dikosongkan)", keterangan_array)

    def sewa_array():
        sebelum = n("sewa")
        r = a.post("/sewa.php", {"aksi": "simpan", "id_penghuni[]": "1", "id_kamar": "3", "mulai": "2027-01-01", "selesai": "2027-02-01"})
        return f"Sewa {sebelum}->{n('sewa')}", r.status_code < 500 and n("sewa") == sebelum and ditolak(r)
    cat("BB-MN-06", "EP", "Perawatan Corrective", "Penghuni pada transaksi sewa dikirim sebagai array (id_penghuni[]=1)",
        "Ditolak dengan pesan galat, tidak ada sewa baru", sewa_array)

    def cari_array():
        r = a.get("/penghuni.php", params={"q[]": "x"})
        return f"HTTP {r.status_code}; tampil teks 'Array' = {'ya' if '>Array<' in r.text or 'value=\"Array\"' in r.text else 'tidak'}", \
            r.status_code == 200 and 'value="Array"' not in r.text
    cat("BB-MN-07", "EP", "Perawatan Corrective", "Pencarian penghuni dengan q[]=x pada URL", "Halaman tampil normal; kolom pencarian tidak berisi 'Array'", cari_array)

    def laporan_array():
        r = a.get("/laporan.php", params={"jenis": "pembayaran", "awal[]": "x", "akhir": "2026-12-31"})
        return f"HTTP {r.status_code}; " + ("pesan galat tampil" if ditolak(r) else "tanpa pesan galat"), r.status_code == 200 and ditolak(r)
    cat("BB-MN-08", "EP", "Perawatan Corrective", "Laporan pembayaran dengan awal[]=x pada URL", "Ditolak dengan pesan galat periode", laporan_array)

    def login_array():
        k = Klien(); k.get("/login.php")
        r = k.post("/login.php", {"username[]": "admin", "password": "admin123"})
        return f"URL akhir {r.url.replace(BASE, '')}", r.status_code < 500 and "/login.php" in r.url
    cat("BB-MN-09", "EP", "Perawatan Corrective", "Login dengan username dikirim sebagai array", "Ditolak, tetap di halaman login", login_array)

    def penghuni_valid_tetap_bisa():
        r = a.post("/penghuni.php", {"id_penghuni": "", "nama": "Uji Normal", "nik": "3578016501990103", "no_hp": "081200000103", "alamat": "Jl. Normal"})
        return "Data normal tetap tersimpan" if diterima(r) else "Data normal ditolak", diterima(r)
    cat("BB-MN-10", "EP", "Perawatan Corrective", "Regresi: penghuni dengan isian normal", "Tetap tersimpan setelah perbaikan", penghuni_valid_tetap_bisa)

    # --- Perfective MNT-P1: tunggakan di Dashboard (FR-25) ---
    reset_db()
    a = admin()
    def dash():
        return a.get("/dashboard.php").text

    def tile_awal():
        t = dash()
        return "Sewa Belum Lunas dan Total Tunggakan tampil", ("Sewa Belum Lunas" in t and "Total Tunggakan" in t and "Rp 800.000" in t)
    cat("BB-MN-11", "UC", "Perawatan Perfective", "Admin membuka Dashboard pada data awal (1 sewa belum lunas, sisa 800.000)",
        "Tampil tile 'Sewa Belum Lunas' = 1 dan 'Total Tunggakan' = Rp 800.000", tile_awal)

    def tile_turun():
        a.post("/pembayaran.php", {"id_sewa": "2", "tanggal": "2026-12-01", "nominal": "300000", "keterangan": "cicil"})
        t = dash()
        return "Tunggakan menjadi Rp 500.000", "Rp 500.000" in t and "Rp 800.000" not in t
    cat("BB-MN-12", "UC", "Perawatan Perfective", "Catat pembayaran sebagian 300.000 lalu buka Dashboard",
        "Total Tunggakan turun menjadi Rp 500.000", tile_turun)

    def tile_nol():
        a.post("/pembayaran.php", {"id_sewa": "2", "tanggal": "2026-12-02", "nominal": "500000", "keterangan": "lunas"})
        t = dash()
        return "Tunggakan Rp 0", "Rp 0" in t
    cat("BB-MN-13", "UC", "Perawatan Perfective", "Lunasi sisa 500.000 lalu buka Dashboard",
        "Total Tunggakan menjadi Rp 0", tile_nol)

    def tile_konsisten():
        reset_db(); b = admin()
        b.post("/sewa.php", {"aksi": "simpan", "id_penghuni": "3", "id_kamar": "3", "mulai": "2027-01-01", "selesai": "2027-02-01"})
        t = b.get("/dashboard.php").text
        return "Sewa baru Rp 1.200.000 ikut dihitung (total 2.000.000)", "Rp 2.000.000" in t
    cat("BB-MN-14", "UC", "Perawatan Perfective", "Buat sewa baru (1 bulan, 1.200.000) tanpa bayar lalu buka Dashboard",
        "Tunggakan = 800.000 + 1.200.000 = Rp 2.000.000", tile_konsisten)

    def penghuni_tak_lihat():
        k = penghuni(); r = k.get("/dashboard.php", allow_redirects=True)
        return f"URL akhir {r.url.replace(BASE, '')}", "Total Tunggakan" not in r.text
    cat("BB-MN-15", "UC", "Perawatan Perfective", "Penghuni mencoba membuka Dashboard", "Ditolak/dialihkan; angka tunggakan tidak bocor", penghuni_tak_lihat)


def main():
    grup_login()
    grup_kamar()
    grup_penghuni()
    grup_sewa()
    grup_pembayaran()
    grup_laporan()
    grup_akses()
    grup_use_case()
    grup_perawatan()
    reset_db()

    lulus = sum(1 for h in HASIL if h["hasil"] == "PASS")
    print(f"\nRINGKASAN BLACK-BOX: {lulus}/{len(HASIL)} PASS, {len(HASIL) - lulus} FAIL")
    for h in HASIL:
        if h["hasil"] == "FAIL":
            print("  FAIL", h["kode"], "|", h["input"], "|", h["aktual"])
    os.makedirs(os.path.dirname(KELUARAN), exist_ok=True)
    with open(KELUARAN, "w", encoding="utf-8") as f:
        json.dump(HASIL, f, ensure_ascii=False, indent=1)
    return 0 if lulus == len(HASIL) else 1


if __name__ == "__main__":
    sys.exit(main())
