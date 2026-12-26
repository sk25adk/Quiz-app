<?php
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Log In — QuizVerse';
$activePage = 'login';
$pageScripts = ['assets/js/auth.js?v=3'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Welcome back</h1>
                <p>Log in to track your scores and play all quiz categories.</p>
            </div>

            <div id="authAlert" class="alert hidden" role="alert"></div>

            <form id="loginForm" class="auth-form" novalidate>
                <div class="form-group">
                    <label for="identifier">Username or Email</label>
                    <input type="text" id="identifier" name="identifier" placeholder="e.g. alex or alex@example.com" required autocomplete="username" enterkeyhint="go" aria-describedby="err-identifier">
                    <div class="field-error hidden" id="err-identifier" role="alert"></div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password" enterkeyhint="done" aria-describedby="err-password">
                    <div class="field-error hidden" id="err-password" role="alert"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="loginBtn">Log In</button>
            </form>

            <div id="twoFactorSection" class="hidden" style="margin-top:1rem;">
                <label for="twoFactorCode">Authenticator code</label>
                <input type="text" id="twoFactorCode" class="input-control" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="123456">
                <button type="button" class="btn btn-primary btn-block" id="verify2faBtn" style="margin-top:0.6rem;">Verify code</button>
                <button type="button" class="btn btn-ghost btn-block" id="backToLoginBtn" style="margin-top:0.4rem;">Back</button>
            </div>

            <p class="auth-footer">
                <span style="display:block;margin-bottom:0.4rem;"><a href="forgot_password.php">Forgot your password?</a></span>
                Don't have an account yet? <a href="register.php">Create one free</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
