<?php
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'QuizVerse — Master HTML, CSS, JavaScript & More';
$activePage = 'home';
$pageScripts = ['assets/js/home.js?v=2'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="pill">Interactive Coding Quizzes</span>
            <h1>Test your web dev skills across <span class="gradient-text">HTML, CSS &amp; JS</span></h1>
            <p class="hero-subtitle">
                Create your free account, pick a category and difficulty, beat the countdown timer,
                and review detailed explanations for every answer.
            </p>
            <div class="hero-actions">
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php" class="btn btn-primary btn-lg">Go to Quizzes</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary btn-lg">Create Free Account</a>
                    <a href="login.php" class="btn btn-secondary btn-lg">Log In</a>
                <?php endif; ?>
                <a href="leaderboard.php" class="btn btn-ghost btn-lg">View Leaderboard</a>
            </div>
            <div class="hero-stats">
                <div class="mini-stat">
                    <strong>5+</strong>
                    <span>Tech Categories</span>
                </div>
                <div class="mini-stat">
                    <strong>50+</strong>
                    <span>Curated Questions</span>
                </div>
                <div class="mini-stat">
                    <strong>Instant</strong>
                    <span>Score &amp; Review</span>
                </div>
            </div>
        </div>
        <div class="hero-visual">
            <div class="preview-card">
                <div class="preview-header">
                    <span class="badge-chip">JavaScript &bull; Medium</span>
                    <span class="timer-pill">04:12</span>
                </div>
                <p class="preview-question">Which method creates a new array by transforming every element?</p>
                <div class="preview-options">
                    <div class="preview-opt"><span>A</span> forEach()</div>
                    <div class="preview-opt"><span>B</span> filter()</div>
                    <div class="preview-opt selected"><span>C</span> map()</div>
                    <div class="preview-opt"><span>D</span> reduce()</div>
                </div>
                <div class="preview-progress">
                    <div class="preview-progress-bar" style="width: 68%;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Explore Quiz Categories</h2>
                <p>Pick a topic and sharpen your fundamentals with timed multiple-choice challenges.</p>
            </div>
        </div>
        <div id="homeCategories" class="category-grid">
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
