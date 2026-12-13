<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Log Aktivitas';

$pdo->exec("INSERT IGNORE INTO tbl_pengaturan_log (id, enabled) VALUES (1, 1)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $pdo->prepare("UPDATE tbl_pengaturan_log SET enabled = ? WHERE id = 1")->execute([$enabled]);
        setFlash('success', $enabled ? 'Pencatatan Log Aktivitas diaktifkan.' : 'Pencatatan Log Aktivitas dinonaktifkan — aktivitas baru tidak akan tercatat sampai diaktifkan kembali.');
    } elseif ($action === 'hapus_satu') {
        $stmt = $pdo->prepare("DELETE FROM tbl_log_aktivitas WHERE id = ?");
        $stmt->execute([(int)($_POST['id'] ?? 0)]);
        setFlash('success', 'Satu catatan log berhasil dihapus.');
    } elseif ($action === 'hapus_semua') {
        $pdo->exec("TRUNCATE TABLE tbl_log_aktivitas");
        setFlash('success', 'Seluruh log aktivitas berhasil dihapus.');
    } elseif ($action === 'hapus_lama') {
        $stmt = $pdo->prepare("DELETE FROM tbl_log_aktivitas WHERE waktu < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $jumlah = $stmt->rowCount();
        setFlash('success', "$jumlah catatan log lebih lama dari 30 hari berhasil dihapus.");
    }
    redirect(BASE_URL . '/pengaturan/log_aktivitas.php');
}

$logEnabled = logAktivitasAktif($pdo);

$q = trim($_GET['q'] ?? '');
$modulFilter = trim($_GET['modul'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(username LIKE ? OR nama LIKE ? OR ip_address LIKE ?)";
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($modulFilter !== '') {
    $where[] = "modul = ?";
    $params[] = $modulFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$totalRows = 0;
$data = [];
$tableAda = true;
try {
    $total = $pdo->prepare("SELECT COUNT(*) c FROM tbl_log_aktivitas $whereSql");
    $total->execute($params);
    $totalRows = $total->fetch()['c'];
    $pg = paginate($totalRows, $perPage, $page);

    $sql = "SELECT * FROM tbl_log_aktivitas $whereSql ORDER BY waktu DESC LIMIT $perPage OFFSET {$pg['offset']}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
} catch (Throwable $e) {
    $tableAda = false;
    $pg = paginate(0, $perPage, 1);
}

$daftarModul = daftarModulRole();
include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-4">
  <form method="POST" id="form-toggle-log">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="action" value="toggle">
    <label class="flex items-center justify-between gap-3 cursor-pointer">
      <div>
        <p class="font-medium text-slate-700 text-sm">Pencatatan Log Aktivitas</p>
        <p class="text-xs text-slate-400">Bila dinonaktifkan, akses modul baru tidak akan dicatat sampai diaktifkan kembali. Catatan yang sudah ada tidak terhapus.</p>
      </div>
      <span class="inline-flex items-center gap-2 whitespace-nowrap">
        <span class="text-xs font-medium <?= $logEnabled ? 'text-emerald-600' : 'text-slate-400' ?>"><?= $logEnabled ? 'Aktif' : 'Nonaktif' ?></span>
        <input type="checkbox" name="enabled" value="1" <?= $logEnabled ? 'checked' : '' ?> onchange="document.getElementById('form-toggle-log').submit()" class="w-5 h-5 rounded text-brand-600 cursor-pointer">
      </span>
    </label>
  </form>
</div>

<div class="card p-5 mb-4">
  <form method="GET" class="flex flex-col sm:flex-row gap-3">
    <input type="text" name="q" value="<?= clean($q) ?>" placeholder="Cari username, nama, atau IP..." class="input-modern flex-1">
    <select name="modul" class="input-modern sm:w-56">
      <option value="">Semua Modul</option>
      <?php foreach ($daftarModul as $key => $label): ?>
      <option value="<?= $key ?>" <?= $modulFilter === $key ? 'selected' : '' ?>><?= clean($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary whitespace-nowrap"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    <?php if ($q !== '' || $modulFilter !== ''): ?>
    <a href="<?= BASE_URL ?>/pengaturan/log_aktivitas.php" class="btn btn-outline whitespace-nowrap">Reset</a>
    <?php endif; ?>
  </form>
</div>

<?php if (!$tableAda): ?>
<div class="card p-6 text-center text-slate-400">
  <i class="fa-solid fa-triangle-exclamation text-2xl block mb-2"></i>
  Tabel log aktivitas belum tersedia — jalankan migrasi <code>sql/migrations/v1.25.0_log_aktivitas.sql</code> terlebih dahulu.
</div>
<?php else: ?>

<div class="card p-5">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <p class="text-sm text-slate-500"><?= number_format($totalRows, 0, ',', '.') ?> catatan log</p>
    <div class="flex gap-2">
      <form method="POST" onsubmit="return confirmDelete(this, 'Log lebih lama dari 30 hari akan dihapus permanen.')">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="hapus_lama">
        <button type="submit" class="btn btn-sm btn-outline"><i class="fa-regular fa-clock"></i> Hapus &gt; 30 Hari</button>
      </form>
      <form method="POST" onsubmit="return confirmDelete(this, 'SELURUH log aktivitas akan dihapus permanen dan tidak bisa dikembalikan.')">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="hapus_semua">
        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash-can"></i> Hapus Semua</button>
      </form>
    </div>
  </div>

  <!-- Tabel (desktop) -->
  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg whitespace-nowrap">Waktu</th>
          <th class="py-2.5 px-3">User</th>
          <th class="py-2.5 px-3">IP Address</th>
          <th class="py-2.5 px-3">Modul</th>
          <th class="py-2.5 px-3">URL</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $log): ?>
        <tr>
          <td class="py-2 px-3 text-slate-500 whitespace-nowrap"><?= tanggalIndo($log['waktu']) . ' ' . date('H:i', strtotime($log['waktu'])) ?></td>
          <td class="py-2 px-3">
            <span class="font-medium text-slate-700"><?= clean($log['nama'] ?: '-') ?></span>
            <span class="block text-xs text-slate-400">@<?= clean($log['username'] ?: '-') ?></span>
          </td>
          <td class="py-2 px-3 font-mono text-xs text-slate-500"><?= clean($log['ip_address'] ?: '-') ?></td>
          <td class="py-2 px-3">
            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-slate-100 text-slate-600"><?= clean($daftarModul[$log['modul']] ?? $log['modul'] ?? '-') ?></span>
          </td>
          <td class="py-2 px-3 text-xs text-slate-400 max-w-xs truncate" title="<?= clean($log['url'] ?? '') ?>"><?= clean($log['url'] ?? '-') ?></td>
          <td class="py-2 px-3">
            <div class="flex justify-end">
              <form method="POST" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="hapus_satu">
                <input type="hidden" name="id" value="<?= $log['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
        <tr><td colspan="6" class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Belum ada catatan log.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Kartu (mobile) -->
  <div class="md:hidden space-y-3">
    <?php foreach ($data as $log): ?>
    <div class="rounded-xl border border-slate-100 p-4">
      <div class="flex items-center justify-between mb-1">
        <span class="text-xs font-semibold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full"><?= clean($daftarModul[$log['modul']] ?? $log['modul'] ?? '-') ?></span>
        <span class="text-xs text-slate-400"><?= tanggalIndo($log['waktu']) . ' ' . date('H:i', strtotime($log['waktu'])) ?></span>
      </div>
      <p class="font-medium text-slate-800 text-sm"><?= clean($log['nama'] ?: '-') ?> <span class="text-xs text-slate-400 font-normal">@<?= clean($log['username'] ?: '-') ?></span></p>
      <p class="text-xs text-slate-500 font-mono mt-1">IP: <?= clean($log['ip_address'] ?: '-') ?></p>
      <p class="text-xs text-slate-400 truncate mt-1"><?= clean($log['url'] ?? '-') ?></p>
      <form method="POST" class="mt-2" onsubmit="return confirmDelete(this)">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="hapus_satu">
        <input type="hidden" name="id" value="<?= $log['id'] ?>">
        <button type="submit" class="btn btn-sm btn-danger w-full"><i class="fa-regular fa-trash-can"></i> Hapus</button>
      </form>
    </div>
    <?php endforeach; ?>
    <?php if (!$data): ?>
    <div class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Belum ada catatan log.</div>
    <?php endif; ?>
  </div>

  <?= renderPaginationBar($pg, $totalRows, ['q' => $q, 'modul' => $modulFilter]) ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

