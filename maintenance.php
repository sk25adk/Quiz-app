<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Maintenance — QuizVerse';
$activePage = 'maintenance';
$isAdmin = isAdmin();
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="state-card">
            <div class="state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <h1 class="state-title">We're under maintenance</h1>
            <p class="state-text">
                <?= $isAdmin ? 'You are signed in as an admin and can continue.' : 'We\'re making improvements. Please check back shortly.' ?>
            </p>
            <div class="state-actions">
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