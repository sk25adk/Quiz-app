/**
 * Shared API & utility helpers
 */
(function () {
    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    async function request(url, options) {
        var opts = Object.assign({ method: 'GET', headers: {} }, options || {});
        opts.headers = Object.assign({}, opts.headers, {
            'Accept': 'application/json',
        });

        if (opts.body && typeof opts.body === 'object') {
            opts.headers['Content-Type'] = 'application/json';
            opts.headers['X-CSRF-Token'] = getCsrfToken();
            opts.body = JSON.stringify(Object.assign({ csrf_token: getCsrfToken() }, opts.body));
        }

        var response = await fetch(url, opts);
        var data;
        try {
            data = await response.json();
        } catch (err) {
            throw new Error('Server returned an unexpected response.');
        }

        if (!response.ok || data.success === false) {
            throw new Error(data.error || 'Request failed. Please try again.');
        }

        return data;
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatTime(seconds) {
        var total = Math.max(0, parseInt(seconds, 10) || 0);
        var mins = Math.floor(total / 60);
        var secs = total % 60;
        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    function pctClass(pct) {
        var val = Number(pct) || 0;
        if (val >= 80) return 'pct-high';
        if (val >= 50) return 'pct-mid';
        return 'pct-low';
    }

    var TOAST_ICONS = {
        success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m4 12 5 5L20 6"/></svg>',
        error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>',
        info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>',
        warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>'
    };

    function showToast(message, type) {
        type = type || 'success';
        if (['success', 'error', 'info', 'warning'].indexOf(type) === -1) type = 'success';
        var container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container';
            container.setAttribute('role', 'status');
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }
        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        var icon = document.createElement('span');
        icon.className = 'toast-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = TOAST_ICONS[type] || TOAST_ICONS.info;
        var msg = document.createElement('span');
        msg.className = 'toast-message';
        msg.textContent = message;
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Dismiss notification');
        close.textContent = '\u00d7';
        close.addEventListener('click', function () { removeToast(toast); });
        toast.appendChild(icon);
        toast.appendChild(msg);
        toast.appendChild(close);
        container.appendChild(toast);
        while (container.children.length > 3) {
            var oldest = container.firstElementChild;
            if (oldest) {
                clearTimeout(oldest._timer);
                oldest.remove();
            }
        }
        requestAnimationFrame(function () { toast.classList.add('toast-show'); });

        function removeToast(el) {
            clearTimeout(el._timer);
            el.classList.remove('toast-show');
            el.classList.add('toast-hide');
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 250);
        }
        toast._timer = setTimeout(function () { removeToast(toast); }, 4000);
    }

    window.QuizAPI = {
        get: function (url) { return request(url, { method: 'GET' }); },
        post: function (url, body) { return request(url, { method: 'POST', body: body }); },
        escapeHtml: escapeHtml,
        formatTime: formatTime,
        pctClass: pctClass,
        toast: showToast,
    };
    window.showToast = showToast;
})();
