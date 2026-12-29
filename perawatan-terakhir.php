<?php
require 'koneksi.php';
require 'layout.php';

$q = get('q');
// Yang belum pernah dirawat tampil paling atas, lalu yang paling lama belum dirawat.
$data = ambil("SELECT * FROM v_perawatan_terakhir WHERE nama_tanaman LIKE ? OR lokasi LIKE ?
               ORDER BY (tanggal IS NULL) DESC, tanggal ASC, nama_tanaman", 'ss', ["%$q%", "%$q%"]);

mulai('Aktivitas Perawatan Terakhir', 'perawatan-terakhir.php');
?>

<div class="cards-grid">
    <?php foreach ($data as $r):
        $telat = $r['tanggal'] !== null && $r['jadwal_berikutnya'] < date('Y-m-d');
    ?>
    <a class="wf-card klik" href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>" title="Klik untuk melihat riwayat <?= e($r['nama_tanaman']) ?>">
        <?= foto($r['foto'], 'card-img-placeholder', 75) ?>
        <div class="card-info">
            <strong><?= e($r['nama_tanaman']) ?></strong>
            <?php if ($r['tanggal'] === null): ?>
                <span>Belum pernah dirawat</span>
                <span class="rel late">Belum ada catatan</span>
            <?php else: ?>
                <span><?= e($r['nama_perawatan']) ?> · <?= tgl($r['tanggal']) ?></span>
                <span>Jadwal berikutnya: <?= tgl($r['jadwal_berikutnya']) ?></span>
                <span class="rel <?= $telat ? 'late' : '' ?>"><?= $r['hari_lalu'] == 0 ? 'Hari ini' : (int)$r['hari_lalu'] . ' hari lalu' ?><?= $telat ? ' · jadwal terlewat' : '' ?></span>
            <?php endif; ?>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php if (!$data): ?><p class="kosong"><?= e(pesan_kosong($q !== '', 'Belum ada tanaman.')) ?></p><?php endif; ?>
<p class="footer-note">Klik kartu untuk melihat riwayat perawatan tanaman. Urutan: yang belum pernah / paling lama belum dirawat di atas.</p>
<?php selesai();
