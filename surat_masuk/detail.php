<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_masuk');
$pageTitle = 'Detail Surat Masuk';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_surat_masuk WHERE id_surat = ?");
$stmt->execute([$id]);
$surat = $stmt->fetch();
if (!$surat) { setFlash('error', 'Data surat tidak ditemukan.'); redirect(BASE_URL . '/surat_masuk/index.php'); }
$isSkip = isSkippedSurat($surat['isi']);

$stmtD = $pdo->prepare("SELECT * FROM tbl_disposisi WHERE id_surat = ? ORDER BY id_disposisi DESC");
$stmtD->execute([$id]);
$disposisiList = $stmtD->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center gap-2 mb-4">
  <a href="<?= BASE_URL ?>/surat_masuk/index.php" class="btn btn-sm btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
</div>

<?php if ($isSkip): ?>
<div class="mb-5 rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-4 py-3 text-sm flex items-center justify-between gap-3">
  <span><i class="fa-solid fa-circle-info"></i> Nomor agenda ini adalah penanda <b>"Lewati Nomor"</b>, belum ada surat sungguhan.</span>
  <a href="<?= BASE_URL ?>/surat_masuk/edit.php?id=<?= $id ?>" class="btn btn-sm btn-primary whitespace-nowrap"><i class="fa-solid fa-pen"></i> Isi Sekarang</a>
</div>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 card p-6">
    <div class="flex items-start justify-between mb-4">
      <div>
        <span class="text-xs font-semibold text-brand-600 bg-brand-50 px-2.5 py-1 rounded-full">Agenda #<?= $surat['no_agenda'] ?> / <?= clean($surat['tahun']) ?></span>
        <h2 class="text-lg font-bold text-slate-800 mt-2"><?= clean($surat['no_surat']) ?></h2>
        <p class="text-sm text-slate-500">Dari: <?= clean($surat['asal_surat']) ?></p>
      </div>
      <div class="flex gap-1.5">
        <a href="<?= BASE_URL ?>/surat_masuk/edit.php?id=<?= $id ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
      </div>
    </div>

    <dl class="grid sm:grid-cols-2 gap-4 text-sm mb-5">
      <div><dt class="text-slate-400">Tanggal Surat</dt><dd class="font-medium text-slate-700"><?= tanggalIndo($surat['tgl_surat']) ?></dd></div>
      <div><dt class="text-slate-400">Tanggal Diterima</dt><dd class="font-medium text-slate-700"><?= tanggalIndo($surat['tgl_diterima']) ?></dd></div>
      <div><dt class="text-slate-400">Kode Klasifikasi</dt><dd class="font-medium text-slate-700"><?= clean($surat['kode'] ?: '-') ?></dd></div>
      <div><dt class="text-slate-400">Indeks</dt><dd class="font-medium text-slate-700"><?= clean($surat['indeks'] ?: '-') ?></dd></div>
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

    <?php $localFileExists = $surat['file'] && file_exists(UPLOAD_MASUK . $surat['file']); ?>
    <?php if ($localFileExists || !empty($surat['gdrive_link'])): ?>
    <div class="flex flex-wrap gap-2">
      <?php if ($localFileExists): ?>
      <a href="<?= BASE_URL ?>/uploads/surat_masuk/<?= clean($surat['file']) ?>" target="_blank"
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

  <div class="card p-6">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-semibold text-slate-800">Disposisi</h3>
      <a href="<?= BASE_URL ?>/disposisi/tambah.php?id_surat=<?= $id ?>" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus"></i> Baru</a>
    </div>
    <a href="<?= BASE_URL ?>/disposisi/cetak_kosong.php?id_surat=<?= $id ?>" target="_blank"
       class="flex items-center justify-center gap-2 w-full rounded-xl border border-dashed border-slate-300 text-slate-500 hover:border-brand-300 hover:text-brand-600 hover:bg-brand-50/40 py-2.5 text-sm mb-4 transition">
      <i class="fa-solid fa-print"></i> Cetak Blangko Disposisi Kosong
    </a>
    <div class="space-y-3 max-h-[520px] overflow-y-auto pr-1">
      <?php if (!$disposisiList): ?>
        <p class="text-sm text-slate-400 text-center py-8">Belum ada disposisi untuk surat ini.<br>Gunakan tombol di atas untuk mencetak blangko kosong.</p>
      <?php endif; ?>
      <?php foreach ($disposisiList as $d): ?>
        <div class="rounded-xl border border-slate-100 p-3.5">
          <div class="flex items-center justify-between mb-1.5">
            <span class="font-medium text-sm text-slate-800"><?= clean($d['tujuan']) ?></span>
            <?= sifatBadge($d['sifat']) ?>
          </div>
          <p class="text-sm text-slate-600 mb-2"><?= nl2br(clean($d['isi_disposisi'])) ?></p>
          <div class="flex items-center justify-between">
            <?= statusDisposisiBadge($d['status'], $d['batas_waktu']) ?>
            <span class="text-[11px] text-slate-400">Batas: <?= tanggalIndo($d['batas_waktu']) ?></span>
          </div>
          <?php if (!empty($d['signed_by'])): ?>
            <p class="text-[11px] text-emerald-600 mt-1"><i class="fa-solid fa-signature"></i> Sudah TTD Elektronik</p>
          <?php endif; ?>
          <div class="flex gap-1.5 mt-2.5">
            <a href="<?= BASE_URL ?>/disposisi/cetak.php?id=<?= $d['id_disposisi'] ?>" target="_blank" class="btn btn-sm btn-outline flex-1"><i class="fa-solid fa-print"></i> Cetak</a>
            <a href="<?= BASE_URL ?>/disposisi/edit.php?id=<?= $d['id_disposisi'] ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

