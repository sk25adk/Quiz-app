<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage('../login.php', '../dashboard.php');

$basePath = '../';
$pageTitle = 'App Settings — QuizVerse Admin';
$activePage = 'admin';
$pageScripts = ['../assets/js/admin-settings.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>App Settings</h1>
                <p>Configure global quiz defaults, access toggles, and the announcement banner shown to players.</p>
            </div>
            <div class="admin-actions">
                <a href="../index.php" class="btn btn-ghost btn-sm">View Home</a>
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
            <a href="exports.php">Exports</a>
            <a href="settings.php" class="active">Settings</a>
        </nav>

        <div id="settingsAlert" class="alert hidden" role="alert"></div>

        <form id="settingsForm" class="settings-grid" novalidate>
            <div class="quiz-card settings-card">
                <h2>Global Quiz Defaults</h2>
                <p class="settings-desc">Controls default quiz length, fallback timer, and site-wide feature availability.</p>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="defaultQuestionCount">Default Questions per Quiz</label>
                        <input type="number" id="defaultQuestionCount" min="1" max="25" value="10" required>
                    </div>
                    <div class="form-group">
                        <label for="defaultTimeLimit">Default Timer (seconds)</label>
                        <input type="number" id="defaultTimeLimit" min="30" max="3600" value="300" required>
                    </div>
                </div>

                <div class="toggle-list">
                    <label class="toggle-item">
                        <input type="checkbox" id="registrationOpen" checked>
                        <div>
                            <strong>Registration Open</strong>
                            <span>Allow new visitors to create player accounts.</span>
                        </div>
                    </label>

                    <label class="toggle-item">
                        <input type="checkbox" id="leaderboardVisible" checked>
                        <div>
                            <strong>Leaderboard Visible</strong>
                            <span>Show the leaderboard link and rankings to players (admins always have access).</span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="quiz-card settings-card">
                <h2>Announcement Banner</h2>
                <p class="settings-desc">Display a highlighted message on the Home and Player Dashboard pages.</p>

                <label class="toggle-item" style="margin-bottom: 1rem;">
                    <input type="checkbox" id="announcementEnabled">
                    <div>
                        <strong>Show Banner</strong>
                        <span>Turn the announcement banner on or off globally.</span>
                    </div>
                </label>

                <div class="form-group">
                    <label for="announcementType">Banner Style</label>
                    <select id="announcementType" class="select-control">
                        <option value="info">Info (Blue)</option>
                        <option value="success">Success (Green)</option>
                        <option value="warning">Warning (Amber)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-top: 0.9rem;">
                    <label for="announcementText">Banner Message <span class="table-sub">(max 280 chars)</span></label>
                    <textarea id="announcementText" class="textarea-control" rows="3" maxlength="280" placeholder="e.g. New TypeScript quiz category is now live!"></textarea>
                </div>

                <div class="banner-preview-wrap">
                    <span class="table-sub">Live Preview</span>
                    <div id="bannerPreview" class="site-banner banner-info" style="border-radius: 10px; margin-top: 0.4rem;">
                        Your announcement message will appear here.
                    </div>
                </div>
            </div>

            <div class="quiz-card settings-card">
                <h2>Maintenance Mode</h2>
                <p class="settings-desc">Put the public site on maintenance. Players are redirected to a maintenance page; admins keep access.</p>
                <div id="maintenanceStatus" class="table-sub" style="margin-bottom: 0.75rem;">Loading…</div>
                <button type="button" class="btn btn-danger" id="toggleMaintenanceBtn">Enable Maintenance Mode</button>
            </div>
        </div>

            <div class="settings-save-bar">
                <button type="submit" class="btn btn-primary btn-lg" id="saveSettingsBtn">Save Settings</button>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
