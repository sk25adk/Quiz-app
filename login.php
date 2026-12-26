<?php
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Log In — QuizVerse';
$activePage = 'login';
$pageScripts = ['assets/js/auth.js'];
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

            <p class="auth-footer">
                Don't have an account yet? <a href="register.php">Create one free</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
