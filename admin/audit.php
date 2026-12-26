<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage();
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Audit Log — QuizVerse Admin';
$activePage = 'admin';
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$action = trim((string)($_GET['action'] ?? ''));
$result = trim((string)($_GET['result'] ?? ''));
$entityType = trim((string)($_GET['entity_type'] ?? ''));
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];
if ($action !== '') { $where[] = 'a.action = :action'; $params[':action'] = $action; }
if ($result === 'success' || $result === 'failure') { $where[] = 'a.result = :result'; $params[':result'] = $result; }
if ($entityType !== '') { $where[] = 'a.entity_type = :entity'; $params[':entity'] = $entityType; }
$whereSql = implode(' AND ', $where);

try {
    $pdo = getDB();
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_audit_log a WHERE {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));

    $stmt = $pdo->prepare("
        SELECT a.*, u.username AS admin_username
        FROM admin_audit_log a
        LEFT JOIN users u ON u.id = a.admin_id
        WHERE {$whereSql}
        ORDER BY a.id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ");
    foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
    $stmt->execute();
    $rows = $stmt->fetchAll();
} catch (PDOException $e) {
    $total = 0;
    $totalPages = 1;
    $rows = [];
}

function auditDetail($raw) {
    if (!$raw) return '';
    $decoded = json_decode((string)$raw, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $pretty !== false ? $pretty : (string)$raw;
    }
    return (string)$raw;
}

$query = array_filter([
    'action'     => $action,
    'result'     => $result,
    'entity_type'=> $entityType,
    'page'       => $page > 1 ? $page : null,
], function ($v) { return $v !== null && $v !== ''; });
$queryString = http_build_query($query);
?>
<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>Audit Log</h1>
                <p>Every admin action, result, and source IP hash — for accountability and troubleshooting.</p>
            </div>
            <div class="admin-actions">
                <a href="exports.php" class="btn btn-secondary btn-sm">CSV Exports</a>
                <a href="index.php" class="btn btn-ghost btn-sm">Back to Dashboard</a>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php" class="active">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <form class="settings-grid" method="get" action="audit.php">
            <div class="quiz-card settings-card">
                <div class="form-row-3">
                    <div class="form-group">
                        <label for="fAction">Action</label>
                        <input type="text" id="fAction" class="select-control" value="<?= htmlspecialchars($action, ENT_QUOTES) ?>" placeholder="e.g. question.delete">
                    </div>
                    <div class="form-group">
                        <label for="fResult">Result</label>
                        <select id="fResult" class="select-control">
                            <option value="">Any</option>
                            <option value="success" <?= $result === 'success' ? 'selected' : '' ?>>Success</option>
                            <option value="failure" <?= $result === 'failure' ? 'selected' : '' ?>>Failure</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fEntity">Entity Type</label>
                        <input type="text" id="fEntity" class="select-control" value="<?= htmlspecialchars($entityType, ENT_QUOTES) ?>" placeholder="e.g. question">
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="audit.php" class="btn btn-ghost">Reset</a>
                </div>
            </div>
        </form>

        <div class="table-card" style="margin-top: 1rem;">
            <table class="data-table audit-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Result</th>
                        <th>Details</th>
                        <th>IP Hash / Request</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="table-empty">No audit entries match this view.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime((string)$r['created_at'])), ENT_QUOTES) ?></td>
                        <td><?= htmlspecialchars((string)($r['admin_username'] ?? ('#' . (int)$r['admin_id'])), ENT_QUOTES) ?></td>
                        <td><code><?= htmlspecialchars((string)$r['action'], ENT_QUOTES) ?></code></td>
                        <td>
                            <?= htmlspecialchars((string)$r['entity_type'], ENT_QUOTES) ?>
                            <?php if (!empty($r['entity_id'])): ?>
                                <br><span class="table-sub">#<?= htmlspecialchars((string)$r['entity_id'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($r['entity_label'])): ?>
                                <br><span class="table-sub"><?= htmlspecialchars((string)$r['entity_label'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="ans-badge <?= $r['result'] === 'success' ? 'text-good' : 'text-bad' ?>"><?= htmlspecialchars(ucfirst((string)$r['result']), ENT_QUOTES) ?></span></td>
                        <td>
                            <details>
                                <summary class="table-sub">View</summary>
                                <pre class="audit-details"><?= htmlspecialchars(auditDetail($r['details']), ENT_QUOTES) ?></pre>
                            </details>
                        </td>
                        <td>
                            <span class="table-sub"><?= htmlspecialchars(substr((string)$r['ip_hash'], 0, 12), ENT_QUOTES) ?>…</span>
                            <?php if (!empty($r['request_id'])): ?>
                                <br><span class="table-sub"><?= htmlspecialchars((string)$r['request_id'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination" id="auditPagination">
            <?php if ($page > 1): ?>
                <a class="btn btn-ghost btn-sm" href="audit.php?<?= htmlspecialchars($queryString, ENT_QUOTES) ?>&page=<?= $page - 1 ?>">Prev</a>
            <?php endif; ?>
            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> · <?= $total ?> entries</span>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-ghost btn-sm" href="audit.php?<?= htmlspecialchars($queryString, ENT_QUOTES) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>