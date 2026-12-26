<?php
$pageTitle = 'Page Not Found — QuizVerse';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="quiz-card center-state" style="padding:3rem 1.5rem;">
            <div class="brand-badge" style="font-size:3rem;width:80px;height:80px;margin:0 auto 1rem;">404</div>
            <h1 style="margin:0 0 .5rem;">Page not found</h1>
            <p class="text-muted" style="margin:0 0 1.5rem;">The page you're looking for doesn't exist or was moved.</p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;">
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>index.php" class="btn btn-primary">Back to Home</a>
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>leaderboard.php" class="btn btn-ghost">Leaderboard</a>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>