<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Pengaturan Skip Otomatis';

$modulSkip = [
    'surat_keluar' => ['label' => 'Surat Keluar', 'table' => 'tbl_surat_keluar'],
    'surat_keluar_sp' => ['label' => 'Surat Keluar SPPD', 'table' => 'tbl_surat_keluar_sp'],
];

$pdo->exec("INSERT IGNORE INTO tbl_pengaturan_skip_otomatis (modul, aktif, jumlah) VALUES ('surat_keluar', 1, 3), ('surat_keluar_sp', 1, 3)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $jumlah = [];
    foreach ($modulSkip as $modul => $cfg) {
        $nilai = filter_var($_POST['jumlah'][$modul] ?? null, FILTER_VALIDATE_INT);
        if ($nilai === false || $nilai < 1 || $nilai > 100) {
            setFlash('error', 'Jumlah skip untuk setiap modul harus berupa bilangan bulat antara 1 dan 100.');
            redirect(BASE_URL . '/pengaturan/skip_otomatis.php');
        }
        $jumlah[$modul] = $nilai;
    }

    $stmt = $pdo->prepare("UPDATE tbl_pengaturan_skip_otomatis SET aktif = ?, jumlah = ? WHERE modul = ?");
    foreach ($modulSkip as $modul => $cfg) {
        $aktif = isset($_POST['aktif'][$modul]) ? 1 : 0;
        $stmt->execute([$aktif, $jumlah[$modul], $modul]);
    }
    setFlash('success', 'Pengaturan skip otomatis berhasil disimpan.');
    redirect(BASE_URL . '/pengaturan/skip_otomatis.php');
}

$stmt = $pdo->query("SELECT modul, aktif, jumlah, terakhir_dijalankan FROM tbl_pengaturan_skip_otomatis");
$pengaturan = [];
foreach ($stmt->fetchAll() as $row) $pengaturan[$row['modul']] = $row;

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-forward-step text-brand-600"></i> Pengaturan Skip Otomatis</h3>
  <p class="text-sm text-slate-500 mb-5">Jadwalkan skrip server harian untuk melewati nomor agenda yang diperkirakan tidak digunakan. Setiap nomor otomatis disimpan sebagai baris agenda tersendiri pada riwayat skip modul terkait.</p>

  <form method="POST" class="space-y-5">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <?php foreach ($modulSkip as $modul => $cfg): $row = $pengaturan[$modul] ?? ['aktif' => 1, 'jumlah' => 3, 'terakhir_dijalankan' => null]; ?>
      <section class="rounded-xl border border-slate-200 p-4 space-y-3">
        <h4 class="font-medium text-slate-800"><?= clean($cfg['label']) ?></h4>
        <label class="flex items-center gap-2 text-sm text-slate-700">
          <input type="checkbox" name="aktif[<?= clean($modul) ?>]" value="1" class="h-4 w-4 accent-brand-600" <?= $row['aktif'] ? 'checked' : '' ?>>
          Aktifkan skip otomatis harian
        </label>
        <div class="max-w-xs">
          <label class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah nomor per hari</label>
          <input type="number" name="jumlah[<?= clean($modul) ?>]" min="1" max="100" step="1" required value="<?= (int)$row['jumlah'] ?>" class="input-modern">
        </div>
        <p class="text-xs text-slate-400">Terakhir dijalankan: <?= !empty($row['terakhir_dijalankan']) ? clean($row['terakhir_dijalankan']) : 'Belum pernah' ?></p>
      </section>
    <?php endforeach; ?>
    <div class="rounded-lg bg-amber-50 text-amber-800 p-3 text-sm">
      Pastikan cron server menjalankan <code>cron/skip_otomatis.php</code> sekali sehari. Skrip mencatat tanggal proses sehingga pemanggilan berulang pada hari yang sama tidak menambah skip lagi.
    </div>
    <div class="flex justify-end">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

