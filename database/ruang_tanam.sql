-- =====================================================
-- Database  : ruang_tanam
-- Cara pakai: phpMyAdmin > tab Import > pilih file ini > Kirim/Go
-- PERINGATAN: file ini menghapus (DROP) lalu membuat ulang semua tabel.
--             Jangan diimpor ulang jika sudah ada data yang mau disimpan.
-- =====================================================

CREATE DATABASE IF NOT EXISTS ruang_tanam
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE ruang_tanam;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS v_jadwal_perawatan;
DROP VIEW  IF EXISTS v_perawatan_terakhir;
DROP VIEW  IF EXISTS v_rekap_bulanan;
DROP TABLE IF EXISTS catatan_perawatan;
DROP TABLE IF EXISTS tanaman;
DROP TABLE IF EXISTS jenis_perawatan;
DROP TABLE IF EXISTS jenis_tanaman;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- 0. Users (untuk login)
-- -----------------------------------------------------
CREATE TABLE users (
  id_user       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  nama_lengkap  VARCHAR(100) NOT NULL,
  password      VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 1. Jenis Tanaman
-- -----------------------------------------------------
CREATE TABLE jenis_tanaman (
  id_jenis    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_jenis  VARCHAR(80) NOT NULL,
  deskripsi   TEXT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_jenis),
  UNIQUE KEY uq_nama_jenis (nama_jenis)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. Tanaman
-- -----------------------------------------------------
CREATE TABLE tanaman (
  id_tanaman    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_jenis      INT UNSIGNED NOT NULL,
  nama_tanaman  VARCHAR(100) NOT NULL,
  tanggal_mulai DATE NOT NULL,
  lokasi        VARCHAR(100) NOT NULL,
  kondisi       VARCHAR(50)  NOT NULL DEFAULT 'Baik',
  foto          VARCHAR(255) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_tanaman),
  UNIQUE KEY uq_nama_tanaman (nama_tanaman),
  KEY idx_tanaman_jenis (id_jenis),
  KEY idx_tanaman_lokasi (lokasi),
  KEY idx_tanaman_kondisi (kondisi),
  CONSTRAINT fk_tanaman_jenis FOREIGN KEY (id_jenis)
    REFERENCES jenis_tanaman (id_jenis)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. Jenis Perawatan (interval_hari = jadwal ulang perawatan)
-- -----------------------------------------------------
CREATE TABLE jenis_perawatan (
  id_perawatan    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_perawatan  VARCHAR(80) NOT NULL,
  interval_hari   INT UNSIGNED NOT NULL DEFAULT 7,
  keterangan      TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_perawatan),
  UNIQUE KEY uq_nama_perawatan (nama_perawatan)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. Catatan Perawatan
-- -----------------------------------------------------
CREATE TABLE catatan_perawatan (
  id_catatan    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_tanaman    INT UNSIGNED NOT NULL,
  id_perawatan  INT UNSIGNED NOT NULL,
  tanggal       DATE NOT NULL,
  keterangan    VARCHAR(200) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_catatan),
  KEY idx_catatan_tanggal (tanggal),
  KEY idx_catatan_tanaman (id_tanaman),
  KEY idx_catatan_perawatan (id_perawatan),
  CONSTRAINT fk_catatan_tanaman FOREIGN KEY (id_tanaman)
    REFERENCES tanaman (id_tanaman)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_catatan_perawatan FOREIGN KEY (id_perawatan)
    REFERENCES jenis_perawatan (id_perawatan)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Data contoh
-- -----------------------------------------------------
-- Akun login: username admin, password admin123
INSERT INTO users (username, nama_lengkap, password) VALUES
('admin', 'Administrator', '$2y$10$KO1GryhmWDpX3rWrwDaWVOj76Qrp0dakXyNYKjymtWuOs37yZLRre');

INSERT INTO jenis_tanaman (nama_jenis, deskripsi) VALUES
('Tanaman Hias', 'Tanaman ruangan atau indoor'),
('Sukulen',      'Tanaman minim air dan kaktus'),
('Herbal',       'Tanaman bumbu dan obat keluarga'),
('Buah',         'Tanaman buah dalam pot'),
('Bunga',        'Tanaman berbunga seperti mawar dan melati'),
('Sayuran',      'Tanaman sayur untuk dapur seperti cabai dan tomat'),
('Pohon',        'Pohon peneduh atau pohon besar di halaman'),
('Tanaman Air',  'Tanaman yang hidup di air seperti teratai dan eceng gondok');

INSERT INTO jenis_perawatan (nama_perawatan, interval_hari, keterangan) VALUES
('Penyiraman',        2,  'Pemberian air berkala'),
('Pemupukan',         14, 'Pemberian nutrisi organik NPK'),
('Pemangkasan',       30, 'Membuang daun kering atau ranting berlebih'),
('Penyemprotan Hama', 21, 'Pengendalian hama dan jamur'),
('Ganti Media Tanam', 90, 'Mengganti tanah atau pot'),
('Penyiangan Gulma',  14, 'Mencabut rumput liar di sekitar tanaman'),
('Pembersihan Daun',  7,  'Mengelap debu pada daun agar fotosintesis lancar'),
('Penggemburan Tanah',30, 'Menggemburkan media tanam agar akar mendapat udara'),
('Penjemuran',        3,  'Memindahkan tanaman ke tempat yang mendapat sinar matahari');

INSERT INTO tanaman (nama_tanaman, id_jenis, tanggal_mulai, lokasi, kondisi) VALUES
('Monstera A',   1, DATE_SUB(CURDATE(), INTERVAL 150 DAY), 'Teras',       'Subur'),
('Kaktus Mini',  2, DATE_SUB(CURDATE(), INTERVAL 120 DAY), 'Meja Kerja',  'Baik'),
('Aglonema',     1, DATE_SUB(CURDATE(), INTERVAL 160 DAY), 'Ruang Tamu',  'Layu'),
('Lidah Mertua', 2, DATE_SUB(CURDATE(), INTERVAL 100 DAY), 'Kamar',       'Baik'),
('Kemangi',      3, DATE_SUB(CURDATE(), INTERVAL 45 DAY),  'Dapur',       'Subur'),
('Jeruk Nipis',  4, DATE_SUB(CURDATE(), INTERVAL 140 DAY), 'Halaman',     'Subur'),
('Lavender',     3, DATE_SUB(CURDATE(), INTERVAL 110 DAY), 'Teras',       'Baik'),
('Anggrek',      1, DATE_SUB(CURDATE(), INTERVAL 20 DAY),  'Ruang Tamu',  'Subur');

INSERT INTO catatan_perawatan (tanggal, id_tanaman, id_perawatan, keterangan) VALUES
(DATE_SUB(CURDATE(), INTERVAL 1 DAY),   1, 1, 'Disiram 500ml air bersih'),
(DATE_SUB(CURDATE(), INTERVAL 3 DAY),   1, 1, 'Air secukupnya'),
(DATE_SUB(CURDATE(), INTERVAL 8 DAY),   1, 1, 'Disiram pagi hari'),
(DATE_SUB(CURDATE(), INTERVAL 20 DAY),  1, 2, 'Pupuk cair'),
(DATE_SUB(CURDATE(), INTERVAL 75 DAY),  1, 5, 'Pindah ke pot lebih besar'),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY),   2, 1, 'Disiram sedikit'),
(DATE_SUB(CURDATE(), INTERVAL 6 DAY),   2, 2, 'Pupuk NPK sedikit'),
(DATE_SUB(CURDATE(), INTERVAL 52 DAY),  2, 1, 'Disiram sedikit'),
(DATE_SUB(CURDATE(), INTERVAL 15 DAY),  3, 3, 'Daun kering dibuang'),
(DATE_SUB(CURDATE(), INTERVAL 40 DAY),  3, 4, 'Disemprot untuk hama kutu putih'),
(DATE_SUB(CURDATE(), INTERVAL 140 DAY), 3, 5, 'Ganti tanah baru'),
(DATE_SUB(CURDATE(), INTERVAL 10 DAY),  4, 1, 'Disiram sedikit'),
(DATE_SUB(CURDATE(), INTERVAL 65 DAY),  4, 2, 'Pupuk NPK'),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY),   5, 1, 'Disiram pagi hari'),
(DATE_SUB(CURDATE(), INTERVAL 12 DAY),  5, 3, 'Pangkas pucuk'),
(DATE_SUB(CURDATE(), INTERVAL 19 DAY),  6, 2, 'Pupuk kompos'),
(DATE_SUB(CURDATE(), INTERVAL 33 DAY),  6, 3, 'Pangkas ranting'),
(DATE_SUB(CURDATE(), INTERVAL 2 DAY),   7, 1, 'Disiram sore hari'),
(DATE_SUB(CURDATE(), INTERVAL 95 DAY),  7, 2, 'Pupuk organik');
-- Anggrek (id 8) sengaja belum punya catatan, untuk contoh "Belum pernah dirawat".

-- -----------------------------------------------------
-- View: perawatan terakhir tiap tanaman (termasuk yang belum pernah dirawat)
-- -----------------------------------------------------
CREATE VIEW v_perawatan_terakhir AS
SELECT
  t.id_tanaman,
  t.nama_tanaman,
  t.foto,
  t.lokasi,
  t.kondisi,
  jp.nama_perawatan,
  jp.interval_hari,
  c.tanggal,
  c.keterangan,
  DATEDIFF(CURDATE(), c.tanggal) AS hari_lalu,
  DATE_ADD(c.tanggal, INTERVAL jp.interval_hari DAY) AS jadwal_berikutnya
FROM tanaman t
LEFT JOIN catatan_perawatan c
  ON c.id_catatan = (
    SELECT c2.id_catatan FROM catatan_perawatan c2
    WHERE c2.id_tanaman = t.id_tanaman
    ORDER BY c2.tanggal DESC, c2.id_catatan DESC
    LIMIT 1
  )
LEFT JOIN jenis_perawatan jp ON jp.id_perawatan = c.id_perawatan;

-- -----------------------------------------------------
-- View: jadwal perawatan berikutnya per tanaman dan jenis perawatan
--       (berdasarkan interval_hari). terlambat_hari > 0 artinya jadwal sudah lewat.
-- -----------------------------------------------------
CREATE VIEW v_jadwal_perawatan AS
SELECT
  t.id_tanaman,
  t.nama_tanaman,
  jp.id_perawatan,
  jp.nama_perawatan,
  jp.interval_hari,
  MAX(c.tanggal) AS terakhir,
  DATE_ADD(MAX(c.tanggal), INTERVAL jp.interval_hari DAY) AS jadwal_berikutnya,
  DATEDIFF(CURDATE(), DATE_ADD(MAX(c.tanggal), INTERVAL jp.interval_hari DAY)) AS terlambat_hari
FROM catatan_perawatan c
JOIN tanaman t ON t.id_tanaman = c.id_tanaman
JOIN jenis_perawatan jp ON jp.id_perawatan = c.id_perawatan
GROUP BY t.id_tanaman, t.nama_tanaman, jp.id_perawatan, jp.nama_perawatan, jp.interval_hari;
