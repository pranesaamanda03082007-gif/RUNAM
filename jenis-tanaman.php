<?php
require 'koneksi.php';
require 'layout.php';
$halaman = 'jenis-tanaman.php';
$galat = [];
$f = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('aksi') === 'hapus') {
            $idh = (int)post('id');
            $dipakai = (int)nilai("SELECT COUNT(*) FROM tanaman WHERE id_jenis=?", 'i', [$idh]);
            if ($dipakai > 0)
                kembali($halaman, "Jenis tanaman tidak bisa dihapus karena masih dipakai oleh $dipakai tanaman.", 'gagal');
            jalan("DELETE FROM jenis_tanaman WHERE id_jenis=?", 'i', [$idh]);
            kembali($halaman, 'Jenis tanaman berhasil dihapus.');
        }

        $f = ['id_jenis' => (int)post('id'), 'nama_jenis' => post('nama_jenis'), 'deskripsi' => post('deskripsi')];

        if ($f['nama_jenis'] === '') $galat[] = 'Nama jenis wajib diisi.';
        elseif (mb_strlen($f['nama_jenis']) > 80) $galat[] = 'Nama jenis maksimal 80 karakter.';
        elseif ((int)nilai("SELECT COUNT(*) FROM jenis_tanaman WHERE nama_jenis=? AND id_jenis<>?", 'si', [$f['nama_jenis'], $f['id_jenis']]) > 0)
            $galat[] = 'Nama jenis "' . $f['nama_jenis'] . '" sudah ada. Gunakan nama lain.';
        if (mb_strlen($f['deskripsi']) > 1000) $galat[] = 'Deskripsi maksimal 1000 karakter.';

        if (!$galat) {
            $desk = $f['deskripsi'] !== '' ? $f['deskripsi'] : null;
            if ($f['id_jenis']) jalan("UPDATE jenis_tanaman SET nama_jenis=?, deskripsi=? WHERE id_jenis=?", 'ssi', [$f['nama_jenis'], $desk, $f['id_jenis']]);
            else                jalan("INSERT INTO jenis_tanaman (nama_jenis, deskripsi) VALUES (?, ?)", 'ss', [$f['nama_jenis'], $desk]);
            kembali($halaman, 'Data jenis tanaman berhasil disimpan.');
        }
    } catch (mysqli_sql_exception $e) {
        $galat[] = $e->getCode() == 1062 ? 'Nama jenis sudah ada. Gunakan nama lain.' : 'Gagal menyimpan data (kode ' . $e->getCode() . ').';
    }
}

$q = get('q');
$data = ambil("SELECT jt.*, (SELECT COUNT(*) FROM tanaman t WHERE t.id_jenis = jt.id_jenis) AS jumlah
               FROM jenis_tanaman jt WHERE jt.nama_jenis LIKE ? OR jt.deskripsi LIKE ? ORDER BY jt.id_jenis", 'ss', ["%$q%", "%$q%"]);
$ubah = isset($_GET['ubah']) ? ambil1("SELECT * FROM jenis_tanaman WHERE id_jenis=?", 'i', [(int)$_GET['ubah']]) : null;
if ($f === null) $f = $ubah ?? ['id_jenis' => 0, 'nama_jenis' => '', 'deskripsi' => ''];

$tampilForm = $galat || $ubah || isset($_GET['tambah']); // form hanya muncul saat Tambah / Ubah

mulai('Jenis Tanaman', $halaman);
galat($galat);
?>
<div class="wireframe-layout">
    <div class="table-container">
        <form method="get" class="action-bar" style="justify-content:flex-end">
            <a href="<?= $halaman ?>?tambah=1" class="btn-black" id="btnTambah">+ Tambah Jenis</a>
        </form>
        <table class="wf-table">
            <thead><tr><th>No</th><th>Nama Jenis</th><th>Deskripsi</th><th>Jumlah Tanaman</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($data as $i => $r): ?>
                <tr data-href="<?= e(url_q('tanaman.php', ['jenis' => $r['id_jenis']])) ?>" class="klik" title="Klik untuk melihat tanaman jenis ini">
                    <td><?= $i + 1 ?></td><td><?= e($r['nama_jenis']) ?></td><td><?= e($r['deskripsi']) ?></td>
                    <td><a href="<?= e(url_q('tanaman.php', ['jenis' => $r['id_jenis']])) ?>"><?= (int)$r['jumlah'] ?> tanaman</a></td>
                    <td><?= aksi($r['id_jenis'], $r['jumlah'] > 0 ? 'Jenis ini dipakai ' . (int)$r['jumlah'] . ' tanaman dan tidak bisa dihapus. Tetap coba hapus?' : 'Hapus jenis tanaman ini?') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$data): ?><tr><td colspan="5" class="kosong"><?= e(pesan_kosong($q !== '')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="form-container" id="panelForm" style="<?= $tampilForm ? '' : 'display:none' ?>">
        <h3><?= $f['id_jenis'] ? 'Ubah' : 'Tambah' ?> Jenis Tanaman</h3>
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$f['id_jenis'] ?>">
            <div class="form-group"><label>Nama Jenis <span class="wajib">*</span></label>
                <input type="text" name="nama_jenis" maxlength="80" value="<?= e($f['nama_jenis']) ?>" required data-unik="jenis_tanaman"></div>
            <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="5" maxlength="1000"><?= e($f['deskripsi']) ?></textarea></div>
            <div class="form-buttons"><button type="submit" class="btn-black">Simpan</button><a href="<?= $halaman ?>" class="btn-white" id="btnBatal">Batal</a></div>
        </form>
    </div>
</div>
<?php selesai();
