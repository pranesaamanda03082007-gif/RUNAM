<?php
require 'koneksi.php';
require 'layout.php';

$totalTanaman = nilai("SELECT COUNT(*) FROM tanaman");
$totalJenis   = nilai("SELECT COUNT(*) FROM jenis_tanaman");
$totalPerawat = nilai("SELECT COUNT(*) FROM jenis_perawatan");
$bulanIni  = nilai("SELECT COUNT(*) FROM catatan_perawatan WHERE YEAR(tanggal)=YEAR(CURDATE()) AND MONTH(tanggal)=MONTH(CURDATE())");
$bulanLalu = nilai("SELECT COUNT(*) FROM catatan_perawatan WHERE YEAR(tanggal)=YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(tanggal)=MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
$selisih = $bulanIni - $bulanLalu;

// Jadwal perawatan yang sudah lewat (berdasarkan interval_hari tiap jenis perawatan)
$jmlTerlambat = nilai("SELECT COUNT(*) FROM v_jadwal_perawatan WHERE terlambat_hari > 0");
$belumPernah  = nilai("SELECT COUNT(*) FROM tanaman t WHERE NOT EXISTS (SELECT 1 FROM catatan_perawatan c WHERE c.id_tanaman = t.id_tanaman)");
$perlu = ambil("SELECT * FROM v_jadwal_perawatan WHERE terlambat_hari > 0 ORDER BY terlambat_hari DESC, nama_tanaman LIMIT 5");

$kondisi = ambil("SELECT kondisi, COUNT(*) AS jml FROM tanaman GROUP BY kondisi ORDER BY jml DESC");
$terbaru = ambil("SELECT c.tanggal, c.id_tanaman, t.nama_tanaman, jp.nama_perawatan, c.keterangan
                  FROM catatan_perawatan c JOIN tanaman t ON t.id_tanaman = c.id_tanaman
                  JOIN jenis_perawatan jp ON jp.id_perawatan = c.id_perawatan
                  ORDER BY c.tanggal DESC, c.id_catatan DESC LIMIT 5");

mulai('Dashboard', 'dashboard.php');
$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$namaUser = trim((string)($_SESSION['user']['nama'] ?? ''));
?>
<div class="welcome">
    <h2>Selamat datang di Ruang Tanam</h2>
    <p>Halo<?= $namaUser !== '' ? ', ' . e($namaUser) : '' ?>! Hari ini <?= $hari[(int)date('w')] ?>, <?= date('d/m/Y') ?>.
       <?= $jmlTerlambat > 0 ? 'Ada ' . (int)$jmlTerlambat . ' jadwal perawatan yang perlu diperhatikan.' : 'Semua jadwal perawatan masih aman.' ?></p>
</div>
<div class="quick-actions">
    <a href="catatan-perawatan.php?tambah=1" class="btn-black">+ Catat perawatan</a>
    <a href="tanaman.php?tambah=1" class="btn-white">+ Tambah tanaman</a>
</div>

<div class="dash-stats">
    <a class="summary-link" href="tanaman.php"><div class="summary-box"><span class="label">Total Tanaman</span><span class="value"><?= (int)$totalTanaman ?></span><span class="note">dari <?= (int)$totalJenis ?> jenis</span></div></a>
    <a class="summary-link" href="<?= e(url_q('catatan-perawatan.php', ['dari' => date('Y-m-01'), 'sampai' => date('Y-m-d')])) ?>"><div class="summary-box"><span class="label">Perawatan Bulan Ini</span><span class="value"><?= (int)$bulanIni ?></span><span class="note"><?= $selisih >= 0 ? 'naik ' . $selisih : 'turun ' . abs($selisih) ?> dari bulan lalu</span></div></a>
    <a class="summary-link" href="jenis-perawatan.php"><div class="summary-box"><span class="label">Jenis Perawatan</span><span class="value"><?= (int)$totalPerawat ?></span><span class="note">tersedia untuk dicatat</span></div></a>
    <a class="summary-link" href="perawatan-terakhir.php"><div class="summary-box warn"><span class="label">Jadwal Terlambat</span><span class="value"><?= (int)$jmlTerlambat ?></span><span class="note"><?= (int)$belumPernah ?> tanaman belum pernah dirawat</span></div></a>
</div>

<div class="dash-grid">
    <div class="panel">
        <h3>Perlu dirawat</h3>
        <?php if (!$perlu): ?>
            <p class="kosong">Semua jadwal perawatan masih aman.</p>
        <?php else: ?>
        <ul class="care-list">
            <?php foreach ($perlu as $r): ?>
            <li>
                <a class="baris-link" href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>">
                    <div><?= e($r['nama_tanaman']) ?><small><?= e($r['nama_perawatan']) ?> · jadwal <?= tgl($r['jadwal_berikutnya']) ?></small></div>
                    <span class="badge <?= $r['terlambat_hari'] > 7 ? 'late' : '' ?>">Terlambat <?= (int)$r['terlambat_hari'] ?> hari</span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <p class="footer-note"><a href="perawatan-terakhir.php" class="tautan-hijau">Lihat semua perawatan terakhir</a></p>
    </div>

    <div class="panel">
        <h3>Kondisi tanaman</h3>
        <table class="wf-table">
            <thead><tr><th>Kondisi</th><th>Jumlah</th></tr></thead>
            <tbody>
                <?php foreach ($kondisi as $r): ?>
                <tr data-href="<?= e(url_q('pencarian.php', ['kondisi' => $r['kondisi']])) ?>" class="klik" title="Klik untuk melihat daftar tanamannya">
                    <td><?= badge_kondisi($r['kondisi']) ?></td><td><a href="<?= e(url_q('pencarian.php', ['kondisi' => $r['kondisi']])) ?>"><?= (int)$r['jml'] ?></a></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$kondisi): ?><tr><td colspan="2" class="kosong">Belum ada tanaman.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <h3>Catatan terbaru</h3>
    <table class="wf-table">
        <thead><tr><th>Tanggal</th><th>Tanaman</th><th>Perawatan</th><th>Keterangan</th></tr></thead>
        <tbody>
            <?php foreach ($terbaru as $r): ?>
            <tr data-href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>" class="klik">
                <td><?= tgl($r['tanggal']) ?></td><td><a href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>"><?= e($r['nama_tanaman']) ?></a></td>
                <td><?= e($r['nama_perawatan']) ?></td><td><?= e($r['keterangan']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$terbaru): ?><tr><td colspan="4" class="kosong">Belum ada catatan perawatan.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php selesai();
