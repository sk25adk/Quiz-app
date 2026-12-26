<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDB();

    if ($method === 'POST') {
        $user = getCurrentUser();
        if (!$user) {
            jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
        }
        $input = getJsonInput();
        if (!verifyCsrfToken(isset($input['csrf_token']) ? $input['csrf_token'] : null)) {
            jsonResponse(['success' => false, 'error' => 'Invalid token.'], 403);
        }
        $qid = (int)($input['question_id'] ?? 0);
        $reason = (string)($input['reason'] ?? '');
        $comment = isset($input['comment']) ? trim((string)$input['comment']) : '';
        $reasons = ['wrong_answer', 'typo', 'duplicate', 'broken_media', 'other'];
        // Normalize free-form input (spaces/hyphens/dots -> underscore, lowercase).
        $reason = trim(strtolower(str_replace([' ', '-', '.', '_'], '_', $reason)));
        $aliases = [
            'incorrect_answer' => 'wrong_answer',
            'incorrect' => 'wrong_answer',
            'answer_wrong' => 'wrong_answer',
            'wrong' => 'wrong_answer',
            'formatting' => 'typo',
            'typo_formatting' => 'typo',
            'media' => 'broken_media',
            'media_broken' => 'broken_media',
            'duplicate_question' => 'duplicate',
        ];
        if (isset($aliases[$reason])) {
            $reason = $aliases[$reason];
        }
        if ($qid <= 0 || !in_array($reason, $reasons, true)) {
            jsonResponse(['success' => false, 'error' => 'Invalid report data.'], 400);
        }
        $stmt = $pdo->prepare('INSERT IGNORE INTO question_reports (question_id, user_id, reason, comment) VALUES (:q, :u, :r, :c)');
        $stmt->execute([':q' => $qid, ':u' => $user['id'], ':r' => $reason, ':c' => $comment !== '' ? $comment : null]);
        if ($stmt->rowCount() === 1) {
            $pdo->prepare('UPDATE questions SET report_count = report_count + 1 WHERE id = :q')->execute([':q' => $qid]);
        }
        jsonResponse(['success' => true]);
    }

    if ($method === 'GET') {
        requireAdminApi();
        $status = isset($_GET['status']) ? (string)$_GET['status'] : 'open';
        $stmt = $pdo->prepare('
            SELECT r.id, r.question_id, r.user_id, r.reason, r.comment, r.status, r.created_at,
                   q.question_text, u.username AS reporter
            FROM question_reports r
            JOIN questions q ON q.id = r.question_id
            JOIN users u ON u.id = r.user_id
            WHERE r.status = :status
            ORDER BY r.created_at DESC
            LIMIT 200
        ');
        $stmt->execute([':status' => $status]);
        jsonResponse(['success' => true, 'reports' => $stmt->fetchAll()]);
    }

    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error.'], 500);
}
