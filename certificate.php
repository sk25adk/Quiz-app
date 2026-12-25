<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
requireLoginPage();

$attemptId = isset($_GET['attempt']) ? (int)$_GET['attempt'] : 0;
$user = getCurrentUser();
$cert = null;
$errorMsg = '';

if ($attemptId <= 0) {
    $errorMsg = 'Missing or invalid certificate attempt ID.';
} else {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('
            SELECT
                a.id,
                a.user_id,
                a.score,
                a.total_questions,
                a.percentage,
                a.time_taken_seconds,
                a.created_at,
                u.username,
                c.name AS category_name,
                c.accent_color
            FROM quiz_attempts a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN categories c ON c.id = a.category_id
            WHERE a.id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $attemptId]);
        $row = $stmt->fetch();

        if (!$row) {
            $errorMsg = 'Quiz attempt not found.';
        } elseif ((int)$row['user_id'] !== $user['id'] && !isAdmin()) {
            $errorMsg = 'You do not have permission to view this certificate.';
        } elseif ((float)$row['percentage'] < 80) {
            $errorMsg = 'Certificates unlock when you score 80% or higher in a category quiz.';
        } else {
            $cert = $row;
        }
    } catch (PDOException $e) {
        $errorMsg = 'Could not load certificate details.';
    }
}

$pageTitle = 'Certificate of Achievement — QuizVerse';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width: 920px;">
        <?php if ($errorMsg !== ''): ?>
            <div class="quiz-card center-state">
                <h2>Certificate Unavailable</h2>
                <p><?= e($errorMsg) ?></p>
                <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
            </div>
        <?php else:
            $pct = round((float)$cert['percentage']);
            $issued = date('F j, Y', strtotime((string)$cert['created_at']));
            $certCode = 'QV-' . strtoupper(substr(md5($cert['id'] . '-' . $cert['username']), 0, 8));
            $shareText = sprintf(
                'I scored %d%% (%d/%d) on the %s quiz on QuizVerse! Certificate: %s',
                $pct,
                (int)$cert['score'],
                (int)$cert['total_questions'],
                $cert['category_name'],
                $certCode
            );
        ?>
            <div class="cert-actions no-print">
                <a href="dashboard.php" class="btn btn-ghost btn-sm">&larr; Dashboard</a>
                <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                    <button type="button" class="btn btn-secondary btn-sm" id="copyShareBtn">Copy Share Text</button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">Save PDF / Print</button>
                    <button type="button" class="btn btn-primary btn-sm" id="downloadPngBtn">Download PNG</button>
                </div>
            </div>

            <div class="cert-card" id="certCard"
                 data-username="<?= e($cert['username']) ?>"
                 data-category="<?= e($cert['category_name']) ?>"
                 data-score="<?= (int)$cert['score'] ?>"
                 data-total="<?= (int)$cert['total_questions'] ?>"
                 data-pct="<?= $pct ?>"
                 data-issued="<?= e($issued) ?>"
                 data-code="<?= e($certCode) ?>"
                 data-share="<?= e($shareText) ?>">
                <div class="cert-border-inner">
                    <div class="cert-brand">QUIZ<span>VERSE</span></div>
                    <p class="cert-kicker">Certificate of Achievement</p>
                    <p class="cert-sub">This certifies that</p>
                    <h1 class="cert-name"><?= e($cert['username']) ?></h1>
                    <p class="cert-sub">successfully passed the quiz in</p>
                    <h2 class="cert-cat"><?= e($cert['category_name']) ?></h2>

                    <div class="cert-stats">
                        <div>
                            <span>Score</span>
                            <strong><?= (int)$cert['score'] ?> / <?= (int)$cert['total_questions'] ?></strong>
                        </div>
                        <div>
                            <span>Accuracy</span>
                            <strong><?= $pct ?>%</strong>
                        </div>
                        <div>
                            <span>Issued</span>
                            <strong><?= e($issued) ?></strong>
                        </div>
                    </div>

                    <div class="cert-footer">
                        <span>Certificate ID: <code><?= e($certCode) ?></code></span>
                        <span>Verified by QuizVerse</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($cert): ?>
<script>
(function () {
    var card = document.getElementById('certCard');
    var downloadBtn = document.getElementById('downloadPngBtn');
    var copyBtn = document.getElementById('copyShareBtn');

    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var text = card.getAttribute('data-share');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    copyBtn.textContent = 'Copied!';
                    setTimeout(function () { copyBtn.textContent = 'Copy Share Text'; }, 1800);
                });
            }
        });
    }

    if (downloadBtn) {
        downloadBtn.addEventListener('click', function () {
            var username = card.getAttribute('data-username');
            var category = card.getAttribute('data-category');
            var score = card.getAttribute('data-score') + ' / ' + card.getAttribute('data-total');
            var pct = card.getAttribute('data-pct') + '%';
            var issued = card.getAttribute('data-issued');
            var code = card.getAttribute('data-code');

            var canvas = document.createElement('canvas');
            canvas.width = 1200;
            canvas.height = 760;
            var ctx = canvas.getContext('2d');

            // Background gradient
            var grad = ctx.createLinearGradient(0, 0, 1200, 760);
            grad.addColorStop(0, '#0b1020');
            grad.addColorStop(0.5, '#151e35');
            grad.addColorStop(1, '#0e172a');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, 1200, 760);

            // Outer & inner gold/indigo borders
            ctx.strokeStyle = '#6366f1';
            ctx.lineWidth = 6;
            ctx.strokeRect(28, 28, 1144, 704);
            ctx.strokeStyle = 'rgba(250, 204, 21, 0.55)';
            ctx.lineWidth = 2;
            ctx.strokeRect(48, 48, 1104, 664);

            ctx.textAlign = 'center';

            ctx.fillStyle = '#38bdf8';
            ctx.font = 'bold 28px Inter, Arial, sans-serif';
            ctx.fillText('QUIZVERSE', 600, 125);

            ctx.fillStyle = '#facc15';
            ctx.font = 'bold 20px Inter, Arial, sans-serif';
            ctx.fillText('CERTIFICATE OF ACHIEVEMENT', 600, 180);

            ctx.fillStyle = '#94a3b8';
            ctx.font = '22px Inter, Arial, sans-serif';
            ctx.fillText('This certifies that', 600, 250);

            ctx.fillStyle = '#f8fafc';
            ctx.font = 'bold 62px Inter, Arial, sans-serif';
            ctx.fillText(username, 600, 330);

            ctx.fillStyle = '#94a3b8';
            ctx.font = '22px Inter, Arial, sans-serif';
            ctx.fillText('successfully passed the quiz in', 600, 395);

            ctx.fillStyle = '#818cf8';
            ctx.font = 'bold 42px Inter, Arial, sans-serif';
            ctx.fillText(category, 600, 455);

            // Stats row
            var cols = [
                { label: 'SCORE', val: score, x: 320 },
                { label: 'ACCURACY', val: pct, x: 600 },
                { label: 'ISSUED', val: issued, x: 880 },
            ];
            cols.forEach(function (c) {
                ctx.fillStyle = '#94a3b8';
                ctx.font = 'bold 16px Inter, Arial, sans-serif';
                ctx.fillText(c.label, c.x, 540);
                ctx.fillStyle = '#f1f5f9';
                ctx.font = 'bold 28px Inter, Arial, sans-serif';
                ctx.fillText(c.val, c.x, 580);
            });

            ctx.fillStyle = '#64748b';
            ctx.font = '18px monospace';
            ctx.fillText('Certificate ID: ' + code + '   |   Verified by QuizVerse', 600, 668);

            var link = document.createElement('a');
            link.download = 'QuizVerse-' + category.replace(/[^a-zA-Z0-9]+/g, '-') + '-' + code + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        });
    }
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
