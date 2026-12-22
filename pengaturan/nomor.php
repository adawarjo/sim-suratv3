<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Pengaturan Nomor Agenda';

$modulNomor = [
    'surat_masuk' => ['label' => 'Surat Masuk', 'table' => 'tbl_surat_masuk'],
    'surat_keluar' => ['label' => 'Surat Keluar', 'table' => 'tbl_surat_keluar'],
    'surat_keluar_sp' => ['label' => 'Surat Keluar SPPD', 'table' => 'tbl_surat_keluar_sp'],
    'surat_keluar_sp_new' => ['label' => 'Surat Keluar SPPD (New)', 'table' => 'tbl_surat_keluar_sp_new', 'per_sub' => true],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $tahun = trim($_POST['tahun_aktif'] ?? '');
    if (!preg_match('/^\d{4}$/', $tahun)) {
        setFlash('error', 'Tahun agenda harus terdiri dari 4 angka.');
        redirect(BASE_URL . '/pengaturan/nomor.php');
    }
    $stmt = $pdo->prepare('UPDATE tbl_pengaturan_nomor SET tahun_aktif = ? WHERE id = 1');
    $stmt->execute([$tahun]);
    setFlash('success', 'Tahun penomoran agenda berhasil diperbarui. Nomor berikutnya dihitung terpisah untuk setiap tahun.');
    redirect(BASE_URL . '/pengaturan/nomor.php');
}

$tahunAktif = tahunAgendaAktif($pdo);
$nomorBerikutnya = [];
foreach ($modulNomor as $modul => $cfg) {
    if (!empty($cfg['per_sub'])) {
        $nomorBerikutnya[$modul] = array_fill_keys(['BUMD','DIST','TPAKD','PERT','ENERGI'], 1);
        $stmt = $pdo->prepare("SELECT sub_kegiatan, MAX(no_agenda) + 1 AS berikutnya FROM `{$cfg['table']}` WHERE tahun = ? GROUP BY sub_kegiatan");
        $stmt->execute([$tahunAktif]);
        foreach ($stmt->fetchAll() as $row) {
            if (isset($nomorBerikutnya[$modul][$row['sub_kegiatan']])) {
                $nomorBerikutnya[$modul][$row['sub_kegiatan']] = (int)$row['berikutnya'];
            }
        }
    } else {
        $nomorBerikutnya[$modul] = nomorAgendaBerikutnya($pdo, $cfg['table'], $tahunAktif);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-list-ol text-brand-600"></i> Pengaturan Nomor Agenda</h3>
  <p class="text-sm text-slate-500 mb-5">Pilih tahun penomoran yang digunakan sebagai nilai awal pada formulir dan daftar surat. Nomor agenda dihitung terpisah per tahun; jika belum ada surat pada tahun baru, nomor berikutnya otomatis dimulai dari 1. Data dan nomor dari tahun sebelumnya tetap tersimpan.</p>

  <form method="POST" class="space-y-5">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="max-w-xs">
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Penomoran Aktif</label>
      <input type="number" name="tahun_aktif" min="1900" max="9999" step="1" required value="<?= clean($tahunAktif) ?>" class="input-modern">
    </div>

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <?php foreach ($modulNomor as $modul => $cfg): ?>
        <div class="rounded-xl border border-slate-200 p-4">
          <p class="text-sm text-slate-500"><?= clean($cfg['label']) ?></p>
          <?php if (!empty($cfg['per_sub'])): ?>
            <?php foreach ($nomorBerikutnya[$modul] as $sub => $nomor): ?>
              <p class="mt-1 text-sm font-semibold text-slate-800"><?= clean($sub) ?>: #<?= (int)$nomor ?></p>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="mt-1 text-lg font-semibold text-slate-800">Nomor berikutnya #<?= (int)$nomorBerikutnya[$modul] ?></p>
          <?php endif; ?>
          <p class="text-xs text-slate-400">Tahun <?= clean($tahunAktif) ?></p>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="rounded-lg bg-blue-50 text-blue-800 p-3 text-sm">Saat tahun aktif diganti, formulir dan daftar surat akan memakai tahun tersebut. Jika tahun itu sudah memiliki agenda, nomor berikutnya melanjutkan dari nomor tertinggi yang tersimpan.</div>
    <div class="flex justify-end">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
