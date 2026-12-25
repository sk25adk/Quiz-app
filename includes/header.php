<?php
/**
 * Shared Header & Navigation
 * Expects optional $pageTitle and $activePage before including.
 */
if (!isset($pageTitle)) {
    $pageTitle = 'QuizVerse — Interactive Web Dev Quizzes';
}
if (!isset($activePage)) {
    $activePage = '';
}
if (!isset($basePath)) {
    $basePath = '';
}
$currentUser = getCurrentUser();
$csrfToken = getCsrfToken();
require_once __DIR__ . '/../config/settings.php';
$siteSettings = getAppSettings();
$showLeaderboardNav = $siteSettings['leaderboard_visible'] || isAdmin();
$showAnnouncement = $siteSettings['announcement_enabled']
    && trim($siteSettings['announcement_text']) !== ''
    && in_array($activePage, ['home', 'dashboard'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="description" content="<?= e($siteDescription ?? 'QuizVerse — interactive quizzes for HTML, CSS, JavaScript, PHP and MySQL with gamified learning and leaderboards.') ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($siteDescription ?? 'Interactive web development quizzes with leaderboards and gamification.') ?>">
    <meta property="og:site_name" content="QuizVerse">
    <meta property="og:url" content="<?= e(isset($pageUrl) ? $pageUrl : (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css?v=3">
<link rel="manifest" href="<?= e($basePath) ?>manifest.json">
<meta name="theme-color" content="#6366f1">
<script>
(function(){try{var t=localStorage.getItem('qv_theme');if(t==='light')document.documentElement.classList.add('theme-light');}catch(e){}})();
if('serviceWorker' in navigator){navigator.serviceWorker.register('<?= e($basePath) ?>sw.js').catch(function(){});}
</script>
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="<?= e($basePath) ?><?= $currentUser ? 'dashboard.php' : 'index.php' ?>" class="brand">
                <span class="brand-badge">Q</span>
                <span class="brand-text">Quiz<span>Verse</span></span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>

            <nav class="nav-links" id="navLinks">
                <a href="<?= e($basePath) ?>index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
                <?php if ($currentUser): ?>
<a href="<?= e($basePath) ?>dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Quizzes</a>
                    <a href="<?= e($basePath) ?>profile.php" class="<?= $activePage === 'profile' ? 'active' : '' ?>">Profile</a>
<?php endif; ?>
                <?php if ($showLeaderboardNav): ?>
                    <a href="<?= e($basePath) ?>leaderboard.php" class="<?= $activePage === 'leaderboard' ? 'active' : '' ?>">Leaderboard</a>
                <?php endif; ?>
                <?php if (isAdmin()): ?>
                    <a href="<?= e($basePath) ?>admin/index.php" class="nav-admin-link <?= $activePage === 'admin' ? 'active' : '' ?>">Admin</a>
                <?php endif; ?>

                <div class="nav-divider"></div>

                <?php if ($currentUser): ?>
                    <span class="nav-user">
                        <span class="avatar"><?= e(strtoupper(substr($currentUser['username'], 0, 1))) ?></span>
                        <?= e($currentUser['username']) ?>
                    </span>
                    <button class="btn btn-ghost btn-sm" id="themeToggle" type="button">Theme</button>
                <select id="languageSelect" class="select-control language-select" aria-label="Language">
                    <option value="en">English</option>
                    <option value="ne">नेपाली</option>
                    <option value="hi">हिन्दी</option>
                    <option value="es">Español</option>
                </select>
                    <a href="<?= e($basePath) ?>api/logout.php" class="btn btn-ghost btn-sm">Log Out</a>
                <?php else: ?>
                    <a href="<?= e($basePath) ?>login.php" class="btn btn-ghost btn-sm <?= $activePage === 'login' ? 'active' : '' ?>">Log In</a>
                    <a href="<?= e($basePath) ?>register.php" class="btn btn-primary btn-sm <?= $activePage === 'register' ? 'active' : '' ?>">Create Account</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="main-content" id="mainContent" tabindex="-1">
    <?php if ($showAnnouncement): ?>
        <div class="site-banner banner-<?= e($siteSettings['announcement_type']) ?>" role="status">
            <div class="container">
                <?= e($siteSettings['announcement_text']) ?>
            </div>
        </div>
    <?php endif; ?>
