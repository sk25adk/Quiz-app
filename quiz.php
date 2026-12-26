<?php
require_once __DIR__ . '/config/auth.php';
requireLoginPage();

$categorySlug = isset($_GET['category']) ? trim(strtolower((string)$_GET['category'])) : '';
$difficulty   = isset($_GET['difficulty']) ? trim(strtolower((string)$_GET['difficulty'])) : 'all';

if ($categorySlug === '') {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Play Quiz — QuizVerse';
$activePage = 'dashboard';
$pageScripts = ['assets/js/quiz.js?v=6'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section quiz-section" id="quizApp"
         data-category="<?= e($categorySlug) ?>"
         data-difficulty="<?= e($difficulty) ?>">
    <div class="container quiz-container">
        <!-- Loading State -->
        <div id="quizLoading" class="quiz-card center-state">
            <div class="spinner"></div>
            <p>Loading your quiz questions…</p>
        </div>

        <!-- Error State -->
        <div id="quizError" class="quiz-card center-state hidden">
            <h2>Could not start quiz</h2>
            <p id="quizErrorMsg">Something went wrong.</p>
            <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>

        <!-- Active Quiz State -->
        <div id="quizPlay" class="hidden">
            <div class="quiz-topbar">
                <div class="quiz-meta">
                    <span class="cat-badge" id="quizCategoryBadge">Category</span>
                    <span class="q-counter" id="questionCounter">Question 1 of 10</span>
                </div>
                <div class="timer-display" id="timerDisplay" aria-live="polite">
                    <span class="timer-dot"></span>
                    <span id="timerText">05:00</span>
                </div>
            </div>

            <div class="progress-track">
                <div class="progress-fill" id="progressFill" style="width: 0%;"></div>
            </div>
            <div class="quiz-reviewbar">
                <span id="reviewSummary">Answered 0 of <span id="reviewTotal">0</span></span>
                <span id="reviewFlagged" class="review-flagged">Flagged 0</span>
                <button type="button" class="btn btn-ghost btn-sm" id="reviewBtn">Review</button>
            </div>

            <div class="quiz-card">
                <div class="question-header">
                    <span class="diff-pill" id="questionDifficulty">easy</span>
                    <span class="hint-text">Tip: Press keys A–D to select, Enter for Next</span>
                </div>
                <h2 class="question-title" id="questionText">Question goes here</h2>
                <div id="questionMedia"></div>

                <div class="options-grid" id="optionsGrid"></div>

                <div class="quiz-modebar">
                    <label class="mode-toggle">
                        <input type="checkbox" id="studyMode">
                        <span>Study mode (instant feedback)</span>
                    </label>
                </div>

                <div id="questionFeedback" class="feedback-box hidden" aria-live="polite"></div>

                <div class="quiz-controls">
                    <button type="button" class="btn btn-ghost" id="flagBtn">Flag for review</button>
                    <button type="button" class="btn btn-ghost" id="prevBtn">Previous</button>
                    <div class="quiz-dots" id="questionDots"></div>
                    <button type="button" class="btn btn-primary" id="nextBtn">Next</button>
                    <button type="button" class="btn btn-success hidden" id="submitBtn">Submit Quiz</button>
                </div>
            </div>
        </div>

        <!-- Results & Review State -->
        <div id="quizResults" class="hidden">
            <div class="quiz-card result-hero">
                <div class="score-ring" id="scoreRing">
                    <span id="resultPercent">0%</span>
                </div>
                <h2 id="resultHeadline">Great effort!</h2>
                <p id="resultSummary">You scored 0 out of 0.</p>
                <div class="result-meta">
                    <span id="resultCategory">Category</span>
                    <span id="resultTime">Time: 00:00</span>
                </div>
                <div class="result-summary" id="resultSummaryCards">
                    <div class="stat-card">
                        <span class="stat-label">Score</span>
                        <strong class="stat-value" id="sumScore">0 / 0</strong>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Accuracy</span>
                        <strong class="stat-value" id="sumAccuracy">0%</strong>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Time</span>
                        <strong class="stat-value" id="sumTime">00:00</strong>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Correct</span>
                        <strong class="stat-value text-good" id="sumCorrect">0</strong>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Incorrect</span>
                        <strong class="stat-value text-bad" id="sumIncorrect">0</strong>
                    </div>
                </div>
                <div class="pass-fail" id="passFailBadge"></div>
                <div class="result-actions">
                    <button type="button" class="btn btn-primary" id="retryBtn">Play Again</button>
                    <button type="button" class="btn btn-secondary" id="shareCardBtn">Share Score Card</button>
                    <button type="button" class="btn btn-ghost" id="challengeBtn">Challenge a Friend</button>
                    <a href="dashboard.php" class="btn btn-secondary">All Categories</a>
                    <a href="leaderboard.php" class="btn btn-ghost">Leaderboard</a>
                </div>
            </div>

            <div class="section-head" style="margin-top: 2.25rem;">
                <div>
                    <h3>Answer Review</h3>
                    <p>See what you got right and read the explanations below.</p>
                </div>
            </div>
            <div id="reviewList" class="review-list"></div>

            <div id="shareCardModal" class="modal hidden" role="dialog" aria-modal="true" aria-label="Share score card">
                <div class="modal-card">
                    <h3>Your Score Card</h3>
                    <canvas id="shareCanvas" width="600" height="340"></canvas>
                    <div class="modal-actions">
                        <a id="shareDownload" class="btn btn-primary" download="score-card.png">Download PNG</a>
                        <button type="button" class="btn btn-ghost" id="shareClose">Close</button>
                    </div>
                </div>
            </div>
        </div>

            <div id="leaveModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="leaveTitle">
                <div class="modal-card">
                    <h3 id="leaveTitle">Leave this quiz?</h3>
                    <p>You have unsaved answers. Your progress in this quiz will be lost.</p>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-primary" id="leaveStay">Keep Answering</button>
                        <button type="button" class="btn btn-ghost" id="leaveConfirm">Leave Quiz</button>
                    </div>
                </div>
            </div>

            <div id="flagReviewModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="flagReviewTitle">
                <div class="modal-card">
                    <h3 id="flagReviewTitle">Questions flagged for review</h3>
                    <p id="flagReviewSummary"></p>
                    <div id="flagReviewList" class="review-list"></div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" id="flagReviewSubmit">Submit Anyway</button>
                        <button type="button" class="btn btn-primary" id="flagReviewDone">Back to Quiz</button>
                    </div>
                </div>
            </div>

            <div id="reviewModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="reviewModalTitle">
                <div class="modal-card">
                    <h3 id="reviewModalTitle">Quiz Review</h3>
                    <p id="reviewModalSummary"></p>
                    <div id="reviewModalList" class="review-list"></div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-primary" id="reviewModalClose">Back to Quiz</button>
                    </div>
                </div>
            </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
