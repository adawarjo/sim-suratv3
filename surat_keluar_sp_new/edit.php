<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');
$pageTitle = 'Edit Surat Keluar SPPD';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_surat_keluar_sp_new WHERE id_surat = ?");
$stmt->execute([$id]);
$surat = $stmt->fetch();
if (!$surat) { setFlash('error', 'Data surat tidak ditemukan.'); redirect(BASE_URL . '/surat_keluar_sp_new/index.php'); }

$isSkip = isSkippedSurat($surat['isi']);
if ($isSkip) {
    $surat['no_surat']   = '';
    $surat['kode']       = $surat['kode'] ?: '000.1.2.3';
    $surat['tujuan']     = '';
    $surat['isi']        = '';
    $surat['keterangan'] = '';
}

$klasifikasi = $pdo->query("SELECT kode, nama FROM tbl_klasifikasi ORDER BY kode")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $file = $surat['file'];
    $gdriveFileId = $surat['gdrive_file_id'] ?? null;
    $gdriveLink = $surat['gdrive_link'] ?? null;
    if (!empty($_FILES['file']['name'])) {
        $upload = uploadFileWithGdrive($pdo, 'file', UPLOAD_KELUAR_SP, 'sp_new_');
        if ($upload['file']) {
            if ($file && file_exists(UPLOAD_KELUAR_SP . $file)) @unlink(UPLOAD_KELUAR_SP . $file);
            cobaHapusDariGdrive($pdo, $gdriveFileId);
            $file = $upload['file'];
            $gdriveFileId = $upload['gdrive_file_id'];
            $gdriveLink = $upload['gdrive_link'];
        }
    }
    $stmt = $pdo->prepare("UPDATE tbl_surat_keluar_sp_new SET tahun=?, tujuan=?, no_surat=?, isi=?, kode=?, sub_kegiatan=?, tgl_surat=?, tgl_catat=?, file=?, keterangan=?, gdrive_file_id=?, gdrive_link=? WHERE id_surat=?");
    $stmt->execute([
        clean($_POST['tahun']), clean($_POST['tujuan']), clean($_POST['no_surat']), clean($_POST['isi']),
        clean($_POST['kode']), clean($_POST['sub_kegiatan']), $_POST['tgl_surat'], $_POST['tgl_catat'], $file, clean($_POST['keterangan']), $gdriveFileId, $gdriveLink, $id
    ]);
    setFlash('success', 'Surat Keluar SPPD berhasil diperbarui.');
    redirect(BASE_URL . '/surat_keluar_sp_new/detail.php?id=' . $id);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-5 flex items-center gap-2"><i class="fa-regular fa-pen-to-square text-brand-600"></i> Edit Surat Keluar SPPD â€” Agenda #<?= $surat['no_agenda'] ?></h3>

  <?php if ($isSkip): ?>
  <div class="mb-5 rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-4 py-3 text-sm flex items-start gap-2">
    <i class="fa-solid fa-circle-info mt-0.5"></i>
    <span>Nomor agenda ini sebelumnya <b>dilewati</b> (belum ada surat sungguhan). Lengkapi data di bawah untuk menjadikannya surat sungguhan.</span>
  </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
        <input type="text" name="tahun" id="tahunInput" required maxlength="4" value="<?= clean($surat['tahun']) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">No. Surat</label>
        <input type="text" name="no_surat" id="noSuratInput" required value="<?= clean($surat['no_surat']) ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Tujuan / Yang Diperintahkan</label>
      <input type="text" name="tujuan" required value="<?= clean($surat['tujuan']) ?>" class="input-modern">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Perihal / Isi Ringkas</label>
      <textarea name="isi" required rows="3" class="input-modern"><?= clean($surat['isi']) ?></textarea>
    </div>

    <div class="relative">
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi Kode</label>
      <input type="text" name="kode" id="kodeInput" value="<?= clean($surat['kode'] ?: '000.1.2.3') ?>" class="input-modern" placeholder="Ketik kode atau nama klasifikasi..." autocomplete="off">
      <p id="kodeHint" class="hidden text-xs text-slate-400 mt-1 truncate"></p>
      <div id="kodePanel" class="hidden absolute z-20 mt-1 w-full bg-white rounded-xl shadow-lg ring-1 ring-slate-200 max-h-64 overflow-y-auto"></div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Sub Kegiatan</label>
      <select name="sub_kegiatan" id="subKegiatanInput" required class="input-modern">
        <option value="">Pilih sub kegiatan</option>
        <?php foreach (['BUMD','DIST','TPAKD','PERT','ENERGI'] as $sub): ?><option value="<?= $sub ?>" <?= ($surat['sub_kegiatan'] ?? '') === $sub ? 'selected' : '' ?>><?= $sub ?></option><?php endforeach; ?>
      </select>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Surat</label>
        <input type="date" name="tgl_surat" required value="<?= $surat['tgl_surat'] ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Dicatat</label>
        <input type="date" name="tgl_catat" required value="<?= $surat['tgl_catat'] ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
      <input type="text" name="keterangan" value="<?= clean($surat['keterangan']) ?>" class="input-modern">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Lampiran File (PDF/Gambar/Office)</label>
      <?php if ($surat['file']): ?>
        <div class="mb-2 text-sm flex items-center gap-2">
          <i class="fa-solid <?= fileIcon($surat['file']) ?>"></i>
          <a href="<?= BASE_URL ?>/uploads/surat_keluar_sp/<?= clean($surat['file']) ?>" target="_blank" class="text-brand-600 hover:underline">File saat ini</a>
        </div>
      <?php endif; ?>
      <input type="file" name="file" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx" class="input-modern">
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/surat_keluar_sp_new/detail.php?id=<?= $id ?>" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
    </div>
  </form>
</div>
<script src="<?= assetUrl('/assets/js/klasifikasi-autocomplete.js') ?>"></script>
<?php if ($isSkip): ?><script src="<?= assetUrl('/assets/js/auto-no-surat.js') ?>"></script><?php endif; ?>
<script>
initKlasifikasiAutocomplete(
  document.getElementById('kodeInput'),
  document.getElementById('kodePanel'),
  <?= json_encode($klasifikasi, JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  document.getElementById('kodeHint')
);
<?php if ($isSkip): ?>
initAutoNoSurat({
  kodeInput: document.getElementById('kodeInput'),
  subKegiatanInput: document.getElementById('subKegiatanInput'),
  tahunInput: document.getElementById('tahunInput'),
  noSuratInput: document.getElementById('noSuratInput'),
  nextAgendaUrl: '',
  initialNext: <?= (int)$surat['no_agenda'] ?>
});
<?php endif; ?>
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

