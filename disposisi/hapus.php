<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/disposisi/index.php');
csrfCheck();

$id = (int)($_POST['id'] ?? 0);
$pdo->prepare("DELETE FROM tbl_disposisi WHERE id_disposisi = ?")->execute([$id]);
setFlash('success', 'Disposisi berhasil dihapus.');
redirect(BASE_URL . '/disposisi/index.php');

