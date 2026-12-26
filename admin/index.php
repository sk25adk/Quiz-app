<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage('../login.php', '../dashboard.php');

$user = getCurrentUser();
$basePath = '../';
$pageTitle = 'Admin Dashboard — QuizVerse';
$activePage = 'admin';
$pageScripts = ['../assets/js/admin.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>Welcome, <?= e($user['username']) ?></h1>
                <p>Monitor platform activity, users, categories, questions, and overall quiz performance.</p>
            </div>
            <div class="admin-actions">
                <a href="categories.php" class="btn btn-secondary btn-sm">Manage Categories</a>
                <a href="../dashboard.php" class="btn btn-ghost btn-sm">Player View</a>
                <button type="button" class="btn btn-primary btn-sm" id="refreshAdminBtn">Refresh Stats</button>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php" class="active">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <div id="adminAlert" class="alert alert-error hidden" role="alert"></div>

        <!-- 5 Overview KPI Cards -->
        <div class="admin-stats-grid" id="adminStatsGrid">
            <div class="stat-card stat-card-accent">
                <span class="stat-label">Total Users</span>
                <strong class="stat-value" id="adminTotalUsers">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Categories</span>
                <strong class="stat-value" id="adminTotalCategories">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Questions</span>
                <strong class="stat-value" id="adminTotalQuestions">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Quiz Attempts</span>
                <strong class="stat-value" id="adminTotalAttempts">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Overall Avg Score</span>
                <strong class="stat-value" id="adminAvgScore">—</strong>
            </div>
        </div>

        <div class="admin-tables-grid">
            <div>
                <div class="section-head">
                    <div>
                        <h2>Recent Quiz Attempts</h2>
                        <p>Latest completed quizzes across all players.</p>
                    </div>
                </div>
                <div class="table-card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Player</th>
                                <th>Category</th>
                                <th>Score</th>
                                <th>Accuracy</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody id="adminAttemptsBody">
                            <tr><td colspan="5" class="table-empty">Loading attempts…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="section-head">
                    <div>
                        <h2>Recent Users</h2>
                        <p>Newest accounts and their roles.</p>
                    </div>
                </div>
                <div class="table-card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Attempts</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody id="adminUsersBody">
                            <tr><td colspan="4" class="table-empty">Loading users…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
