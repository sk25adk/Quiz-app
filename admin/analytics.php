<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage('../login.php', '../dashboard.php');

$basePath = '../';
$pageTitle = 'Analytics & Moderation — QuizVerse Admin';
$activePage = 'admin';
$pageScripts = ['../assets/js/admin-confirm.js', '../assets/js/admin-analytics.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>Analytics &amp; Score Moderation</h1>
                <p>Inspect attempts across all players, spot low-accuracy questions, and remove suspicious/test scores.</p>
            </div>
            <div class="admin-actions">
                <a href="../leaderboard.php" class="btn btn-ghost btn-sm">Public Leaderboard</a>
                <button type="button" class="btn btn-primary btn-sm" id="refreshAnalyticsBtn">Refresh</button>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php" class="active">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <div id="analyticsAlert" class="alert hidden" role="alert"></div>

        <!-- View Switcher -->
        <div class="subtab-bar">
            <button type="button" class="subtab-btn active" id="tabAttemptsBtn">Attempts Log &amp; Moderation</button>
            <button type="button" class="subtab-btn" id="tabInsightsBtn">Question Accuracy Insights</button>
        </div>

        <!-- Attempts Log Panel -->
        <div id="panelAttempts">
            <div class="filter-toolbar">
                <div class="filter-group">
                    <input type="search" id="attemptUserSearch" class="select-control" placeholder="Filter by username or email…">
                    <select id="attemptCategoryFilter" class="select-control">
                        <option value="0">All Categories</option>
                    </select>
                </div>
                <div class="export-group">
                    <span class="toolbar-count" id="attemptCountLabel">0 attempts</span>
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
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="attemptsLogBody">
                        <tr><td colspan="7" class="table-empty">Loading attempts…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Question Insights Panel -->
        <div id="panelInsights" class="hidden">
            <div class="filter-toolbar">
                <div class="filter-group">
                    <select id="insightCategoryFilter" class="select-control">
                        <option value="0">All Categories</option>
                    </select>
                </div>
                <div class="export-group">
                    <span class="toolbar-count">Sorted lowest accuracy first</span>
                </div>
            </div>

            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Category</th>
                            <th>Difficulty</th>
                            <th>Answered</th>
                            <th>Accuracy</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="insightsBody">
                        <tr><td colspan="6" class="table-empty">Loading insights…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- Inspect Attempt Modal -->
<div class="modal-backdrop hidden" id="inspectModal" role="dialog" aria-modal="true" aria-labelledby="inspectTitle">
    <div class="modal-card modal-card-lg">
        <div class="modal-header">
            <h2 id="inspectTitle">Attempt Breakdown</h2>
            <button type="button" class="modal-close" id="closeInspectBtn" aria-label="Close modal">&times;</button>
        </div>

        <div id="inspectMeta" class="inspect-meta"></div>
        <div id="inspectList" class="inspect-list"></div>

        <div class="modal-actions" style="margin-top: 1rem;">
            <button type="button" class="btn btn-ghost" id="closeInspectFooterBtn">Close</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
