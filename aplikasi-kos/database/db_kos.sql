-- =====================================================================
-- db_kos.sql
-- Basis data Sistem Pengelolaan Data Penghuni dan Transaksi Sewa Kos
--
-- Sumber rancangan : Class Diagram (Tugas 6) -> 5 kelas menjadi 5 tabel
-- Dijalankan pada  : MySQL / MariaDB (XAMPP)
-- Cara impor       : phpMyAdmin > Import > pilih berkas ini
--                    atau: mysql -u root < db_kos.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_kos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_kos;

-- Hapus tabel lama (urutan dari tabel anak ke tabel induk)
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS sewa;
DROP TABLE IF EXISTS penghuni;
DROP TABLE IF EXISTS kamar;
DROP TABLE IF EXISTS `user`;

-- ---------------------------------------------------------------------
-- Kelas User -> tabel user
-- Password disimpan dalam bentuk hash bcrypt (NFR-03)
-- ---------------------------------------------------------------------
CREATE TABLE `user` (
    id_user   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username  VARCHAR(30)  NOT NULL,
    password  VARCHAR(255) NOT NULL,
    role      ENUM('Admin', 'Penghuni') NOT NULL,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_user_username (username)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Kelas Kamar -> tabel kamar
-- Status: Tersedia, Terisi, Perbaikan (FR-08)
-- ---------------------------------------------------------------------
CREATE TABLE kamar (
    id_kamar  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nomor     VARCHAR(10)   NOT NULL,
    tipe      VARCHAR(30)   NOT NULL,
    harga     DECIMAL(12,2) NOT NULL,
    status    ENUM('Tersedia', 'Terisi', 'Perbaikan') NOT NULL DEFAULT 'Tersedia',
    PRIMARY KEY (id_kamar),
    UNIQUE KEY uq_kamar_nomor (nomor)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Kelas Penghuni -> tabel penghuni
-- id_user boleh NULL: penghuni dapat terdaftar sebelum akunnya dibuat
-- ---------------------------------------------------------------------
CREATE TABLE penghuni (
    id_penghuni INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user     INT UNSIGNED NULL,
    nama        VARCHAR(100) NOT NULL,
    nik         CHAR(16)     NOT NULL,
    no_hp       VARCHAR(15)  NOT NULL,
    alamat      VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_penghuni),
    UNIQUE KEY uq_penghuni_nik (nik),
    UNIQUE KEY uq_penghuni_user (id_user),
    CONSTRAINT fk_penghuni_user FOREIGN KEY (id_user)
        REFERENCES `user` (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Kelas Sewa -> tabel sewa
-- status_sewa: Aktif atau Selesai (BR-01, BR-02, BR-07)
-- kamar_aktif: kolom bantu agar satu kamar hanya punya satu sewa Aktif
--              (BR-01). Bernilai 1 saat Aktif dan NULL saat Selesai,
--              sehingga kombinasi (id_kamar, kamar_aktif) unik hanya
--              untuk sewa yang sedang aktif.
-- ---------------------------------------------------------------------
CREATE TABLE sewa (
    id_sewa     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_penghuni INT UNSIGNED  NOT NULL,
    id_kamar    INT UNSIGNED  NOT NULL,
    mulai       DATE          NOT NULL,
    selesai     DATE          NOT NULL,
    total       DECIMAL(12,2) NOT NULL,
    status_sewa ENUM('Aktif', 'Selesai') NOT NULL DEFAULT 'Aktif',
    kamar_aktif TINYINT UNSIGNED
        GENERATED ALWAYS AS (IF(status_sewa = 'Aktif', 1, NULL)) VIRTUAL,
    PRIMARY KEY (id_sewa),
    UNIQUE KEY uq_sewa_kamar_aktif (id_kamar, kamar_aktif),
    CONSTRAINT fk_sewa_penghuni FOREIGN KEY (id_penghuni)
        REFERENCES penghuni (id_penghuni) ON UPDATE CASCADE,
    CONSTRAINT fk_sewa_kamar FOREIGN KEY (id_kamar)
        REFERENCES kamar (id_kamar) ON UPDATE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Kelas Pembayaran -> tabel pembayaran
-- Satu sewa dapat dibayar beberapa kali (cicilan)
-- Status Lunas / Belum Lunas tidak disimpan, tetapi dihitung oleh
-- method Sewa::getStatusBayar() agar data tidak ganda.
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
    id_pembayaran INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_sewa       INT UNSIGNED  NOT NULL,
    tanggal       DATE          NOT NULL,
    nominal       DECIMAL(12,2) NOT NULL,
    keterangan    VARCHAR(100)  NULL,
    PRIMARY KEY (id_pembayaran),
    CONSTRAINT fk_pembayaran_sewa FOREIGN KEY (id_sewa)
        REFERENCES sewa (id_sewa) ON UPDATE CASCADE
) ENGINE = InnoDB;

-- =====================================================================
-- DATA AWAL (sama dengan contoh pada Object Diagram, Tugas 6)
--   Akun Admin     : admin        / admin123
--   Akun Penghuni  : budi.santoso / penghuni123
--                    siti.rahma   / penghuni123
-- Segera ganti password ini jika dipakai di luar keperluan tugas.
-- =====================================================================

INSERT INTO `user` (id_user, username, password, role) VALUES
(1, 'budi.santoso', '$2y$10$hydqBrsj4qUUIC6OgQO2JeJ8ZwVO82NoHDEaXUGdj5Bdn99se6EDy', 'Penghuni'),
(2, 'siti.rahma',   '$2y$10$hydqBrsj4qUUIC6OgQO2JeJ8ZwVO82NoHDEaXUGdj5Bdn99se6EDy', 'Penghuni'),
(3, 'admin',        '$2y$10$wSUKmnE25vkunAe9H3tLXeAcjGVw4RYaNKMPM3vMQO8Cg0/DDYexG', 'Admin');

INSERT INTO kamar (id_kamar, nomor, tipe, harga, status) VALUES
(1, 'A01', 'Standar', 800000,  'Terisi'),
(2, 'A02', 'Standar', 800000,  'Terisi'),
(3, 'B01', 'AC',      1200000, 'Tersedia');

INSERT INTO penghuni (id_penghuni, id_user, nama, nik, no_hp, alamat) VALUES
(1, 1,    'Budi Santoso',   '3174012501040001', '081234567890', 'Jl. Melati No. 5, Jakarta'),
(2, 2,    'Siti Rahma',     '3175024506030002', '085611223344', 'Jl. Kenanga No. 12, Bekasi'),
(3, NULL, 'Rizky Ramadhan', '3201031207020003', '087712345678', 'Jl. Mawar No. 3, Bogor');

INSERT INTO sewa (id_sewa, id_penghuni, id_kamar, mulai, selesai, total, status_sewa) VALUES
(1, 1, 1, '2026-09-01', '2026-12-01', 2400000, 'Aktif'),
(2, 2, 2, '2026-10-01', '2026-12-01', 1600000, 'Aktif');

INSERT INTO pembayaran (id_pembayaran, id_sewa, tanggal, nominal, keterangan) VALUES
(1, 1, '2026-09-01', 1200000, 'Cicilan 1'),
(2, 1, '2026-10-01', 1200000, 'Cicilan 2'),
(3, 2, '2026-10-03', 800000,  'Bulan 1');
