<?php
/**
 * Salin file ini menjadi database.php, lalu isi kredensial database lokal Anda.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'nama_database');
define('DB_USER', 'username_database');
define('DB_PASS', 'password_database');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;max-width:600px;margin:60px auto;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;color:#991b1b">
        <h2 style="margin-top:0">Koneksi Database Gagal</h2>
        <p>Periksa pengaturan pada <code>config/database.php</code> dan pastikan skema database sudah diimpor.</p>
        <p style="font-size:13px;color:#7f1d1d">Detail: ' . htmlspecialchars($e->getMessage()) . '</p>
    </div>');
}

