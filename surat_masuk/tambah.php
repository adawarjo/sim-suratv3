<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_masuk');
$pageTitle = 'Tambah Surat Masuk';
$tahunAgenda = tahunAgendaAktif($pdo);

if (isset($_GET['cek_no_surat'])) {
    header('Content-Type: application/json; charset=utf-8');
    $noSuratCek = trim($_GET['no_surat'] ?? '');
    $stmtCek = $pdo->prepare("SELECT no_agenda, tahun FROM tbl_surat_masuk WHERE no_surat = ? AND isi != ? LIMIT 1");
    $stmtCek->execute([$noSuratCek, SKIP_MARKER]);
    $suratSama = $stmtCek->fetch();
    echo json_encode(['ada' => (bool)$suratSama, 'surat' => $suratSama ?: null]);
    exit;
}

$klasifikasi = $pdo->query("SELECT kode, nama FROM tbl_klasifikasi ORDER BY kode")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $noSuratInput = clean($_POST['no_surat'] ?? '');
    $stmtCek = $pdo->prepare("SELECT no_agenda, tahun FROM tbl_surat_masuk WHERE no_surat = ? AND isi != ? LIMIT 1");
    $stmtCek->execute([$noSuratInput, SKIP_MARKER]);
    $suratSama = $stmtCek->fetch();
    if ($suratSama && ($_POST['konfirmasi_duplikat'] ?? '') !== '1') {
        setFlash('error', 'Nomor surat tersebut sudah terdaftar. Periksa kembali atau konfirmasikan untuk tetap melanjutkan.');
        redirect(BASE_URL . '/surat_masuk/tambah.php');
    }

    $tahun = clean($_POST['tahun']);
    $no_agenda = nomorAgendaBerikutnya($pdo, 'tbl_surat_masuk', $tahun);
    $upload = uploadFileWithGdrive($pdo, 'file', UPLOAD_MASUK, 'sm_');
    $file = $upload['file'];

    $stmt = $pdo->prepare("INSERT INTO tbl_surat_masuk
        (no_agenda, tahun, no_surat, asal_surat, isi, kode, indeks, tgl_surat, tgl_diterima, file, keterangan, id_user, gdrive_file_id, gdrive_link)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $no_agenda, $tahun, clean($_POST['no_surat']), clean($_POST['asal_surat']), clean($_POST['isi']),
        clean($_POST['kode']), date('Ymd', strtotime($_POST['tgl_surat'])), $_POST['tgl_surat'], $_POST['tgl_diterima'],
        $file, clean($_POST['keterangan']), $_SESSION['user_id'], $upload['gdrive_file_id'], $upload['gdrive_link']
    ]);
    $newId = $pdo->lastInsertId();
    $tanggalAgenda = trim($_POST['tanggal_agenda'] ?? '');
    $keteranganAgenda = trim($_POST['keterangan_agenda'] ?? '');
    if ($tanggalAgenda !== '') {
        $stmtAgenda = $pdo->prepare('INSERT INTO tbl_agenda_surat_masuk (id_surat, tanggal, keterangan, perihal) VALUES (?, ?, ?, ?)');
        $stmtAgenda->execute([$newId, $tanggalAgenda, clean($keteranganAgenda), clean($_POST['isi'] ?? '')]);
    }
    setFlash('success', 'Surat masuk berhasil disimpan dengan No. Agenda ' . $no_agenda . '.');
    redirect(BASE_URL . '/surat_masuk/detail.php?id=' . $newId);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-5 flex items-center gap-2"><i class="fa-solid fa-inbox text-brand-600"></i> Formulir Surat Masuk</h3>
  <form id="formSuratMasuk" method="POST" enctype="multipart/form-data" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="konfirmasi_duplikat" id="konfirmasiDuplikat" value="0">

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
        <input type="text" name="tahun" required maxlength="4" value="<?= clean($tahunAgenda) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">No. Surat</label>
        <input type="text" name="no_surat" required class="input-modern" placeholder="mis. 900.1.13.2/0004828">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Asal Surat</label>
      <input type="text" name="asal_surat" required class="input-modern" placeholder="mis. Sekda Prov. Jateng">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Surat</label>
      <select id="jenisSuratInput" class="input-modern">
        <option value="biasa">Biasa</option>
        <option value="undangan">Undangan</option>
        <option value="disposisi">Disposisi (dari Bupati/Sekda/Asisten)</option>
      </select>
      <p class="text-xs text-slate-400 mt-1">Pilih "Undangan" atau "Disposisi" untuk mengisi kolom Perihal otomatis dengan template siap isi.</p>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Perihal / Isi Ringkas</label>
      <textarea name="isi" id="isiInput" required rows="3" class="input-modern"></textarea>
    </div>

    <p class="text-sm text-slate-500">Apabila ada agenda rapat silahkan isi dibawah ini.</p>
    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Agenda</label>
        <input type="date" name="tanggal_agenda" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan Agenda</label>
        <input type="text" name="keterangan_agenda" maxlength="500" class="input-modern" placeholder="Agenda atau kegiatan terkait surat">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div class="relative">
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Klasifikasi Kode</label>
        <input type="text" name="kode" id="kodeInput" class="input-modern" placeholder="Ketik kode atau nama klasifikasi..." autocomplete="off">
        <p id="kodeHint" class="hidden text-xs text-slate-400 mt-1 truncate"></p>
        <div id="kodePanel" class="hidden absolute z-20 mt-1 w-full bg-white rounded-xl shadow-lg ring-1 ring-slate-200 max-h-64 overflow-y-auto"></div>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Indeks</label>
        <input type="text" name="indeks" class="input-modern" placeholder="opsional">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Surat</label>
        <input type="date" name="tgl_surat" required class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Diterima</label>
        <input type="date" name="tgl_diterima" required value="<?= date('Y-m-d') ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
      <textarea name="keterangan" rows="2" class="input-modern" placeholder="opsional"></textarea>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Lampiran File (PDF/Gambar/Office)</label>
      <input type="file" name="file" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx" class="input-modern">
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/surat_masuk/index.php" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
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

const formSuratMasuk = document.getElementById('formSuratMasuk');
formSuratMasuk.addEventListener('submit', async function (event) {
  if (document.getElementById('konfirmasiDuplikat').value === '1') return;
  event.preventDefault();

  const noSurat = formSuratMasuk.elements.no_surat.value.trim();
  if (!noSurat) return;

  const urlCek = new URL(window.location.href);
  urlCek.search = '';
  urlCek.searchParams.set('cek_no_surat', '1');
  urlCek.searchParams.set('no_surat', noSurat);

  try {
    const response = await fetch(urlCek, { headers: { 'Accept': 'application/json' } });
    if (!response.ok) throw new Error('Pengecekan gagal');
    const hasil = await response.json();
    if (hasil.ada) {
      const detail = hasil.surat
        ? `Nomor agenda <strong>#${hasil.surat.no_agenda}</strong>, tahun <strong>${hasil.surat.tahun}</strong>.`
        : 'Nomor tersebut sudah tercatat di sistem.';
      const konfirmasi = await Swal.fire({
        title: 'Nomor surat sudah terdaftar',
        html: `${detail}<br>Apakah Anda tetap ingin menyimpan surat ini?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Tetap lanjutkan',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#94a3b8'
      });
      if (!konfirmasi.isConfirmed) return;
      document.getElementById('konfirmasiDuplikat').value = '1';
    }
    formSuratMasuk.submit();
  } catch (error) {
    await Swal.fire({
      title: 'Pengecekan gagal',
      text: 'Nomor surat belum dapat diperiksa. Periksa koneksi lalu coba kembali.',
      icon: 'error',
      confirmButtonText: 'Mengerti'
    });
  }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>


