(function () {
    var form = document.getElementById('resetForm');
    var alertBox = document.getElementById('resetAlert');
    var btn = document.getElementById('resetBtn');
    var password = document.getElementById('newPassword');
    var confirm = document.getElementById('confirmPassword');
    var token = document.getElementById('resetToken');
    if (!form) return;

    function show(message, type) {
        alertBox.textContent = message;
        alertBox.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hide() {
        alertBox.className = 'alert hidden';
        alertBox.textContent = '';
    }

    if (window.PasswordStrength) {
        password.addEventListener('input', function () {
            PasswordStrength.update(password, 'newPasswordStrength', 'newPasswordText', 'newPasswordFill');
        });
        PasswordStrength.update(password, 'newPasswordStrength', 'newPasswordText', 'newPasswordFill');
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        hide();

        var pw = password.value;
        var cp = confirm.value;
        var firstInvalid = null;

        if (!pw) {
            firstInvalid = document.getElementById('err-newPassword');
            show('Please enter a new password.', 'error');
            if (firstInvalid) { firstInvalid.textContent = 'Please enter a new password.'; firstInvalid.classList.remove('hidden'); }
            password.focus();
            return;
        }
        var pwError = window.PasswordStrength ? PasswordStrength.validate(pw) : (pw.length < 8 ? 'Password must be at least 8 characters.' : '');
        if (pwError) {
            var err = document.getElementById('err-newPassword');
            if (err) { err.textContent = pwError; err.classList.remove('hidden'); }
            show(pwError, 'error');
            password.focus();
            return;
        }
        if (!cp) {
            show('Please confirm your new password.', 'error');
            document.getElementById('err-confirmPassword').classList.remove('hidden');
            confirm.focus();
            return;
        }
        if (pw !== cp) {
            show('Passwords do not match.', 'error');
            var err2 = document.getElementById('err-confirmPassword');
            err2.textContent = 'Passwords do not match.';
            err2.classList.remove('hidden');
            confirm.focus();
            return;
        }

        QuizUI.setButtonLoading(btn, true, { label: 'Updating…' });

        try {
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrf = csrfMeta ? csrfMeta.content : '';
            var res = await fetch('api/reset_password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({
                    token: token.value,
                    password: pw,
                    confirm_password: cp,
                    csrf_token: csrf
                })
            });
            var data = await res.json();
            if (!data.success) throw new Error(data.error || 'Could not reset your password.');

            show(data.message || 'Your password has been reset.', 'success');
            form.reset();
            setTimeout(function () { window.location.href = 'login.php'; }, 1800);
        } catch (err) {
            show(err.message || 'Could not reset your password.', 'error');
            QuizUI.setButtonLoading(btn, false);
        }
    });
})();