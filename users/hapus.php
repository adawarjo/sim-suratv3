<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/users/index.php');
csrfCheck();
$id = (int)($_POST['id'] ?? 0);
if ($id != $_SESSION['user_id']) {
    $pdo->prepare("DELETE FROM tbl_user WHERE id_user = ?")->execute([$id]);
    setFlash('success', 'User berhasil dihapus.');
} else {
    setFlash('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
}
redirect(BASE_URL . '/users/index.php');

