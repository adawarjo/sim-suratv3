<?php
// $pageTitle harus di-set sebelum include file ini
$pageTitle = $pageTitle ?? 'Dashboard';
$user = currentUser();
$flash = getFlash();
$currentTheme = getUserTheme($pdo, $user['id_user']);
$changelogLogin = [];
if (!empty($_SESSION['tampilkan_changelog_login'])) {
    unset($_SESSION['tampilkan_changelog_login']);
    $barisChangelog = @file(__DIR__ . '/../CHANGELOG.md', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $entriAktif = null;
    foreach ($barisChangelog as $baris) {
        if (preg_match('/^##\s+\[(.+?)\]\s+-\s+(.+)$/', trim($baris), $cocok)) {
            if ($entriAktif !== null) $changelogLogin[] = $entriAktif;
            if (count($changelogLogin) >= 4) break;
            $entriAktif = ['versi' => $cocok[1], 'judul' => $cocok[2], 'perubahan' => []];
        } elseif ($entriAktif !== null && preg_match('/^-\s+(.+)$/', trim($baris), $cocok)) {
            $teks = trim(strip_tags(preg_replace('/\*\*(.*?)\*\*|`(.*?)`/', '$1$2', $cocok[1])));
            if ($teks !== '') $entriAktif['perubahan'][] = $teks;
        }
    }
    if ($entriAktif !== null && count($changelogLogin) < 4) $changelogLogin[] = $entriAktif;
    foreach ($changelogLogin as &$entri) $entri['perubahan'] = array_slice($entri['perubahan'], 0, 3);
    unset($entri);
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= clean($currentTheme) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= clean($pageTitle) ?> â€” <?= APP_NAME ?></title>

<!-- PWA -->
<link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
<meta name="theme-color" content="#4f46e5">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/icons/icon-192.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="SIM-Surat">
<link rel="icon" href="<?= BASE_URL ?>/assets/icons/icon-192.png">

<!-- Fonts & Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<!-- Tailwind CSS: build production lokal (bukan Play CDN), warna brand
     memakai CSS variable agar tetap ikut berubah sesuai tema yang dipilih user -->
<link rel="stylesheet" href="<?= assetUrl('/assets/css/tailwind.min.css') ?>">

<!-- SweetAlert2 untuk konfirmasi & toast (di-host LOKAL, bukan CDN eksternal,
     agar tetap berfungsi di jaringan intranet/pemerintah yang memblokir CDN publik) -->
<script src="<?= assetUrl('/assets/vendor/sweetalert2.all.min.js') ?>"></script>
<?php if ($changelogLogin): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Swal === 'undefined') return;
  const updateHtml = <?= json_encode(implode('', array_map(function ($entri) {
      $butir = $entri['perubahan']
          ? '<ul class="text-left text-xs list-disc pl-5 mt-1.5 space-y-1">' . implode('', array_map(fn($teks) => '<li>' . clean($teks) . '</li>', $entri['perubahan'])) . '</ul>'
          : '<p class="text-left text-sm text-slate-500 mt-2">Lihat changelog untuk rincian perubahan.</p>';
      return '<section class="text-left border-b border-slate-100 pb-2.5 mb-2.5 last:border-0 last:pb-0 last:mb-0"><h3 class="text-sm font-semibold text-slate-800">v' . clean($entri['versi']) . ' - ' . clean($entri['judul']) . '</h3>' . $butir . '</section>';
  }, $changelogLogin)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
  Swal.fire({
    title: 'Pembaruan Terbaru',
    html: '<div class="max-h-[55vh] overflow-y-auto pr-1">' + updateHtml + '</div><p class="mt-4 text-sm"><a class="text-indigo-600 font-medium hover:underline" href="<?= BASE_URL ?>/pengaturan/riwayat_versi.php">Lihat selengkapnya di Riwayat Versi</a></p>',
    confirmButtonText: 'Mengerti',
    confirmButtonColor: '#4f46e5',
    width: 'min(42rem, calc(100% - 2rem))'
  });
});
</script>
<?php endif; ?>

<link rel="stylesheet" href="<?= assetUrl('/assets/css/style.css') ?>">
</head>
<body class="min-h-screen text-slate-800" data-sw-path="<?= BASE_URL ?>/sw.js" data-base-url="<?= BASE_URL ?>" data-csrf="<?= csrfToken() ?>">

<div class="flex min-h-screen">
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="flex-1 flex flex-col min-w-0">
    <!-- Topbar -->
    <header class="sticky top-0 z-30 bg-white/80 backdrop-blur border-b border-slate-200">
      <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3">
        <div class="flex items-center gap-3 min-w-0">
          <button id="sidebarToggle" class="lg:hidden btn-icon btn-outline">
            <i class="fa-solid fa-bars"></i>
          </button>
          <div class="min-w-0">
            <h1 class="text-lg sm:text-xl font-bold text-slate-800 truncate"><?= clean($pageTitle) ?></h1>
            <p class="text-xs text-slate-400 hidden sm:block"><?= tanggalIndo(date('Y-m-d'), true) ?></p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <div class="relative">
            <button id="themeToggleBtn" class="btn-icon btn-outline" title="Ganti Tema Warna">
              <i class="fa-solid fa-palette"></i>
            </button>
            <div id="themePanel" class="hidden absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-lg ring-1 ring-slate-200 p-4 z-40">
              <p class="text-xs text-slate-400 uppercase tracking-wide mb-3">Pilih Tema Warna</p>
              <div id="themeSwatchGrid" class="grid grid-cols-4 gap-3"></div>
            </div>
          </div>
          <div class="relative">
            <button id="userMenuBtn" class="flex items-center gap-2 rounded-full pl-1 pr-3 py-1 hover:bg-slate-100 transition">
              <span class="h-8 w-8 rounded-full bg-brand-600 text-white flex items-center justify-center font-semibold text-sm">
                <?= strtoupper(substr($user['nama'] ?: 'U', 0, 1)) ?>
              </span>
              <span class="hidden sm:block text-sm font-medium text-slate-700"><?= clean($user['nama']) ?></span>
              <i class="fa-solid fa-chevron-down text-xs text-slate-400"></i>
            </button>
            <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg ring-1 ring-slate-200 py-2 z-40">
              <span class="block px-4 py-1 text-xs text-slate-400 uppercase tracking-wide"><?= clean($user['level']) ?></span>
              <?php if (bolehAksesModul($pdo, $user['level'], 'tte_pribadi')): ?>
              <a href="<?= BASE_URL ?>/users/tanda_tangan.php" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                <i class="fa-solid fa-signature"></i> Tanda Tangan Elektronik
              </a>
              <?php endif; ?>
              <a href="<?= BASE_URL ?>/auth/logout.php" class="flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
              </a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <?php if ($flash): ?>
    <div id="flashAlert" class="mx-4 sm:mx-6 mt-4 rounded-xl px-4 py-3 text-sm font-medium flex items-center gap-2 ring-1
        <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-red-50 text-red-700 ring-red-200' ?>">
      <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
      <?= clean($flash['message']) ?>
    </div>
    <?php endif; ?>

    <main class="flex-1 px-4 sm:px-6 py-5">


