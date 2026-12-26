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

$token = isset($input['token']) ? (string)$input['token'] : '';
$password = isset($input['password']) ? (string)$input['password'] : '';
$confirm = isset($input['confirm_password']) ? (string)$input['confirm_password'] : '';

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    jsonResponse(['success' => false, 'error' => 'This reset link is invalid or has expired.'], 400);
}
if ($password === '' || $confirm === '') {
    jsonResponse(['success' => false, 'error' => 'Please enter and confirm your new password.'], 400);
}
if ($password !== $confirm) {
    jsonResponse(['success' => false, 'error' => 'Passwords do not match.'], 400);
}
if (strlen($password) < 8) {
    jsonResponse(['success' => false, 'error' => 'Password must be at least 8 characters.'], 400);
}
$classes = 0;
if (preg_match('/[a-z]/', $password)) $classes++;
if (preg_match('/[A-Z]/', $password)) $classes++;
if (preg_match('/[0-9]/', $password)) $classes++;
if (preg_match('/[^A-Za-z0-9]/', $password)) $classes++;
if ($classes < 2) {
    jsonResponse(['success' => false, 'error' => 'Use a stronger password with uppercase, lowercase, and numbers or symbols.'], 400);
}

$rate = rate_limit_check('reset:' . hash('sha256', $token), 10, 3600);
if (!$rate['allowed']) {
    jsonResponse([
        'success'    => false,
        'error'      => 'Too many reset attempts. Please try again later.',
        'retry_after'=> (int)$rate['retry_after'],
    ], 429);
}

try {
    $pdo = getDB();
    if (!reset_password_with_token($pdo, $token, $password)) {
        jsonResponse(['success' => false, 'error' => 'This reset link is invalid or has expired.'], 400);
    }
    jsonResponse(['success' => true, 'message' => 'Your password has been reset. You can sign in now.']);
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'error' => 'Could not reset your password.'], 500);
}