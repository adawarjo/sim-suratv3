<?php
date_default_timezone_set('Asia/Jakarta');
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * BASE_URL
 * -----------------------------------------------------------------
 * Isi manual sesuai alamat instalasi aplikasi Anda, contoh:
 *   'http://localhost/sim-surat'
 *   'https://intranet.pekalongankab.go.id/sim-surat'
 *   'https://simsurat.pekalongankab.go.id'   (jika di domain/subdomain sendiri, tanpa folder)
 *
 * Biarkan bernilai '' (string kosong) jika ingin base URL dideteksi
 * otomatis dari URL yang sedang diakses (berguna saat development
 * atau saat lokasi folder aplikasi bisa berubah-ubah).
 */
define('APP_BASE_URL', '');

if (APP_BASE_URL !== '') {
    define('BASE_URL', rtrim(APP_BASE_URL, '/'));
} else {
    // Deteksi otomatis base URL agar aplikasi tetap portable di folder manapun.
    // Daftar ini WAJIB memuat semua nama folder modul (level pertama) yang berisi file .php,
    // supaya path folder tsb ikut terpangkas saat menghitung base URL.
    $moduleDirs = ['auth', 'surat_masuk', 'surat_keluar', 'surat_keluar_sp', 'surat_keluar_sp_new', 'disposisi', 'kalender', 'klasifikasi', 'instansi', 'users', 'backup', 'laporan', 'pengaturan', 'scan'];
    $moduleDirsPattern = implode('|', $moduleDirs);

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Naikkan satu level jika file dipanggil dari sub-folder modul
    $base = preg_replace('#/(' . $moduleDirsPattern . ')$#', '', $scriptDir);
    define('BASE_URL', rtrim($protocol . $_SERVER['HTTP_HOST'] . $base, '/'));
}

define('APP_NAME', 'SIM-Surat Perekonomian');
define('APP_VERSION', trim(@file_get_contents(__DIR__ . '/../VERSION') ?: '1.0.0'));

/**
 * LEGACY_PASSWORD_MODE
 * -----------------------------------------------------------------
 * Set TRUE jika tabel `tbl_user` juga dipakai bersama oleh aplikasi
 * LAIN yang masih menyimpan password sebagai MD5 murni (32 karakter).
 * Saat TRUE, aplikasi ini:
 *   - TIDAK PERNAH menulis/mengubah hash password menjadi bcrypt
 *     (mencegah konflik dengan aplikasi lain yang berharap format MD5).
 *   - Saat membuat/mengganti password lewat menu Manajemen User,
 *     password disimpan sebagai MD5 (sama seperti aplikasi lama Anda).
 *   - Verifikasi login tetap mencoba bcrypt dulu (untuk akun yang
 *     kebetulan sudah bcrypt), lalu fallback ke MD5.
 *
 * Set FALSE hanya jika aplikasi ini menjadi SATU-SATUNYA sistem yang
 * mengelola tbl_user (tidak ada aplikasi lain yang berbagi tabel ini).
 * Saat FALSE, password baru disimpan sebagai bcrypt (lebih aman).
 */
define('LEGACY_PASSWORD_MODE', true);

define('UPLOAD_MASUK', __DIR__ . '/../uploads/surat_masuk/');
define('UPLOAD_KELUAR', __DIR__ . '/../uploads/surat_keluar/');
define('UPLOAD_KELUAR_SP', __DIR__ . '/../uploads/surat_keluar_sp/');
define('UPLOAD_LOGO', __DIR__ . '/../uploads/logo/');
define('UPLOAD_TTD', __DIR__ . '/../uploads/ttd/');
define('FPDF_LIB', __DIR__ . '/../vendor/fpdf/fpdf.php');
define('GDRIVE_CREDENTIAL_DIR', __DIR__ . '/../storage/gdrive/');
define('BACKUP_DIR', __DIR__ . '/../backups/');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';

/**
 * Margin halaman cetak (disposisi & blangko kosong), bisa diatur terpisah
 * per sisi lewat menu "Pengaturan Kertas" (tabel tbl_pengaturan_cetak) —
 * tidak perlu mengedit kode. Nilai fallback 0.7cm dipakai otomatis bila
 * tabel pengaturan belum ada (instalasi lama yang belum menjalankan
 * migrasi v1.18.0).
 */
$_marginCetak = getPengaturanCetak($pdo);
define('PRINT_MARGIN_ATAS', $_marginCetak['margin_atas'] . 'cm');
define('PRINT_MARGIN_BAWAH', $_marginCetak['margin_bawah'] . 'cm');
define('PRINT_MARGIN_KIRI', $_marginCetak['margin_kiri'] . 'cm');
define('PRINT_MARGIN_KANAN', $_marginCetak['margin_kanan'] . 'cm');
unset($_marginCetak);

require_once __DIR__ . '/../includes/auth.php';

