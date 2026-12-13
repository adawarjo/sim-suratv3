<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Pengaturan TTE Disposisi';
$pdo->exec("INSERT IGNORE INTO tbl_pengaturan_tte (id, aktif) VALUES (1, 1)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $aktif = isset($_POST['aktif']) ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE tbl_pengaturan_tte SET aktif = ? WHERE id = 1");
    $stmt->execute([$aktif]);
    setFlash('success', $aktif ? 'TTE disposisi berhasil diaktifkan.' : 'TTE disposisi berhasil dinonaktifkan.');
    redirect(BASE_URL . '/pengaturan/tte.php');
}

$aktif = tteDisposisiAktif($pdo);
include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-2xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-signature text-brand-600"></i> Pengaturan TTE Disposisi</h3>
  <p class="text-sm text-slate-500 mb-5">Atur apakah penandatanganan elektronik tersedia pada lembar disposisi. Penandatangan tetap dibatasi untuk Admin dan Kepala Instansi yang sudah mengunggah tanda tangan.</p>

  <form method="POST" class="space-y-5">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer">
      <input type="checkbox" name="aktif" value="1" class="mt-1 h-4 w-4 accent-brand-600" <?= $aktif ? 'checked' : '' ?>>
      <span>
        <span class="block font-medium text-slate-800">Aktifkan TTE Disposisi</span>
        <span class="block text-sm text-slate-500 mt-1">Jika dinonaktifkan, tombol untuk menandatangani disposisi baru disembunyikan dan proses tanda tangan ditolak. Tanda tangan yang sudah ada tetap tampil di dokumen.</span>
      </span>
    </label>
    <div class="flex justify-end">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

