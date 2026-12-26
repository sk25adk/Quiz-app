<?php
require_once __DIR__ . '/config/auth.php';
requireLoginPage();

$mode = isset($_GET['mode']) ? strtolower(trim((string)$_GET['mode'])) : 'practice';
$allowed = ['practice', 'survival', 'daily', 'custom', 'blitz'];
if (!in_array($mode, $allowed, true)) {
    $mode = 'practice';
}

$titles = [
    'practice' => 'Practice / Study Mode',
    'survival' => 'Survival / Sudden Death',
    'daily'    => 'Daily Challenge',
    'custom'   => 'Custom Quiz Builder',
    'blitz'    => 'Timed Blitz (60s)',
];

$pageTitle = $titles[$mode] . ' — QuizVerse';
$activePage = 'dashboard';
$pageScripts = ['assets/js/modes.js?v=9'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section quiz-section" id="modesApp" data-mode="<?= e($mode) ?>">
    <div class="container quiz-container">
        <!-- Mode Switcher Tabs -->
        <nav class="mode-switcher" aria-label="Quiz modes">
            <a href="modes.php?mode=practice" class="<?= $mode === 'practice' ? 'active' : '' ?>">Practice</a>
            <a href="modes.php?mode=survival" class="<?= $mode === 'survival' ? 'active' : '' ?>">Survival</a>
            <a href="modes.php?mode=daily" class="<?= $mode === 'daily' ? 'active' : '' ?>">Daily</a>
            <a href="modes.php?mode=custom" class="<?= $mode === 'custom' ? 'active' : '' ?>">Custom</a>
            <a href="modes.php?mode=blitz" class="<?= $mode === 'blitz' ? 'active' : '' ?>">Blitz 60s</a>
        </nav>

        <!-- Setup Panel -->
        <div id="modeSetup" class="quiz-card">
            <span class="pill" id="modePill">Quiz Mode</span>
            <h1 id="modeTitle" style="margin: 0.25rem 0 0.5rem;"><?= e($titles[$mode]) ?></h1>
            <p id="modeDesc" style="color: var(--text-muted); margin: 0 0 1.4rem;"></p>

            <div id="modeAlert" class="alert alert-error hidden" role="alert"></div>

            <!-- Options container (shown for Practice / Survival / Custom / Blitz) -->
            <div id="modeConfig">
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Categories <span class="table-sub">(leave all unchecked to include every active category)</span></label>
                    <div id="modeCategoryChecks" class="cat-check-grid"></div>
                </div>

                <div class="form-row-3" style="margin-bottom: 1.25rem;">
                    <div class="form-group">
                        <label for="modeDifficulty">Difficulty</label>
                        <select id="modeDifficulty" class="select-control">
                            <option value="all">Mixed (All Levels)</option>
                            <option value="easy">Easy</option>
                            <option value="medium">Medium</option>
                            <option value="hard">Hard</option>
                        </select>
                    </div>

                    <div class="form-group" id="groupLimit">
                        <label for="modeLimit">Questions</label>
                        <input type="number" id="modeLimit" class="select-control" min="1" max="30" value="10">
                    </div>

                    <div class="form-group hidden" id="groupLives">
                        <label for="modeLives">Lives</label>
                        <select id="modeLives" class="select-control">
                            <option value="3">3 Lives</option>
                            <option value="1">1 Life (Sudden Death)</option>
                        </select>
                    </div>

                    <div class="form-group hidden" id="groupTimer">
                        <label for="modeTimer">Timer (seconds, 0 = none)</label>
                        <input type="number" id="modeTimer" class="select-control" min="0" max="3600" value="300">
                    </div>
                </div>
            </div>

            <!-- Daily Challenge Info -->
            <div id="dailyInfo" class="hidden" style="margin-bottom: 1.25rem;">
                <div class="daily-banner">
                    <div>
                        <strong id="dailyDateLabel">Today's Challenge</strong>
                        <p style="margin: 0.25rem 0 0; font-size: 0.9rem; color: var(--text-muted);">
                            10 curated questions &bull; 3:00 timer &bull; Same questions for every player today.
                        </p>
                    </div>
                    <span id="dailyStatusBadge" class="status-pill status-active">Ready</span>
                </div>
            </div>

            <div class="hero-actions" style="margin-bottom: 0;">
                <button type="button" class="btn btn-primary btn-lg" id="startModeBtn">Start Mode</button>
                <a href="dashboard.php" class="btn btn-ghost btn-lg">Back to Dashboard</a>
            </div>
        </div>

        <!-- Daily / Survival / Blitz Mini Leaderboard on Setup -->
        <div id="setupLeaderboardWrap" class="hidden" style="margin-top: 1.75rem;">
            <div class="section-head">
                <div>
                    <h3 id="setupLbTitle">Top Scores</h3>
                </div>
            </div>
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Player</th>
                            <th>Score</th>
                            <th>Best Time</th>
                        </tr>
                    </thead>
                    <tbody id="setupLbBody">
                        <tr><td colspan="4" class="table-empty">Loading leaderboard…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Loading State -->
        <div id="modeLoading" class="quiz-card state-card state-card--loading hidden" role="status" aria-live="polite">
            <div class="state-icon" aria-hidden="true"><span class="state-spinner"></span></div>
            <h3 class="state-title">Preparing your questions</h3>
            <p class="state-text">This usually takes a few seconds…</p>
        </div>

        <!-- Play State -->
        <div id="modePlay" class="hidden">
            <div class="quiz-topbar">
                <div class="quiz-meta">
                    <span class="cat-badge" id="playCatBadge">Category</span>
                    <span class="q-counter" id="playCounter">Question 1</span>
                </div>
                <div class="play-hud">
                    <span class="hud-pill" id="hudScore">Score: 0</span>
                    <span class="hud-lives hidden" id="hudLives" aria-label="Lives remaining"></span>
                    <div class="timer-display hidden" id="playTimerDisplay">
                        <span class="timer-dot"></span>
                        <span id="playTimerText">00:00</span>
                    </div>
                </div>
            </div>

            <div class="progress-track" id="playProgressWrap">
                <div class="progress-fill" id="playProgressFill" style="width: 0%;"></div>
            </div>

            <div class="quiz-card">
                <div class="question-header">
                    <span class="diff-pill" id="playDiff">easy</span>
                    <span class="hint-text" id="playHint">Press A–D to answer, Enter for Next</span>
                </div>

                <h2 class="question-title" id="playQuestion">Question text</h2>
                <div id="playMedia"></div>
                <div class="options-grid" id="playOptions"></div>

                <!-- Instant Feedback Box (Practice / Survival) -->
                <div id="instantFeedback" class="instant-feedback hidden" role="status">
                    <strong id="fbHeading"></strong>
                    <p id="fbText"></p>
                </div>

                <div class="quiz-controls">
                    <button type="button" class="btn btn-ghost" id="playQuitBtn">Exit</button>
                    <div class="quiz-dots" id="playDots"></div>
                    <button type="button" class="btn btn-primary" id="playNextBtn">Next</button>
                    <button type="button" class="btn btn-success hidden" id="playFinishBtn">Finish &amp; Save</button>
                </div>
            </div>
        </div>

        <!-- Results State -->
        <div id="modeResults" class="hidden">
            <div class="quiz-card result-hero">
                <div class="score-ring" id="modeScoreRing">
                    <span id="modeResultBig">0</span>
                </div>
                <h2 id="modeResultHeadline">Round Complete!</h2>
                <p id="modeResultSummary"></p>
                <div class="result-meta">
                    <span id="modeResultMetaLabel"></span>
                    <span id="modeResultTime">Time: 00:00</span>
                </div>
                <div class="result-actions">
                    <button type="button" class="btn btn-primary" id="modeReplayBtn" data-i18n="modes.play_again">Play Again</button>
                    <button type="button" class="btn btn-ghost" id="modePrintResultsBtn" data-i18n="modes.print_pdf">Print / Save PDF</button>
                    <button type="button" class="btn btn-ghost" id="modeEmailResultsBtn" data-i18n="modes.email_results">Email Results</button>
                    <a href="dashboard.php" class="btn btn-secondary" data-i18n="modes.dashboard">Dashboard</a>
                </div>
            </div>

            <div id="modeResultLbWrap" class="hidden" style="margin-top: 2rem;">
                <div class="section-head"><div><h3 id="modeResultLbTitle">Mode Leaderboard</h3></div></div>
                <div class="table-card">
                    <table class="data-table">
                        <thead>
                            <tr><th>Rank</th><th>Player</th><th>Score</th><th>Best Time</th></tr>
                        </thead>
                        <tbody id="modeResultLbBody"></tbody>
                    </table>
                </div>
            </div>

            <div id="modeReviewWrap" class="hidden" style="margin-top: 2rem;">
                <div class="section-head"><div><h3>Answer Review</h3></div></div>
                <div id="modeReviewList" class="review-list"></div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
