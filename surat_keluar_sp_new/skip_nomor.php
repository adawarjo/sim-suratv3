<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'surat_keluar_sp');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/surat_keluar_sp_new/index.php');
csrfCheck();

$tahun = clean($_POST['tahun'] ?? date('Y'));
$jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
$keterangan = clean($_POST['keterangan'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');
$subKegiatan = strtoupper(trim($_POST['sub_kegiatan'] ?? ''));

if ($tahun === '' || !preg_match('/^\d{4}$/', $tahun)) {
    setFlash('error', 'Tahun tidak valid.');
    redirect(BASE_URL . '/surat_keluar_sp_new/index.php');
}

$tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggal);
if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
    setFlash('error', 'Tanggal surat tidak valid.');
    redirect(BASE_URL . '/surat_keluar_sp_new/index.php');
}

try {
    $semuaSub = $subKegiatan === 'SEMUA';
    $subKegiatanList = $semuaSub ? ['BUMD','DIST','TPAKD','PERT','ENERGI'] : [$subKegiatan];
    if (!$semuaSub && !in_array($subKegiatan, ['BUMD','DIST','TPAKD','PERT','ENERGI'], true)) throw new InvalidArgumentException('Sub kegiatan tidak valid.');
    $stmtNomor = $pdo->prepare("SELECT COALESCE(MAX(no_agenda), 0) + 1 FROM tbl_surat_keluar_sp_new WHERE tahun = ? AND sub_kegiatan = ?");
    $insert = $pdo->prepare("INSERT INTO tbl_surat_keluar_sp_new (no_agenda,tahun,tujuan,no_surat,isi,kode,sub_kegiatan,tgl_surat,tgl_catat,file,keterangan,id_user) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $rentang = [];
    $pdo->beginTransaction();
    foreach ($subKegiatanList as $sub) {
        $stmtNomor->execute([$tahun, $sub]);
        $dari = (int)$stmtNomor->fetchColumn();
        $sampai = $dari + $jumlah - 1;
        $rentang[$sub] = [$dari, $sampai];
        for ($agenda = $dari; $agenda <= $sampai; $agenda++) {
            $ringkasan = "Nomor agenda $agenda sengaja dilewati." . ($keterangan !== '' ? " Alasan: $keterangan" : '');
            $insert->execute([$agenda,$tahun,'-','-',SKIP_MARKER,'',$sub,$tanggal,date('Y-m-d'),'',$ringkasan,$_SESSION['user_id']]);
        }
    }
    $pdo->commit();
    if ($semuaSub) {
        $pesan = "$jumlah nomor agenda dilewati untuk masing-masing 5 sub kegiatan (total " . ($jumlah * 5) . " nomor) pada tahun $tahun.";
    } else {
        [$dari, $sampai] = $rentang[$subKegiatan];
        $pesan = $jumlah === 1 ? "Nomor $dari berhasil dilewati." : "Nomor $dari sampai $sampai berhasil dilewati ($jumlah nomor).";
        $pesan .= " Nomor berikutnya untuk $subKegiatan tahun $tahun: #" . ($sampai + 1) . '.';
    }
    setFlash('success', $pesan);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    setFlash('error', 'Gagal melewati nomor: ' . $e->getMessage());
}

redirect(BASE_URL . '/surat_keluar_sp_new/index.php');

