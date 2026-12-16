<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$role = $_SESSION['user_level'] ?? 'staf';
$bolehKalender = bolehAksesModul($pdo, $role, 'surat_masuk')
    || bolehAksesModul($pdo, $role, 'surat_keluar')
    || bolehAksesModul($pdo, $role, 'surat_keluar_sp');
if (!$bolehKalender) {
    setFlash('error', 'Anda tidak memiliki akses ke Kalendar Agenda.');
    redirect(BASE_URL . '/index.php');
}

$tahun = trim($_GET['tahun'] ?? date('Y'));
$bulan = trim($_GET['bulan'] ?? date('m'));
if (!preg_match('/^\d{4}$/', $tahun)) $tahun = date('Y');
if (!preg_match('/^(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('m');
$awalBulan = DateTimeImmutable::createFromFormat('!Y-m-d', $tahun . '-' . $bulan . '-01')
    ?: new DateTimeImmutable('first day of this month');
$akhirBulan = $awalBulan->modify('last day of this month');
$jumlahHari = (int)$awalBulan->format('t');
$offsetAwal = (int)$awalBulan->format('N') - 1;
$namaBulan = [1=>'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$hariPekan = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$hariLibur = [];
$agendaPerTanggal = [];
$tabelHariLiburAda = true;
$tabelAgendaAda = true;
try {
    $stmt = $pdo->prepare('SELECT tanggal, nama FROM tbl_hari_libur_nasional WHERE tanggal BETWEEN ? AND ?');
    $stmt->execute([$awalBulan->format('Y-m-d'), $akhirBulan->format('Y-m-d')]);
    foreach ($stmt->fetchAll() as $baris) $hariLibur[$baris['tanggal']] = $baris['nama'];
} catch (Throwable $e) {
    $tabelHariLiburAda = false;
}
try {
    $stmt = $pdo->prepare('SELECT tanggal, keterangan, perihal FROM tbl_agenda_surat_masuk WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal, id_agenda');
    $stmt->execute([$awalBulan->format('Y-m-d'), $akhirBulan->format('Y-m-d')]);
    foreach ($stmt->fetchAll() as $baris) $agendaPerTanggal[$baris['tanggal']][] = $baris;
} catch (Throwable $e) {
    $tabelAgendaAda = false;
}
$pageTitle = 'Kalendar Agenda';
include __DIR__ . '/../includes/header.php';
?>

<div class="card p-5 mb-5">
  <form method="GET" class="calendar-filter-grid">
    <div>
      <label for="bulan" class="block text-sm font-medium text-slate-700 mb-1.5">Bulan</label>
      <select id="bulan" name="bulan" class="input-modern">
        <?php foreach ($namaBulan as $nomor => $nama): ?>
        <option value="<?= str_pad((string)$nomor, 2, '0', STR_PAD_LEFT) ?>" <?= (int)$bulan === $nomor ? 'selected' : '' ?>><?= clean($nama) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="tahun" class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
      <select id="tahun" name="tahun" class="input-modern">
        <?php
          $tahunAwal = min((int)date('Y') - 10, (int)$tahun);
          $tahunAkhir = max((int)date('Y') + 1, (int)$tahun);
          for ($opsiTahun = $tahunAkhir; $opsiTahun >= $tahunAwal; $opsiTahun--):
        ?>
        <option value="<?= $opsiTahun ?>" <?= (int)$tahun === $opsiTahun ? 'selected' : '' ?>><?= $opsiTahun ?></option>
        <?php endfor; ?>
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
    <input type="hidden" name="halaman" value="agenda">
    <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Perbarui Hari Libur Nasional</button>
  </form>
</div>
<?php if (!$tabelHariLiburAda): ?>
<div class="mb-5 rounded-xl bg-amber-50 text-amber-800 ring-1 ring-amber-200 px-4 py-3 text-sm">
  Jalankan migrasi <code>sql/migrations/v1.41.0_hari_libur_nasional.sql</code> terlebih dahulu untuk menyimpan dan menampilkan hari libur.
</div>
<?php endif; ?>
<?php if (!$tabelAgendaAda): ?>
<div class="mb-5 rounded-xl bg-amber-50 text-amber-800 ring-1 ring-amber-200 px-4 py-3 text-sm">
  Jalankan migrasi <code>sql/migrations/v1.42.0_agenda_surat_masuk.sql</code> terlebih dahulu untuk menyimpan dan menampilkan agenda surat masuk.
</div>
<?php endif; ?>

<div class="card p-5">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h2 class="text-lg font-semibold text-slate-800">Agenda - <?= clean($namaBulan[(int)$awalBulan->format('n')]) ?> <?= clean($awalBulan->format('Y')) ?></h2>
    <div class="flex gap-2">
      <?php foreach ([-1 => 'Bulan sebelumnya', 1 => 'Bulan berikutnya'] as $arah => $judul): ?>
      <?php $navigasi = $awalBulan->modify(($arah < 0 ? '-1' : '+1') . ' month'); ?>
      <a class="btn btn-sm btn-outline" aria-label="<?= clean($judul) ?>" title="<?= clean($judul) ?>" href="?bulan=<?= $navigasi->format('m') ?>&amp;tahun=<?= $navigasi->format('Y') ?>"><i class="fa-solid fa-chevron-<?= $arah < 0 ? 'left' : 'right' ?>"></i></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="calendar-grid">
    <?php foreach ($hariPekan as $hari): ?><div class="calendar-weekday"><?= clean($hari) ?></div><?php endforeach; ?>
    <?php for ($kosong = 0; $kosong < $offsetAwal; $kosong++): ?><div aria-hidden="true" class="calendar-day-cell calendar-empty-day rounded-lg bg-slate-50/70"></div><?php endfor; ?>
    <?php for ($nomorHari = 1; $nomorHari <= $jumlahHari; $nomorHari++): ?>
      <?php
        $tanggal = $awalBulan->setDate((int)$awalBulan->format('Y'), (int)$awalBulan->format('n'), $nomorHari);
        $kunci = $tanggal->format('Y-m-d');
        $isHoliday = isset($hariLibur[$kunci]);
        $adaAgenda = !empty($agendaPerTanggal[$kunci]);
        $hariMerah = $isHoliday || $tanggal->format('N') === '7';
      ?>
      <div class="calendar-day-cell rounded-lg border p-2 sm:p-3 <?= $hariMerah ? 'bg-rose-50 border-rose-100' : ($adaAgenda ? 'bg-indigo-50 border-indigo-100' : 'bg-slate-50 border-slate-100') ?>">
        <span class="calendar-day-number font-semibold <?= $hariMerah ? 'calendar-holiday' : ($adaAgenda ? 'text-indigo-700' : 'text-slate-600') ?>"><?= $nomorHari ?></span>
        <?php if ($isHoliday): ?><p class="calendar-holiday-name" title="<?= clean($hariLibur[$kunci]) ?>"><?= clean($hariLibur[$kunci]) ?></p><?php endif; ?>
        <?php foreach ($agendaPerTanggal[$kunci] ?? [] as $nomorUrut => $itemAgenda): ?>
        <?php $tooltipAgenda = $itemAgenda['perihal'] ?: 'Perihal tidak tersedia'; ?>
        <p class="mt-1 text-xs font-medium text-indigo-700 break-words" title="<?= clean($tooltipAgenda) ?>"><span class="font-bold"><?= $nomorUrut + 1 ?>.</span> <i class="fa-solid fa-calendar-check mr-1"></i><?= clean($itemAgenda['keterangan'] !== '' ? $itemAgenda['keterangan'] : 'Agenda surat masuk') ?></p>
        <?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
  <p class="mt-4 text-xs text-slate-500">Hari libur nasional diperbarui dari sumber data kalender nasional. Hari Minggu ditandai merah.</p>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

