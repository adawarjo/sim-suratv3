<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

if (isset($_GET['error'])) {
    setFlash('error', 'Izin akses ditolak/dibatalkan di Google: ' . clean($_GET['error']));
    redirect(BASE_URL . '/pengaturan/gdrive.php');
}

$code = $_GET['code'] ?? '';
$clientId = $_SESSION['gdrive_oauth_client_id'] ?? '';
$clientSecret = $_SESSION['gdrive_oauth_client_secret'] ?? '';

if (!$code || !$clientId || !$clientSecret) {
    setFlash('error', 'Proses menghubungkan akun Google tidak lengkap (sesi kedaluwarsa). Silakan coba lagi dari menu Pengaturan Google Drive.');
    redirect(BASE_URL . '/pengaturan/gdrive.php');
}

$redirectUri = BASE_URL . '/pengaturan/gdrive_callback.php';

try {
    require_once __DIR__ . '/../includes/GoogleDriveClient.php';
    $tokens = GoogleDriveClient::exchangeCodeForTokens($clientId, $clientSecret, $code, $redirectUri);

    if (empty($tokens['refresh_token'])) {
        setFlash('error', 'Google tidak mengirim refresh token. Ini biasanya terjadi bila akun ini sebelumnya sudah pernah memberi izin — coba cabut akses aplikasi ini di myaccount.google.com/permissions lalu hubungkan ulang.');
        redirect(BASE_URL . '/pengaturan/gdrive.php');
    }

    // Simpan client_secret + refresh_token dibungkus "penjaga" PHP (sama
    // seperti kredensial Service Account) — TIDAK disimpan sebagai .json
    // polos, demi keamanan.
    if (!is_dir(GDRIVE_CREDENTIAL_DIR)) mkdir(GDRIVE_CREDENTIAL_DIR, 0775, true);

    $stmtCur = $pdo->query("SELECT oauth_file FROM tbl_pengaturan_gdrive WHERE id = 1");
    $old = $stmtCur->fetch();
    $oldFile = $old['oauth_file'] ?? null;

    $payload = json_encode(['client_secret' => $clientSecret, 'refresh_token' => $tokens['refresh_token']]);
    $wrapped = "<?php http_response_code(403); exit('Akses ditolak'); ?>\n" . $payload;
    $newFile = 'oauth_' . time() . '.php';
    file_put_contents(GDRIVE_CREDENTIAL_DIR . $newFile, $wrapped);
    if ($oldFile && file_exists(GDRIVE_CREDENTIAL_DIR . $oldFile)) @unlink(GDRIVE_CREDENTIAL_DIR . $oldFile);

    $stmt = $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET auth_method='oauth', client_id=?, oauth_file=?, connected_email=?, last_error=NULL WHERE id=1");
    $stmt->execute([$clientId, $newFile, $tokens['email']]);

    setFlash('success', 'Akun Google berhasil dihubungkan' . ($tokens['email'] ? " ($tokens[email])" : '') . '. Jangan lupa isi ID Folder Drive dan aktifkan integrasinya.');
} catch (Throwable $e) {
    setFlash('error', 'Gagal menghubungkan akun Google: ' . $e->getMessage());
}

unset($_SESSION['gdrive_oauth_client_id'], $_SESSION['gdrive_oauth_client_secret']);
redirect(BASE_URL . '/pengaturan/gdrive.php');

