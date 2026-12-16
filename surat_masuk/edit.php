<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_masuk');
$pageTitle = 'Edit Surat Masuk';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_surat_masuk WHERE id_surat = ?");
$stmt->execute([$id]);
$surat = $stmt->fetch();
if (!$surat) { setFlash('error', 'Data surat tidak ditemukan.'); redirect(BASE_URL . '/surat_masuk/index.php'); }

$isSkip = isSkippedSurat($surat['isi']);
if ($isSkip) {
    // Kosongkan nilai placeholder agar form siap diisi data surat sungguhan
    $surat['no_surat']   = '';
    $surat['asal_surat'] = '';
    $surat['isi']        = '';
    $surat['keterangan'] = '';
}

$klasifikasi = $pdo->query("SELECT kode, nama FROM tbl_klasifikasi ORDER BY kode")->fetchAll();
$stmtAgenda = $pdo->prepare('SELECT tanggal, keterangan FROM tbl_agenda_surat_masuk WHERE id_surat = ?');
$stmtAgenda->execute([$id]);
$agendaSurat = $stmtAgenda->fetch() ?: ['tanggal' => '', 'keterangan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $file = $surat['file'];
    $gdriveFileId = $surat['gdrive_file_id'] ?? null;
    $gdriveLink = $surat['gdrive_link'] ?? null;
    if (!empty($_FILES['file']['name'])) {
        $upload = uploadFileWithGdrive($pdo, 'file', UPLOAD_MASUK, 'sm_');
        if ($upload['file']) {
            if ($file && file_exists(UPLOAD_MASUK . $file)) @unlink(UPLOAD_MASUK . $file);
            cobaHapusDariGdrive($pdo, $gdriveFileId);
            $file = $upload['file'];
            $gdriveFileId = $upload['gdrive_file_id'];
            $gdriveLink = $upload['gdrive_link'];
        }
    }
    $stmt = $pdo->prepare("UPDATE tbl_surat_masuk SET tahun=?, no_surat=?, asal_surat=?, isi=?, kode=?, indeks=?, tgl_surat=?, tgl_diterima=?, file=?, keterangan=?, gdrive_file_id=?, gdrive_link=? WHERE id_surat=?");
    $stmt->execute([
        clean($_POST['tahun']), clean($_POST['no_surat']), clean($_POST['asal_surat']), clean($_POST['isi']),
        clean($_POST['kode']), clean($_POST['indeks']), $_POST['tgl_surat'], $_POST['tgl_diterima'], $file, clean($_POST['keterangan']), $gdriveFileId, $gdriveLink, $id
    ]);
    $tanggalAgenda = trim($_POST['tanggal_agenda'] ?? '');
    $keteranganAgenda = trim($_POST['keterangan_agenda'] ?? '');
    if ($tanggalAgenda !== '') {
        $stmtAgenda = $pdo->prepare('INSERT INTO tbl_agenda_surat_masuk (id_surat, tanggal, keterangan, perihal) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE tanggal = VALUES(tanggal), keterangan = VALUES(keterangan), perihal = VALUES(perihal)');
        $stmtAgenda->execute([$id, $tanggalAgenda, clean($keteranganAgenda), clean($_POST['isi'] ?? '')]);
    } else {
        $pdo->prepare('DELETE FROM tbl_agenda_surat_masuk WHERE id_surat = ?')->execute([$id]);
    }
    setFlash('success', 'Surat masuk berhasil diperbarui.');
    redirect(BASE_URL . '/surat_masuk/detail.php?id=' . $id);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-5 flex items-center gap-2"><i class="fa-solid fa-pen-to-square text-brand-600"></i> Edit Surat Masuk — Agenda #<?= $surat['no_agenda'] ?></h3>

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
        <input type="text" name="tahun" required maxlength="4" value="<?= clean($surat['tahun']) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">No. Surat</label>
        <input type="text" name="no_surat" required value="<?= clean($surat['no_surat']) ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Asal Surat</label>
      <input type="text" name="asal_surat" required value="<?= clean($surat['asal_surat']) ?>" class="input-modern">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Surat</label>
      <select id="jenisSuratInput" class="input-modern">
        <option value="biasa">Biasa</option>
        <option value="undangan">Undangan</option>
        <option value="disposisi">Disposisi (dari Bupati/Sekda/Asisten)</option>
      </select>
      <p class="text-xs text-slate-400 mt-1">Pilih "Undangan" atau "Disposisi" untuk mengisi ulang kolom Perihal dengan template (hanya jika kolom kosong atau belum diedit manual).</p>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Perihal / Isi Ringkas</label>
      <textarea name="isi" id="isiInput" required rows="3" class="input-modern"><?= clean($surat['isi']) ?></textarea>
    </div>

    <p class="text-sm text-slate-500">Apabila ada agenda rapat silahkan isi dibawah ini.</p>
    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Agenda</label>
        <input type="date" name="tanggal_agenda" value="<?= clean($agendaSurat['tanggal']) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan Agenda</label>
        <input type="text" name="keterangan_agenda" maxlength="500" value="<?= clean($agendaSurat['keterangan']) ?>" class="input-modern" placeholder="Agenda atau kegiatan terkait surat">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div class="relative">
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi Kode</label>
        <input type="text" name="kode" id="kodeInput" value="<?= clean($surat['kode']) ?>" class="input-modern" placeholder="Ketik kode atau nama klasifikasi..." autocomplete="off">
        <p id="kodeHint" class="hidden text-xs text-slate-400 mt-1 truncate"></p>
        <div id="kodePanel" class="hidden absolute z-20 mt-1 w-full bg-white rounded-xl shadow-lg ring-1 ring-slate-200 max-h-64 overflow-y-auto"></div>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Indeks</label>
        <input type="text" name="indeks" value="<?= clean($surat['indeks']) ?>" class="input-modern">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Surat</label>
        <input type="date" name="tgl_surat" required value="<?= $surat['tgl_surat'] ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Diterima</label>
        <input type="date" name="tgl_diterima" required value="<?= $surat['tgl_diterima'] ?>" class="input-modern">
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
          <a href="<?= BASE_URL ?>/uploads/surat_masuk/<?= clean($surat['file']) ?>" target="_blank" class="text-brand-600 hover:underline">File saat ini</a>
        </div>
      <?php endif; ?>
      <input type="file" name="file" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx" class="input-modern">
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $id ?>" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
    </div>
  </form>
</div>
<script src="<?= assetUrl('/assets/js/klasifikasi-autocomplete.js') ?>"></script>
<script src="<?= assetUrl('/assets/js/template-perihal.js') ?>"></script>
<script>
initKlasifikasiAutocomplete(
  document.getElementById('kodeInput'),
  document.getElementById('kodePanel'),
  <?= json_encode($klasifikasi, JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  document.getElementById('kodeHint')
);
initTemplatePerihal(
  document.getElementById('jenisSuratInput'),
  document.getElementById('isiInput')
);
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>


