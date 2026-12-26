(function () {
    var alertBox = document.getElementById('authAlert');

    function showAlert(message, type) {
        if (!alertBox) return;
        alertBox.textContent = message;
        alertBox.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hideAlert() {
        if (!alertBox) return;
        alertBox.className = 'alert hidden';
        alertBox.textContent = '';
    }

    var loginForm = document.getElementById('loginForm');
    if (loginForm) {
        Forms.bindClear(loginForm);
        loginForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            hideAlert();

            var identifier = document.getElementById('identifier');
            var password = document.getElementById('password');
            var btn = document.getElementById('loginBtn');

            var ok = true;
            ok = Forms.validate(identifier, [
                function (v) { if (!v.trim()) return 'Please enter your username or email.'; if (v.trim().length < 3) return 'Too short.'; return ''; }
            ]) && ok;
            ok = Forms.validate(password, [
                function (v) { if (!v) return 'Please enter your password.'; return ''; }
            ]) && ok;

            if (!ok) {
                var first = loginForm.querySelector('.is-invalid');
                if (first) first.focus();
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Logging in…';

            try {
                await QuizAPI.post('api/login.php', { identifier: identifier.value.trim(), password: password.value });
                showAlert('Signed in! Redirecting to your dashboard…', 'success');
                window.location.href = 'dashboard.php';
            } catch (err) {
                showAlert(err.message, 'error');
                btn.disabled = false;
                btn.textContent = 'Log In';
            }
        });
    }

    var registerForm = document.getElementById('registerForm');
    if (registerForm) {
        Forms.bindClear(registerForm);
        registerForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            hideAlert();

            var username = document.getElementById('username');
            var email = document.getElementById('email');
            var password = document.getElementById('password');
            var confirm = document.getElementById('confirm_password');
            var btn = document.getElementById('registerBtn');

            var ok = true;
            ok = Forms.validate(username, [
                function (v) { if (!v.trim()) return 'Please enter a username.';
                    if (v.trim().length < 3) return 'Username must be at least 3 characters.';
                    if (v.trim().length > 30) return 'Username must be 30 characters or fewer.';
                    if (!/^[A-Za-z0-9_]+$/.test(v.trim())) return 'Use letters, numbers, or _ only.';
                    return ''; }
            ]) && ok;
            ok = Forms.validate(email, [
                function (v) { if (!v.trim()) return 'Please enter an email address.';
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim())) return 'Enter a valid email address.';
                    return ''; }
            ]) && ok;
            ok = Forms.validate(password, [
                function (v) { if (!v) return 'Please enter a password.';
                    if (v.length < 6) return 'Password must be at least 6 characters.';
                    return ''; }
            ]) && ok;
            ok = Forms.validate(confirm, [
                function (v) { if (!v) return 'Please re-enter your password.';
                    if (v !== password.value) return 'Passwords do not match.';
                    return ''; }
            ]) && ok;

            if (!ok) {
                var first = registerForm.querySelector('.is-invalid');
                if (first) first.focus();
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Creating account…';

            try {
                await QuizAPI.post('api/register.php', {
                    username: username.value.trim(),
                    email: email.value.trim(),
                    password: password.value,
                    confirm_password: confirm.value,
                });
                showAlert('Account created! Taking you to your quizzes…', 'success');
                window.location.href = 'dashboard.php';
            } catch (err) {
                showAlert(err.message, 'error');
                btn.disabled = false;
                btn.textContent = 'Create Account';
            }
        });
    }
})();
