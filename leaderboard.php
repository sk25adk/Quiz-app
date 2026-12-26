<?php
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Leaderboard — QuizVerse';
$activePage = 'leaderboard';
$pageScripts = ['assets/js/leaderboard.js?v=10'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill">Top Players</span>
                <h1>Global Leaderboard</h1>
                <p>Filter by category and difficulty to see who holds the highest accuracy and fastest time.</p>
            </div>
            <div class="difficulty-picker">
                <label for="leaderboardFilter">Category</label>
                <select id="leaderboardFilter" class="select-control">
                    <option value="all">All Categories (Avg)</option>
                </select>
                <label for="leaderboardDiff">Difficulty</label>
                <select id="leaderboardDiff" class="select-control">
                    <option value="all">All Difficulties</option>
                    <option value="easy">Easy</option>
                    <option value="medium">Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </div>
        </div>

        <div id="leaderboardTableWrap">
            <div class="table-card">
                <table class="data-table" aria-busy="true">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Player</th>
                            <th>Category</th>
                            <th>Score</th>
                            <th>Attempts</th>
                            <th>Best / Avg Time</th>
                        </tr>
                    </thead>
                    <tbody id="leaderboardBody">
                        <tr aria-hidden="true"><td colspan="6"><span class="skeleton skeleton-line" style="width:80%;height:1rem"></span></td></tr>
                        <tr aria-hidden="true"><td colspan="6"><span class="skeleton skeleton-line" style="width:65%;height:1rem"></span></td></tr>
                        <tr aria-hidden="true"><td colspan="6"><span class="skeleton skeleton-line" style="width:90%;height:1rem"></span></td></tr>
                        <tr aria-hidden="true"><td colspan="6"><span class="skeleton skeleton-line" style="width:70%;height:1rem"></span></td></tr>
                        <tr aria-hidden="true"><td colspan="6"><span class="skeleton skeleton-line" style="width:85%;height:1rem"></span></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div id="leaderboardState" class="hidden" style="margin-top: var(--space-3);"></div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
