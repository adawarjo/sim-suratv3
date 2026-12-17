<?php
// Jalankan dari cron server dengan PHP CLI. Jangan izinkan pemanggilan HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require_once __DIR__ . '/../config/config.php';

/** Pecah rentang otomatis yang dibuat versi cron sebelumnya menjadi baris satu nomor. */
function pecahRentangSkipOtomatis(PDO $pdo, $table) {
    $stmt = $pdo->prepare("SELECT id_surat, no_agenda, tahun, keterangan, tgl_surat, tgl_catat
        FROM `$table` WHERE BINARY isi = BINARY ?");
    $stmt->execute([SKIP_MARKER]);
    $penanda = $stmt->fetchAll();

    foreach ($penanda as $row) {
        if (strpos($row['keterangan'], 'Skip otomatis harian') === false
            || !preg_match('/^Nomor agenda (\d+)(?: s\.d\. (\d+))? sengaja dilewati/', $row['keterangan'], $cocok)) {
            continue;
        }

        $dari = (int)$cocok[1];
        $sampai = isset($cocok[2]) ? (int)$cocok[2] : $dari;
        if ($sampai <= $dari || $sampai - $dari > 1000) continue;

        $cekAgenda = $pdo->prepare("SELECT id_surat FROM `$table` WHERE tahun = ? AND no_agenda = ? LIMIT 1");
        $sisip = $pdo->prepare("INSERT INTO `$table`
            (no_agenda, tahun, tujuan, no_surat, isi, kode, tgl_surat, tgl_catat, file, keterangan, id_user)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $alasan = 'Skip otomatis harian';
        if (preg_match('/Alasan: (.+)$/', $row['keterangan'], $alasanCocok)) $alasan = $alasanCocok[1];

        for ($agenda = $dari; $agenda < $sampai; $agenda++) {
            $cekAgenda->execute([$row['tahun'], $agenda]);
            if ($cekAgenda->fetch()) continue;

            $ringkasan = "Nomor agenda $agenda sengaja dilewati. Alasan: $alasan";
            $sisip->execute([
                $agenda, $row['tahun'], '-', '-', SKIP_MARKER, '',
                $row['tgl_surat'], $row['tgl_catat'], '', $ringkasan, 0
            ]);
        }

        $alasanUjung = "Nomor agenda $sampai sengaja dilewati. Alasan: $alasan";
        $pdo->prepare("UPDATE `$table` SET keterangan = ? WHERE id_surat = ?")
            ->execute([$alasanUjung, $row['id_surat']]);
    }
}

$hariIni = date('Y-m-d');
$tahunAgenda = tahunAgendaAktif($pdo);
$modulSkip = [
    'surat_keluar' => ['table' => 'tbl_surat_keluar', 'label' => 'Surat Keluar'],
    'surat_keluar_sp' => ['table' => 'tbl_surat_keluar_sp', 'label' => 'Surat Keluar SPPD'],
];

foreach ($modulSkip as $modul => $cfg) {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT aktif, jumlah, terakhir_dijalankan FROM tbl_pengaturan_skip_otomatis WHERE modul = ? FOR UPDATE");
        $stmt->execute([$modul]);
        $setting = $stmt->fetch();

        // Normalisasi penanda rentang dari versi lama juga dijalankan ulang
        // dengan aman, termasuk bila skip hari ini sudah pernah diproses.
        pecahRentangSkipOtomatis($pdo, $cfg['table']);

        if (!$setting || !(int)$setting['aktif']) {
            $pdo->commit();
            echo $cfg['label'] . ": nonaktif atau belum dikonfigurasi; dilewati.\n";
            continue;
        }
        if (!empty($setting['terakhir_dijalankan']) && $setting['terakhir_dijalankan'] >= $hariIni) {
            $pdo->commit();
            echo $cfg['label'] . ": sudah diproses untuk $hariIni.\n";
            continue;
        }

        $jumlah = max(1, min(100, (int)$setting['jumlah']));
        $hasil = skipNomorAgendaPerBaris($pdo, $cfg['table'], $tahunAgenda, $jumlah, 'Skip otomatis harian (' . $hariIni . ')', 0);
        $upd = $pdo->prepare("UPDATE tbl_pengaturan_skip_otomatis SET terakhir_dijalankan = ? WHERE modul = ?");
        $upd->execute([$hariIni, $modul]);
        $pdo->commit();

        echo $cfg['label'] . ": skip agenda {$hasil['dari']}-{$hasil['sampai']} ($jumlah nomor), tahun $tahunAgenda.\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fwrite(STDERR, $cfg['label'] . ': gagal: ' . $e->getMessage() . "\n");
        exit(1);
    }
}

