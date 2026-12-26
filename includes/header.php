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
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$absBase = rtrim(str_replace(' ', '%20', $isHttps . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
$pageDescriptions = [
    'home' => 'QuizVerse — interactive quizzes for HTML, CSS, JavaScript, PHP and MySQL with gamified learning and leaderboards.',
    'dashboard' => 'Your QuizVerse dashboard: pick a category or game mode, track stats, and continue where you left off.',
    'leaderboard' => 'Compete on the QuizVerse leaderboard — top players by accuracy, speed and attempts across categories.',
    'quiz' => 'Take a QuizVerse quiz and get instant results, answer review and explanations.',
    'modes' => 'Try QuizVerse game modes: Practice, Survival, Daily Challenge, Custom Builder and Timed Blitz.',
    'profile' => 'Your QuizVerse profile: avatar, display name, bio, favorite category, mastery and bookmarks.',
    'public-profile' => 'View this player QuizVerse profile, stats, top scores and badges.',
    'login' => 'Log in to your QuizVerse account to continue playing and tracking progress.',
    'register' => 'Create a free QuizVerse account to start playing, tracking progress and competing.',
    'challenge' => 'Accept a QuizVerse 1v1 challenge and try to beat the sender\'s score.',
    'certificate' => 'Your QuizVerse certificate of completion.',
];
$description = $siteDescription ?? ($pageDescriptions[$activePage] ?? 'QuizVerse — interactive web development quizzes with leaderboards and gamified learning.');
$showLeaderboardNav = $siteSettings['leaderboard_visible'] || isAdmin();
$showAnnouncement = $siteSettings['announcement_enabled']
    && trim($siteSettings['announcement_text']) !== ''
    && in_array($activePage, ['home', 'dashboard'], true);

if (getAppSetting('maintenance_mode') && !isAdmin() && !in_array($activePage, ['maintenance', 'login', 'register'], true)) {
    header('Location: maintenance.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="description" content="<?= e($description) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:site_name" content="QuizVerse">
    <meta property="og:url" content="<?= e(isset($pageUrl) ? $pageUrl : (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css?v=12">
<link rel="manifest" href="<?= e($basePath) ?>manifest.json">
<meta name="theme-color" content="#6366f1">
<link rel="icon" href="<?= e($absBase . 'assets/icons/icon.svg') ?>" type="image/svg+xml">
<link rel="icon" href="<?= e($absBase . 'assets/icons/icon-192.png') ?>" sizes="192x192" type="image/png">
<link rel="apple-touch-icon" href="<?= e($absBase . 'assets/icons/apple-touch-icon.png') ?>">
<meta property="og:image" content="<?= e($absBase . 'assets/icons/og-image.png') ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:image" content="<?= e($absBase . 'assets/icons/og-image.png') ?>">
<script>
(function(){
    var t = null;
    try { t = localStorage.getItem('theme'); } catch(e) {}
    if (!t) {
        t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-theme', t);
})();
</script>
</head>
<body>
    <a class="skip-link" href="#mainContent">Skip to content</a>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="<?= e($basePath) ?><?= $currentUser ? 'dashboard.php' : 'index.php' ?>" class="brand">
                <span class="brand-badge">Q</span>
                <span class="brand-text">Quiz<span>Verse</span></span>
            </a>

<button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false" data-i18n-label="nav.open_menu" data-i18n-title="nav.open_menu">
                <span></span><span></span><span></span>
            </button>

            <nav class="nav-links" id="navLinks">
                <button type="button" class="nav-close" id="navClose" aria-label="Close navigation">&times;</button>
                <a href="<?= e($basePath) ?>index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>" data-i18n="nav.home">Home</a>
                <?php if ($currentUser): ?>
<a href="<?= e($basePath) ?>dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" data-i18n="nav.quizzes">Quizzes</a>
                    <a href="<?= e($basePath) ?>profile.php" class="<?= $activePage === 'profile' ? 'active' : '' ?>" data-i18n="nav.profile">Profile</a>
<?php endif; ?>
                <?php if ($showLeaderboardNav): ?>
                    <a href="<?= e($basePath) ?>leaderboard.php" class="<?= $activePage === 'leaderboard' ? 'active' : '' ?>" data-i18n="nav.leaderboard">Leaderboard</a>
                <?php endif; ?>
                <?php if (isAdmin()): ?>
                    <a href="<?= e($basePath) ?>admin/index.php" class="nav-admin-link <?= $activePage === 'admin' ? 'active' : '' ?>" data-i18n="nav.admin">Admin</a>
                <?php endif; ?>

                <div class="nav-divider"></div>

                <?php if ($currentUser): ?>
                    <span class="nav-user">
                        <span class="avatar"><?= e(strtoupper(substr($currentUser['username'], 0, 1))) ?></span>
                        <?= e($currentUser['username']) ?>
                    </span>
                <?php endif; ?>

                <button class="btn btn-ghost btn-sm theme-toggle" id="themeToggle" type="button" title="Toggle light/dark theme" aria-label="Color theme" aria-pressed="false" data-i18n-label="nav.theme" data-i18n-title="nav.theme">
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41 1.41"/></svg>
                </button>
                <button class="btn btn-ghost btn-sm sound-toggle" id="soundToggle" type="button" title="Toggle sound effects" aria-label="Mute sound effects" aria-pressed="true" data-i18n-label="nav.sound" data-i18n-title="nav.sound">
                    <svg class="icon-sound-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.6 5.4a9 9 0 0 1 0 13.2"/></svg>
                    <svg class="icon-sound-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><line x1="16" y1="9" x2="22" y2="15"/><line x1="22" y1="9" x2="16" y2="15"/></svg>
                </button>
                <button class="btn btn-ghost btn-sm confetti-toggle" id="confettiToggle" type="button" title="Toggle confetti" aria-label="Toggle confetti" aria-pressed="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="2"/><circle cx="16" cy="8" r="2"/><circle cx="12" cy="16" r="2"/><circle cx="6" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                </button>

                <?php if ($currentUser): ?>
                    <select id="languageSelect" class="select-control language-select" aria-label="Language" data-i18n-label="language.label">
                        <option value="en">English</option>
                        <option value="ne">नेपाली</option>
                        <option value="hi">हिन्दी</option>
                        <option value="es">Español</option>
                        <option value="fr">Français</option>
                        <option value="ar">العربية</option>
                        <option value="de">Deutsch</option>
                    </select>
                    <a href="<?= e($basePath) ?>api/logout.php" class="btn btn-ghost btn-sm" data-i18n="nav.logout">Log Out</a>
                <?php else: ?>
                    <a href="<?= e($basePath) ?>login.php" class="btn btn-ghost btn-sm <?= $activePage === 'login' ? 'active' : '' ?>" data-i18n="nav.login">Log In</a>
                    <a href="<?= e($basePath) ?>register.php" class="btn btn-primary btn-sm <?= $activePage === 'register' ? 'active' : '' ?>" data-i18n="nav.register">Create Account</a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="nav-scrim" id="navScrim" aria-hidden="true"></div>
    </header>
    <main class="main-content" id="mainContent" tabindex="-1">
    <?php if ($showAnnouncement): ?>
        <div class="site-banner banner-<?= e($siteSettings['announcement_type']) ?>" role="status">
            <div class="container">
                <?= e($siteSettings['announcement_text']) ?>
            </div>
        </div>
    <?php endif; ?>
