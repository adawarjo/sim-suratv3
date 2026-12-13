<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Tambah User';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $username = trim($_POST['username']);
    $chk = $pdo->prepare("SELECT id_user FROM tbl_user WHERE username = ?");
    $chk->execute([$username]);
    if ($chk->fetch()) {
        $error = 'Username sudah digunakan.';
    } else {
        $hash = hashPassword($_POST['password']);
        $level = $_POST['level'] ?? 'staf';
        $adminValue = $level === 'admin' ? 1 : ($level === 'kepala_instansi' ? 2 : 0);
        $stmt = $pdo->prepare("INSERT INTO tbl_user (username, password, nama, nip, admin) VALUES (?,?,?,?,?)");
        $stmt->execute([$username, $hash, clean($_POST['nama']), clean($_POST['nip']), $adminValue]);
        setFlash('success', 'User berhasil ditambahkan.');
        redirect(BASE_URL . '/users/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-lg mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-5 flex items-center gap-2"><i class="fa-solid fa-user-plus text-brand-600"></i> Tambah User</h3>
  <?php if ($error): ?>
    <div class="mb-4 rounded-xl bg-red-50 text-red-700 ring-1 ring-red-200 px-4 py-3 text-sm"><?= clean($error) ?></div>
  <?php endif; ?>
  <form method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap</label>
      <input type="text" name="nama" required class="input-modern" value="<?= clean($_POST['nama'] ?? '') ?>">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">NIP</label>
      <input type="text" name="nip" class="input-modern" placeholder="opsional" value="<?= clean($_POST['nip'] ?? '') ?>">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
      <input type="text" name="username" required maxlength="30" class="input-modern" value="<?= clean($_POST['username'] ?? '') ?>">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
      <input type="password" name="password" required minlength="4" class="input-modern">
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Level</label>
      <select name="level" class="input-modern">
        <option value="staf">Staf</option>
        <option value="kepala_instansi">Kepala Instansi</option>
        <option value="admin">Admin</option>
      </select>
    </div>
    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/users/index.php" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

