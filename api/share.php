<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/urls.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = getJsonInput();
$csrf = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$attemptId = isset($input['attempt_id']) ? (int)$input['attempt_id'] : 0;
if ($attemptId <= 0) {
    jsonResponse(['success' => false, 'error' => 'Invalid attempt ID.'], 400);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT a.id, a.score, a.total_questions, a.percentage, a.time_taken_seconds, a.created_at,
               u.username, c.name AS category_name
        FROM quiz_attempts a
        INNER JOIN users u ON u.id = a.user_id
        INNER JOIN categories c ON c.id = a.category_id
        WHERE a.id = :id AND a.user_id = :uid
        LIMIT 1
    ');
    $stmt->execute([':id' => $attemptId, ':uid' => (int)getCurrentUser()['id']]);
    $attempt = $stmt->fetch();

    if (!$attempt) {
        jsonResponse(['success' => false, 'error' => 'Attempt not found.'], 404);
    }

    $token = bin2hex(random_bytes(32));
    $payload = [
        'username'          => (string)$attempt['username'],
        'category_name'     => (string)$attempt['category_name'],
        'score'             => (int)$attempt['score'],
        'total_questions'   => (int)$attempt['total_questions'],
        'percentage'        => (float)$attempt['percentage'],
        'time_taken_seconds'=> (int)$attempt['time_taken_seconds'],
        'created_at'        => (string)$attempt['created_at'],
    ];

    $expires = date('Y-m-d H:i:s', time() + 7 * 86400);
    $ins = $pdo->prepare('INSERT INTO share_links (token, user_id, attempt_id, payload, expires_at) VALUES (?, ?, ?, ?, ?)');
    $ins->execute([$token, (int)getCurrentUser()['id'], $attemptId, json_encode($payload), $expires]);

    jsonResponse([
        'success'    => true,
        'url'         => app_url('share.php?token=' . $token),
        'expires_at'  => $expires,
    ]);
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'error' => 'Could not create share link.'], 500);
}