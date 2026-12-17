<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_masuk');
$pageTitle = 'Surat Masuk';

$noAgenda = trim($_GET['no_agenda'] ?? '');
$noSurat = trim($_GET['no_surat'] ?? '');
$asalSurat = trim($_GET['asal_surat'] ?? '');
$perihal = trim($_GET['perihal'] ?? '');
$tglDiterima = trim($_GET['tgl_diterima'] ?? '');
$tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : tahunAgendaAktif($pdo);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = ['sm.' . whereBukanSkipMarker()];
$params = [];
foreach ([
    'no_agenda' => ['CAST(sm.no_agenda AS CHAR)', $noAgenda],
    'no_surat' => ['sm.no_surat', $noSurat],
    'asal_surat' => ['sm.asal_surat', $asalSurat],
    'perihal' => ['sm.isi', $perihal],
    'tgl_diterima' => ['sm.tgl_diterima', $tglDiterima],
] as [$kolom, $nilai]) {
    if ($nilai !== '') {
        $pola = '%' . strtr($nilai, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "$kolom LIKE ? ESCAPE '!'";
        $params[] = $pola;
    }
}
if ($tahun !== '') {
    $where[] = "tahun = ?";
    $params[] = $tahun;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) c FROM tbl_surat_masuk sm $whereSql");
$total->execute($params);
$totalRows = $total->fetch()['c'];
$pg = paginate($totalRows, $perPage, $page);

$sql = "SELECT sm.*, (SELECT COUNT(*) FROM tbl_disposisi d WHERE d.id_surat = sm.id_surat) as jml_disposisi
        FROM tbl_surat_masuk sm $whereSql ORDER BY sm.tahun DESC, sm.no_agenda DESC, sm.tgl_diterima DESC LIMIT $perPage OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

$tahunList = $pdo->query("SELECT DISTINCT tahun FROM tbl_surat_masuk ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);

$tahunAktif = $tahun !== '' ? $tahun : tahunAgendaAktif($pdo);
$nomorBerikutnya = nomorAgendaBerikutnya($pdo, 'tbl_surat_masuk', $tahunAktif);
$skipPerPage = 10;
$skipPage = max(1, (int)($_GET['skip_page'] ?? 1));
normalisasiRentangSkipLama($pdo, 'tbl_surat_masuk');
$skipTotal = (int)$pdo->query("SELECT COUNT(*) FROM tbl_surat_masuk WHERE BINARY isi = BINARY " . $pdo->quote(SKIP_MARKER))->fetchColumn();
$skipPg = paginate($skipTotal, $skipPerPage, $skipPage);
$skipPage = $skipPg['currentPage'];
$riwayatSkip = riwayatSkipNomor($pdo, 'tbl_surat_masuk', $skipPerPage, $skipPg['offset']);

include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5">
  <form id="formPencarianSuratMasuk" method="GET" action="<?= BASE_URL ?>/surat_masuk/index.php" class="flex flex-col sm:flex-row gap-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-3 flex-1">
      <input type="text" name="no_agenda" value="<?= clean($noAgenda) ?>" placeholder="No. agenda" class="input-modern">
      <input type="text" name="no_surat" value="<?= clean($noSurat) ?>" placeholder="No. surat" class="input-modern">
      <input type="text" name="asal_surat" value="<?= clean($asalSurat) ?>" placeholder="Asal surat" class="input-modern">
      <input type="text" name="perihal" value="<?= clean($perihal) ?>" placeholder="Perihal" class="input-modern">
      <input type="date" name="tgl_diterima" value="<?= clean($tglDiterima) ?>" class="input-modern" aria-label="Tanggal diterima">
      <select name="tahun" class="input-modern" onchange="this.form.submit()">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahunList as $t): ?>
          <option value="<?= clean($t) ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= clean($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    <?php if ($noAgenda !== '' || $noSurat !== '' || $asalSurat !== '' || $perihal !== '' || $tglDiterima !== '' || $tahun !== ''): ?>
      <a href="<?= BASE_URL ?>/surat_masuk/index.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/surat_masuk/tambah.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah Surat</a>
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
          <th class="py-2.5 px-3">No. Surat</th>
          <th class="py-2.5 px-3">Asal Surat</th>
          <th class="py-2.5 px-3">Perihal</th>
          <th class="py-2.5 px-3">Tgl Surat</th>
          <th class="py-2.5 px-3">Tgl Diterima</th>
          <th class="py-2.5 px-3 text-center">Disposisi</th>
          <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $s): ?>
        <tr>
          <td class="py-2.5 px-3 text-slate-500">#<?= $s['no_agenda'] ?></td>
          <td class="py-2.5 px-3 font-medium text-slate-700"><?= clean($s['no_surat']) ?></td>
          <td class="py-2.5 px-3"><?= clean($s['asal_surat']) ?></td>
          <td class="py-2.5 px-3 max-w-xs truncate" title="<?= clean($s['isi']) ?>"><?= clean($s['isi']) ?></td>
          <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($s['tgl_surat']) ?></td>
          <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($s['tgl_diterima']) ?></td>
          <td class="py-2.5 px-3 text-center">
            <?php if ($s['jml_disposisi'] > 0): ?>
              <span class="inline-flex items-center justify-center h-6 min-w-6 px-1.5 rounded-full bg-brand-100 text-brand-700 text-xs font-semibold"><?= $s['jml_disposisi'] ?></span>
            <?php else: ?>
              <span class="text-slate-300 text-xs">â€”</span>
            <?php endif; ?>
          </td>
          <td class="py-2.5 px-3">
            <div class="flex justify-end gap-1.5">
              <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline" title="Detail"><i class="fa-regular fa-eye"></i></a>
              <a href="<?= BASE_URL ?>/surat_masuk/edit.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline" title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
              <a href="<?= BASE_URL ?>/disposisi/tambah.php?id_surat=<?= $s['id_surat'] ?>" class="btn btn-sm btn-secondary" title="Buat Disposisi"><i class="fa-solid fa-file-signature"></i></a>
              <a href="<?= BASE_URL ?>/disposisi/cetak_kosong.php?id_surat=<?= $s['id_surat'] ?>" target="_blank" class="btn btn-sm btn-outline" title="Cetak Blangko Disposisi Kosong"><i class="fa-solid fa-print"></i></a>
              <form method="POST" action="<?= BASE_URL ?>/surat_masuk/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= $s['id_surat'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
        <tr><td colspan="8" class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Tidak ada data ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Tampilan kartu (mobile) -->
  <div class="md:hidden space-y-3">
    <?php foreach ($data as $s): ?>
    <div class="rounded-xl border border-slate-100 p-4">
      <div class="flex items-start justify-between gap-2 mb-2">
        <div class="min-w-0">
          <span class="inline-block text-xs font-semibold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full mb-1">Agenda #<?= $s['no_agenda'] ?> &middot; <?= clean($s['tahun']) ?></span>
          <p class="font-medium text-slate-800 text-sm truncate"><?= clean($s['no_surat']) ?></p>
        </div>
        <?php if ($s['jml_disposisi'] > 0): ?>
          <span class="shrink-0 inline-flex items-center justify-center h-6 min-w-6 px-1.5 rounded-full bg-brand-100 text-brand-700 text-xs font-semibold"><?= $s['jml_disposisi'] ?></span>
        <?php endif; ?>
      </div>
      <p class="text-xs text-slate-500 mb-1"><i class="fa-regular fa-building w-4"></i> <?= clean($s['asal_surat']) ?></p>
      <p class="text-sm text-slate-700 mb-2 line-clamp-2"><?= clean($s['isi']) ?></p>
      <p class="text-xs text-slate-400 mb-1"><i class="fa-regular fa-calendar w-4"></i> Tanggal surat <?= tanggalIndo($s['tgl_surat']) ?></p>
      <p class="text-xs text-slate-400 mb-3"><i class="fa-regular fa-calendar w-4"></i> Diterima <?= tanggalIndo($s['tgl_diterima']) ?></p>
      <div class="flex flex-wrap gap-1.5">
        <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline flex-1"><i class="fa-regular fa-eye"></i> Detail</a>
        <a href="<?= BASE_URL ?>/surat_masuk/edit.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-pen-to-square"></i></a>
        <a href="<?= BASE_URL ?>/disposisi/tambah.php?id_surat=<?= $s['id_surat'] ?>" class="btn btn-sm btn-secondary"><i class="fa-solid fa-file-signature"></i></a>
        <a href="<?= BASE_URL ?>/disposisi/cetak_kosong.php?id_surat=<?= $s['id_surat'] ?>" target="_blank" class="btn btn-sm btn-outline"><i class="fa-solid fa-print"></i></a>
        <form method="POST" action="<?= BASE_URL ?>/surat_masuk/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this)">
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

  <?= renderPaginationBar($pg, $totalRows, [
      'no_agenda' => $noAgenda,
      'no_surat' => $noSurat,
      'asal_surat' => $asalSurat,
      'perihal' => $perihal,
      'tgl_diterima' => $tglDiterima,
      'tahun' => $tahun,
  ]) ?>
</div>

<?php if ($riwayatSkip): ?>
<div class="card p-5 mt-5">
  <h3 class="font-semibold text-slate-800 mb-3 text-sm"><i class="fa-regular fa-clock text-slate-400"></i> Riwayat Lewati Nomor Terakhir</h3>
  <div class="overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead><tr class="text-left">
        <th class="py-2.5 px-3 rounded-l-lg">Agenda</th>
        <th class="py-2.5 px-3">Tahun</th>
        <th class="py-2.5 px-3">Tanggal</th>
        <th class="py-2.5 px-3">Pengguna</th>
        <th class="py-2.5 px-3">Keterangan</th>
        <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
      </tr></thead>
      <tbody class="divide-y divide-slate-100">
    <?php foreach ($riwayatSkip as $r): ?>
      <tr>
        <td class="py-2.5 px-3 font-medium text-slate-700">#<?= $r['no_agenda'] ?></td>
        <td class="py-2.5 px-3"><?= clean($r['tahun']) ?></td>
        <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($r['tgl_diterima']) ?></td>
        <td class="py-2.5 px-3"><?= clean($r['nama_user'] ?? '-') ?></td>
        <td class="py-2.5 px-3"><?= clean($r['keterangan']) ?></td>
        <td class="py-2.5 px-3"><div class="flex justify-end gap-1.5">
          <a href="<?= BASE_URL ?>/surat_masuk/edit.php?id=<?= $r['id_surat'] ?>" class="btn btn-sm btn-outline" title="Isi surat sungguhan untuk nomor ini"><i class="fa-solid fa-pen"></i> Isi</a>
          <form method="POST" action="<?= BASE_URL ?>/surat_masuk/hapus.php" class="form-hapus" onsubmit="return confirmDelete(this, 'Nomor yang sebelumnya dilewati akan bisa dipakai lagi oleh surat berikutnya.')">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $r['id_surat'] ?>">
            <button type="submit" class="btn btn-sm btn-danger" title="Hapus riwayat ini"><i class="fa-regular fa-trash-can"></i></button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
      </tbody>
    </table>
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
    <form method="POST" action="<?= BASE_URL ?>/surat_masuk/skip_nomor.php" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
        <input type="text" name="tahun" required maxlength="4" value="<?= clean($tahunAktif) ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Diterima</label>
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
  const form = document.getElementById('formPencarianSuratMasuk');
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
})();

function openSkipModal() { document.getElementById('modalSkip').classList.remove('hidden'); }
function closeSkipModal() { document.getElementById('modalSkip').classList.add('hidden'); }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

