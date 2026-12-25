<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

requireAdminApi();

try {
    $pdo = getDB();

    $totalUsers      = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $totalQuestions  = (int)$pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
    $totalAttempts   = (int)$pdo->query('SELECT COUNT(*) FROM quiz_attempts')->fetchColumn();
    $avgScore        = (float)$pdo->query('SELECT COALESCE(AVG(percentage), 0) FROM quiz_attempts')->fetchColumn();

    $attemptsStmt = $pdo->query('
        SELECT
            a.id,
            u.username,
            c.name AS category_name,
            a.score,
            a.total_questions,
            a.percentage,
            a.time_taken_seconds,
            a.created_at
        FROM quiz_attempts a
        INNER JOIN users u ON u.id = a.user_id
        INNER JOIN categories c ON c.id = a.category_id
        ORDER BY a.created_at DESC
        LIMIT 10
    ');
    $recentAttempts = [];
    foreach ($attemptsStmt->fetchAll() as $row) {
        $recentAttempts[] = [
            'id'                 => (int)$row['id'],
            'username'           => (string)$row['username'],
            'category_name'      => (string)$row['category_name'],
            'score'              => (int)$row['score'],
            'total_questions'    => (int)$row['total_questions'],
            'percentage'         => (float)$row['percentage'],
            'time_taken_seconds' => (int)$row['time_taken_seconds'],
            'created_at'         => (string)$row['created_at'],
        ];
    }

    $usersStmt = $pdo->query('
        SELECT
            u.id,
            u.username,
            u.email,
            u.role,
            u.created_at,
            COUNT(a.id) AS attempts_count
        FROM users u
        LEFT JOIN quiz_attempts a ON a.user_id = u.id
        GROUP BY u.id
        ORDER BY u.created_at DESC
        LIMIT 8
    ');
    $recentUsers = [];
    foreach ($usersStmt->fetchAll() as $row) {
        $recentUsers[] = [
            'id'             => (int)$row['id'],
            'username'       => (string)$row['username'],
            'email'          => (string)$row['email'],
            'role'           => (string)$row['role'],
            'attempts_count' => (int)$row['attempts_count'],
            'created_at'     => (string)$row['created_at'],
        ];
    }

    jsonResponse([
        'success' => true,
        'stats'   => [
            'total_users'      => $totalUsers,
            'total_categories' => $totalCategories,
            'total_questions'  => $totalQuestions,
            'total_attempts'   => $totalAttempts,
            'avg_score'        => round($avgScore, 1),
        ],
        'recent_attempts' => $recentAttempts,
        'recent_users'    => $recentUsers,
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load admin overview data.'], 500);
}
