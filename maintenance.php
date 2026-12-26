<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Maintenance — QuizVerse';
$activePage = 'maintenance';
$isAdmin = isAdmin();
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="quiz-card center-state" style="padding:3rem 1.5rem;">
            <div class="brand-badge" style="font-size:2.5rem;width:80px;height:80px;margin:0 auto 1rem;">!</div>
            <h1 style="margin:0 0 .5rem;">We're under maintenance</h1>
            <p class="text-muted" style="margin:0 0 1.5rem;">
                <?= $isAdmin ? 'You are signed in as an admin and can continue.' : 'We\'re making improvements. Please check back shortly.' ?>
            </p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;">
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>index.php" class="btn btn-primary">Go to Home</a>
                <?php if ($isAdmin): ?>
                    <a href="<?= e(isset($basePath) ? $basePath : '') ?>admin/index.php" class="btn btn-secondary">Admin Console</a>
                <?php else: ?>
                    <a href="<?= e(isset($basePath) ? $basePath : '') ?>api/logout.php" class="btn btn-ghost">Log out</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>