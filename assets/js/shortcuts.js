(function () {
    var modal = document.getElementById('shortcutsModal');
    if (!modal) return;
    var lastFocus = null;
    var trapHandler = null;

    function isTyping(el) {
        if (!el) return false;
        var tag = (el.tagName || '').toLowerCase();
        return tag === 'input' || tag === 'textarea' || tag === 'select' || el.isContentEditable;
    }

    function focusables() {
        return Array.prototype.slice.call(modal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'))
            .filter(function (el) { return !el.disabled && el.offsetParent !== null; });
    }

    function trap(e) {
        if (e.key !== 'Tab') return;
        var f = focusables();
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    function open() {
        lastFocus = document.activeElement;
        modal.classList.remove('hidden');
        var f = focusables();
        if (f.length) f[0].focus();
        trapHandler = trap;
        document.addEventListener('keydown', trapHandler);
    }

    function close() {
        modal.classList.add('hidden');
        if (trapHandler) { document.removeEventListener('keydown', trapHandler); trapHandler = null; }
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === '?' && !isTyping(e.target) && !e.ctrlKey && !e.metaKey && !e.altKey) {
            e.preventDefault();
            if (modal.classList.contains('hidden')) open(); else close();
        }
    });

    var btn = document.getElementById('shortcutsBtn');
    if (btn) btn.addEventListener('click', open);
    var closeBtn = modal.querySelector('[data-shortcuts-close]');
    if (closeBtn) closeBtn.addEventListener('click', close);
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();