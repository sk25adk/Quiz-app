<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/quiz_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}
if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
}

$input = getJsonInput();
if (!verifyCsrfToken(isset($input['csrf_token']) ? $input['csrf_token'] : null)) {
    jsonResponse(['success' => false, 'error' => 'Invalid token.'], 403);
}

$token = (string)($input['token'] ?? '');
$answers = isset($input['answers']) && is_array($input['answers']) ? $input['answers'] : [];

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, question_ids FROM challenges WHERE token = :t LIMIT 1');
    $stmt->execute([':t' => $token]);
    $c = $stmt->fetch();
    if (!$c) {
        jsonResponse(['success' => false, 'error' => 'Challenge not found.'], 404);
    }

    $qids = array_map('intval', explode(',', $c['question_ids']));
    $ph = implode(',', array_fill(0, count($qids), '?'));
    $q = $pdo->prepare("SELECT * FROM questions WHERE id IN ({$ph})");
    $q->execute($qids);

    $score = 0;
    $toInsert = [];
    foreach ($q->fetchAll() as $row) {
        $qid = (int)$row['id'];
        $graded = gradeQuestionAnswer($row, isset($answers[(string)$qid]) ? $answers[(string)$qid] : '');
        if ($graded['is_correct']) $score++;
        $toInsert[] = ['question_id' => $qid, 'selected_option' => $graded['selected'], 'is_correct' => $graded['is_correct'] ? 1 : 0];
    }

    $total = count($qids);
    $pct = $total > 0 ? round(($score / $total) * 100, 2) : 0;

    $ins = $pdo->prepare('INSERT INTO challenge_attempts (challenge_id, user_id, score, total_questions, percentage) VALUES (:c, :u, :s, :t, :p)');
    $ins->execute([':c' => (int)$c['id'], ':u' => getCurrentUser()['id'], ':s' => $score, ':t' => $total, ':p' => $pct]);

    jsonResponse(['success' => true, 'score' => $score, 'total' => $total, 'percentage' => $pct]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error.'], 500);
}
