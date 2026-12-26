<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/urls.php';

function password_reset_url($token) {
    return app_url('reset_password.php?token=' . urlencode($token));
}

function create_password_reset($pdo, $userId) {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expires = date('Y-m-d H:i:s', time() + 3600);

    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL')->execute([(int)$userId]);
    $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
        ->execute([(int)$userId, $hash, $expires]);

    return $token;
}

function reset_password_with_token($pdo, $token, $newPassword) {
    if (!preg_match('/^[a-f0-9]{64}$/', (string)$token)) return false;

    $stmt = $pdo->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
    $stmt->execute([hash('sha256', (string)$token)]);
    $row = $stmt->fetch();
    if (!$row) return false;

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$row['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([(int)$row['id']]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

function send_password_reset_email($to, $name, $token) {
    $url = password_reset_url($token);
    $safeName = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

    $subject = 'Reset your QuizVerse password';
    $html = '<p>Hi ' . $safeName . ',</p>'
        . '<p>We received a request to reset your QuizVerse password.</p>'
        . '<p><a href="' . $safeUrl . '" style="display:inline-block;padding:10px 16px;background:#6366f1;color:#fff;border-radius:8px;text-decoration:none;">Reset my password</a></p>'
        . '<p>This link expires in one hour. If you did not request this, you can ignore this message.</p>';
    $text = "Hi $name,\n\nReset your QuizVerse password using this link (it expires in one hour):\n$url\n\nIf you did not request this, you can ignore this message.";
    return sendMail($to, $subject, $html, $text);
}