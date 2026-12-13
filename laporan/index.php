<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'laporan');
$pageTitle = 'Laporan';

$jenisList = ['surat_masuk', 'surat_keluar', 'surat_keluar_sp', 'disposisi', 'surat_masuk_disposisi'];
$jenis = in_array($_GET['jenis'] ?? '', $jenisList) ? $_GET['jenis'] : 'surat_masuk';
$tahun = preg_match('/^\d{4}$/', $_GET['tahun'] ?? '') ? $_GET['tahun'] : date('Y');
$bulan = in_array((string)($_GET['bulan'] ?? ''), array_map('strval', range(1, 12))) ? (int)$_GET['bulan'] : 0;

$namaBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

$data = ambilDataLaporan($pdo, $jenis, $tahun, $bulan);

// Daftar tahun yang tersedia (gabungan dari semua tabel surat) untuk dropdown
$tahunList = $pdo->query("
    SELECT tahun FROM tbl_surat_masuk
    UNION SELECT tahun FROM tbl_surat_keluar
    UNION SELECT tahun FROM tbl_surat_keluar_sp
    UNION SELECT tahun FROM tbl_disposisi
    ORDER BY tahun DESC
")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($tahun, $tahunList)) array_unshift($tahunList, $tahun);

$exportUrl = BASE_URL . '/laporan/export_pdf.php?' . http_build_query(['jenis' => $jenis, 'tahun' => $tahun, 'bulan' => $bulan]);

include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5">
  <form method="GET" class="space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">Jenis Laporan</label>
        <select name="jenis" class="input-modern">
          <option value="surat_masuk" <?= $jenis==='surat_masuk'?'selected':'' ?>>Surat Masuk</option>
          <option value="surat_keluar" <?= $jenis==='surat_keluar'?'selected':'' ?>>Surat Keluar</option>
          <option value="surat_keluar_sp" <?= $jenis==='surat_keluar_sp'?'selected':'' ?>>Surat Keluar SPPD</option>
          <option value="disposisi" <?= $jenis==='disposisi'?'selected':'' ?>>Disposisi</option>
          <option value="surat_masuk_disposisi" <?= $jenis==='surat_masuk_disposisi'?'selected':'' ?>>Surat Masuk &amp; Isi Disposisi</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">Tahun</label>
        <select name="tahun" class="input-modern">
          <?php foreach ($tahunList as $t): ?>
            <option value="<?= clean($t) ?>" <?= $tahun===$t?'selected':'' ?>><?= clean($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">Bulan</label>
        <select name="bulan" class="input-modern">
          <option value="0">Semua Bulan</option>
          <?php for ($b=1; $b<=12; $b++): ?>
            <option value="<?= $b ?>" <?= $bulan===$b?'selected':'' ?>><?= $namaBulan[$b] ?></option>
          <?php endfor; ?>
        </select>
      </div>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="submit" class="btn btn-secondary flex-1 sm:flex-none min-w-[140px]"><i class="fa-solid fa-magnifying-glass"></i> Tampilkan</button>
      <a href="<?= $exportUrl ?>" class="btn btn-primary flex-1 sm:flex-none min-w-[140px]" target="_blank"><i class="fa-solid fa-file-pdf"></i> Export PDF</a>
    </div>
  </form>
</div>

<div class="card p-5">
  <div class="flex items-center justify-between mb-4">
    <h3 class="font-semibold text-slate-800">
      Laporan <?= clean(labelJenisLaporan($jenis)) ?> &mdash;
      <?= $bulan ? clean($namaBulan[$bulan]) . ' ' : '' ?><?= clean($tahun) ?>
    </h3>
    <span class="text-xs text-slate-400"><?= count($data) ?> data</span>
  </div>

  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-sm table-modern">
      <thead>
        <tr class="text-left">
          <th class="py-2.5 px-3 rounded-l-lg w-12">No</th>
          <th class="py-2.5 px-3">Agenda</th>
          <th class="py-2.5 px-3">No. Surat</th>
          <th class="py-2.5 px-3"><?= $jenis === 'surat_masuk' || $jenis === 'surat_masuk_disposisi' ? 'Asal Surat' : ($jenis === 'disposisi' ? 'Ditujukan Kepada' : 'Tujuan') ?></th>
          <th class="py-2.5 px-3">Perihal <?= $jenis === 'disposisi' ? '/ Isi Disposisi' : '' ?></th>
          <th class="py-2.5 px-3">Tanggal</th>
          <?php if ($jenis === 'surat_masuk_disposisi'): ?>
            <th class="py-2.5 px-3">Isi Disposisi</th>
            <th class="py-2.5 px-3 rounded-r-lg">Sifat / Status</th>
          <?php elseif ($jenis === 'disposisi'): ?>
            <th class="py-2.5 px-3 rounded-r-lg">Sifat / Status</th>
          <?php else: ?>
            <th class="py-2.5 px-3 rounded-r-lg">Kode</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($data as $i => $r): ?>
        <tr>
          <td class="py-2 px-3 text-slate-400"><?= $i + 1 ?></td>
          <td class="py-2 px-3 text-slate-500 whitespace-nowrap">#<?= clean($r['no_agenda'] ?? '-') ?></td>
          <td class="py-2 px-3 font-medium text-slate-700"><?= clean($r['no_surat'] ?? '-') ?></td>
          <td class="py-2 px-3"><?= clean($r['pihak'] ?? '-') ?></td>
          <td class="py-2 px-3 max-w-sm truncate" title="<?= clean($r['perihal']) ?>"><?= clean($r['perihal']) ?></td>
          <td class="py-2 px-3 whitespace-nowrap"><?= tanggalIndo($r['tanggal']) ?></td>
          <?php if ($jenis === 'surat_masuk_disposisi'): ?>
            <td class="py-2 px-3 max-w-sm truncate" title="<?= clean($r['isi_disposisi']) ?>">
              <span class="text-xs text-slate-400">Kpd <?= clean($r['disposisi_tujuan'] ?: '-') ?>:</span> <?= clean($r['isi_disposisi']) ?>
            </td>
            <td class="py-2 px-3"><?= sifatBadge($r['sifat']) ?> <?= statusDisposisiBadge($r['status'], $r['tanggal']) ?></td>
          <?php elseif ($jenis === 'disposisi'): ?>
            <td class="py-2 px-3"><?= sifatBadge($r['sifat']) ?> <?= statusDisposisiBadge($r['status'], $r['tanggal']) ?></td>
          <?php else: ?>
            <td class="py-2 px-3"><?= clean($r['kode'] ?: '-') ?></td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
        <tr><td colspan="8" class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Tidak ada data untuk periode ini.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Tampilan kartu (mobile) -->
  <div class="md:hidden space-y-3">
    <?php foreach ($data as $i => $r): ?>
    <div class="rounded-xl border border-slate-100 p-4">
      <div class="flex items-center justify-between mb-1">
        <span class="text-xs font-semibold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full">#<?= $i+1 ?> &middot; Agenda <?= clean($r['no_agenda'] ?? '-') ?></span>
        <span class="text-xs text-slate-400"><?= tanggalIndo($r['tanggal']) ?></span>
      </div>
      <p class="font-medium text-slate-800 text-sm"><?= clean($r['no_surat'] ?? '-') ?></p>
      <p class="text-xs text-slate-500 mb-1"><?= clean($r['pihak'] ?? '-') ?></p>
      <p class="text-sm text-slate-700 line-clamp-2"><?= clean($r['perihal']) ?></p>
      <?php if ($jenis === 'surat_masuk_disposisi'): ?>
        <div class="mt-2 pt-2 border-t border-slate-100">
          <p class="text-xs text-slate-400">Disposisi kepada <span class="font-medium text-slate-600"><?= clean($r['disposisi_tujuan'] ?: '-') ?></span>:</p>
          <p class="text-sm text-slate-700 line-clamp-2"><?= clean($r['isi_disposisi']) ?></p>
          <div class="mt-1.5 flex gap-1.5"><?= sifatBadge($r['sifat']) ?> <?= statusDisposisiBadge($r['status'], $r['tanggal']) ?></div>
        </div>
      <?php elseif ($jenis === 'disposisi'): ?>
        <div class="mt-2 flex gap-1.5"><?= sifatBadge($r['sifat']) ?> <?= statusDisposisiBadge($r['status'], $r['tanggal']) ?></div>
      <?php elseif ($r['kode']): ?>
        <p class="text-xs text-slate-400 mt-1">Kode: <?= clean($r['kode']) ?></p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (!$data): ?>
    <div class="py-10 text-center text-slate-400"><i class="fa-regular fa-folder-open text-2xl block mb-2"></i>Tidak ada data untuk periode ini.</div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

