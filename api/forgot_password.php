<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/password_reset.php';
require_once __DIR__ . '/../config/rate_limit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = getJsonInput();
$csrf = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$email = isset($input['email']) ? trim((string)$input['email']) : '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'error' => 'Please enter a valid email address.'], 400);
}

$rate = rate_limit_check('forgot:' . $email, 3, 3600);
if (!$rate['allowed']) {
    jsonResponse([
        'success'    => false,
        'error'      => 'Too many reset requests. Please try again later.',
        'retry_after'=> (int)$rate['retry_after'],
    ], 429);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = create_password_reset($pdo, $user['id']);
        send_password_reset_email($user['email'], $user['username'], $token);
    }

    jsonResponse([
        'success' => true,
        'message' => 'If an account with that email exists, password reset instructions have been sent.',
    ]);
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'error' => 'Could not process the reset request.'], 500);
}