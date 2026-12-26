<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Page Not Found — QuizVerse';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="state-card">
            <div class="state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </div>
            <h1 class="state-title">Page not found</h1>
            <p class="state-text">The page you're looking for doesn't exist or was moved.</p>
            <div class="state-actions">
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>index.php" class="btn btn-primary">Back to Home</a>
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>leaderboard.php" class="btn btn-ghost">Leaderboard</a>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>