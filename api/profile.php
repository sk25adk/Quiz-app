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

    jsonResponse(['success' => false, 'error' => 'Unknown action'], 400);
}
