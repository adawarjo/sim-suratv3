<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'laporan');
require_once FPDF_LIB;

$jenisList = ['surat_masuk', 'surat_keluar', 'surat_keluar_sp', 'disposisi', 'surat_masuk_disposisi'];
$jenis = in_array($_GET['jenis'] ?? '', $jenisList) ? $_GET['jenis'] : 'surat_masuk';
$tahun = preg_match('/^\d{4}$/', $_GET['tahun'] ?? '') ? $_GET['tahun'] : date('Y');
$bulan = in_array((string)($_GET['bulan'] ?? ''), array_map('strval', range(1, 12))) ? (int)$_GET['bulan'] : 0;

$namaBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$data = ambilDataLaporan($pdo, $jenis, $tahun, $bulan);
$instansi = $pdo->query("SELECT * FROM tbl_instansi LIMIT 1")->fetch() ?: [];
$judulLaporan = 'Laporan ' . labelJenisLaporan($jenis);
$periodeText = ($bulan ? $namaBulan[$bulan] . ' ' : '') . $tahun;

class LaporanPDF extends FPDF {
    public $judul = '';
    public $periode = '';
    public $instansi = [];

    function Header() {
        $logoPath = !empty($this->instansi['logo']) && file_exists(UPLOAD_LOGO . $this->instansi['logo'])
            ? UPLOAD_LOGO . $this->instansi['logo'] : null;
        $ext = $logoPath ? strtolower(pathinfo($logoPath, PATHINFO_EXTENSION)) : null;

        $startX = $this->lMargin;
        if ($logoPath && in_array($ext, ['png', 'jpg', 'jpeg'])) {
            try { $this->Image($logoPath, $startX, 8, 18); } catch (Throwable $e) { /* lewati bila format tak didukung */ }
        }

        $this->SetY(8);
        $this->SetX($startX + 22);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 5, pdfText(strtoupper($this->instansi['institusi'] ?? 'PEMERINTAH KABUPATEN PEKALONGAN')), 0, 2, 'C');
        $this->SetX($startX + 22);
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(0, 6, pdfText(strtoupper($this->instansi['nama'] ?? 'SEKRETARIAT DAERAH')), 0, 2, 'C');
        $this->SetX($startX + 22);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 5, pdfText(strtoupper($this->instansi['status'] ?? 'BAGIAN PEREKONOMIAN')), 0, 2, 'C');
        $this->SetX($startX + 22);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, pdfText($this->instansi['alamat'] ?? '-'), 0, 2, 'C');

        $this->Ln(2);
        $this->SetLineWidth(0.5);
        $this->Line($this->lMargin, $this->GetY(), $this->GetPageWidth() - $this->rMargin, $this->GetY());
        $this->Ln(3);

        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 6, pdfText(strtoupper($this->judul)), 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5, pdfText('Periode: ' . $this->periode), 0, 1, 'C');
        $this->Ln(2);
    }

    function Footer() {
        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 7);
        $this->Cell(0, 5, pdfText('Dicetak dari SIM-Surat pada ' . date('d-m-Y H:i') . ' WIB'), 0, 0, 'L');
        $this->Cell(0, 5, 'Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'R');
    }

    /** rMargin bersifat protected di FPDF, sediakan getter agar bisa dipakai di luar class */
    function GetRMargin() {
        return $this->rMargin;
    }

    /**
     * Estimasi jumlah baris yang dibutuhkan MultiCell untuk teks tertentu pada
     * lebar kolom $w (resep standar dari dokumentasi FPDF), dipakai untuk
     * menghitung tinggi baris tabel secara dinamis agar teks panjang (No. Surat,
     * Tujuan/Asal Surat, dsb) tidak saling tumpang tindih antar kolom.
     */
    function NbLines($w, $txt) {
        $cw = $this->CurrentFont['cw'];
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', (string)$txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
        $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") { $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue; }
            if ($c == ' ') $sep = $i;
            $l += $cw[$c] ?? 0;
            if ($l > $wmax) {
                if ($sep == -1) { if ($i == $j) $i++; } else { $i = $sep + 1; }
                $sep = -1; $j = $i; $l = 0; $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
    }
}

$pdf = new LaporanPDF('L', 'mm', 'A4'); // Landscape agar kolom lebih lega
$pdf->judul = $judulLaporan;
$pdf->periode = $periodeText;
$pdf->instansi = $instansi;
$pdf->AliasNbPages();
$pdf->SetMargins(12, 10, 12);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

// Definisi kolom per jenis laporan
if ($jenis === 'disposisi') {
    $headers = ['No', 'Agenda', 'No. Surat', 'Ditujukan Kepada', 'Isi Disposisi', 'Batas Waktu', 'Sifat', 'Status'];
    $widths  = [10, 20, 35, 40, 90, 25, 25, 25];
} elseif ($jenis === 'surat_masuk_disposisi') {
    $headers = ['No', 'Agenda', 'No. Surat', 'Asal Surat', 'Perihal', 'Isi Disposisi', 'Tanggal', 'Sifat', 'Status'];
    $widths  = [10, 16, 30, 33, 50, 50, 24, 20, 20];
} else {
    $kolomPihak = $jenis === 'surat_masuk' ? 'Asal Surat' : 'Tujuan';
    $headers = ['No', 'Agenda', 'No. Surat', $kolomPihak, 'Perihal', 'Tanggal', 'Kode'];
    $widths  = [10, 20, 40, 50, 90, 25, 35];
}

function tableHeader($pdf, $headers, $widths) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(79, 70, 229);
    $pdf->SetTextColor(255, 255, 255);
    foreach ($headers as $i => $h) {
        $pdf->Cell($widths[$i], 7, pdfText($h), 1, 0, 'C', true);
    }
    $pdf->Ln();
    $pdf->SetTextColor(30, 30, 30);
    $pdf->SetFont('Arial', '', 8);
}

tableHeader($pdf, $headers, $widths);

$fill = false;
foreach ($data as $i => $r) {
    $pdf->SetFont('Arial', '', 8);

    if ($jenis === 'disposisi') {
        $colNoSurat = $widths[2]; $colPihak = $widths[3]; $colPerihal = $widths[4];
    } elseif ($jenis === 'surat_masuk_disposisi') {
        $colNoSurat = $widths[2]; $colPihak = $widths[3]; $colPerihal = $widths[4]; $colIsiDisposisi = $widths[5];
    } else {
        $colNoSurat = $widths[2]; $colPihak = $widths[3]; $colPerihal = $widths[4];
    }

    // Hitung tinggi baris berdasarkan kolom TERPANJANG (No.Surat, Pihak, Perihal,
    // atau Isi Disposisi) agar tidak ada teks yang tumpang tindih ke kolom sebelah.
    $linesNoSurat = $pdf->NbLines($colNoSurat, pdfText($r['no_surat'] ?: '-'));
    $linesPihak   = $pdf->NbLines($colPihak, pdfText($r['pihak'] ?: '-'));
    $linesPerihal = $pdf->NbLines($colPerihal, pdfText($r['perihal']));
    $linesIsiDisposisi = 1;
    if ($jenis === 'surat_masuk_disposisi') {
        $teksDisposisi = 'Kpd ' . ($r['disposisi_tujuan'] ?: '-') . ': ' . $r['isi_disposisi'];
        $linesIsiDisposisi = $pdf->NbLines($colIsiDisposisi, pdfText($teksDisposisi));
    }
    $maxLines = max(1, $linesNoSurat, $linesPihak, $linesPerihal, $linesIsiDisposisi);
    $rowHeight = $maxLines * 4.2;

    if ($pdf->GetY() + $rowHeight > $pdf->GetPageHeight() - 18) {
        $pdf->AddPage();
        tableHeader($pdf, $headers, $widths);
    }

    $xStart = $pdf->GetX(); $yStart = $pdf->GetY();
    $pdf->SetFillColor(248, 250, 252);

    // Kolom No & Agenda (pendek, cukup Cell biasa)
    $pdf->Cell($widths[0], $rowHeight, $i + 1, 1, 0, 'C', $fill);
    $pdf->Cell($widths[1], $rowHeight, pdfText('#' . ($r['no_agenda'] ?: '-')), 1, 0, 'C', $fill);

    // Kolom No. Surat (dibungkus)
    $x = $pdf->GetX(); $y = $pdf->GetY();
    $pdf->MultiCell($colNoSurat, $rowHeight / max(1, $linesNoSurat), pdfText($r['no_surat'] ?: '-'), 1, 'L', $fill);
    $pdf->SetXY($x + $colNoSurat, $y);

    // Kolom Pihak / Tujuan / Asal Surat / Ditujukan Kepada (dibungkus)
    $x = $pdf->GetX(); $y = $pdf->GetY();
    $pdf->MultiCell($colPihak, $rowHeight / max(1, $linesPihak), pdfText($r['pihak'] ?: '-'), 1, 'L', $fill);
    $pdf->SetXY($x + $colPihak, $y);

    // Kolom Perihal / Isi Disposisi (dibungkus)
    $x = $pdf->GetX(); $y = $pdf->GetY();
    $pdf->MultiCell($colPerihal, $rowHeight / max(1, $linesPerihal), pdfText($r['perihal']), 1, 'L', $fill);
    $pdf->SetXY($x + $colPerihal, $y);

    if ($jenis === 'surat_masuk_disposisi') {
        $x = $pdf->GetX(); $y = $pdf->GetY();
        $teksDisposisi = 'Kpd ' . ($r['disposisi_tujuan'] ?: '-') . ': ' . $r['isi_disposisi'];
        $pdf->MultiCell($colIsiDisposisi, $rowHeight / max(1, $linesIsiDisposisi), pdfText($teksDisposisi), 1, 'L', $fill);
        $pdf->SetXY($x + $colIsiDisposisi, $y);

        $pdf->Cell($widths[6], $rowHeight, tanggalIndo($r['tanggal']), 1, 0, 'C', $fill);
        $pdf->Cell($widths[7], $rowHeight, pdfText($r['sifat'] ?: '-'), 1, 0, 'C', $fill);
        $pdf->Cell($widths[8], $rowHeight, pdfText($r['status'] ?: '-'), 1, 1, 'C', $fill);
    } elseif ($jenis === 'disposisi') {
        $pdf->Cell($widths[5], $rowHeight, tanggalIndo($r['tanggal']), 1, 0, 'C', $fill);
        $pdf->Cell($widths[6], $rowHeight, pdfText($r['sifat'] ?: '-'), 1, 0, 'C', $fill);
        $pdf->Cell($widths[7], $rowHeight, pdfText($r['status'] ?: '-'), 1, 1, 'C', $fill);
    } else {
        $pdf->Cell($widths[5], $rowHeight, tanggalIndo($r['tanggal']), 1, 0, 'C', $fill);
        $pdf->Cell($widths[6], $rowHeight, pdfText($r['kode'] ?: '-'), 1, 1, 'C', $fill);
    }

    // Pastikan posisi Y presisi turun sesuai rowHeight (jaga-jaga pembulatan MultiCell)
    $pdf->SetXY($xStart, $yStart + $rowHeight);

    $fill = !$fill;
}

if (!$data) {
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(array_sum($widths), 10, pdfText('Tidak ada data untuk periode ini.'), 1, 1, 'C');
}

$pdf->Ln(4);
$pdf->SetFont('Arial', '', 9);
$totalWidth = array_sum($widths);
$pdf->Cell($totalWidth - 70, 6, pdfText('Total data: ' . count($data)), 0, 0, 'L');

// Blok tanda tangan pejabat
$pdf->Ln(8);
$pdf->SetX($pdf->GetPageWidth() - $pdf->GetRMargin() - 70);
$pdf->Cell(70, 5, pdfText(($instansi['status'] ?? 'Kepala Bagian Perekonomian') . ','), 0, 1, 'C');
$pdf->Ln(18);
$pdf->SetX($pdf->GetPageWidth() - $pdf->GetRMargin() - 70);
$pdf->SetFont('Arial', 'BU', 9);
$pdf->Cell(70, 5, pdfText($instansi['kepsek'] ?? '( ......................................... )'), 0, 1, 'C');
if (!empty($instansi['nip'])) {
    $pdf->SetX($pdf->GetPageWidth() - $pdf->GetRMargin() - 70);
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(70, 5, pdfText('NIP. ' . $instansi['nip']), 0, 1, 'C');
}

$filename = 'Laporan_' . labelJenisLaporan($jenis) . '_' . $periodeText . '.pdf';
$filename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
$pdf->Output('I', $filename);

