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
        var twoFactorSection = document.getElementById('twoFactorSection');
    var twoFactorCode = document.getElementById('twoFactorCode');
    var verify2faBtn = document.getElementById('verify2faBtn');
    var backToLoginBtn = document.getElementById('backToLoginBtn');

    function showTwoFactor() {
        if (loginForm) loginForm.classList.add('hidden');
        if (twoFactorSection) twoFactorSection.classList.remove('hidden');
        if (twoFactorCode) { twoFactorCode.value = ''; twoFactorCode.focus(); }
    }

    function showLogin() {
        if (twoFactorSection) twoFactorSection.classList.add('hidden');
        if (loginForm) loginForm.classList.remove('hidden');
        var pw = document.getElementById('password');
        if (pw) pw.value = '';
        var loginBtn = document.getElementById('loginBtn');
        if (loginBtn) { loginBtn.disabled = false; loginBtn.textContent = 'Log In'; }
    }

    if (verify2faBtn) {
        verify2faBtn.addEventListener('click', async function () {
            hideAlert();
            if (!twoFactorCode) return;
            var code = twoFactorCode.value.trim();
            if (!code) { showAlert('Enter the 6-digit code.', 'error'); return; }
            verify2faBtn.disabled = true;
            try {
                var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                var csrf = csrfMeta ? csrfMeta.content : '';
                var res = await fetch('api/two_factor_verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                    body: JSON.stringify({ code: code, csrf_token: csrf })
                });
                var data = await res.json();
                if (!data.success) throw new Error(data.error || 'Invalid code.');
                showAlert('Signed in! Redirecting…', 'success');
                window.location.href = data.redirect || 'dashboard.php';
            } catch (err) {
                showAlert(err.message, 'error');
                verify2faBtn.disabled = false;
            }
        });
    }

    if (backToLoginBtn) backToLoginBtn.addEventListener('click', showLogin);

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

            QuizUI.setButtonLoading(btn, true, { label: 'Logging in…' });

            try {
                var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                var csrf = csrfMeta ? csrfMeta.content : '';
                var res = await fetch('api/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                    body: JSON.stringify({ identifier: identifier.value.trim(), password: password.value, csrf_token: csrf })
                });
                var data = await res.json();
                if (data.two_factor_required) {
                    showTwoFactor();
                    QuizUI.setButtonLoading(btn, false);
                    return;
                }
                if (!data.success) throw new Error(data.error || 'Login failed.');
                showAlert('Signed in! Redirecting to your dashboard…', 'success');
                window.location.href = 'dashboard.php';
            } catch (err) {
                showAlert(err.message, 'error');
                QuizUI.setButtonLoading(btn, false);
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

            if (window.PasswordStrength && document.getElementById('passwordStrength')) {
                password.addEventListener('input', function () {
                    PasswordStrength.update(password, 'passwordStrength', 'strengthText', 'strengthFill');
                });
                PasswordStrength.update(password, 'passwordStrength', 'strengthText', 'strengthFill');
            }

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
                    if (window.PasswordStrength) return PasswordStrength.validate(v);
                    if (v.length < 8) return 'Password must be at least 8 characters.';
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

            QuizUI.setButtonLoading(btn, true, { label: 'Creating account…' });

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
                QuizUI.setButtonLoading(btn, false);
            }
        });
    }
})();
