<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');
$pageTitle = 'Detail Surat Keluar SPPD';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_surat_keluar_sp_new WHERE id_surat = ?");
$stmt->execute([$id]);
$surat = $stmt->fetch();
if (!$surat) { setFlash('error', 'Data surat tidak ditemukan.'); redirect(BASE_URL . '/surat_keluar_sp_new/index.php'); }
$isSkip = isSkippedSurat($surat['isi']);

include __DIR__ . '/../includes/header.php';
?>
<div class="flex items-center gap-2 mb-4">
  <a href="<?= BASE_URL ?>/surat_keluar_sp_new/index.php" class="btn btn-sm btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
</div>

<?php if ($isSkip): ?>
<div class="mb-5 rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-4 py-3 text-sm flex items-center justify-between gap-3">
  <span><i class="fa-solid fa-circle-info"></i> Nomor agenda ini adalah penanda <b>"Lewati Nomor"</b>, belum ada surat sungguhan.</span>
  <a href="<?= BASE_URL ?>/surat_keluar_sp_new/edit.php?id=<?= $id ?>" class="btn btn-sm btn-primary whitespace-nowrap"><i class="fa-solid fa-pen"></i> Isi Sekarang</a>
</div>
<?php endif; ?>

<div class="max-w-3xl card p-6">
  <div class="flex items-start justify-between mb-4">
    <div>
      <span class="text-xs font-semibold text-brand-600 bg-brand-50 px-2.5 py-1 rounded-full">Agenda #<?= $surat['no_agenda'] ?> / <?= clean($surat['tahun']) ?></span>
      <h2 class="text-lg font-bold text-slate-800 mt-2"><?= clean($surat['no_surat']) ?></h2>
      <p class="text-sm text-slate-500">Kepada: <?= clean($surat['tujuan']) ?></p>
    </div>
    <a href="<?= BASE_URL ?>/surat_keluar_sp_new/edit.php?id=<?= $id ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
  </div>

  <dl class="grid sm:grid-cols-2 gap-4 text-sm mb-5">
    <div><dt class="text-slate-400">Tanggal Surat</dt><dd class="font-medium text-slate-700"><?= tanggalIndo($surat['tgl_surat']) ?></dd></div>
    <div><dt class="text-slate-400">Tanggal Dicatat</dt><dd class="font-medium text-slate-700"><?= tanggalIndo($surat['tgl_catat']) ?></dd></div>
    <div><dt class="text-slate-400">Kode Klasifikasi</dt><dd class="font-medium text-slate-700"><?= clean($surat['kode'] ?: '-') ?></dd></div>
  </dl>

  <div class="mb-5">
    <dt class="text-slate-400 text-sm mb-1">Perihal</dt>
    <dd class="text-slate-700 leading-relaxed"><?= nl2br(clean($surat['isi'])) ?></dd>
  </div>

  <?php if ($surat['keterangan']): ?>
  <div class="mb-5">
    <dt class="text-slate-400 text-sm mb-1">Keterangan</dt>
    <dd class="text-slate-700 leading-relaxed"><?= nl2br(clean($surat['keterangan'])) ?></dd>
  </div>
  <?php endif; ?>

  <?php $localFileExists = $surat['file'] && file_exists(UPLOAD_KELUAR_SP . $surat['file']); ?>
  <?php if ($localFileExists || !empty($surat['gdrive_link'])): ?>
  <div class="flex flex-wrap gap-2">
    <?php if ($localFileExists): ?>
    <a href="<?= BASE_URL ?>/uploads/surat_keluar_sp/<?= clean($surat['file']) ?>" target="_blank"
       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm hover:bg-slate-50">
      <i class="fa-solid <?= fileIcon($surat['file']) ?>"></i> Lihat Lampiran File
    </a>
    <?php endif; ?>
    <?php if (!empty($surat['gdrive_link'])): ?>
    <a href="<?= clean($surat['gdrive_link']) ?>" target="_blank"
       class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 px-4 py-2.5 text-sm hover:bg-emerald-100">
      <i class="fa-brands fa-google-drive"></i> Buka di Google Drive
    </a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

