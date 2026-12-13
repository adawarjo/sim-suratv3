<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$clientId = trim($_GET['client_id'] ?? '');
$clientSecret = trim($_GET['client_secret'] ?? '');

if (!$clientId || !$clientSecret) {
    setFlash('error', 'Isi Client ID dan Client Secret terlebih dahulu sebelum menghubungkan akun Google.');
    redirect(BASE_URL . '/pengaturan/gdrive.php');
}

// Simpan sementara di session (bukan database) untuk dipakai lagi saat
// Google redirect balik ke gdrive_callback.php — client_secret sengaja
// TIDAK dikirim lewat URL redirect_uri (tidak aman, bisa tersimpan di
// access log server).
$_SESSION['gdrive_oauth_client_id'] = $clientId;
$_SESSION['gdrive_oauth_client_secret'] = $clientSecret;

$redirectUri = BASE_URL . '/pengaturan/gdrive_callback.php';
require_once __DIR__ . '/../includes/GoogleDriveClient.php';
$authUrl = GoogleDriveClient::buildAuthUrl($clientId, $redirectUri);

header('Location: ' . $authUrl);
exit;

