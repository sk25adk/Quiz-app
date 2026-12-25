<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Challenge — QuizVerse';
$activePage = 'challenge';
$pageScripts = ['assets/js/challenge.js'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div id="challengeLoading" class="quiz-card">
      <h2>Loading challenge…</h2>
    </div>
    <div id="challengeError" class="quiz-card hidden">
      <h2>Unable to load challenge</h2>
      <p id="challengeErrorMsg"></p>
      <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
    </div>
    <div id="challengePlay" class="hidden">
      <div class="quiz-card">
        <div class="result-meta">
          <span id="chSender">Challenge</span>
          <span id="chCounter">Question 1/1</span>
        </div>
        <h2 class="question-title" id="chQuestion">…</h2>
        <div class="options-grid" id="chOptions"></div>
        <div class="quiz-controls">
          <button type="button" class="btn btn-primary" id="chNext">Next</button>
        </div>
      </div>
      <div id="challengeResults" class="quiz-card hidden">
        <h2 id="chResultHeadline">Done!</h2>
        <p id="chResultSummary"></p>
        <div class="result-actions">
          <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
