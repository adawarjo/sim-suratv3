<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/surat_keluar_sp_new/index.php');
csrfCheck();

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT file, gdrive_file_id FROM tbl_surat_keluar_sp_new WHERE id_surat = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if ($row) {
    $pdo->prepare("DELETE FROM tbl_surat_keluar_sp_new WHERE id_surat = ?")->execute([$id]);
    if ($row['file'] && file_exists(UPLOAD_KELUAR_SP . $row['file'])) @unlink(UPLOAD_KELUAR_SP . $row['file']);
    cobaHapusDariGdrive($pdo, $row['gdrive_file_id'] ?? null);
    setFlash('success', 'Surat Keluar SPPD berhasil dihapus.');
} else {
    setFlash('error', 'Data tidak ditemukan.');
}
redirect(BASE_URL . '/surat_keluar_sp_new/index.php');

