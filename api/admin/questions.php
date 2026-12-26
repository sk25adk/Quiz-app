<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/audit.php';

requireAdminApi();

$allowedDiffs = ['easy', 'medium', 'hard'];
$allowedOpts  = ['A', 'B', 'C', 'D'];
$allowedTypes = ['mcq', 'multi', 'true_false', 'short_answer'];
$allowedMedia = ['none', 'image', 'video', 'audio'];

function mediaExtension($url) {
    $path = parse_url((string)$url, PHP_URL_PATH);
    if (!$path) $path = (string)$url;
    return strtolower(pathinfo((string)basename($path), PATHINFO_EXTENSION));
}

function allowedMediaExtension($type, $url) {
    $map = [
        'image' => ['png', 'jpg', 'jpeg', 'gif', 'webp'],
        'video' => ['mp4', 'webm', 'ogv', 'ogg', 'm4v'],
        'audio' => ['mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac'],
    ];
    if (!isset($map[$type])) return true;
    return in_array(mediaExtension($url), $map[$type], true);
}

function validateQuestionRow($row, $categoryMap) {
    global $allowedDiffs, $allowedOpts, $allowedTypes, $allowedMedia;

    // Resolve category_id from category_id, category_slug, or category/category_name
    $categoryId = 0;
    if (isset($row['category_id']) && (int)$row['category_id'] > 0) {
        $cid = (int)$row['category_id'];
        if (isset($categoryMap['by_id'][$cid])) {
            $categoryId = $cid;
        }
    }
    if ($categoryId === 0) {
        foreach (['category_slug', 'category', 'category_name'] as $key) {
            if (!empty($row[$key])) {
                $lookup = strtolower(trim((string)$row[$key]));
                if (isset($categoryMap['by_slug'][$lookup])) {
                    $categoryId = $categoryMap['by_slug'][$lookup];
                    break;
                }
                if (isset($categoryMap['by_name'][$lookup])) {
                    $categoryId = $categoryMap['by_name'][$lookup];
                    break;
                }
            }
        }
    }
    if ($categoryId === 0) {
        return ['error' => 'Invalid or unknown category.'];
    }

    $difficulty = isset($row['difficulty']) ? strtolower(trim((string)$row['difficulty'])) : 'easy';
    if (!in_array($difficulty, $allowedDiffs, true)) {
        return ['error' => 'Difficulty must be easy, medium, or hard.'];
    }

    $questionText = isset($row['question_text']) ? trim((string)$row['question_text']) : '';
    if ($questionText === '') {
        return ['error' => 'Question text is required.'];
    }

    $qType = isset($row['question_type']) ? strtolower(trim((string)$row['question_type'])) : 'mcq';
    if (!in_array($qType, $allowedTypes, true)) {
        $qType = 'mcq';
    }

    $codeSnippet = isset($row['code_snippet']) ? trim((string)$row['code_snippet']) : '';
    if (strlen($codeSnippet) > 20000) $codeSnippet = substr($codeSnippet, 0, 20000);
    $codeLang = isset($row['code_language']) ? strtolower(trim((string)$row['code_language'])) : '';
    if (!in_array($codeLang, ['html', 'css', 'javascript', 'php', 'sql'], true)) {
        $codeLang = $codeSnippet !== '' ? 'javascript' : '';
    }

    $mediaType = isset($row['media_type']) ? strtolower(trim((string)$row['media_type'])) : 'none';
    if (!in_array($mediaType, $allowedMedia, true)) {
        $mediaType = 'none';
    }
    $mediaUrl = isset($row['media_url']) ? trim((string)$row['media_url']) : '';
    if ($mediaUrl === '' || $mediaType === 'none') {
        $mediaType = 'none';
        $mediaUrl = '';
    } elseif (!preg_match('#^(https?://|/|[a-zA-Z0-9._-]+/)#', $mediaUrl)) {
        return ['error' => 'Media URL must be a valid http(s) URL or relative path.'];
    } elseif (!allowedMediaExtension($mediaType, $mediaUrl)) {
        return ['error' => 'Media URL extension is not allowed for ' . $mediaType . '.'];
    }

    $mediaAlt = isset($row['media_alt']) ? trim((string)$row['media_alt']) : '';
    if (mb_strlen($mediaAlt) > 255) $mediaAlt = substr($mediaAlt, 0, 255);
    $mathLatex = isset($row['math_latex']) ? trim((string)$row['math_latex']) : '';
    if (strlen($mathLatex) > 4000) $mathLatex = substr($mathLatex, 0, 4000);

    $optA = isset($row['option_a']) ? trim((string)$row['option_a']) : '';
    $optB = isset($row['option_b']) ? trim((string)$row['option_b']) : '';
    $optC = isset($row['option_c']) ? trim((string)$row['option_c']) : '';
    $optD = isset($row['option_d']) ? trim((string)$row['option_d']) : '';

    $correctOption = 'A';
    $correctAnswer = null;

    if ($qType === 'true_false') {
        $optA = 'True';
        $optB = 'False';
        $optC = '-';
        $optD = '-';
        $rawCor = isset($row['correct_answer']) && trim((string)$row['correct_answer']) !== ''
            ? strtoupper(trim((string)$row['correct_answer']))
            : strtoupper(trim((string)($row['correct_option'] ?? 'TRUE')));
        if ($rawCor === 'B' || $rawCor === 'FALSE') {
            $correctOption = 'B';
            $correctAnswer = 'FALSE';
        } else {
            $correctOption = 'A';
            $correctAnswer = 'TRUE';
        }
    } elseif ($qType === 'short_answer') {
        $rawAns = isset($row['correct_answer']) ? trim((string)$row['correct_answer']) : '';
        if ($rawAns === '') {
            return ['error' => 'Expected answer is required for Short Answer questions.'];
        }
        $optA = '-'; $optB = '-'; $optC = '-'; $optD = '-';
        $correctOption = 'A';
        $correctAnswer = substr($rawAns, 0, 255);
    } elseif ($qType === 'multi') {
        if ($optA === '' || $optB === '' || $optC === '' || $optD === '') {
            return ['error' => 'All four options (A, B, C, D) are required.'];
        }
        $rawMulti = isset($row['correct_answer']) && trim((string)$row['correct_answer']) !== ''
            ? (string)$row['correct_answer']
            : (string)($row['correct_option'] ?? '');
        $parts = array_filter(array_map(function ($v) { return strtoupper(trim($v)); }, explode(',', $rawMulti)), function ($v) use ($allowedOpts) {
            return in_array($v, $allowedOpts, true);
        });
        $parts = array_values(array_unique($parts));
        sort($parts);
        if (empty($parts)) {
            return ['error' => 'Select at least one correct option (e.g. A,C) for Multi-Select.'];
        }
        $correctOption = $parts[0];
        $correctAnswer = implode(',', $parts);
    } else {
        if ($optA === '' || $optB === '' || $optC === '' || $optD === '') {
            return ['error' => 'All four options (A, B, C, D) are required.'];
        }
        $correct = isset($row['correct_option']) ? strtoupper(trim((string)$row['correct_option'])) : '';
        if (!in_array($correct, $allowedOpts, true)) {
            return ['error' => 'Correct option must be A, B, C, or D.'];
        }
        $correctOption = $correct;
        $correctAnswer = $correct;
    }

    $explanation = isset($row['explanation']) ? trim((string)$row['explanation']) : '';
    if (strlen($explanation) > 400) {
        $explanation = substr($explanation, 0, 400);
    }

    return [
        'data' => [
            'category_id'    => $categoryId,
            'difficulty'     => $difficulty,
            'question_type'  => $qType,
            'question_text'  => $questionText,
            'code_snippet'   => $codeSnippet !== '' ? $codeSnippet : null,
            'code_language'  => $codeLang !== '' ? $codeLang : null,
            'media_type'     => $mediaType,
            'media_url'      => $mediaUrl !== '' ? substr($mediaUrl, 0, 500) : null,
            'media_alt'      => $mediaAlt !== '' ? $mediaAlt : null,
            'math_latex'     => $mathLatex !== '' ? $mathLatex : null,
            'option_a'       => substr($optA, 0, 255),
            'option_b'       => substr($optB, 0, 255),
            'option_c'       => substr($optC, 0, 255),
            'option_d'       => substr($optD, 0, 255),
            'correct_option' => $correctOption,
            'correct_answer' => $correctAnswer,
            'explanation'    => $explanation,
        ],
    ];
}

function loadCategoryMap($pdo) {
    $map = ['by_id' => [], 'by_slug' => [], 'by_name' => []];
    $stmt = $pdo->query('SELECT id, slug, name FROM categories');
    foreach ($stmt->fetchAll() as $row) {
        $id = (int)$row['id'];
        $map['by_id'][$id] = $id;
        $map['by_slug'][strtolower((string)$row['slug'])] = $id;
        $map['by_name'][strtolower((string)$row['name'])] = $id;
    }
    return $map;
}

function parseCsvRows($csvText) {
    $lines = preg_split('/\r\n|\r|\n/', trim((string)$csvText));
    if (!$lines || count($lines) < 2) {
        return [];
    }

    $headers = str_getcsv(array_shift($lines));
    if (!$headers) {
        return [];
    }
    $headers = array_map(function ($h) {
        return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$h)));
    }, $headers);

    $rows = [];
    foreach ($lines as $line) {
        if (trim($line) === '') {
            continue;
        }
        $values = str_getcsv($line);
        $assoc = [];
        foreach ($headers as $i => $key) {
            if ($key !== '') {
                $assoc[$key] = isset($values[$i]) ? $values[$i] : '';
            }
        }
        $rows[] = $assoc;
    }
    return $rows;
}

try {
    $pdo = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
        $difficulty = isset($_GET['difficulty']) ? strtolower(trim((string)$_GET['difficulty'])) : 'all';
        $search     = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $export     = isset($_GET['export']) ? strtolower(trim((string)$_GET['export'])) : '';

        $where = [];
        $params = [];

        if ($categoryId > 0) {
            $where[] = 'q.category_id = :cid';
            $params[':cid'] = $categoryId;
        }
        if (in_array($difficulty, $allowedDiffs, true)) {
            $where[] = 'q.difficulty = :diff';
            $params[':diff'] = $difficulty;
        }
        if ($search !== '') {
            $where[] = '(q.question_text LIKE :q1 OR q.option_a LIKE :q2 OR q.option_b LIKE :q3 OR q.option_c LIKE :q4 OR q.option_d LIKE :q5 OR q.explanation LIKE :q6)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
            $params[':q6'] = $like;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "
            SELECT
                q.id,
                q.category_id,
                c.slug AS category_slug,
                c.name AS category_name,
                c.accent_color,
                q.difficulty,
                q.question_type,
                q.question_text,
                q.code_snippet,
                q.code_language,
                q.media_type,
                q.media_url,
                q.media_alt,
                q.math_latex,
                q.option_a,
                q.option_b,
                q.option_c,
                q.option_d,
                q.correct_option,
                q.correct_answer,
                q.explanation,
                q.created_at
            FROM questions q
            INNER JOIN categories c ON c.id = q.category_id
            {$whereSql}
            ORDER BY q.id DESC
        ";

        if ($export === '') {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = max(1, min(100, (int)($_GET['per_page'] ?? 25)));
            $offset = ($page - 1) * $perPage;

            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM (' . $sql . ') AS count_all');
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();
            $totalPages = max(1, (int)ceil($total / $perPage));

            $sql .= ' LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;
        } else {
            $page = 1;
            $perPage = 25;
            $total = 0;
            $totalPages = 1;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if ($export === 'json') {
            $exportData = [];
            foreach ($rows as $row) {
                $exportData[] = [
                    'category_slug'  => (string)$row['category_slug'],
                    'difficulty'     => (string)$row['difficulty'],
                    'question_text'  => (string)$row['question_text'],
                    'option_a'       => (string)$row['option_a'],
                    'option_b'       => (string)$row['option_b'],
                    'option_c'       => (string)$row['option_c'],
                    'option_d'       => (string)$row['option_d'],
                    'correct_option' => (string)$row['correct_option'],
                    'explanation'    => (string)$row['explanation'],
                    'code_snippet'   => (string)($row['code_snippet'] ?? ''),
                    'code_language'  => (string)($row['code_language'] ?? ''),
                    'media_type'     => (string)($row['media_type'] ?? 'none'),
                    'media_url'      => (string)($row['media_url'] ?? ''),
                    'media_alt'      => (string)($row['media_alt'] ?? ''),
                    'math_latex'     => (string)($row['math_latex'] ?? ''),
                ];
            }
            $filename = 'quizverse-questions-' . date('Y-m-d') . '.json';
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($export === 'csv') {
            $filename = 'quizverse-questions-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'category_slug',
                'difficulty',
                'question_text',
                'option_a',
                'option_b',
                'option_c',
                'option_d',
                'correct_option',
                'explanation',
                'code_snippet',
                'code_language',
                'media_type',
                'media_url',
                'media_alt',
                'math_latex',
            ]);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['category_slug'],
                    $row['difficulty'],
                    $row['question_text'],
                    $row['option_a'],
                    $row['option_b'],
                    $row['option_c'],
                    $row['option_d'],
                    $row['correct_option'],
                    $row['explanation'],
                    $row['code_snippet'] ?? '',
                    $row['code_language'] ?? '',
                    $row['media_type'] ?? 'none',
                    $row['media_url'] ?? '',
                    $row['media_alt'] ?? '',
                    $row['math_latex'] ?? '',
                ]);
            }
            fclose($out);
            exit;
        }

        $questions = [];
        foreach ($rows as $row) {
            $questions[] = [
                'id'             => (int)$row['id'],
                'category_id'    => (int)$row['category_id'],
                'category_slug'  => (string)$row['category_slug'],
                'category_name'  => (string)$row['category_name'],
                'accent_color'   => (string)$row['accent_color'],
                'difficulty'     => (string)$row['difficulty'],
                'question_type'  => (string)$row['question_type'],
                'question_text'  => (string)$row['question_text'],
                'code_snippet'   => !empty($row['code_snippet']) ? (string)$row['code_snippet'] : '',
                'code_language'  => !empty($row['code_language']) ? (string)$row['code_language'] : 'javascript',
                'media_type'     => !empty($row['media_type']) ? (string)$row['media_type'] : 'none',
                'media_url'      => !empty($row['media_url']) ? (string)$row['media_url'] : '',
                'media_alt'      => !empty($row['media_alt']) ? (string)$row['media_alt'] : '',
                'math_latex'     => !empty($row['math_latex']) ? (string)$row['math_latex'] : '',
                'option_a'       => (string)$row['option_a'],
                'option_b'       => (string)$row['option_b'],
                'option_c'       => (string)$row['option_c'],
                'option_d'       => (string)$row['option_d'],
                'correct_option' => (string)$row['correct_option'],
                'correct_answer' => !empty($row['correct_answer']) ? (string)$row['correct_answer'] : (string)$row['correct_option'],
                'explanation'    => (string)$row['explanation'],
                'created_at'     => (string)$row['created_at'],
            ];
        }

        jsonResponse([
            'success'    => true,
            'total'      => $total,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
            ],
            'questions'  => $questions,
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
    $categoryMap = loadCategoryMap($pdo);

    if ($action === 'create') {
        $validated = validateQuestionRow($input, $categoryMap);
        if (isset($validated['error'])) {
            jsonResponse(['success' => false, 'error' => $validated['error']], 400);
        }
        $d = $validated['data'];

        $stmt = $pdo->prepare('
            INSERT INTO questions
                (category_id, difficulty, question_type, question_text, code_snippet, code_language,
                 media_type, media_url, media_alt, math_latex, option_a, option_b, option_c, option_d,
                 correct_option, correct_answer, explanation)
            VALUES
                (:cid, :diff, :qtype, :qtext, :code, :clang, :mtype, :murl, :alt, :math,
                 :oa, :ob, :oc, :od, :correct, :cans, :exp)
        ');
        $stmt->execute([
            ':cid'     => $d['category_id'],
            ':diff'    => $d['difficulty'],
            ':qtype'   => $d['question_type'],
            ':qtext'   => $d['question_text'],
            ':code'    => $d['code_snippet'],
            ':clang'   => $d['code_language'],
            ':mtype'   => $d['media_type'],
            ':murl'    => $d['media_url'],
            ':alt'     => $d['media_alt'],
            ':math'    => $d['math_latex'],
            ':oa'      => $d['option_a'],
            ':ob'      => $d['option_b'],
            ':oc'      => $d['option_c'],
            ':od'      => $d['option_d'],
            ':correct' => $d['correct_option'],
            ':cans'    => $d['correct_answer'],
            ':exp'     => $d['explanation'],
        ]);

        $newId = (int)$pdo->lastInsertId();
        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'question.create', 'question', $newId, 'Question #' . $newId, 'success', 201,
            json_encode(['category_id' => $d['category_id'], 'difficulty' => $d['difficulty'], 'type' => $d['question_type']]));
        jsonResponse(['success' => true, 'id' => $newId], 201);
    }

    if ($action === 'update') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid question ID.'], 400);
        }

        $validated = validateQuestionRow($input, $categoryMap);
        if (isset($validated['error'])) {
            jsonResponse(['success' => false, 'error' => $validated['error']], 400);
        }
        $d = $validated['data'];

        $stmt = $pdo->prepare('
            UPDATE questions
            SET category_id = :cid,
                difficulty = :diff,
                question_type = :qtype,
                question_text = :qtext,
                code_snippet = :code,
                code_language = :clang,
                media_type = :mtype,
                media_url = :murl,
                media_alt = :alt,
                math_latex = :math,
                option_a = :oa,
                option_b = :ob,
                option_c = :oc,
                option_d = :od,
                correct_option = :correct,
                correct_answer = :cans,
                explanation = :exp
            WHERE id = :id
        ');
        $stmt->execute([
            ':cid'     => $d['category_id'],
            ':diff'    => $d['difficulty'],
            ':qtype'   => $d['question_type'],
            ':qtext'   => $d['question_text'],
            ':code'    => $d['code_snippet'],
            ':clang'   => $d['code_language'],
            ':mtype'   => $d['media_type'],
            ':murl'    => $d['media_url'],
            ':alt'     => $d['media_alt'],
            ':math'    => $d['math_latex'],
            ':oa'      => $d['option_a'],
            ':ob'      => $d['option_b'],
            ':oc'      => $d['option_c'],
            ':od'      => $d['option_d'],
            ':correct' => $d['correct_option'],
            ':cans'    => $d['correct_answer'],
            ':exp'     => $d['explanation'],
            ':id'      => $id,
        ]);

        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'question.update', 'question', $id, 'Question #' . $id, 'success', 200,
            json_encode(['category_id' => $d['category_id'], 'difficulty' => $d['difficulty'], 'type' => $d['question_type']]));
        jsonResponse(['success' => true]);
    }

    if ($action === 'delete') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid question ID.'], 400);
        }

        $del = $pdo->prepare('DELETE FROM questions WHERE id = :id');
        $del->execute([':id' => $id]);

        if ($del->rowCount() === 0) {
            jsonResponse(['success' => false, 'error' => 'Question not found.'], 404);
        }

        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'question.delete', 'question', $id, 'Question #' . $id, 'success', 200);
        jsonResponse(['success' => true]);
    }

    if ($action === 'bulk') {
        $ids = isset($input['ids']) && is_array($input['ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $input['ids']), function ($v) { return $v > 0; })))
            : [];
        if (empty($ids)) {
            jsonResponse(['success' => false, 'error' => 'No questions selected.'], 400);
        }
        $bulkAction = isset($input['bulk_action']) ? strtolower(trim((string)$input['bulk_action'])) : '';
        if (!in_array($bulkAction, ['delete', 'duplicate'], true)) {
            jsonResponse(['success' => false, 'error' => 'Unknown bulk action.'], 400);
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $pdo->beginTransaction();

            if ($bulkAction === 'delete') {
                $stmt = $pdo->prepare("DELETE FROM questions WHERE id IN ({$placeholders})");
                $stmt->execute($ids);
                $count = $stmt->rowCount();
                $pdo->commit();
                auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'question.bulk_delete', 'question', implode(',', array_slice($ids, 0, 20)), count($ids) . ' question(s) selected', 'success', 200, json_encode(['count' => $count]));
                jsonResponse(['success' => true, 'bulk_action' => 'delete', 'count' => $count]);
            }

            $sel = $pdo->prepare("SELECT * FROM questions WHERE id IN ({$placeholders})");
            $sel->execute($ids);
            $rows = $sel->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Questions not found.'], 404);
            }

            $insertCols = array_values(array_filter(array_keys($rows[0]), function ($c) { return $c !== 'id'; }));
            $insert = $pdo->prepare('INSERT INTO questions (' . implode(',', $insertCols) . ') VALUES (' .
                implode(',', array_fill(0, count($insertCols), '?')) . ')');

            $count = 0;
            foreach ($rows as $row) {
                $vals = [];
                foreach ($insertCols as $c) {
                    $v = array_key_exists($c, $row) ? $row[$c] : null;
                    if ($c === 'question_text' && is_string($v)) $v .= ' (copy)';
                    $vals[] = $v;
                }
                $insert->execute($vals);
                $count++;
            }
            $pdo->commit();
            auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'question.bulk_duplicate', 'question', implode(',', array_slice($ids, 0, 20)), count($ids) . ' question(s) selected', 'success', 200, json_encode(['count' => $count]));
            jsonResponse(['success' => true, 'bulk_action' => 'duplicate', 'count' => $count]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Bulk operation failed.'], 500);
        }
    }

    if ($action === 'import') {
        $format = isset($input['format']) ? strtolower(trim((string)$input['format'])) : 'json';
        $rows = [];

        if (isset($input['rows']) && is_array($input['rows'])) {
            $rows = $input['rows'];
        } elseif ($format === 'csv' && isset($input['content'])) {
            $rows = parseCsvRows($input['content']);
        } elseif ($format === 'json' && isset($input['content'])) {
            $decoded = json_decode((string)$input['content'], true);
            if (!is_array($decoded)) {
                jsonResponse(['success' => false, 'error' => 'Invalid JSON format. Expected an array of question objects.'], 400);
            }
            $rows = $decoded;
        }

        if (empty($rows)) {
            jsonResponse(['success' => false, 'error' => 'No valid question rows found to import.'], 400);
        }

        if (count($rows) > 500) {
            jsonResponse(['success' => false, 'error' => 'Please import at most 500 questions at a time.'], 400);
        }

        $insert = $pdo->prepare('
            INSERT INTO questions
                (category_id, difficulty, question_text, code_snippet, code_language,
                 media_type, media_url, media_alt, math_latex, option_a, option_b, option_c, option_d,
                 correct_option, explanation)
            VALUES
                (:cid, :diff, :qtext, :code, :clang, :mtype, :murl, :alt, :math,
                 :oa, :ob, :oc, :od, :correct, :exp)
        ');

        $imported = 0;
        $errors = [];

        $pdo->beginTransaction();
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                $errors[] = 'Row ' . ($index + 1) . ': Invalid row format.';
                continue;
            }
            $validated = validateQuestionRow($row, $categoryMap);
            if (isset($validated['error'])) {
                if (count($errors) < 15) {
                    $errors[] = 'Row ' . ($index + 1) . ': ' . $validated['error'];
                }
                continue;
            }
            $d = $validated['data'];
            $insert->execute([
                ':cid'     => $d['category_id'],
                ':diff'    => $d['difficulty'],
                ':qtext'   => $d['question_text'],
                ':code'    => $d['code_snippet'],
                ':clang'   => $d['code_language'],
                ':mtype'   => $d['media_type'],
                ':murl'    => $d['media_url'],
                ':alt'     => $d['media_alt'],
                ':math'    => $d['math_latex'],
                ':oa'      => $d['option_a'],
                ':ob'      => $d['option_b'],
                ':oc'      => $d['option_c'],
                ':od'      => $d['option_d'],
                ':correct' => $d['correct_option'],
                ':exp'     => $d['explanation'],
            ]);
            $imported++;
        }
        $pdo->commit();

        jsonResponse([
            'success'  => true,
            'imported' => $imported,
            'skipped'  => count($rows) - $imported,
            'errors'   => $errors,
        ]);
    }

    jsonResponse(['success' => false, 'error' => 'Unknown action.'], 400);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Database error while managing questions.'], 500);
}
