<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();
header('Content-Type: application/json');

// GET dipakai (bukan hanya POST) karena dipanggil via fetch() dari halaman
// scan yang sudah dilindungi requireLogin(); tetap validasi CSRF token agar
// endpoint ini tidak bisa dipanggil dari luar aplikasi.
$tokenDikirim = $_GET['csrf_token'] ?? '';
if (!$tokenDikirim || !hash_equals($_SESSION['csrf_token'] ?? '', $tokenDikirim)) {
    echo json_encode(['ok' => false, 'message' => 'Sesi tidak valid, silakan muat ulang halaman.']);
    exit;
}

$kode = trim($_GET['kode'] ?? '');
if (!preg_match('/^(\d{4})-(\d+)$/', $kode, $m)) {
    echo json_encode(['ok' => false, 'message' => 'Format kode tidak valid.']);
    exit;
}
$tahun = $m[1];
$noAgenda = (int)$m[2];

$stmt = $pdo->prepare("SELECT id_surat, no_surat, asal_surat FROM tbl_surat_masuk WHERE tahun = ? AND no_agenda = ? LIMIT 1");
$stmt->execute([$tahun, $noAgenda]);
$surat = $stmt->fetch();

if (!$surat) {
    echo json_encode(['ok' => false, 'message' => "Surat masuk dengan Agenda #$noAgenda tahun $tahun tidak ditemukan."]);
    exit;
}

echo json_encode([
    'ok' => true,
    'redirect' => BASE_URL . '/disposisi/tambah.php?id_surat=' . $surat['id_surat'],
    'no_surat' => $surat['no_surat'],
    'asal_surat' => $surat['asal_surat'],
]);

