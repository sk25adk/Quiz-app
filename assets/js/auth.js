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
        loginForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            hideAlert();

            var identifier = document.getElementById('identifier').value.trim();
            var password = document.getElementById('password').value;
            var btn = document.getElementById('loginBtn');

            if (!identifier || !password) {
                showAlert('Please enter both your username/email and password.', 'error');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Logging in…';

            try {
                await QuizAPI.post('api/login.php', { identifier: identifier, password: password });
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
        registerForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            hideAlert();

            var username = document.getElementById('username').value.trim();
            var email = document.getElementById('email').value.trim();
            var password = document.getElementById('password').value;
            var confirm = document.getElementById('confirm_password').value;
            var btn = document.getElementById('registerBtn');

            if (!username || !email || !password || !confirm) {
                showAlert('Please fill in all fields.', 'error');
                return;
            }
            if (password.length < 6) {
                showAlert('Password must be at least 6 characters long.', 'error');
                return;
            }
            if (password !== confirm) {
                showAlert('Passwords do not match.', 'error');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Creating account…';

            try {
                await QuizAPI.post('api/register.php', {
                    username: username,
                    email: email,
                    password: password,
                    confirm_password: confirm,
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
