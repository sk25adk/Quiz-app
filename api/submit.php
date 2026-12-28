<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/quiz_helpers.php';
require_once __DIR__ . '/../config/gamification.php';
require_once __DIR__ . '/../config/certificates.php';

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
    $seed = isset($input['seed']) ? (int)$input['seed'] : null;
    $answerTimes = (isset($input['answer_times']) && is_array($input['answer_times'])) ? $input['answer_times'] : [];

    if (empty($questionIds)) {
        jsonResponse(['success' => false, 'error' => 'No valid questions submitted.'], 400);
    }

    $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
    $qStmt = $pdo->prepare("
        SELECT id, question_type, question_text, code_snippet, code_language, media_type, media_url, media_alt, math_latex,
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
        $shuffle = ($seed !== null) ? qvBuildOptionShuffle($row, $seed) : null;
        $map = ($shuffle && isset($shuffle['map'])) ? $shuffle['map'] : null;
        $inverse = ($shuffle && isset($shuffle['inverse'])) ? $shuffle['inverse'] : null;
        $rawOriginal = qvMapSelectedToOriginal($rawSelected, $map);
        $graded = gradeQuestionAnswer($row, $rawOriginal);
        $isCorrect = $graded['is_correct'];

        if ($isCorrect) {
            $score++;
        }

        $toInsert[] = [
            'question_id'     => $qid,
            'selected_option' => $graded['selected'],
            'is_correct'      => $isCorrect ? 1 : 0,
            'time_seconds'    => isset($answerTimes[(string)$qid]) ? max(0, (int)$answerTimes[(string)$qid]) : null,
        ];

        $reviewOptions = ($shuffle && isset($shuffle['options'])) ? $shuffle['options'] : [
            'A' => (string)$row['option_a'],
            'B' => (string)$row['option_b'],
            'C' => (string)$row['option_c'],
            'D' => (string)$row['option_d'],
        ];
        $reviewSelected = ($shuffle && isset($shuffle['inverse'])) ? qvMapOriginalToDisplay($graded['selected'], $inverse) : $graded['selected'];
        $reviewCorrect = ($shuffle && isset($shuffle['inverse'])) ? qvMapOriginalToDisplay($graded['correct'], $inverse) : $graded['correct'];

        $review[] = [
            'question_id'     => $qid,
            'difficulty'      => (string)$row['difficulty'],
            'question_type'   => (string)$row['question_type'],
            'question_text'   => (string)$row['question_text'],
            'code_snippet'    => !empty($row['code_snippet']) ? (string)$row['code_snippet'] : null,
            'code_language'   => !empty($row['code_language']) ? (string)$row['code_language'] : null,
            'media_type'      => !empty($row['media_type']) && $row['media_type'] !== 'none' ? (string)$row['media_type'] : 'none',
            'media_url'       => !empty($row['media_url']) ? (string)$row['media_url'] : null,
            'media_alt'       => !empty($row['media_alt']) ? (string)$row['media_alt'] : null,
            'math_latex'      => !empty($row['math_latex']) ? (string)$row['math_latex'] : null,
            'options'         => $reviewOptions,
            'selected_option' => $reviewSelected,
            'correct_option'  => $reviewCorrect,
            'is_correct'      => $isCorrect,
            'explanation'     => (string)$row['explanation'],
        ];
    }

    $total = count($rows);
    $percentage = $total > 0 ? round(($score / $total) * 100, 2) : 0;

    $pdo->beginTransaction();

    $insertAttempt = $pdo->prepare('
        INSERT INTO quiz_attempts (user_id, category_id, score, total_questions, percentage, time_taken_seconds, seed)
        VALUES (:uid, :cid, :score, :total, :pct, :time_taken, :seed)
    ');
    $insertAttempt->execute([
        ':uid'        => $user['id'],
        ':cid'        => (int)$category['id'],
        ':score'      => $score,
        ':total'      => $total,
        ':pct'        => $percentage,
        ':time_taken' => $timeTaken,
        ':seed'       => $seed,
    ]);

    $attemptId = (int)$pdo->lastInsertId();

    $percentile = null;
    $comparable = 0;
    $rankStmt = $pdo->prepare('
        SELECT COUNT(*) AS total, SUM(percentage <= :pct) AS at_or_below
        FROM quiz_attempts
        WHERE category_id = :cid
    ');
    $rankStmt->execute([':pct' => $percentage, ':cid' => (int)$category['id']]);
    $rank = $rankStmt->fetch();
    $comparable = (int)$rank['total'];
    if ($comparable > 0) {
        $percentile = round(((int)$rank['at_or_below'] / $comparable) * 100, 1);
    }

    $insertAns = $pdo->prepare('
        INSERT INTO quiz_attempt_answers (attempt_id, question_id, selected_option, is_correct, time_seconds, answered_at)
        VALUES (:aid, :qid, :sel, :ok, :time, NOW())
    ');
    foreach ($toInsert as $item) {
        $insertAns->execute([
            ':aid' => $attemptId,
            ':qid' => $item['question_id'],
            ':sel' => $item['selected_option'],
            ':ok'  => $item['is_correct'],
            ':time'=> $item['time_seconds'],
        ]);
    }

    $certificate = ensureCertificateForAttempt($pdo, $attemptId);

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
            'percentile'         => $percentile,
            'comparable_attempts'=> $comparable,
            'certificate_ready'  => ($percentage >= 80 && $certificate !== null),
            'certificate_code' => $certificate['certificate_code'] ?? null,
            'certificate_url'  => $certificate ? certificateVerifyUrl($certificate['certificate_code']) : null,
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
