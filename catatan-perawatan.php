<?php
require 'koneksi.php';
require 'layout.php';
$halaman = 'catatan-perawatan.php';
$galat = [];
$f = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('aksi') === 'hapus') {
            jalan("DELETE FROM catatan_perawatan WHERE id_catatan=?", 'i', [(int)post('id')]);
            kembali($halaman, 'Catatan perawatan berhasil dihapus.');
        }

        $f = [
            'id_catatan'   => (int)post('id'),
            'tanggal'      => post('tanggal'),
            'id_tanaman'   => (int)post('id_tanaman') ?: '',
            'id_perawatan' => (int)post('id_perawatan') ?: '',
            'keterangan'   => post('keterangan'),
            'kondisi_baru' => post('kondisi_baru'),
        ];

        if (!$f['id_tanaman'] || (int)nilai("SELECT COUNT(*) FROM tanaman WHERE id_tanaman=?", 'i', [$f['id_tanaman']]) === 0)
            $galat[] = 'Tanaman wajib dipilih.';
        if (!$f['id_perawatan'] || (int)nilai("SELECT COUNT(*) FROM jenis_perawatan WHERE id_perawatan=?", 'i', [$f['id_perawatan']]) === 0)
            $galat[] = 'Jenis perawatan wajib dipilih.';
        if (!tanggal_valid($f['tanggal'])) $galat[] = 'Tanggal wajib diisi dengan benar.';
        elseif ($f['tanggal'] > date('Y-m-d')) $galat[] = 'Tanggal tidak boleh melewati hari ini (catat setelah perawatan dilakukan).';
        if (mb_strlen($f['keterangan']) > 200) $galat[] = 'Keterangan maksimal 200 karakter.';
        if ($f['kondisi_baru'] !== '' && !isset(KONDISI[$f['kondisi_baru']])) $galat[] = 'Kondisi baru tidak valid.';

        if (!$galat) {
            $ket = $f['keterangan'] !== '' ? $f['keterangan'] : null;
            if ($f['id_catatan'])
                jalan("UPDATE catatan_perawatan SET tanggal=?, id_tanaman=?, id_perawatan=?, keterangan=? WHERE id_catatan=?",
                      'siisi', [$f['tanggal'], $f['id_tanaman'], $f['id_perawatan'], $ket, $f['id_catatan']]);
            else
                jalan("INSERT INTO catatan_perawatan (tanggal, id_tanaman, id_perawatan, keterangan) VALUES (?,?,?,?)",
                      'siis', [$f['tanggal'], $f['id_tanaman'], $f['id_perawatan'], $ket]);
            // Alur 4: perbarui kondisi tanaman sekalian saat mencatat
            if ($f['kondisi_baru'] !== '')
                jalan("UPDATE tanaman SET kondisi=? WHERE id_tanaman=?", 'si', [$f['kondisi_baru'], $f['id_tanaman']]);
            kembali($halaman, 'Catatan perawatan berhasil disimpan.');
        }
    } catch (mysqli_sql_exception $e) {
        $galat[] = 'Gagal menyimpan data (kode ' . $e->getCode() . ').';
    }
}

// Filter daftar
$q   = get('q');
$fT  = (int)get('tanaman');
$fP  = (int)get('perawatan');
$fJ  = (int)get('jenis');
$fL  = get('lokasi');
$dari   = tanggal_valid(get('dari'))   ? get('dari')   : '';
$sampai = tanggal_valid(get('sampai')) ? get('sampai') : '';

$w  = ['(t.nama_tanaman LIKE ? OR jp.nama_perawatan LIKE ? OR c.keterangan LIKE ?)'];
$tp = 'sss';
$pr = ["%$q%", "%$q%", "%$q%"];
if ($fT > 0)     { $w[] = 'c.id_tanaman = ?';   $tp .= 'i'; $pr[] = $fT; }
if ($fP > 0)     { $w[] = 'c.id_perawatan = ?'; $tp .= 'i'; $pr[] = $fP; }
if ($fJ > 0)     { $w[] = 't.id_jenis = ?';     $tp .= 'i'; $pr[] = $fJ; }
if ($fL !== '')  { $w[] = 't.lokasi = ?';       $tp .= 's'; $pr[] = $fL; }
if ($dari !== '')   { $w[] = 'c.tanggal >= ?';  $tp .= 's'; $pr[] = $dari; }
if ($sampai !== '') { $w[] = 'c.tanggal <= ?';  $tp .= 's'; $pr[] = $sampai; }

$adaFilter = $q !== '' || $fT || $fP || $fJ || $fL !== '' || $dari !== '' || $sampai !== '';

$data = ambil("SELECT c.*, t.nama_tanaman, jp.nama_perawatan FROM catatan_perawatan c
               JOIN tanaman t ON t.id_tanaman = c.id_tanaman JOIN jenis_perawatan jp ON jp.id_perawatan = c.id_perawatan
               WHERE " . implode(' AND ', $w) . " ORDER BY c.tanggal DESC, c.id_catatan DESC", $tp, $pr);

$ubah = isset($_GET['ubah']) ? ambil1("SELECT * FROM catatan_perawatan WHERE id_catatan=?", 'i', [(int)$_GET['ubah']]) : null;
if ($f === null) {
    $f = $ubah ?? ['id_catatan' => 0, 'tanggal' => date('Y-m-d'), 'id_tanaman' => isset($_GET['tambah']) && $fT ? $fT : '',
                   'id_perawatan' => '', 'keterangan' => ''];
    $f['kondisi_baru'] = '';
}

$tanaman  = array_column(ambil("SELECT id_tanaman, nama_tanaman FROM tanaman ORDER BY nama_tanaman"), 'nama_tanaman', 'id_tanaman');
$perawat  = array_column(ambil("SELECT id_perawatan, nama_perawatan FROM jenis_perawatan ORDER BY nama_perawatan"), 'nama_perawatan', 'id_perawatan');
$jenisTan = array_column(ambil("SELECT id_jenis, nama_jenis FROM jenis_tanaman ORDER BY nama_jenis"), 'nama_jenis', 'id_jenis');
$lokasi   = array_column(ambil("SELECT DISTINCT lokasi FROM tanaman WHERE lokasi <> '' ORDER BY lokasi"), 'lokasi', 'lokasi');

$tampilForm = $galat || $ubah || isset($_GET['tambah']); // form hanya muncul saat Tambah / Ubah

mulai('Catatan Perawatan', $halaman);
galat($galat);
?>
<div class="wireframe-layout">
    <div class="table-container">
        <div class="bar-judul">
            <span class="search-result-text"><?= count($data) ?> catatan<?= $adaFilter ? ' ditemukan' : '' ?></span>
            <?php if ($adaFilter): ?><a href="<?= $halaman ?>" class="btn-white">Tampilkan semua</a><?php endif; ?>
            <a href="<?= e(url_q($halaman, ['tambah' => 1, 'tanaman' => $fT])) ?>" class="btn-black" id="btnTambah">+ Tambah Catatan</a>
        </div>
        <table class="wf-table">
            <thead><tr><th>Tanggal</th><th>Tanaman</th><th>Jenis</th><th>Keterangan</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($data as $r): ?>
                <tr>
                    <td><?= tgl($r['tanggal']) ?></td>
                    <td><a href="riwayat.php?id=<?= (int)$r['id_tanaman'] ?>"><?= e($r['nama_tanaman']) ?></a></td>
                    <td><?= e($r['nama_perawatan']) ?></td><td><?= e($r['keterangan']) ?></td>
                    <td><?= aksi($r['id_catatan'], 'Hapus catatan perawatan ini?') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$data): ?><tr><td colspan="5" class="kosong"><?= e(pesan_kosong($adaFilter, 'Belum ada catatan.')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="form-container" id="panelForm" style="<?= $tampilForm ? '' : 'display:none' ?>">
        <h3><?= $f['id_catatan'] ? 'Ubah' : 'Tambah' ?> Catatan</h3>
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$f['id_catatan'] ?>">
            <div class="form-group"><label>Tanggal <span class="wajib">*</span></label>
                <input type="date" name="tanggal" value="<?= e($f['tanggal']) ?>" max="<?= date('Y-m-d') ?>" required data-default="today"></div>
            <div class="form-group"><label>Tanaman <span class="wajib">*</span></label>
                <select name="id_tanaman" required><?= opsi($tanaman, $f['id_tanaman'], 'Pilih tanaman') ?></select></div>
            <div class="form-group"><label>Jenis Perawatan <span class="wajib">*</span></label>
                <select name="id_perawatan" required><?= opsi($perawat, $f['id_perawatan'], 'Pilih jenis') ?></select></div>
            <div class="form-group"><label>Keterangan</label><textarea name="keterangan" rows="3" maxlength="200"><?= e($f['keterangan']) ?></textarea></div>
            <div class="form-group"><label>Perbarui kondisi tanaman (opsional)</label>
                <select name="kondisi_baru"><?= opsi(KONDISI, $f['kondisi_baru'], 'Tidak diubah') ?></select></div>
            <div class="form-buttons"><button type="submit" class="btn-black">Simpan</button><a href="<?= $halaman ?>" class="btn-white" id="btnBatal">Batal</a></div>
        </form>
    </div>
</div>
<?php selesai();
