<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

requireAdminApi();

try {
    $pdo = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $view = isset($_GET['view']) ? strtolower(trim((string)$_GET['view'])) : 'attempts';

        if ($view === 'attempt_detail') {
            $attemptId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if ($attemptId <= 0) {
                jsonResponse(['success' => false, 'error' => 'Invalid attempt ID.'], 400);
            }

            $metaStmt = $pdo->prepare('
                SELECT
                    a.id,
                    a.score,
                    a.total_questions,
                    a.percentage,
                    a.time_taken_seconds,
                    a.created_at,
                    u.username,
                    u.email,
                    c.name AS category_name
                FROM quiz_attempts a
                INNER JOIN users u ON u.id = a.user_id
                INNER JOIN categories c ON c.id = a.category_id
                WHERE a.id = :id
                LIMIT 1
            ');
            $metaStmt->execute([':id' => $attemptId]);
            $meta = $metaStmt->fetch();
            if (!$meta) {
                jsonResponse(['success' => false, 'error' => 'Attempt not found.'], 404);
            }

            $ansStmt = $pdo->prepare('
                SELECT
                    aa.selected_option,
                    aa.is_correct,
                    q.difficulty,
                    q.question_text,
                    q.option_a,
                    q.option_b,
                    q.option_c,
                    q.option_d,
                    q.correct_option,
                    q.explanation
                FROM quiz_attempt_answers aa
                INNER JOIN questions q ON q.id = aa.question_id
                WHERE aa.attempt_id = :aid
                ORDER BY aa.id ASC
            ');
            $ansStmt->execute([':aid' => $attemptId]);

            $answers = [];
            foreach ($ansStmt->fetchAll() as $row) {
                $answers[] = [
                    'difficulty'      => (string)$row['difficulty'],
                    'question_text'   => (string)$row['question_text'],
                    'options'         => [
                        'A' => (string)$row['option_a'],
                        'B' => (string)$row['option_b'],
                        'C' => (string)$row['option_c'],
                        'D' => (string)$row['option_d'],
                    ],
                    'selected_option' => $row['selected_option'] !== null ? (string)$row['selected_option'] : null,
                    'correct_option'  => (string)$row['correct_option'],
                    'is_correct'      => (int)$row['is_correct'] === 1,
                    'explanation'     => (string)$row['explanation'],
                ];
            }

            jsonResponse([
                'success' => true,
                'attempt' => [
                    'id'                 => (int)$meta['id'],
                    'username'           => (string)$meta['username'],
                    'email'              => (string)$meta['email'],
                    'category_name'      => (string)$meta['category_name'],
                    'score'              => (int)$meta['score'],
                    'total_questions'    => (int)$meta['total_questions'],
                    'percentage'         => (float)$meta['percentage'],
                    'time_taken_seconds' => (int)$meta['time_taken_seconds'],
                    'created_at'         => (string)$meta['created_at'],
                    'answers'            => $answers,
                ],
            ]);
        }

        if ($view === 'insights') {
            $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
            $whereSql = $categoryId > 0 ? 'WHERE q.category_id = :cid' : '';

            $sql = "
                SELECT
                    q.id,
                    q.category_id,
                    c.name AS category_name,
                    c.accent_color,
                    q.difficulty,
                    q.question_text,
                    COUNT(aa.id) AS times_answered,
                    COALESCE(SUM(aa.is_correct), 0) AS times_correct,
                    CASE
                        WHEN COUNT(aa.id) > 0 THEN ROUND((SUM(aa.is_correct) / COUNT(aa.id)) * 100, 1)
                        ELSE NULL
                    END AS accuracy
                FROM questions q
                INNER JOIN categories c ON c.id = q.category_id
                LEFT JOIN quiz_attempt_answers aa ON aa.question_id = q.id
                {$whereSql}
                GROUP BY q.id
                ORDER BY
                    CASE WHEN COUNT(aa.id) = 0 THEN 1 ELSE 0 END ASC,
                    accuracy ASC,
                    times_answered DESC
                LIMIT 100
            ";

            $stmt = $pdo->prepare($sql);
            if ($categoryId > 0) {
                $stmt->execute([':cid' => $categoryId]);
            } else {
                $stmt->execute();
            }

            $insights = [];
            foreach ($stmt->fetchAll() as $row) {
                $insights[] = [
                    'id'             => (int)$row['id'],
                    'category_id'    => (int)$row['category_id'],
                    'category_name'  => (string)$row['category_name'],
                    'accent_color'   => (string)$row['accent_color'],
                    'difficulty'     => (string)$row['difficulty'],
                    'question_text'  => (string)$row['question_text'],
                    'times_answered' => (int)$row['times_answered'],
                    'times_correct'  => (int)$row['times_correct'],
                    'accuracy'       => $row['accuracy'] !== null ? (float)$row['accuracy'] : null,
                ];
            }

            jsonResponse(['success' => true, 'insights' => $insights]);
        }

        // Default: attempts log
        $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
        $search     = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

        $where = [];
        $params = [];
        if ($categoryId > 0) {
            $where[] = 'a.category_id = :cid';
            $params[':cid'] = $categoryId;
        }
        if ($search !== '') {
            $where[] = '(u.username LIKE :q1 OR u.email LIKE :q2)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "
            SELECT
                a.id,
                a.score,
                a.total_questions,
                a.percentage,
                a.time_taken_seconds,
                a.created_at,
                u.username,
                u.email,
                c.name AS category_name,
                c.accent_color
            FROM quiz_attempts a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN categories c ON c.id = a.category_id
            {$whereSql}
            ORDER BY a.created_at DESC
            LIMIT 50
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $attempts = [];
        foreach ($stmt->fetchAll() as $row) {
            $attempts[] = [
                'id'                 => (int)$row['id'],
                'username'           => (string)$row['username'],
                'email'              => (string)$row['email'],
                'category_name'      => (string)$row['category_name'],
                'accent_color'       => (string)$row['accent_color'],
                'score'              => (int)$row['score'],
                'total_questions'    => (int)$row['total_questions'],
                'percentage'         => (float)$row['percentage'],
                'time_taken_seconds' => (int)$row['time_taken_seconds'],
                'created_at'         => (string)$row['created_at'],
            ];
        }

        jsonResponse(['success' => true, 'attempts' => $attempts]);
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

    if ($action === 'delete_attempt') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid attempt ID.'], 400);
        }

        $del = $pdo->prepare('DELETE FROM quiz_attempts WHERE id = :id');
        $del->execute([':id' => $id]);

        if ($del->rowCount() === 0) {
            jsonResponse(['success' => false, 'error' => 'Attempt not found.'], 404);
        }

        jsonResponse(['success' => true]);
    }

    jsonResponse(['success' => false, 'error' => 'Unknown action.'], 400);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error while loading analytics.'], 500);
}
