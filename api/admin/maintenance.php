<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/audit.php';

if (!isAdmin()) {
    jsonResponse(['success' => false, 'error' => 'Admin access required.'], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = getJsonInput();
$csrf = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid token'], 403);
}

$value = isset($input['value']) ? ((int)$input['value'] ? 1 : 0) : 0;
try {
    $pdo = getDB();
    $stmt = $pdo->prepare('INSERT INTO app_settings (setting_key, setting_value) VALUES ("maintenance_mode", :v)
        ON DUPLICATE KEY UPDATE setting_value = :v2');
    $stmt->execute([':v' => $value ? '1' : '0', ':v2' => $value ? '1' : '0']);
    auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'maintenance.toggle', 'settings', 'maintenance_mode', $value ? 'Enabled' : 'Disabled', 'success', 200);
    jsonResponse(['success' => true, 'maintenance' => (bool)$value]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not update maintenance mode.'], 500);
}