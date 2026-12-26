(function () {
    var form = document.getElementById('forgotForm');
    var alertBox = document.getElementById('forgotAlert');
    var btn = document.getElementById('forgotBtn');
    var email = document.getElementById('forgotEmail');
    if (!form) return;

    function show(message, type) {
        alertBox.textContent = message;
        alertBox.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hide() {
        alertBox.className = 'alert hidden';
        alertBox.textContent = '';
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        hide();
        var value = email.value.trim();
        if (!value) {
            show('Please enter your email address.', 'error');
            email.focus();
            return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            show('Please enter a valid email address.', 'error');
            email.focus();
            return;
        }

        QuizUI.setButtonLoading(btn, true, { label: 'Sending…' });

        try {
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrf = csrfMeta ? csrfMeta.content : '';
            var res = await fetch('api/forgot_password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ email: value, csrf_token: csrf })
            });
            var data = await res.json();
            if (!data.success) throw new Error(data.error || 'Could not send the reset link.');
            show(data.message || 'If an account with that email exists, reset instructions have been sent.', 'success');
            form.reset();
        } catch (err) {
            show(err.message || 'Could not send the reset link.', 'error');
        } finally {
            QuizUI.setButtonLoading(btn, false);
        }
    });
})();