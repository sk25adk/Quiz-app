<?php
require_once __DIR__ . '/config/auth.php';
requireLoginPage();

$user = getCurrentUser();
$pageTitle = 'Dashboard — QuizVerse';
$activePage = 'dashboard';
$pageScripts = ['assets/js/dashboard.js'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill">Player Dashboard</span>
                <h1>Ready for a quiz, <?= e($user['username']) ?>?</h1>
                <p>Choose a category and difficulty below to start a new timed challenge.</p>
            </div>
            <div class="difficulty-picker">
                <label for="difficultySelect">Difficulty</label>
                <select id="difficultySelect" class="select-control">
                    <option value="all">Mixed (All Levels)</option>
                    <option value="easy">Easy</option>
                    <option value="medium">Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </div>
        </div>

        <div class="stats-grid" id="userStats">
            <div class="stat-card">
                <span class="stat-label">Quizzes Played</span>
                <strong class="stat-value" id="statAttempts">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Average Score</span>
                <strong class="stat-value" id="statAverage">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Best Score</span>
                <strong class="stat-value" id="statBest">—</strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Correct Answers</span>
                <strong class="stat-value" id="statCorrect">—</strong>
            </div>
</div>

        <div class="section-head" style="margin-top: 1.5rem;">
            <div>
                <h2>Recently Played</h2>
                <p>Quizzes you finished on this device (stored locally).</p>
            </div>
        </div>
        <div id="recentPlayed" class="recent-wrap"></div>

        <div class="section-head" style="margin-top: 2.5rem;">
            <div>
                <h2>Game Modes</h2>
                <p>Try five unique ways to practice, compete, and test your speed.</p>
            </div>
        </div>
        <div class="modes-grid">
            <a class="mode-card" href="modes.php?mode=practice" style="--mode-color:#34d399;">
                <span class="mode-badge">Untimed</span>
                <h3>Practice / Study</h3>
                <p>No timer. Get instant feedback and explanations after every single question.</p>
                <span class="mode-cta">Start studying &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=survival" style="--mode-color:#f87171;">
                <span class="mode-badge">1 or 3 Lives</span>
                <h3>Survival</h3>
                <p>Keep your streak alive until you run out of lives. One mistake can end it all.</p>
                <span class="mode-cta">Play survival &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=daily" style="--mode-color:#facc15;">
                <span class="mode-badge">Daily Reset</span>
                <h3>Daily Challenge</h3>
                <p>Same 10 questions for every player today with a live daily leaderboard.</p>
                <span class="mode-cta">Play today's set &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=custom" style="--mode-color:#a78bfa;">
                <span class="mode-badge">Flexible</span>
                <h3>Custom Quiz Builder</h3>
                <p>Combine multiple categories, choose question count, difficulty, and timer.</p>
                <span class="mode-cta">Build a quiz &rarr;</span>
            </a>
            <a class="mode-card" href="modes.php?mode=blitz" style="--mode-color:#38bdf8;">
                <span class="mode-badge">60 Seconds</span>
                <h3>Timed Blitz</h3>
                <p>Rapid-fire speed round! Answer as many questions as possible in 60 seconds.</p>
                <span class="mode-cta">Start blitz &rarr;</span>
            </a>
        </div>

        <div class="section-head" style="margin-top: 2.5rem;">
            <div>
                <h2>Choose a Category</h2>
                <p>Every attempt is saved to your profile and counted on the leaderboard.</p>
            </div>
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
                <h2>Recent Attempts</h2>
                <p>Your latest completed quizzes.</p>
            </div>
            <a href="leaderboard.php" class="btn btn-secondary btn-sm">View Leaderboard</a>
        </div>
        <div class="table-card">
            <table class="data-table">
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
                    <tr><td colspan="5" class="table-empty">Loading your recent attempts…</td></tr>
                </tbody>
            </table>
            <div id="historyPagination" class="pagination"></div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
