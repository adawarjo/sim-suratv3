<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$jenisSurat = [
    'masuk' => [
        'modul' => 'surat_masuk', 'label' => 'Surat Masuk',
        'tabel' => 'tbl_surat_masuk', 'tanggal' => 'tgl_diterima',
    ],
    'keluar' => [
        'modul' => 'surat_keluar', 'label' => 'Surat Keluar',
        'tabel' => 'tbl_surat_keluar', 'tanggal' => 'tgl_catat',
    ],
    'sppd' => [
        'modul' => 'surat_keluar_sp', 'label' => 'Surat Keluar SPPD',
        'tabel' => 'tbl_surat_keluar_sp', 'tanggal' => 'tgl_catat',
    ],
    'sppd_new' => [
        'modul' => 'surat_keluar_sp', 'label' => 'Surat Keluar SPPD (New)',
        'tabel' => 'tbl_surat_keluar_sp_new', 'tanggal' => 'tgl_catat',
    ],
];
$jenisDiizinkan = array_filter($jenisSurat, fn($jenis) => bolehAksesModul($pdo, $_SESSION['user_level'] ?? 'staf', $jenis['modul']));
if (!$jenisDiizinkan) {
    setFlash('error', 'Anda tidak memiliki akses ke modul persuratan.');
    redirect(BASE_URL . '/index.php');
}

$jenis = trim($_GET['jenis'] ?? array_key_first($jenisDiizinkan));
if (!isset($jenisDiizinkan[$jenis])) $jenis = array_key_first($jenisDiizinkan);
$bulanQuery = trim($_GET['bulan'] ?? '');
if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulanQuery, $periodeLama)) {
    $tahunPilihan = $periodeLama[1];
    $bulanPilihan = $periodeLama[2];
} else {
    $tahunPilihan = trim($_GET['tahun'] ?? date('Y'));
    $bulanPilihan = trim($_GET['bulan'] ?? date('m'));
    if (!preg_match('/^\d{4}$/', $tahunPilihan)) $tahunPilihan = date('Y');
    if (!preg_match('/^(0[1-9]|1[0-2])$/', $bulanPilihan)) $bulanPilihan = date('m');
}
$bulanInput = $tahunPilihan . '-' . $bulanPilihan;
$awalBulan = DateTimeImmutable::createFromFormat('!Y-m-d', $bulanInput . '-01') ?: new DateTimeImmutable('first day of this month');
$hariDalamBulan = (int)$awalBulan->format('t');
$offsetAwal = ((int)$awalBulan->format('N')) - 1; // Senin = kolom pertama
$akhirBulan = $awalBulan->modify('last day of this month');
$pilihan = $jenisDiizinkan[$jenis];
$stmt = $pdo->prepare("SELECT {$pilihan['tanggal']} AS tanggal, COUNT(*) AS jumlah_total,
        SUM(CASE WHEN isi = ? THEN 1 ELSE 0 END) AS jumlah_skip
    FROM {$pilihan['tabel']}
    WHERE {$pilihan['tanggal']} BETWEEN ? AND ?
    GROUP BY {$pilihan['tanggal']}");
$stmt->execute([SKIP_MARKER, $awalBulan->format('Y-m-d'), $akhirBulan->format('Y-m-d')]);
$jumlahPerHari = [];
foreach ($stmt->fetchAll() as $baris) {
    $jumlahSkip = (int)$baris['jumlah_skip'];
    $jumlahPerHari[$baris['tanggal']] = ['surat' => (int)$baris['jumlah_total'] - $jumlahSkip, 'skip' => $jumlahSkip];
}
$totalBulan = array_sum(array_column($jumlahPerHari, 'surat'));
$totalSkipBulan = array_sum(array_column($jumlahPerHari, 'skip'));
$namaHariLibur = [];
$tabelHariLiburAda = true;
try {
    $stmtLibur = $pdo->prepare('SELECT tanggal, nama FROM tbl_hari_libur_nasional WHERE tanggal BETWEEN ? AND ?');
    $stmtLibur->execute([$awalBulan->format('Y-m-d'), $akhirBulan->format('Y-m-d')]);
    foreach ($stmtLibur->fetchAll() as $libur) $namaHariLibur[$libur['tanggal']] = $libur['nama'];
} catch (Throwable $e) {
    $tabelHariLiburAda = false;
}
$namaBulan = [1=>'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$hariPekan = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$pageTitle = 'Kalendar Persuratan';
include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5">
  <form method="GET" class="calendar-filter-grid">
    <div>
      <label for="bulan" class="block text-sm font-medium text-slate-700 mb-1.5">Bulan</label>
      <select id="bulan" name="bulan" class="input-modern">
        <?php foreach ($namaBulan as $nomorBulan => $nama): ?>
        <option value="<?= str_pad((string)$nomorBulan, 2, '0', STR_PAD_LEFT) ?>" <?= (int)$bulanPilihan === $nomorBulan ? 'selected' : '' ?>><?= clean($nama) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="tahun" class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
      <select id="tahun" name="tahun" class="input-modern">
        <?php
          $tahunAwalPilihan = min((int)date('Y') - 10, (int)$tahunPilihan);
          $tahunAkhirPilihan = max((int)date('Y') + 1, (int)$tahunPilihan);
          for ($tahunOpsi = $tahunAkhirPilihan; $tahunOpsi >= $tahunAwalPilihan; $tahunOpsi--):
        ?>
        <option value="<?= $tahunOpsi ?>" <?= (int)$tahunPilihan === $tahunOpsi ? 'selected' : '' ?>><?= $tahunOpsi ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div>
      <label for="jenis" class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Surat</label>
      <select id="jenis" name="jenis" class="input-modern">
        <?php foreach ($jenisDiizinkan as $kode => $opsi): ?>
        <option value="<?= clean($kode) ?>" <?= $jenis === $kode ? 'selected' : '' ?>><?= clean($opsi['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-calendar-days"></i> Tampilkan</button>
  </form>
</div>

<div class="card p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div>
    <p class="text-sm font-medium text-slate-700">Hari Libur Nasional <?= clean($awalBulan->format('Y')) ?></p>
    <p class="text-xs text-slate-500 mt-1">Tanggal libur nasional dan hari Minggu ditandai merah.</p>
  </div>
  <form method="POST" action="<?= BASE_URL ?>/kalender/update_hari_libur.php">
    <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
    <input type="hidden" name="tahun" value="<?= clean($awalBulan->format('Y')) ?>">
    <input type="hidden" name="bulan" value="<?= clean($awalBulan->format('m')) ?>">
    <input type="hidden" name="jenis" value="<?= clean($jenis) ?>">
    <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Perbarui Hari Libur Nasional</button>
  </form>
</div>
<?php if (!$tabelHariLiburAda): ?>
<div class="mb-5 rounded-xl bg-amber-50 text-amber-800 ring-1 ring-amber-200 px-4 py-3 text-sm">
  Jalankan migrasi <code>sql/migrations/v1.41.0_hari_libur_nasional.sql</code> terlebih dahulu untuk menyimpan dan menampilkan hari libur.
</div>
<?php endif; ?>

<div class="card p-5">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
      <h2 class="text-lg font-semibold text-slate-800"><?= clean($pilihan['label']) ?> - <?= clean($namaBulan[(int)$awalBulan->format('n')]) ?> <?= clean($awalBulan->format('Y')) ?></h2>
      <p class="text-sm text-slate-500 mt-1">Total <?= number_format($totalBulan, 0, ',', '.') ?> surat - <?= number_format($totalSkipBulan, 0, ',', '.') ?> nomor skip</p>
    </div>
    <div class="flex gap-2">
      <?php foreach ([-1 => 'Bulan sebelumnya', 1 => 'Bulan berikutnya'] as $arah => $judul): ?>
      <?php $bulanNavigasi = $awalBulan->modify(($arah < 0 ? '-1' : '+1') . ' month'); ?>
      <a class="btn btn-sm btn-outline" aria-label="<?= clean($judul) ?>" title="<?= clean($judul) ?>" href="?bulan=<?= $bulanNavigasi->format('m') ?>&amp;tahun=<?= $bulanNavigasi->format('Y') ?>&amp;jenis=<?= clean($jenis) ?>"><i class="fa-solid fa-chevron-<?= $arah < 0 ? 'left' : 'right' ?>"></i></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="calendar-grid">
    <?php foreach ($hariPekan as $hari): ?>
    <div class="calendar-weekday"><?= clean($hari) ?></div>
    <?php endforeach; ?>
    <?php for ($kosong = 0; $kosong < $offsetAwal; $kosong++): ?>
    <div aria-hidden="true" class="calendar-day-cell calendar-empty-day rounded-lg bg-slate-50/70"></div>
    <?php endfor; ?>
    <?php for ($nomorHari = 1; $nomorHari <= $hariDalamBulan; $nomorHari++): ?>
      <?php
        $tanggal = $awalBulan->setDate((int)$awalBulan->format('Y'), (int)$awalBulan->format('n'), $nomorHari);
        $kunciTanggal = $tanggal->format('Y-m-d');
        $rincian = $jumlahPerHari[$kunciTanggal] ?? ['surat' => 0, 'skip' => 0];
        $jumlah = $rincian['surat'] + $rincian['skip'];
        $intensitas = $jumlah === 0 ? 'bg-slate-50 border-slate-100' : ($jumlah < 3 ? 'bg-indigo-50 border-indigo-100' : ($jumlah < 6 ? 'bg-indigo-100 border-indigo-200' : 'bg-indigo-200 border-indigo-300'));
        $isHoliday = isset($namaHariLibur[$kunciTanggal]);
        $hariMerah = $isHoliday || $tanggal->format('N') === '7';
      ?>
      <div class="calendar-day-cell rounded-lg border p-2 sm:p-3 <?= $intensitas ?>">
        <div class="flex items-start justify-between gap-1">
          <span class="calendar-day-number font-semibold <?= $hariMerah ? 'calendar-holiday' : ($jumlah ? 'text-indigo-900' : 'text-slate-600') ?>"><?= $nomorHari ?></span>
        </div>
        <p class="calendar-day-total mt-2 <?= $rincian['surat'] ? 'text-indigo-700' : 'text-slate-400' ?>"><?= number_format($rincian['surat'], 0, ',', '.') ?> surat</p>
        <p class="calendar-day-skip <?= $rincian['skip'] ? 'text-amber-700 font-semibold' : 'text-slate-400' ?>"><?= number_format($rincian['skip'], 0, ',', '.') ?> nomor skip</p>
        <?php if ($isHoliday): ?><p class="calendar-holiday-name" title="<?= clean($namaHariLibur[$kunciTanggal]) ?>"><?= clean($namaHariLibur[$kunciTanggal]) ?></p><?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
  <p class="mt-4 text-xs text-slate-500">Tanggal mengikuti tanggal diterima untuk Surat Masuk, dan tanggal dicatat untuk Surat Keluar serta SPPD. Nomor skip ditampilkan terpisah dari jumlah surat. Sumber hari libur nasional: <a class="text-brand-600 hover:underline" href="https://jdih.menpan.go.id/" target="_blank" rel="noopener">SKB 3 Menteri</a>.</p>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


