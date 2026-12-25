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
        $ids = isset($input['question_ids']) && is_array($input['question_ids'])
            ? array_values(array_map('intval', $input['question_ids'])) : [];
        if (count($ids) < 1 || count($ids) > 50) {
            jsonResponse(['success' => false, 'error' => 'Provide 1-50 question IDs.'], 400);
        }
        $chk = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $chk->execute($ids);
        if ((int)$chk->fetchColumn() !== count($ids)) {
            jsonResponse(['success' => false, 'error' => 'One or more questions not found.'], 400);
        }
        $token = bin2hex(random_bytes(16));
        $pdo->prepare('INSERT INTO challenges (token, sender_id, question_ids) VALUES (:t, :u, :q)')
            ->execute([':t' => $token, ':u' => $user['id'], ':q' => implode(',', $ids)]);
        jsonResponse(['success' => true, 'token' => $token, 'url' => 'challenge.php?t=' . $token]);
    }

    if ($method === 'GET') {
        $token = isset($_GET['token']) ? (string)$_GET['token'] : '';
        if ($token === '') {
            jsonResponse(['success' => false, 'error' => 'Token required.'], 400);
        }
        $stmt = $pdo->prepare('
            SELECT c.id, c.token, c.sender_id, c.question_ids, c.created_at,
                   s.username AS sender_name
            FROM challenges c
            JOIN users s ON s.id = c.sender_id
            WHERE c.token = :t
            LIMIT 1
        ');
        $stmt->execute([':t' => $token]);
        $c = $stmt->fetch();
        if (!$c) {
            jsonResponse(['success' => false, 'error' => 'Challenge not found.'], 404);
        }
        $qids = array_map('intval', explode(',', $c['question_ids']));
        $ph = implode(',', array_fill(0, count($qids), '?'));
        $q = $pdo->prepare("SELECT id, category_id, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option, correct_answer, question_type, explanation FROM questions WHERE id IN ({$ph})");
        $q->execute($qids);
        $questions = [];
        foreach ($q->fetchAll() as $row) {
            $questions[] = [
                'id' => (int)$row['id'],
                'difficulty' => $row['difficulty'],
                'question_text' => $row['question_text'],
                'options' => ['A' => $row['option_a'], 'B' => $row['option_b'], 'C' => $row['option_c'], 'D' => $row['option_d']],
                'question_type' => $row['question_type'] ?? 'mcq',
            ];
        }
        jsonResponse(['success' => true, 'challenge' => [
            'id' => (int)$c['id'],
            'token' => $c['token'],
            'sender_name' => $c['sender_name'],
            'created_at' => $c['created_at'],
            'question_count' => count($questions),
        ], 'questions' => $questions]);
    }

    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error.'], 500);
}
