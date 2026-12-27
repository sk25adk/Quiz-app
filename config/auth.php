<?php
/**
 * Session, Authentication & CSRF helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.cache_limiter', '');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 7, // 7 days
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Generate or return the current session CSRF token.
 */
function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token from header or request body.
 */
function verifyCsrfToken($token = null) {
    if ($token === null) {
        $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    }
    return !empty($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if a user is logged in.
 */
function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

/**
 * Return current user summary array or null.
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'       => (int)$_SESSION['user_id'],
        'username' => (string)$_SESSION['username'],
        'email'    => (string)$_SESSION['email'],
        'role'     => isset($_SESSION['role']) ? (string)$_SESSION['role'] : 'user',
    ];
}

/**
 * Check if the currently logged-in user has the admin role.
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Redirect guests to login.php for protected HTML pages.
 */
function requireLoginPage($loginUrl = 'login.php') {
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Require admin role for protected HTML pages inside /admin/.
 */
function requireAdminPage($loginUrl = '../login.php', $homeUrl = '../dashboard.php') {
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
    if (!isAdmin()) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Access Denied — QuizVerse</title><link rel="stylesheet" href="../assets/css/style.css"></head><body><main class="main-content"><section class="auth-section"><div class="container auth-container"><div class="auth-card" style="text-align:center;"><span class="pill">403 Forbidden</span><h1 style="margin:0.5rem 0;">Admin Access Required</h1><p style="color:var(--text-muted);margin:0 0 1.5rem;">Your account does not have permission to view this page.</p><a href="' . e($homeUrl) . '" class="btn btn-primary">Back to Quizzes</a></div></div></section></main></body></html>';
        exit;
    }
}

/**
 * Require admin role for JSON API endpoints.
 */
function requireAdminApi() {
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
    }
    if (!isAdmin()) {
        jsonResponse(['success' => false, 'error' => 'Admin access required.'], 403);
    }
}

/**
 * Send JSON response and exit.
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Read and decode JSON request body.
 */
function getJsonInput() {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Escape output for HTML contexts.
 */
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
