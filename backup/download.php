<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$file = safeBackupFilename($_GET['file'] ?? '');
$fullPath = $file ? BACKUP_DIR . $file : null;

if (!$file || !$fullPath || !file_exists($fullPath)) {
    http_response_code(404);
    die('File backup tidak ditemukan.');
}

header('Content-Description: File Transfer');
header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . filesize($fullPath));
header('Cache-Control: must-revalidate');
header('Pragma: public');
readfile($fullPath);
exit;

