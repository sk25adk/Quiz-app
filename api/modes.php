<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../config/quiz_helpers.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Please sign in to play quiz modes.'], 401);
}

$user = getCurrentUser();
$allowedDiffs = ['easy', 'medium', 'hard'];
$allowedModes = ['practice', 'survival', 'daily', 'custom', 'blitz'];

function parseCategoryIds($raw) {
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $parts = explode(',', $raw);
    $ids = [];
    foreach ($parts as $p) {
        $n = (int)trim($p);
        if ($n > 0) {
            $ids[] = $n;
        }
    }
    return array_values(array_unique($ids));
}

function formatQuestionRow($row, $seed = null) {
    return serializePublicQuestion($row, $seed);
}

function fetchModeLeaderboard($pdo, $target, $today) {
    try {
        if ($target === 'daily') {
            $stmt = $pdo->prepare("
                SELECT
                    u.username,
                    MAX(s.score) AS best_score,
                    MAX(s.total_answered) AS total_answered,
                    MIN(s.time_taken_seconds) AS best_time,
                    COUNT(s.id) AS plays
                FROM quiz_mode_scores s
                INNER JOIN users u ON u.id = s.user_id
                WHERE s.mode = 'daily' AND s.challenge_date = :today
                GROUP BY u.id
                ORDER BY best_score DESC, best_time ASC
                LIMIT 20
            ");
            $stmt->execute([':today' => $today]);
        } else {
            $stmt = $pdo->prepare('
                SELECT
                    u.username,
                    MAX(s.score) AS best_score,
                    MAX(s.total_answered) AS total_answered,
                    MIN(s.time_taken_seconds) AS best_time,
                    COUNT(s.id) AS plays
                FROM quiz_mode_scores s
                INNER JOIN users u ON u.id = s.user_id
                WHERE s.mode = :mode
                GROUP BY u.id
                ORDER BY best_score DESC, best_time ASC
                LIMIT 20
            ');
            $stmt->execute([':mode' => $target]);
        }

        $entries = [];
        $rank = 1;
        foreach ($stmt->fetchAll() as $row) {
            $entries[] = [
                'rank'           => $rank++,
                'username'       => (string)$row['username'],
                'best_score'     => (int)$row['best_score'],
                'total_answered' => (int)$row['total_answered'],
                'best_time'      => (int)$row['best_time'],
                'plays'          => (int)$row['plays'],
            ];
        }
        return $entries;
    } catch (PDOException $e) {
        return [];
    }
}

try {
    $pdo = getDB();
    $today = gmdate('Y-m-d');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $mode = isset($_GET['mode']) ? strtolower(trim((string)$_GET['mode'])) : '';

        if ($mode === 'leaderboard') {
            $target = isset($_GET['target']) ? strtolower(trim((string)$_GET['target'])) : 'daily';
            if (!in_array($target, ['daily', 'survival', 'blitz'], true)) {
                $target = 'daily';
            }
            jsonResponse([
                'success' => true,
                'target'  => $target,
                'date'    => $today,
                'entries' => fetchModeLeaderboard($pdo, $target, $today),
            ]);
        }

        if (!in_array($mode, $allowedModes, true)) {
            jsonResponse(['success' => false, 'error' => 'Invalid quiz mode.'], 400);
        }

        $difficulty = isset($_GET['difficulty']) ? strtolower(trim((string)$_GET['difficulty'])) : 'all';
        $catIds = isset($_GET['categories']) ? parseCategoryIds($_GET['categories']) : [];

        // Daily Challenge: deterministic seed for today across all active categories
        if ($mode === 'daily') {
            $seed = abs((int)crc32('quizverse-daily-' . $today));
            $sql = "
                SELECT
                    q.id, c.name AS category_name, c.accent_color,
                    q.difficulty, q.question_type, q.question_text,
                    q.code_snippet, q.code_language, q.media_type, q.media_url, q.math_latex, q.media_alt,
                    q.option_a, q.option_b, q.option_c, q.option_d
                FROM questions q
                INNER JOIN categories c ON c.id = q.category_id
                WHERE c.is_active = 1
                ORDER BY RAND({$seed})
                LIMIT 10
            ";
            $rows = $pdo->query($sql)->fetchAll();
            $questions = array_map(function ($row) use ($seed) {
                return formatQuestionRow($row, $seed);
            }, $rows);

            $playedToday = false;
            try {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM quiz_mode_scores WHERE user_id = :uid AND mode = 'daily' AND challenge_date = :today");
                $chk->execute([':uid' => $user['id'], ':today' => $today]);
                $playedToday = ((int)$chk->fetchColumn()) > 0;
            } catch (PDOException $e) {
                $playedToday = false;
            }

            jsonResponse([
                'success'      => true,
                'mode'         => 'daily',
                'date'         => $today,
                'timer'        => 180,
                'played_today' => $playedToday,
                'questions'    => $questions,
                'leaderboard'  => fetchModeLeaderboard($pdo, 'daily', $today),
                'seed'        => $seed,
            ]);
        }

        // Build filtered query for practice, survival, blitz, custom
        $where = ['c.is_active = 1'];
        $params = [];

        if (!empty($catIds)) {
            $placeholders = implode(',', array_fill(0, count($catIds), '?'));
            $where[] = "q.category_id IN ({$placeholders})";
            foreach ($catIds as $cid) {
                $params[] = $cid;
            }
        }

        if (in_array($difficulty, $allowedDiffs, true)) {
            $where[] = 'q.difficulty = ?';
            $params[] = $difficulty;
        }

        $whereSql = implode(' AND ', $where);

        $limit = 10;
        $timer = 0;
        $lives = null;

        if ($mode === 'practice') {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $limit = max(1, min(30, $limit));
            $timer = 0;
        } elseif ($mode === 'survival') {
            $limit = 50;
            $lives = (isset($_GET['lives']) && (int)$_GET['lives'] === 1) ? 1 : 3;
            $timer = 0;
        } elseif ($mode === 'blitz') {
            $limit = 50;
            $timer = 60;
        } elseif ($mode === 'custom') {
            $defaultCount = (int)getAppSetting('default_question_count', 10);
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : $defaultCount;
            $limit = max(1, min(30, $limit));
            $timer = isset($_GET['timer']) ? max(0, min(3600, (int)$_GET['timer'])) : (int)getAppSetting('default_time_limit_seconds', 300);
        }

        $seed = random_int(1, 1000000);
        $sql = "
            SELECT
                q.id, c.name AS category_name, c.accent_color,
                q.difficulty, q.question_type, q.question_text,
                q.code_snippet, q.code_language, q.media_type, q.media_url, q.math_latex, q.media_alt,
                q.option_a, q.option_b, q.option_c, q.option_d
            FROM questions q
            INNER JOIN categories c ON c.id = q.category_id
            WHERE {$whereSql}
            ORDER BY RAND({$seed})
            LIMIT {$limit}
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            jsonResponse(['success' => false, 'error' => 'No questions match your selected categories/difficulty.'], 404);
        }

        jsonResponse([
            'success'   => true,
            'mode'      => $mode,
            'timer'     => $timer,
            'lives'     => $lives,
            'questions' => array_map(function ($row) use ($seed) {
                return formatQuestionRow($row, $seed);
            }, $rows),
            'seed' => $seed,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
    }

    $input = getJsonInput();
    $csrf  = isset($input['csrf_token']) ? $input['csrf_token'] : null;
    if (!verifyCsrfToken($csrf)) {
        jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
    }

    $action = isset($input['action']) ? strtolower(trim((string)$input['action'])) : '';

    // Instant single-question check for Practice / Survival / Blitz
    if ($action === 'check') {
        $qid = isset($input['question_id']) ? (int)$input['question_id'] : 0;
        $selected = isset($input['selected_option']) ? $input['selected_option'] : '';
        $seed = isset($input['seed']) ? (int)$input['seed'] : null;
        if ($qid <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid answer payload.'], 400);
        }

        $stmt = $pdo->prepare('SELECT question_type, option_a, option_b, option_c, option_d, correct_option, correct_answer, explanation FROM questions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $qid]);
        $row = $stmt->fetch();
        if (!$row) {
            jsonResponse(['success' => false, 'error' => 'Question not found.'], 404);
        }

        $shuffle = ($seed !== null) ? qvBuildOptionShuffle($row, $seed) : null;
        $map = ($shuffle && isset($shuffle['map'])) ? $shuffle['map'] : null;
        $inverse = ($shuffle && isset($shuffle['inverse'])) ? $shuffle['inverse'] : null;
        $graded = gradeQuestionAnswer($row, qvMapSelectedToOriginal($selected, $map));
        jsonResponse([
            'success'        => true,
            'is_correct'     => $graded['is_correct'],
            'correct_option' => ($shuffle && isset($shuffle['inverse'])) ? qvMapOriginalToDisplay($graded['correct'], $inverse) : $graded['correct'],
            'explanation'    => (string)$row['explanation'],
        ]);
    }

    // Finish & save score (either batch grading for daily/custom or summary for practice/survival/blitz)
    if ($action === 'finish') {
        $mode = isset($input['mode']) ? strtolower(trim((string)$input['mode'])) : '';
        if (!in_array($mode, $allowedModes, true)) {
            jsonResponse(['success' => false, 'error' => 'Invalid quiz mode.'], 400);
        }

        $timeTaken = isset($input['time_taken_seconds']) ? max(0, (int)$input['time_taken_seconds']) : 0;
        $metaLabel = isset($input['meta_label']) ? substr(trim((string)$input['meta_label']), 0, 120) : '';
        $livesAllowed = isset($input['lives_allowed']) && $input['lives_allowed'] !== null ? (int)$input['lives_allowed'] : null;

        $review = null;
        $score = 0;
        $totalAnswered = 0;

        if (isset($input['answers']) && is_array($input['answers']) && !empty($input['answers'])) {
            $answers = $input['answers'];
            $qIds = [];
            foreach ($answers as $qid => $sel) {
                $idInt = (int)$qid;
                if ($idInt > 0) $qIds[] = $idInt;
            }
            $qIds = array_values(array_unique($qIds));

            if (empty($qIds)) {
                jsonResponse(['success' => false, 'error' => 'No valid questions submitted.'], 400);
            }

            $placeholders = implode(',', array_fill(0, count($qIds), '?'));
            $stmt = $pdo->prepare("
                SELECT q.id, q.difficulty, q.question_type, q.question_text,
                       q.code_snippet, q.code_language, q.media_type, q.media_url, q.math_latex, q.media_alt,
                       q.option_a, q.option_b, q.option_c, q.option_d,
                       q.correct_option, q.correct_answer, q.explanation, c.name AS category_name
                FROM questions q
                INNER JOIN categories c ON c.id = q.category_id
                WHERE q.id IN ({$placeholders})
            ");
            $stmt->execute($qIds);
            $rows = $stmt->fetchAll();

            $seed = isset($input['seed']) ? (int)$input['seed'] : null;
            $review = [];
            foreach ($rows as $row) {
                $idStr = (string)$row['id'];
                $rawSel = isset($answers[$idStr]) ? $answers[$idStr] : '';
                $shuffle = ($seed !== null) ? qvBuildOptionShuffle($row, $seed) : null;
                $map = ($shuffle && isset($shuffle['map'])) ? $shuffle['map'] : null;
                $inverse = ($shuffle && isset($shuffle['inverse'])) ? $shuffle['inverse'] : null;
                $graded = gradeQuestionAnswer($row, qvMapSelectedToOriginal($rawSel, $map));
                $ok = $graded['is_correct'];
                if ($ok) $score++;
                $totalAnswered++;

                $reviewOptions = ($shuffle && isset($shuffle['options'])) ? $shuffle['options'] : [
                    'A' => (string)$row['option_a'],
                    'B' => (string)$row['option_b'],
                    'C' => (string)$row['option_c'],
                    'D' => (string)$row['option_d'],
                ];
                $reviewSelected = ($shuffle && isset($shuffle['inverse'])) ? qvMapOriginalToDisplay($graded['selected'], $inverse) : $graded['selected'];
                $reviewCorrect = ($shuffle && isset($shuffle['inverse'])) ? qvMapOriginalToDisplay($graded['correct'], $inverse) : $graded['correct'];

                $review[] = [
                    'question_id'     => (int)$row['id'],
                    'category_name'   => (string)$row['category_name'],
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
                    'is_correct'      => $ok,
                    'explanation'     => (string)$row['explanation'],
                ];
            }
        } else {
            $score = isset($input['score']) ? max(0, (int)$input['score']) : 0;
            $totalAnswered = isset($input['total_answered']) ? max(0, (int)$input['total_answered']) : $score;
        }

        $challengeDate = ($mode === 'daily') ? $today : null;

        try {
            $ins = $pdo->prepare('
                INSERT INTO quiz_mode_scores
                    (user_id, mode, challenge_date, score, total_answered, lives_allowed, time_taken_seconds, meta_label)
                VALUES
                    (:uid, :mode, :cdate, :score, :total, :lives, :time_taken, :meta)
            ');
            $ins->execute([
                ':uid'        => $user['id'],
                ':mode'       => $mode,
                ':cdate'      => $challengeDate,
                ':score'      => $score,
                ':total'      => $totalAnswered,
                ':lives'      => $livesAllowed,
                ':time_taken' => $timeTaken,
                ':meta'       => $metaLabel,
            ]);
        } catch (PDOException $e) {
            // Still return result cleanly even if migration hasn't run yet
        }

        $percentage = $totalAnswered > 0 ? round(($score / $totalAnswered) * 100, 1) : 0;

        $percentile = null;
        $comparable = 0;
        try {
            $rankStmt = $pdo->prepare('
                SELECT COUNT(*) AS total, SUM(percentage <= :pct) AS at_or_below
                FROM (
                    SELECT CASE WHEN total_answered > 0 THEN score * 100.0 / total_answered ELSE 0 END AS percentage
                    FROM quiz_mode_scores
                    WHERE mode = :mode
                ) AS mode_scores
            ');
            $rankStmt->execute([':pct' => $percentage, ':mode' => $mode]);
            $rank = $rankStmt->fetch();
            $comparable = (int)$rank['total'];
            if ($comparable > 0) {
                $percentile = round(((int)$rank['at_or_below'] / $comparable) * 100, 1);
            }
        } catch (PDOException $e) {
            $percentile = null;
            $comparable = 0;
        }

        $payload = [
            'success' => true,
            'result'  => [
                'mode'               => $mode,
                'score'              => $score,
                'total_answered'     => $totalAnswered,
                'percentage'         => $percentage,
                'time_taken_seconds' => $timeTaken,
                'lives_allowed'      => $livesAllowed,
                'percentile'         => $percentile,
                'comparable_attempts'=> $comparable,
                'review'             => $review,
            ],
        ];

        if (in_array($mode, ['daily', 'survival', 'blitz'], true)) {
            $payload['leaderboard'] = fetchModeLeaderboard($pdo, $mode, $today);
        }

        jsonResponse($payload);
    }

    jsonResponse(['success' => false, 'error' => 'Unknown action.'], 400);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error while running quiz mode.'], 500);
}
