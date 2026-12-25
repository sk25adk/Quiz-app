<?php
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Leaderboard — QuizVerse';
$activePage = 'leaderboard';
$pageScripts = ['assets/js/leaderboard.js'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill">Top Players</span>
                <h1>Global Leaderboard</h1>
                <p>Filter by category to see who holds the highest accuracy and fastest time.</p>
            </div>
            <div class="difficulty-picker">
                <label for="leaderboardFilter">Category</label>
                <select id="leaderboardFilter" class="select-control">
                    <option value="all">All Categories (Avg)</option>
                </select>
            </div>
        </div>

        <div class="table-card">
            <table class="data-table">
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
                    <tr><td colspan="6" class="table-empty">Loading leaderboard…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
