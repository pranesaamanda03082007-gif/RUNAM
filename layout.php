<?php
// Fungsi bantu + kerangka halaman (sidebar). Dipakai semua halaman.
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Semua halaman wajib login, kecuali halaman yang mendefinisikan PUBLIK (login.php).
if (!defined('PUBLIK') && empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

const KONDISI = ['Subur' => 'Subur', 'Baik' => 'Baik', 'Layu' => 'Layu'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }

// Ambil input GET / POST sebagai teks (aman jika yang dikirim ternyata array)
function get($k)  { $v = $_GET[$k] ?? '';  return is_string($v) ? trim($v) : ''; }
function post($k) { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }

function tanggal_valid($t) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$t);
    return $d !== false && $d->format('Y-m-d') === $t;
}

// SELECT -> array baris
function ambil($sql, $tipe = '', $p = []) {
    global $koneksi;
    $s = $koneksi->prepare($sql);
    if ($tipe !== '') $s->bind_param($tipe, ...$p);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}
// SELECT satu baris (atau null)
function ambil1($sql, $tipe = '', $p = []) {
    $r = ambil($sql, $tipe, $p);
    return $r[0] ?? null;
}
// INSERT / UPDATE / DELETE
function jalan($sql, $tipe = '', $p = []) {
    global $koneksi;
    $s = $koneksi->prepare($sql);
    if ($tipe !== '') $s->bind_param($tipe, ...$p);
    $s->execute();
}
// satu nilai (misal COUNT)
function nilai($sql, $tipe = '', $p = []) {
    $r = ambil1($sql, $tipe, $p);
    return $r ? array_values($r)[0] : null;
}

// Pindah halaman + simpan pesan (tampil sekali di halaman tujuan)
function kembali($file, $pesan, $tipe = 'ok') {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
    header("Location: $file");
    exit;
}

// Buat URL dengan parameter (parameter kosong dibuang)
function url_q($file, $param) {
    $param = array_filter($param, function ($v) { return $v !== '' && $v !== null && $v !== 0 && $v !== '0'; });
    return $file . ($param ? '?' . http_build_query($param) : '');
}

// Pesan jika tabel kosong. Jika sedang mencari/memfilter -> "Data tidak ditemukan."
function pesan_kosong($adaFilter, $belumAda = 'Belum ada data.') {
    return $adaFilter ? 'Data tidak ditemukan.' : $belumAda;
}

function opsi($pasangan, $terpilih = '', $kosong = '') {
    $h = $kosong !== '' ? '<option value="">' . e($kosong) . '</option>' : '';
    foreach ($pasangan as $v => $l)
        $h .= '<option value="' . e($v) . '"' . ((string)$v === (string)$terpilih ? ' selected' : '') . '>' . e($l) . '</option>';
    return $h;
}
function foto($f, $kelas = 'box-placeholder', $px = 45) {
    return $f ? '<img class="thumb" style="width:' . $px . 'px;height:' . $px . 'px" src="uploads/' . e($f) . '" alt="">'
              : '<div class="' . $kelas . '">Foto</div>';
}
function badge_kondisi($k) {
    return '<span class="kondisi kondisi-' . e(strtolower($k)) . '">' . e($k) . '</span>';
}
function aksi($id, $konfirmasi = 'Hapus data ini?', $riwayat = false) {
    $id = (int)$id;
    $h = '';
    if ($riwayat) $h .= '<a class="aksi" href="riwayat.php?id=' . $id . '">Riwayat</a> ';
    $h .= '<a class="aksi" href="?ubah=' . $id . '">Ubah</a> ';
    $h .= '<form method="post" class="inline" onsubmit="return confirm(' . e(json_encode($konfirmasi, JSON_UNESCAPED_UNICODE)) . ')">'
        . '<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="hapus">Hapus</button></form>';
    return $h;
}
// Daftar pesan kesalahan validasi
function galat($daftar) {
    if (!$daftar) return;
    echo '<div class="alert gagal"><ul>';
    foreach ($daftar as $g) echo '<li>' . e($g) . '</li>';
    echo '</ul></div>';
}

function mulai($judul, $aktif, $tab = null) {
    $menu = [
        'dashboard.php' => 'Dashboard', 'jenis-tanaman.php' => 'Jenis Tanaman', 'tanaman.php' => 'Tanaman',
        'jenis-perawatan.php' => 'Jenis Perawatan', 'catatan-perawatan.php' => 'Catatan Perawatan',
        'pencarian.php' => 'Pencarian', 'perawatan-terakhir.php' => 'Perawatan Terakhir', 'rekap.php' => 'Rekap',
    ];
    $user = $_SESSION['user'] ?? null;
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($tab ?? $judul) . ' - Ruang Tanam</title>'
       . '<link rel="icon" type="image/svg+xml" href="assets/logo.svg">'
       . '<link rel="stylesheet" href="style.css?v=' . (int)@filemtime(__DIR__ . '/style.css') . '"></head><body>'
       . '<div class="app-container"><aside class="sidebar"><div class="logo-area">'
       . '<img class="logo-img" src="assets/logo.svg" alt="Logo Ruang Tanam"><h2>Ruang Tanam</h2><p>Catatan &amp; Jadwal Perawatan</p>'
       . '</div><nav class="nav-menu">';
    foreach ($menu as $file => $nama)
        echo '<a href="' . $file . '" class="nav-item' . ($file === $aktif ? ' active' : '') . '">' . $nama . '</a>';
    echo '</nav><div class="user-area"><span>' . e($user['nama'] ?? 'Pengguna') . ' · <a href="logout.php">Keluar</a></span></div></aside>'
       . '<main class="main-content"><h1 class="content-title">' . e($judul) . '</h1>';
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert ' . ($f['tipe'] === 'gagal' ? 'gagal' : 'ok') . '">' . e($f['pesan']) . '</div>';
    }
}
function selesai($skrip = '') {
    echo '</main></div><script src="assets/app.js?v=' . (int)@filemtime(__DIR__ . '/assets/app.js') . '"></script>' . $skrip . '</body></html>';
}
