<?php
require 'koneksi.php';
require 'layout.php';
$halaman = 'tanaman.php';
$galat = [];
$f = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('aksi') === 'hapus') {
            $idh = (int)post('id');
            $row = ambil1("SELECT foto FROM tanaman WHERE id_tanaman=?", 'i', [$idh]);
            jalan("DELETE FROM tanaman WHERE id_tanaman=?", 'i', [$idh]);
            if ($row && $row['foto']) @unlink(__DIR__ . '/uploads/' . basename($row['foto']));
            kembali($halaman, 'Tanaman berhasil dihapus.');
        }

        $idt = (int)post('id');
        $lama = $idt ? ambil1("SELECT foto FROM tanaman WHERE id_tanaman=?", 'i', [$idt]) : null;
        $fotoLama = $lama['foto'] ?? '';

        $f = [
            'id_tanaman'   => $idt,
            'nama_tanaman' => post('nama_tanaman'),
            'id_jenis'     => (int)post('id_jenis') ?: '',
            'tanggal_mulai'=> post('tanggal_mulai'),
            'lokasi'       => post('lokasi') === '__lain' ? post('lokasi_lain') : post('lokasi'),
            'kondisi'      => post('kondisi'),
            'foto'         => $fotoLama,
        ];

        if ($f['nama_tanaman'] === '') $galat[] = 'Nama tanaman wajib diisi.';
        elseif (mb_strlen($f['nama_tanaman']) > 100) $galat[] = 'Nama tanaman maksimal 100 karakter.';
        elseif ((int)nilai("SELECT COUNT(*) FROM tanaman WHERE nama_tanaman=? AND id_tanaman<>?", 'si', [$f['nama_tanaman'], $idt]) > 0)
            $galat[] = 'Nama tanaman "' . $f['nama_tanaman'] . '" sudah ada. Gunakan nama lain.';

        if (!$f['id_jenis'] || (int)nilai("SELECT COUNT(*) FROM jenis_tanaman WHERE id_jenis=?", 'i', [$f['id_jenis']]) === 0)
            $galat[] = 'Jenis tanaman wajib dipilih.';

        if (!tanggal_valid($f['tanggal_mulai'])) $galat[] = 'Tanggal tanam/beli wajib diisi dengan benar.';
        elseif ($f['tanggal_mulai'] > date('Y-m-d')) $galat[] = 'Tanggal tanam/beli tidak boleh melewati hari ini.';

        if ($f['lokasi'] === '') $galat[] = 'Lokasi wajib diisi.';
        elseif (mb_strlen($f['lokasi']) > 100) $galat[] = 'Lokasi maksimal 100 karakter.';

        if (!isset(KONDISI[$f['kondisi']])) $galat[] = 'Kondisi tanaman wajib dipilih.';

        // Validasi foto (opsional)
        $ekstFoto = '';
        if (!empty($_FILES['foto']['name'])) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK)
                $galat[] = 'Foto gagal diunggah. Pilih ulang fotonya (maksimal 2 MB).';
            elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024)
                $galat[] = 'Ukuran foto maksimal 2 MB.';
            elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || @getimagesize($_FILES['foto']['tmp_name']) === false)
                $galat[] = 'Foto harus berupa gambar JPG, PNG, atau WEBP.';
            else
                $ekstFoto = $ext;
        }

        if (!$galat) {
            $fotoFinal = $fotoLama;
            if ($ekstFoto !== '') {
                if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0775, true);
                $baru = uniqid('t_') . '.' . $ekstFoto;
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/uploads/' . $baru)) {
                    $galat[] = 'Foto tidak bisa disimpan di folder uploads.';
                } else {
                    if ($fotoLama) @unlink(__DIR__ . '/uploads/' . basename($fotoLama));
                    $fotoFinal = $baru;
                }
            }
        }

        if (!$galat) {
            $fotoFinal = $fotoFinal ?: null;
            if ($idt) jalan("UPDATE tanaman SET nama_tanaman=?, id_jenis=?, tanggal_mulai=?, lokasi=?, kondisi=?, foto=? WHERE id_tanaman=?",
                            'sissssi', [$f['nama_tanaman'], $f['id_jenis'], $f['tanggal_mulai'], $f['lokasi'], $f['kondisi'], $fotoFinal, $idt]);
            else      jalan("INSERT INTO tanaman (nama_tanaman, id_jenis, tanggal_mulai, lokasi, kondisi, foto) VALUES (?,?,?,?,?,?)",
                            'sissss', [$f['nama_tanaman'], $f['id_jenis'], $f['tanggal_mulai'], $f['lokasi'], $f['kondisi'], $fotoFinal]);
            kembali($halaman, 'Data tanaman berhasil disimpan.');
        }
    } catch (mysqli_sql_exception $e) {
        $galat[] = $e->getCode() == 1062 ? 'Nama tanaman sudah ada. Gunakan nama lain.' : 'Gagal menyimpan data (kode ' . $e->getCode() . ').';
    }
}

// Pencarian & filter daftar
$q  = get('q');
$fj = (int)get('jenis');
$fk = get('kondisi');
$w  = ['(t.nama_tanaman LIKE ? OR t.lokasi LIKE ? OR jt.nama_jenis LIKE ?)'];
$tp = 'sss';
$pr = ["%$q%", "%$q%", "%$q%"];
if ($fj > 0)           { $w[] = 't.id_jenis = ?'; $tp .= 'i'; $pr[] = $fj; }
if (isset(KONDISI[$fk])) { $w[] = 't.kondisi = ?';  $tp .= 's'; $pr[] = $fk; }

$data = ambil("SELECT t.*, jt.nama_jenis FROM tanaman t JOIN jenis_tanaman jt ON jt.id_jenis = t.id_jenis
               WHERE " . implode(' AND ', $w) . " ORDER BY t.id_tanaman DESC", $tp, $pr);
$adaFilter = $q !== '' || $fj > 0 || isset(KONDISI[$fk]);

$ubah = isset($_GET['ubah']) ? ambil1("SELECT * FROM tanaman WHERE id_tanaman=?", 'i', [(int)$_GET['ubah']]) : null;
if ($f === null) $f = $ubah ?? ['id_tanaman' => 0, 'nama_tanaman' => '', 'id_jenis' => '', 'tanggal_mulai' => date('Y-m-d'), 'lokasi' => '', 'kondisi' => '', 'foto' => ''];

$jenis = array_column(ambil("SELECT id_jenis, nama_jenis FROM jenis_tanaman ORDER BY nama_jenis"), 'nama_jenis', 'id_jenis');

// Saran lokasi (bisa dipilih dari daftar, tetap boleh mengetik lokasi baru)
$lokasiDb = array_column(ambil("SELECT DISTINCT lokasi FROM tanaman WHERE lokasi <> '' ORDER BY lokasi"), 'lokasi');
$lokasiList = array_values(array_unique(array_merge(['Teras', 'Ruang Tamu', 'Kamar', 'Dapur', 'Halaman', 'Balkon', 'Meja Kerja', 'Kebun'], $lokasiDb)));
sort($lokasiList);

$tampilForm = $galat || $ubah || isset($_GET['tambah']); // form hanya muncul saat Tambah / Ubah

mulai('Tanaman', $halaman);
galat($galat);
?>
<div class="wireframe-layout">
    <div class="table-container">
        <div class="action-bar" style="justify-content:flex-end; gap:10px">
            <?php if ($adaFilter): ?><a href="<?= $halaman ?>" class="btn-white">Tampilkan semua</a><?php endif; ?>
            <a href="<?= $halaman ?>?tambah=1" class="btn-black" id="btnTambah">+ Tambah Tanaman</a>
        </div>
        <table class="wf-table">
            <thead><tr><th>Foto</th><th>Nama</th><th>Jenis</th><th>Tgl Tanam/Beli</th><th>Lokasi</th><th>Kondisi</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($data as $r): ?>
                <tr data-href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>" class="klik" title="Klik untuk melihat riwayat perawatan">
                    <td><?= foto($r['foto']) ?></td>
                    <td><a href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>"><?= e($r['nama_tanaman']) ?></a></td>
                    <td><?= e($r['nama_jenis']) ?></td>
                    <td><?= tgl($r['tanggal_mulai']) ?></td><td><?= e($r['lokasi']) ?></td><td><?= badge_kondisi($r['kondisi']) ?></td>
                    <td><?= aksi($r['id_tanaman'], 'Hapus tanaman ini? Semua catatan perawatannya juga akan ikut terhapus.', true) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$data): ?><tr><td colspan="7" class="kosong"><?= e(pesan_kosong($adaFilter, 'Belum ada tanaman.')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="form-container" id="panelForm" style="<?= $tampilForm ? '' : 'display:none' ?>">
        <h3><?= $f['id_tanaman'] ? 'Ubah' : 'Tambah' ?> Tanaman</h3>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int)$f['id_tanaman'] ?>">
            <div class="form-group"><label>Nama Tanaman <span class="wajib">*</span></label>
                <input type="text" name="nama_tanaman" maxlength="100" value="<?= e($f['nama_tanaman']) ?>" required data-unik="tanaman" placeholder="Contoh: Monstera A"></div>
            <div class="form-group"><label>Jenis <span class="wajib">*</span></label>
                <select name="id_jenis" required><?= opsi($jenis, $f['id_jenis'], 'Pilih jenis') ?></select></div>
            <div class="form-group"><label>Tanggal Tanam / Beli <span class="wajib">*</span></label>
                <input type="date" name="tanggal_mulai" value="<?= e($f['tanggal_mulai']) ?>" max="<?= date('Y-m-d') ?>" required data-default="today"></div>
            <div class="form-group"><label>Lokasi <span class="wajib">*</span></label>
                <?php $pilihan = array_combine($lokasiList, $lokasiList);
                      if ($f['lokasi'] !== '') $pilihan[$f['lokasi']] = $f['lokasi']; ?>
                <select name="lokasi" required onchange="var x=this.form.lokasi_lain, l=this.value==='__lain'; x.hidden=!l; x.required=l;">
                    <?= opsi($pilihan, $f['lokasi'], 'Pilih lokasi') ?>
                    <option value="__lain">Lainnya</option>
                </select>
                <input type="text" name="lokasi_lain" maxlength="100" placeholder="Ketik lokasi baru" style="margin-top:8px" hidden></div>
            <div class="form-group"><label>Kondisi <span class="wajib">*</span></label>
                <select name="kondisi" required><?= opsi(KONDISI, $f['kondisi'], 'Pilih kondisi') ?></select></div>
            <div class="form-group">
                <label>Foto <?= !empty($f['foto']) ? '(kosongkan jika tidak diganti)' : '' ?></label>
                <?php if (!empty($f['foto'])) echo foto($f['foto'], 'box-placeholder', 70); ?>
                <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
                <small class="bantuan">JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
            </div>
            <div class="form-buttons"><button type="submit" class="btn-black">Simpan</button><a href="<?= $halaman ?>" class="btn-white" id="btnBatal">Batal</a></div>
        </form>
    </div>
</div>
<?php selesai();
