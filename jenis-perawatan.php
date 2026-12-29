<?php
require 'koneksi.php';
require 'layout.php';
$halaman = 'jenis-perawatan.php';
$galat = [];
$f = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('aksi') === 'hapus') {
            $idh = (int)post('id');
            $dipakai = (int)nilai("SELECT COUNT(*) FROM catatan_perawatan WHERE id_perawatan=?", 'i', [$idh]);
            if ($dipakai > 0)
                kembali($halaman, "Jenis perawatan tidak bisa dihapus karena masih dipakai di $dipakai catatan.", 'gagal');
            jalan("DELETE FROM jenis_perawatan WHERE id_perawatan=?", 'i', [$idh]);
            kembali($halaman, 'Jenis perawatan berhasil dihapus.');
        }

        $f = ['id_perawatan' => (int)post('id'), 'nama_perawatan' => post('nama_perawatan'),
              'interval_hari' => post('interval_hari'), 'keterangan' => post('keterangan')];

        if ($f['nama_perawatan'] === '') $galat[] = 'Nama perawatan wajib diisi.';
        elseif (mb_strlen($f['nama_perawatan']) > 80) $galat[] = 'Nama perawatan maksimal 80 karakter.';
        elseif ((int)nilai("SELECT COUNT(*) FROM jenis_perawatan WHERE nama_perawatan=? AND id_perawatan<>?", 'si', [$f['nama_perawatan'], $f['id_perawatan']]) > 0)
            $galat[] = 'Nama perawatan "' . $f['nama_perawatan'] . '" sudah ada. Gunakan nama lain.';

        if (!ctype_digit($f['interval_hari']) || (int)$f['interval_hari'] < 1 || (int)$f['interval_hari'] > 365)
            $galat[] = 'Interval harus berupa angka 1 sampai 365 hari.';
        if (mb_strlen($f['keterangan']) > 1000) $galat[] = 'Keterangan maksimal 1000 karakter.';

        if (!$galat) {
            $ket = $f['keterangan'] !== '' ? $f['keterangan'] : null;
            $iv = (int)$f['interval_hari'];
            if ($f['id_perawatan']) jalan("UPDATE jenis_perawatan SET nama_perawatan=?, interval_hari=?, keterangan=? WHERE id_perawatan=?", 'sisi', [$f['nama_perawatan'], $iv, $ket, $f['id_perawatan']]);
            else                    jalan("INSERT INTO jenis_perawatan (nama_perawatan, interval_hari, keterangan) VALUES (?, ?, ?)", 'sis', [$f['nama_perawatan'], $iv, $ket]);
            kembali($halaman, 'Data jenis perawatan berhasil disimpan.');
        }
    } catch (mysqli_sql_exception $e) {
        $galat[] = $e->getCode() == 1062 ? 'Nama perawatan sudah ada. Gunakan nama lain.' : 'Gagal menyimpan data (kode ' . $e->getCode() . ').';
    }
}

$q = get('q');
$data = ambil("SELECT jp.*, (SELECT COUNT(*) FROM catatan_perawatan c WHERE c.id_perawatan = jp.id_perawatan) AS dipakai
               FROM jenis_perawatan jp WHERE jp.nama_perawatan LIKE ? OR jp.keterangan LIKE ? ORDER BY jp.id_perawatan", 'ss', ["%$q%", "%$q%"]);
$ubah = isset($_GET['ubah']) ? ambil1("SELECT * FROM jenis_perawatan WHERE id_perawatan=?", 'i', [(int)$_GET['ubah']]) : null;
if ($f === null) $f = $ubah ?? ['id_perawatan' => 0, 'nama_perawatan' => '', 'interval_hari' => 7, 'keterangan' => ''];

$tampilForm = $galat || $ubah || isset($_GET['tambah']); // form hanya muncul saat Tambah / Ubah

mulai('Jenis Perawatan', $halaman);
galat($galat);
?>
<div class="wireframe-layout">
    <div class="table-container">
        <form method="get" class="action-bar" style="justify-content:flex-end">
            <a href="<?= $halaman ?>?tambah=1" class="btn-black" id="btnTambah">+ Tambah Jenis</a>
        </form>
        <table class="wf-table">
            <thead><tr><th>No</th><th>Nama Perawatan</th><th>Interval</th><th>Keterangan</th><th>Dipakai</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($data as $i => $r): ?>
                <tr data-href="<?= e(url_q('catatan-perawatan.php', ['perawatan' => $r['id_perawatan']])) ?>" class="klik" title="Klik untuk melihat catatan perawatan ini">
                    <td><?= $i + 1 ?></td><td><?= e($r['nama_perawatan']) ?></td><td>Setiap <?= (int)$r['interval_hari'] ?> hari</td>
                    <td><?= e($r['keterangan']) ?></td>
                    <td><a href="<?= e(url_q('catatan-perawatan.php', ['perawatan' => $r['id_perawatan']])) ?>"><?= (int)$r['dipakai'] ?> catatan</a></td>
                    <td><?= aksi($r['id_perawatan'], $r['dipakai'] > 0 ? 'Jenis perawatan ini dipakai ' . (int)$r['dipakai'] . ' catatan dan tidak bisa dihapus. Tetap coba hapus?' : 'Hapus jenis perawatan ini?') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$data): ?><tr><td colspan="6" class="kosong"><?= e(pesan_kosong($q !== '')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="form-container" id="panelForm" style="<?= $tampilForm ? '' : 'display:none' ?>">
        <h3><?= $f['id_perawatan'] ? 'Ubah' : 'Tambah' ?> Jenis Perawatan</h3>
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$f['id_perawatan'] ?>">
            <div class="form-group"><label>Nama Perawatan <span class="wajib">*</span></label>
                <input type="text" name="nama_perawatan" maxlength="80" value="<?= e($f['nama_perawatan']) ?>" required data-unik="jenis_perawatan" placeholder="Contoh: Penyiraman"></div>
            <div class="form-group"><label>Interval (hari) <span class="wajib">*</span></label>
                <input type="number" name="interval_hari" min="1" max="365" value="<?= e($f['interval_hari']) ?>" required data-default="7">
                <small class="bantuan">Perawatan diulang setiap berapa hari. Dipakai untuk jadwal berikutnya.</small></div>
            <div class="form-group"><label>Keterangan</label><textarea name="keterangan" rows="4" maxlength="1000"><?= e($f['keterangan']) ?></textarea></div>
            <div class="form-buttons"><button type="submit" class="btn-black">Simpan</button><a href="<?= $halaman ?>" class="btn-white" id="btnBatal">Batal</a></div>
        </form>
    </div>
</div>
<?php selesai();
