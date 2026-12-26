<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage('../login.php', '../dashboard.php');

$basePath = '../';
$pageTitle = 'User Management — QuizVerse Admin';
$activePage = 'admin';
$pageScripts = ['../assets/js/admin-confirm.js', '../assets/js/admin-users.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>User Management</h1>
                <p>Search registered users, promote/demote admins, reset quiz history, or suspend/delete accounts.</p>
            </div>
            <div class="admin-actions">
                <a href="../dashboard.php" class="btn btn-ghost btn-sm">Player View</a>
                <button type="button" class="btn btn-primary btn-sm" id="refreshUsersBtn">Refresh</button>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php" class="active">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <div id="userAlert" class="alert hidden" role="alert"></div>

        <!-- Search & Filter Toolbar -->
        <div class="filter-toolbar">
            <div class="filter-group">
                <input type="search" id="userSearchInput" class="select-control" placeholder="Search by username or email…">
                <select id="userFilterSelect" class="select-control">
                    <option value="all">All Users</option>
                    <option value="admin">Admins Only</option>
                    <option value="user">Players Only</option>
                    <option value="active">Active Only</option>
                    <option value="suspended">Suspended Only</option>
                </select>
            </div>
            <div class="export-group">
                <span class="toolbar-count" id="userCountLabel">0 users</span>
            </div>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Attempts</th>
                        <th>Avg Score</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminUsersManageBody">
                    <tr><td colspan="7" class="table-empty">Loading users…</td></tr>
                </tbody>
            </table>
        </div>

        <div id="usersPagination" class="pagination"></div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
