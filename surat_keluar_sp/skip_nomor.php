<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/surat_keluar_sp/index.php');
csrfCheck();

$tahun = clean($_POST['tahun'] ?? date('Y'));
$jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
$keterangan = clean($_POST['keterangan'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');

if ($tahun === '' || !preg_match('/^\d{4}$/', $tahun)) {
    setFlash('error', 'Tahun tidak valid.');
    redirect(BASE_URL . '/surat_keluar_sp/index.php');
}

$tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggal);
if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
    setFlash('error', 'Tanggal surat tidak valid.');
    redirect(BASE_URL . '/surat_keluar_sp/index.php');
}

try {
    $hasil = skipNomorAgenda($pdo, 'tbl_surat_keluar_sp', 'keluar', $tahun, $jumlah, $keterangan, $_SESSION['user_id'], $tanggal);
    $pesan = $jumlah === 1
        ? "Nomor {$hasil['dari']} berhasil dilewati."
        : "Nomor {$hasil['dari']} sampai {$hasil['sampai']} berhasil dilewati ({$jumlah} nomor).";
    $pesan .= " Nomor berikutnya untuk tahun {$tahun}: #{$hasil['berikutnya']}.";
    setFlash('success', $pesan);
} catch (Throwable $e) {
    setFlash('error', 'Gagal melewati nomor: ' . $e->getMessage());
}

redirect(BASE_URL . '/surat_keluar_sp/index.php');

