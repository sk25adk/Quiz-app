<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/totp.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = getJsonInput();
$code = isset($input['code']) ? preg_replace('/\D/', '', (string)$input['code']) : '';
$pendingId = isset($_SESSION['pending_2fa_user_id']) ? (int)$_SESSION['pending_2fa_user_id'] : 0;

if ($pendingId <= 0 || $code === '') {
    jsonResponse(['success' => false, 'error' => 'Please sign in and enter a code.'], 401);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT username, two_factor_secret, two_factor_enabled, two_factor_backup_codes FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $pendingId]);
    $row = $stmt->fetch();

    if (!$row || (int)$row['two_factor_enabled'] !== 1 || empty($row['two_factor_secret'])) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_role']);
        jsonResponse(['success' => false, 'error' => 'Two-factor authentication is not enabled.'], 401);
    }

    $ok = totp_verify((string)$row['two_factor_secret'], $code);

    if (!$ok && !empty($row['two_factor_backup_codes'])) {
        $hashes = json_decode((string)$row['two_factor_backup_codes'], true);
        $normalized = strtoupper(str_replace('-', '', $code));
        if (is_array($hashes)) {
            foreach ($hashes as $i => $hash) {
                if (password_verify($normalized, (string)$hash)) {
                    unset($hashes[$i]);
                    $pdo->prepare('UPDATE users SET two_factor_backup_codes = ? WHERE id = ?')
                        ->execute([json_encode(array_values($hashes)), $pendingId]);
                    $ok = true;
                    break;
                }
            }
        }
    }

    if (!$ok) {
        jsonResponse(['success' => false, 'error' => 'Invalid code.'], 401);
    }

    unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_role'], $_SESSION['tf_pending_secret']);
    session_regenerate_id(true);
    $_SESSION['user_id'] = $pendingId;
    $_SESSION['username'] = (string)$row['username'];
    $_SESSION['email'] = '';
    $_SESSION['role'] = 'user';

    $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
    $roleStmt->execute([':id' => $pendingId]);
    $_SESSION['role'] = $roleStmt->fetchColumn() === 'admin' ? 'admin' : 'user';

    jsonResponse(['success' => true, 'redirect' => 'dashboard.php']);
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'error' => 'Could not verify the code.'], 500);
}