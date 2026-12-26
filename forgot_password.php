<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Forgot Password — QuizVerse';
$activePage = 'login';
$pageScripts = ['assets/js/forgot-password.js?v=2'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Forgot your password?</h1>
                <p>Enter your email and we'll send a reset link if an account exists.</p>
            </div>

            <div id="forgotAlert" class="alert hidden" role="alert"></div>

            <form id="forgotForm" class="auth-form" novalidate>
                <label for="forgotEmail">Email address</label>
                <input type="email" id="forgotEmail" class="input-control" placeholder="you@example.com" autocomplete="email" required aria-describedby="err-forgotEmail">
                <div class="field-error hidden" id="err-forgotEmail" role="alert"></div>
                <button type="submit" class="btn btn-primary btn-block" id="forgotBtn">Send reset link</button>
            </form>

            <p class="auth-footer"><a href="login.php">&larr; Back to login</a></p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>