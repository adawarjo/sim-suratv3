<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Belum login']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method tidak diizinkan']);
    exit;
}

$theme = $_POST['theme_color'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token tidak valid']);
    exit;
}
if (!array_key_exists($theme, themePresets())) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Tema tidak dikenali']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO tbl_user_settings (id_user, theme_color) VALUES (?, ?)
    ON DUPLICATE KEY UPDATE theme_color = VALUES(theme_color), updated_at = CURRENT_TIMESTAMP");
$stmt->execute([$_SESSION['user_id'], $theme]);

echo json_encode(['success' => true, 'theme' => $theme]);

