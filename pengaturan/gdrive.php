<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Pengaturan Google Drive';

$pdo->exec("INSERT IGNORE INTO tbl_pengaturan_gdrive (id, enabled, auth_method) VALUES (1, 0, 'oauth')");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';

    if ($action === 'simpan_umum') {
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $onlyGdrive = isset($_POST['only_gdrive']) ? 1 : 0;
        $folderId = trim($_POST['folder_id'] ?? '');
        if ($enabled && !$folderId) {
            setFlash('error', 'Isi ID Folder Google Drive terlebih dahulu sebelum mengaktifkan integrasi.');
            redirect(BASE_URL . '/pengaturan/gdrive.php');
        }
        $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET enabled=?, only_gdrive=?, folder_id=? WHERE id=1")->execute([$enabled, $onlyGdrive, $folderId ?: null]);
        setFlash('success', 'Pengaturan berhasil disimpan.');
        redirect(BASE_URL . '/pengaturan/gdrive.php');
    }

    if ($action === 'putuskan_oauth') {
        $cur = $pdo->query("SELECT oauth_file FROM tbl_pengaturan_gdrive WHERE id = 1")->fetch();
        if (!empty($cur['oauth_file']) && file_exists(GDRIVE_CREDENTIAL_DIR . $cur['oauth_file'])) {
            @unlink(GDRIVE_CREDENTIAL_DIR . $cur['oauth_file']);
        }
        $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET enabled=0, client_id=NULL, oauth_file=NULL, connected_email=NULL, last_error=NULL WHERE id=1")->execute();
        setFlash('success', 'Akun Google diputuskan & integrasi dinonaktifkan.');
        redirect(BASE_URL . '/pengaturan/gdrive.php');
    }

    if ($action === 'simpan_service_account') {
        $credFile = null;
        $cur = $pdo->query("SELECT credential_file FROM tbl_pengaturan_gdrive WHERE id = 1")->fetch();
        $credFile = $cur['credential_file'] ?? null;

        if (!empty($_FILES['credential']['name'])) {
            $ext = strtolower(pathinfo($_FILES['credential']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'json' || $_FILES['credential']['error'] !== UPLOAD_ERR_OK) {
                setFlash('error', 'File kredensial harus berformat .json.');
                redirect(BASE_URL . '/pengaturan/gdrive.php');
            }
            $raw = file_get_contents($_FILES['credential']['tmp_name']);
            $parsed = json_decode($raw, true);
            if (!$parsed || empty($parsed['client_email']) || empty($parsed['private_key'])) {
                setFlash('error', 'File yang diunggah bukan format kredensial Service Account Google yang valid.');
                redirect(BASE_URL . '/pengaturan/gdrive.php');
            }
            if (!is_dir(GDRIVE_CREDENTIAL_DIR)) mkdir(GDRIVE_CREDENTIAL_DIR, 0775, true);
            $oldFile = $credFile;
            $credFile = 'sa_' . time() . '.php';
            $wrapped = "<?php http_response_code(403); exit('Akses ditolak'); ?>\n" . $raw;
            file_put_contents(GDRIVE_CREDENTIAL_DIR . $credFile, $wrapped);
            if ($oldFile && file_exists(GDRIVE_CREDENTIAL_DIR . $oldFile)) @unlink(GDRIVE_CREDENTIAL_DIR . $oldFile);
        }

        $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET auth_method='service_account', credential_file=? WHERE id=1")->execute([$credFile]);
        setFlash('success', 'Kredensial Service Account disimpan.');
        redirect(BASE_URL . '/pengaturan/gdrive.php');
    }

    if ($action === 'hapus_service_account') {
        $cur = $pdo->query("SELECT credential_file FROM tbl_pengaturan_gdrive WHERE id = 1")->fetch();
        if (!empty($cur['credential_file']) && file_exists(GDRIVE_CREDENTIAL_DIR . $cur['credential_file'])) {
            @unlink(GDRIVE_CREDENTIAL_DIR . $cur['credential_file']);
        }
        $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET credential_file=NULL WHERE id=1")->execute();
        setFlash('success', 'Kredensial Service Account dihapus.');
        redirect(BASE_URL . '/pengaturan/gdrive.php');
    }

    if ($action === 'test') {
        $cfg = getPengaturanGdrive($pdo);
        if (!$cfg['folder_id']) {
            setFlash('error', 'Isi & simpan ID Folder terlebih dahulu sebelum menguji koneksi.');
            redirect(BASE_URL . '/pengaturan/gdrive.php');
        }
        try {
            $client = buildGdriveClient($cfg);
            $client->testConnection();
            $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET last_error = NULL WHERE id = 1")->execute();
            setFlash('success', 'Koneksi ke Google Drive berhasil!');
        } catch (Throwable $e) {
            $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET last_error = ? WHERE id = 1")->execute([substr($e->getMessage(), 0, 500)]);
            setFlash('error', 'Uji koneksi gagal: ' . $e->getMessage());
        }
        redirect(BASE_URL . '/pengaturan/gdrive.php');
    }
}

$cfg = getPengaturanGdrive($pdo);
$redirectUriPreview = BASE_URL . '/pengaturan/gdrive_callback.php';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-brands fa-google-drive text-brand-600"></i> Integrasi Google Drive</h3>
  <p class="text-sm text-slate-500 mb-5">Cadangkan otomatis lampiran Surat Masuk, Surat Keluar, dan Surat Keluar SPPD ke Google Drive setiap kali file diunggah. File tetap tersimpan normal di server — ini murni cadangan tambahan.</p>

  <?php if (!empty($cfg['last_error'])): ?>
    <div class="rounded-xl bg-red-50 ring-1 ring-red-200 px-4 py-3 text-sm text-red-700 mb-5">
      <i class="fa-solid fa-triangle-exclamation"></i> <strong>Error terakhir:</strong> <?= clean($cfg['last_error']) ?>
    </div>
  <?php endif; ?>

  <!-- ===== METODE 1: OAuth (akun Google pribadi) — DIREKOMENDASIKAN ===== -->
  <div class="rounded-xl ring-1 ring-brand-200 bg-brand-50/40 p-4 mb-5">
    <p class="font-medium text-slate-800 text-sm mb-1"><i class="fa-solid fa-star text-amber-500"></i> Metode Direkomendasikan: Akun Google Pribadi (OAuth)</p>
    <p class="text-xs text-slate-500 mb-3">Bekerja untuk akun Gmail biasa, tidak perlu Google Workspace berbayar.</p>

    <?php if ($cfg['auth_method'] === 'oauth' && $cfg['connected_email']): ?>
      <div class="flex items-center justify-between gap-3 bg-white rounded-lg p-3 ring-1 ring-emerald-200">
        <div class="flex items-center gap-2 text-sm text-emerald-700">
          <i class="fa-solid fa-circle-check"></i> Terhubung sebagai <strong><?= clean($cfg['connected_email']) ?></strong>
        </div>
        <form method="POST" onsubmit="return confirmDelete(this, 'Akun Google akan diputuskan dan integrasi dinonaktifkan.')">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="putuskan_oauth">
          <button type="submit" class="btn btn-sm btn-outline bg-white">Putuskan</button>
        </form>
      </div>
    <?php else: ?>
      <form method="GET" action="<?= BASE_URL ?>/pengaturan/gdrive_connect.php" class="space-y-3">
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">OAuth Client ID</label>
          <input type="text" name="client_id" required placeholder="xxxxx.apps.googleusercontent.com" class="input-modern font-mono text-xs">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">OAuth Client Secret</label>
          <input type="password" name="client_secret" required placeholder="GOCSPX-xxxxxxxxxxxx" class="input-modern font-mono text-xs">
        </div>
        <button type="submit" class="btn btn-primary btn-sm w-full justify-center"><i class="fa-brands fa-google"></i> Hubungkan Akun Google</button>
      </form>
    <?php endif; ?>
  </div>

  <!-- ===== Pengaturan umum: aktif/nonaktif + Folder ID ===== -->
  <form method="POST" class="space-y-4 pb-4 mb-4 border-b border-slate-100">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="action" value="simpan_umum">

    <label class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 ring-1 ring-slate-200 cursor-pointer">
      <input type="checkbox" name="enabled" value="1" <?= $cfg['enabled'] ? 'checked' : '' ?> class="w-5 h-5 rounded text-brand-600">
      <div>
        <p class="font-medium text-slate-700 text-sm">Aktifkan cadangan otomatis ke Google Drive</p>
        <p class="text-xs text-slate-400">Bila dimatikan, file tetap tersimpan normal di server seperti biasa.</p>
      </div>
    </label>

    <label class="flex items-center gap-3 p-3 rounded-xl bg-amber-50 ring-1 ring-amber-200 cursor-pointer">
      <input type="checkbox" name="only_gdrive" value="1" <?= $cfg['only_gdrive'] ? 'checked' : '' ?> class="w-5 h-5 rounded text-amber-600">
      <div>
        <p class="font-medium text-slate-700 text-sm">Hanya simpan di Google Drive (hemat penyimpanan hosting)</p>
        <p class="text-xs text-slate-500">Setelah berhasil ter-upload ke Drive, file fisik di server <strong>otomatis dihapus</strong> untuk menghemat ruang penyimpanan hosting. Sebagai jaring pengaman: bila upload ke Drive gagal (jaringan/izin bermasalah), file lokal <strong>tetap disimpan</strong> — tidak pernah kehilangan data.</p>
      </div>
    </label>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1.5">ID Folder Google Drive</label>
      <input type="text" name="folder_id" value="<?= clean($cfg['folder_id'] ?? '') ?>" placeholder="mis. 1A2b3C4d5E6f7G8h9I0jKlMnOpQrStUv" class="input-modern font-mono text-sm">
      <p class="text-xs text-slate-400 mt-1">Ambil dari URL folder Google Drive: <code>drive.google.com/drive/folders/<strong>ID_INI</strong></code>. Untuk metode OAuth, folder ini cukup folder biasa di Drive Anda.</p>
    </div>

    <div class="flex justify-end">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button>
    </div>
  </form>

  <?php if ($cfg['folder_id']): ?>
  <form method="POST" class="flex justify-end mb-2">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="action" value="test">
    <button type="submit" class="btn btn-outline"><i class="fa-solid fa-plug-circle-check"></i> Uji Koneksi</button>
  </form>
  <?php endif; ?>

  <!-- ===== METODE 2 (lanjutan): Service Account — hanya untuk Google Workspace + Shared Drive ===== -->
  <details class="mt-4">
    <summary class="cursor-pointer text-sm font-medium text-slate-500 hover:text-slate-700">Opsi lanjutan: Service Account (khusus Google Workspace + Shared Drive)</summary>
    <div class="mt-3 rounded-xl bg-slate-50 ring-1 ring-slate-200 p-4">
      <p class="text-xs text-slate-500 mb-3"><i class="fa-solid fa-circle-info"></i> Metode ini <strong>hanya bekerja</strong> bila folder tujuan berada di <a href="https://developers.google.com/workspace/drive/api/guides/about-shareddrives" target="_blank" class="text-brand-600 hover:underline">Shared Drive</a> milik Google Workspace (berbayar). Untuk akun Gmail biasa, gunakan metode OAuth di atas.</p>

      <?php if ($cfg['credential_file']): ?>
        <div class="flex items-center gap-2 mb-2 text-sm text-emerald-700 bg-white ring-1 ring-emerald-200 rounded-lg px-3 py-2">
          <i class="fa-solid fa-circle-check"></i> Kredensial Service Account sudah terpasang.
        </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" class="space-y-3">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="simpan_service_account">
        <input type="file" name="credential" accept="application/json,.json" class="input-modern">
        <div class="flex justify-end gap-2">
          <?php if ($cfg['credential_file']): ?>
          <form method="POST" onsubmit="return confirmDelete(this)" class="inline">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="hapus_service_account">
            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
          </form>
          <?php endif; ?>
          <button type="submit" class="btn btn-sm btn-outline bg-white">Simpan Kredensial</button>
        </div>
      </form>
    </div>
  </details>
</div>

<div class="max-w-2xl mx-auto card p-6 mt-4">
  <h3 class="font-semibold text-slate-800 mb-3 flex items-center gap-2"><i class="fa-regular fa-circle-question text-brand-600"></i> Cara Membuat Client ID &amp; Client Secret (Sekali Saja)</h3>
  <ol class="text-sm text-slate-600 space-y-2.5 list-decimal list-inside">
    <li>Buka <a href="https://console.cloud.google.com" target="_blank" class="text-brand-600 hover:underline">Google Cloud Console</a>, buat project baru (atau pakai yang sudah ada).</li>
    <li>Menu <strong>APIs & Services → Library</strong>, cari "Google Drive API", klik <strong>Enable</strong>.</li>
    <li>Menu <strong>APIs & Services → OAuth consent screen</strong>. Pilih User Type <strong>External</strong>, isi nama aplikasi bebas (mis. "SIM-Surat"), email Anda sebagai support email. Pada bagian <strong>Test users</strong>, klik <strong>+ ADD USERS</strong> dan tambahkan alamat Gmail yang akan dipakai untuk menyimpan lampiran — <strong>wajib diisi</strong>, kalau dilewati akan muncul error "Access blocked" saat menghubungkan akun nanti.</li>
    <li>Menu <strong>APIs & Services → Credentials → Create Credentials → OAuth client ID</strong>. Application type: <strong>Web application</strong>.</li>
    <li>Pada <strong>Authorized redirect URIs</strong>, tambahkan persis URL ini:<br>
      <code class="block bg-slate-100 rounded px-2 py-1 mt-1 text-xs break-all"><?= clean($redirectUriPreview) ?></code>
    </li>
    <li>Klik <strong>Create</strong> — Client ID dan Client Secret akan ditampilkan. Salin keduanya ke form di atas.</li>
    <li>Buat folder baru di <a href="https://drive.google.com" target="_blank" class="text-brand-600 hover:underline">Google Drive</a> Anda untuk lampiran SIM-Surat, salin ID folder dari URL-nya ke form di atas.</li>
    <li>Klik <strong>Hubungkan Akun Google</strong>, login dengan akun Gmail yang didaftarkan sebagai Test user, dan berikan izin akses.</li>
  </ol>

  <div class="mt-4 rounded-xl bg-amber-50 ring-1 ring-amber-200 px-4 py-3 text-sm text-amber-700">
    <i class="fa-solid fa-triangle-exclamation"></i> <strong>Penting:</strong> selama status aplikasi Anda di Google Cloud masih "Testing", izin akses akan <strong>kedaluwarsa otomatis setiap 7 hari</strong> — perlu klik "Hubungkan Akun Google" ulang setiap minggu. Untuk menghilangkan batasan ini, buka <strong>OAuth consent screen</strong> yang sama, klik tombol <strong>PUBLISH APP</strong> untuk mengubah status jadi "In production" (akan muncul peringatan "Google hasn't verified this app" saat login — klik <strong>Advanced → Go to [nama app] (unsafe)</strong> untuk lanjut, aman karena ini aplikasi milik Anda sendiri).
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

