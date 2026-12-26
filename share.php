<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$token = isset($_GET['token']) ? (string)$_GET['token'] : '';
$share = null;
$errorMsg = '';

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT s.payload, s.expires_at, u.username, c.name AS category_name
        FROM share_links s
        INNER JOIN users u ON u.id = s.user_id
        INNER JOIN quiz_attempts a ON a.id = s.attempt_id
        INNER JOIN categories c ON c.id = a.category_id
        WHERE s.token = :token AND s.expires_at > NOW()
        LIMIT 1
    ');
    $stmt->execute([':token' => $token]);
    $row = $stmt->fetch();
    if ($row) {
        $payload = json_decode((string)$row['payload'], true);
        if (is_array($payload)) {
            $share = [
                'payload'   => $payload,
                'username'  => (string)$row['username'],
                'category'  => (string)$row['category_name'],
                'expires_at'=> (string)$row['expires_at'],
            ];
        }
    }
    if (!$share) {
        $errorMsg = 'This share link is invalid or has expired.';
    }
} catch (Throwable $e) {
    $errorMsg = 'Could not load this shared result.';
}

$pageTitle = 'Shared Result — QuizVerse';
$activePage = 'dashboard';
$basePath = '';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container" style="max-width: 760px;">
        <?php if (!$share): ?>
            <div class="state-card state-card--error">
                <div class="state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                </div>
                <h1 class="state-title">Link unavailable</h1>
                <p class="state-text"><?= htmlspecialchars($errorMsg, ENT_QUOTES) ?></p>
                <div class="state-actions">
                    <a href="index.php" class="btn btn-primary">Go to QuizVerse</a>
                </div>
            </div>
        <?php else: ?>
            <div class="quiz-card">
                <?php
                $p = $share['payload'];
                $pct = (int)round((float)($p['percentage'] ?? 0));
                $issued = !empty($p['created_at']) ? date('F j, Y', strtotime((string)$p['created_at'])) : '';
                $seconds = (int)($p['time_taken_seconds'] ?? 0);
                $timeText = $seconds >= 60 ? intdiv($seconds, 60) . 'm ' . ($seconds % 60) . 's' : $seconds . 's';
                ?>
                <span class="pill">Shared result</span>
                <h1><?= htmlspecialchars($share['username'], ENT_QUOTES) ?> scored <?= (int)($p['score'] ?? 0) ?>/<?= (int)($p['total_questions'] ?? 0) ?></h1>
                <p class="table-sub"><?= htmlspecialchars($share['category'], ENT_QUOTES) ?> · <?= $pct ?>%<?= $issued ? ' · ' . htmlspecialchars($issued, ENT_QUOTES) : '' ?></p>

                <div class="cert-stats" style="margin:1.25rem 0; text-align:left;">
                    <div><span>Score</span><strong><?= (int)($p['score'] ?? 0) ?>/<?= (int)($p['total_questions'] ?? 0) ?></strong></div>
                    <div><span>Accuracy</span><strong><?= $pct ?>%</strong></div>
                    <div><span>Time</span><strong><?= htmlspecialchars($timeText, ENT_QUOTES) ?></strong></div>
                </div>

                <div class="result-actions" style="justify-content:center;">
                    <a href="quiz.php?category=<?= rawurlencode($share['category']) ?>" class="btn btn-primary">Play again</a>
                    <button type="button" class="btn btn-secondary" onclick="window.print()">Save PDF / Print</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>