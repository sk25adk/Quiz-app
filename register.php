<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/settings.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$registrationOpen = getAppSetting('registration_open', true);
$pageTitle = 'Create Account — QuizVerse';
$activePage = 'register';
$pageScripts = ['assets/js/password-strength.js?v=1', 'assets/js/auth.js?v=3'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Create your account</h1>
                <p>Start playing HTML, CSS, JavaScript, PHP &amp; MySQL quizzes.</p>
            </div>

            <?php if (!$registrationOpen): ?>
                <div class="alert alert-error" role="alert">
                    New account registration is currently closed. Please check back later or log in with an existing account.
                </div>
                <a href="login.php" class="btn btn-primary btn-block">Go to Log In</a>
            <?php else: ?>
            <div id="authAlert" class="alert hidden" role="alert"></div>

            <form id="registerForm" class="auth-form" novalidate>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="3-30 letters, numbers, or _" required autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="err-username">
                    <div class="field-error hidden" id="err-username" role="alert"></div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" aria-describedby="err-email">
                    <div class="field-error hidden" id="err-email" role="alert"></div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="At least 8 characters" required autocomplete="new-password" aria-describedby="err-password">
                    <div class="strength-meter" id="passwordStrength">
                        <div class="strength-bar"><span id="strengthFill"></span></div>
                        <span class="strength-text" id="strengthText">Password strength</span>
                    </div>
                    <div class="field-error hidden" id="err-password" role="alert"></div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required autocomplete="new-password" aria-describedby="err-confirm_password">
                    <div class="field-error hidden" id="err-confirm_password" role="alert"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="registerBtn">Create Account</button>
            </form>
            <?php endif; ?>

            <p class="auth-footer">
                Already have an account? <a href="login.php">Log in</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
