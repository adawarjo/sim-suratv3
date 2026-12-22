<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');
$pageTitle = 'Tambah Surat Keluar SPPD';
$klasifikasi = $pdo->query("SELECT kode, nama FROM tbl_klasifikasi ORDER BY kode")->fetchAll();
$tahunAgenda = tahunAgendaAktif($pdo);
$nomorBerikutnyaPerSub = array_fill_keys(['BUMD','DIST','TPAKD','PERT','ENERGI'], 1);
$stmtNomorPerSub = $pdo->prepare("SELECT sub_kegiatan, MAX(no_agenda) + 1 AS berikutnya FROM tbl_surat_keluar_sp_new WHERE tahun = ? GROUP BY sub_kegiatan");
$stmtNomorPerSub->execute([$tahunAgenda]);
foreach ($stmtNomorPerSub->fetchAll() as $rowNomorSub) {
    if (array_key_exists($rowNomorSub['sub_kegiatan'], $nomorBerikutnyaPerSub)) {
        $nomorBerikutnyaPerSub[$rowNomorSub['sub_kegiatan']] = (int)$rowNomorSub['berikutnya'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $tahun = clean($_POST['tahun']);
    $subKegiatan = strtoupper(trim($_POST['sub_kegiatan'] ?? ''));
    $validSubKegiatan = ['BUMD','DIST','TPAKD','PERT','ENERGI'];
    if (!in_array($subKegiatan, $validSubKegiatan, true)) {
        setFlash('error', 'Sub kegiatan tidak valid.');
        redirect(BASE_URL . '/surat_keluar_sp_new/tambah.php');
    }
    $stmtNomor = $pdo->prepare("SELECT COALESCE(MAX(no_agenda), 0) + 1 FROM tbl_surat_keluar_sp_new WHERE tahun = ? AND sub_kegiatan = ?");
    $stmtNomor->execute([$tahun, $subKegiatan]);
    $no_agenda = (int)$stmtNomor->fetchColumn();
    $upload = uploadFileWithGdrive($pdo, 'file', UPLOAD_KELUAR_SP, 'sp_new_');
    $file = $upload['file'];

    $stmt = $pdo->prepare("INSERT INTO tbl_surat_keluar_sp_new
        (no_agenda, tahun, tujuan, no_surat, isi, kode, sub_kegiatan, tgl_surat, tgl_catat, file, keterangan, id_user, gdrive_file_id, gdrive_link)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $no_agenda, $tahun, clean($_POST['tujuan']), clean($_POST['no_surat']), clean($_POST['isi']),
        clean($_POST['kode']), $subKegiatan, $_POST['tgl_surat'], $_POST['tgl_catat'], $file, clean($_POST['keterangan']), $_SESSION['user_id'], $upload['gdrive_file_id'], $upload['gdrive_link']
    ]);
    $newId = $pdo->lastInsertId();
    setFlash('success', 'Surat Keluar SPPD berhasil disimpan dengan No. Agenda ' . $no_agenda . '.');
    redirect(BASE_URL . '/surat_keluar_sp_new/detail.php?id=' . $newId);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-5 flex items-center gap-2"><i class="fa-solid fa-plane-departure text-brand-600"></i> Formulir Surat Keluar SPPD</h3>
  <form method="POST" enctype="multipart/form-data" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
        <input type="text" name="tahun" id="tahunInput" required maxlength="4" value="<?= clean($tahunAgenda) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">No. Surat</label>
        <input type="text" name="no_surat" id="noSuratInput" required class="input-modern" placeholder="mis. 090/SPPD/2026">
        <p class="text-xs text-slate-400 mt-1">Terisi otomatis: <b>klasifikasi / nomor surat / sub kegiatan / tahun</b> â€” bisa diedit manual.</p>
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Sub Kegiatan</label>
      <select name="sub_kegiatan" id="subKegiatanInput" required class="input-modern">
        <option value="">Pilih sub kegiatan</option>
        <?php foreach (['BUMD','DIST','TPAKD','PERT','ENERGI'] as $sub): ?><option value="<?= $sub ?>"><?= $sub ?></option><?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Tujuan / Yang Diperintahkan</label>
      <input type="text" name="tujuan" required class="input-modern" placeholder="mis. Retno, Adi, Daya">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Perihal / Isi Ringkas (Maksud Perjalanan Dinas)</label>
      <textarea name="isi" required rows="3" class="input-modern"></textarea>
    </div>

    <div class="relative">
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi Kode</label>
      <input type="text" name="kode" id="kodeInput" value="000.1.2.3" class="input-modern" placeholder="Ketik kode atau nama klasifikasi..." autocomplete="off">
      <p id="kodeHint" class="hidden text-xs text-slate-400 mt-1 truncate"></p>
      <div id="kodePanel" class="hidden absolute z-20 mt-1 w-full bg-white rounded-xl shadow-lg ring-1 ring-slate-200 max-h-64 overflow-y-auto"></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Surat</label>
        <input type="date" name="tgl_surat" required value="<?= date('Y-m-d') ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Dicatat</label>
        <input type="date" name="tgl_catat" required value="<?= date('Y-m-d') ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
      <textarea name="keterangan" rows="2" class="input-modern" placeholder="opsional, mis. tujuan kota / lama perjalanan"></textarea>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Lampiran File (PDF/Gambar/Office)</label>
      <input type="file" name="file" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx" class="input-modern">
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/surat_keluar_sp_new/index.php" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
    </div>
  </form>
</div>
<script src="<?= assetUrl('/assets/js/klasifikasi-autocomplete.js') ?>"></script>
<script src="<?= assetUrl('/assets/js/auto-no-surat.js') ?>"></script>
<script>
initKlasifikasiAutocomplete(
  document.getElementById('kodeInput'),
  document.getElementById('kodePanel'),
  <?= json_encode($klasifikasi, JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  document.getElementById('kodeHint')
);
initAutoNoSurat({
  kodeInput: document.getElementById('kodeInput'),
  subKegiatanInput: document.getElementById('subKegiatanInput'),
  tahunInput: document.getElementById('tahunInput'),
  noSuratInput: document.getElementById('noSuratInput'),
  nextAgendaUrl: '<?= BASE_URL ?>/surat_keluar_sp_new/next_agenda.php',
  initialNext: null,
  initialAgendaBySub: <?= json_encode($nomorBerikutnyaPerSub, JSON_HEX_APOS | JSON_HEX_QUOT) ?>
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

