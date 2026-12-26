<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
}

$user = getCurrentUser();

try {
    $pdo = getDB();

    $statsStmt = $pdo->prepare('
        SELECT
            COUNT(*) AS total_attempts,
            COALESCE(AVG(percentage), 0) AS avg_percentage,
            COALESCE(MAX(percentage), 0) AS best_percentage,
            COALESCE(SUM(score), 0) AS total_correct
        FROM quiz_attempts
        WHERE user_id = :uid
    ');
    $statsStmt->execute([':uid' => $user['id']]);
    $stats = $statsStmt->fetch();

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 10)));
    $offset = ($page - 1) * $perPage;

    $listStmt = $pdo->prepare('
        SELECT
            a.id,
            a.score,
            a.total_questions,
            a.percentage,
            a.time_taken_seconds,
            a.created_at,
            c.name AS category_name,
            c.slug AS category_slug,
            c.icon AS category_icon,
            c.accent_color
        FROM quiz_attempts a
        INNER JOIN categories c ON c.id = a.category_id
        WHERE a.user_id = :uid
        ORDER BY a.created_at DESC
        LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
    );
    $listStmt->execute([':uid' => $user['id']]);

    $history = [];
    foreach ($listStmt->fetchAll() as $row) {
        $history[] = [
            'id'                 => (int)$row['id'],
            'category_name'      => (string)$row['category_name'],
            'category_slug'      => (string)$row['category_slug'],
            'category_icon'      => (string)$row['category_icon'],
            'accent_color'       => (string)$row['accent_color'],
            'score'              => (int)$row['score'],
            'total_questions'    => (int)$row['total_questions'],
            'percentage'         => (float)$row['percentage'],
            'time_taken_seconds' => (int)$row['time_taken_seconds'],
            'created_at'         => (string)$row['created_at'],
        ];
    }

    jsonResponse([
        'success' => true,
        'stats'   => [
            'total_attempts'  => (int)$stats['total_attempts'],
            'avg_percentage'  => round((float)$stats['avg_percentage'], 1),
            'best_percentage' => round((float)$stats['best_percentage'], 1),
            'total_correct'   => (int)$stats['total_correct'],
        ],
        'history' => $history,
        'pagination' => [
            'page'       => $page,
            'per_page'   => $perPage,
            'total'      => (int)$stats['total_attempts'],
            'total_pages' => max(1, (int)ceil((float)$stats['total_attempts'] / $perPage)),
        ],
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load quiz history.'], 500);
}
