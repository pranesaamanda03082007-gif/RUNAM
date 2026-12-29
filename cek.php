<?php
// Dipakai JavaScript untuk mengecek nama ganda SAAT pengguna mengetik.
require 'koneksi.php';
require 'layout.php';

header('Content-Type: application/json; charset=utf-8');

$peta = [
    'jenis_tanaman'   => ['jenis_tanaman',   'nama_jenis',     'id_jenis'],
    'tanaman'         => ['tanaman',         'nama_tanaman',   'id_tanaman'],
    'jenis_perawatan' => ['jenis_perawatan', 'nama_perawatan', 'id_perawatan'],
];

$t    = get('tabel');
$nama = get('nama');
$id   = (int)get('id');

if (!isset($peta[$t]) || $nama === '') {
    echo json_encode(['ada' => false]);
    exit;
}

[$tabel, $kolom, $pk] = $peta[$t];
$jml = (int)nilai("SELECT COUNT(*) FROM $tabel WHERE $kolom = ? AND $pk <> ?", 'si', [$nama, $id]);
echo json_encode(['ada' => $jml > 0]);
