<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');
$pageTitle = 'Edit Disposisi';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT d.*, sm.no_surat, sm.asal_surat FROM tbl_disposisi d LEFT JOIN tbl_surat_masuk sm ON sm.id_surat = d.id_surat WHERE d.id_disposisi = ?");
$stmt->execute([$id]);
$disposisi = $stmt->fetch();
if (!$disposisi) { setFlash('error', 'Disposisi tidak ditemukan.'); redirect(BASE_URL . '/disposisi/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $stmt = $pdo->prepare("UPDATE tbl_disposisi SET tujuan=?, isi_disposisi=?, sifat=?, batas_waktu=?, catatan=?, status=? WHERE id_disposisi=?");
    $stmt->execute([
        clean($_POST['tujuan']), clean($_POST['isi_disposisi']), clean($_POST['sifat']),
        $_POST['batas_waktu'], clean($_POST['catatan']), clean($_POST['status']), $id
    ]);
    setFlash('success', 'Disposisi berhasil diperbarui.');
    redirect(BASE_URL . '/disposisi/index.php');
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-regular fa-pen-to-square text-brand-600"></i> Edit Disposisi</h3>
  <p class="text-sm text-slate-500 mb-5">Surat: <b><?= clean($disposisi['no_surat'] ?: '-') ?></b> — <?= clean($disposisi['asal_surat'] ?? '-') ?></p>

  <form method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Tujuan Disposisi</label>
      <input type="text" name="tujuan" required value="<?= clean($disposisi['tujuan']) ?>" class="input-modern">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Isi Disposisi</label>
      <textarea name="isi_disposisi" required rows="3" class="input-modern"><?= clean($disposisi['isi_disposisi']) ?></textarea>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Sifat</label>
        <select name="sifat" required class="input-modern">
          <?php foreach (['Biasa','Penting','Segera','Sangat Segera','Rahasia'] as $s): ?>
            <option value="<?= $s ?>" <?= $disposisi['sifat']===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Batas Waktu</label>
        <input type="date" name="batas_waktu" required value="<?= $disposisi['batas_waktu'] ?>" class="input-modern">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan / Kategori</label>
        <input type="text" name="catatan" value="<?= clean($disposisi['catatan']) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
        <select name="status" class="input-modern">
          <option value="Proses" <?= $disposisi['status']==='Proses'?'selected':'' ?>>Proses</option>
          <option value="Selesai" <?= $disposisi['status']==='Selesai'?'selected':'' ?>>Selesai</option>
        </select>
      </div>
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/disposisi/index.php" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

