<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');
$pageTitle = 'Disposisi';

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(d.tujuan LIKE ? OR d.isi_disposisi LIKE ? OR sm.no_surat LIKE ? OR sm.asal_surat LIKE ?)";
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($status === 'terlambat') {
    $where[] = "d.status = 'Proses' AND d.batas_waktu < CURDATE()";
} elseif ($status === 'proses') {
    $where[] = "d.status = 'Proses' AND d.batas_waktu >= CURDATE()";
} elseif ($status === 'selesai') {
    $where[] = "d.status = 'Selesai'";
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$baseFrom = "FROM tbl_disposisi d LEFT JOIN tbl_surat_masuk sm ON sm.id_surat = d.id_surat";

$total = $pdo->prepare("SELECT COUNT(*) c $baseFrom $whereSql");
$total->execute($params);
$totalRows = $total->fetch()['c'];
$pg = paginate($totalRows, $perPage, $page);

$sql = "SELECT d.*, sm.no_surat, sm.asal_surat, sm.no_agenda $baseFrom $whereSql ORDER BY d.tahun DESC, sm.no_agenda DESC, d.batas_waktu ASC LIMIT $perPage OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5">
  <form method="GET" class="flex flex-col sm:flex-row gap-3">
    <div class="relative flex-1">
      <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
      <input type="text" name="q" value="<?= clean($q) ?>" placeholder="Cari tujuan, isi disposisi, no. surat..." class="input-modern pl-9">
    </div>
    <select name="status" class="input-modern sm:w-48" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <option value="proses" <?= $status==='proses'?'selected':'' ?>>Dalam Proses</option>
      <option value="terlambat" <?= $status==='terlambat'?'selected':'' ?>>Terlambat</option>
      <option value="selesai" <?= $status==='selesai'?'selected':'' ?>>Selesai</option>
    </select>
    <button type="submit" class="btn btn-secondary">Cari</button>
  </form>
</div>

<div class="card p-5">
  <!-- Tampilan tabel (layar sedang ke atas) -->
  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg">Agenda</th>
          <th class="py-2.5 px-3">Tujuan Disposisi</th>
          <th class="py-2.5 px-3">Surat Terkait</th>
          <th class="py-2.5 px-3">Sifat</th>
          <th class="py-2.5 px-3">Batas Waktu</th>
          <th class="py-2.5 px-3">Status</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $d): ?>
        <tr>
          <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap">
            <?php if ($d['no_agenda']): ?>#<?= $d['no_agenda'] ?> &middot; <?= clean($d['tahun']) ?><?php else: ?>-<?php endif; ?>
          </td>
          <td class="py-2.5 px-3 font-medium text-slate-700"><?= clean($d['tujuan']) ?></td>
          <td class="py-2.5 px-3 text-slate-600">
            <?php if ($d['no_surat']): ?>
              <?= clean($d['no_surat']) ?><br><span class="text-xs text-slate-400"><?= clean($d['asal_surat']) ?></span>
            <?php else: ?>
              <span class="text-slate-300">Surat tidak ditemukan</span>
            <?php endif; ?>
          </td>
          <td class="py-2.5 px-3"><?= sifatBadge($d['sifat']) ?></td>
          <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($d['batas_waktu']) ?></td>
          <td class="py-2.5 px-3">
            <?= statusDisposisiBadge($d['status'], $d['batas_waktu']) ?>
            <?php if (!empty($d['signed_by'])): ?>
              <span class="block mt-1 text-[10px] text-emerald-600"><i class="fa-solid fa-signature"></i> TTD Elektronik</span>
            <?php endif; ?>
          </td>
          <td class="py-2.5 px-3">
            <div class="flex justify-end gap-1.5">
              <a href="<?= BASE_URL ?>/disposisi/cetak.php?id=<?= $d['id_disposisi'] ?>" target="_blank" class="btn btn-sm btn-outline" title="Cetak"><i class="fa-solid fa-print"></i></a>
              <a href="<?= BASE_URL ?>/disposisi/edit.php?id=<?= $d['id_disposisi'] ?>" class="btn btn-sm btn-outline" title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
              <form method="POST" action="<?= BASE_URL ?>/disposisi/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= $d['id_disposisi'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
        <tr><td colspan="7" class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Tidak ada data ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Tampilan kartu (mobile) -->
  <div class="md:hidden space-y-3">
    <?php foreach ($data as $d): ?>
    <div class="rounded-xl border border-slate-100 p-4">
      <div class="flex items-start justify-between gap-2 mb-2">
        <span class="inline-block text-xs font-semibold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full">
          <?php if ($d['no_agenda']): ?>Agenda #<?= $d['no_agenda'] ?> &middot; <?= clean($d['tahun']) ?><?php else: ?>Tanpa surat terkait<?php endif; ?>
        </span>
        <?= sifatBadge($d['sifat']) ?>
      </div>
      <p class="font-medium text-slate-800 text-sm"><?= clean($d['tujuan']) ?></p>
      <p class="text-xs text-slate-500 mt-1">
        <?php if ($d['no_surat']): ?>
          <i class="fa-regular fa-file-lines w-4"></i> <?= clean($d['no_surat']) ?> &middot; <?= clean($d['asal_surat']) ?>
        <?php else: ?>
          <span class="text-slate-300">Surat tidak ditemukan</span>
        <?php endif; ?>
      </p>
      <p class="text-xs text-slate-400 mt-1"><i class="fa-regular fa-clock w-4"></i> Batas: <?= tanggalIndo($d['batas_waktu']) ?></p>
      <div class="flex items-center gap-2 mt-2 flex-wrap">
        <?= statusDisposisiBadge($d['status'], $d['batas_waktu']) ?>
        <?php if (!empty($d['signed_by'])): ?>
          <span class="text-[10px] text-emerald-600"><i class="fa-solid fa-signature"></i> TTD Elektronik</span>
        <?php endif; ?>
      </div>
      <div class="flex flex-wrap gap-1.5 mt-3">
        <a href="<?= BASE_URL ?>/disposisi/cetak.php?id=<?= $d['id_disposisi'] ?>" target="_blank" class="btn btn-sm btn-outline flex-1"><i class="fa-solid fa-print"></i> Cetak</a>
        <a href="<?= BASE_URL ?>/disposisi/edit.php?id=<?= $d['id_disposisi'] ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i></a>
        <form method="POST" action="<?= BASE_URL ?>/disposisi/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="id" value="<?= $d['id_disposisi'] ?>">
          <button type="submit" class="btn btn-sm btn-danger"><i class="fa-regular fa-trash-can"></i></button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$data): ?>
    <div class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Tidak ada data ditemukan.</div>
    <?php endif; ?>
  </div>

  <?= renderPaginationBar($pg, $totalRows, ['q' => $q, 'status' => $status]) ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

