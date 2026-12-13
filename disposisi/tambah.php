<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');
$pageTitle = 'Tambah Disposisi';

$id_surat = (int)($_GET['id_surat'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_surat_masuk WHERE id_surat = ?");
$stmt->execute([$id_surat]);
$surat = $stmt->fetch();
if (!$surat) { setFlash('error', 'Surat masuk tidak ditemukan.'); redirect(BASE_URL . '/surat_masuk/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $stmt = $pdo->prepare("INSERT INTO tbl_disposisi (tahun, tujuan, isi_disposisi, sifat, batas_waktu, catatan, id_surat, id_user)
        VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([
        date('Y'), clean($_POST['tujuan']), clean($_POST['isi_disposisi']), clean($_POST['sifat']),
        $_POST['batas_waktu'], clean($_POST['catatan']), $id_surat, $_SESSION['user_id']
    ]);
    $newId = $pdo->lastInsertId();
    setFlash('success', 'Disposisi berhasil dibuat.');
    redirect(BASE_URL . '/disposisi/cetak.php?id=' . $newId);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-file-signature text-brand-600"></i> Formulir Disposisi</h3>
  <p class="text-sm text-slate-500 mb-5">Untuk surat: <b><?= clean($surat['no_surat']) ?></b> — <?= clean($surat['asal_surat']) ?></p>

  <div class="rounded-xl bg-slate-50 border border-slate-100 p-4 mb-5 text-sm text-slate-600">
    <p class="font-medium text-slate-700 mb-1">Perihal</p>
    <p><?= nl2br(clean($surat['isi'])) ?></p>
  </div>

  <form method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Tujuan Disposisi (Kepada)</label>
      <input type="text" name="tujuan" required class="input-modern" placeholder="mis. Kasubbag Perekonomian / Nama Staf">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Isi Disposisi / Perintah</label>
      <textarea name="isi_disposisi" required rows="3" class="input-modern" placeholder="mis. Mohon ditindaklanjuti dan dilaporkan"></textarea>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Sifat</label>
        <select name="sifat" required class="input-modern">
          <option value="Biasa">Biasa</option>
          <option value="Penting">Penting</option>
          <option value="Segera">Segera</option>
          <option value="Sangat Segera">Sangat Segera</option>
          <option value="Rahasia">Rahasia</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Batas Waktu Penyelesaian</label>
        <input type="date" name="batas_waktu" required value="<?= date('Y-m-d', strtotime('+3 days')) ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan / Kategori</label>
      <input type="text" name="catatan" class="input-modern" placeholder="mis. TPID, BUMD, KEPEGAWAIAN">
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $id_surat ?>" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan & Cetak</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

