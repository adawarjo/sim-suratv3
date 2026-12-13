<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Edit User';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_user WHERE id_user = ?");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) { setFlash('error', 'User tidak ditemukan.'); redirect(BASE_URL . '/users/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $level = $_POST['level'] ?? 'staf';
    $adminValue = $level === 'admin' ? 1 : ($level === 'kepala_instansi' ? 2 : 0);

    if (!empty($_POST['password'])) {
        $hash = hashPassword($_POST['password']);
        $stmt = $pdo->prepare("UPDATE tbl_user SET nama=?, nip=?, admin=?, password=? WHERE id_user=?");
        $stmt->execute([clean($_POST['nama']), clean($_POST['nip']), $adminValue, $hash, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE tbl_user SET nama=?, nip=?, admin=? WHERE id_user=?");
        $stmt->execute([clean($_POST['nama']), clean($_POST['nip']), $adminValue, $id]);
    }
    setFlash('success', 'User berhasil diperbarui.');
    redirect(BASE_URL . '/users/index.php');
}

$levelSaatIni = adminValueToLevel($u['admin']);
include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-lg mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-5 flex items-center gap-2"><i class="fa-regular fa-pen-to-square text-brand-600"></i> Edit User</h3>

  <form method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap</label>
      <input type="text" name="nama" required class="input-modern" value="<?= clean($u['nama']) ?>">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">NIP</label>
      <input type="text" name="nip" class="input-modern" value="<?= clean($u['nip']) ?>">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
      <input type="text" class="input-modern bg-slate-50" value="<?= clean($u['username']) ?>" disabled>
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Password Baru (kosongkan jika tidak diganti)</label>
      <input type="password" name="password" minlength="4" class="input-modern">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Level</label>
      <select name="level" class="input-modern">
        <option value="staf" <?= $levelSaatIni === 'staf' ? 'selected' : '' ?>>Staf</option>
        <option value="kepala_instansi" <?= $levelSaatIni === 'kepala_instansi' ? 'selected' : '' ?>>Kepala Instansi</option>
        <option value="admin" <?= $levelSaatIni === 'admin' ? 'selected' : '' ?>>Admin</option>
      </select>
      <p class="text-xs text-slate-400 mt-1">Akses Staf & Kepala Instansi per modul bisa diatur lewat menu <a href="<?= BASE_URL ?>/pengaturan/role.php" class="text-brand-600 hover:underline">Pengaturan Role</a>.</p>
    </div>
    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/users/index.php" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

