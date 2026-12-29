<?php
require 'koneksi.php';
require 'layout.php';

$namaBulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
              7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

// ---------- Filter: periode, jenis, lokasi ----------
$dari   = get('dari');
$sampai = get('sampai');
if (!tanggal_valid($dari))   $dari   = (new DateTime('first day of this month'))->modify('-5 months')->format('Y-m-d');
if (!tanggal_valid($sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) { $tmp = $dari; $dari = $sampai; $sampai = $tmp; }
$fJenis  = (int)get('jenis');
$fLokasi = get('lokasi');

// Syarat tambahan untuk tabel tanaman (alias t)
$wT = ''; $tT = ''; $pT = [];
if ($fJenis > 0)     { $wT .= ' AND t.id_jenis = ?'; $tT .= 'i'; $pT[] = $fJenis; }
if ($fLokasi !== '') { $wT .= ' AND t.lokasi = ?';   $tT .= 's'; $pT[] = $fLokasi; }
$tPeriode = 'ss' . $tT;
$pPeriode = array_merge([$dari, $sampai], $pT);

// ---------- Ringkasan (diambil dari database) ----------
$totalTanaman = (int)nilai("SELECT COUNT(*) FROM tanaman t WHERE 1=1 $wT", $tT, $pT);
$ringkas = ambil1("SELECT COUNT(*) AS aktivitas, COUNT(DISTINCT c.id_tanaman) AS dirawat
                   FROM catatan_perawatan c JOIN tanaman t ON t.id_tanaman = c.id_tanaman
                   WHERE c.tanggal BETWEEN ? AND ? $wT", $tPeriode, $pPeriode);
$totalAktivitas = (int)$ringkas['aktivitas'];
$totalDirawat   = (int)$ringkas['dirawat'];

// ---------- 1. Rekap per periode (bulan) ----------
$awalBulan = new DateTime(substr($dari, 0, 7) . '-01');
$akhirBulan = new DateTime(substr($sampai, 0, 7) . '-01');
$batas = (clone $akhirBulan)->modify('-35 months'); // paling banyak 36 bulan
if ($awalBulan < $batas) $awalBulan = $batas;

$bulan = [];
for ($d = clone $awalBulan; $d <= $akhirBulan; $d->modify('+1 month')) {
    $awal  = $d->format('Y-m-01');
    $akhir = $d->format('Y-m-t');
    $bulan[$d->format('Y-m')] = [
        'label' => $namaBulan[(int)$d->format('n')] . ' ' . $d->format('Y'),
        'url'   => url_q('catatan-perawatan.php', [
            'dari' => max($awal, $dari), 'sampai' => min($akhir, $sampai), 'jenis' => $fJenis, 'lokasi' => $fLokasi,
        ]),
        'aktivitas' => 0, 'dirawat' => 0, 'baru' => 0,
    ];
}
$mulaiQuery = array_key_first($bulan) . '-01';
foreach (ambil("SELECT DATE_FORMAT(c.tanggal, '%Y-%m') AS periode, COUNT(*) AS aktivitas, COUNT(DISTINCT c.id_tanaman) AS dirawat
                FROM catatan_perawatan c JOIN tanaman t ON t.id_tanaman = c.id_tanaman
                WHERE c.tanggal BETWEEN ? AND ? $wT GROUP BY periode",
               $tPeriode, array_merge([max($dari, $mulaiQuery), $sampai], $pT)) as $r) {
    if (isset($bulan[$r['periode']])) { $bulan[$r['periode']]['aktivitas'] = (int)$r['aktivitas']; $bulan[$r['periode']]['dirawat'] = (int)$r['dirawat']; }
}
foreach (ambil("SELECT DATE_FORMAT(t.tanggal_mulai, '%Y-%m') AS periode, COUNT(*) AS baru
                FROM tanaman t WHERE t.tanggal_mulai BETWEEN ? AND ? $wT GROUP BY periode",
               $tPeriode, array_merge([max($dari, $mulaiQuery), $sampai], $pT)) as $r) {
    if (isset($bulan[$r['periode']])) $bulan[$r['periode']]['baru'] = (int)$r['baru'];
}
$totalBaru = array_sum(array_column($bulan, 'baru'));

// ---------- 2. Rekap per jenis perawatan ----------
$perPerawatan = ambil("SELECT jp.id_perawatan, jp.nama_perawatan, COUNT(x.id_catatan) AS aktivitas, COUNT(DISTINCT x.id_tanaman) AS dirawat
                       FROM jenis_perawatan jp
                       LEFT JOIN (SELECT c.id_catatan, c.id_tanaman, c.id_perawatan
                                  FROM catatan_perawatan c JOIN tanaman t ON t.id_tanaman = c.id_tanaman
                                  WHERE c.tanggal BETWEEN ? AND ? $wT) x ON x.id_perawatan = jp.id_perawatan
                       GROUP BY jp.id_perawatan, jp.nama_perawatan
                       ORDER BY aktivitas DESC, jp.nama_perawatan", $tPeriode, $pPeriode);

// ---------- 3. Daftar tanaman per jenis ----------
$onJ = $fLokasi !== '' ? ' AND t.lokasi = ?' : '';
$whJ = $fJenis > 0 ? ' WHERE jt.id_jenis = ?' : '';
$tJ = ($fLokasi !== '' ? 's' : '') . ($fJenis > 0 ? 'i' : '');
$pJ = array_merge($fLokasi !== '' ? [$fLokasi] : [], $fJenis > 0 ? [$fJenis] : []);
$perJenis = ambil("SELECT jt.id_jenis, jt.nama_jenis, COUNT(t.id_tanaman) AS jumlah
                   FROM jenis_tanaman jt LEFT JOIN tanaman t ON t.id_jenis = jt.id_jenis $onJ
                   $whJ GROUP BY jt.id_jenis, jt.nama_jenis ORDER BY jt.nama_jenis", $tJ, $pJ);

// ---------- 4. Daftar tanaman per lokasi ----------
$perLokasi = ambil("SELECT t.lokasi, COUNT(*) AS jumlah FROM tanaman t
                    WHERE t.lokasi <> '' $wT GROUP BY t.lokasi ORDER BY jumlah DESC, t.lokasi", $tT, $pT);

// ---------- 5. Daftar tanaman berdasarkan kondisi ----------
$hitungKondisi = array_fill_keys(array_keys(KONDISI), 0);
foreach (ambil("SELECT t.kondisi, COUNT(*) AS jumlah FROM tanaman t WHERE 1=1 $wT GROUP BY t.kondisi", $tT, $pT) as $r)
    $hitungKondisi[$r['kondisi']] = (int)$r['jumlah'];

$jenisList  = array_column(ambil("SELECT id_jenis, nama_jenis FROM jenis_tanaman ORDER BY nama_jenis"), 'nama_jenis', 'id_jenis');
$lokasiList = array_column(ambil("SELECT DISTINCT lokasi FROM tanaman WHERE lokasi <> '' ORDER BY lokasi"), 'lokasi', 'lokasi');

// ---------- Data untuk grafik (setiap batang/irisan bisa diklik) ----------
$urlTan = ['jenis' => $fJenis, 'lokasi' => $fLokasi];
$G = [
    'bulan' => [
        'labels' => array_column($bulan, 'label'), 'aktivitas' => array_column($bulan, 'aktivitas'),
        'dirawat' => array_column($bulan, 'dirawat'), 'baru' => array_column($bulan, 'baru'), 'urls' => array_column($bulan, 'url'),
    ],
    'perawatan' => [
        'labels' => array_column($perPerawatan, 'nama_perawatan'),
        'values' => array_map('intval', array_column($perPerawatan, 'aktivitas')),
        'urls'   => array_map(function ($r) use ($dari, $sampai, $fJenis, $fLokasi) {
            return url_q('catatan-perawatan.php', ['perawatan' => $r['id_perawatan'], 'dari' => $dari, 'sampai' => $sampai, 'jenis' => $fJenis, 'lokasi' => $fLokasi]);
        }, $perPerawatan),
    ],
    'jenis' => [
        'labels' => array_column($perJenis, 'nama_jenis'),
        'values' => array_map('intval', array_column($perJenis, 'jumlah')),
        'urls'   => array_map(function ($r) use ($fLokasi) { return url_q('pencarian.php', ['jenis' => $r['id_jenis'], 'lokasi' => $fLokasi]); }, $perJenis),
    ],
    'lokasi' => [
        'labels' => array_column($perLokasi, 'lokasi'),
        'values' => array_map('intval', array_column($perLokasi, 'jumlah')),
        'urls'   => array_map(function ($r) use ($fJenis) { return url_q('pencarian.php', ['lokasi' => $r['lokasi'], 'jenis' => $fJenis]); }, $perLokasi),
    ],
    'kondisi' => [
        'labels' => array_keys($hitungKondisi),
        'values' => array_values($hitungKondisi),
        'urls'   => array_map(function ($k) use ($urlTan) { return url_q('pencarian.php', ['kondisi' => $k] + $urlTan); }, array_keys($hitungKondisi)),
    ],
];

function ada_data($nilai) { return array_sum($nilai) > 0; }

// ---------- Unduh laporan PDF (langsung jadi file PDF) ----------
if (get('format') === 'pdf') {
    require 'pdf.php';

    $namaJenis = $fJenis > 0 ? ($jenisList[$fJenis] ?? 'Semua') : 'Semua Jenis';
    $namaLokasi = $fLokasi !== '' ? $fLokasi : 'Semua Lokasi';
    $pdf = new PdfLaporan('Ruang Tanam - Laporan Rekap Perawatan Tanaman');

    $pdf->judul('Laporan Rekap Perawatan Tanaman', 'Ruang Tanam - Aplikasi Pencatatan Tanaman dan Jadwal Perawatan');
    $pdf->info([
        'Periode'     => tgl($dari) . ' s.d. ' . tgl($sampai),
        'Jenis'       => $namaJenis,
        'Lokasi'      => $namaLokasi,
        'Dicetak'     => date('d/m/Y H:i') . ' WIB oleh ' . ($_SESSION['user']['nama'] ?? 'Pengguna'),
    ]);

    $pdf->subjudul('Ringkasan');
    $pdf->tabel([['Keterangan', 380], ['Jumlah', 135, 'kanan']], [
        ['Total tanaman (sesuai filter jenis dan lokasi)', $totalTanaman],
        ['Aktivitas perawatan pada periode', $totalAktivitas],
        ['Tanaman yang dirawat pada periode', $totalDirawat],
        ['Tanaman baru pada periode', $totalBaru],
    ]);

    $pdf->subjudul('Rekap per Periode (Bulan)');
    $baris = []; $ta = 0; $td = 0;
    foreach (array_reverse($bulan, true) as $b) {
        $baris[] = [$b['label'], $b['baru'], $b['dirawat'], $b['aktivitas']];
        $ta += $b['aktivitas'];
    }
    $pdf->tabel([['Periode', 175], ['Tanaman Baru', 110, 'kanan'], ['Tanaman Dirawat', 120, 'kanan'], ['Aktivitas', 110, 'kanan']],
        $baris, ['Total', $totalBaru, $totalDirawat, $ta], 'Data tidak ditemukan.');

    $pdf->subjudul('Rekap per Jenis Perawatan');
    $baris = [];
    foreach ($perPerawatan as $r) $baris[] = [$r['nama_perawatan'], $r['dirawat'], $r['aktivitas']];
    $pdf->tabel([['Jenis Perawatan', 255], ['Tanaman Dirawat', 130, 'kanan'], ['Aktivitas', 130, 'kanan']], $baris);

    $pdf->subjudul('Jumlah Tanaman per Jenis');
    $baris = [];
    foreach ($perJenis as $r) $baris[] = [$r['nama_jenis'], $r['jumlah']];
    $pdf->tabel([['Jenis Tanaman', 385], ['Jumlah', 130, 'kanan']], $baris);

    $pdf->subjudul('Jumlah Tanaman per Lokasi');
    $baris = [];
    foreach ($perLokasi as $r) $baris[] = [$r['lokasi'], $r['jumlah']];
    $pdf->tabel([['Lokasi', 385], ['Jumlah', 130, 'kanan']], $baris);

    $pdf->subjudul('Jumlah Tanaman per Kondisi');
    $baris = [];
    foreach ($hitungKondisi as $k => $j) $baris[] = [$k, $j];
    $pdf->tabel([['Kondisi', 385], ['Jumlah', 130, 'kanan']], $baris);

    $pdf->subjudul('Daftar Tanaman');
    $baris = [];
    foreach (ambil("SELECT t.nama_tanaman, jt.nama_jenis, t.lokasi, t.kondisi, t.tanggal_mulai
                    FROM tanaman t JOIN jenis_tanaman jt ON jt.id_jenis = t.id_jenis
                    WHERE 1=1 $wT ORDER BY t.nama_tanaman", $tT, $pT) as $r)
        $baris[] = [$r['nama_tanaman'], $r['nama_jenis'], $r['lokasi'], $r['kondisi'], tgl($r['tanggal_mulai'])];
    $pdf->tabel([['Nama Tanaman', 140], ['Jenis', 105], ['Lokasi', 115], ['Kondisi', 70], ['Mulai', 85]], $baris, null, 'Belum ada tanaman.');

    $pdf->subjudul('Daftar Catatan Perawatan pada Periode');
    $baris = [];
    $semua = ambil("SELECT c.tanggal, t.nama_tanaman, jp.nama_perawatan, c.keterangan
                    FROM catatan_perawatan c
                    JOIN tanaman t ON t.id_tanaman = c.id_tanaman
                    JOIN jenis_perawatan jp ON jp.id_perawatan = c.id_perawatan
                    WHERE c.tanggal BETWEEN ? AND ? $wT
                    ORDER BY c.tanggal DESC, c.id_catatan DESC LIMIT 1000", $tPeriode, $pPeriode);
    foreach ($semua as $r) $baris[] = [tgl($r['tanggal']), $r['nama_tanaman'], $r['nama_perawatan'], $r['keterangan']];
    $pdf->tabel([['Tanggal', 65], ['Tanaman', 125], ['Perawatan', 115], ['Keterangan', 210]], $baris, null, 'Belum ada catatan perawatan pada periode ini.');
    if (count($semua) >= 1000) $pdf->paragraf('Hanya 1000 catatan terbaru yang ditampilkan.');

    $pdf->unduh('laporan-ruang-tanam-' . date('Ymd-His') . '.pdf');
}

ob_start();
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.kotak-grafik').forEach(function (k) {
            k.innerHTML = '<p class="kosong">Grafik tidak bisa dimuat (perlu koneksi internet). Tabel di bawah tetap bisa dipakai.</p>';
        });
        return;
    }
    var G = <?= json_encode($G, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var palet = ['#4caf50', '#1e3f20', '#81c784', '#f9a825', '#26a69a', '#8d6e63', '#ef5350', '#78909c'];
    var warnaKondisi = { Subur: '#2e7d32', Baik: '#81c784', Layu: '#f9a825' };

    // Klik batang/irisan -> buka halaman terkait
    function klik(urls) {
        return {
            onClick: function (e, els) { if (els.length && urls[els[0].index]) location.href = urls[els[0].index]; },
            onHover: function (e, els) { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; }
        };
    }
    function gambar(id, config) {
        var el = document.getElementById(id);
        if (el) new Chart(el, config);
    }
    function kue(id, d, warna) {
        gambar(id, { type: 'doughnut',
            data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: warna || palet, borderColor: '#fff', borderWidth: 2 }] },
            options: Object.assign({ maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }, klik(d.urls)) });
    }
    function batang(id, d, mendatar) {
        gambar(id, { type: 'bar',
            data: { labels: d.labels, datasets: [{ label: 'Jumlah', data: d.values, backgroundColor: palet, borderRadius: 5 }] },
            options: Object.assign({ maintainAspectRatio: false, indexAxis: mendatar ? 'y' : 'x', plugins: { legend: { display: false } },
                scales: { [mendatar ? 'x' : 'y']: { beginAtZero: true, ticks: { precision: 0 } } } }, klik(d.urls)) });
    }

    gambar('grafik-bulan', { type: 'bar',
        data: { labels: G.bulan.labels, datasets: [
            { label: 'Aktivitas perawatan', data: G.bulan.aktivitas, backgroundColor: '#4caf50', borderRadius: 5 },
            { label: 'Tanaman dirawat', data: G.bulan.dirawat, type: 'line', borderColor: '#1e3f20', backgroundColor: '#1e3f20', tension: 0.3 },
            { label: 'Tanaman baru', data: G.bulan.baru, type: 'line', borderColor: '#f9a825', backgroundColor: '#f9a825', tension: 0.3 }
        ] },
        options: Object.assign({ maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }, klik(G.bulan.urls)) });

    kue('grafik-perawatan', G.perawatan);
    kue('grafik-kondisi', G.kondisi, G.kondisi.labels.map(function (k) { return warnaKondisi[k] || '#78909c'; }));
    batang('grafik-jenis', G.jenis, false);
    batang('grafik-lokasi', G.lokasi, true);
})();
</script>
<?php
$skrip = ob_get_clean();

mulai('Rekap & Laporan', 'rekap.php', 'Rekap');
?>
<form method="get" class="rekap-filter">
    <div class="filter-group"><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
    <div class="filter-group"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
    <div class="filter-group"><label>Jenis Tanaman</label><select name="jenis"><?= opsi($jenisList, $fJenis ?: '', 'Semua Jenis') ?></select></div>
    <div class="filter-group"><label>Lokasi</label><select name="lokasi"><?= opsi($lokasiList, $fLokasi, 'Semua Lokasi') ?></select></div>
    <button type="submit" class="btn-black btn-search">Tampilkan</button>
    <a href="rekap.php" class="btn-white btn-search">Reset</a>
    <a href="<?= e(url_q('rekap.php', ['dari' => $dari, 'sampai' => $sampai, 'jenis' => $fJenis, 'lokasi' => $fLokasi, 'format' => 'pdf'])) ?>" class="btn-white btn-search btn-pdf" title="Unduh laporan sesuai filter dalam bentuk PDF">Unduh PDF</a>
</form>
<p class="petunjuk">Klik angka, baris tabel, batang, atau irisan grafik untuk melihat data rinciannya.</p>

<div class="rekap-summary-row">
    <a class="summary-link" href="<?= e(url_q('pencarian.php', $urlTan)) ?>"><div class="summary-box"><span class="label">Total Tanaman</span><span class="value"><?= $totalTanaman ?></span><span class="note">sesuai filter jenis/lokasi</span></div></a>
    <a class="summary-link" href="<?= e(url_q('catatan-perawatan.php', ['dari' => $dari, 'sampai' => $sampai] + $urlTan)) ?>"><div class="summary-box"><span class="label">Jumlah Aktivitas Perawatan</span><span class="value"><?= $totalAktivitas ?></span><span class="note"><?= tgl($dari) ?> - <?= tgl($sampai) ?></span></div></a>
    <a class="summary-link" href="<?= e(url_q('pencarian.php', ['dari' => $dari, 'sampai' => $sampai] + $urlTan)) ?>"><div class="summary-box"><span class="label">Tanaman yang Dirawat</span><span class="value"><?= $totalDirawat ?></span><span class="note">pada periode ini</span></div></a>
</div>

<div class="panel">
    <h3>Rekap Aktivitas dan Tanaman per Periode (Bulan)</h3>
    <?php if (ada_data($G['bulan']['aktivitas']) || ada_data($G['bulan']['baru'])): ?>
        <div class="kotak-grafik tinggi"><canvas id="grafik-bulan"></canvas></div>
    <?php endif; ?>
    <table class="wf-table full-width">
        <thead><tr><th>Periode</th><th>Tanaman Baru</th><th>Tanaman Dirawat</th><th>Aktivitas</th></tr></thead>
        <tbody>
            <?php foreach (array_reverse($bulan, true) as $b): ?>
            <tr data-href="<?= e($b['url']) ?>" class="klik" title="Klik untuk melihat catatan perawatan bulan ini">
                <td><a href="<?= e($b['url']) ?>"><?= e($b['label']) ?></a></td><td><?= $b['baru'] ?></td><td><?= $b['dirawat'] ?></td><td><?= $b['aktivitas'] ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$bulan): ?><tr><td colspan="4" class="kosong">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td><?= $totalBaru ?></td><td><?= $totalDirawat ?></td><td><?= $totalAktivitas ?></td></tr></tfoot>
    </table>
</div>

<div class="grid-2">
    <div class="panel">
        <h3>Rekap Aktivitas per Jenis Perawatan</h3>
        <?php if (ada_data($G['perawatan']['values'])): ?><div class="kotak-grafik"><canvas id="grafik-perawatan"></canvas></div><?php endif; ?>
        <table class="wf-table full-width">
            <thead><tr><th>Jenis Perawatan</th><th>Tanaman</th><th>Aktivitas</th></tr></thead>
            <tbody>
                <?php foreach ($perPerawatan as $i => $r): ?>
                <tr data-href="<?= e($G['perawatan']['urls'][$i]) ?>" class="klik">
                    <td><a href="<?= e($G['perawatan']['urls'][$i]) ?>"><?= e($r['nama_perawatan']) ?></a></td><td><?= (int)$r['dirawat'] ?></td><td><?= (int)$r['aktivitas'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$perPerawatan): ?><tr><td colspan="3" class="kosong">Data tidak ditemukan.</td></tr><?php endif; ?>
            </tbody>
            <tfoot><tr><td>Total</td><td><?= $totalDirawat ?></td><td><?= $totalAktivitas ?></td></tr></tfoot>
        </table>
    </div>

    <div class="panel">
        <h3>Daftar Tanaman berdasarkan Kondisi</h3>
        <?php if (ada_data($G['kondisi']['values'])): ?><div class="kotak-grafik"><canvas id="grafik-kondisi"></canvas></div><?php endif; ?>
        <table class="wf-table full-width">
            <thead><tr><th>Kondisi</th><th>Jumlah Tanaman</th></tr></thead>
            <tbody>
                <?php foreach (array_keys($hitungKondisi) as $i => $k): ?>
                <tr data-href="<?= e($G['kondisi']['urls'][$i]) ?>" class="klik">
                    <td><?= badge_kondisi($k) ?></td><td><a href="<?= e($G['kondisi']['urls'][$i]) ?>"><?= $hitungKondisi[$k] ?></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td>Total</td><td><?= array_sum($hitungKondisi) ?></td></tr></tfoot>
        </table>
    </div>

    <div class="panel">
        <h3>Daftar Tanaman per Jenis</h3>
        <?php if (ada_data($G['jenis']['values'])): ?><div class="kotak-grafik"><canvas id="grafik-jenis"></canvas></div><?php endif; ?>
        <table class="wf-table full-width">
            <thead><tr><th>Jenis Tanaman</th><th>Jumlah Tanaman</th></tr></thead>
            <tbody>
                <?php foreach ($perJenis as $i => $r): ?>
                <tr data-href="<?= e($G['jenis']['urls'][$i]) ?>" class="klik">
                    <td><a href="<?= e($G['jenis']['urls'][$i]) ?>"><?= e($r['nama_jenis']) ?></a></td><td><?= (int)$r['jumlah'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$perJenis): ?><tr><td colspan="2" class="kosong">Data tidak ditemukan.</td></tr><?php endif; ?>
            </tbody>
            <tfoot><tr><td>Total</td><td><?= array_sum(array_column($perJenis, 'jumlah')) ?></td></tr></tfoot>
        </table>
    </div>

    <div class="panel">
        <h3>Daftar Tanaman per Lokasi</h3>
        <?php if (ada_data($G['lokasi']['values'])): ?><div class="kotak-grafik"><canvas id="grafik-lokasi"></canvas></div><?php endif; ?>
        <table class="wf-table full-width">
            <thead><tr><th>Lokasi</th><th>Jumlah Tanaman</th></tr></thead>
            <tbody>
                <?php foreach ($perLokasi as $i => $r): ?>
                <tr data-href="<?= e($G['lokasi']['urls'][$i]) ?>" class="klik">
                    <td><a href="<?= e($G['lokasi']['urls'][$i]) ?>"><?= e($r['lokasi']) ?></a></td><td><?= (int)$r['jumlah'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$perLokasi): ?><tr><td colspan="2" class="kosong">Data tidak ditemukan.</td></tr><?php endif; ?>
            </tbody>
            <tfoot><tr><td>Total</td><td><?= array_sum(array_column($perLokasi, 'jumlah')) ?></td></tr></tfoot>
        </table>
    </div>
</div>
<?php selesai($skrip);
