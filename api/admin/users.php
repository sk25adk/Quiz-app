<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

requireAdminApi();

$currentUser = getCurrentUser();

try {
    $pdo = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $filter = isset($_GET['filter']) ? strtolower(trim((string)$_GET['filter'])) : 'all';

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.username LIKE :q1 OR u.email LIKE :q2)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }

        if ($filter === 'admin') {
            $where[] = "u.role = 'admin'";
        } elseif ($filter === 'user') {
            $where[] = "u.role = 'user'";
        } elseif ($filter === 'suspended') {
            $where[] = 'u.is_suspended = 1';
        } elseif ($filter === 'active') {
            $where[] = 'u.is_suspended = 0';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(100, (int)($_GET['per_page'] ?? 25)));
        $offset = ($page - 1) * $perPage;

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM users u' . $whereSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));

        $sql = "
            SELECT
                u.id,
                u.username,
                u.email,
                u.role,
                u.is_suspended,
                u.created_at,
                COUNT(a.id) AS total_attempts,
                COALESCE(ROUND(AVG(a.percentage), 1), 0) AS avg_score
            FROM users u
            LEFT JOIN quiz_attempts a ON a.user_id = u.id
            {$whereSql}
            GROUP BY u.id
            ORDER BY u.created_at DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = [
                'id'             => (int)$row['id'],
                'username'       => (string)$row['username'],
                'email'          => (string)$row['email'],
                'role'           => (string)$row['role'],
                'is_suspended'   => (int)$row['is_suspended'] === 1,
                'created_at'     => (string)$row['created_at'],
                'total_attempts' => (int)$row['total_attempts'],
                'avg_score'      => (float)$row['avg_score'],
                'is_self'        => (int)$row['id'] === $currentUser['id'],
            ];
        }

        jsonResponse([
            'success' => true,
            'total'   => $total,
            'pagination' => [
                'page'       => $page,
                'per_page'   => $perPage,
                'total'      => $total,
                'total_pages'=> $totalPages,
            ],
            'users'   => $users,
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
    $userId = isset($input['id']) ? (int)$input['id'] : 0;

    if ($userId <= 0) {
        jsonResponse(['success' => false, 'error' => 'Invalid user ID.'], 400);
    }

    $targetStmt = $pdo->prepare('SELECT id, username, role, is_suspended FROM users WHERE id = :id LIMIT 1');
    $targetStmt->execute([':id' => $userId]);
    $target = $targetStmt->fetch();

    if (!$target) {
        jsonResponse(['success' => false, 'error' => 'User not found.'], 404);
    }

    $isSelf = ((int)$target['id'] === $currentUser['id']);

    if ($action === 'toggle_role') {
        if ($isSelf) {
            jsonResponse(['success' => false, 'error' => 'You cannot change your own admin role.'], 400);
        }
        $newRole = ($target['role'] === 'admin') ? 'user' : 'admin';
        $upd = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
        $upd->execute([':role' => $newRole, ':id' => $userId]);

        jsonResponse(['success' => true, 'role' => $newRole]);
    }

    if ($action === 'toggle_suspend') {
        if ($isSelf) {
            jsonResponse(['success' => false, 'error' => 'You cannot suspend your own account.'], 400);
        }
        $newState = ((int)$target['is_suspended'] === 1) ? 0 : 1;
        $upd = $pdo->prepare('UPDATE users SET is_suspended = :sus WHERE id = :id');
        $upd->execute([':sus' => $newState, ':id' => $userId]);

        jsonResponse(['success' => true, 'is_suspended' => $newState === 1]);
    }

    if ($action === 'reset_history') {
        $del = $pdo->prepare('DELETE FROM quiz_attempts WHERE user_id = :uid');
        $del->execute([':uid' => $userId]);

        jsonResponse(['success' => true, 'deleted_attempts' => $del->rowCount()]);
    }

    if ($action === 'delete') {
        if ($isSelf) {
            jsonResponse(['success' => false, 'error' => 'You cannot delete your own account while signed in.'], 400);
        }
        $del = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $del->execute([':id' => $userId]);

        jsonResponse(['success' => true]);
    }

    jsonResponse(['success' => false, 'error' => 'Unknown action.'], 400);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error while managing users.'], 500);
}
