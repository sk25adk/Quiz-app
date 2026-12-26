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
$questionId = (int)($input['question_id'] ?? 0);
$rawAnswer = array_key_exists('answer', $input) ? $input['answer'] : '';

if ($questionId <= 0) {
    jsonResponse(['success' => false, 'error' => 'Invalid question.'], 400);
}

try {
    $pdo = getDB();

    $stmt = $pdo->prepare('SELECT * FROM questions WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $questionId]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(['success' => false, 'error' => 'Question not found.'], 404);
    }

    // If there's an active quiz, ensure this question belongs to it.
    if (!empty($_SESSION['active_quiz']['question_ids']) && is_array($_SESSION['active_quiz']['question_ids'])) {
        if (!in_array((int)$questionId, array_map('intval', $_SESSION['active_quiz']['question_ids']), true)) {
            jsonResponse(['success' => false, 'error' => 'Question is not part of the active quiz.'], 403);
        }
    }

    $graded = gradeQuestionAnswer($row, $rawAnswer);

    jsonResponse([
        'success' => true,
        'result' => [
            'question_id'     => (int)$row['id'],
            'selected'        => $graded['selected'],
            'correct'         => $graded['correct'],
            'is_correct'      => (bool)$graded['is_correct'],
            'question_text'   => (string)$row['question_text'],
            'explanation'     => (string)($row['explanation'] ?? ''),
        ],
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error.'], 500);
}
