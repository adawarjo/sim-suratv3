<?php
require_once __DIR__ . '/config/config.php';
requireLogin();
$pageTitle = 'Dashboard';

$tahunAktif = date('Y');
$skipFilter = whereBukanSkipMarker();

$totalMasuk = $pdo->query("SELECT COUNT(*) c FROM tbl_surat_masuk WHERE $skipFilter")->fetch()['c'];
$totalKeluar = $pdo->query("SELECT COUNT(*) c FROM tbl_surat_keluar WHERE $skipFilter")->fetch()['c'];
$totalDisposisi = $pdo->query("SELECT COUNT(*) c FROM tbl_disposisi")->fetch()['c'];
$disposisiTerlambat = $pdo->query("SELECT COUNT(*) c FROM tbl_disposisi WHERE status='Proses' AND batas_waktu < CURDATE()")->fetch()['c'];
$disposisiProses = $pdo->query("SELECT COUNT(*) c FROM tbl_disposisi WHERE status='Proses'")->fetch()['c'];

// Surat masuk yang belum memiliki disposisi sama sekali PADA TAHUN BERJALAN
$belumDisposisiFrom = "FROM tbl_surat_masuk sm
    LEFT JOIN tbl_disposisi d ON d.id_surat = sm.id_surat
    WHERE sm.$skipFilter AND d.id_disposisi IS NULL AND sm.tahun = ?";
$stmtBelumCount = $pdo->prepare("SELECT COUNT(*) c $belumDisposisiFrom");
$stmtBelumCount->execute([$tahunAktif]);
$totalBelumDisposisi = $stmtBelumCount->fetch()['c'];

$stmtBelumList = $pdo->prepare("SELECT sm.* $belumDisposisiFrom ORDER BY sm.tgl_diterima DESC, sm.id_surat DESC LIMIT 6");
$stmtBelumList->execute([$tahunAktif]);
$suratBelumDisposisi = $stmtBelumList->fetchAll();

// Grafik surat per bulan (tahun aktif)
$stmtGrafik = $pdo->prepare("SELECT MONTH(tgl_diterima) bln, COUNT(*) jml FROM tbl_surat_masuk WHERE tahun = ? AND $skipFilter GROUP BY bln");
$stmtGrafik->execute([$tahunAktif]);
$dataMasukBulanan = array_fill(1, 12, 0);
foreach ($stmtGrafik->fetchAll() as $r) $dataMasukBulanan[(int)$r['bln']] = (int)$r['jml'];

$stmtGrafikK = $pdo->prepare("SELECT MONTH(tgl_catat) bln, COUNT(*) jml FROM tbl_surat_keluar WHERE tahun = ? AND $skipFilter GROUP BY bln");
$stmtGrafikK->execute([$tahunAktif]);
$dataKeluarBulanan = array_fill(1, 12, 0);
foreach ($stmtGrafikK->fetchAll() as $r) $dataKeluarBulanan[(int)$r['bln']] = (int)$r['jml'];

// Surat masuk terbaru
$suratTerbaru = $pdo->query("SELECT * FROM tbl_surat_masuk WHERE $skipFilter ORDER BY tgl_diterima DESC, id_surat DESC LIMIT 6")->fetchAll();

// Disposisi mendekati/terlewat deadline
$disposisiUrgent = $pdo->query("
    SELECT d.*, sm.no_surat, sm.asal_surat
    FROM tbl_disposisi d
    LEFT JOIN tbl_surat_masuk sm ON sm.id_surat = d.id_surat
    WHERE d.status = 'Proses'
    ORDER BY d.batas_waktu ASC
    LIMIT 6
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Kartu Statistik -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
  <div class="card p-5 flex items-center gap-4">
    <div class="h-12 w-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-inbox"></i></div>
    <div>
      <p class="text-2xl font-bold text-slate-800"><?= number_format($totalMasuk,0,',','.') ?></p>
      <p class="text-xs text-slate-500">Total Surat Masuk</p>
    </div>
  </div>
  <div class="card p-5 flex items-center gap-4">
    <div class="h-12 w-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-xl"><i class="fa-solid fa-paper-plane"></i></div>
    <div>
      <p class="text-2xl font-bold text-slate-800"><?= number_format($totalKeluar,0,',','.') ?></p>
      <p class="text-xs text-slate-500">Total Surat Keluar</p>
    </div>
  </div>
  <a href="#surat-belum-disposisi" class="card p-5 flex items-center gap-4 hover:ring-2 hover:ring-orange-200 transition">
    <div class="h-12 w-12 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl"><i class="fa-solid fa-clipboard-question"></i></div>
    <div>
      <p class="text-2xl font-bold text-slate-800"><?= number_format($totalBelumDisposisi,0,',','.') ?></p>
      <p class="text-xs text-slate-500">Belum Didisposisi (<?= $tahunAktif ?>)</p>
    </div>
  </a>
  <div class="card p-5 flex items-center gap-4">
    <div class="h-12 w-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl"><i class="fa-solid fa-file-signature"></i></div>
    <div>
      <p class="text-2xl font-bold text-slate-800"><?= number_format($disposisiProses,0,',','.') ?></p>
      <p class="text-xs text-slate-500">Disposisi Dalam Proses</p>
    </div>
  </div>
  <div class="card p-5 flex items-center gap-4">
    <div class="h-12 w-12 rounded-xl bg-red-100 text-red-600 flex items-center justify-center text-xl"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <div>
      <p class="text-2xl font-bold text-slate-800"><?= number_format($disposisiTerlambat,0,',','.') ?></p>
      <p class="text-xs text-slate-500">Disposisi Terlambat</p>
    </div>
  </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
  <!-- Grafik -->
  <div class="card p-5 xl:col-span-2">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-semibold text-slate-800">Statistik Surat Tahun <?= $tahunAktif ?></h3>
    </div>
    <canvas id="chartSurat" height="130"></canvas>
  </div>

  <!-- Disposisi urgent -->
  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-semibold text-slate-800">Disposisi Perlu Perhatian</h3>
      <a href="<?= BASE_URL ?>/disposisi/index.php" class="text-xs text-brand-600 hover:underline">Lihat semua</a>
    </div>
    <div class="space-y-3 max-h-[300px] overflow-y-auto pr-1">
      <?php if (!$disposisiUrgent): ?>
        <p class="text-sm text-slate-400 text-center py-6">Tidak ada disposisi dalam proses.</p>
      <?php endif; ?>
      <?php foreach ($disposisiUrgent as $d): ?>
        <a href="<?= BASE_URL ?>/disposisi/cetak.php?id=<?= $d['id_disposisi'] ?>" class="block rounded-xl border border-slate-100 hover:border-brand-200 hover:bg-brand-50/40 p-3 transition">
          <div class="flex items-center justify-between mb-1">
            <span class="text-sm font-medium text-slate-800 truncate"><?= clean($d['tujuan']) ?></span>
            <?= statusDisposisiBadge($d['status'], $d['batas_waktu']) ?>
          </div>
          <p class="text-xs text-slate-500 truncate"><?= clean($d['asal_surat'] ?? '-') ?> &middot; <?= clean($d['no_surat'] ?? '-') ?></p>
          <p class="text-[11px] text-slate-400 mt-1"><i class="fa-regular fa-clock"></i> Batas: <?= tanggalIndo($d['batas_waktu']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Surat masuk belum didisposisi -->
<div id="surat-belum-disposisi" class="card p-5 mt-5 scroll-mt-20">
  <div class="flex items-center justify-between mb-4">
    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
      Surat Masuk Belum Didisposisi (Tahun <?= $tahunAktif ?>)
      <?php if ($totalBelumDisposisi > 0): ?>
        <span class="inline-flex items-center justify-center h-5 min-w-5 px-1.5 rounded-full bg-orange-100 text-orange-700 text-xs font-semibold"><?= $totalBelumDisposisi ?></span>
      <?php endif; ?>
    </h3>
    <a href="<?= BASE_URL ?>/surat_masuk/index.php" class="text-xs text-brand-600 hover:underline">Lihat semua surat masuk</a>
  </div>
  <?php if (!$suratBelumDisposisi): ?>
    <p class="text-sm text-slate-400 text-center py-6"><i class="fa-solid fa-circle-check text-emerald-400 text-lg block mb-1"></i>Semua surat masuk tahun <?= $tahunAktif ?> sudah didisposisi.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm table-modern">
        <thead>
          <tr class="text-left">
            <th class="py-2 px-3 rounded-l-lg">No. Surat</th>
            <th class="py-2 px-3">Asal Surat</th>
            <th class="py-2 px-3">Perihal</th>
            <th class="py-2 px-3">Tgl Diterima</th>
            <th class="py-2 px-3 rounded-r-lg text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($suratBelumDisposisi as $s): ?>
          <tr>
            <td class="py-2.5 px-3 font-medium text-slate-700"><?= clean($s['no_surat']) ?></td>
            <td class="py-2.5 px-3"><?= clean($s['asal_surat']) ?></td>
            <td class="py-2.5 px-3 max-w-xs truncate" title="<?= clean($s['isi']) ?>"><?= clean($s['isi']) ?></td>
            <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($s['tgl_diterima']) ?></td>
            <td class="py-2.5 px-3 text-right">
              <div class="flex justify-end gap-1.5">
                <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline" title="Detail"><i class="fa-regular fa-eye"></i></a>
                <a href="<?= BASE_URL ?>/disposisi/tambah.php?id_surat=<?= $s['id_surat'] ?>" class="btn btn-sm btn-primary" title="Buat Disposisi"><i class="fa-solid fa-file-signature"></i> Disposisikan</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalBelumDisposisi > count($suratBelumDisposisi)): ?>
      <p class="text-xs text-slate-400 text-center mt-3">Menampilkan 6 terbaru dari <?= number_format($totalBelumDisposisi,0,',','.') ?> surat yang belum didisposisi.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- Surat masuk terbaru -->
<div class="card p-5 mt-5">
  <div class="flex items-center justify-between mb-4">
    <h3 class="font-semibold text-slate-800">Surat Masuk Terbaru</h3>
    <a href="<?= BASE_URL ?>/surat_masuk/index.php" class="text-xs text-brand-600 hover:underline">Lihat semua</a>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2 px-3 rounded-l-lg">No. Surat</th>
          <th class="py-2 px-3">Asal Surat</th>
          <th class="py-2 px-3">Perihal</th>
          <th class="py-2 px-3">Tgl Diterima</th>
          <th class="py-2 px-3 rounded-r-lg text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($suratTerbaru as $s): ?>
        <tr>
          <td class="py-2.5 px-3 font-medium text-slate-700"><?= clean($s['no_surat']) ?></td>
          <td class="py-2.5 px-3"><?= clean($s['asal_surat']) ?></td>
          <td class="py-2.5 px-3 max-w-xs truncate" title="<?= clean($s['isi']) ?>"><?= clean($s['isi']) ?></td>
          <td class="py-2.5 px-3 whitespace-nowrap"><?= tanggalIndo($s['tgl_diterima']) ?></td>
          <td class="py-2.5 px-3 text-right">
            <a href="<?= BASE_URL ?>/surat_masuk/detail.php?id=<?= $s['id_surat'] ?>" class="btn btn-sm btn-outline"><i class="fa-regular fa-eye"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$suratTerbaru): ?>
        <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada data surat masuk.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Chart.js di-host LOKAL (bukan CDN eksternal) agar tetap berfungsi di
     jaringan intranet/pemerintah yang memblokir CDN publik seperti cdnjs.cloudflare.com -->
<script src="<?= assetUrl('/assets/vendor/chart.umd.min.js') ?>"></script>
<script>
const ctx = document.getElementById('chartSurat');
const brandColor = getComputedStyle(document.documentElement).getPropertyValue('--brand-600').trim() || '#4f46e5';
function hexToRgba(hex, alpha) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16), g = parseInt(h.substring(2, 4), 16), b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r},${g},${b},${alpha})`;
}
new Chart(ctx, {
  type: 'line',
  data: {
    labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
    datasets: [
      {
        label: 'Surat Masuk',
        data: <?= json_encode(array_values($dataMasukBulanan)) ?>,
        borderColor: brandColor, backgroundColor: hexToRgba(brandColor, .12),
        tension: .35, fill: true, pointRadius: 3
      },
      {
        label: 'Surat Keluar',
        data: <?= json_encode(array_values($dataKeluarBulanan)) ?>,
        borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,.12)',
        tension: .35, fill: true, pointRadius: 3
      }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'bottom' } },
    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

