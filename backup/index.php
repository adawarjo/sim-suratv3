<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Backup & Restore Database';

if (!is_dir(BACKUP_DIR)) mkdir(BACKUP_DIR, 0775, true);

$action = $_POST['action'] ?? '';

// ---------- Buat backup baru ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    csrfCheck();
    try {
        $sql = generateBackupSql($pdo, DB_NAME);
        $filename = 'backup_' . DB_NAME . '_' . date('Ymd_His') . '.sql';
        file_put_contents(BACKUP_DIR . $filename, $sql);
        setFlash('success', 'Backup berhasil dibuat: ' . $filename);
    } catch (Throwable $e) {
        setFlash('error', 'Gagal membuat backup: ' . $e->getMessage());
    }
    redirect(BASE_URL . '/backup/index.php');
}

// ---------- Hapus file backup ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    csrfCheck();
    $file = safeBackupFilename($_POST['file'] ?? '');
    if ($file && file_exists(BACKUP_DIR . $file)) {
        unlink(BACKUP_DIR . $file);
        setFlash('success', 'File backup berhasil dihapus.');
    } else {
        setFlash('error', 'File backup tidak ditemukan.');
    }
    redirect(BASE_URL . '/backup/index.php');
}

// ---------- Restore dari file yang tersimpan di server ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'restore_existing') {
    csrfCheck();
    $file = safeBackupFilename($_POST['file'] ?? '');
    if (!$file || !file_exists(BACKUP_DIR . $file)) {
        setFlash('error', 'File backup tidak ditemukan.');
        redirect(BASE_URL . '/backup/index.php');
    }
    // Safety-net: buat backup otomatis sebelum restore
    try {
        $safety = generateBackupSql($pdo, DB_NAME);
        file_put_contents(BACKUP_DIR . 'auto_sebelum_restore_' . date('Ymd_His') . '.sql', $safety);
    } catch (Throwable $e) { /* lanjutkan meskipun safety backup gagal */ }

    $sql = file_get_contents(BACKUP_DIR . $file);
    $result = executeSqlStatements($pdo, $sql);
    if ($result['failed'] === 0) {
        setFlash('success', "Restore berhasil. {$result['success']} dari {$result['total']} statement dijalankan.");
    } else {
        setFlash('error', "Restore selesai dengan catatan: {$result['success']} berhasil, {$result['failed']} gagal dari {$result['total']} statement.");
    }
    $_SESSION['restore_errors'] = array_slice($result['errors'], 0, 15);
    redirect(BASE_URL . '/backup/index.php');
}

// ---------- Restore dari file upload ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'restore_upload') {
    csrfCheck();
    if (empty($_FILES['sql_file']['name']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
        setFlash('error', 'Silakan pilih file .sql yang valid untuk di-restore.');
        redirect(BASE_URL . '/backup/index.php');
    }
    $ext = strtolower(pathinfo($_FILES['sql_file']['name'], PATHINFO_EXTENSION));
    if ($ext !== 'sql') {
        setFlash('error', 'File yang diunggah harus berekstensi .sql');
        redirect(BASE_URL . '/backup/index.php');
    }

    // Safety-net: buat backup otomatis sebelum restore
    try {
        $safety = generateBackupSql($pdo, DB_NAME);
        file_put_contents(BACKUP_DIR . 'auto_sebelum_restore_' . date('Ymd_His') . '.sql', $safety);
    } catch (Throwable $e) { /* lanjutkan meskipun safety backup gagal */ }

    $sql = file_get_contents($_FILES['sql_file']['tmp_name']);
    $result = executeSqlStatements($pdo, $sql);

    // Simpan juga salinan file yang di-upload ke folder backup untuk jejak riwayat
    $storedName = 'upload_' . date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9_\-.]/', '_', basename($_FILES['sql_file']['name']));
    @copy($_FILES['sql_file']['tmp_name'], BACKUP_DIR . $storedName);

    if ($result['failed'] === 0) {
        setFlash('success', "Restore dari file upload berhasil. {$result['success']} dari {$result['total']} statement dijalankan.");
    } else {
        setFlash('error', "Restore selesai dengan catatan: {$result['success']} berhasil, {$result['failed']} gagal dari {$result['total']} statement.");
    }
    $_SESSION['restore_errors'] = array_slice($result['errors'], 0, 15);
    redirect(BASE_URL . '/backup/index.php');
}

// ---------- Ambil daftar file backup ----------
$files = [];
foreach (glob(BACKUP_DIR . '*.sql') as $path) {
    $files[] = [
        'name'  => basename($path),
        'size'  => filesize($path),
        'mtime' => filemtime($path),
    ];
}
usort($files, fn($a, $b) => $b['mtime'] <=> $a['mtime']);

$restoreErrors = $_SESSION['restore_errors'] ?? [];
unset($_SESSION['restore_errors']);

include __DIR__ . '/../includes/header.php';
?>

<div class="grid lg:grid-cols-3 gap-5">
  <!-- Buat Backup -->
  <div class="card p-6">
    <div class="flex items-center gap-3 mb-3">
      <div class="h-11 w-11 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-lg"><i class="fa-solid fa-download"></i></div>
      <h3 class="font-semibold text-slate-800">Buat Backup Baru</h3>
    </div>
    <p class="text-sm text-slate-500 mb-4">Mengekspor seluruh struktur & data database (<code class="text-xs bg-slate-100 px-1.5 py-0.5 rounded"><?= clean(DB_NAME) ?></code>) menjadi satu file <code>.sql</code>, disimpan di server dan bisa langsung diunduh.</p>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="create">
      <button type="submit" class="btn btn-primary w-full"><i class="fa-solid fa-database"></i> Buat Backup Sekarang</button>
    </form>
  </div>

  <!-- Restore dari upload -->
  <div class="card p-6 lg:col-span-2">
    <div class="flex items-center gap-3 mb-3">
      <div class="h-11 w-11 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-lg"><i class="fa-solid fa-upload"></i></div>
      <h3 class="font-semibold text-slate-800">Restore dari File Upload</h3>
    </div>
    <p class="text-sm text-slate-500 mb-4">Unggah file <code>.sql</code> (hasil backup aplikasi ini, atau dump lain yang kompatibel) untuk menimpa data saat ini. Backup pengaman otomatis akan dibuat lebih dulu.</p>
    <form method="POST" enctype="multipart/form-data" onsubmit="return confirmRestore(this)" class="flex flex-col sm:flex-row gap-3">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="restore_upload">
      <input type="file" name="sql_file" accept=".sql" required class="input-modern flex-1">
      <button type="submit" class="btn btn-danger whitespace-nowrap"><i class="fa-solid fa-triangle-exclamation"></i> Restore Sekarang</button>
    </form>
  </div>
</div>

<?php if ($restoreErrors): ?>
<div class="card p-5 mt-5 border border-red-100">
  <h4 class="font-semibold text-red-700 mb-2 text-sm"><i class="fa-solid fa-circle-exclamation"></i> Catatan Statement yang Gagal (maks. 15 ditampilkan)</h4>
  <ul class="text-xs text-red-600 space-y-1 font-mono max-h-40 overflow-y-auto">
    <?php foreach ($restoreErrors as $err): ?>
      <li>&bull; <?= clean($err) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<!-- Daftar Backup -->
<div class="card p-5 mt-5">
  <div class="flex items-center justify-between mb-4">
    <h3 class="font-semibold text-slate-800">Riwayat Backup Tersimpan di Server</h3>
    <span class="text-xs text-slate-400"><?= count($files) ?> file</span>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg">Nama File</th>
          <th class="py-2.5 px-3">Ukuran</th>
          <th class="py-2.5 px-3">Dibuat</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($files as $f): ?>
        <tr>
          <td class="py-2.5 px-3 font-mono text-xs text-slate-700 flex items-center gap-2">
            <i class="fa-solid fa-file-lines text-slate-400"></i> <?= clean($f['name']) ?>
          </td>
          <td class="py-2.5 px-3 text-slate-500"><?= formatBytes($f['size']) ?></td>
          <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap"><?= date('d M Y, H:i', $f['mtime']) ?> WIB</td>
          <td class="py-2.5 px-3">
            <div class="flex justify-end gap-1.5">
              <a href="<?= BASE_URL ?>/backup/download.php?file=<?= urlencode($f['name']) ?>" class="btn btn-sm btn-outline" title="Unduh"><i class="fa-solid fa-download"></i></a>

              <form method="POST" onsubmit="return confirmRestore(this)" class="inline">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="restore_existing">
                <input type="hidden" name="file" value="<?= clean($f['name']) ?>">
                <button type="submit" class="btn btn-sm btn-secondary" title="Restore file ini"><i class="fa-solid fa-clock-rotate-left"></i></button>
              </form>

              <form method="POST" class="form-hapus inline" onsubmit="return confirmDelete(this, 'File backup ini akan dihapus permanen dari server.')">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="file" value="<?= clean($f['name']) ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$files): ?>
        <tr><td colspan="4" class="py-10 text-center text-slate-400">Belum ada backup tersimpan. Klik "Buat Backup Sekarang" di atas.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function confirmRestore(formEl) {
  if (window.Swal) {
    Swal.fire({
      title: 'Yakin ingin restore?',
      html: 'Seluruh data saat ini akan <b>ditimpa</b> oleh isi file ini.<br>Backup pengaman otomatis akan dibuat lebih dulu, tapi proses ini tetap berisiko.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#94a3b8',
      confirmButtonText: 'Ya, restore sekarang',
      cancelButtonText: 'Batal',
      reverseButtons: true
    }).then((result) => { if (result.isConfirmed) formEl.submit(); });
  } else {
    if (confirm('Seluruh data saat ini akan ditimpa. Lanjutkan restore?')) formEl.submit();
  }
  return false;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

