<?php
define('PUBLIK', true);
require 'koneksi.php';
require 'layout.php';

if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$pesan = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($username === '' || $password === '') {
        $pesan = 'Username dan password wajib diisi.';
    } else {
        $u = ambil1("SELECT id_user, username, nama_lengkap, password FROM users WHERE username = ?", 's', [$username]);
        if ($u && password_verify($password, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id_user'], 'username' => $u['username'], 'nama' => $u['nama_lengkap']];
            header('Location: dashboard.php');
            exit;
        }
        $pesan = 'Username atau password salah.';
    }
}

$info = '';
if (!empty($_SESSION['flash'])) {
    $info = $_SESSION['flash']['pesan'];
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Ruang Tanam</title>
    <link rel="icon" type="image/svg+xml" href="assets/logo.svg">
    <link rel="stylesheet" href="style.css?v=<?= (int)@filemtime(__DIR__ . '/style.css') ?>">
</head>
<body class="login-body">
    <div class="login-box">
        <img class="login-logo" src="assets/logo.svg" alt="Logo Ruang Tanam">
        <h1>Ruang Tanam</h1>
        <p class="login-sub">Masuk untuk mengelola tanaman dan jadwal perawatannya.</p>
        <?php if ($info !== ''): ?><div class="alert ok"><?= e($info) ?></div><?php endif; ?>
        <?php if ($pesan !== ''): ?><div class="alert gagal"><?= e($pesan) ?></div><?php endif; ?>
        <form method="post" autocomplete="on">
            <div class="form-group"><label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus></div>
            <div class="form-group"><label for="password">Password</label>
                <div class="pw-wrap">
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    <button type="button" class="pw-toggle" id="pw-toggle" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan / sembunyikan password">
                        <svg class="ikon-mata" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="ikon-mata-coret" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/><line x1="3" y1="3" x2="21" y2="21"/>
                        </svg>
                    </button>
                </div></div>
            <button type="submit" class="btn-black btn-full">Masuk</button>
        </form>
    </div>
    <script>
    (function () {
        var input = document.getElementById('password');
        var tombol = document.getElementById('pw-toggle');
        tombol.addEventListener('click', function () {
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.classList.toggle('tampil', tampil);
            tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            input.focus();
        });
    })();
    </script>
</body>
</html>
