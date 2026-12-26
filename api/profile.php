<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
requireLoginPage();
$user = getCurrentUser();

try {
    $pdo = getDB();
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'DB error'], 500);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT display_name, bio, avatar_url, favorite_category_id FROM users WHERE id = :id');
    $stmt->execute([':id' => $user['id']]);
    $profile = $stmt->fetch() ?: [];

    $catStmt = $pdo->query('SELECT id, slug, name, accent_color FROM categories WHERE is_active = 1 ORDER BY sort_order');
    $categories = $catStmt->fetchAll();

    // mastery per category: % correct across attempts' answers
    $mastery = [];
    foreach ($categories as $c) {
        $q = $pdo->prepare('SELECT COUNT(*) AS total FROM questions WHERE category_id = :cid');
        $q->execute([':cid' => $c['id']]);
        $total = (int)$q->fetchColumn();
        $correct = 0; $answered = 0;
        $a = $pdo->prepare('SELECT qa.is_correct FROM quiz_attempt_answers qa JOIN quiz_attempts att ON att.id = qa.attempt_id JOIN questions q ON q.id = qa.question_id WHERE att.user_id = :uid AND q.category_id = :cid');
        $a->execute([':uid' => $user['id'], ':cid' => $c['id']]);
        foreach ($a->fetchAll() as $r) { $answered++; if ($r['is_correct']) $correct++; }
        $pct = $answered > 0 ? round(($correct / max(1, $answered)) * 100) : 0;
        $mastery[] = ['id' => (int)$c['id'], 'slug' => $c['slug'], 'name' => $c['name'], 'accent_color' => $c['accent_color'], 'total_questions' => $total, 'answered' => $answered, 'correct' => $correct, 'mastery' => $pct];
    }

    // score trend
    $t = $pdo->prepare('SELECT created_at, percentage FROM quiz_attempts WHERE user_id = :uid ORDER BY created_at ASC LIMIT 30');
    $t->execute([':uid' => $user['id']]);
    $trend = $t->fetchAll();

    // bookmarks
    $b = $pdo->prepare('SELECT q.id, q.id AS question_id, q.question_text, q.difficulty, c.name AS category_name FROM question_bookmarks b JOIN questions q ON q.id = b.question_id JOIN categories c ON c.id = q.category_id WHERE b.user_id = :uid ORDER BY b.created_at DESC');
    $b->execute([':uid' => $user['id']]);
    $bookmarks = $b->fetchAll();

    jsonResponse(['success' => true, 'profile' => $profile, 'categories' => $categories, 'mastery' => $mastery, 'trend' => $trend, 'bookmarks' => $bookmarks]);
}

function exportTable($pdo, $table, $userId) {
    static $exists = [];
    if (!isset($exists[$table])) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t');
        $chk->execute([':t' => $table]);
        $exists[$table] = (int)$chk->fetchColumn() === 1;
    }
    if (!$exists[$table]) return [];
    $stmt = $pdo->prepare('SELECT * FROM ' . $table . ' WHERE user_id = :uid');
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

function buildExportData($pdo, $userId) {
    $u = $pdo->prepare('SELECT id, username, email, role, is_suspended, xp, level, current_streak, longest_streak, last_played_date, created_at, display_name, bio, avatar_url, favorite_category_id FROM users WHERE id = :id');
    $u->execute([':id' => $userId]);
    $profile = $u->fetch() ?: [];

    $q = $pdo->prepare('SELECT att.id AS attempt_id, att.created_at, att.score, att.total_questions, att.percentage, att.time_taken_seconds, c.name AS category_name, qa.id AS answer_id, qa.question_id, q.question_text, q.question_type, q.difficulty, qa.selected_option, qa.is_correct, q.explanation FROM quiz_attempts att LEFT JOIN quiz_attempt_answers qa ON qa.attempt_id = att.id LEFT JOIN questions q ON q.id = qa.question_id LEFT JOIN categories c ON c.id = att.category_id WHERE att.user_id = :uid ORDER BY att.created_at, qa.id');
    $q->execute([':uid' => $userId]);
    $attempts = [];
    foreach ($q->fetchAll() as $r) {
        $aid = (int)$r['attempt_id'];
        if (!isset($attempts[$aid])) {
            $attempts[$aid] = [
                'attempt_id' => $aid,
                'created_at' => $r['created_at'],
                'score' => (int)$r['score'],
                'total_questions' => (int)$r['total_questions'],
                'percentage' => (float)$r['percentage'],
                'time_taken_seconds' => (int)$r['time_taken_seconds'],
                'category_name' => $r['category_name'],
                'answers' => [],
            ];
        }
        if ($r['answer_id'] !== null) {
            $attempts[$aid]['answers'][] = [
                'answer_id' => (int)$r['answer_id'],
                'question_id' => (int)$r['question_id'],
                'question_text' => $r['question_text'],
                'question_type' => $r['question_type'],
                'difficulty' => $r['difficulty'],
                'selected_option' => $r['selected_option'],
                'is_correct' => (bool)$r['is_correct'],
                'explanation' => $r['explanation'],
            ];
        }
    }

    $bq = $pdo->prepare('SELECT b.id, b.created_at, q.id AS question_id, q.question_text, q.question_type, q.difficulty, c.name AS category_name FROM question_bookmarks b JOIN questions q ON q.id = b.question_id JOIN categories c ON c.id = q.category_id WHERE b.user_id = :uid ORDER BY b.created_at DESC');
    $bq->execute([':uid' => $userId]);
    $bookmarks = $bq->fetchAll();

    return [
        'exported_at' => date('c'),
        'profile' => $profile,
        'quiz_attempts' => array_values($attempts),
        'quiz_mode_scores' => exportTable($pdo, 'quiz_mode_scores', $userId),
        'question_bookmarks' => $bookmarks,
        'user_badges' => exportTable($pdo, 'user_badges', $userId),
        'challenge_attempts' => exportTable($pdo, 'challenge_attempts', $userId),
        'contest_participants' => exportTable($pdo, 'contest_participants', $userId),
        'security_events' => exportTable($pdo, 'security_events', $userId),
        'email_queue' => exportTable($pdo, 'email_queue', $userId),
    ];
}

if ($method === 'POST') {
    $input = getJsonInput();
    $csrf = isset($input['csrf_token']) ? $input['csrf_token'] : null;
    if (!verifyCsrfToken($csrf)) {
        jsonResponse(['success' => false, 'error' => 'Invalid token'], 403);
    }
    $action = isset($input['action']) ? (string)$input['action'] : '';

    if ($action === 'save_profile') {
        $dn = trim((string)($input['display_name'] ?? ''));
        $bio = trim((string)($input['bio'] ?? ''));
        $av = trim((string)($input['avatar_url'] ?? ''));

        if (mb_strlen($dn) > 60) {
            jsonResponse(['success' => false, 'error' => 'Display name must be 60 characters or fewer.'], 400);
        }
        if (mb_strlen($bio) > 300) {
            jsonResponse(['success' => false, 'error' => 'Bio must be 300 characters or fewer.'], 400);
        }
        if ($av !== '' && !filter_var($av, FILTER_VALIDATE_URL)) {
            jsonResponse(['success' => false, 'error' => 'Avatar URL must be a valid http(s) URL.'], 400);
        }

        $upd = $pdo->prepare('UPDATE users SET display_name = :dn, bio = :bio, avatar_url = :av, favorite_category_id = :fav WHERE id = :id');
        $upd->execute([
            ':dn' => $dn !== '' ? $dn : null,
            ':bio' => $bio !== '' ? $bio : null,
            ':av' => $av !== '' ? $av : null,
            ':fav' => !empty($input['favorite_category_id']) ? (int)$input['favorite_category_id'] : null,
            ':id' => $user['id'],
        ]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'change_password') {
        $cur = (string)($input['current_password'] ?? '');
        $new = (string)($input['new_password'] ?? '');
        if ($cur === '') {
            jsonResponse(['success' => false, 'error' => 'Enter your current password.'], 400);
        }
        if (strlen($new) < 6) {
            jsonResponse(['success' => false, 'error' => 'Password must be at least 6 characters.'], 400);
        }
        if ($new === $cur) {
            jsonResponse(['success' => false, 'error' => 'New password must differ from the current one.'], 400);
        }
        $s = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $s->execute([':id' => $user['id']]);
        $hash = $s->fetchColumn();
        if (!password_verify($cur, $hash)) {
            jsonResponse(['success' => false, 'error' => 'Current password is incorrect.'], 400);
        }
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $user['id']]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'toggle_bookmark') {
        $qid = (int)($input['question_id'] ?? 0);
        if ($qid <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid question'], 400);
        }
        $chk = $pdo->prepare('SELECT id FROM question_bookmarks WHERE user_id = :u AND question_id = :q');
        $chk->execute([':u' => $user['id'], ':q' => $qid]);
        if ($chk->fetch()) {
            $pdo->prepare('DELETE FROM question_bookmarks WHERE user_id = :u AND question_id = :q')->execute([':u' => $user['id'], ':q' => $qid]);
            jsonResponse(['success' => true, 'bookmarked' => false]);
        } else {
            $pdo->prepare('INSERT INTO question_bookmarks (user_id, question_id) VALUES (:u, :q)')->execute([':u' => $user['id'], ':q' => $qid]);
            jsonResponse(['success' => true, 'bookmarked' => true]);
        }
    }

    if ($action === 'export_data') {
        jsonResponse(['success' => true, 'data' => buildExportData($pdo, $user['id'])]);
    }

    if ($action === 'delete_account') {
        $pw = (string)($input['current_password'] ?? '');
        $confirm = trim((string)($input['confirmation'] ?? ''));
        if ($pw === '') {
            jsonResponse(['success' => false, 'error' => 'Enter your current password.'], 400);
        }
        if ($confirm !== 'DELETE') {
            jsonResponse(['success' => false, 'error' => 'Type DELETE to confirm account deletion.'], 400);
        }
        $s = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $s->execute([':id' => $user['id']]);
        $hash = $s->fetchColumn();
        if (!$hash || !password_verify($pw, $hash)) {
            jsonResponse(['success' => false, 'error' => 'Current password is incorrect.'], 400);
        }
        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $del->execute([':id' => $user['id']]);
            if ($del->rowCount() === 0) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Account not found.'], 404);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Could not delete account.'], 500);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        jsonResponse(['success' => true, 'message' => 'Account deleted.']);
    }

    jsonResponse(['success' => false, 'error' => 'Unknown action'], 400);
}
