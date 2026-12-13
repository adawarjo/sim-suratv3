<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/disposisi/index.php');
csrfCheck();

if (!bisaTandaTanganDisposisi($_SESSION['user_level'] ?? '')) {
    setFlash('error', 'Hanya pejabat berwenang (Admin/Kepala Bagian atau Kepala Instansi) yang bisa membatalkan tanda tangan elektronik.');
    redirect(BASE_URL . '/disposisi/index.php');
}

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("UPDATE tbl_disposisi SET signed_by = NULL, signed_at = NULL WHERE id_disposisi = ?");
$stmt->execute([$id]);

setFlash('success', 'Tanda tangan elektronik pada disposisi ini telah dibatalkan.');
redirect($_POST['redirect'] ?? (BASE_URL . '/disposisi/index.php'));

