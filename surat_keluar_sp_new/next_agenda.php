<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');

header('Content-Type: application/json');

$tahun = trim($_GET['tahun'] ?? '');
$subKegiatan = strtoupper(trim($_GET['sub_kegiatan'] ?? ''));
if (!preg_match('/^\d{4}$/', $tahun)) {
    echo json_encode(['error' => 'Tahun tidak valid']);
    exit;
}

if (!in_array($subKegiatan, ['BUMD','DIST','TPAKD','PERT','ENERGI'], true)) {
    echo json_encode(['error' => 'Sub kegiatan tidak valid']);
    exit;
}
$stmt = $pdo->prepare("SELECT COALESCE(MAX(no_agenda), 0) + 1 FROM tbl_surat_keluar_sp_new WHERE tahun = ? AND sub_kegiatan = ?");
$stmt->execute([$tahun, $subKegiatan]);
echo json_encode(['next' => (int)$stmt->fetchColumn()]);

