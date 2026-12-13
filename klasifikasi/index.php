<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'klasifikasi');
$pageTitle = 'Klasifikasi Surat';

// Simpan (tambah/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    csrfCheck();
    $id = (int)($_POST['id_klasifikasi'] ?? 0);
    $kode = clean($_POST['kode']);
    $nama = clean($_POST['nama']);
    $uraian = clean($_POST['uraian']);
    if ($id) {
        $stmt = $pdo->prepare("UPDATE tbl_klasifikasi SET kode=?, nama=?, uraian=? WHERE id_klasifikasi=?");
        $stmt->execute([$kode, $nama, $uraian, $id]);
        setFlash('success', 'Klasifikasi berhasil diperbarui.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO tbl_klasifikasi (kode, nama, uraian, id_user) VALUES (?,?,?,?)");
        $stmt->execute([$kode, $nama, $uraian, $_SESSION['user_id']]);
        setFlash('success', 'Klasifikasi berhasil ditambahkan.');
    }
    redirect(BASE_URL . '/klasifikasi/index.php');
}

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = ''; $params = [];
if ($q !== '') { $where = "WHERE kode LIKE ? OR nama LIKE ?"; $params = ["%$q%", "%$q%"]; }

$total = $pdo->prepare("SELECT COUNT(*) c FROM tbl_klasifikasi $where");
$total->execute($params);
$totalRows = $total->fetch()['c'];
$pg = paginate($totalRows, $perPage, $page);

$stmt = $pdo->prepare("SELECT * FROM tbl_klasifikasi $where ORDER BY kode LIMIT $perPage OFFSET {$pg['offset']}");
$stmt->execute($params);
$data = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5 flex flex-col sm:flex-row gap-3">
  <form method="GET" class="flex-1 flex gap-3">
    <div class="relative flex-1">
      <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
      <input type="text" name="q" value="<?= clean($q) ?>" placeholder="Cari kode atau nama klasifikasi..." class="input-modern pl-9">
    </div>
    <button type="submit" class="btn btn-secondary">Cari</button>
  </form>
  <button onclick="openModal()" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah Klasifikasi</button>
</div>

<div class="card p-5">
  <div class="overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg w-40">Kode</th>
          <th class="py-2.5 px-3">Nama</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right w-28">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $k): ?>
        <tr>
          <td class="py-2.5 px-3 font-mono text-xs font-medium text-slate-700"><?= clean($k['kode']) ?></td>
          <td class="py-2.5 px-3"><?= clean(truncateText($k['nama'], 120)) ?></td>
          <td class="py-2.5 px-3">
            <div class="flex justify-end gap-1.5">
              <button class="btn btn-sm btn-outline" onclick='openModal(<?= json_encode($k, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fa-regular fa-pen-to-square"></i></button>
              <form method="POST" action="<?= BASE_URL ?>/klasifikasi/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= $k['id_klasifikasi'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"><i class="fa-regular fa-trash-can"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
        <tr><td colspan="3" class="py-10 text-center text-slate-400">Belum ada data klasifikasi.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= renderPaginationBar($pg, $totalRows, ['q' => $q]) ?>
</div>

<!-- Modal -->
<div id="modalKlas" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6">
    <h3 id="modalTitle" class="font-semibold text-slate-800 mb-4">Tambah Klasifikasi</h3>
    <form method="POST" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id_klasifikasi" id="f_id">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode</label>
        <input type="text" name="kode" id="f_kode" required class="input-modern" placeholder="mis. 900.1.13.2">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama</label>
        <input type="text" name="nama" id="f_nama" required class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Uraian</label>
        <textarea name="uraian" id="f_uraian" rows="3" class="input-modern"></textarea>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(data) {
  document.getElementById('modalKlas').classList.remove('hidden');
  if (data) {
    document.getElementById('modalTitle').textContent = 'Edit Klasifikasi';
    document.getElementById('f_id').value = data.id_klasifikasi;
    document.getElementById('f_kode').value = data.kode;
    document.getElementById('f_nama').value = data.nama;
    document.getElementById('f_uraian').value = data.uraian;
  } else {
    document.getElementById('modalTitle').textContent = 'Tambah Klasifikasi';
    document.getElementById('f_id').value = '';
    document.getElementById('f_kode').value = '';
    document.getElementById('f_nama').value = '';
    document.getElementById('f_uraian').value = '';
  }
}
function closeModal() { document.getElementById('modalKlas').classList.add('hidden'); }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

