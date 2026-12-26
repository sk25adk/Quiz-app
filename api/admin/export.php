<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/audit.php';

requireAdminApi();

$type = isset($_GET['type']) ? strtolower(trim((string)$_GET['type'])) : '';
$allowed = ['attempts', 'users', 'leaderboard', 'audit'];
if (!in_array($type, $allowed, true)) {
    jsonResponse(['success' => false, 'error' => 'Unknown export type.'], 400);
}

try {
    $pdo = getDB();
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error.'], 500);
}

function sendCsv($filename, array $headers, array $rows) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

try {
    if ($type === 'attempts') {
        $categoryId = (int)($_GET['category_id'] ?? 0);
        $sql = 'SELECT a.id, u.username, u.email, c.name AS category, a.score, a.total_questions,
                       a.percentage, a.time_taken_seconds, a.created_at
                FROM quiz_attempts a
                INNER JOIN users u ON u.id = a.user_id
                INNER JOIN categories c ON c.id = a.category_id';
        $params = [];
        if ($categoryId > 0) {
            $sql .= ' WHERE a.category_id = :cid';
            $params[':cid'] = $categoryId;
        }
        $sql .= ' ORDER BY a.created_at DESC LIMIT 100000';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['id'], $r['username'], $r['email'], $r['category'], $r['score'], $r['total_questions'], $r['percentage'], $r['time_taken_seconds'], $r['created_at']];
        }
        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'export.csv', 'export', $type, 'Attempts', 'success', 200, json_encode(['category_id' => $categoryId, 'rows' => count($rows)]));
        sendCsv('quiz_attempts_' . date('Ymd_His') . '.csv', ['ID', 'Username', 'Email', 'Category', 'Score', 'Total', 'Percentage', 'Time Seconds', 'Completed At'], $rows);
    }

    if ($type === 'users') {
        $stmt = $pdo->query('
            SELECT u.id, u.username, u.email, u.role, u.xp, u.level, u.current_streak, u.longest_streak,
                   (SELECT COUNT(*) FROM quiz_attempts a WHERE a.user_id = u.id) AS attempts,
                   COALESCE((SELECT ROUND(AVG(a.percentage), 1) FROM quiz_attempts a WHERE a.user_id = u.id), 0) AS avg_percentage,
                   COALESCE((SELECT MAX(a.percentage) FROM quiz_attempts a WHERE a.user_id = u.id), 0) AS best_percentage,
                   u.created_at
            FROM users u
            ORDER BY u.id DESC
        ');
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['id'], $r['username'], $r['email'], $r['role'], $r['xp'], $r['level'], $r['current_streak'], $r['longest_streak'], $r['attempts'], $r['avg_percentage'], $r['best_percentage'], $r['created_at']];
        }
        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'export.csv', 'export', 'users', 'Users', 'success', 200, json_encode(['rows' => count($rows)]));
        sendCsv('quiz_users_' . date('Ymd_His') . '.csv', ['ID', 'Username', 'Email', 'Role', 'XP', 'Level', 'Current Streak', 'Longest Streak', 'Attempts', 'Average %', 'Best %', 'Created At'], $rows);
    }

    if ($type === 'leaderboard') {
        $stmt = $pdo->query('
            SELECT u.id, u.username, c.id AS category_id, c.name AS category,
                   MAX(a.percentage) AS best_percentage,
                   COUNT(a.id) AS attempts,
                   ROUND(AVG(a.percentage), 1) AS avg_percentage
            FROM quiz_attempts a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN categories c ON c.id = a.category_id
            GROUP BY u.id, u.username, c.id, c.name
            ORDER BY best_percentage DESC, attempts ASC
        ');
        $rows = [];
        $rank = 0;
        $lastBest = null;
        $sameRank = 0;
        foreach ($stmt->fetchAll() as $r) {
            if ($lastBest === null || (float)$r['best_percentage'] !== (float)$lastBest) {
                $rank++;
                $sameRank = 1;
                $lastBest = $r['best_percentage'];
            } else {
                $sameRank++;
            }
            $rows[] = [$rank, $r['username'], $r['category'], $r['best_percentage'], $r['attempts'], $r['avg_percentage']];
        }
        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'export.csv', 'export', 'leaderboard', 'Leaderboard', 'success', 200, json_encode(['rows' => count($rows)]));
        sendCsv('quiz_leaderboard_' . date('Ymd_His') . '.csv', ['Rank', 'Username', 'Category', 'Best %', 'Attempts', 'Average %'], $rows);
    }

    if ($type === 'audit') {
        $stmt = $pdo->query('
            SELECT a.id, a.created_at, u.username AS admin, a.action, a.entity_type, a.entity_id, a.entity_label, a.result, a.status_code, a.details, a.reason
            FROM admin_audit_log a
            LEFT JOIN users u ON u.id = a.admin_id
            ORDER BY a.id DESC
            LIMIT 5000
        ');
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['id'], $r['created_at'], $r['admin'] ?? '', $r['action'], $r['entity_type'], $r['entity_id'], $r['entity_label'], $r['result'], $r['status_code'], $r['reason'] ?? '', $r['details'] ?? ''];
        }
        auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'export.csv', 'export', 'audit', 'Audit Log', 'success', 200, json_encode(['rows' => count($rows)]));
        sendCsv('quiz_audit_' . date('Ymd_His') . '.csv', ['ID', 'At', 'Admin', 'Action', 'Entity Type', 'Entity ID', 'Entity Label', 'Result', 'Status', 'Reason', 'Details'], $rows);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Export failed.'], 500);
}