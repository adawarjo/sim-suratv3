<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');
$tteAktif = tteDisposisiAktif($pdo);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT d.*, sm.no_surat, sm.asal_surat, sm.isi as isi_surat, sm.tgl_surat, sm.tgl_diterima, sm.no_agenda, sm.kode, sm.tahun AS tahun_surat
                        FROM tbl_disposisi d LEFT JOIN tbl_surat_masuk sm ON sm.id_surat = d.id_surat
                        WHERE d.id_disposisi = ?");
$stmt->execute([$id]);
$d = $stmt->fetch();
if (!$d) { setFlash('error', 'Disposisi tidak ditemukan.'); redirect(BASE_URL . '/disposisi/index.php'); }

// QR Code: format "{tahun surat}-{no agenda}" — dipindai lewat HP untuk
// nantinya membuka entri disposisi terkait secara cepat (fitur mobile
// menyusul). Dibuat best-effort: bila gagal (mis. ekstensi GD tidak aktif),
// halaman tetap tampil normal tanpa QR code, tidak menggagalkan cetak.
$qrDataUri = null;
if (!empty($d['tahun_surat']) && !empty($d['no_agenda'])) {
    try {
        require_once __DIR__ . '/../vendor/phpqrcode/phpqrcode.php';
        $qrContent = $d['tahun_surat'] . '-' . $d['no_agenda'];
        $qrTempFile = sys_get_temp_dir() . '/qr_' . uniqid() . '.png';
        QRcode::png($qrContent, $qrTempFile, QR_ECLEVEL_M, 4, 1);
        if (file_exists($qrTempFile)) {
            $qrDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($qrTempFile));
            @unlink($qrTempFile);
        }
    } catch (Throwable $e) {
        $qrDataUri = null; // Gagal diam-diam, cetak tetap lanjut tanpa QR
    }
}

$instansi = $pdo->query("SELECT * FROM tbl_instansi LIMIT 1")->fetch() ?: [];
$logoPath = !empty($instansi['logo']) && file_exists(__DIR__ . '/../uploads/logo/' . $instansi['logo'])
    ? BASE_URL . '/uploads/logo/' . $instansi['logo'] : null;

// Data penandatangan elektronik (jika disposisi ini sudah ditandatangani)
$penandatangan = null;
if (!empty($d['signed_by'])) {
    $stmtTtd = $pdo->prepare("SELECT u.nama, u.nip, u.admin, t.file_ttd FROM tbl_user u
        LEFT JOIN tbl_ttd t ON t.id_user = u.id_user WHERE u.id_user = ?");
    $stmtTtd->execute([$d['signed_by']]);
    $penandatangan = $stmtTtd->fetch();
}
$namaPenandatangan = $penandatangan['nama'] ?? '';
$nipPenandatangan = $penandatangan['nip'] ?? '';
if ($penandatangan && adminValueToLevel($penandatangan['admin']) === 'admin') {
    $namaPenandatangan = ($instansi['kepsek'] ?? '') ?: $namaPenandatangan;
    $nipPenandatangan = ($instansi['nip'] ?? '') ?: $nipPenandatangan;
}
$ttdImagePath = ($penandatangan && !empty($penandatangan['file_ttd']) && file_exists(UPLOAD_TTD . $penandatangan['file_ttd']))
    ? BASE_URL . '/uploads/ttd/' . $penandatangan['file_ttd'] : null;

/**
 * Isi lembar disposisi dirender ke variabel PHP ($suratContent), dipakai
 * di #print-area (lihat di bawah):
 *  - Di layar (preview): tampil satu kolom vertikal seukuran A5 seperti
 *    biasa, tidak ada perubahan visual di preview.
 *  - Saat dicetak: kertas fisik diposisikan LANDSCAPE (horizontal) dengan
 *    margin sesuai PRINT_MARGIN_* di config.php (default 0,7cm semua sisi).
 *    kiri kertas A4 landscape — karena lebar A5 (148mm) hanya separuh
 *    dari lebar A4 landscape (297mm), sisa ruang di kanan kertas TETAP
 *    KOSONG (tidak dicetak apa pun), sehingga kertas yang sama masih
 *    bisa dipakai untuk mencetak SATU disposisi lain di lain waktu tanpa
 *    perlu kertas baru — menghemat kertas dibanding satu lembar A4 penuh
 *    untuk satu disposisi.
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

  <!-- Data surat: kolom kiri+kanan agar lebih rapi & hemat tinggi, plus
       kolom QR code di ujung kanan (rata bawah, sejajar baris Batas Waktu).
       Sengaja pakai <table> (bukan CSS Grid/Flexbox) agar tata letak kolom
       ini tetap konsisten di SEMUA engine cetak/PDF, termasuk driver printer
       lama yang dukungan CSS modernnya terbatas. -->
  <table class="w-full text-[11px] mb-1">
    <tr>
      <td class="w-[38%] align-top" style="padding-right:6px;">
        <table class="w-full">
          <tr>
            <td class="py-0.5 w-24 align-top text-slate-500">No. Agenda</td>
            <td class="py-0.5 w-2 align-top">:</td>
            <td class="py-0.5 align-top font-medium">#<?= clean($d['no_agenda'] ?? '-') ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Sifat</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($d['sifat']) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Diterima Tgl</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= tanggalIndo($d['tgl_diterima'] ?? null) ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Batas Waktu</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= tanggalIndo($d['batas_waktu']) ?></td>
          </tr>
        </table>
      </td>
      <td class="w-[38%] align-top" style="padding-left:6px; padding-right:6px;">
        <table class="w-full">
          <tr>
            <td class="py-0.5 w-20 align-top text-slate-500">Asal Surat</td>
            <td class="py-0.5 w-2 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($d['asal_surat'] ?? '-') ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">No. Surat</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($d['no_surat'] ?? '-') ?></td>
          </tr>
          <tr>
            <td class="py-0.5 align-top text-slate-500">Kode</td>
            <td class="py-0.5 align-top">:</td>
            <td class="py-0.5 align-top font-medium"><?= clean($d['kode'] ?? '-') ?></td>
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
    <p class="font-medium text-[11px]"><?= nl2br(clean($d['isi_surat'] ?? '-')) ?></p>
  </div>

  <table class="w-full border-collapse border border-slate-800 text-[11px] mb-2">
    <tr>
      <td class="border border-slate-800 p-2 w-1/2 align-top">
        <p class="font-bold uppercase text-[9px] mb-1">Diteruskan Kepada</p>
        <p class="font-semibold text-xs"><?= clean($d['tujuan']) ?></p>
      </td>
      <td class="border border-slate-800 p-2 w-1/2 align-top">
        <p class="font-bold uppercase text-[9px] mb-1">Kategori</p>
        <p class="font-semibold text-xs"><?= clean($d['catatan'] ?: '-') ?></p>
      </td>
    </tr>
    <tr>
      <td colspan="2" class="border border-slate-800 p-2 align-top">
        <p class="font-bold uppercase text-[9px] mb-1">Isi Disposisi / Petunjuk</p>
        <p class="leading-relaxed"><?= nl2br(clean($d['isi_disposisi'])) ?></p>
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
      <?php if ($penandatangan): ?>
        <?php if ($ttdImagePath): ?>
          <img src="<?= $ttdImagePath ?>" alt="Tanda tangan elektronik" class="h-8 mx-auto object-contain">
        <?php else: ?>
          <div class="h-8 flex items-center justify-center text-[8px] text-slate-400 italic">(tanda tangan belum diunggah)</div>
        <?php endif; ?>
        <p><?= clean($namaPenandatangan) ?></p>
        <?php if (!empty($nipPenandatangan)): ?>
          <p class="text-[9px]">NIP. <?= clean($nipPenandatangan) ?></p>
        <?php endif; ?>
        <p class="text-[7px] text-emerald-600 mt-0.5"><i class="fa-solid fa-circle-check"></i> Ditandatangani elektronik &middot; <?= tanggalIndo($d['signed_at']) ?> <?= date('H:i', strtotime($d['signed_at'])) ?> WIB</p>
      <?php else: ?>
        <div class="h-8"></div>
        <p><?= clean($instansi['kepsek'] ?? '( ......................... )') ?></p>
        <?php if (!empty($instansi['nip'])): ?>
          <p class="text-[9px]">NIP. <?= clean($instansi['nip']) ?></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <p class="text-[8px] text-slate-400 mt-2 text-center no-print-color">Dicetak dari SIM-Surat ver. <?= clean(APP_VERSION) ?> pada <?= tanggalIndo(date('Y-m-d'), true) ?> pukul <?= date('H:i') ?> WIB</p>
<?php
$suratContent = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cetak Disposisi #<?= $d['id_disposisi'] ?> — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= assetUrl('/assets/css/tailwind.min.css') ?>">
<link rel="stylesheet" href="<?= assetUrl('/assets/css/style.css') ?>">
<style>
  body { background:#e2e8f0; }
  .kop-line { border-bottom: 3px solid #000; border-bottom-width: 3px; }
  .kop-line-thin { border-bottom: 1px solid #000; margin-top:2px; }

  /* ===== Tampilan LAYAR (preview) =====
     Satu kolom vertikal seukuran A5 (148mm) — sama seperti sebelumnya,
     tidak ada perubahan visual di preview. */
  #print-area { width: 148mm; margin: 0 auto; }
  .print-copy { background:#fff; box-sizing: border-box; padding: 20px; }

  /* ===== Tampilan CETAK (@media print) =====
     Kertas fisik A4 diposisikan LANDSCAPE, margin memakai setelan Pengaturan
     Kertas (default 0,7cm semua sisi) — SAMA SEPERTI PERILAKU DEFAULT PRINT
     browser (100%, tanpa scaling/positioning kompleks tambahan), demi
     kestabilan cetak di berbagai printer/driver. HANYA SATU salinan yang
     dicetak, rata KANAN kertas — karena lebar A5 (148mm) hampir separuh dari
     lebar A4 landscape, separuh kertas di sebelah KIRI otomatis tersisa
     kosong, siap dipakai mencetak satu disposisi lain di kesempatan
     berikutnya. (Catatan: sempat dicoba membuat posisi presisi di tengah
     separuh kanan dengan margin kiri/kanan kertas di-nol-kan — ternyata
     berisiko membuat sebagian browser/printer mengabaikan pengaturan margin
     kustom dan kembali ke margin default besar mereka sendiri, yang
     menyebabkan cetakan meluber ke halaman kedua. Pendekatan rata kanan
     dengan margin 4-sisi standar ini terbukti stabil selalu 1 halaman.) */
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
  }
</style>
</head>
<body class="py-8">

<?php
$backUrl = !empty($d['id_surat'])
    ? BASE_URL . '/surat_masuk/detail.php?id=' . (int)$d['id_surat']
    : BASE_URL . '/disposisi/index.php';
?>
<div class="no-print max-w-3xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 px-4">
  <a href="<?= $backUrl ?>" class="btn btn-outline btn-sm bg-white"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
  <div class="flex flex-wrap gap-2 items-center">
    <span class="text-xs text-slate-500 bg-blue-50 ring-1 ring-blue-200 text-blue-700 px-3 py-1.5 rounded-lg hidden sm:inline-flex items-center gap-1.5">
      <i class="fa-solid fa-circle-info"></i> Dicetak landscape rata kanan — separuh kertas kiri disisakan kosong untuk disposisi lain
    </span>
    <a href="<?= BASE_URL ?>/disposisi/edit.php?id=<?= $id ?>" class="btn btn-outline btn-sm bg-white"><i class="fa-regular fa-pen-to-square"></i> Edit</a>

    <?php if ($penandatangan): ?>
      <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 px-3 py-1.5 text-xs font-medium">
        <i class="fa-solid fa-signature"></i> Sudah TTD Elektronik
      </span>
      <?php if (bisaTandaTanganDisposisi($_SESSION['user_level'] ?? '')): ?>
      <form method="POST" action="<?= BASE_URL ?>/disposisi/batal_tandatangan.php" onsubmit="return confirmDelete(this, 'Tanda tangan elektronik pada disposisi ini akan dibatalkan.')">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="redirect" value="<?= BASE_URL ?>/disposisi/cetak.php?id=<?= $id ?>">
        <button type="submit" class="btn btn-sm btn-outline bg-white text-red-600"><i class="fa-solid fa-rotate-left"></i> Batalkan TTD</button>
      </form>
      <?php endif; ?>
    <?php elseif ($tteAktif && bisaTandaTanganDisposisi($_SESSION['user_level'] ?? '')): ?>
      <form method="POST" action="<?= BASE_URL ?>/disposisi/tandatangani.php" onsubmit="return confirmSign(this)">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="redirect" value="<?= BASE_URL ?>/disposisi/cetak.php?id=<?= $id ?>">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-signature"></i> Tanda Tangani Elektronik</button>
      </form>
    <?php endif; ?>

    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
  </div>
</div>

<script>
function confirmSign(formEl) {
  if (window.Swal) {
    Swal.fire({
      title: 'Tanda tangani disposisi ini?',
      text: 'Tanda tangan elektronik Anda akan tercantum pada lembar disposisi ini.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#4f46e5',
      cancelButtonColor: '#94a3b8',
      confirmButtonText: 'Ya, tanda tangani',
      cancelButtonText: 'Batal',
      reverseButtons: true
    }).then((result) => { if (result.isConfirmed) formEl.submit(); });
  } else {
    if (confirm('Tanda tangani disposisi ini secara elektronik?')) formEl.submit();
  }
  return false;
}
</script>

<div id="print-area" class="mx-auto">
  <div class="print-copy shadow-lg text-sm text-slate-800"><?= $suratContent ?></div>
</div>

</body>
</html>

