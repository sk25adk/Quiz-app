<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/totp.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
}

$user = getCurrentUser();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT two_factor_secret, two_factor_enabled FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $user['id']]);
    $row = $stmt->fetch();

    if ($row && (int)$row['two_factor_enabled'] === 1) {
        jsonResponse(['success' => true, 'enabled' => true]);
    }

    if (empty($_SESSION['tf_pending_secret'])) {
        $_SESSION['tf_pending_secret'] = totp_base32_encode(random_bytes(20));
    }
    $secret = (string)$_SESSION['tf_pending_secret'];

    jsonResponse([
        'success' => true,
        'enabled' => false,
        'secret'  => $secret,
        'uri'     => totp_uri($secret, (string)$user['username']),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = getJsonInput();
$csrf = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$action = isset($input['action']) ? strtolower(trim((string)$input['action'])) : '';

if ($action === 'confirm') {
    $code = isset($input['code']) ? preg_replace('/\D/', '', (string)$input['code']) : '';
    $secret = (string)($_SESSION['tf_pending_secret'] ?? '');
    if ($secret === '' || $code === '') {
        jsonResponse(['success' => false, 'error' => 'Start setup and enter a valid code.'], 400);
    }
    if (!totp_verify($secret, $code)) {
        jsonResponse(['success' => false, 'error' => 'Invalid code. Please try the current code from your authenticator app.'], 400);
    }

    $codes = generate_backup_codes(8);
    $hashes = [];
    foreach ($codes as $c) {
        $hashes[] = password_hash($c, PASSWORD_DEFAULT);
    }

    $upd = $pdo->prepare('UPDATE users SET two_factor_secret = ?, two_factor_enabled = 1, two_factor_backup_codes = ? WHERE id = ?');
    $upd->execute([$secret, json_encode($hashes), (int)$user['id']]);

    unset($_SESSION['tf_pending_secret']);

    jsonResponse(['success' => true, 'backup_codes' => $codes]);
}

if ($action === 'disable') {
    $current = isset($input['current_password']) ? (string)$input['current_password'] : '';
    if ($current === '') {
        jsonResponse(['success' => false, 'error' => 'Enter your current password.'], 400);
    }
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $user['id']]);
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($current, $hash)) {
        jsonResponse(['success' => false, 'error' => 'Current password is incorrect.'], 400);
    }

    $upd = $pdo->prepare('UPDATE users SET two_factor_secret = NULL, two_factor_enabled = 0, two_factor_backup_codes = NULL WHERE id = ?');
    $upd->execute([(int)$user['id']]);
    unset($_SESSION['tf_pending_secret']);

    jsonResponse(['success' => true]);
}

jsonResponse(['success' => false, 'error' => 'Unknown action.'], 400);