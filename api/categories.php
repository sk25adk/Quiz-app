<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = getDB();
    $user = getCurrentUser();

    if ($user) {
        $sql = '
            SELECT
                c.id,
                c.slug,
                c.name,
                c.description,
                c.icon,
                c.accent_color,
                c.time_limit_seconds,
                COUNT(DISTINCT q.id) AS question_count,
                COUNT(DISTINCT a.id) AS attempts_count,
                COALESCE(MAX(a.percentage), 0) AS best_percentage
            FROM categories c
            LEFT JOIN questions q ON q.category_id = c.id
            LEFT JOIN quiz_attempts a ON a.category_id = c.id AND a.user_id = :uid
            WHERE c.is_active = 1
            GROUP BY c.id
            ORDER BY c.sort_order ASC, c.name ASC
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $user['id']]);
    } else {
        $sql = '
            SELECT
                c.id,
                c.slug,
                c.name,
                c.description,
                c.icon,
                c.accent_color,
                c.time_limit_seconds,
                COUNT(DISTINCT q.id) AS question_count,
                0 AS attempts_count,
                0 AS best_percentage
            FROM categories c
            LEFT JOIN questions q ON q.category_id = c.id
            WHERE c.is_active = 1
            GROUP BY c.id
            ORDER BY c.sort_order ASC, c.name ASC
        ';
        $stmt = $pdo->query($sql);
    }

    $categories = [];
    foreach ($stmt->fetchAll() as $row) {
        $categories[] = [
            'id'                 => (int)$row['id'],
            'slug'               => (string)$row['slug'],
            'name'               => (string)$row['name'],
            'description'        => (string)$row['description'],
            'icon'               => (string)$row['icon'],
            'accent_color'       => (string)$row['accent_color'],
            'time_limit_seconds' => (int)$row['time_limit_seconds'],
            'question_count'     => (int)$row['question_count'],
            'attempts_count'     => (int)$row['attempts_count'],
            'best_percentage'    => (float)$row['best_percentage'],
        ];
    }

    jsonResponse(['success' => true, 'categories' => $categories]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load categories.'], 500);
}
