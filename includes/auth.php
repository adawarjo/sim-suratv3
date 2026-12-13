<?php
function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/auth/login.php');
    }
}

/** Level dibandingkan case-insensitive & trimmed agar tidak terjebak
 *  masalah data "Admin"/" admin " dsb yang tersimpan tidak konsisten. */
function isAdminLevel($level) {
    return strtolower(trim($level ?? '')) === 'admin';
}

/**
 * Cek apakah level user boleh menandatangani disposisi secara elektronik.
 * Selain Admin (mis. Kepala Bagian), Kepala Instansi juga diizinkan —
 * keduanya level pejabat berwenang yang lazim menandatangani disposisi.
 * Staf TIDAK diizinkan menandatangani, hanya membuat/melihat disposisi.
 */
function bisaTandaTanganDisposisi($level) {
    $level = strtolower(trim($level ?? ''));
    return $level === 'admin' || $level === 'kepala_instansi';
}

/**
 * Konversi nilai kolom `admin` (tinyint) pada tbl_user menjadi label level.
 * Nilai 1 => 'admin' (akses penuh, tidak bisa dibatasi lewat Pengaturan Role).
 * Nilai 2 => 'kepala_instansi' (Kepala Instansi — akses bisa diatur per modul,
 * biasanya diberi akses lihat-saja/pantau tanpa perlu tambah/edit/hapus).
 * Nilai lain (termasuk 0, 3, dst) => 'staf' (akses bisa diatur per modul).
 *
 * PENTING: tabel tbl_user dipakai bersama aplikasi lain, jadi TIDAK ADA
 * kolom baru yang ditambahkan untuk role ini — hanya menambah ARTI baru
 * pada nilai kolom `admin` yang sudah ada.
 */
function adminValueToLevel($adminValue) {
    $v = (int)$adminValue;
    if ($v === 1) return 'admin';
    if ($v === 2) return 'kepala_instansi';
    return 'staf';
}

/** Daftar role yang aksesnya bisa diatur lewat menu Pengaturan Role.
 *  Admin SENGAJA tidak masuk daftar ini — akses Admin selalu penuh dan
 *  tidak pernah bisa dibatasi (mencegah admin terkunci dari aplikasinya
 *  sendiri, mis. karena salah klik di halaman pengaturan). */
function daftarRoleBisaDiatur() {
    return [
        'staf'            => 'Staf',
        'kepala_instansi' => 'Kepala Instansi',
    ];
}

/** Daftar modul yang aksesnya bisa diatur per role lewat menu Pengaturan Role.
 *  Modul-modul sensitif (Backup, Manajemen User, Profil Instansi, semua
 *  halaman Pengaturan) SENGAJA TIDAK masuk daftar ini — tetap terkunci
 *  khusus Admin lewat requireAdmin(), tidak bisa dibuka untuk role lain. */
function daftarModulRole() {
    return [
        'surat_masuk'     => 'Surat Masuk',
        'surat_keluar'    => 'Surat Keluar',
        'surat_keluar_sp' => 'Surat Keluar SPPD',
        'disposisi'       => 'Disposisi',
        'scan'            => 'Scan QR Disposisi',
        'laporan'         => 'Laporan',
        'klasifikasi'     => 'Klasifikasi Surat',
        'tte_pribadi'     => 'Tanda Tangan Elektronik',
        'riwayat_versi'   => 'Riwayat Versi',
    ];
}

/**
 * Cek apakah sebuah role boleh mengakses modul tertentu. Admin SELALU
 * penuh (tidak pernah dibatasi, mencegah admin terkunci dari aplikasinya
 * sendiri). Bila pengaturan untuk kombinasi role+modul belum ada sama
 * sekali di database (mis. baru saja migrasi), default AKSES DIIZINKAN
 * (fail-open) supaya user lama tidak tiba-tiba kehilangan akses tanpa
 * admin sempat mengaturnya dulu.
 */
function bolehAksesModul(PDO $pdo, $role, $modul) {
    if ($role === 'admin') return true;
    try {
        $stmt = $pdo->prepare("SELECT boleh_akses FROM tbl_role_modul WHERE role = ? AND modul = ?");
        $stmt->execute([$role, $modul]);
        $row = $stmt->fetch();
        if ($row === false) return true; // belum diatur -> default izinkan
        return (bool)$row['boleh_akses'];
    } catch (Throwable $e) {
        return true; // tabel belum ada (belum migrasi) -> default izinkan
    }
}

/** Guard: hentikan akses ke modul bila role saat ini tidak diizinkan. */
function requireModuleAccess(PDO $pdo, $modul) {
    requireLogin();
    $role = $_SESSION['user_level'] ?? 'staf';
    if (!bolehAksesModul($pdo, $role, $modul)) {
        setFlash('error', 'Anda tidak memiliki akses ke modul ini. Hubungi Admin untuk pengaturan akses (menu Pengaturan Role).');
        redirect(BASE_URL . '/index.php');
    }
    catatLogAktivitas($pdo, $modul);
}

function requireAdmin() {
    requireLogin();
    if (!isAdminLevel($_SESSION['user_level'] ?? '')) {
        setFlash('error', 'Anda tidak memiliki akses ke halaman ini. Pastikan kolom "admin" pada akun Anda bernilai 1 (lihat Manajemen User).');
        redirect(BASE_URL . '/index.php');
    }
}

function currentUser() {
    return [
        'id_user' => $_SESSION['user_id'] ?? null,
        'nama'    => $_SESSION['user_nama'] ?? '',
        'level'   => $_SESSION['user_level'] ?? '',
    ];
}

/**
 * Buat hash password sesuai mode yang aktif (lihat LEGACY_PASSWORD_MODE
 * di config.php). Dipakai di seluruh tempat yang menyimpan password baru
 * (Tambah User, Edit User) agar formatnya konsisten dengan cara login
 * memverifikasinya, dan tetap kompatibel dengan aplikasi lain yang
 * berbagi tabel `tbl_user` bila mode legacy aktif.
 */
function hashPassword($plainPassword) {
    if (defined('LEGACY_PASSWORD_MODE') && LEGACY_PASSWORD_MODE) {
        return md5($plainPassword);
    }
    return password_hash($plainPassword, PASSWORD_DEFAULT);
}

/**
 * Login mendukung dua jenis hash password:
 * 1. Bcrypt modern (password_hash).
 * 2. MD5 32-karakter (dipakai aplikasi lama / mode kompatibilitas).
 *
 * PENTING: jika LEGACY_PASSWORD_MODE aktif (lihat config.php), hash
 * TIDAK PERNAH ditulis ulang ke bcrypt secara otomatis di sini, karena
 * tabel `tbl_user` dipakai bersama aplikasi lain yang mengharapkan
 * formatnya tetap MD5. Menimpa hash tanpa sepengetahuan aplikasi lain
 * itu menyebabkan konflik (password "berubah sendiri" / gagal login
 * di salah satu aplikasi setelah dipakai di aplikasi yang lain).
 */
function attemptLogin(PDO $pdo, $username, $password) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_user WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) return false;

    $storedHash = $user['password'];
    $valid = password_verify($password, $storedHash);

    if (!$valid && preg_match('/^[a-f0-9]{32}$/i', $storedHash) && md5($password) === $storedHash) {
        $valid = true;

        if (!LEGACY_PASSWORD_MODE) {
            // Hanya upgrade ke bcrypt bila aplikasi ini SATU-SATUNYA pengelola tbl_user
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE tbl_user SET password = ? WHERE id_user = ?");
            $upd->execute([$newHash, $user['id_user']]);
        }
    }

    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['id_user'];
        $_SESSION['user_nama']  = $user['nama'];
        $_SESSION['user_level'] = adminValueToLevel($user['admin']);
        $_SESSION['username']   = $user['username'];
        return true;
    }
    return false;
}

