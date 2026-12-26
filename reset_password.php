<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$token = isset($_GET['token']) ? (string)$_GET['token'] : '';
$valid = (bool)preg_match('/^[a-f0-9]{64}$/', $token);

$pageTitle = 'Reset Password — QuizVerse';
$activePage = 'login';
$pageScripts = ['assets/js/password-strength.js?v=1', 'assets/js/reset-password.js?v=2'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container auth-container">
        <?php if (!$valid): ?>
            <div class="state-card state-card--error">
                <div class="state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                </div>
                <h1 class="state-title">Invalid reset link</h1>
                <p class="state-text">This link is invalid or has expired. Please request a new password reset link.</p>
                <div class="state-actions">
                    <a href="forgot_password.php" class="btn btn-primary">Request a new link</a>
                </div>
            </div>
        <?php else: ?>
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Reset your password</h1>
                    <p>Choose a strong password for your account.</p>
                </div>

                <div id="resetAlert" class="alert hidden" role="alert"></div>

                <form id="resetForm" class="auth-form" novalidate>
                    <input type="hidden" id="resetToken" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">

                    <label for="newPassword">New password</label>
                    <input type="password" id="newPassword" class="input-control" minlength="8" autocomplete="new-password" required aria-describedby="err-newPassword">
                    <div class="strength-meter" id="newPasswordStrength">
                        <div class="strength-bar"><span id="newPasswordFill"></span></div>
                        <span class="strength-text" id="newPasswordText">Password strength</span>
                    </div>
                    <div class="field-error hidden" id="err-newPassword" role="alert"></div>

                    <label for="confirmPassword">Confirm new password</label>
                    <input type="password" id="confirmPassword" class="input-control" minlength="8" autocomplete="new-password" required aria-describedby="err-confirmPassword">
                    <div class="field-error hidden" id="err-confirmPassword" role="alert"></div>

                    <button type="submit" class="btn btn-primary btn-block" id="resetBtn">Update password</button>
                </form>

                <p class="auth-footer"><a href="forgot_password.php">Use a different link</a></p>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>