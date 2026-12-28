<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/certificates.php';

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
$isValidCode = preg_match('/^QV-[A-F0-9]{12}$/', $code) === 1;
$cert = null;
$errorMsg = '';

try {
    if (!$isValidCode) {
        $errorMsg = 'Invalid certificate code.';
    } else {
        $cert = certificateRowByCode(getDB(), $code);
        if (!$cert) {
            $errorMsg = 'Certificate not found. Please check the code and try again.';
        } elseif ((int)$cert['is_revoked'] === 1) {
            $errorMsg = 'This certificate has been revoked.';
        }
    }
} catch (PDOException $e) {
    $errorMsg = 'Could not verify this certificate right now.';
}

$pageTitle = 'Verify Certificate — QuizVerse';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container verify-shell">
        <?php if ($errorMsg !== '' || !$cert): ?>
            <div class="verify-card verify-error">
                <div class="verify-icon">!</div>
                <h1>Certificate Unavailable</h1>
                <p><?= e($errorMsg !== '' ? $errorMsg : 'Certificate could not be verified.') ?></p>
                <a href="index.php" class="btn btn-primary">Back to QuizVerse</a>
            </div>
        <?php else:
            $issued = date('F j, Y, H:i', strtotime((string)$cert['issued_at']));
            $currentUser = getCurrentUser();
            $isOwner = $currentUser && (int)$cert['user_id'] === (int)$currentUser['id'];
            $canOpen = $isOwner || isAdmin();
        ?>
            <div class="verify-card">
                <div class="verify-icon verify-icon--success">&#10003;</div>
                <h1>Certificate Verified</h1>
                <p class="verify-sub">This certificate is valid and was issued by QuizVerse.</p>

                <div class="verify-grid">
                    <div>
                        <span>Recipient</span>
                        <strong><?= e($cert['username']) ?></strong>
                    </div>
                    <div>
                        <span>Quiz</span>
                        <strong><?= e($cert['category_name']) ?></strong>
                    </div>
                    <div>
                        <span>Score</span>
                        <strong><?= (int)$cert['score'] ?> / <?= (int)$cert['total_questions'] ?> (<?= (int)round((float)$cert['percentage']) ?>%)</strong>
                    </div>
                    <div>
                        <span>Issued</span>
                        <strong><?= e($issued) ?></strong>
                    </div>
                </div>

                <div class="verify-code">
                    Certificate ID: <code><?= e($cert['certificate_code']) ?></code>
                </div>

                <?php if ($canOpen): ?>
                    <div class="verify-actions">
                        <a class="btn btn-primary btn-sm" href="certificate.php?code=<?= e(rawurlencode((string)$cert['certificate_code'])) ?>">Open Certificate</a>
                    </div>
                <?php endif; ?>

                <div class="verify-actions">
                    <a class="btn btn-ghost btn-sm" href="index.php">Back to QuizVerse</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>