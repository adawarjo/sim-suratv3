<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'tte_pribadi');
$pageTitle = 'Tanda Tangan Elektronik';

$idUser = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    csrfCheck();
    if (empty($_FILES['ttd']['name']) || $_FILES['ttd']['error'] !== UPLOAD_ERR_OK) {
        setFlash('error', 'Silakan pilih file gambar tanda tangan (PNG/JPG).');
        redirect(BASE_URL . '/users/tanda_tangan.php');
    }
    $ext = strtolower(pathinfo($_FILES['ttd']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['png', 'jpg', 'jpeg'])) {
        setFlash('error', 'Format file harus PNG atau JPG.');
        redirect(BASE_URL . '/users/tanda_tangan.php');
    }

    if (!is_dir(UPLOAD_TTD)) mkdir(UPLOAD_TTD, 0775, true);
    $oldFile = getTandaTanganFile($pdo, $idUser);
    $newFile = 'ttd_' . $idUser . '_' . time() . '.' . $ext;
    move_uploaded_file($_FILES['ttd']['tmp_name'], UPLOAD_TTD . $newFile);

    $stmt = $pdo->prepare("INSERT INTO tbl_ttd (id_user, file_ttd) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE file_ttd = VALUES(file_ttd), updated_at = CURRENT_TIMESTAMP");
    $stmt->execute([$idUser, $newFile]);

    if ($oldFile && $oldFile !== $newFile && file_exists(UPLOAD_TTD . $oldFile)) {
        @unlink(UPLOAD_TTD . $oldFile);
    }

    setFlash('success', 'Tanda tangan elektronik berhasil disimpan.');
    redirect(BASE_URL . '/users/tanda_tangan.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    csrfCheck();
    $oldFile = getTandaTanganFile($pdo, $idUser);
    $pdo->prepare("DELETE FROM tbl_ttd WHERE id_user = ?")->execute([$idUser]);
    if ($oldFile && file_exists(UPLOAD_TTD . $oldFile)) @unlink(UPLOAD_TTD . $oldFile);
    setFlash('success', 'Tanda tangan elektronik berhasil dihapus.');
    redirect(BASE_URL . '/users/tanda_tangan.php');
}

$currentFile = getTandaTanganFile($pdo, $idUser);
include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-lg mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-signature text-brand-600"></i> Tanda Tangan Elektronik</h3>
  <p class="text-sm text-slate-500 mb-5">Gambar tanda tangan ini akan otomatis dipakai saat Anda menandatangani disposisi secara elektronik. Gunakan file PNG dengan latar transparan untuk hasil terbaik.</p>

  <?php if ($currentFile && file_exists(UPLOAD_TTD . $currentFile)): ?>
    <div class="mb-5">
      <p class="text-xs text-slate-400 uppercase tracking-wide mb-2">Tanda Tangan Saat Ini</p>
      <div class="border border-slate-200 rounded-xl p-4 bg-slate-50 flex items-center justify-center">
        <img src="<?= BASE_URL ?>/uploads/ttd/<?= clean($currentFile) ?>?v=<?= time() ?>" alt="Tanda tangan" class="h-24 object-contain">
      </div>
      <form method="POST" class="mt-2" onsubmit="return confirmDelete(this, 'Tanda tangan akan dihapus. Disposisi yang sudah ditandatangani sebelumnya tidak terpengaruh.')">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="hapus">
        <button type="submit" class="text-xs text-red-600 hover:underline mt-1"><i class="fa-regular fa-trash-can"></i> Hapus tanda tangan ini</button>
      </form>
    </div>
  <?php else: ?>
    <div class="mb-5 rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-4 py-3 text-sm">
      <i class="fa-solid fa-circle-info"></i> Anda belum mengunggah tanda tangan elektronik. Unggah dulu supaya bisa menandatangani disposisi secara elektronik.
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="action" value="upload">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5"><?= $currentFile ? 'Ganti dengan File Baru' : 'Unggah File Tanda Tangan' ?></label>
      <input type="file" name="ttd" accept="image/png,image/jpeg" required class="input-modern">
      <p class="text-xs text-slate-400 mt-1">Format PNG/JPG. Disarankan latar transparan, ukuran sekitar 400x150px.</p>
    </div>
    <div class="flex justify-end pt-2">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Simpan Tanda Tangan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

