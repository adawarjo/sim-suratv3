<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Manajemen User';

$data = $pdo->query("SELECT * FROM tbl_user ORDER BY id_user")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>

<div class="flex justify-end mb-5">
  <a href="<?= BASE_URL ?>/users/tambah.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Tambah User</a>
</div>

<div class="card p-5">
  <div class="overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg">Nama</th>
          <th class="py-2.5 px-3">Username</th>
          <th class="py-2.5 px-3">NIP</th>
          <th class="py-2.5 px-3">Level</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $u): $levelUser = adminValueToLevel($u['admin']);
          $badgeClass = [
            'admin' => 'bg-indigo-100 text-indigo-700 ring-indigo-600/20',
            'kepala_instansi' => 'bg-amber-100 text-amber-700 ring-amber-600/20',
            'staf' => 'bg-slate-100 text-slate-700 ring-slate-600/20',
          ][$levelUser];
          $badgeLabel = ['admin' => 'Admin', 'kepala_instansi' => 'Kepala Instansi', 'staf' => 'Staf'][$levelUser]; ?>
        <tr>
          <td class="py-2.5 px-3 font-medium text-slate-700 flex items-center gap-2">
            <span class="h-8 w-8 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-semibold text-xs"><?= strtoupper(substr($u['nama'],0,1)) ?></span>
            <?= clean($u['nama']) ?>
          </td>
          <td class="py-2.5 px-3">@<?= clean($u['username']) ?></td>
          <td class="py-2.5 px-3 text-slate-500"><?= clean($u['nip'] ?: '-') ?></td>
          <td class="py-2.5 px-3">
            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset <?= $badgeClass ?>">
              <?= $badgeLabel ?>
            </span>
          </td>
          <td class="py-2.5 px-3">
            <div class="flex justify-end gap-1.5">
              <a href="<?= BASE_URL ?>/users/edit.php?id=<?= $u['id_user'] ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i></a>
              <?php if ($u['id_user'] != $_SESSION['user_id']): ?>
              <form method="POST" action="<?= BASE_URL ?>/users/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= $u['id_user'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"><i class="fa-regular fa-trash-can"></i></button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
        <tr><td colspan="5" class="py-10 text-center text-slate-400">Belum ada data user.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="text-xs text-slate-400 mt-4"><i class="fa-solid fa-circle-info"></i> Kolom "admin" bernilai 1 = <b>Admin</b> (akses penuh), 2 = <b>Kepala Instansi</b>, nilai lainnya = <b>Staf</b>. Akses Staf & Kepala Instansi per modul bisa diatur lewat menu <a href="<?= BASE_URL ?>/pengaturan/role.php" class="text-brand-600 hover:underline">Pengaturan Role</a>.</p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

