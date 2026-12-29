-- Data master tambahan (jenis tanaman & jenis perawatan).
-- AMAN dijalankan pada database yang sudah berisi data: tidak menghapus apa pun.
-- Nama yang sudah ada otomatis dilewati (INSERT IGNORE + kolom nama bersifat UNIQUE).
-- Cara pakai: phpMyAdmin > pilih database ruang_tanam > tab SQL > tempel isi file ini > Kirim.

INSERT IGNORE INTO jenis_tanaman (nama_jenis, deskripsi) VALUES
('Tanaman Hias', 'Tanaman ruangan atau indoor'),
('Sukulen',      'Tanaman minim air dan kaktus'),
('Herbal',       'Tanaman bumbu dan obat keluarga'),
('Buah',         'Tanaman buah dalam pot'),
('Bunga',        'Tanaman berbunga seperti mawar dan melati'),
('Sayuran',      'Tanaman sayur untuk dapur seperti cabai dan tomat'),
('Pohon',        'Pohon peneduh atau pohon besar di halaman'),
('Tanaman Air',  'Tanaman yang hidup di air seperti teratai dan eceng gondok');

INSERT IGNORE INTO jenis_perawatan (nama_perawatan, interval_hari, keterangan) VALUES
('Penyiraman',         2,  'Pemberian air berkala'),
('Pemupukan',          14, 'Pemberian nutrisi organik NPK'),
('Pemangkasan',        30, 'Membuang daun kering atau ranting berlebih'),
('Penyemprotan Hama',  21, 'Pengendalian hama dan jamur'),
('Ganti Media Tanam',  90, 'Mengganti tanah atau pot'),
('Penyiangan Gulma',   14, 'Mencabut rumput liar di sekitar tanaman'),
('Pembersihan Daun',   7,  'Mengelap debu pada daun agar fotosintesis lancar'),
('Penggemburan Tanah', 30, 'Menggemburkan media tanam agar akar mendapat udara'),
('Penjemuran',         3,  'Memindahkan tanaman ke tempat yang mendapat sinar matahari');
