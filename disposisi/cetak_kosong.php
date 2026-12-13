<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');

$id_surat = (int)($_GET['id_surat'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_surat_masuk WHERE id_surat = ?");
$stmt->execute([$id_surat]);
$surat = $stmt->fetch();
if (!$surat) { setFlash('error', 'Surat masuk tidak ditemukan.'); redirect(BASE_URL . '/surat_masuk/index.php'); }

// QR Code: format "{tahun surat}-{no agenda}" — lihat penjelasan lengkap di
// disposisi/cetak.php. Blangko kosong justru skenario paling relevan untuk
// QR ini, karena dicetak SEBELUM disposisinya diinput ke sistem.
$qrDataUri = null;
if (!empty($surat['tahun']) && !empty($surat['no_agenda'])) {
    try {
        require_once __DIR__ . '/../vendor/phpqrcode/phpqrcode.php';
        $qrContent = $surat['tahun'] . '-' . $surat['no_agenda'];
        $qrTempFile = sys_get_temp_dir() . '/qr_' . uniqid() . '.png';
        QRcode::png($qrContent, $qrTempFile, QR_ECLEVEL_M, 4, 1);
        if (file_exists($qrTempFile)) {
            $qrDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($qrTempFile));
            @unlink($qrTempFile);
        }
    } catch (Throwable $e) {
        $qrDataUri = null;
    }
}

$instansi = $pdo->query("SELECT * FROM tbl_instansi LIMIT 1")->fetch() ?: [];
$logoPath = !empty($instansi['logo']) && file_exists(__DIR__ . '/../uploads/logo/' . $instansi['logo'])
    ? BASE_URL . '/uploads/logo/' . $instansi['logo'] : null;

// Sifat surat: daftar untuk ditampilkan sebagai kotak centang manual
$sifatOptions = ['Sangat Segera', 'Segera', 'Penting', 'Rahasia', 'Biasa'];

/**
 * Sama seperti cetak.php: konten blangko dirender ke $suratContent.
 * Preview layar tampilkan 1 salinan vertikal; saat dicetak, kertas
 * diposisikan landscape rata kanan dengan margin sesuai PRINT_MARGIN_* di config.php — hanya SATU
 * salinan dicetak, separuh kertas kanan sengaja dibiarkan kosong agar
 * bisa dipakai mencetak satu disposisi lain di kesempatan berikutnya.
 */
ob_start();
?>
  <!-- KOP SURAT -->
  <div class="flex items-center gap-3 pb-1.5 kop-line">
    <?php if ($logoPath): ?>
      <img src="<?= $logoPath ?>" alt="Logo" class="h-14 w-14 object-contain">
    <?php else: ?>
      <div class="h-14 w-14 rounded-full border-2 border-slate-800 flex items-center justify-center text-[9px] text-center text-slate-400">LOGO</div>
    <?php endif; ?>
    <div class="flex-1 text-center leading-tight">
      <p class="font-bold text-xs uppercase tracking-wide"><?= clean($instansi['institusi'] ?? 'PEMERINTAH KABUPATEN PEKALONGAN') ?></p>
      <p class="font-extrabold text-base uppercase"><?= clean($instansi['nama'] ?? 'SEKRETARIAT DAERAH') ?></p>
      <p class="font-semibold text-xs uppercase"><?= clean($instansi['status'] ?? 'BAGIAN PEREKONOMIAN') ?></p>
      <p class="text-[10px]"><?= clean($instansi['alamat'] ?? '-') ?></p>
      <p class="text-[10px]">
        <?php if (!empty($instansi['website'])): ?>Website: <?= clean($instansi['website']) ?> <?php endif; ?>
        <?php if (!empty($instansi['email'])): ?>&middot; Email: <?= clean($instansi['email']) ?><?php endif; ?>
      </p>
    </div>
  </div>
  <div class="kop-line-thin"></div>

  <h2 class="text-center font-bold text-sm uppercase tracking-widest my-3">Lembar Disposisi</h2>

  <!-- Data surat (otomatis terisi dari data surat masuk), plus kolom QR code
       di ujung kanan (rata bawah, sejajar baris Batas Waktu). Sengaja pakai
       <table> (bukan CSS Grid/Flexbox) agar tata letak kolom ini tetap
       konsisten di SEMUA engine cetak/PDF, termasuk driver printer lama. -->
  <table class="w-full text-[11px] mb-1">
    <tr>
      <td class="w-[38%] align-top" style="padding-right:6px;">
        <table class="w-full">
          <tr>
            <td class="py-0.5 w-24 align-top text-slate-500">No. Agenda</td>
            <td class="py-0.5 w-2 align-top">:</td>
            <td class="py-0.5 align-top font-medium">#<?= clean($surat['no_agenda']) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Diterima Tgl</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= tanggalIndo($surat['tgl_diterima']) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Tanggal Surat</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= tanggalIndo($surat['tgl_surat']) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Batas Waktu</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top"><span class="dotted-line inline-block w-24 align-middle"></span></td>
          </tr>
        </table>
      </td>
      <td class="w-[38%] align-top" style="padding-left:6px; padding-right:6px;">
        <table class="w-full">
          <tr>
            <td class="py-0.5 w-20 align-top text-slate-500">Asal Surat</td>
            <td class="py-0.5 w-2 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($surat['asal_surat']) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">No. Surat</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($surat['no_surat']) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Kode</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($surat['kode'] ?: '-') ?></td>
          </tr>
        </table>
      </td>
      <?php if ($qrDataUri): ?>
      <td class="w-[24%] align-bottom text-center" style="padding-left:6px;">
        <img src="<?= $qrDataUri ?>" alt="QR Disposisi" style="width:16mm; height:16mm;">
        <p class="text-[7px] text-slate-400 mt-0.5"><?= clean($qrContent) ?></p>
      </td>
      <?php endif; ?>
    </tr>
  </table>

  <div class="border border-slate-800 p-2 mb-1">
    <p class="text-slate-500 text-[9px] uppercase mb-0.5 tracking-wide">Perihal / Isi Ringkas Surat</p>
    <p class="font-medium text-[11px]"><?= nl2br(clean($surat['isi'])) ?></p>
  </div>

  <!-- Sifat: kotak centang manual -->
  <div class="border border-slate-800 p-2 mb-1">
    <p class="text-slate-500 text-[9px] uppercase mb-1 tracking-wide">Sifat</p>
    <div class="flex flex-wrap gap-x-3 gap-y-1">
      <?php foreach ($sifatOptions as $s): ?>
        <label class="inline-flex items-center text-[10px]"><span class="checkbox"></span> <?= $s ?></label>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Kolom kosong untuk diisi tangan -->
  <table class="w-full border-collapse border border-slate-800 text-[11px] mb-2">
    <tr>
      <td class="border border-slate-800 p-2 w-1/2 align-top">
        <p class="font-bold uppercase text-[9px] mb-1.5">Diteruskan Kepada</p>
        <div class="dotted-line"></div>
      </td>
      <td class="border border-slate-800 p-2 w-1/2 align-top">
        <p class="font-bold uppercase text-[9px] mb-1.5">Kategori</p>
        <div class="dotted-line"></div>
      </td>
    </tr>
    <tr>
      <td colspan="2" class="border border-slate-800 p-2 align-top">
        <p class="font-bold uppercase text-[9px] mb-1.5">Isi Disposisi / Petunjuk</p>
        <div class="dotted-line mb-1"></div>
        <div class="dotted-line"></div>
      </td>
    </tr>
  </table>

  <!-- Tanda tangan -->
  <div class="grid grid-cols-2 gap-4 mt-2 text-center text-[11px]">
    <div>
      <p>Diterima oleh,</p>
      <div class="h-8"></div>
      <p>( ......................... )</p>
    </div>
    <div>
      <p><?= clean($instansi['status'] ?? 'Kepala Bagian Perekonomian') ?>,</p>
      <div class="h-8"></div>
      <p><?= clean($instansi['kepsek'] ?? '( ......................... )') ?></p>
      <?php if (!empty($instansi['nip'])): ?>
        <p class="text-[9px]">NIP. <?= clean($instansi['nip']) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <p class="text-[8px] text-slate-400 mt-2 text-center">Blangko dicetak dari SIM-Surat pada <?= tanggalIndo(date('Y-m-d'), true) ?> pukul <?= date('H:i') ?> WIB &mdash; belum tersimpan sebagai data disposisi</p>
<?php
$suratContent = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cetak Blangko Disposisi — <?= clean($surat['no_surat']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= assetUrl('/assets/css/tailwind.min.css') ?>">
<link rel="stylesheet" href="<?= assetUrl('/assets/css/style.css') ?>">
<style>
  body { background:#e2e8f0; }
  .kop-line { border-bottom: 3px solid #000; }
  .kop-line-thin { border-bottom: 1px solid #000; margin-top:2px; }
  .dotted-line { border-bottom: 1px dotted #94a3b8; height: 16px; }
  .checkbox { display:inline-block; width:11px; height:11px; border:1.5px solid #000; margin-right:5px; vertical-align:middle; }

  /* ===== Tampilan LAYAR (preview): 1 salinan, vertikal, seukuran A5 ===== */
  #print-area { width: 148mm; margin: 0 auto; }
  .print-copy { background:#fff; box-sizing: border-box; padding: 20px; }

  /* ===== Tampilan CETAK: A4 landscape, margin standar sesuai Pengaturan
     Kertas, SATU salinan rata kanan. Pendekatan sederhana ini terbukti
     stabil menghasilkan 1 halaman di berbagai printer (lihat catatan
     lengkap di disposisi/cetak.php). Separuh kertas kiri otomatis tersisa
     kosong, siap dipakai mencetak disposisi lain nanti. */
  @media print {
    @page { size: A4 landscape; margin: <?= PRINT_MARGIN_ATAS ?> <?= PRINT_MARGIN_KANAN ?> <?= PRINT_MARGIN_BAWAH ?> <?= PRINT_MARGIN_KIRI ?>; }
    body { background: #fff !important; }
    #print-area {
      position: static !important;
      width: 148mm !important;
      max-width: none !important;
      margin: 0 0 0 auto !important;
    }
    .print-copy {
      padding: 6px;
      box-shadow: none !important;
    }
    /* Pemangkasan tambahan khusus blangko kosong: logo & judul diperkecil,
       jarak antar baris dirapatkan — konten blangko (dengan baris kosong
       untuk diisi tangan) butuh ruang lebih dari versi terisi, sehingga
       perlu penghematan ekstra agar tetap muat 1 halaman sampai margin
       maksimal 1,5cm. */
    .kop-line img,
    .kop-line div:first-child { height: 40px !important; width: 40px !important; }
    h2.uppercase.tracking-widest { margin: 4px 0 !important; }
    .checkbox { width: 9px !important; height: 9px !important; }
  }
</style>
</head>
<body class="py-8">

<div class="no-print max-w-3xl mx-auto mb-4 flex items-center justify-between px-4">
  <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $id_surat ?>" class="btn btn-outline btn-sm bg-white"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
  <div class="flex items-center gap-2">
    <div class="text-xs text-slate-500 bg-amber-50 ring-1 ring-amber-200 text-amber-700 px-3 py-1.5 rounded-lg hidden sm:block">
      <i class="fa-solid fa-circle-info"></i> Ini blangko kosong — belum tersimpan sebagai data disposisi. Dicetak landscape rata kiri, separuh kertas kanan disisakan kosong.
    </div>
    <a href="<?= BASE_URL ?>/disposisi/tambah.php?id_surat=<?= $id_surat ?>" class="btn btn-outline btn-sm bg-white"><i class="fa-solid fa-file-pen"></i> Input ke Sistem</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fa-solid fa-print"></i> Cetak</button>
  </div>
</div>

<div id="print-area" class="mx-auto">
  <div class="print-copy shadow-lg text-sm text-slate-800"><?= $suratContent ?></div>
</div>

</body>
</html>

