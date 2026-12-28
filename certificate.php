<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/certificates.php';
requireLoginPage();

$attemptId = isset($_GET['attempt']) ? (int)$_GET['attempt'] : 0;
$code = isset($_GET['code']) ? trim((string)$_GET['code']) : '';
$user = getCurrentUser();
$cert = null;
$errorMsg = '';

try {
    $pdo = getDB();

    if ($attemptId > 0) {
        $stmt = $pdo->prepare('
            SELECT id, user_id, percentage
            FROM quiz_attempts
            WHERE id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $attemptId]);
        $attempt = $stmt->fetch();

        if (!$attempt) {
            $errorMsg = 'Quiz attempt not found.';
        } elseif ((int)$attempt['user_id'] !== $user['id'] && !isAdmin()) {
            $errorMsg = 'You do not have permission to view this certificate.';
        } elseif ((float)$attempt['percentage'] < 80) {
            $errorMsg = 'Certificates unlock when you score 80% or higher in a category quiz.';
        } else {
            $cert = ensureCertificateForAttempt($pdo, $attemptId);
            if (!$cert) {
                $errorMsg = 'Could not create your certificate. Please try again.';
            }
        }
    } elseif ($code !== '') {
        $cert = certificateRowByCode($pdo, $code);
        if (!$cert) {
            $errorMsg = 'Certificate not found. Check the code and try again.';
        } elseif ((int)$cert['user_id'] !== $user['id'] && !isAdmin()) {
            $errorMsg = 'You do not have permission to view this certificate.';
        }
    } else {
        $errorMsg = 'Missing or invalid certificate code or attempt ID.';
    }

    if ($cert && (int)$cert['is_revoked'] === 1) {
        $cert = null;
        $errorMsg = 'This certificate has been revoked.';
    }
} catch (PDOException $e) {
    $errorMsg = 'Could not load certificate details.';
}

$pageTitle = 'Certificate of Achievement — QuizVerse';
$activePage = 'dashboard';
$pageScripts = [];
require_once __DIR__ . '/includes/header.php';

if ($errorMsg !== '' || !$cert):
?>
    <section class="section">
        <div class="container" style="max-width: 920px;">
            <div class="quiz-card center-state">
                <h2>Certificate Unavailable</h2>
                <p><?= e($errorMsg !== '' ? $errorMsg : 'Certificate could not be loaded.') ?></p>
                <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </section>
<?php
else:
    $pct = round((float)$cert['percentage']);
    $issued = date('F j, Y', strtotime((string)$cert['issued_at']));
    $shareUrl = certificateVerifyUrl((string)$cert['certificate_code']);
    $shareText = sprintf(
        'I scored %d%% (%d/%d) on the %s quiz on QuizVerse! Certificate %s — verify it here: %s',
        $pct,
        (int)$cert['score'],
        (int)$cert['total_questions'],
        $cert['category_name'],
        $cert['certificate_code'],
        $shareUrl
    );
?>
    <section class="section">
        <div class="container" style="max-width: 1000px;">
            <div class="cert-actions no-print">
                <a href="dashboard.php" class="btn btn-ghost btn-sm">&larr; Dashboard</a>
                <div class="cert-actions-right">
                    <button type="button" class="btn btn-secondary btn-sm" id="copyShareBtn">Copy Share Link</button>
                    <a class="btn btn-secondary btn-sm" href="verify.php?code=<?= e(rawurlencode((string)$cert['certificate_code'])) ?>" target="_blank" rel="noopener">Open Verification Page</a>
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
                 data-code="<?= e($cert['certificate_code']) ?>"
                 data-share-url="<?= e($shareUrl) ?>"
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

                    <div class="cert-verify">
                        <div class="cert-qr" id="certQr" role="img" aria-label="QR code for certificate verification"></div>
                        <div class="cert-verify-copy">
                            <span class="cert-verify-label">Verify instantly</span>
                            <p>Scan the QR code or open the public verification page to confirm this certificate.</p>
                            <code class="cert-code"><?= e($cert['certificate_code']) ?></code>
                            <a href="<?= e($shareUrl) ?>" target="_blank" rel="noopener">Open verification page</a>
                        </div>
                    </div>

                    <div class="cert-footer">
                        <span>Certificate ID: <code><?= e($cert['certificate_code']) ?></code></span>
                        <span>Verified by QuizVerse</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($cert): ?>
<script src="assets/js/qrcode.js?v=1"></script>
<script>
(function () {
    var card = document.getElementById('certCard');
    var qrUrl = card.getAttribute('data-share-url') || '';
    var copyBtn = document.getElementById('copyShareBtn');
    var downloadBtn = document.getElementById('downloadPngBtn');

    try {
        var qr = qrcode(0, 'M');
        qr.addData(qrUrl);
        qr.make();
        document.getElementById('certQr').innerHTML = qr.createSvgTag(4, 0, 'Certificate verification QR code');
    } catch (e) {
        document.getElementById('certQr').textContent = 'QR unavailable';
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(qrUrl).then(function () {
                    copyBtn.textContent = 'Copied!';
                    setTimeout(function () { copyBtn.textContent = 'Copy Share Link'; }, 1800);
                }).catch(function () {
                    window.prompt('Copy this verification link:', qrUrl);
                });
            } else {
                window.prompt('Copy this verification link:', qrUrl);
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

            var grad = ctx.createLinearGradient(0, 0, 1200, 760);
            grad.addColorStop(0, '#0b1020');
            grad.addColorStop(0.5, '#151e35');
            grad.addColorStop(1, '#0e172a');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, 1200, 760);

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

            var qr = qrcode(0, 'M');
            qr.addData(qrUrl);
            qr.make();
            var qrSize = 160;
            var qrX = 1200 - 48 - qrSize;
            var qrY = 560;
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(qrX - 14, qrY - 14, qrSize + 28, qrSize + 28);
            var cell = qrSize / qr.getModuleCount();
            ctx.fillStyle = '#0b1020';
            for (var row = 0; row < qr.getModuleCount(); row++) {
                for (var col = 0; col < qr.getModuleCount(); col++) {
                    if (qr.isDark(row, col)) {
                        ctx.fillRect(qrX + col * cell, qrY + row * cell, cell + 0.4, cell + 0.4);
                    }
                }
            }
            ctx.fillStyle = '#64748b';
            ctx.font = '16px monospace';
            ctx.fillText('Scan to verify', qrX + qrSize / 2, qrY + qrSize + 34);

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