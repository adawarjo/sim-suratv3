<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();
csrfCheck();

$role = $_SESSION['user_level'] ?? 'staf';
$bolehKalender = bolehAksesModul($pdo, $role, 'surat_masuk')
    || bolehAksesModul($pdo, $role, 'surat_keluar')
    || bolehAksesModul($pdo, $role, 'surat_keluar_sp');
if (!$bolehKalender) {
    setFlash('error', 'Anda tidak memiliki akses ke Kalendar Persuratan.');
    redirect(BASE_URL . '/index.php');
}

$tahun = trim($_POST['tahun'] ?? date('Y'));
$bulan = trim($_POST['bulan'] ?? date('m'));
$jenis = trim($_POST['jenis'] ?? 'masuk');
$halaman = ($_POST['halaman'] ?? '') === 'agenda' ? 'agenda.php' : 'index.php';
if (!preg_match('/^\d{4}$/', $tahun) || (int)$tahun < 2000 || (int)$tahun > 2100) {
    setFlash('error', 'Tahun pembaruan hari libur tidak valid.');
    redirect(BASE_URL . '/kalender/' . $halaman);
}
if (!preg_match('/^(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('m');
if (!in_array($jenis, ['masuk', 'keluar', 'sppd'], true)) $jenis = 'masuk';
$kembali = BASE_URL . '/kalender/' . $halaman . '?bulan=' . rawurlencode($bulan)
    . '&tahun=' . rawurlencode($tahun);
if ($halaman === 'index.php') $kembali .= '&jenis=' . rawurlencode($jenis);

$apiUrl = 'https://indonesian-holidays.ahrulsyamil.com/holidays/' . rawurlencode($tahun) . '?type=national_holiday';
$respons = false;
$statusHttp = 0;
if (function_exists('curl_init')) {
    $curl = curl_init($apiUrl);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'SIM-Surat/1.41.0',
    ]);
    $respons = curl_exec($curl);
    $statusHttp = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
} else {
    $konteks = stream_context_create(['http' => [
        'method' => 'GET', 'timeout' => 20,
        'header' => "Accept: application/json\r\nUser-Agent: SIM-Surat/1.41.0\r\n",
        'ignore_errors' => true,
    ]]);
    $respons = @file_get_contents($apiUrl, false, $konteks);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $cocok)) {
        $statusHttp = (int)$cocok[1];
    }
}

if ($respons === false || $statusHttp < 200 || $statusHttp >= 300) {
    setFlash('error', 'Gagal mengambil data hari libur nasional. Periksa koneksi internet server dan coba lagi.');
    redirect($kembali);
}
$hasilApi = json_decode($respons, true);
if (!is_array($hasilApi) || !isset($hasilApi['data']) || !is_array($hasilApi['data'])) {
    setFlash('error', 'Format data hari libur dari sumber tidak valid. Data kalender tidak diubah.');
    redirect($kembali);
}

$liburPerTanggal = [];
foreach ($hasilApi['data'] as $item) {
    if (!is_array($item) || ($item['type'] ?? '') !== 'national_holiday') continue;
    $tanggal = (string)($item['date'] ?? '');
    $nama = trim((string)($item['name'] ?? ''));
    $tanggalObj = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal || $tanggalObj->format('Y') !== $tahun || $nama === '') continue;
    $liburPerTanggal[$tanggal][] = $nama;
}
if (count($liburPerTanggal) < 10) {
    setFlash('error', 'Data hari libur untuk tahun ' . clean($tahun) . ' belum lengkap dari sumber. Data kalender yang tersimpan tidak diubah.');
    redirect($kembali);
}

try {
    $pdo->beginTransaction();
    $stmtHapus = $pdo->prepare('DELETE FROM tbl_hari_libur_nasional WHERE tahun = ?');
    $stmtHapus->execute([(int)$tahun]);
    $stmtTambah = $pdo->prepare('INSERT INTO tbl_hari_libur_nasional (tanggal, tahun, nama) VALUES (?, ?, ?)');
    foreach ($liburPerTanggal as $tanggal => $daftarNama) {
        $stmtTambah->execute([$tanggal, (int)$tahun, implode(' / ', array_values(array_unique($daftarNama)))]);
    }
    $pdo->commit();
    setFlash('success', 'Data ' . count($liburPerTanggal) . ' tanggal hari libur nasional tahun ' . clean($tahun) . ' berhasil diperbarui.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    setFlash('error', 'Pembaruan gagal. Pastikan migrasi sql/migrations/v1.41.0_hari_libur_nasional.sql sudah dijalankan.');
}
redirect($kembali);

