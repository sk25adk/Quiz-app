<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';

if (!getAppSetting('leaderboard_visible', true) && !isAdmin()) {
    jsonResponse(['success' => false, 'error' => 'The leaderboard is currently hidden by the administrator.'], 403);
}

$slug = isset($_GET['category']) ? trim(strtolower((string)$_GET['category'])) : 'all';

try {
    $pdo = getDB();

    if ($slug !== '' && $slug !== 'all') {
        $stmt = $pdo->prepare('
            SELECT
                u.username,
                c.name AS category_name,
                c.slug AS category_slug,
                MAX(a.percentage) AS best_percentage,
                COUNT(a.id) AS attempts,
                MIN(a.time_taken_seconds) AS fastest_time
            FROM quiz_attempts a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN categories c ON c.id = a.category_id
            WHERE c.slug = :slug
            GROUP BY u.id, c.id
            ORDER BY best_percentage DESC, fastest_time ASC, attempts DESC
            LIMIT 25
        ');
        $stmt->execute([':slug' => $slug]);
    } else {
        $stmt = $pdo->query("
            SELECT
                u.username,
                'All Categories' AS category_name,
                'all' AS category_slug,
                ROUND(AVG(a.percentage), 1) AS best_percentage,
                COUNT(a.id) AS attempts,
                ROUND(AVG(a.time_taken_seconds)) AS fastest_time
            FROM quiz_attempts a
            INNER JOIN users u ON u.id = a.user_id
            GROUP BY u.id
            ORDER BY best_percentage DESC, attempts DESC, fastest_time ASC
            LIMIT 25
        ");
    }

    $entries = [];
    $rank = 1;
    foreach ($stmt->fetchAll() as $row) {
        $entries[] = [
            'rank'            => $rank++,
            'username'        => (string)$row['username'],
            'category_name'   => (string)$row['category_name'],
            'category_slug'   => (string)$row['category_slug'],
            'best_percentage' => (float)$row['best_percentage'],
            'attempts'        => (int)$row['attempts'],
            'fastest_time'    => (int)$row['fastest_time'],
        ];
    }

    jsonResponse([
        'success'  => true,
        'category' => $slug,
        'entries'  => $entries,
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load leaderboard.'], 500);
}
