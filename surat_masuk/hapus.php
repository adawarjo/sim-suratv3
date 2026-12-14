<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_masuk');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/surat_masuk/index.php');
csrfCheck();

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT file, gdrive_file_id FROM tbl_surat_masuk WHERE id_surat = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if ($row) {
    $pdo->prepare("DELETE FROM tbl_disposisi WHERE id_surat = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM tbl_agenda_surat_masuk WHERE id_surat = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM tbl_surat_masuk WHERE id_surat = ?")->execute([$id]);
    if ($row['file'] && file_exists(UPLOAD_MASUK . $row['file'])) @unlink(UPLOAD_MASUK . $row['file']);
    cobaHapusDariGdrive($pdo, $row['gdrive_file_id'] ?? null);
    setFlash('success', 'Surat masuk beserta disposisi terkait berhasil dihapus.');
} else {
    setFlash('error', 'Data tidak ditemukan.');
}
redirect(BASE_URL . '/surat_masuk/index.php');

