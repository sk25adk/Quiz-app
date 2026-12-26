(function () {
    function classes(pw) {
        return {
            lower: /[a-z]/.test(pw),
            upper: /[A-Z]/.test(pw),
            digit: /[0-9]/.test(pw),
            symbol: /[^A-Za-z0-9]/.test(pw)
        };
    }

    function score(pw) {
        if (!pw) return 0;
        var c = classes(pw);
        var count = (c.lower ? 1 : 0) + (c.upper ? 1 : 0) + (c.digit ? 1 : 0) + (c.symbol ? 1 : 0);
        if (pw.length < 6) return 1;
        if (pw.length < 8) return count >= 2 ? 2 : 1;
        if (count >= 4 && pw.length >= 12) return 4;
        if (count >= 3) return 3;
        if (count >= 2) return 2;
        return 1;
    }

    function label(s) {
        return ['Too short', 'Weak', 'Fair', 'Strong', 'Very strong'][s] || '';
    }

    function color(s) {
        return ['#ef4444', '#f97316', '#eab308', '#22c55e', '#16a34a'][s] || '#64748b';
    }

    function update(input, meterId, textId, barId) {
        var meter = document.getElementById(meterId);
        if (!meter) return;
        var pw = input.value;
        var s = score(pw);
        var fill = document.getElementById(barId);
        var text = document.getElementById(textId);
        if (fill) {
            fill.style.width = (s * 20) + '%';
            fill.style.background = color(s);
        }
        if (text) {
            text.textContent = pw ? label(s) : 'Password strength';
            text.style.color = color(s);
        }
        meter.className = 'strength-meter strength-' + s;
    }

    function validate(pw) {
        if (!pw || pw.length < 8) return 'Password must be at least 8 characters.';
        if (score(pw) < 2) return 'Use a stronger password: 8+ characters with lowercase, uppercase, and numbers or symbols.';
        return '';
    }

    window.PasswordStrength = { score: score, label: label, color: color, update: update, validate: validate };
})();