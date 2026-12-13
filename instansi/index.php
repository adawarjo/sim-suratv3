<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Profil Instansi';

$instansi = $pdo->query("SELECT * FROM tbl_instansi LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $logo = $instansi['logo'] ?? '';
    if (!empty($_FILES['logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png','jpg','jpeg','svg']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir(UPLOAD_LOGO)) mkdir(UPLOAD_LOGO, 0775, true);
            $newLogo = 'logo_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_LOGO . $newLogo);
            if ($logo && file_exists(UPLOAD_LOGO . $logo)) @unlink(UPLOAD_LOGO . $logo);
            $logo = $newLogo;
        }
    }

    $fields = [clean($_POST['institusi']), clean($_POST['tahun']), clean($_POST['nama']), clean($_POST['status']),
               clean($_POST['alamat']), clean($_POST['kepsek']), clean($_POST['nip']), clean($_POST['website']),
               clean($_POST['email']), $logo];

    if ($instansi) {
        $stmt = $pdo->prepare("UPDATE tbl_instansi SET institusi=?, tahun=?, nama=?, status=?, alamat=?, kepsek=?, nip=?, website=?, email=?, logo=? WHERE id_instansi=?");
        $stmt->execute([...$fields, $instansi['id_instansi']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO tbl_instansi (institusi,tahun,nama,status,alamat,kepsek,nip,website,email,logo,id_user) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([...$fields, $_SESSION['user_id']]);
    }
    setFlash('success', 'Profil instansi berhasil diperbarui.');
    redirect(BASE_URL . '/instansi/index.php');
}

$instansi = $pdo->query("SELECT * FROM tbl_instansi LIMIT 1")->fetch() ?: [];
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-building text-brand-600"></i> Profil Instansi</h3>
  <p class="text-sm text-slate-500 mb-5">Data ini digunakan sebagai kop surat pada lembar cetak disposisi.</p>

  <form method="POST" enctype="multipart/form-data" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="flex items-center gap-4">
      <?php if (!empty($instansi['logo']) && file_exists(UPLOAD_LOGO . $instansi['logo'])): ?>
        <img src="<?= BASE_URL ?>/uploads/logo/<?= clean($instansi['logo']) ?>" class="h-16 w-16 object-contain rounded-lg border border-slate-200 p-1">
      <?php else: ?>
        <div class="h-16 w-16 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-slate-300"><i class="fa-solid fa-image"></i></div>
      <?php endif; ?>
      <div class="flex-1">
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Logo Instansi</label>
        <input type="file" name="logo" accept="image/*" class="input-modern">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Institusi (baris atas kop)</label>
        <input type="text" name="institusi" value="<?= clean($instansi['institusi'] ?? '') ?>" class="input-modern" placeholder="mis. PEMERINTAH KABUPATEN PEKALONGAN">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Tahun Aktif</label>
        <input type="text" name="tahun" value="<?= clean($instansi['tahun'] ?? date('Y')) ?>" class="input-modern">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Unit (mis. SEKRETARIAT DAERAH)</label>
      <input type="text" name="nama" value="<?= clean($instansi['nama'] ?? '') ?>" class="input-modern">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Sub Unit / Bagian</label>
      <input type="text" name="status" value="<?= clean($instansi['status'] ?? '') ?>" class="input-modern" placeholder="mis. BAGIAN PEREKONOMIAN">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">Alamat</label>
      <input type="text" name="alamat" value="<?= clean($instansi['alamat'] ?? '') ?>" class="input-modern">
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Pejabat (Kepala Bagian)</label>
        <input type="text" name="kepsek" value="<?= clean($instansi['kepsek'] ?? '') ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">NIP Pejabat</label>
        <input type="text" name="nip" value="<?= clean($instansi['nip'] ?? '') ?>" class="input-modern">
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Website</label>
        <input type="text" name="website" value="<?= clean($instansi['website'] ?? '') ?>" class="input-modern">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
        <input type="email" name="email" value="<?= clean($instansi['email'] ?? '') ?>" class="input-modern">
      </div>
    </div>

    <div class="flex justify-end pt-3 border-t border-slate-100">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

