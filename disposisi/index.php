<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');
$pageTitle = 'Disposisi';

$noAgenda = trim($_GET['no_agenda'] ?? '');
$noSurat = trim($_GET['no_surat'] ?? '');
$asalSurat = trim($_GET['asal_surat'] ?? '');
$perihal = trim($_GET['perihal'] ?? '');
$tujuan = trim($_GET['tujuan'] ?? '');
$isiDisposisi = trim($_GET['isi_disposisi'] ?? '');
$tglDiterima = trim($_GET['tgl_diterima'] ?? '');
$tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : date('Y');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
foreach ([
    'no_agenda' => ['CAST(sm.no_agenda AS CHAR)', $noAgenda],
    'no_surat' => ['sm.no_surat', $noSurat],
    'asal_surat' => ['sm.asal_surat', $asalSurat],
    'perihal' => ['sm.isi', $perihal],
    'tujuan' => ['d.tujuan', $tujuan],
    'isi_disposisi' => ['d.isi_disposisi', $isiDisposisi],
    'tgl_diterima' => ['sm.tgl_diterima', $tglDiterima],
] as [$kolom, $nilai]) {
    if ($nilai !== '') {
        $pola = '%' . strtr($nilai, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "$kolom LIKE ? ESCAPE '!'";
        $params[] = $pola;
    }
}
if ($tahun !== '') {
    $where[] = 'd.tahun = ?';
    $params[] = $tahun;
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
  <form id="formPencarianDisposisi" method="GET" action="<?= BASE_URL ?>/disposisi/index.php" class="flex flex-col gap-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <input type="text" name="no_agenda" value="<?= clean($noAgenda) ?>" placeholder="No. agenda" class="input-modern">
      <input type="text" name="no_surat" value="<?= clean($noSurat) ?>" placeholder="No. surat" class="input-modern">
      <input type="text" name="asal_surat" value="<?= clean($asalSurat) ?>" placeholder="Asal surat" class="input-modern">
      <input type="text" name="perihal" value="<?= clean($perihal) ?>" placeholder="Perihal surat" class="input-modern">
      <input type="text" name="tujuan" value="<?= clean($tujuan) ?>" placeholder="Tujuan disposisi" class="input-modern">
      <input type="text" name="isi_disposisi" value="<?= clean($isiDisposisi) ?>" placeholder="Isi disposisi" class="input-modern">
      <input type="date" name="tgl_diterima" value="<?= clean($tglDiterima) ?>" class="input-modern" aria-label="Tanggal diterima">
      <select name="tahun" class="input-modern">
        <option value="">Semua Tahun</option>
        <?php foreach ($pdo->query("SELECT DISTINCT tahun FROM tbl_disposisi ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN) as $t): ?>
          <option value="<?= clean($t) ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= clean($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="input-modern">
        <option value="">Semua Status</option>
        <option value="proses" <?= $status==='proses'?'selected':'' ?>>Dalam Proses</option>
        <option value="terlambat" <?= $status==='terlambat'?'selected':'' ?>>Terlambat</option>
        <option value="selesai" <?= $status==='selesai'?'selected':'' ?>>Selesai</option>
      </select>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
      <?php if ($noAgenda !== '' || $noSurat !== '' || $asalSurat !== '' || $perihal !== '' || $tujuan !== '' || $isiDisposisi !== '' || $tglDiterima !== '' || $tahun !== '' || $status !== ''): ?>
        <a href="<?= BASE_URL ?>/disposisi/index.php" class="btn btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
  <p class="mt-2 text-xs text-slate-400">Pencarian diperbarui otomatis saat Anda mengetik atau mengubah filter.</p>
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

  <?= renderPaginationBar($pg, $totalRows, [
      'no_agenda' => $noAgenda,
      'no_surat' => $noSurat,
      'asal_surat' => $asalSurat,
      'perihal' => $perihal,
      'tujuan' => $tujuan,
      'isi_disposisi' => $isiDisposisi,
      'tgl_diterima' => $tglDiterima,
      'tahun' => $tahun,
      'status' => $status,
  ]) ?>
</div>

<script>
(() => {
  const form = document.getElementById('formPencarianDisposisi');
  if (!form) return;

  let timer;
  const cariOtomatis = () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => form.requestSubmit(), 350);
  };

  form.querySelectorAll('input[type="text"], input[type="date"]').forEach((input) => {
    input.addEventListener('input', cariOtomatis);
    input.addEventListener('change', cariOtomatis);
  });
  form.querySelectorAll('select').forEach((select) => {
    select.addEventListener('change', () => form.requestSubmit());
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>


