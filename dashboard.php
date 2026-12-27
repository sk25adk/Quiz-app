<?php
require_once __DIR__ . '/config/auth.php';
requireLoginPage();

$user = getCurrentUser();
$pageTitle = 'Dashboard — QuizVerse';
$activePage = 'dashboard';
$pageScripts = ['assets/js/dashboard.js?v=10'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill" data-i18n="dashboard.pill">Player Dashboard</span>
                <h1 id="readyTitle">Ready for a quiz?</h1>
                <p data-i18n="dashboard.subtitle">Choose a category and difficulty below to start a new timed challenge.</p>
            </div>
            <div class="difficulty-picker">
                <label for="difficultySelect" data-i18n="dashboard.difficulty">Difficulty</label>
                <select id="difficultySelect" class="select-control">
                    <option value="all" data-i18n="dashboard.mixed">Mixed (All Levels)</option>
                    <option value="easy" data-i18n="dashboard.easy">Easy</option>
                    <option value="medium" data-i18n="dashboard.medium">Medium</option>
                    <option value="hard" data-i18n="dashboard.hard">Hard</option>
                </select>
            </div>
        </div>

        <div class="stats-grid" id="userStats" aria-busy="true" aria-live="polite">
            <div class="stat-card">
                <span class="stat-label" data-i18n="dashboard.stats.quizzes">Quizzes Played</span>
                <strong class="stat-value" id="statAttempts"><span class="skeleton skeleton-value" aria-hidden="true"></span></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label" data-i18n="dashboard.stats.average">Average Score</span>
                <strong class="stat-value" id="statAverage"><span class="skeleton skeleton-value" aria-hidden="true"></span></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label" data-i18n="dashboard.stats.best">Best Score</span>
                <strong class="stat-value" id="statBest"><span class="skeleton skeleton-value" aria-hidden="true"></span></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label" data-i18n="dashboard.stats.correct">Correct Answers</span>
                <strong class="stat-value" id="statCorrect"><span class="skeleton skeleton-value" aria-hidden="true"></span></strong>
            </div>
        </div>
        <div id="statsState" class="hidden" style="margin-top: var(--space-3);"></div>

        <div class="section-head" style="margin-top: 1.5rem;">
            <div>
                <h2 data-i18n="dashboard.recently_played">Recently Played</h2>
                <p data-i18n="dashboard.recently_played_sub">Quizzes you finished on this device (stored locally).</p>
            </div>
        </div>
        <div id="recentPlayed" class="recent-wrap"></div>

        <div class="section-head" style="margin-top: 2.5rem;">
            <div>
                <h2 data-i18n="dashboard.game_modes">Game Modes</h2>
                <p data-i18n="dashboard.game_modes_sub">Try five unique ways to practice, compete, and test your speed.</p>
            </div>
        </div>
        <div class="modes-grid">
            <a class="mode-card" href="modes.php?mode=practice" style="--mode-color:#34d399;">
                <span class="mode-badge">Untimed</span>
                <h3 data-i18n="dashboard.mode_practice">Practice / Study</h3>
                <p>No timer. Get instant feedback and explanations after every single question.</p>
                <span class="mode-cta">Start studying &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=survival" style="--mode-color:#f87171;">
                <span class="mode-badge">1 or 3 Lives</span>
                <h3 data-i18n="dashboard.mode_survival">Survival</h3>
                <p>Keep your streak alive until you run out of lives. One mistake can end it all.</p>
                <span class="mode-cta">Play survival &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=daily" style="--mode-color:#facc15;">
                <span class="mode-badge">Daily Reset</span>
                <h3 data-i18n="dashboard.mode_daily">Daily Challenge</h3>
                <p>Same 10 questions for every player today with a live daily leaderboard.</p>
                <span class="mode-cta">Play today's set &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=custom" style="--mode-color:#a78bfa;">
                <span class="mode-badge">Flexible</span>
                <h3 data-i18n="dashboard.mode_custom">Custom Quiz Builder</h3>
                <p>Combine multiple categories, choose question count, difficulty, and timer.</p>
                <span class="mode-cta">Build a quiz &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=blitz" style="--mode-color:#38bdf8;">
                <span class="mode-badge">60 Seconds</span>
                <h3 data-i18n="dashboard.mode_blitz">Timed Blitz</h3>
                <p>Rapid-fire speed round! Answer as many questions as possible in 60 seconds.</p>
                <span class="mode-cta">Start blitz &rarr;</span>
            </a>
        </div>

        <div class="section-head" id="categories" style="margin-top: 2.5rem;">
            <div>
                <h2 data-i18n="dashboard.choose_category">Choose a Category</h2>
                <p data-i18n="dashboard.choose_category_sub">Every attempt is saved to your profile and counted on the leaderboard.</p>
            </div>
            <a href="browse.php" class="btn btn-secondary btn-sm">Browse All Quizzes</a>
        </div>
        <div id="dashboardCategories" class="category-grid">
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
        </div>

        <div class="section-head" style="margin-top: 3rem;">
            <div>
                <h2 data-i18n="dashboard.recent_attempts">Recent Attempts</h2>
                <p data-i18n="dashboard.recent_attempts_sub">Your latest completed quizzes.</p>
            </div>
            <a href="leaderboard.php" class="btn btn-secondary btn-sm" data-i18n="dashboard.view_leaderboard">View Leaderboard</a>
        </div>
        <div id="historyTableWrap">
            <div class="table-card">
                <table class="data-table" aria-busy="true">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Score</th>
                            <th>Accuracy</th>
                            <th>Time</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="historyBody">
                        <tr aria-hidden="true">
                            <td><span class="skeleton skeleton-line" style="width:70%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:55%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:45%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:35%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:60%"></span></td>
                        </tr>
                        <tr aria-hidden="true">
                            <td><span class="skeleton skeleton-line" style="width:65%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:50%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:40%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:30%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:55%"></span></td>
                        </tr>
                        <tr aria-hidden="true">
                            <td><span class="skeleton skeleton-line" style="width:75%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:55%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:45%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:35%"></span></td>
                            <td><span class="skeleton skeleton-line" style="width:60%"></span></td>
                        </tr>
                    </tbody>
                </table>
                <div id="historyPagination" class="pagination"></div>
            </div>
        </div>
        <div id="historyState" class="hidden" style="margin-top: var(--space-3);"></div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('readyTitle');
    if (!el || !window.QuizI18n) return;
    var name = <?= json_encode($user['username']) ?>;
    function update() { el.textContent = QuizI18n.t('dashboard.ready', { name: name }); }
    update();
    var sel = document.getElementById('languageSelect');
    if (sel) sel.addEventListener('change', update);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
