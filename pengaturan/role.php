<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Pengaturan Role';

$daftarRole = daftarRoleBisaDiatur();
$daftarModul = daftarModulRole();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $stmt = $pdo->prepare("INSERT INTO tbl_role_modul (role, modul, boleh_akses) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE boleh_akses = VALUES(boleh_akses)");
    foreach ($daftarRole as $roleKey => $roleLabel) {
        foreach ($daftarModul as $modulKey => $modulLabel) {
            $checked = isset($_POST['akses'][$roleKey][$modulKey]) ? 1 : 0;
            $stmt->execute([$roleKey, $modulKey, $checked]);
        }
    }
    setFlash('success', 'Pengaturan Role berhasil disimpan.');
    redirect(BASE_URL . '/pengaturan/role.php');
}

// Ambil pengaturan tersimpan saat ini -> map [role][modul] => bool
$aksesSaatIni = [];
try {
    $rows = $pdo->query("SELECT role, modul, boleh_akses FROM tbl_role_modul")->fetchAll();
    foreach ($rows as $r) {
        $aksesSaatIni[$r['role']][$r['modul']] = (bool)$r['boleh_akses'];
    }
} catch (Throwable $e) {
    // Tabel belum ada (belum migrasi) -> anggap semua akses diizinkan (default fail-open)
}

// Hitung jumlah user per role, untuk info di halaman (biar admin tahu role
// mana yang sedang dipakai berapa akun)
$jumlahUserPerRole = ['staf' => 0, 'kepala_instansi' => 0, 'admin' => 0];
$semuaUser = $pdo->query("SELECT admin FROM tbl_user")->fetchAll();
foreach ($semuaUser as $u) {
    $jumlahUserPerRole[adminValueToLevel($u['admin'])] = ($jumlahUserPerRole[adminValueToLevel($u['admin'])] ?? 0) + 1;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto">
  <div class="card p-6 mb-4">
    <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-user-shield text-brand-600"></i> Pengaturan Role</h3>
    <p class="text-sm text-slate-500">Atur modul apa saja yang boleh diakses oleh tiap role. Role <strong>Admin selalu akses penuh</strong> dan tidak bisa dibatasi di sini (mencegah admin terkunci dari aplikasinya sendiri).</p>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
    <div class="card p-4 text-center">
      <p class="text-2xl font-bold text-brand-600"><?= $jumlahUserPerRole['admin'] ?></p>
      <p class="text-xs text-slate-500 mt-1">Akun Admin</p>
    </div>
    <div class="card p-4 text-center">
      <p class="text-2xl font-bold text-amber-600"><?= $jumlahUserPerRole['kepala_instansi'] ?></p>
      <p class="text-xs text-slate-500 mt-1">Akun Kepala Instansi</p>
    </div>
    <div class="card p-4 text-center">
      <p class="text-2xl font-bold text-slate-600"><?= $jumlahUserPerRole['staf'] ?></p>
      <p class="text-xs text-slate-500 mt-1">Akun Staf</p>
    </div>
  </div>

  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="card p-5 mb-4">
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="text-left border-b border-slate-200">
              <th class="py-2.5 pr-3">Modul</th>
              <?php foreach ($daftarRole as $roleKey => $roleLabel): ?>
              <th class="py-2.5 px-3 text-center whitespace-nowrap"><?= clean($roleLabel) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($daftarModul as $modulKey => $modulLabel): ?>
            <tr>
              <td class="py-3 pr-3 font-medium text-slate-700"><?= clean($modulLabel) ?></td>
              <?php foreach ($daftarRole as $roleKey => $roleLabel):
                $isChecked = $aksesSaatIni[$roleKey][$modulKey] ?? true; ?>
              <td class="py-3 px-3 text-center">
                <input type="checkbox" name="akses[<?= $roleKey ?>][<?= $modulKey ?>]" value="1" <?= $isChecked ? 'checked' : '' ?>
                       class="w-5 h-5 rounded text-brand-600 cursor-pointer">
              </td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="rounded-xl bg-blue-50 ring-1 ring-blue-200 px-4 py-3 text-sm text-blue-700 mb-4">
      <i class="fa-solid fa-circle-info"></i> Untuk menjadikan akun sebagai <strong>Kepala Instansi</strong>, buka menu <a href="<?= BASE_URL ?>/users/index.php" class="underline font-medium">Manajemen User</a> → Edit akun yang dituju → pilih Level <strong>Kepala Instansi</strong>.
      <br><br>
      Centang = modul boleh diakses role tersebut. Kosongkan centang untuk mengunci modul dari role itu — menu di sidebar akan otomatis tersembunyi dan halamannya akan menolak akses bila dibuka langsung lewat URL.
    </div>

    <div class="flex justify-end">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan Role</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

