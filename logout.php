<?php
require 'koneksi.php';
require 'layout.php';

$_SESSION = [];
session_regenerate_id(true);
$_SESSION['flash'] = ['tipe' => 'ok', 'pesan' => 'Anda sudah keluar.'];
header('Location: login.php');
exit;
