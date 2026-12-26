(function () {
    function errEl(input) {
        var id = input.id || input.name;
        return id ? document.getElementById('err-' + id) : null;
    }

    function setError(input, message) {
        if (!input) return;
        var el = errEl(input);
        if (el) {
            el.textContent = message || '';
            el.classList.toggle('hidden', !message);
        }
        input.classList.toggle('is-invalid', !!message);
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    }

    function clearError(input) { setError(input, ''); }

    function validate(input, validators) {
        if (!input) return true;
        var value = input.value == null ? '' : input.value;
        for (var i = 0; i < validators.length; i++) {
            var msg = validators[i](value, input);
            if (msg) { setError(input, msg); return false; }
        }
        clearError(input);
        return true;
    }

    function bindClear(form) {
        if (!form) return;
        var fields = form.querySelectorAll('.input-control, .select-control, input, select, textarea');
        Array.prototype.forEach.call(fields, function (el) {
            el.addEventListener('input', function () { if (el.classList.contains('is-invalid')) clearError(el); });
            el.addEventListener('change', function () { if (el.classList.contains('is-invalid')) clearError(el); });
        });
    }

    window.Forms = { setError, clearError, validate, bindClear };

    document.querySelectorAll('input[type="number"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'numeric'); });
    document.querySelectorAll('input[type="email"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'email'); });
    document.querySelectorAll('input[type="url"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'url'); });
    document.querySelectorAll('input[type="tel"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'tel'); });
})();
