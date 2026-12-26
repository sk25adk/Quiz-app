<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$userId = isset($_GET['user']) ? (int)$_GET['user'] : 0;

try {
    $pdo = getDB();

    $u = $pdo->prepare('SELECT id, username, display_name, bio, avatar_url, xp, level, created_at FROM users WHERE id = :id LIMIT 1');
    $u->execute([':id' => $userId]);
    $user = $u->fetch();
    if (!$user) {
        http_response_code(404);
        exit('User not found.');
    }

    $statsStmt = $pdo->prepare('
        SELECT COUNT(*) AS total_attempts, COALESCE(AVG(percentage),0) AS avg_pct,
               COALESCE(MAX(percentage),0) AS best_pct, COALESCE(SUM(score),0) AS total_correct
        FROM quiz_attempts WHERE user_id = :uid
    ');
    $statsStmt->execute([':uid' => $userId]);
    $stats = $statsStmt->fetch();

    $rankStmt = $pdo->prepare('SELECT COUNT(*) + 1 FROM users WHERE xp > :xp');
    $rankStmt->execute([':xp' => $user['xp']]);
    $rank = (int)$rankStmt->fetchColumn();

    $badgeStmt = $pdo->prepare('
        SELECT b.slug, b.name, b.description, b.icon, b.accent_color, ub.unlocked_at
        FROM user_badges ub JOIN badges b ON b.id = ub.badge_id
        WHERE ub.user_id = :uid ORDER BY ub.unlocked_at DESC
    ');
    $badgeStmt->execute([':uid' => $userId]);
    $badges = $badgeStmt->fetchAll();

    $topStmt = $pdo->prepare('
        SELECT a.percentage, a.score, a.total_questions, a.created_at, c.name AS category_name
        FROM quiz_attempts a JOIN categories c ON c.id = a.category_id
        WHERE a.user_id = :uid ORDER BY a.percentage DESC LIMIT 5
    ');
    $topStmt->execute([':uid' => $userId]);
    $top = $topStmt->fetchAll();

    $pageTitle = $user['display_name'] ?: $user['username'] . " — Profile";
    $activePage = 'profile';
    require_once __DIR__ . '/includes/header.php';
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database error.');
}
?>
<section class="section">
  <div class="container">
    <div class="dash-welcome">
      <div>
        <span class="pill">Public Profile</span>
        <h1><?= e($user['display_name'] ?: $user['username']) ?></h1>
        <p class="text-muted">@<?= e($user['username']) ?> · Rank #<?= $rank ?> · Joined <?= e(date('M Y', strtotime($user['created_at']))) ?></p>
      </div>
      <?php if (isLoggedIn() && (int)$user['id'] === (int)getCurrentUser()['id']): ?>
        <a href="profile.php" class="btn btn-primary">Edit My Profile</a>
      <?php endif; ?>
    </div>

    <div class="profile-grid">
      <div class="profile-card">
        <h2>About</h2>
        <div class="avatar-preview" style="margin-bottom:.75rem;">
          <?= !empty($user['avatar_url'])
              ? '<img src="' . e($user['avatar_url']) . '" alt="avatar">'
              : '<span>' . e(strtoupper(substr($user['username'], 0, 1))) . '</span>' ?>
        </div>
        <p><?= $user['bio'] ? e($user['bio']) : 'No bio yet.' ?></p>
        <div class="stat-grid">
          <div class="stat-card"><span class="stat-label">Quizzes</span><strong class="stat-value"><?= (int)$stats['total_attempts'] ?></strong></div>
          <div class="stat-card"><span class="stat-label">Average</span><strong class="stat-value"><?= round((float)$stats['avg_pct']) ?>%</strong></div>
          <div class="stat-card"><span class="stat-label">Best</span><strong class="stat-value"><?= round((float)$stats['best_pct']) ?>%</strong></div>
          <div class="stat-card"><span class="stat-label">Correct</span><strong class="stat-value"><?= (int)$stats['total_correct'] ?></strong></div>
        </div>
      </div>

      <div class="profile-card">
        <h2>Top Scores</h2>
        <?php if (!$top): ?>
          <div class="state-card state-card--empty" style="margin:0;">
            <div class="state-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
            </div>
            <h3 class="state-title">No attempts yet</h3>
            <p class="state-text">Finish a quiz to see your top scores here.</p>
            <div class="state-actions">
              <a class="btn btn-primary" href="modes.php?mode=practice">Play a quiz</a>
            </div>
          </div>
        <?php else: ?>
          <div class="table-scroll">
            <table class="data-table">
              <thead><tr><th>Category</th><th>Score</th><th>Accuracy</th><th>Date</th></tr></thead>
              <tbody>
                <?php foreach ($top as $t): ?>
                  <tr>
                    <td><?= e($t['category_name']) ?></td>
                    <td><?= (int)$t['score'] ?>/<?= (int)$t['total_questions'] ?></td>
                    <td><span class="pct-pill <?= ((int)$t['percentage'] >= 80 ? 'pct-high' : ((int)$t['percentage'] >= 50 ? 'pct-mid' : 'pct-low')) ?>"><?= (int)$t['percentage'] ?>%</span></td>
                    <td><?= e(date('M j, Y', strtotime($t['created_at']))) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="section-head" style="margin-top:2rem;"><h2>Badges</h2></div>
    <div class="badge-grid">
      <?php foreach ($badges as $b): ?>
        <div class="badge-card" title="<?= e($b['description']) ?>">
          <span class="badge-icon"><?= e($b['icon']) ?></span>
          <strong><?= e($b['name']) ?></strong>
          <small><?= e($b['unlocked_at']) ?></small>
        </div>
      <?php endforeach; ?>
      <?php if (!$badges): ?>
        <div class="state-card state-card--empty">
          <div class="state-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5"/><path d="M8.5 14 7 21l5-2 5 2-1.5-7"/></svg>
          </div>
          <h3 class="state-title">No badges yet</h3>
          <p class="state-text">Complete quizzes and hit milestones to unlock your first badge.</p>
          <div class="state-actions">
            <a class="btn btn-primary" href="modes.php?mode=practice">Play a quiz</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
