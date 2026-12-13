<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');

header('Content-Type: application/json');

$tahun = trim($_GET['tahun'] ?? '');
if (!preg_match('/^\d{4}$/', $tahun)) {
    echo json_encode(['error' => 'Tahun tidak valid']);
    exit;
}

echo json_encode(['next' => nomorAgendaBerikutnya($pdo, 'tbl_surat_keluar_sp', $tahun)]);

