<?php
// Pembuat PDF untuk laporan di rekap.php

class PdfLaporan
{
    const LEBAR = 595.28;   // A4 portrait (pt)
    const TINGGI = 841.89;
    const MARGIN = 40;

    // Lebar huruf Times (per 1000 satuan), karakter ASCII 32..126
    private static $lebarReg = [
        250,333,408,500,500,833,778,180,333,333,500,564,250,333,250,278,
        500,500,500,500,500,500,500,500,500,500,278,278,564,564,564,444,
        921,722,667,667,722,611,556,722,722,333,389,722,611,889,722,722,
        556,722,667,556,611,722,722,944,722,722,611,333,278,333,469,500,
        333,444,500,444,500,444,333,500,500,278,278,500,278,778,500,500,
        500,500,333,389,278,500,500,722,500,500,444,480,200,480,541,
    ];
    private static $lebarBold = [
        250,333,555,500,500,1000,833,278,333,333,500,570,250,333,250,278,
        500,500,500,500,500,500,500,500,500,500,333,333,570,570,570,500,
        930,722,667,722,722,667,611,778,778,389,500,778,667,944,722,778,
        611,778,722,556,667,722,722,1000,722,722,667,333,278,333,581,500,
        333,500,556,444,556,444,333,500,556,278,333,556,278,833,556,500,
        556,556,444,389,333,556,500,722,500,500,444,394,220,394,520,
    ];

    private $halaman = [];
    private $arus = '';
    public  $y = 0;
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
            $w += ($c >= 32 && $c <= 126) ? $tabel[$c - 32] : 500;
        }
        return $w * $ukuran / 1000;
    }
    public function muat($s, $lebar, $ukuran, $tebal = false)
    {
        $s = trim(preg_replace('/\s+/', ' ', (string)$s));
        if ($this->lebarTeks($s, $ukuran, $tebal) <= $lebar) return $s;
        while ($s !== '' && $this->lebarTeks($s . '...', $ukuran, $tebal) > $lebar) {
            $s = function_exists('mb_substr') ? mb_substr($s, 0, mb_strlen($s) - 1) : substr($s, 0, -1);
        }
        return $s . '...';
    }

    // ---------- Gambar ----------
    public function teks($x, $yAtas, $s, $ukuran = 12, $tebal = false, $warna = '#000000', $rata = 'kiri', $lebar = 0)
    {
        if ($rata !== 'kiri' && $lebar > 0) {
            $w = $this->lebarTeks($s, $ukuran, $tebal);
            $x += ($rata === 'kanan') ? ($lebar - $w) : (($lebar - $w) / 2);
        }
        $s = self::keWin($s);
        $yPdf = self::TINGGI - $yAtas - $ukuran * 0.8;
        $this->arus .= '0 0 0 rg '
            . sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $tebal ? 'F2' : 'F1', $ukuran, $x, $yPdf, self::esc($s));
    }
    public function kotak($x, $yAtas, $w, $h)
    {
        $yPdf = self::TINGGI - $yAtas - $h;
        $this->arus .= '0 0 0 RG ' . sprintf("0.75 w %.2F %.2F %.2F %.2F re S\n", $x, $yPdf, $w, $h);
    }
    public function garis($x1, $y1, $x2, $y2, $warna = '#000000', $tebal = 0.75)
    {
        $this->arus .= '0 0 0 RG ' . sprintf("%.2F w %.2F %.2F m %.2F %.2F l S\n",
            $tebal, $x1, self::TINGGI - $y1, $x2, self::TINGGI - $y2);
    }

    // ---------- Halaman ----------
    public function halamanBaru()
    {
        if ($this->arus !== '') $this->halaman[] = $this->arus;
        $this->arus = '';
        $this->y = self::MARGIN;
    }
    public function ruang($tinggi)
    {
        if ($this->y + $tinggi > self::TINGGI - self::MARGIN - 20) $this->halamanBaru();
    }

    // ---------- Komponen laporan ----------
    public function judul($s, $sub = '')
    {
        $lebar = self::LEBAR - 2 * self::MARGIN;
        $this->teks(self::MARGIN, $this->y, $s, 14, true, '#000000', 'tengah', $lebar);
        $this->y += 20;
        if ($sub !== '') {
            $this->teks(self::MARGIN, $this->y, $sub, 12, false, '#000000', 'tengah', $lebar);
            $this->y += 18;
        }
        $this->garis(self::MARGIN, $this->y, self::LEBAR - self::MARGIN, $this->y);
        $this->y += 14;
    }
    public function info($baris)
    {
        foreach ($baris as $label => $nilai) {
            $this->teks(self::MARGIN, $this->y, $label, 12);
            $this->teks(self::MARGIN + 110, $this->y, ': ' . $nilai, 12);
            $this->y += 16;
        }
        $this->y += 6;
    }
    public function subjudul($s)
    {
        // supaya judul tidak tertinggal sendirian di bawah halaman
        $this->ruang(95);
        $this->y += 8;
        $this->teks(self::MARGIN, $this->y, $s, 12, true);
        $this->y += 18;
    }
    public function paragraf($s)
    {
        $this->ruang(20);
        $this->teks(self::MARGIN, $this->y, $s, 12);
        $this->y += 18;
    }

    // $kolom = [[judul, lebar, 'kiri'|'kanan'|'tengah'], ...]
    public function tabel(array $kolom, array $baris, $total = null, $pesanKosong = 'Tidak ada data.')
    {
        $tinggiBaris = 20;
        $x0 = self::MARGIN;
        $lebarTotal = array_sum(array_column($kolom, 1));

        $isiBaris = function ($nilai, $tebal, $kepala = false) use ($kolom, $x0, $tinggiBaris) {
            $x = $x0;
            foreach ($kolom as $i => $k) {
                $this->kotak($x, $this->y, $k[1], $tinggiBaris);
                $rata = $kepala ? 'tengah' : ($k[2] ?? 'kiri');
                $this->teks($x + 5, $this->y + 5, $this->muat($nilai[$i] ?? '', $k[1] - 10, 11, $tebal), 11, $tebal,
                    '#000000', $rata, $k[1] - 10);
                $x += $k[1];
            }
            $this->y += $tinggiBaris;
        };
        $judulKolom = array_column($kolom, 0);

        $this->ruang($tinggiBaris * 3);
        $isiBaris($judulKolom, true, true);

        if (!$baris) {
            $this->kotak($x0, $this->y, $lebarTotal, $tinggiBaris);
            $this->teks($x0 + 5, $this->y + 5, $pesanKosong, 11);
            $this->y += $tinggiBaris;
        }

        foreach ($baris as $b) {
            if ($this->y + $tinggiBaris > self::TINGGI - self::MARGIN - 20) {
                $this->halamanBaru();
                $isiBaris($judulKolom, true, true);
            }
            $isiBaris($b, false);
        }

        if ($total) {
            $this->ruang($tinggiBaris);
            $isiBaris($total, true);
        }
        $this->y += 10;
    }

    // ---------- Keluaran ----------
    public function hasil()
    {
        if ($this->arus !== '') $this->halaman[] = $this->arus;
        $this->arus = '';
        $n = count($this->halaman);

        $obj = [];
        $obj[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $obj[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>';
        $obj[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        foreach ($this->halaman as $i => $isi) {
            $this->arus = '';
            $this->teks(self::MARGIN, self::TINGGI - 28, $this->judulFooter, 10);
            $this->teks(self::MARGIN, self::TINGGI - 28, 'Halaman ' . ($i + 1) . ' dari ' . $n, 10, false, '#000000',
                'kanan', self::LEBAR - 2 * self::MARGIN);
            $isi .= $this->arus;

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