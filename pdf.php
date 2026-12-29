<?php
// Pembuat PDF sederhana buatan sendiri (tanpa library pihak ketiga).
// Memakai font bawaan PDF (Helvetica) sehingga tidak perlu file font apa pun.
// Dipakai oleh laporan di rekap.php (tombol "Unduh PDF").

class PdfLaporan
{
    const LEBAR = 595.28;   // A4 portrait (satuan pt)
    const TINGGI = 841.89;
    const MARGIN = 40;

    // Lebar huruf Helvetica (per 1000 satuan) untuk karakter ASCII 32..126
    private static $lebarReg = [
        278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,
        1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,
        667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,
        333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,
        556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,
    ];
    private static $lebarBold = [
        278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,
        975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,
        667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,
        333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,
        611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,
    ];

    private $halaman = [];   // isi (content stream) tiap halaman
    private $arus = '';      // content stream halaman yang sedang dibuat
    public  $y = 0;          // posisi tulis (dari atas halaman)
    private $judulFooter;

    public function __construct($judulFooter = '')
    {
        $this->judulFooter = $judulFooter;
        $this->halamanBaru();
    }

    // ---------- Teks ----------
    private static function keWin($s)
    {
        $s = (string)$s;
        if (function_exists('mb_convert_encoding')) {
            $o = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        } else {
            $o = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        }
        return $o === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $o;
    }
    private static function esc($s)
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }
    public function lebarTeks($s, $ukuran, $tebal = false)
    {
        $s = self::keWin($s);
        $tabel = $tebal ? self::$lebarBold : self::$lebarReg;
        $w = 0;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $c = ord($s[$i]);
            $w += ($c >= 32 && $c <= 126) ? $tabel[$c - 32] : 556;
        }
        return $w * $ukuran / 1000;
    }
    // Potong teks yang terlalu panjang supaya muat di kolom
    public function muat($s, $lebar, $ukuran, $tebal = false)
    {
        $s = trim(preg_replace('/\s+/', ' ', (string)$s));
        if ($this->lebarTeks($s, $ukuran, $tebal) <= $lebar) return $s;
        while ($s !== '' && $this->lebarTeks($s . '...', $ukuran, $tebal) > $lebar) {
            $s = function_exists('mb_substr') ? mb_substr($s, 0, mb_strlen($s) - 1) : substr($s, 0, -1);
        }
        return $s . '...';
    }

    // ---------- Primitif gambar ----------
    private function warna($hex, $isi)
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        return sprintf('%.3F %.3F %.3F %s ', $r, $g, $b, $isi ? 'rg' : 'RG');
    }
    public function teks($x, $yAtas, $s, $ukuran = 10, $tebal = false, $warna = '#222222', $rata = 'kiri', $lebar = 0)
    {
        $s = self::keWin($s);
        if ($rata !== 'kiri' && $lebar > 0) {
            $w = $this->lebarTeks($s, $ukuran, $tebal);
            $x += ($rata === 'kanan') ? ($lebar - $w) : (($lebar - $w) / 2);
        }
        $yPdf = self::TINGGI - $yAtas - $ukuran * 0.8;
        $this->arus .= $this->warna($warna, true)
            . sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $tebal ? 'F2' : 'F1', $ukuran, $x, $yPdf, self::esc($s));
    }
    public function kotak($x, $yAtas, $w, $h, $isi = null, $garis = null)
    {
        $yPdf = self::TINGGI - $yAtas - $h;
        $op = '';
        if ($isi)  $op .= $this->warna($isi, true);
        if ($garis) $op .= $this->warna($garis, false) . '0.5 w ';
        $this->arus .= $op . sprintf('%.2F %.2F %.2F %.2F re %s' . "\n", $x, $yPdf, $w, $h,
            $isi && $garis ? 'B' : ($isi ? 'f' : 'S'));
    }
    public function garis($x1, $y1, $x2, $y2, $warna = '#cccccc', $tebal = 0.5)
    {
        $this->arus .= $this->warna($warna, false) . sprintf("%.2F w %.2F %.2F m %.2F %.2F l S\n",
            $tebal, $x1, self::TINGGI - $y1, $x2, self::TINGGI - $y2);
    }

    // ---------- Halaman ----------
    public function halamanBaru()
    {
        if ($this->arus !== '') $this->halaman[] = $this->arus;
        $this->arus = '';
        $this->y = self::MARGIN;
    }
    // Pastikan masih ada ruang setinggi $tinggi; kalau tidak, pindah halaman
    public function ruang($tinggi)
    {
        if ($this->y + $tinggi > self::TINGGI - self::MARGIN - 20) $this->halamanBaru();
    }

    // ---------- Komponen laporan ----------
    public function judul($s, $sub = '')
    {
        $this->teks(self::MARGIN, $this->y, $s, 18, true, '#1e3f20');
        $this->y += 24;
        if ($sub !== '') { $this->teks(self::MARGIN, $this->y, $sub, 10, false, '#556b54'); $this->y += 16; }
        $this->garis(self::MARGIN, $this->y, self::LEBAR - self::MARGIN, $this->y, '#4caf50', 1.5);
        $this->y += 12;
    }
    public function info($baris)
    {
        foreach ($baris as $label => $nilai) {
            $this->teks(self::MARGIN, $this->y, $label, 10, true, '#333333');
            $this->teks(self::MARGIN + 95, $this->y, ': ' . $nilai, 10, false, '#333333');
            $this->y += 14;
        }
        $this->y += 6;
    }
    public function subjudul($s)
    {
        $this->ruang(60);
        $this->y += 8;
        $this->teks(self::MARGIN, $this->y, $s, 12, true, '#1e3f20');
        $this->y += 18;
    }
    public function paragraf($s)
    {
        $this->ruang(20);
        $this->teks(self::MARGIN, $this->y, $s, 9.5, false, '#777777');
        $this->y += 16;
    }

    // $kolom = [[judul, lebar, 'kiri'|'kanan'|'tengah'], ...]; $baris = array of array nilai
    // $total (opsional) = satu baris tebal di bawah tabel
    public function tabel(array $kolom, array $baris, $total = null, $pesanKosong = 'Tidak ada data.')
    {
        $tinggiBaris = 18;
        $x0 = self::MARGIN;
        $lebarTotal = array_sum(array_column($kolom, 1));

        $kepala = function () use ($kolom, $x0, $lebarTotal, $tinggiBaris) {
            $this->kotak($x0, $this->y, $lebarTotal, $tinggiBaris, '#e8f5e9', '#c8e6c9');
            $x = $x0;
            foreach ($kolom as $k) {
                $this->teks($x + 5, $this->y + 4, $this->muat($k[0], $k[1] - 10, 9, true), 9, true, '#1e3f20',
                    $k[2] ?? 'kiri', $k[1] - 10);
                $x += $k[1];
            }
            $this->y += $tinggiBaris;
        };

        $this->ruang($tinggiBaris * 3);
        $kepala();

        if (!$baris) {
            $this->kotak($x0, $this->y, $lebarTotal, $tinggiBaris, null, '#e0e6e1');
            $this->teks($x0 + 5, $this->y + 4, $pesanKosong, 9, false, '#888888');
            $this->y += $tinggiBaris;
        }

        $no = 0;
        foreach ($baris as $b) {
            if ($this->y + $tinggiBaris > self::TINGGI - self::MARGIN - 20) { $this->halamanBaru(); $kepala(); }
            $this->kotak($x0, $this->y, $lebarTotal, $tinggiBaris, $no++ % 2 ? '#f8faf8' : null, '#e0e6e1');
            $x = $x0;
            foreach ($kolom as $i => $k) {
                $this->teks($x + 5, $this->y + 4, $this->muat($b[$i] ?? '', $k[1] - 10, 9), 9, false, '#222222',
                    $k[2] ?? 'kiri', $k[1] - 10);
                $x += $k[1];
            }
            $this->y += $tinggiBaris;
        }

        if ($total) {
            $this->ruang($tinggiBaris);
            $this->kotak($x0, $this->y, $lebarTotal, $tinggiBaris, '#f1f8e9', '#c8e6c9');
            $x = $x0;
            foreach ($kolom as $i => $k) {
                $this->teks($x + 5, $this->y + 4, $this->muat($total[$i] ?? '', $k[1] - 10, 9, true), 9, true, '#1e3f20',
                    $k[2] ?? 'kiri', $k[1] - 10);
                $x += $k[1];
            }
            $this->y += $tinggiBaris;
        }
        $this->y += 8;
    }

    // ---------- Keluaran ----------
    public function hasil()
    {
        if ($this->arus !== '') $this->halaman[] = $this->arus;
        $this->arus = '';
        $n = count($this->halaman);

        $obj = [];                      // nomor objek => isi
        $obj[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $obj[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $obj[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        foreach ($this->halaman as $i => $isi) {
            $foot = '';
            $this->arus = '';
            $this->garis(self::MARGIN, self::TINGGI - 32, self::LEBAR - self::MARGIN, self::TINGGI - 32, '#cccccc', 0.5);
            $this->teks(self::MARGIN, self::TINGGI - 28, $this->judulFooter, 8, false, '#888888');
            $this->teks(self::MARGIN, self::TINGGI - 28, 'Halaman ' . ($i + 1) . ' dari ' . $n, 8, false, '#888888',
                'kanan', self::LEBAR - 2 * self::MARGIN);
            $foot = $this->arus;
            $isi .= $foot;

            $nomorHal = 5 + $i * 2;
            $nomorIsi = $nomorHal + 1;
            $obj[$nomorHal] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] "
                . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $nomorIsi 0 R >>";
            $obj[$nomorIsi] = "<< /Length " . strlen($isi) . " >>\nstream\n" . $isi . "endstream";
            $kids[] = "$nomorHal 0 R";
        }
        $obj[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        ksort($obj);

        $pdf = "%PDF-1.4\n";
        $pos = [];
        foreach ($obj as $no => $isi) {
            $pos[$no] = strlen($pdf);
            $pdf .= "$no 0 obj\n$isi\nendobj\n";
        }
        $xref = strlen($pdf);
        $maks = max(array_keys($obj));
        $pdf .= "xref\n0 " . ($maks + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maks; $i++) $pdf .= sprintf("%010d 00000 n \n", $pos[$i] ?? 0);
        $pdf .= "trailer\n<< /Size " . ($maks + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        return $pdf;
    }

    // Kirim ke browser sebagai file unduhan
    public function unduh($namaFile)
    {
        $data = $this->hasil();
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: private, no-store');
        echo $data;
        exit;
    }
}
