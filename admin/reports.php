<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage();
require_once __DIR__ . '/../config/db.php';

$status = isset($_GET['status']) ? (string)$_GET['status'] : 'open';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Invalid token.');
    }
    $id = (int)($_POST['id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? 'resolved');
    if (in_array($newStatus, ['open', 'resolved', 'dismissed'], true) && $id > 0) {
        getDB()->prepare('UPDATE question_reports SET status = :s WHERE id = :id')->execute([':s' => $newStatus, ':id' => $id]);
    }
    header('Location: reports.php?status=' . urlencode($status));
    exit;
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT r.id, r.question_id, r.user_id, r.reason, r.comment, r.status, r.created_at,
               q.question_text, q.report_count, u.username AS reporter
        FROM question_reports r
        JOIN questions q ON q.id = r.question_id
        JOIN users u ON u.id = r.user_id
        WHERE r.status = :status
        ORDER BY r.created_at DESC
        LIMIT 200
    ');
    $stmt->execute([':status' => $status]);
    $reports = $stmt->fetchAll();
} catch (PDOException $e) {
    $reports = [];
}

$pageTitle = 'Question Reports — Admin';
$activePage = 'admin';
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="dash-welcome">
      <div>
        <span class="pill pill-admin">Admin Console</span>
        <h1>Question Reports</h1>
        <p>Review flagged questions and mark them resolved or dismissed.</p>
      </div>
      <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php" class="active">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

    <div class="tabs" style="margin:1rem 0;">
      <a class="btn btn-sm <?= $status === 'open' ? 'btn-primary' : 'btn-ghost' ?>" href="reports.php?status=open">Open</a>
      <a class="btn btn-sm <?= $status === 'resolved' ? 'btn-primary' : 'btn-ghost' ?>" href="reports.php?status=resolved">Resolved</a>
      <a class="btn btn-sm <?= $status === 'dismissed' ? 'btn-primary' : 'btn-ghost' ?>" href="reports.php?status=dismissed">Dismissed</a>
    </div>

    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>Question</th><th>Reporter</th><th>Reason</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (!$reports): ?>
          <tr><td colspan="5" class="table-empty">No reports in this view.</td></tr>
        <?php else: foreach ($reports as $r): ?>
          <tr>
            <td>
              <strong><?= e($r['question_text']) ?></strong>
              <?php if ((int)$r['report_count'] > 1): ?><span class="pill"><?= (int)$r['report_count'] ?> reports</span><?php endif; ?>
              <?php if ($r['comment']): ?><div class="text-muted">“<?= e($r['comment']) ?>”</div><?php endif; ?>
            </td>
            <td><?= e($r['reporter']) ?></td>
            <td><?= e($r['reason']) ?></td>
            <td><?= e(date('M j, Y H:i', strtotime($r['created_at']))) ?></td>
            <td class="actions">
              <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="status" value="resolved">
                <button class="btn btn-sm btn-primary">Resolve</button>
              </form>
              <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="status" value="dismissed">
                <button class="btn btn-sm btn-ghost">Dismiss</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
