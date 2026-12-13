<?php
require_once __DIR__ . '/../config/config.php';

if (isLoggedIn()) redirect(BASE_URL . '/index.php');

function buatTantanganCaptchaLogin() {
    $angkaA = random_int(1, 9);
    $angkaB = random_int(1, 9);
    $_SESSION['login_captcha_question'] = "$angkaA + $angkaB";
    $_SESSION['login_captcha_answer'] = (string)($angkaA + $angkaB);
}

if (empty($_SESSION['login_captcha_answer']) || empty($_SESSION['login_captcha_question'])) {
    buatTantanganCaptchaLogin();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jawabanCaptcha = trim($_POST['captcha'] ?? '');
    $jawabanBenar = (string)($_SESSION['login_captcha_answer'] ?? '');

    if ($jawabanCaptcha === '' || $jawabanBenar === '' || !hash_equals($jawabanBenar, $jawabanCaptcha)) {
        $error = 'Jawaban verifikasi salah. Silakan coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } elseif (attemptLogin($pdo, $username, $password)) {
            unset($_SESSION['login_captcha_question'], $_SESSION['login_captcha_answer']);
            $_SESSION['tampilkan_changelog_login'] = true;
            redirect(BASE_URL . '/index.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }

    buatTantanganCaptchaLogin();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>
  (function () {
    try {
      var t = localStorage.getItem('sim_surat_theme');
      if (t) document.documentElement.setAttribute('data-theme', t);
    } catch (e) {}
  })();
</script>
<title>Masuk — <?= APP_NAME ?></title>
<link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
<meta name="theme-color" content="#4f46e5">
<link rel="icon" href="<?= BASE_URL ?>/assets/icons/icon-192.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= assetUrl('/assets/css/tailwind.min.css') ?>">
<link rel="stylesheet" href="<?= assetUrl('/assets/css/style.css') ?>">
</head>
<body class="min-h-screen bg-slate-50" data-sw-path="<?= BASE_URL ?>/sw.js">

<div class="min-h-screen grid lg:grid-cols-2">
  <!-- Panel kiri -->
  <div class="hidden lg:flex flex-col justify-between bg-gradient-to-br from-brand-700 via-brand-600 to-brand-800 text-white p-12 relative overflow-hidden">
    <div class="absolute -top-24 -right-24 h-72 w-72 rounded-full bg-white/10"></div>
    <div class="absolute -bottom-32 -left-10 h-80 w-80 rounded-full bg-white/10"></div>
    <div class="relative z-10 flex items-center gap-3">
      <div class="h-12 w-12 rounded-xl bg-white/15 flex items-center justify-center">
        <i class="fa-solid fa-envelope-open-text text-xl"></i>
      </div>
      <span class="font-bold text-lg">SIM-Surat Perekonomian</span>
    </div>
    <div class="relative z-10 max-w-md">
      <h2 class="text-3xl font-extrabold leading-tight mb-4">Kelola surat masuk, surat keluar, dan disposisi dalam satu aplikasi.</h2>
      <p class="text-white/80">Cepat, rapi, dan bisa dicetak kapan saja — mendukung penggunaan offline sebagai aplikasi (PWA).</p>
    </div>
    <p class="relative z-10 text-xs text-white/50">&copy; <?= date('Y') ?> Bagian Perekonomian Setda Kabupaten Pekalongan &middot; v<?= clean(APP_VERSION) ?></p>
  </div>

  <!-- Panel kanan: form -->
  <div class="flex items-center justify-center p-6 sm:p-10">
    <div class="w-full max-w-sm">
      <div class="lg:hidden flex items-center gap-3 justify-center mb-8">
        <div class="h-12 w-12 rounded-xl bg-brand-600 text-white flex items-center justify-center">
          <i class="fa-solid fa-envelope-open-text text-xl"></i>
        </div>
        <span class="font-bold text-lg text-slate-800">SIM-Surat</span>
      </div>

      <h1 class="text-2xl font-bold text-slate-800 mb-1">Selamat datang kembali</h1>
      <p class="text-slate-500 text-sm mb-6">Masuk untuk melanjutkan ke aplikasi.</p>

      <?php if ($error): ?>
      <div class="mb-4 rounded-xl bg-red-50 text-red-700 ring-1 ring-red-200 px-4 py-3 text-sm flex items-center gap-2">
        <i class="fa-solid fa-circle-exclamation"></i> <?= clean($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
          <div class="relative">
         
            <input type="text" name="username" required autofocus class="input-modern pl-9" placeholder="admin" value="<?= clean($_POST['username'] ?? '') ?>">
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
          <div class="relative">
      
            <input type="password" name="password" required class="input-modern pl-9" placeholder="••••••••">
          </div>
        </div>
        <div>
          <label for="loginCaptcha" class="block text-sm font-medium text-slate-700 mb-1.5">Verifikasi: <?= clean($_SESSION['login_captcha_question']) ?> = ?</label>
          <input id="loginCaptcha" type="text" name="captcha" required inputmode="numeric" pattern="[0-9]*" autocomplete="off" class="input-modern" placeholder="Masukkan hasil penjumlahan">
        </div>
        <button type="submit" class="btn btn-primary w-full mt-2">
          <i class="fa-solid fa-right-to-bracket"></i> Masuk
        </button>
      </form>

      <p class="text-xs text-slate-400 text-center mt-8">Gunakan username &amp; password akun Anda. Lupa password? Hubungi Admin.</p>
    </div>
  </div>
</div>
<script src="<?= assetUrl('/assets/js/app.js') ?>"></script>
</body>
</html>

