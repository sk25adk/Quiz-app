<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/quiz_helpers.php';
require_once __DIR__ . '/../config/gamification.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
}

$input = getJsonInput();
$csrf  = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$slug      = isset($input['category']) ? trim(strtolower((string)$input['category'])) : '';
$answers   = isset($input['answers']) && is_array($input['answers']) ? $input['answers'] : [];
$timeTaken = isset($input['time_taken_seconds']) ? max(0, (int)$input['time_taken_seconds']) : 0;

if ($slug === '' || empty($answers)) {
    jsonResponse(['success' => false, 'error' => 'Invalid quiz submission.'], 400);
}

$user = getCurrentUser();

try {
    $pdo = getDB();

    $catStmt = $pdo->prepare('SELECT id, slug, name FROM categories WHERE slug = :slug LIMIT 1');
    $catStmt->execute([':slug' => $slug]);
    $category = $catStmt->fetch();

    if (!$category) {
        jsonResponse(['success' => false, 'error' => 'Category not found.'], 404);
    }

    $questionIds = [];
    foreach ($answers as $qid => $selected) {
        $idInt = (int)$qid;
        if ($idInt > 0) {
            $questionIds[] = $idInt;
        }
    }
    $questionIds = array_values(array_unique($questionIds));

    if (empty($questionIds)) {
        jsonResponse(['success' => false, 'error' => 'No valid questions submitted.'], 400);
    }

    $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
    $qStmt = $pdo->prepare("
        SELECT id, question_type, question_text, code_snippet, code_language, media_type, media_url,
               option_a, option_b, option_c, option_d, correct_option, correct_answer, explanation, difficulty
        FROM questions
        WHERE category_id = ? AND id IN ({$placeholders})
    ");
    $qStmt->execute(array_merge([(int)$category['id']], $questionIds));
    $rows = $qStmt->fetchAll();

    if (empty($rows)) {
        jsonResponse(['success' => false, 'error' => 'Submitted questions do not match this category.'], 400);
    }

    $score = 0;
    $review = [];
    $toInsert = [];

    foreach ($rows as $row) {
        $qid = (int)$row['id'];
        $rawSelected = isset($answers[(string)$qid]) ? $answers[(string)$qid] : '';
        $graded = gradeQuestionAnswer($row, $rawSelected);
        $isCorrect = $graded['is_correct'];

        if ($isCorrect) {
            $score++;
        }

        $toInsert[] = [
            'question_id'     => $qid,
            'selected_option' => $graded['selected'],
            'is_correct'      => $isCorrect ? 1 : 0,
        ];

        $review[] = [
            'question_id'     => $qid,
            'difficulty'      => (string)$row['difficulty'],
            'question_type'   => (string)$row['question_type'],
            'question_text'   => (string)$row['question_text'],
            'code_snippet'    => !empty($row['code_snippet']) ? (string)$row['code_snippet'] : null,
            'code_language'   => !empty($row['code_language']) ? (string)$row['code_language'] : null,
            'options'         => [
                'A' => (string)$row['option_a'],
                'B' => (string)$row['option_b'],
                'C' => (string)$row['option_c'],
                'D' => (string)$row['option_d'],
            ],
            'selected_option' => $graded['selected'],
            'correct_option'  => $graded['correct'],
            'is_correct'      => $isCorrect,
            'explanation'     => (string)$row['explanation'],
        ];
    }

    $total = count($rows);
    $percentage = $total > 0 ? round(($score / $total) * 100, 2) : 0;

    $pdo->beginTransaction();

    $insertAttempt = $pdo->prepare('
        INSERT INTO quiz_attempts (user_id, category_id, score, total_questions, percentage, time_taken_seconds)
        VALUES (:uid, :cid, :score, :total, :pct, :time_taken)
    ');
    $insertAttempt->execute([
        ':uid'        => $user['id'],
        ':cid'        => (int)$category['id'],
        ':score'      => $score,
        ':total'      => $total,
        ':pct'        => $percentage,
        ':time_taken' => $timeTaken,
    ]);

    $attemptId = (int)$pdo->lastInsertId();

    $insertAns = $pdo->prepare('
        INSERT INTO quiz_attempt_answers (attempt_id, question_id, selected_option, is_correct)
        VALUES (:aid, :qid, :sel, :ok)
    ');
    foreach ($toInsert as $item) {
        $insertAns->execute([
            ':aid' => $attemptId,
            ':qid' => $item['question_id'],
            ':sel' => $item['selected_option'],
            ':ok'  => $item['is_correct'],
        ]);
    }

    $pdo->commit();
    unset($_SESSION['active_quiz']);

    $gamification = awardQuizGamification(
        $pdo,
        $user['id'],
        $category['slug'],
        $score,
        $total,
        $percentage,
        $timeTaken
    );

    jsonResponse([
        'success' => true,
        'result'  => [
            'attempt_id'         => $attemptId,
            'category'           => $category['name'],
            'category_slug'      => $category['slug'],
            'score'              => $score,
            'total_questions'    => $total,
            'percentage'         => $percentage,
            'time_taken_seconds' => $timeTaken,
            'certificate_ready'  => ($percentage >= 80),
            'gamification'       => $gamification,
            'review'             => $review,
        ],
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Could not save quiz results.'], 500);
}
