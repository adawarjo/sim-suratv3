<?php
/** Bersihkan input teks */
function clean($str) {
    return htmlspecialchars(trim($str ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Redirect helper */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/** Set flash message */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Ambil & hapus flash message */
function getFlash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Format tanggal ke Bahasa Indonesia: 06 September 2026 */
function tanggalIndo($tanggal, $withDay = false) {
    if (empty($tanggal) || $tanggal === '0000-00-00') return '-';
    $bulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $hariArr = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
    $ts = strtotime($tanggal);
    $hari = $hariArr[date('l', $ts)];
    $out = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withDay ? "$hari, $out" : $out;
}

/** Generate nomor agenda otomatis berikutnya untuk tabel tertentu, per tahun */
function nomorAgendaBerikutnya(PDO $pdo, $tabel, $tahun) {
    $stmt = $pdo->prepare("SELECT MAX(no_agenda) as mx FROM `$tabel` WHERE tahun = ?");
    $stmt->execute([$tahun]);
    $row = $stmt->fetch();
    return ((int)($row['mx'] ?? 0)) + 1;
}

/** Tahun agenda yang dipakai sebagai nilai awal formulir dan filter daftar. */
function tahunAgendaAktif(PDO $pdo) {
    try {
        $tahun = $pdo->query("SELECT tahun_aktif FROM tbl_pengaturan_nomor WHERE id = 1")->fetchColumn();
        if ($tahun && preg_match('/^\\d{4}$/', (string)$tahun)) return (string)$tahun;
    } catch (Throwable $e) {
        // Instalasi lama tetap memakai tahun kalender sampai migrasi dijalankan.
    }
    return date('Y');
}

/* ==========================================================
 *  FITUR "LEWATI NOMOR AGENDA" â€” TANPA TABEL TAMBAHAN
 * ==========================================================
 * Nomor yang sengaja dilewati (mis. sudah dipakai manual di buku
 * agenda fisik) dicatat dengan menyisipkan baris-baris "penanda" ke
 * tabel surat itu sendiri (tbl_surat_masuk/tbl_surat_keluar/
 * tbl_surat_keluar_sp) â€” memakai kolom yang SUDAH ADA, tanpa tabel
 * atau kolom baru apa pun. Setiap nomor agenda yang dilewati disimpan
 * sebagai satu baris penanda tersendiri.
 *   - `isi` diisi nilai penanda khusus (SKIP_MARKER) persis, sehingga
 *     baris ini bisa disaring dari daftar surat biasa, dashboard, dsb,
 *     dan mudah dikenali langsung dari isi surat.
 *   - `keterangan` diisi nomor agenda dan alasan skip.
 * Baris penanda ini otomatis tersembunyi dari semua tampilan daftar
 * surat normal (lihat filter `isi != SKIP_MARKER`), tapi TETAP bisa
 * diedit seperti surat biasa lewat form edit (mis. bila ternyata
 * nomor tsb ingin dipakai untuk surat sungguhan) â€” cukup buka lewat
 * widget "Riwayat Lewati Nomor Terakhir" di bawah tabel.
 */
define('SKIP_MARKER', '[DILEWATI]');

/**
 * Lewati (skip) sejumlah nomor agenda tanpa membuat data surat sungguhan.
 * $jenis: 'masuk' (kolom asal_surat/indeks/tgl_diterima) atau
 *         'keluar' (kolom tujuan/tgl_catat, dipakai juga untuk SPPD).
 * Mengembalikan array ['dari','sampai','jumlah','berikutnya'].
 */
function skipNomorAgenda(PDO $pdo, $sourceTable, $jenis, $tahun, $jumlah, $keterangan, $idUser, $tanggal = null) {
    $jumlah = max(1, (int)$jumlah);
    $dari = nomorAgendaBerikutnya($pdo, $sourceTable, $tahun);
    $sampai = $dari + $jumlah - 1;
    $today = date('Y-m-d');
    $tanggal = $tanggal ?: $today;

    if ($jenis === 'masuk') {
        $stmt = $pdo->prepare("INSERT INTO `$sourceTable`
            (no_agenda, tahun, no_surat, asal_surat, isi, kode, indeks, tgl_surat, tgl_diterima, file, keterangan, id_user)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    } else {
        $stmt = $pdo->prepare("INSERT INTO `$sourceTable`
            (no_agenda, tahun, tujuan, no_surat, isi, kode, tgl_surat, tgl_catat, file, keterangan, id_user)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    }

    for ($agenda = $dari; $agenda <= $sampai; $agenda++) {
        $ringkasan = "Nomor agenda $agenda sengaja dilewati.";
        if ($keterangan !== '') $ringkasan .= " Alasan: $keterangan";

        if ($jenis === 'masuk') {
            $stmt->execute([$agenda, $tahun, '-', '-', SKIP_MARKER, '', '', $tanggal, $tanggal, '', $ringkasan, $idUser]);
        } else {
            $stmt->execute([$agenda, $tahun, '-', '-', SKIP_MARKER, '', $tanggal, $today, '', $ringkasan, $idUser]);
        }
    }

    return ['dari' => $dari, 'sampai' => $sampai, 'jumlah' => $jumlah, 'berikutnya' => $sampai + 1];
}

/** Skip otomatis: simpan satu baris penanda untuk setiap nomor agenda. */
function skipNomorAgendaPerBaris(PDO $pdo, $sourceTable, $tahun, $jumlah, $keterangan, $idUser = 0) {
    $jumlah = max(1, (int)$jumlah);
    $dari = nomorAgendaBerikutnya($pdo, $sourceTable, $tahun);
    $sampai = $dari + $jumlah - 1;
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("INSERT INTO `$sourceTable`
        (no_agenda, tahun, tujuan, no_surat, isi, kode, tgl_surat, tgl_catat, file, keterangan, id_user)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)");

    for ($agenda = $dari; $agenda <= $sampai; $agenda++) {
        $ringkasan = "Nomor agenda $agenda sengaja dilewati.";
        if ($keterangan !== '') $ringkasan .= " Alasan: $keterangan";
        $stmt->execute([$agenda, $tahun, '-', '-', SKIP_MARKER, '', $today, $today, '', $ringkasan, $idUser]);
    }

    return ['dari' => $dari, 'sampai' => $sampai, 'jumlah' => $jumlah, 'berikutnya' => $sampai + 1];
}

/** Pecah penanda skip lama yang masih menyimpan satu rentang ke beberapa baris. */
function normalisasiRentangSkipLama(PDO $pdo, $sourceTable) {
    $tabelValid = ['tbl_surat_masuk', 'tbl_surat_keluar', 'tbl_surat_keluar_sp', 'tbl_surat_keluar_sp_new'];
    if (!in_array($sourceTable, $tabelValid, true)) return;

    $punyaTransaksi = $pdo->inTransaction();
    if (!$punyaTransaksi) $pdo->beginTransaction();

    try {
        $kolomTanggal = $sourceTable === 'tbl_surat_masuk'
            ? 'tgl_diterima, NULL AS tgl_catat'
            : 'NULL AS tgl_diterima, tgl_catat';
        $stmt = $pdo->prepare("SELECT id_surat, no_agenda, tahun, keterangan, id_user, tgl_surat, $kolomTanggal
            FROM `$sourceTable` WHERE BINARY isi = BINARY ? FOR UPDATE");
        $stmt->execute([SKIP_MARKER]);
        $penanda = $stmt->fetchAll();

        foreach ($penanda as $row) {
            if (!preg_match('/^Nomor agenda (\d+) s\.d\. (\d+) sengaja dilewati/', $row['keterangan'], $cocok)) continue;
            $dari = (int)$cocok[1];
            $sampai = (int)$cocok[2];
            if ($sampai <= $dari || $sampai - $dari > 1000) continue;

            $alasan = '';
            if (preg_match('/Alasan: (.+)$/', $row['keterangan'], $alasanCocok)) $alasan = $alasanCocok[1];
            $cekAgenda = $pdo->prepare("SELECT id_surat FROM `$sourceTable` WHERE tahun = ? AND no_agenda = ? LIMIT 1");

            if ($sourceTable === 'tbl_surat_masuk') {
                $insert = $pdo->prepare("INSERT INTO `$sourceTable`
                    (no_agenda, tahun, no_surat, asal_surat, isi, kode, indeks, tgl_surat, tgl_diterima, file, keterangan, id_user)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            } else {
                $insert = $pdo->prepare("INSERT INTO `$sourceTable`
                    (no_agenda, tahun, tujuan, no_surat, isi, kode, tgl_surat, tgl_catat, file, keterangan, id_user)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            }

            for ($agenda = $dari; $agenda < $sampai; $agenda++) {
                $cekAgenda->execute([$row['tahun'], $agenda]);
                if ($cekAgenda->fetch()) continue;

                $ringkasan = "Nomor agenda $agenda sengaja dilewati.";
                if ($alasan !== '') $ringkasan .= " Alasan: $alasan";
                if ($sourceTable === 'tbl_surat_masuk') {
                    $insert->execute([$agenda, $row['tahun'], '-', '-', SKIP_MARKER, '', '', $row['tgl_surat'], $row['tgl_diterima'], '', $ringkasan, $row['id_user']]);
                } else {
                    $insert->execute([$agenda, $row['tahun'], '-', '-', SKIP_MARKER, '', $row['tgl_surat'], $row['tgl_catat'], '', $ringkasan, $row['id_user']]);
                }
            }

            $keteranganUjung = "Nomor agenda $sampai sengaja dilewati.";
            if ($alasan !== '') $keteranganUjung .= " Alasan: $alasan";
            $pdo->prepare("UPDATE `$sourceTable` SET keterangan = ? WHERE id_surat = ?")
                ->execute([$keteranganUjung, $row['id_surat']]);
        }

        if (!$punyaTransaksi) $pdo->commit();
    } catch (Throwable $e) {
        if (!$punyaTransaksi && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Ambil riwayat skip manual maupun otomatis, diurutkan dari tanggal terbaru. */
function riwayatSkipNomor(PDO $pdo, $sourceTable, $limit = 5, $offset = 0) {
    normalisasiRentangSkipLama($pdo, $sourceTable);
    $urutanSubKegiatan = $sourceTable === 'tbl_surat_keluar_sp_new' ? 's.sub_kegiatan ASC, ' : '';
    $stmt = $pdo->prepare("SELECT s.*, u.nama as nama_user FROM `$sourceTable` s
        LEFT JOIN tbl_user u ON u.id_user = s.id_user
        WHERE BINARY s.isi = BINARY ?
        ORDER BY $urutanSubKegiatan s.tahun DESC, s.tgl_surat DESC, s.no_agenda DESC
        LIMIT " . (int)$limit . " OFFSET " . (int)$offset);
    $stmt->execute([SKIP_MARKER]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        if ((int)$row['id_user'] === 0 && empty($row['nama_user'])) {
            $row['nama_user'] = 'Sistem';
        }
    }
    unset($row);
    return $rows;
}

/** Klausa SQL siap pakai untuk menyaring baris penanda skip dari daftar surat biasa */
function whereBukanSkipMarker() {
    return "isi != " . "'" . SKIP_MARKER . "'";
}

/** True jika sebuah baris surat adalah penanda "lewati nomor" (dikenali dari isi persis SKIP_MARKER) */
function isSkippedSurat($isi) {
    return trim((string)$isi) === SKIP_MARKER;
}

/** Badge warna berdasarkan sifat disposisi */
function sifatBadge($sifat) {
    $map = [
        'Sangat Segera' => 'bg-red-100 text-red-700 ring-red-600/20',
        'Segera'        => 'bg-orange-100 text-orange-700 ring-orange-600/20',
        'Penting'       => 'bg-amber-100 text-amber-700 ring-amber-600/20',
        'Rahasia'       => 'bg-purple-100 text-purple-700 ring-purple-600/20',
        'Biasa'         => 'bg-slate-100 text-slate-700 ring-slate-600/20',
    ];
    $cls = $map[$sifat] ?? 'bg-slate-100 text-slate-700 ring-slate-600/20';
    return "<span class=\"inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset $cls\">" . clean($sifat) . "</span>";
}

/** Badge status disposisi (Proses / Selesai / Terlambat) */
function statusDisposisiBadge($status, $batasWaktu) {
    $today = date('Y-m-d');
    if ($status === 'Selesai') {
        return '<span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20"><i class="fa-solid fa-circle-check"></i> Selesai</span>';
    }
    if ($batasWaktu < $today) {
        return '<span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20"><i class="fa-solid fa-triangle-exclamation"></i> Terlambat</span>';
    }
    return '<span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-600/20"><i class="fa-solid fa-hourglass-half"></i> Proses</span>';
}

/** Upload file pendukung, kembalikan nama file baru atau '' jika tidak ada file */
function uploadFile($inputName, $destFolder, $prefix = '') {
    if (empty($_FILES[$inputName]['name'])) return '';
    if ($_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) return '';

    $allowed = ['pdf','jpg','jpeg','png','doc','docx','xls','xlsx'];
    $ext = strtolower(pathinfo($_FILES[$inputName]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return '';

    if (!is_dir($destFolder)) mkdir($destFolder, 0775, true);
    $newName = $prefix . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    move_uploaded_file($_FILES[$inputName]['tmp_name'], $destFolder . $newName);
    return $newName;
}

/** Tentukan MIME type sederhana berdasarkan ekstensi file (untuk upload ke Google Drive) */
function mimeTypeFromExt($ext) {
    $map = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
    ];
    return $map[strtolower($ext)] ?? 'application/octet-stream';
}

/**
 * Upload file ke server LOKAL seperti biasa (uploadFile()), lalu â€” bila
 * integrasi Google Drive aktif â€” coba cadangkan juga ke Drive secara
 * best-effort. Selalu mengembalikan array lengkap; jika Drive gagal/
 * nonaktif, field gdrive_file_id/gdrive_link tetap null tanpa mengganggu
 * penyimpanan lokal yang sudah berhasil.
 *
 * Bila opsi "Hanya Simpan di Google Drive" AKTIF dan upload ke Drive
 * BERHASIL, file fisik di server dihapus (hemat ruang hosting) â€” kolom
 * `file` di database TETAP diisi nama file aslinya (untuk keperluan
 * ikon/nama tampilan), halaman detail otomatis memeriksa keberadaan
 * fisik file sebelum menampilkan tautan lokal. Sebagai jaring pengaman,
 * bila upload ke Drive GAGAL, file lokal SELALU tetap disimpan â€” tidak
 * pernah menghapus satu-satunya salinan yang ada.
 *
 * @return array{file: string, gdrive_file_id: ?string, gdrive_link: ?string}
 */
function uploadFileWithGdrive(PDO $pdo, $inputName, $destFolder, $prefix = '') {
    $fileName = uploadFile($inputName, $destFolder, $prefix);
    $result = ['file' => $fileName, 'gdrive_file_id' => null, 'gdrive_link' => null];

    if ($fileName !== '') {
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $localPath = $destFolder . $fileName;
        $gdrive = cobaUploadKeGdrive($pdo, $localPath, $fileName, mimeTypeFromExt($ext));
        if ($gdrive) {
            $result['gdrive_file_id'] = $gdrive['id'];
            $result['gdrive_link'] = $gdrive['link'];

            $cfg = getPengaturanGdrive($pdo);
            if ($cfg['only_gdrive'] && file_exists($localPath)) {
                @unlink($localPath);
            }
        }
    }
    return $result;
}

/** Ambil ekstensi ikon file berdasarkan nama file */
function fileIcon($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $map = [
        'pdf' => 'fa-file-pdf text-red-500', 'doc' => 'fa-file-word text-blue-500', 'docx' => 'fa-file-word text-blue-500',
        'xls' => 'fa-file-excel text-green-500', 'xlsx' => 'fa-file-excel text-green-500',
        'jpg' => 'fa-file-image text-purple-500', 'jpeg' => 'fa-file-image text-purple-500', 'png' => 'fa-file-image text-purple-500',
    ];
    return $map[$ext] ?? 'fa-file text-slate-400';
}

/**
 * Potong teks dengan aman tanpa memaksa ekstensi mbstring harus aktif
 * (beberapa hosting mematikannya). Pakai mb_strimwidth bila tersedia
 * (lebih akurat untuk karakter multi-byte), fallback ke substr biasa.
 */
function truncateText($text, $length = 120, $suffix = '...') {
    $text = (string)$text;
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $length, $suffix);
    }
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . $suffix;
}

/* ==========================================================
 *  PENGATURAN TEMA WARNA
 * ========================================================== */

/**
 * Daftar preset warna tema yang bisa dipilih tiap user. Setiap preset
 * menyediakan skala warna 50/100/500/600/700/800 yang dipakai untuk
 * mengganti palet "brand" Tailwind secara dinamis (lihat header.php),
 * sehingga sidebar, tombol, badge, dsb otomatis ikut berubah warna
 * tanpa perlu mengubah class di setiap halaman.
 */
function themePresets() {
    return [
        'indigo'  => ['label' => 'Indigo',  50=>'#eef2ff', 100=>'#e0e7ff', 500=>'#6366f1', 600=>'#4f46e5', 700=>'#4338ca', 800=>'#3730a3'],
        'blue'    => ['label' => 'Biru',    50=>'#eff6ff', 100=>'#dbeafe', 500=>'#3b82f6', 600=>'#2563eb', 700=>'#1d4ed8', 800=>'#1e40af'],
        'emerald' => ['label' => 'Hijau Emerald', 50=>'#ecfdf5', 100=>'#d1fae5', 500=>'#10b981', 600=>'#059669', 700=>'#047857', 800=>'#065f46'],
        'teal'    => ['label' => 'Teal',    50=>'#f0fdfa', 100=>'#ccfbf1', 500=>'#14b8a6', 600=>'#0d9488', 700=>'#0f766e', 800=>'#115e59'],
        'violet'  => ['label' => 'Ungu',    50=>'#f5f3ff', 100=>'#ede9fe', 500=>'#8b5cf6', 600=>'#7c3aed', 700=>'#6d28d9', 800=>'#5b21b6'],
        'rose'    => ['label' => 'Merah Muda', 50=>'#fff1f2', 100=>'#ffe4e6', 500=>'#f43f5e', 600=>'#e11d48', 700=>'#be123c', 800=>'#9f1239'],
        'amber'   => ['label' => 'Kuning Amber', 50=>'#fffbeb', 100=>'#fef3c7', 500=>'#f59e0b', 600=>'#d97706', 700=>'#b45309', 800=>'#92400e'],
        'slate'   => ['label' => 'Abu Profesional', 50=>'#f8fafc', 100=>'#f1f5f9', 500=>'#64748b', 600=>'#475569', 700=>'#334155', 800=>'#1e293b'],
    ];
}

/** Ambil kode tema tersimpan milik user (default 'indigo' bila belum pernah diatur) */
function getUserTheme(PDO $pdo, $idUser) {
    if (!$idUser) return 'indigo';
    $stmt = $pdo->prepare("SELECT theme_color FROM tbl_user_settings WHERE id_user = ?");
    $stmt->execute([$idUser]);
    $row = $stmt->fetch();
    $key = $row['theme_color'] ?? 'indigo';
    return array_key_exists($key, themePresets()) ? $key : 'indigo';
}

/** Ambil palet warna (array hex 50/100/500/600/700/800) untuk kode tema tertentu */
function getThemePalette($key) {
    $presets = themePresets();
    return $presets[$key] ?? $presets['indigo'];
}

/* ==========================================================
 *  TANDA TANGAN ELEKTRONIK
 * ========================================================== */

/** Ambil nama file tanda tangan milik user, atau null jika belum ada */
function getTandaTanganFile(PDO $pdo, $idUser) {
    $stmt = $pdo->prepare("SELECT file_ttd FROM tbl_ttd WHERE id_user = ?");
    $stmt->execute([$idUser]);
    $row = $stmt->fetch();
    return $row ? $row['file_ttd'] : null;
}

/** True jika user sudah punya file tanda tangan elektronik tersimpan */
function hasTandaTangan(PDO $pdo, $idUser) {
    $file = getTandaTanganFile($pdo, $idUser);
    return $file && file_exists(UPLOAD_TTD . $file);
}

/** TTE disposisi aktif secara default agar instalasi lama tetap berjalan. */
function tteDisposisiAktif(PDO $pdo) {
    try {
        $stmt = $pdo->query("SELECT aktif FROM tbl_pengaturan_tte WHERE id = 1");
        $row = $stmt->fetch();
        return $row === false ? true : (bool)$row['aktif'];
    } catch (Throwable $e) {
        return true;
    }
}

/* ==========================================================
 *  MODUL LAPORAN
 * ========================================================== */

/** Label tampilan untuk tiap jenis laporan */
function labelJenisLaporan($jenis) {
    $labels = [
        'surat_masuk'          => 'Surat Masuk',
        'surat_keluar'         => 'Surat Keluar',
        'surat_keluar_sp'      => 'Surat Keluar SPPD',
        'disposisi'            => 'Disposisi',
        'surat_masuk_disposisi' => 'Surat Masuk & Isi Disposisi',
    ];
    return $labels[$jenis] ?? 'Surat Masuk';
}

/**
 * Ambil data laporan dalam struktur baris yang SERAGAM untuk semua jenis
 * (no_agenda, no_surat, pihak, perihal, tanggal, kode/sifat/status, dan
 * isi_disposisi/disposisi_tujuan khusus jenis gabungan), dipakai bersama
 * oleh halaman preview (laporan/index.php) dan export PDF
 * (laporan/export_pdf.php) agar hasilnya selalu konsisten.
 */
function ambilDataLaporan(PDO $pdo, $jenis, $tahun, $bulan) {
    $params = [$tahun];
    $bulanCond = '';

    if ($jenis === 'surat_keluar' || $jenis === 'surat_keluar_sp') {
        $table = $jenis === 'surat_keluar' ? 'tbl_surat_keluar' : 'tbl_surat_keluar_sp';
        $sql = "SELECT no_agenda, no_surat, tujuan AS pihak, isi AS perihal, tgl_surat AS tanggal, kode, NULL AS sifat, NULL AS status, NULL AS isi_disposisi, NULL AS disposisi_tujuan
                FROM `$table` WHERE tahun = ? AND " . whereBukanSkipMarker();
        if ($bulan) { $sql .= " AND MONTH(tgl_surat) = ?"; $params[] = $bulan; }
        $sql .= " ORDER BY no_agenda ASC";
    } elseif ($jenis === 'disposisi') {
        $sql = "SELECT sm.no_agenda, sm.no_surat, d.tujuan AS pihak, d.isi_disposisi AS perihal, d.batas_waktu AS tanggal, NULL AS kode, d.sifat, d.status, NULL AS isi_disposisi, NULL AS disposisi_tujuan
                FROM tbl_disposisi d LEFT JOIN tbl_surat_masuk sm ON sm.id_surat = d.id_surat
                WHERE d.tahun = ?";
        if ($bulan) { $sql .= " AND MONTH(d.batas_waktu) = ?"; $params[] = $bulan; }
        $sql .= " ORDER BY d.id_disposisi ASC";
    } elseif ($jenis === 'surat_masuk_disposisi') {
        // Gabungan: surat masuk BESERTA isi disposisinya (hanya surat yang
        // sudah punya disposisi â€” 1 baris per disposisi, karena satu surat
        // bisa didisposisikan ke lebih dari satu tujuan/pejabat).
        $sql = "SELECT sm.no_agenda, sm.no_surat, sm.asal_surat AS pihak, sm.isi AS perihal, sm.tgl_diterima AS tanggal, sm.kode, d.sifat, d.status, d.isi_disposisi, d.tujuan AS disposisi_tujuan
                FROM tbl_surat_masuk sm
                INNER JOIN tbl_disposisi d ON d.id_surat = sm.id_surat
                WHERE sm.tahun = ? AND sm." . whereBukanSkipMarker();
        if ($bulan) { $sql .= " AND MONTH(sm.tgl_diterima) = ?"; $params[] = $bulan; }
        $sql .= " ORDER BY sm.no_agenda ASC, d.id_disposisi ASC";
    } else { // surat_masuk (default)
        $sql = "SELECT no_agenda, no_surat, asal_surat AS pihak, isi AS perihal, tgl_diterima AS tanggal, kode, NULL AS sifat, NULL AS status, NULL AS isi_disposisi, NULL AS disposisi_tujuan
                FROM tbl_surat_masuk WHERE tahun = ? AND " . whereBukanSkipMarker();
        if ($bulan) { $sql .= " AND MONTH(tgl_diterima) = ?"; $params[] = $bulan; }
        $sql .= " ORDER BY no_agenda ASC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Konversi teks UTF-8 dari database menjadi encoding yang aman untuk FPDF (Latin-1) */
function pdfText($str) {
    $str = (string)$str;
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $str);
    return $converted !== false ? $converted : $str;
}
/**
 * Bangun URL aset statis (CSS/JS) lokal dengan "stempel versi" (?v=X.Y.Z)
 * di ujungnya, berdasarkan APP_VERSION. Ini disebut cache busting: begitu
 * versi aplikasi naik, URL file ikut berubah, sehingga browser MAUPUN
 * cache di level hosting (banyak shared hosting/LiteSpeed mengaktifkan
 * browser-caching agresif secara default lewat .htaccess) dipaksa
 * mengambil file baru â€” tidak lagi bergantung pada kadaluarsa cache yang
 * tidak bisa kita kontrol dari sisi aplikasi.
 */
function assetUrl($path) {
    return BASE_URL . $path . '?v=' . APP_VERSION;
}

/* ==========================================================
 *  PENGATURAN MARGIN CETAK
 * ========================================================== */

/**
 * Ambil pengaturan margin cetak disposisi (dalam cm). Mengembalikan nilai
 * default (0.7cm semua sisi) bila baris pengaturan belum ada di database
 * sama sekali (mis. sebelum migrasi v1.18.0 dijalankan), agar halaman
 * cetak tidak error meski tabelnya belum ada/kosong.
 */
function getPengaturanCetak(PDO $pdo) {
    $default = ['margin_atas' => 0.70, 'margin_bawah' => 0.70, 'margin_kiri' => 0.70, 'margin_kanan' => 0.70];
    try {
        $row = $pdo->query("SELECT margin_atas, margin_bawah, margin_kiri, margin_kanan FROM tbl_pengaturan_cetak WHERE id = 1")->fetch();
        if (!$row) return $default;
        return [
            'margin_atas'  => (float)$row['margin_atas'],
            'margin_bawah' => (float)$row['margin_bawah'],
            'margin_kiri'  => (float)$row['margin_kiri'],
            'margin_kanan' => (float)$row['margin_kanan'],
        ];
    } catch (Throwable $e) {
        return $default; // Tabel belum ada (instalasi lama belum migrasi) â€” pakai default
    }
}

/* ==========================================================
 *  INTEGRASI GOOGLE DRIVE
 * ========================================================== */

/** Ambil pengaturan Google Drive tersimpan (default: nonaktif bila tabel belum ada/kosong) */
function getPengaturanGdrive(PDO $pdo) {
    $default = [
        'enabled' => false, 'only_gdrive' => false, 'auth_method' => 'oauth', 'folder_id' => null,
        'credential_file' => null, 'client_id' => null, 'oauth_file' => null,
        'connected_email' => null, 'last_error' => null,
    ];
    try {
        $row = $pdo->query("SELECT enabled, only_gdrive, auth_method, folder_id, credential_file, client_id, oauth_file, connected_email, last_error FROM tbl_pengaturan_gdrive WHERE id = 1")->fetch();
        if (!$row) return $default;
        return [
            'enabled' => (bool)$row['enabled'],
            'only_gdrive' => (bool)$row['only_gdrive'],
            'auth_method' => $row['auth_method'] ?: 'oauth',
            'folder_id' => $row['folder_id'],
            'credential_file' => $row['credential_file'],
            'client_id' => $row['client_id'],
            'oauth_file' => $row['oauth_file'],
            'connected_email' => $row['connected_email'],
            'last_error' => $row['last_error'],
        ];
    } catch (Throwable $e) {
        return $default;
    }
}

/**
 * Bangun instance GoogleDriveClient sesuai metode otentikasi yang
 * dikonfigurasi (oauth / service_account). Melempar Exception dengan
 * pesan jelas bila pengaturan belum lengkap.
 */
function buildGdriveClient(array $cfg): GoogleDriveClient {
    require_once __DIR__ . '/GoogleDriveClient.php';

    if ($cfg['auth_method'] === 'oauth') {
        if (!$cfg['client_id'] || !$cfg['oauth_file']) {
            throw new Exception('Pengaturan OAuth belum lengkap â€” hubungkan akun Google terlebih dahulu.');
        }
        $raw = file_get_contents(GDRIVE_CREDENTIAL_DIR . $cfg['oauth_file']);
        if (str_starts_with(trim($raw), '<?php')) {
            $nl = strpos($raw, "\n");
            $raw = $nl !== false ? substr($raw, $nl + 1) : '';
        }
        $data = json_decode($raw, true);
        if (!$data || empty($data['client_secret']) || empty($data['refresh_token'])) {
            throw new Exception('File token OAuth tidak valid atau rusak â€” hubungkan ulang akun Google.');
        }
        return GoogleDriveClient::withOAuth($cfg['client_id'], $data['client_secret'], $data['refresh_token'], $cfg['folder_id']);
    }

    if (!$cfg['credential_file']) {
        throw new Exception('Kredensial Service Account belum diunggah.');
    }
    return GoogleDriveClient::withServiceAccount(GDRIVE_CREDENTIAL_DIR . $cfg['credential_file'], $cfg['folder_id']);
}

/**
 * Coba upload file ke Google Drive secara best-effort â€” TIDAK PERNAH
 * melempar exception ke pemanggil (form tambah/edit surat tetap berhasil
 * disimpan meski Drive gagal/nonaktif). Mengembalikan null bila gagal
 * atau fitur nonaktif, atau array ['id'=>..,'link'=>..] bila berhasil.
 */
function cobaUploadKeGdrive(PDO $pdo, string $localFilePath, string $fileName, string $mimeType) {
    $cfg = getPengaturanGdrive($pdo);
    if (!$cfg['enabled'] || !$cfg['folder_id']) return null;

    try {
        $client = buildGdriveClient($cfg);
        $result = $client->uploadFile($localFilePath, $fileName, $mimeType);
        $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET last_error = NULL WHERE id = 1")->execute();
        return $result;
    } catch (Throwable $e) {
        // Simpan pesan error terakhir supaya admin bisa lihat di halaman
        // Pengaturan Google Drive, tapi JANGAN hentikan proses simpan surat.
        $pdo->prepare("UPDATE tbl_pengaturan_gdrive SET last_error = ? WHERE id = 1")->execute([substr($e->getMessage(), 0, 500)]);
        return null;
    }
}

/**
 * Coba hapus file dari Google Drive secara best-effort â€” TIDAK PERNAH
 * melempar exception ke pemanggil (proses hapus/edit surat di server
 * TETAP berhasil meski hapus di Drive gagal, mis. token kedaluwarsa,
 * file sudah terhapus manual sebelumnya, dsb). Dipanggil saat surat
 * dihapus, atau saat lampirannya diganti dengan file baru.
 */
function cobaHapusDariGdrive(PDO $pdo, ?string $gdriveFileId) {
    if (!$gdriveFileId) return;
    $cfg = getPengaturanGdrive($pdo);
    if (!$cfg['enabled']) return;

    try {
        $client = buildGdriveClient($cfg);
        $client->deleteFile($gdriveFileId);
    } catch (Throwable $e) {
        // Diamkan â€” kegagalan hapus di Drive tidak boleh mengganggu proses
        // hapus/edit surat yang sedang berjalan. File lokal sudah pasti
        // terhapus terlepas dari hasil ini.
    }
}

/* ==========================================================
 *  LOG AKTIVITAS USER
 * ========================================================== */

/**
 * Ambil alamat IP klien. Mengutamakan REMOTE_ADDR (nilai yang bisa
 * dipercaya, tidak bisa dipalsukan klien) â€” header semacam X-Forwarded-For
 * TIDAK dipakai karena bisa dipalsukan bebas oleh siapa pun tanpa proxy
 * tepercaya yang mengatur ulang header tersebut, dan aplikasi ini tidak
 * (belum) berada di belakang reverse proxy yang terverifikasi.
 */
function getClientIp() {
    return $_SERVER['REMOTE_ADDR'] ?? '-';
}

/**
 * Cek apakah pencatatan Log Aktivitas sedang aktif. Default AKTIF (fail-open)
 * bila tabel pengaturan belum ada (instalasi lama belum migrasi) â€” sesuai
 * perilaku sebelum toggle ini ada.
 */
function logAktivitasAktif(PDO $pdo) {
    try {
        $row = $pdo->query("SELECT enabled FROM tbl_pengaturan_log WHERE id = 1")->fetch();
        if (!$row) return true;
        return (bool)$row['enabled'];
    } catch (Throwable $e) {
        return true;
    }
}

/**
 * Catat aktivitas user ke tbl_log_aktivitas â€” dipanggil otomatis dari
 * requireModuleAccess() setiap kali user berhasil mengakses sebuah modul.
 * Dibuat best-effort (dibungkus try/catch): kegagalan mencatat log TIDAK
 * BOLEH menghentikan/mengganggu penggunaan aplikasi sama sekali.
 */
function catatLogAktivitas(PDO $pdo, $modul) {
    if (empty($_SESSION['user_id'])) return;
    if (!logAktivitasAktif($pdo)) return;
    try {
        $stmt = $pdo->prepare("INSERT INTO tbl_log_aktivitas (id_user, username, nama, ip_address, modul, url) VALUES (?,?,?,?,?,?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $_SESSION['username'] ?? null,
            $_SESSION['user_nama'] ?? null,
            getClientIp(),
            $modul,
            $_SERVER['REQUEST_URI'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Tabel belum ada (belum migrasi) atau error lain -> abaikan diam-diam
    }
}

/* ==========================================================
 *  RIWAYAT VERSI (parser CHANGELOG.md)
 * ========================================================== */

/** Format inline markdown sederhana: **bold**, `code`, [teks](url) */
function formatInlineMarkdown($text) {
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
    $text = preg_replace('/`([^`]+?)`/', '<code class="bg-slate-100 text-brand-700 px-1 py-0.5 rounded text-[11px]">$1</code>', $text);
    $text = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2" target="_blank" rel="noopener" class="text-brand-600 hover:underline">$1</a>', $text);
    return $text;
}

/**
 * Parser Markdown RINGAN, dibuat khusus mengikuti format CHANGELOG.md
 * aplikasi ini (## [versi] - Judul, ### Subjudul, - bullet, > catatan, ---
 * pemisah) â€” BUKAN parser Markdown umum. Dipakai oleh menu Riwayat Versi
 * agar isi CHANGELOG.md tampil rapi tanpa perlu library Markdown eksternal.
 */
function renderChangelogHtml($markdown) {
    $labelBadge = [
        'Added' => ['Ditambahkan', 'bg-emerald-100 text-emerald-700'],
        'Changed' => ['Diubah', 'bg-blue-100 text-blue-700'],
        'Fixed' => ['Diperbaiki', 'bg-amber-100 text-amber-700'],
        'Security' => ['Keamanan', 'bg-red-100 text-red-700'],
        'Notes' => ['Catatan', 'bg-slate-200 text-slate-600'],
        'Removed' => ['Dihapus', 'bg-red-100 text-red-700'],
    ];

    $lines = explode("\n", str_replace("\r\n", "\n", $markdown));
    $html = '';
    $listOpen = false;
    $bulletBuffer = '';
    $cardOpen = false;

    foreach ($lines as $line) {
        $t = rtrim($line);
        $tTrim = trim($t);

        // Header versi: ## [1.2.3] - Judul
        if (preg_match('/^## \[([^\]]+)\]\s*-\s*(.+)$/', $t, $m)) {
            if ($listOpen) {
                if ($bulletBuffer !== '') { $html .= '<li class="mb-1.5">' . formatInlineMarkdown(trim($bulletBuffer)) . '</li>'; $bulletBuffer = ''; }
                $html .= '</ul>'; $listOpen = false;
            }
            if ($cardOpen) $html .= '</div>';
            $html .= '<div class="card p-5 mb-4">';
            $html .= '<div class="flex items-center gap-2 mb-3 flex-wrap">';
            $html .= '<span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-bold bg-brand-600 text-white whitespace-nowrap">v' . htmlspecialchars($m[1]) . '</span>';
            $html .= '<h3 class="font-semibold text-slate-800">' . formatInlineMarkdown($m[2]) . '</h3>';
            $html .= '</div>';
            $cardOpen = true;
            continue;
        }

        // Subjudul: ### Added / Changed / Fixed / dst
        if (preg_match('/^### (.+)$/', $t, $m)) {
            if ($listOpen) {
                if ($bulletBuffer !== '') { $html .= '<li class="mb-1.5">' . formatInlineMarkdown(trim($bulletBuffer)) . '</li>'; $bulletBuffer = ''; }
                $html .= '</ul>'; $listOpen = false;
            }
            $key = trim($m[1]);
            [$label, $badgeClass] = $labelBadge[$key] ?? [$key, 'bg-slate-100 text-slate-600'];
            $html .= '<p class="mt-3 mb-1.5"><span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold uppercase tracking-wide ' . $badgeClass . '">' . htmlspecialchars($label) . '</span></p>';
            continue;
        }

        // Baris bullet baru: - teks
        if (preg_match('/^- (.+)$/', $t, $m)) {
            if ($bulletBuffer !== '') $html .= '<li class="mb-1.5">' . formatInlineMarkdown(trim($bulletBuffer)) . '</li>';
            if (!$listOpen) { $html .= '<ul class="list-disc list-inside space-y-0.5 text-sm text-slate-600 leading-relaxed">'; $listOpen = true; }
            $bulletBuffer = $m[1];
            continue;
        }

        // Catatan/blockquote: > teks
        if (preg_match('/^> (.+)$/', $t, $m)) {
            if ($listOpen) {
                if ($bulletBuffer !== '') { $html .= '<li class="mb-1.5">' . formatInlineMarkdown(trim($bulletBuffer)) . '</li>'; $bulletBuffer = ''; }
                $html .= '</ul>'; $listOpen = false;
            }
            $html .= '<div class="mt-2 rounded-lg bg-blue-50 ring-1 ring-blue-100 px-3 py-2 text-xs text-blue-700">' . formatInlineMarkdown($m[1]) . '</div>';
            continue;
        }

        // Pemisah antar versi: ---
        if ($tTrim === '---') continue;

        // Baris kosong: tutup bullet yang sedang berjalan
        if ($tTrim === '') {
            if ($bulletBuffer !== '') { $html .= '<li class="mb-1.5">' . formatInlineMarkdown(trim($bulletBuffer)) . '</li>'; $bulletBuffer = ''; }
            continue;
        }

        // Baris lanjutan (indented, sambungan bullet sebelumnya)
        if ($listOpen) {
            $bulletBuffer .= ' ' . $tTrim;
        }
    }

    if ($listOpen) {
        if ($bulletBuffer !== '') $html .= '<li class="mb-1.5">' . formatInlineMarkdown(trim($bulletBuffer)) . '</li>';
        $html .= '</ul>';
    }
    if ($cardOpen) $html .= '</div>';

    return $html;
}

function paginate($totalRows, $perPage, $currentPage) {
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    return ['totalPages' => $totalPages, 'currentPage' => $currentPage, 'offset' => $offset];
}

/**
 * Bangun daftar nomor halaman yang ringkas untuk ditampilkan (mis. di HP),
 * bukan seluruh nomor 1..N yang bisa mencapai ratusan. Selalu menyertakan
 * halaman pertama, terakhir, dan beberapa halaman di sekitar halaman aktif,
 * dengan tanda "..." untuk bagian yang dilompati.
 * Contoh hasil untuk current=166, total=342, delta=1:
 *   [1, '...', 165, 166, 167, '...', 342]
 */
function paginationRange($current, $total, $delta = 1) {
    if ($total <= 1) return [1];
    $range = [];
    for ($i = 1; $i <= $total; $i++) {
        if ($i === 1 || $i === $total || ($i >= $current - $delta && $i <= $current + $delta)) {
            $range[] = $i;
        }
    }
    $result = [];
    $prev = null;
    foreach ($range as $i) {
        if ($prev !== null) {
            if ($i - $prev === 2) {
                $result[] = $prev + 1; // isi angka tunggal yang terlompati, tanpa perlu "..."
            } elseif ($i - $prev > 2) {
                $result[] = '...';
            }
        }
        $result[] = $i;
        $prev = $i;
    }
    return $result;
}

/**
 * Render bar navigasi halaman lengkap (Sebelumnya/Berikutnya + nomor ringkas)
 * sebagai HTML siap pakai. $baseQuery adalah associative array parameter
 * query selain 'page' yang perlu dipertahankan (mis. q, tahun, status).
 */
function renderPaginationBar($pg, $totalRows, $baseQuery = [], $pageParam = 'page') {
    if ($pg['totalPages'] <= 1) return '';

    $current = $pg['currentPage'];
    $total = $pg['totalPages'];

    $buildUrl = function ($page) use ($baseQuery, $pageParam) {
        $params = $baseQuery;
        $params[$pageParam] = $page;
        return '?' . http_build_query($params);
    };

    $html = '<div class="flex flex-col sm:flex-row items-center justify-between gap-3 mt-4 pt-4 border-t border-slate-100 text-sm text-slate-500">';
    $html .= '<span class="whitespace-nowrap">Halaman ' . $current . ' dari ' . $total . ' (' . number_format($totalRows, 0, ',', '.') . ' data)</span>';
    $html .= '<div class="flex items-center gap-1 flex-wrap justify-center">';

    // Tombol Sebelumnya
    if ($current > 1) {
        $html .= '<a href="' . clean($buildUrl($current - 1)) . '" class="h-8 px-2.5 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200" title="Sebelumnya"><i class="fa-solid fa-chevron-left text-xs"></i></a>';
    }

    foreach (paginationRange($current, $total) as $item) {
        if ($item === '...') {
            $html .= '<span class="h-8 w-8 flex items-center justify-center text-slate-300">&hellip;</span>';
        } else {
            $active = ($item === $current);
            $html .= '<a href="' . clean($buildUrl($item)) . '" class="h-8 min-w-8 px-2 flex items-center justify-center rounded-lg ' .
                ($active ? 'bg-brand-600 text-white font-semibold' : 'bg-slate-100 hover:bg-slate-200') . '">' . $item . '</a>';
        }
    }

    // Tombol Berikutnya
    if ($current < $total) {
        $html .= '<a href="' . clean($buildUrl($current + 1)) . '" class="h-8 px-2.5 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200" title="Berikutnya"><i class="fa-solid fa-chevron-right text-xs"></i></a>';
    }

    $html .= '</div>';

    // Kolom "lompat ke halaman" - hanya ditampilkan jika jumlah halaman cukup banyak
    if ($total > 10) {
        $html .= '<form method="GET" class="flex items-center gap-1.5 text-sm">';
        foreach ($baseQuery as $k => $v) {
            $html .= '<input type="hidden" name="' . htmlspecialchars($k) . '" value="' . htmlspecialchars($v) . '">';
        }
        $html .= '<span class="text-slate-400 whitespace-nowrap">Ke halaman</span>';
        $html .= '<input type="number" name="' . htmlspecialchars($pageParam) . '" min="1" max="' . $total . '" value="' . $current . '" class="w-16 border border-slate-200 rounded-lg px-2 py-1 text-center text-sm">';
        $html .= '<button type="submit" class="btn btn-sm btn-outline">Ke</button>';
        $html .= '</form>';
    }

    $html .= '</div>';
    return $html;
}

/** CSRF token */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrfCheck() {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        setFlash('error', 'Sesi tidak valid, silakan ulangi.');
        redirect($_SERVER['HTTP_REFERER'] ?? BASE_URL);
    }
}

/* ==========================================================
 *  BACKUP & RESTORE DATABASE
 * ========================================================== */

/** Format ukuran file menjadi B/KB/MB/GB */
function formatBytes($bytes, $decimals = 1) {
    if ($bytes <= 0) return '0 B';
    $units = ['B','KB','MB','GB'];
    $i = (int)floor(log($bytes, 1024));
    $i = max(0, min($i, count($units) - 1));
    return round($bytes / (1024 ** $i), $decimals) . ' ' . $units[$i];
}

/**
 * Generate dump SQL lengkap (struktur + data) untuk seluruh tabel
 * pada database aktif, murni via PDO (tidak butuh mysqldump/exec()
 * sehingga tetap jalan di shared hosting sekalipun).
 */
function generateBackupSql(PDO $pdo, string $dbName): string {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    $sql = "-- =============================================================\n";
    $sql .= "-- SIM-Surat - Database Backup\n";
    $sql .= "-- Database : $dbName\n";
    $sql .= "-- Dibuat   : " . date('Y-m-d H:i:s') . " WIB\n";
    $sql .= "-- =============================================================\n\n";
    $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n";
    $sql .= "SET NAMES utf8mb4;\n";
    $sql .= "START TRANSACTION;\n\n";

    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $createSql = $create['Create Table'] ?? '';

        $sql .= "-- --------------------------------------------------------\n";
        $sql .= "-- Struktur tabel `$table`\n";
        $sql .= "-- --------------------------------------------------------\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $createSql . ";\n\n";

        $countRow = $pdo->query("SELECT COUNT(*) c FROM `$table`")->fetch();
        if ((int)$countRow['c'] === 0) {
            continue;
        }

        $sql .= "-- Data untuk tabel `$table`\n";
        $stmt = $pdo->query("SELECT * FROM `$table`");
        $columns = null;
        $rowsBuffer = [];
        $batchSize = 200;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($columns === null) {
                $columns = array_keys($row);
            }
            $values = array_map(function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote($v);
            }, array_values($row));
            $rowsBuffer[] = '(' . implode(',', $values) . ')';

            if (count($rowsBuffer) >= $batchSize) {
                $sql .= "INSERT INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES\n"
                     . implode(",\n", $rowsBuffer) . ";\n";
                $rowsBuffer = [];
            }
        }
        if ($rowsBuffer) {
            $sql .= "INSERT INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES\n"
                 . implode(",\n", $rowsBuffer) . ";\n";
        }
        $sql .= "\n";
    }

    $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    $sql .= "COMMIT;\n";
    return $sql;
}

/**
 * Pecah isi file SQL menjadi statement-statement individual,
 * dengan menghormati tanda kutip ('...', "...", `...`) agar titik-koma
 * di dalam string data tidak ikut memecah statement.
 */
function splitSqlStatements(string $sql): array {
    // Buang baris yang MURNI komentar (diawali "--") lebih dulu.
    // Ini WAJIB dilakukan sebelum proses split karena baris komentar
    // tidak diakhiri titik-koma, sehingga jika dibiarkan akan menyatu
    // dengan statement SQL sungguhan berikutnya dan membuat gabungan
    // tersebut salah terdeteksi sebagai "komentar" lalu ikut terbuang.
    $lines = preg_split('/\r\n|\r|\n/', $sql);
    $lines = array_filter($lines, function ($line) {
        return substr(ltrim($line), 0, 2) !== '--';
    });
    $sql = implode("\n", $lines);

    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inQuote = null; // null | "'" | '"' | '`'

    for ($i = 0; $i < $len; $i++) {
        $char = $sql[$i];
        $buffer .= $char;

        if ($inQuote) {
            if ($char === '\\' && $inQuote !== '`') {
                // Karakter berikutnya di-escape, ikut sertakan apa adanya
                if ($i + 1 < $len) { $buffer .= $sql[++$i]; }
                continue;
            }
            if ($char === $inQuote) {
                $inQuote = null;
            }
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $inQuote = $char;
            continue;
        }

        if ($char === ';') {
            $trimmed = trim($buffer, "; \t\n\r\0\x0B");
            if ($trimmed !== '') $statements[] = $trimmed;
            $buffer = '';
        }
    }
    $trimmed = trim($buffer, "; \t\n\r\0\x0B");
    if ($trimmed !== '') $statements[] = $trimmed;

    return array_values($statements);
}

/**
 * Eksekusi seluruh statement SQL satu per satu (best-effort).
 * Mengembalikan ringkasan hasil: jumlah sukses, gagal, dan pesan error.
 */
function executeSqlStatements(PDO $pdo, string $sql): array {
    $statements = splitSqlStatements($sql);
    $success = 0;
    $failed = 0;
    $errors = [];

    foreach ($statements as $stmt) {
        // Lewati baris komentar bertipe blok /*! ... */ yang berdiri sendiri tanpa isi SQL nyata
        if (preg_match('/^\/\*.*\*\/$/s', $stmt)) continue;
        try {
            $pdo->exec($stmt);
            $success++;
        } catch (PDOException $e) {
            $failed++;
            $errors[] = substr($stmt, 0, 80) . '... => ' . $e->getMessage();
        }
    }

    return ['total' => count($statements), 'success' => $success, 'failed' => $failed, 'errors' => $errors];
}

/** Nama file aman untuk backup (hindari path traversal) */
function safeBackupFilename($name) {
    $name = basename($name);
    return preg_match('/^[a-zA-Z0-9_\-.]+\.sql$/', $name) ? $name : null;
}

