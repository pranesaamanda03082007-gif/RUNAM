<?php
require 'koneksi.php';
require 'layout.php';

$nama    = get('nama');
$jenis   = (int)get('jenis');
$lokasi  = get('lokasi');
$kondisi = get('kondisi');
$dari    = tanggal_valid(get('dari'))   ? get('dari')   : '';
$sampai  = tanggal_valid(get('sampai')) ? get('sampai') : '';

$w = []; $tp = ''; $pr = [];
if ($nama !== '')    { $w[] = "t.nama_tanaman LIKE ?"; $tp .= 's'; $pr[] = "%$nama%"; }
if ($jenis > 0)      { $w[] = "t.id_jenis = ?";        $tp .= 'i'; $pr[] = $jenis; }
if ($lokasi !== '')  { $w[] = "t.lokasi = ?";          $tp .= 's'; $pr[] = $lokasi; }
if (isset(KONDISI[$kondisi])) { $w[] = "t.kondisi = ?"; $tp .= 's'; $pr[] = $kondisi; }
// Periode: tanaman yang punya catatan perawatan pada rentang tanggal tersebut
if ($dari !== '' || $sampai !== '') {
    $ex = "EXISTS (SELECT 1 FROM catatan_perawatan c WHERE c.id_tanaman = t.id_tanaman";
    if ($dari !== '')   { $ex .= " AND c.tanggal >= ?"; $tp .= 's'; $pr[] = $dari; }
    if ($sampai !== '') { $ex .= " AND c.tanggal <= ?"; $tp .= 's'; $pr[] = $sampai; }
    $w[] = $ex . ")";
}
$adaFilter = $w !== [];

$hasil = ambil("SELECT t.*, jt.nama_jenis, v.nama_perawatan, v.tanggal AS tgl_rawat
                FROM tanaman t JOIN jenis_tanaman jt ON jt.id_jenis = t.id_jenis
                LEFT JOIN v_perawatan_terakhir v ON v.id_tanaman = t.id_tanaman"
               . ($w ? " WHERE " . implode(' AND ', $w) : "") . " ORDER BY t.nama_tanaman", $tp, $pr);

$jenisList  = array_column(ambil("SELECT id_jenis, nama_jenis FROM jenis_tanaman ORDER BY nama_jenis"), 'nama_jenis', 'id_jenis');
$lokasiList = array_column(ambil("SELECT DISTINCT lokasi FROM tanaman WHERE lokasi <> '' ORDER BY lokasi"), 'lokasi', 'lokasi');

mulai('Pencarian Tanaman', 'pencarian.php');
?>
<form method="get" class="search-filter-box filter-banyak">
    <div class="filter-group"><label>Nama</label><input type="text" name="nama" placeholder="Nama tanaman" value="<?= e($nama) ?>"></div>
    <div class="filter-group"><label>Jenis</label><select name="jenis"><?= opsi($jenisList, $jenis ?: '', 'Semua Jenis') ?></select></div>
    <div class="filter-group"><label>Lokasi</label><select name="lokasi"><?= opsi($lokasiList, $lokasi, 'Semua Lokasi') ?></select></div>
    <div class="filter-group"><label>Kondisi</label><select name="kondisi"><?= opsi(KONDISI, $kondisi, 'Semua Kondisi') ?></select></div>
    <div class="filter-group"><label>Dirawat dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
    <div class="filter-group"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
    <button type="submit" class="btn-black btn-search">Cari</button>
    <?php if ($adaFilter): ?><a href="pencarian.php" class="btn-white btn-search">Reset</a><?php endif; ?>
</form>
<p class="search-result-text">Hasil pencarian: <?= count($hasil) ?> tanaman ditemukan</p>
<table class="wf-table full-width">
    <thead><tr><th>Foto</th><th>Nama</th><th>Jenis</th><th>Lokasi</th><th>Kondisi</th><th>Perawatan Terakhir</th></tr></thead>
    <tbody>
        <?php foreach ($hasil as $r): ?>
        <tr data-href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>" class="klik" title="Klik untuk melihat riwayat perawatan">
            <td><?= foto($r['foto']) ?></td>
            <td><a href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>"><?= e($r['nama_tanaman']) ?></a></td>
            <td><?= e($r['nama_jenis']) ?></td>
            <td><?= e($r['lokasi']) ?></td><td><?= badge_kondisi($r['kondisi']) ?></td>
            <td><?= $r['tgl_rawat'] ? e($r['nama_perawatan']) . ', ' . tgl($r['tgl_rawat']) : 'Belum pernah' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$hasil): ?><tr><td colspan="6" class="kosong"><?= e(pesan_kosong($adaFilter, 'Belum ada tanaman.')) ?></td></tr><?php endif; ?>
    </tbody>
</table>
<?php selesai();