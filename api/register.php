<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../config/rate_limit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

if (!getAppSetting('registration_open', true)) {
    jsonResponse(['success' => false, 'error' => 'New account registration is currently closed.'], 403);
}

$input = getJsonInput();
$csrf  = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$username = isset($input['username']) ? trim((string)$input['username']) : '';
$email    = isset($input['email']) ? trim(strtolower((string)$input['email'])) : '';
$password = isset($input['password']) ? (string)$input['password'] : '';
$confirm  = isset($input['confirm_password']) ? (string)$input['confirm_password'] : '';

if ($username === '' || $email === '' || $password === '') {
    jsonResponse(['success' => false, 'error' => 'All fields are required.'], 400);
}

if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
    jsonResponse(['success' => false, 'error' => 'Username must be 3-30 characters (letters, numbers, underscores only).'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'error' => 'Please enter a valid email address.'], 400);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'error' => 'Password must be at least 6 characters long.'], 400);
}

if ($confirm !== '' && $password !== $confirm) {
    jsonResponse(['success' => false, 'error' => 'Passwords do not match.'], 400);
}

$rate = rate_limit_check('register:' . $email, 3, 3600);
if (!$rate['allowed']) {
    jsonResponse([
        'success'    => false,
        'error'      => 'Too many sign-up attempts. Please try again later.',
        'retry_after'=> (int)$rate['retry_after'],
    ], 429);
}

try {
    $pdo = getDB();

    $check = $pdo->prepare('SELECT username, email FROM users WHERE username = :u OR email = :e LIMIT 1');
    $check->execute([':u' => $username, ':e' => $email]);
    $existing = $check->fetch();

    if ($existing) {
        if (strcasecmp($existing['username'], $username) === 0) {
            jsonResponse(['success' => false, 'error' => 'That username is already taken.'], 409);
        }
        jsonResponse(['success' => false, 'error' => 'An account with that email already exists.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (:u, :e, :p)');
    $insert->execute([
        ':u' => $username,
        ':e' => $email,
        ':p' => $hash,
    ]);

    $userId = (int)$pdo->lastInsertId();

    rate_limit_reset('register:' . $email);

    session_regenerate_id(true);
    $_SESSION['user_id']  = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['email']    = $email;
    $_SESSION['role']     = 'user';

    jsonResponse([
        'success' => true,
        'user' => [
            'id'       => $userId,
            'username' => $username,
            'email'    => $email,
            'role'     => 'user',
        ],
    ], 201);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error. Please verify your DB configuration.'], 500);
}
