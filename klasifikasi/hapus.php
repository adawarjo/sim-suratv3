<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'klasifikasi');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/klasifikasi/index.php');
csrfCheck();
$id = (int)($_POST['id'] ?? 0);
$pdo->prepare("DELETE FROM tbl_klasifikasi WHERE id_klasifikasi = ?")->execute([$id]);
setFlash('success', 'Klasifikasi berhasil dihapus.');
redirect(BASE_URL . '/klasifikasi/index.php');

