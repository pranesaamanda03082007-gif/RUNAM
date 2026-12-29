<?php
require 'koneksi.php';
require 'layout.php';

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$t = ambil1("SELECT t.*, jt.nama_jenis FROM tanaman t JOIN jenis_tanaman jt ON jt.id_jenis = t.id_jenis WHERE t.id_tanaman = ?", 'i', [$id]);
if (!$t) kembali('tanaman.php', 'Tanaman tidak ditemukan.', 'gagal');

// Perbarui kondisi tanaman langsung dari halaman riwayat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('aksi') === 'kondisi') {
    $k = post('kondisi');
    if (!isset(KONDISI[$k])) kembali("riwayat.php?id=$id", 'Kondisi tidak valid.', 'gagal');
    jalan("UPDATE tanaman SET kondisi=? WHERE id_tanaman=?", 'si', [$k, $id]);
    kembali("riwayat.php?id=$id", 'Kondisi tanaman berhasil diperbarui.');
}

$fP = (int)get('perawatan');
$w = 'c.id_tanaman = ?'; $tp = 'i'; $pr = [$id];
if ($fP > 0) { $w .= ' AND c.id_perawatan = ?'; $tp .= 'i'; $pr[] = $fP; }

$riwayat = ambil("SELECT c.*, jp.nama_perawatan FROM catatan_perawatan c JOIN jenis_perawatan jp ON jp.id_perawatan = c.id_perawatan
                  WHERE $w ORDER BY c.tanggal DESC, c.id_catatan DESC", $tp, $pr);
$jadwal = ambil("SELECT * FROM v_jadwal_perawatan WHERE id_tanaman = ? ORDER BY terlambat_hari DESC, nama_perawatan", 'i', [$id]);
$terakhir = ambil1("SELECT * FROM v_perawatan_terakhir WHERE id_tanaman = ?", 'i', [$id]);
$total = (int)nilai("SELECT COUNT(*) FROM catatan_perawatan WHERE id_tanaman = ?", 'i', [$id]);
$perawatList = array_column(ambil("SELECT id_perawatan, nama_perawatan FROM jenis_perawatan ORDER BY nama_perawatan"), 'nama_perawatan', 'id_perawatan');

mulai('Riwayat ' . $t['nama_tanaman'], 'perawatan-terakhir.php', 'Riwayat Tanaman');
?>
<p class="remah"><a href="tanaman.php">Tanaman</a> &rsaquo; <a href="perawatan-terakhir.php">Perawatan Terakhir</a> &rsaquo; <?= e($t['nama_tanaman']) ?></p>

<div class="profil-tanaman panel">
    <div class="profil-foto"><?= foto($t['foto'], 'card-img-placeholder', 110) ?></div>
    <div class="profil-info">
        <h3><?= e($t['nama_tanaman']) ?> <?= badge_kondisi($t['kondisi']) ?></h3>
        <p>Jenis: <strong><?= e($t['nama_jenis']) ?></strong> · Lokasi: <strong><?= e($t['lokasi']) ?></strong> · Mulai: <strong><?= tgl($t['tanggal_mulai']) ?></strong></p>
        <form method="post" class="baris-form">
            <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="kondisi">
            <label for="kondisi">Perbarui kondisi:</label>
            <select name="kondisi" id="kondisi"><?= opsi(KONDISI, $t['kondisi']) ?></select>
            <button type="submit" class="btn-white">Simpan Kondisi</button>
        </form>
    </div>
</div>

<div class="dash-stats stat-3">
    <div class="summary-box"><span class="label">Total Aktivitas</span><span class="value"><?= $total ?></span><span class="note">catatan perawatan</span></div>
    <div class="summary-box"><span class="label">Perawatan Terakhir</span><span class="value kecil"><?= $terakhir && $terakhir['tanggal'] ? tgl($terakhir['tanggal']) : '-' ?></span>
        <span class="note"><?= $terakhir && $terakhir['tanggal'] ? e($terakhir['nama_perawatan']) : 'Belum pernah dirawat' ?></span></div>
    <div class="summary-box <?= $terakhir && $terakhir['tanggal'] && $terakhir['jadwal_berikutnya'] < date('Y-m-d') ? 'warn' : '' ?>"><span class="label">Jadwal Berikutnya</span>
        <span class="value kecil"><?= $terakhir && $terakhir['tanggal'] ? tgl($terakhir['jadwal_berikutnya']) : '-' ?></span>
        <span class="note">berdasarkan interval perawatan terakhir</span></div>
</div>

<div class="panel">
    <h3>Jadwal Perawatan</h3>
    <table class="wf-table">
        <thead><tr><th>Perawatan</th><th>Interval</th><th>Terakhir</th><th>Jadwal Berikutnya</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($jadwal as $j): $tl = (int)$j['terlambat_hari']; ?>
            <tr>
                <td><?= e($j['nama_perawatan']) ?></td><td>Setiap <?= (int)$j['interval_hari'] ?> hari</td>
                <td><?= tgl($j['terakhir']) ?></td><td><?= tgl($j['jadwal_berikutnya']) ?></td>
                <td><?php if ($tl > 0): ?><span class="badge late">Terlambat <?= $tl ?> hari</span>
                    <?php elseif ($tl === 0): ?><span class="badge">Jatuh tempo hari ini</span>
                    <?php else: ?><span class="badge aman"><?= -$tl ?> hari lagi</span><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$jadwal): ?><tr><td colspan="5" class="kosong">Belum ada jadwal karena belum ada catatan perawatan.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<div class="panel">
    <h3>Riwayat Perawatan</h3>
    <form method="get" class="baris-form riwayat-filter">
        <input type="hidden" name="id" value="<?= $id ?>">
        <label for="perawatan">Filter jenis perawatan:</label>
        <select name="perawatan" id="perawatan" onchange="this.form.submit()"><?= opsi($perawatList, $fP ?: '', 'Semua') ?></select>
        <?php if ($fP): ?><a class="btn-white" href="riwayat.php?id=<?= $id ?>">Reset</a><?php endif; ?>
    </form>
    <table class="wf-table">
        <thead><tr><th>Tanggal</th><th>Perawatan</th><th>Keterangan</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php foreach ($riwayat as $r): ?>
            <tr><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['nama_perawatan']) ?></td><td><?= e($r['keterangan']) ?></td>
                <td><a class="aksi" href="catatan-perawatan.php?ubah=<?= (int)$r['id_catatan'] ?>">Ubah</a></td></tr>
            <?php endforeach; ?>
            <?php if (!$riwayat): ?><tr><td colspan="4" class="kosong"><?= e(pesan_kosong($fP > 0, 'Belum ada catatan perawatan untuk tanaman ini.')) ?></td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php selesai();