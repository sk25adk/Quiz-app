<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage();
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'CSV Exports — QuizVerse Admin';
$activePage = 'admin';
$basePath = '../';

try {
    $pdo = getDB();
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>CSV Exports</h1>
                <p>Download attempts, users, leaderboard data, and the audit log as CSV files.</p>
            </div>
            <div class="admin-actions">
                <a href="audit.php" class="btn btn-ghost btn-sm">Audit Log</a>
                <a href="index.php" class="btn btn-ghost btn-sm">Back to Dashboard</a>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php" class="active">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <div class="settings-grid">
            <div class="quiz-card settings-card">
                <h2>Attempts</h2>
                <p class="settings-desc">Every quiz attempt with player, category, score, percentage, and completion time.</p>
                <form method="get" action="../api/admin/export.php" class="inline-form">
                    <input type="hidden" name="type" value="attempts">
                    <div class="form-group" style="margin: 0;">
                        <label for="expCategory">Category</label>
                        <select id="expCategory" name="category_id" class="select-control">
                            <option value="0">All categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars((string)$c['name'], ENT_QUOTES) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Download CSV</button>
                </form>
            </div>

            <div class="quiz-card settings-card">
                <h2>Users</h2>
                <p class="settings-desc">Player accounts with XP, level, streaks, attempt counts, averages, and best scores.</p>
                <a class="btn btn-primary" href="../api/admin/export.php?type=users">Download CSV</a>
            </div>

            <div class="quiz-card settings-card">
                <h2>Leaderboard</h2>
                <p class="settings-desc">Best per-category percentages with attempt counts and averages.</p>
                <a class="btn btn-primary" href="../api/admin/export.php?type=leaderboard">Download CSV</a>
            </div>

            <div class="quiz-card settings-card">
                <h2>Audit Log</h2>
                <p class="settings-desc">The most recent 5,000 admin actions with actor, entity, result, and details.</p>
                <a class="btn btn-primary" href="../api/admin/export.php?type=audit">Download CSV</a>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>