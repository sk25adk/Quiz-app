<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = getJsonInput();
$csrf  = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$identifier = isset($input['identifier']) ? trim((string)$input['identifier']) : '';
$password   = isset($input['password']) ? (string)$input['password'] : '';

if ($identifier === '' || $password === '') {
    jsonResponse(['success' => false, 'error' => 'Please enter your username/email and password.'], 400);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, username, email, password_hash, role, is_suspended FROM users WHERE email = :id_email OR username = :id_user LIMIT 1'
    );
    $stmt->execute([
        ':id_email' => strtolower($identifier),
        ':id_user'  => $identifier,
    ]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['success' => false, 'error' => 'Invalid credentials. Please try again.'], 401);
    }

    if ((int)$user['is_suspended'] === 1) {
        jsonResponse(['success' => false, 'error' => 'This account has been suspended. Please contact an administrator.'], 403);
    }

    $role = isset($user['role']) && $user['role'] === 'admin' ? 'admin' : 'user';

    session_regenerate_id(true);
    $_SESSION['user_id']  = (int)$user['id'];
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['email']    = (string)$user['email'];
    $_SESSION['role']     = $role;

    jsonResponse([
        'success' => true,
        'user' => [
            'id'       => (int)$user['id'],
            'username' => (string)$user['username'],
            'email'    => (string)$user['email'],
            'role'     => $role,
        ],
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error. Please verify your DB configuration.'], 500);
}
