<?php
$current = basename($_SERVER['SCRIPT_NAME']);
$currentDir = basename(dirname($_SERVER['SCRIPT_NAME']));
function navActive($dir, $targets) {
    return in_array($dir, (array)$targets) ? 'active' : '';
}
// Daftar folder modul (sesuai config.php) — dipakai untuk memastikan Dashboard
// HANYA aktif di root index.php, bukan index.php milik modul lain
// (surat_masuk/index.php, klasifikasi/index.php, dst juga bernama "index.php").
$moduleDirs = ['auth', 'surat_masuk', 'surat_keluar', 'surat_keluar_sp', 'surat_keluar_sp_new', 'disposisi', 'kalender', 'klasifikasi', 'instansi', 'users', 'backup'];
$isDashboard = ($current === 'index.php') && !in_array($currentDir, $moduleDirs);
$currentRole = $_SESSION['user_level'] ?? 'staf';
$masterDataAktif = $currentDir === 'klasifikasi' || $currentDir === 'instansi'
    || ($currentDir === 'pengaturan' && basename($_SERVER['SCRIPT_NAME']) === 'riwayat_versi.php');
$pengaturanAktif = $currentDir === 'pengaturan' && basename($_SERVER['SCRIPT_NAME']) !== 'riwayat_versi.php';
?>
<div id="sidebarOverlay" class="hidden fixed inset-0 bg-slate-900/40 z-30 lg:hidden"></div>

<aside id="sidebar" class="fixed lg:static z-40 inset-y-0 left-0 w-72 -translate-x-full lg:translate-x-0 transition-transform duration-200
    bg-gradient-to-b from-brand-700 via-brand-600 to-brand-800 text-white flex flex-col">

  <div class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
    <div class="h-11 w-11 rounded-xl bg-white/15 flex items-center justify-center">
      <i class="fa-solid fa-envelope-open-text text-lg"></i>
    </div>
    <div class="min-w-0">
      <p class="font-bold leading-tight truncate">SIM-Surat</p>
      <p class="text-[11px] text-white/70 truncate">Bagian Perekonomian</p>
    </div>
  </div>

  <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
    <a href="<?= BASE_URL ?>/index.php" class="sidebar-link <?= $isDashboard ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-gauge-high w-5 text-center"></i> Dashboard
    </a>


    <p class="px-3 pt-4 pb-1 text-[11px] uppercase tracking-wider text-white/50">Persuratan</p>

    <?php if (bolehAksesModul($pdo, $currentRole, 'surat_masuk')): ?>
    <a href="<?= BASE_URL ?>/surat_masuk/index.php" class="sidebar-link <?= navActive($currentDir,'surat_masuk') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-inbox w-5 text-center"></i> Surat Masuk
    </a>
    <?php endif; ?>
    <?php if (bolehAksesModul($pdo, $currentRole, 'surat_keluar_sp')): ?>
    <a href="<?= BASE_URL ?>/surat_keluar_sp_new/index.php" class="sidebar-link <?= navActive($currentDir,'surat_keluar_sp_new') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-plane-departure w-5 text-center"></i> Surat Keluar SPPD (New)
    </a>
    <?php endif; ?>
    <?php if (bolehAksesModul($pdo, $currentRole, 'surat_keluar')): ?>
    <a href="<?= BASE_URL ?>/surat_keluar/index.php" class="sidebar-link <?= navActive($currentDir,'surat_keluar') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-paper-plane w-5 text-center"></i> Surat Keluar
    </a>
    <?php endif; ?>
    <?php if (bolehAksesModul($pdo, $currentRole, 'surat_keluar_sp')): ?>
    <a href="<?= BASE_URL ?>/surat_keluar_sp/index.php" class="sidebar-link <?= navActive($currentDir,'surat_keluar_sp') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-plane-departure w-5 text-center"></i> Surat Keluar SPPD
    </a>
    <?php endif; ?>
    <?php if (bolehAksesModul($pdo, $currentRole, 'surat_masuk') || bolehAksesModul($pdo, $currentRole, 'surat_keluar') || bolehAksesModul($pdo, $currentRole, 'surat_keluar_sp')): ?>
    <a href="<?= BASE_URL ?>/kalender/agenda.php" class="sidebar-link <?= $currentDir === 'kalender' && basename($_SERVER['SCRIPT_NAME']) === 'agenda.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-calendar-check w-5 text-center"></i> Kalendar Agenda
    </a>
    <a href="<?= BASE_URL ?>/kalender/index.php" class="sidebar-link <?= $currentDir === 'kalender' && basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-calendar-days w-5 text-center"></i> Kalendar Persuratan
    </a>
    <?php endif; ?>
    <?php if (bolehAksesModul($pdo, $currentRole, 'disposisi')): ?>
    <a href="<?= BASE_URL ?>/disposisi/index.php" class="sidebar-link <?= navActive($currentDir,'disposisi') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-file-signature w-5 text-center"></i> Disposisi
    </a>
    <?php endif; ?>
    <?php if (bolehAksesModul($pdo, $currentRole, 'scan')): ?>
    <a href="<?= BASE_URL ?>/scan/index.php" class="sidebar-link <?= navActive($currentDir,'scan') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-qrcode w-5 text-center"></i> Scan QR Disposisi
    </a>
    <?php endif; ?>

    <?php if (bolehAksesModul($pdo, $currentRole, 'laporan')): ?>
    <p class="px-3 pt-4 pb-1 text-[11px] uppercase tracking-wider text-white/50">Laporan</p>

    <a href="<?= BASE_URL ?>/laporan/index.php" class="sidebar-link <?= navActive($currentDir,'laporan') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-file-pdf w-5 text-center"></i> Laporan &amp; Export PDF
    </a>
    <?php endif; ?>

    <details id="masterDataMenu" <?= $masterDataAktif ? 'open' : '' ?>>
      <summary style="list-style:none" class="flex items-center justify-between gap-3 px-3 pt-4 pb-2 text-[11px] uppercase tracking-wider text-white/60 hover:text-white cursor-pointer list-none">
        <span class="flex items-center gap-3"><i class="fa-solid fa-database w-5 text-center"></i> Master Data</span>
        <i class="fa-solid fa-chevron-down master-data-chevron transition-transform"></i>
      </summary>
      <div class="space-y-1">
        <?php if (bolehAksesModul($pdo, $currentRole, 'klasifikasi')): ?>
        <a href="<?= BASE_URL ?>/klasifikasi/index.php" style="margin-left:.75rem" class="sidebar-link <?= navActive($currentDir,'klasifikasi') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-tags w-5 text-center"></i> Klasifikasi Surat
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/instansi/index.php" style="margin-left:.75rem" class="sidebar-link <?= navActive($currentDir,'instansi') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-building w-5 text-center"></i> Profil Instansi
        </a>
        <?php if (bolehAksesModul($pdo, $currentRole, 'riwayat_versi')): ?>
        <a href="<?= BASE_URL ?>/pengaturan/riwayat_versi.php" style="margin-left:.75rem" class="sidebar-link <?= navActive($currentDir,'pengaturan') && basename($_SERVER['SCRIPT_NAME'])==='riwayat_versi.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-code-branch w-5 text-center"></i> Riwayat Versi
        </a>
        <?php endif; ?>
      </div>
    </details>
    <style>#masterDataMenu[open] .master-data-chevron { transform: rotate(180deg); }</style>

    <?php if (isAdminLevel($user['level'] ?? '')): ?>
    <details id="settingsMenu" <?= $pengaturanAktif ? 'open' : '' ?>>
      <summary style="list-style:none" class="flex items-center justify-between gap-3 px-3 pt-4 pb-2 text-[11px] uppercase tracking-wider text-white/60 hover:text-white cursor-pointer list-none">
        <span class="flex items-center gap-3"><i class="fa-solid fa-gear w-5 text-center"></i> Pengaturan</span>
        <i class="fa-solid fa-chevron-down settings-menu-chevron transition-transform"></i>
      </summary>
      <div class="space-y-1">
        <a href="<?= BASE_URL ?>/pengaturan/nomor.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='nomor.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-list-ol w-5 text-center"></i> Pengaturan Nomor Agenda
        </a>
        <a href="<?= BASE_URL ?>/pengaturan/kertas.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='kertas.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-ruler-combined w-5 text-center"></i> Pengaturan Kertas
        </a>
        <a href="<?= BASE_URL ?>/pengaturan/tte.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='tte.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-signature w-5 text-center"></i> Pengaturan TTE Disposisi
        </a>
        <a href="<?= BASE_URL ?>/pengaturan/skip_otomatis.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='skip_otomatis.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-forward-step w-5 text-center"></i> Pengaturan Skip Otomatis
        </a>
        <a href="<?= BASE_URL ?>/pengaturan/gdrive.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='gdrive.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-brands fa-google-drive w-5 text-center"></i> Google Drive
        </a>
        <a href="<?= BASE_URL ?>/pengaturan/role.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='role.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-user-shield w-5 text-center"></i> Pengaturan Role
        </a>
        <a href="<?= BASE_URL ?>/pengaturan/log_aktivitas.php" style="margin-left:.75rem" class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME'])==='log_aktivitas.php' ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
          <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i> Log Aktivitas
        </a>
      </div>
    </details>
    <style>#settingsMenu[open] .settings-menu-chevron { transform: rotate(180deg); }</style>
    <?php endif; ?>
    <?php if (isAdminLevel($_SESSION['user_level'] ?? '')): ?>
    <a href="<?= BASE_URL ?>/users/index.php" class="sidebar-link <?= navActive($currentDir,'users') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-users-gear w-5 text-center"></i> Manajemen User
    </a>
    <a href="<?= BASE_URL ?>/backup/index.php" class="sidebar-link <?= navActive($currentDir,'backup') ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-white/85 hover:bg-white/10">
      <i class="fa-solid fa-database w-5 text-center"></i> Backup & Restore
    </a>
    <?php endif; ?>
  </nav>

  <div class="px-4 py-4 border-t border-white/10 text-[11px] text-white/50">
    &copy; <?= date('Y') ?> Bagian Perekonomian<br>Setda Kab. Pekalongan
    <div class="mt-1 text-white/30"><a href="<?= BASE_URL ?>/pengaturan/riwayat_versi.php" class="hover:text-white/60">SIM-Surat v<?= clean(APP_VERSION) ?></a></div>
  </div>
</aside>

