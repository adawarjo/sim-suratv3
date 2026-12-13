<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'riwayat_versi');
$pageTitle = 'Riwayat Versi';

$changelogPath = __DIR__ . '/../CHANGELOG.md';
$changelogHtml = '';
$changelogAda = file_exists($changelogPath);
$perPage = 5;
$page = max(1, (int)($_GET['page'] ?? 1));
$pg = paginate(0, $perPage, $page);
$totalRiwayat = 0;
if ($changelogAda) {
    $markdown = file_get_contents($changelogPath);
    $bagian = preg_split('/(?=^## \[[^\]]+\]\s*-)/m', $markdown);
    $riwayat = array_values(array_filter($bagian, static function ($item) {
        return preg_match('/^## \[[^\]]+\]\s*-/m', ltrim($item)) === 1;
    }));
    $totalRiwayat = count($riwayat);
    $pg = paginate($totalRiwayat, $perPage, $page);
    $riwayatHalaman = array_slice($riwayat, $pg['offset'], $perPage);
    $changelogHtml = renderChangelogHtml(implode("\n", $riwayatHalaman));
}

$versiSaatIni = trim(@file_get_contents(__DIR__ . '/../VERSION')) ?: '-';

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
  <div class="card p-6 mb-4">
    <div class="flex items-center gap-3">
      <div class="h-12 w-12 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center">
        <i class="fa-solid fa-code-branch text-xl"></i>
      </div>
      <div>
        <h3 class="font-semibold text-slate-800">Riwayat Versi SIM-Surat</h3>
        <p class="text-sm text-slate-500">Versi aplikasi yang terpasang saat ini: <span class="font-semibold text-brand-600">v<?= clean($versiSaatIni) ?></span></p>
      </div>
    </div>
  </div>

  <?php if (!$changelogAda): ?>
  <div class="card p-6 text-center text-slate-400">
    <i class="fa-regular fa-file-lines text-2xl block mb-2"></i>
    File CHANGELOG.md tidak ditemukan di server.
  </div>
  <?php else: ?>
  <p class="text-sm text-slate-500 mb-4">Menampilkan <?= $totalRiwayat ? $pg['offset'] + 1 : 0 ?>–<?= min($pg['offset'] + $perPage, $totalRiwayat) ?> dari <?= number_format($totalRiwayat, 0, ',', '.') ?> riwayat versi.</p>
  <?= $changelogHtml ?>
  <?= renderPaginationBar($pg, $totalRiwayat) ?>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

