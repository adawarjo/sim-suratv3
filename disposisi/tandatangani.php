<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'disposisi');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/disposisi/index.php');
csrfCheck();

$id = (int)($_POST['id'] ?? 0);

if (!tteDisposisiAktif($pdo)) {
    setFlash('error', 'Tanda tangan elektronik disposisi sedang dinonaktifkan oleh Admin.');
    redirect(BASE_URL . '/disposisi/index.php');
}

// Level Admin (mis. Kepala Bagian) dan Kepala Instansi bisa menandatangani secara elektronik
if (!bisaTandaTanganDisposisi($_SESSION['user_level'] ?? '')) {
    setFlash('error', 'Hanya pejabat berwenang (Admin/Kepala Bagian atau Kepala Instansi) yang bisa menandatangani disposisi secara elektronik.');
    redirect(BASE_URL . '/disposisi/index.php');
}

if (!hasTandaTangan($pdo, $_SESSION['user_id'])) {
    setFlash('error', 'Anda belum mengunggah tanda tangan elektronik. Silakan unggah dulu lewat menu profil.');
    redirect(BASE_URL . '/users/tanda_tangan.php');
}

$stmt = $pdo->prepare("SELECT id_disposisi FROM tbl_disposisi WHERE id_disposisi = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    setFlash('error', 'Disposisi tidak ditemukan.');
    redirect(BASE_URL . '/disposisi/index.php');
}

$stmt = $pdo->prepare("UPDATE tbl_disposisi SET signed_by = ?, signed_at = NOW() WHERE id_disposisi = ?");
$stmt->execute([$_SESSION['user_id'], $id]);

setFlash('success', 'Disposisi berhasil ditandatangani secara elektronik.');
redirect($_POST['redirect'] ?? (BASE_URL . '/disposisi/cetak.php?id=' . $id));

