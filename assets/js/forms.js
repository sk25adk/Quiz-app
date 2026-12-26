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

    function markRequired() {
        document.querySelectorAll('input[required], select[required], textarea[required]').forEach(function (el) {
            if (el.dataset.requiredMark === '1') return;
            var label = null;
            if (el.id) {
                var labels = document.querySelectorAll('label[for="' + el.id + '"]');
                if (labels.length) label = labels[0];
            }
            if (!label && el.form) {
                var labels = el.form.querySelectorAll('label');
                for (var i = 0; i < labels.length; i++) {
                    if (labels[i].contains(el)) { label = labels[i]; break; }
                }
            }
            if (!label) return;
            var mark = document.createElement('span');
            mark.className = 'required-mark';
            mark.setAttribute('aria-hidden', 'true');
            mark.textContent = ' *';
            label.appendChild(mark);
            el.dataset.requiredMark = '1';
        });
    }

    window.Forms = { setError, clearError, validate, bindClear, markRequired };

    document.querySelectorAll('input[type="number"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'numeric'); });
    document.querySelectorAll('input[type="email"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'email'); });
    document.querySelectorAll('input[type="url"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'url'); });
    document.querySelectorAll('input[type="tel"]').forEach(function (el) { if (!el.getAttribute('inputmode')) el.setAttribute('inputmode', 'tel'); });
    markRequired();
})();
