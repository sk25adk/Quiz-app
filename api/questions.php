<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../config/quiz_helpers.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Please sign in to play a quiz.'], 401);
}

$slug = isset($_GET['category']) ? trim(strtolower((string)$_GET['category'])) : '';
if ($slug === '') {
    jsonResponse(['success' => false, 'error' => 'Missing category parameter.'], 400);
}

$appSettings = getAppSettings();
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (int)$appSettings['default_question_count'];
if ($limit < 1) {
    $limit = (int)$appSettings['default_question_count'];
} elseif ($limit > 25) {
    $limit = 25;
}

$difficulty = isset($_GET['difficulty']) ? trim(strtolower((string)$_GET['difficulty'])) : 'all';
$allowedDiffs = ['easy', 'medium', 'hard'];

try {
    $pdo = getDB();

    $catStmt = $pdo->prepare(
        'SELECT id, slug, name, description, icon, accent_color, time_limit_seconds, is_active FROM categories WHERE slug = :slug LIMIT 1'
    );
    $catStmt->execute([':slug' => $slug]);
    $category = $catStmt->fetch();

    if (!$category) {
        jsonResponse(['success' => false, 'error' => 'Category not found.'], 404);
    }

    if ((int)$category['is_active'] !== 1) {
        jsonResponse(['success' => false, 'error' => 'This category is currently disabled.'], 403);
    }

    $seed = isset($_GET['seed']) && $_GET['seed'] !== '' ? (int)$_GET['seed'] : random_int(1, 1000000);
    if ($seed <= 0) $seed = random_int(1, 1000000);

    $ids = [];
    if (isset($_GET['ids']) && $_GET['ids'] !== '') {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string)$_GET['ids'])),
            function ($v) { return $v > 0; }
        )));
        if (count($ids) > 100) $ids = array_slice($ids, 0, 100);
    }

    $params = [':cid' => (int)$category['id']];
    $diffSql = '';
    if (in_array($difficulty, $allowedDiffs, true)) {
        $diffSql = ' AND difficulty = :diff';
        $params[':diff'] = $difficulty;
    }

    if ($ids) {
        $placeholders = [];
        $qParams = [':cid' => (int)$category['id']];
        foreach ($ids as $i => $id) {
            $key = ':id' . $i;
            $placeholders[] = $key;
            $qParams[$key] = $id;
        }
        $qSql = "
            SELECT id, difficulty, question_type, question_text, code_snippet, code_language,
                   media_type, media_url, media_alt, math_latex, option_a, option_b, option_c, option_d
            FROM questions
            WHERE category_id = :cid AND id IN (" . implode(',', $placeholders) . "){$diffSql}
        ";
        $qStmt = $pdo->prepare($qSql);
        $qStmt->execute($qParams);
    } else {
        $qSql = "
            SELECT id, difficulty, question_type, question_text, code_snippet, code_language,
                   media_type, media_url, media_alt, math_latex, option_a, option_b, option_c, option_d
            FROM questions
            WHERE category_id = :cid{$diffSql}
            ORDER BY RAND({$seed})
            LIMIT {$limit}
        ";
        $qStmt = $pdo->prepare($qSql);
        $qStmt->execute($params);
    }
    $rows = $qStmt->fetchAll();

    if (empty($rows)) {
        jsonResponse(['success' => false, 'error' => 'No questions found for this selection.'], 404);
    }

    $questions = array_map(function ($row) use ($seed) {
        return serializePublicQuestion($row, $seed);
    }, $rows);

    // Store active quiz start metadata in session for basic integrity
    $_SESSION['active_quiz'] = [
        'category_id'  => (int)$category['id'],
        'question_ids' => array_column($questions, 'id'),
        'seed'         => $seed,
        'started_at'   => time(),
    ];

    $timeLimit = (int)$category['time_limit_seconds'] > 0
        ? (int)$category['time_limit_seconds']
        : (int)$appSettings['default_time_limit_seconds'];

    jsonResponse([
        'success'  => true,
        'category' => [
            'id'                 => (int)$category['id'],
            'slug'               => (string)$category['slug'],
            'name'               => (string)$category['name'],
            'description'        => (string)$category['description'],
            'icon'               => (string)$category['icon'],
            'accent_color'       => (string)$category['accent_color'],
            'time_limit_seconds' => $timeLimit,
        ],
        'questions' => $questions,
        'seed'      => $seed,
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load quiz questions.'], 500);
}
