<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
}

$user = getCurrentUser();

try {
    $pdo = getDB();

    $catSlug = isset($_GET['category']) ? strtolower(trim((string)$_GET['category'])) : '';
    $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 50;

    $where = [];
    $params = [':uid' => $user['id']];
    if ($catSlug !== '') {
        $where[] = 'c.slug = :slug';
        $params[':slug'] = $catSlug;
    }

    $stmt = $pdo->prepare('
        SELECT q.id, c.id AS category_id, c.slug AS category_slug, c.name AS category_name
        FROM (
            SELECT aa.question_id, aa.is_correct,
                   ROW_NUMBER() OVER (PARTITION BY aa.question_id ORDER BY a.created_at DESC, aa.id DESC) AS rn
            FROM quiz_attempt_answers aa
            INNER JOIN quiz_attempts a ON a.id = aa.attempt_id
            WHERE a.user_id = :uid
        ) latest
        INNER JOIN questions q ON q.id = latest.question_id
        INNER JOIN categories c ON c.id = q.category_id
        WHERE latest.rn = 1 AND latest.is_correct = 0' . ($where ? ' AND ' . implode(' AND ', $where) : '') . '
        ORDER BY q.id ASC
    ');
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $groups = [];
    foreach ($rows as $row) {
        $slug = (string)$row['category_slug'];
        if (!isset($groups[$slug])) {
            $groups[$slug] = [
                'id'            => (int)$row['category_id'],
                'slug'          => $slug,
                'name'          => (string)$row['category_name'],
                'count'         => 0,
                'question_ids'  => [],
            ];
        }
        $groups[$slug]['count']++;
        if (count($groups[$slug]['question_ids']) < $limit) {
            $groups[$slug]['question_ids'][] = (int)$row['id'];
        }
    }

    usort($groups, function ($a, $b) {
        if ($b['count'] !== $a['count']) return $b['count'] <=> $a['count'];
        return strcmp($a['slug'], $b['slug']);
    });

    $target = null;
    if ($catSlug !== '') {
        foreach ($groups as $g) {
            if ($g['slug'] === $catSlug) { $target = $g; break; }
        }
    } elseif (!empty($groups)) {
        $target = $groups[0];
    }

    jsonResponse([
        'success'       => true,
        'total_missed'  => count($rows),
        'categories'    => array_values($groups),
        'category'      => $target,
        'question_ids'  => $target ? $target['question_ids'] : [],
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load missed questions.'], 500);
}