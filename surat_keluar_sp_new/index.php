<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');
$pageTitle = 'Surat Keluar SPPD';

$noAgenda = trim($_GET['no_agenda'] ?? '');
$noSurat = trim($_GET['no_surat'] ?? '');
$tujuan = trim($_GET['tujuan'] ?? '');
$perihal = trim($_GET['perihal'] ?? '');
$tglSurat = trim($_GET['tgl_surat'] ?? '');
$subKegiatan = strtoupper(trim($_GET['sub_kegiatan'] ?? ''));
$tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : tahunAgendaAktif($pdo);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = ['s.' . whereBukanSkipMarker()];
$params = [];
foreach ([
    ['CAST(s.no_agenda AS CHAR)', $noAgenda],
    ['s.no_surat', $noSurat],
    ['s.tujuan', $tujuan],
    ['s.isi', $perihal],
    ['s.tgl_surat', $tglSurat],
] as [$kolom, $nilai]) {
    if ($nilai !== '') {
        $pola = '%' . strtr($nilai, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "$kolom LIKE ? ESCAPE '!'";
        $params[] = $pola;
    }
}
if ($tahun !== '') { $where[] = "s.tahun = ?"; $params[] = $tahun; }
if ($subKegiatan !== '' && in_array($subKegiatan, ['BUMD','DIST','TPAKD','PERT','ENERGI'], true)) { $where[] = 's.sub_kegiatan = ?'; $params[] = $subKegiatan; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) c FROM tbl_surat_keluar_sp_new s $whereSql");
$total->execute($params);
$totalRows = $total->fetch()['c'];
$pg = paginate($totalRows, $perPage, $page);

$sql = "SELECT s.* FROM tbl_surat_keluar_sp_new s $whereSql ORDER BY s.tahun DESC, s.no_agenda DESC, s.tgl_catat DESC LIMIT $perPage OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

$tahunList = $pdo->query("SELECT DISTINCT tahun FROM tbl_surat_keluar_sp_new ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);

$tahunAktif = $tahun !== '' ? $tahun : tahunAgendaAktif($pdo);
$nomorBerikutnya = nomorAgendaBerikutnya($pdo, 'tbl_surat_keluar_sp_new', $tahunAktif);
$skipPerPage = 5;
$skipPage = max(1, (int)($_GET['skip_page'] ?? 1));
normalisasiRentangSkipLama($pdo, 'tbl_surat_keluar_sp_new');
$skipTotal = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(sub_kegiatan, ''), 'BELUM DIKATEGORIKAN')) FROM tbl_surat_keluar_sp_new WHERE BINARY isi = BINARY " . $pdo->quote(SKIP_MARKER))->fetchColumn();
$skipPg = paginate($skipTotal, $skipPerPage, $skipPage);
$skipPage = $skipPg['currentPage'];
$riwayatSkip = riwayatSkipNomor($pdo, 'tbl_surat_keluar_sp_new', 100000, 0);
$skipGroups = [];
foreach ($riwayatSkip as $rowSkip) {
    $subSkip = strtoupper(trim($rowSkip['sub_kegiatan'] ?? '')) ?: 'BELUM DIKATEGORIKAN';
    $tanggalSkip = $rowSkip['tgl_surat'];
    $skipGroups[$subSkip][$tanggalSkip][] = $rowSkip;
}
$skipGroups = array_slice($skipGroups, $skipPg['offset'], $skipPerPage, true);
$warnaSubSkip = ['BUMD' => 'bg-blue-100 text-blue-700', 'DIST' => 'bg-emerald-100 text-emerald-700', 'TPAKD' => 'bg-purple-100 text-purple-700', 'PERT' => 'bg-amber-100 text-amber-700', 'ENERGI' => 'bg-orange-100 text-orange-700'];

include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5">
  <form id="formPencarianSuratKeluarSppd" method="GET" action="<?= BASE_URL ?>/surat_keluar_sp_new/index.php" class="flex flex-col sm:flex-row gap-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-7 gap-3 flex-1">
      <input type="text" name="no_agenda" value="<?= clean($noAgenda) ?>" placeholder="No. agenda" class="input-modern">
      <input type="text" name="no_surat" value="<?= clean($noSurat) ?>" placeholder="No. surat" class="input-modern">
      <input type="text" name="tujuan" value="<?= clean($tujuan) ?>" placeholder="Tujuan surat" class="input-modern">
      <input type="text" name="perihal" value="<?= clean($perihal) ?>" placeholder="Perihal" class="input-modern">
      <input type="date" name="tgl_surat" value="<?= clean($tglSurat) ?>" class="input-modern" aria-label="Tanggal surat">
      <select name="sub_kegiatan" class="input-modern">
        <option value="">Semua Sub Kegiatan</option>
        <?php foreach (['BUMD','DIST','TPAKD','PERT','ENERGI'] as $sub): ?>
          <option value="<?= $sub ?>" <?= $subKegiatan === $sub ? 'selected' : '' ?>><?= $sub ?></option>
        <?php endforeach; ?>
      </select>
      <select name="tahun" class="input-modern">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahunList as $t): ?>
          <option value="<?= clean($t) ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= clean($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    <?php if ($noAgenda !== '' || $noSurat !== '' || $tujuan !== '' || $perihal !== '' || $tglSurat !== '' || $subKegiatan !== '' || $tahun !== ''): ?>
      <a href="<?= BASE_URL ?>/surat_keluar_sp_new/index.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/surat_keluar_sp_new/tambah.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah SPPD</a>
  </form>
  <p class="mt-2 text-xs text-slate-400">Pencarian diperbarui otomatis saat Anda mengetik atau memilih tanggal.</p>
</div>

<div class="card p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex items-center gap-2 text-sm text-slate-600">
    <i class="fa-solid fa-hashtag text-brand-600"></i>
    Nomor agenda berikutnya (tahun <?= clean($tahunAktif) ?>): <span class="font-bold text-slate-800">#<?= $nomorBerikutnya ?></span>
  </div>
  <button onclick="openSkipModal()" class="btn btn-sm btn-outline"><i class="fa-solid fa-forward-step"></i> Lewati Nomor</button>
</div>

<div class="card p-5">
  <!-- Tampilan tabel (layar sedang ke atas) -->
  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg">Agenda</th>
          <th class="py-2.5 px-3">Sub Kegiatan</th>
          <th class="py-2.5 px-3">No. Surat</th>
          <th class="py-2.5 px-3">Tujuan</th>
          <th class="py-2.5 px-3">Perihal</th>
          <th class="py-2.5 px-3">Tgl Surat</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $s): ?>
        <tr>
          <td class="py-2.5 px-3 text-slate-500">#<?= $s['no_agenda'] ?></td>
          <td class="py-2.5 px-3"><span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold <?= $warnaSubSkip[$s['sub_kegiatan']] ?? 'bg-slate-100 text-slate-700' ?>"><?= clean($s['sub_kegiatan'] ?: '-') ?></span></td>
          <td class="py-2.5 px-3 font-medium text-slate-700"><?= clean($s['no_surat']) ?></td>
          <td class="py-2.5 px-3"><?= clean($s['tujuan']) ?></td>
          <td class="py-2.5 px-3 max-w-xs truncate" title="<?= clean($s['isi']) ?>"><?= clean($s['isi']) ?></td>
          <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($s['tgl_surat']) ?></td>
          <td class="py-2.5 px-3">
            <div class="flex justify-end gap-1.5">
              <a href="<?= BASE_URL ?>/surat_keluar_sp_new/detail.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline" title="Detail"><i class="fa-regular fa-eye"></i></a>
              <a href="<?= BASE_URL ?>/surat_keluar_sp_new/edit.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline" title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
              <form method="POST" action="<?= BASE_URL ?>/surat_keluar_sp_new/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= $s['id_surat'] ?>">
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
    <?php foreach ($data as $s): ?>
    <div class="rounded-xl border border-slate-100 p-4">
      <div class="mb-2">
        <span class="inline-block text-xs font-semibold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full mb-1">Agenda #<?= $s['no_agenda'] ?> &middot; <?= clean($s['tahun']) ?></span>
        <p class="text-xs mb-1">Sub Kegiatan: <span class="inline-flex rounded-full px-2 py-0.5 font-semibold <?= $warnaSubSkip[$s['sub_kegiatan']] ?? 'bg-slate-100 text-slate-700' ?>"><?= clean($s['sub_kegiatan'] ?: '-') ?></span></p>
        <p class="font-medium text-slate-800 text-sm truncate"><?= clean($s['no_surat']) ?></p>
      </div>
      <p class="text-xs text-slate-500 mb-1"><i class="fa-solid fa-plane-departure w-4"></i> <?= clean($s['tujuan']) ?></p>
      <p class="text-sm text-slate-700 mb-2 line-clamp-2"><?= clean($s['isi']) ?></p>
      <p class="text-xs text-slate-400 mb-3"><i class="fa-regular fa-calendar w-4"></i> <?= tanggalIndo($s['tgl_surat']) ?></p>
      <div class="flex flex-wrap gap-1.5">
        <a href="<?= BASE_URL ?>/surat_keluar_sp_new/detail.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline flex-1"><i class="fa-regular fa-eye"></i> Detail</a>
        <a href="<?= BASE_URL ?>/surat_keluar_sp_new/edit.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i></a>
        <form method="POST" action="<?= BASE_URL ?>/surat_keluar_sp_new/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="id" value="<?= $s['id_surat'] ?>">
          <button type="submit" class="btn btn-sm btn-danger"><i class="fa-regular fa-trash-can"></i></button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$data): ?>
    <div class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Tidak ada data ditemukan.</div>
    <?php endif; ?>
  </div>

  <?= renderPaginationBar($pg, $totalRows, ['no_agenda' => $noAgenda, 'no_surat' => $noSurat, 'tujuan' => $tujuan, 'perihal' => $perihal, 'tgl_surat' => $tglSurat, 'sub_kegiatan' => $subKegiatan, 'tahun' => $tahun]) ?>
</div>

<?php if ($riwayatSkip): ?>
<div class="card p-5 mt-5">
  <h3 class="font-semibold text-slate-800 mb-3 text-sm"><i class="fa-regular fa-clock text-slate-400"></i> Riwayat Lewati Nomor Terakhir</h3>
  <div class="space-y-2">
  <?php foreach ($skipGroups as $sub => $tanggalGroups): ?>
    <details class="rounded-xl border border-slate-200 overflow-hidden">
      <summary class="cursor-pointer list-none flex items-center justify-between gap-3 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700">
        <span><i class="fa-solid fa-chevron-down mr-2 text-slate-400"></i><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold <?= $warnaSubSkip[$sub] ?? 'bg-slate-100 text-slate-700' ?>"><?= clean($sub) ?></span></span>
        <span class="text-xs font-normal text-slate-500"><?= array_sum(array_map('count', $tanggalGroups)) ?> nomor skip</span>
      </summary>
      <div class="p-3 space-y-2">
      <?php foreach ($tanggalGroups as $tanggal => $nomorRows): ?>
        <details class="rounded-lg border border-slate-100">
          <summary class="cursor-pointer list-none flex items-center justify-between gap-3 px-3 py-2.5 text-sm text-slate-700">
            <span><i class="fa-solid fa-chevron-down mr-2 text-xs text-slate-400"></i><?= tanggalIndo($tanggal) ?></span>
            <span class="text-xs text-slate-500"><?= count($nomorRows) ?> nomor</span>
          </summary>
          <div class="divide-y divide-slate-100 border-t border-slate-100">
          <?php foreach ($nomorRows as $r): ?>
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 text-sm">
              <div><span class="font-semibold text-slate-700">Nomor #<?= (int)$r['no_agenda'] ?>/<?= clean($r['tahun']) ?></span><span class="ml-2 text-xs text-slate-500"><?= clean($r['nama_user'] ?? '-') ?></span><?php if (!empty($r['keterangan'])): ?><p class="mt-0.5 text-xs text-slate-400"><?= clean($r['keterangan']) ?></p><?php endif; ?></div>
              <div class="flex items-center gap-1.5">
                <a href="<?= BASE_URL ?>/surat_keluar_sp_new/edit.php?id=<?= $r['id_surat'] ?>" class="btn btn-sm btn-outline" title="Isi surat untuk nomor ini"><i class="fa-solid fa-pen"></i> Isi</a>
                <form method="POST" action="<?= BASE_URL ?>/surat_keluar_sp_new/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this, 'Nomor yang sebelumnya dilewati akan bisa dipakai lagi oleh surat berikutnya.')">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="id" value="<?= $r['id_surat'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger" title="Hapus riwayat ini"><i class="fa-regular fa-trash-can"></i></button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
      </div>
    </details>
  <?php endforeach; ?>
  </div>
  <?php $skipQuery = $_GET; unset($skipQuery['skip_page']); ?>
  <?= renderPaginationBar($skipPg, $skipTotal, $skipQuery, 'skip_page') ?>
</div>
<?php endif; ?>

<!-- Modal Lewati Nomor -->
<div id="modalSkip" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
    <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-forward-step text-brand-600"></i> Lewati Nomor Agenda</h3>
    <p class="text-sm text-slate-500 mb-4">Gunakan ini jika ada nomor yang sengaja tidak dipakai di aplikasi (mis. sudah dipakai manual di buku agenda fisik). Nomor yang dilewati tidak akan pernah dipakai lagi.</p>
    <form method="POST" action="<?= BASE_URL ?>/surat_keluar_sp_new/skip_nomor.php" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
        <input type="text" name="tahun" required maxlength="4" value="<?= clean($tahunAktif) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Sub Kegiatan</label>
        <select name="sub_kegiatan" required class="input-modern"><option value="">Pilih sub kegiatan</option><option value="SEMUA">Semua Sub Kegiatan</option><?php foreach (['BUMD','DIST','TPAKD','PERT','ENERGI'] as $sub): ?><option value="<?= $sub ?>"><?= $sub ?></option><?php endforeach; ?></select>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Surat</label>
        <input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah Nomor yang Dilewati</label>
        <input type="number" name="jumlah" min="1" value="1" required class="input-modern">
        <p class="text-xs text-slate-400 mt-1">Nomor berikutnya saat ini: <b>#<?= $nomorBerikutnya ?></b> (tahun <?= clean($tahunAktif) ?>)</p>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan (opsional)</label>
        <textarea name="keterangan" rows="2" class="input-modern" placeholder="mis. sudah dipakai manual di buku agenda"></textarea>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeSkipModal()" class="btn btn-secondary">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-forward-step"></i> Lewati Nomor</button>
      </div>
    </form>
  </div>
</div>
<script>
(() => {
  const form = document.getElementById('formPencarianSuratKeluarSppd');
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
  form.querySelector('select[name="tahun"]')?.addEventListener('change', () => form.requestSubmit());
  form.querySelector('select[name="sub_kegiatan"]')?.addEventListener('change', () => form.requestSubmit());
})();

function openSkipModal() { document.getElementById('modalSkip').classList.remove('hidden'); }
function closeSkipModal() { document.getElementById('modalSkip').classList.add('hidden'); }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

