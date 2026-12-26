(function () {
    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Returns a Promise<boolean>: true if confirmed, false if cancelled/closed.
    window.confirmAction = function (opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            var overlay = document.createElement('div');
            overlay.className = 'modal confirm-modal';
            overlay.innerHTML =
                '<div class="modal-card confirm-card" role="dialog" aria-modal="true" aria-labelledby="appConfirmTitle" aria-describedby="appConfirmMsg">' +
                    '<div class="confirm-head">' +
                        '<div class="confirm-icon" aria-hidden="true">' +
                            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>' +
                        '</div>' +
                        '<div>' +
                            '<h3 id="appConfirmTitle">' + esc(opts.title || 'Are you sure?') + '</h3>' +
                            '<p class="text-muted" id="appConfirmMsg">' + esc(opts.message || '') + '</p>' +
                        '</div>' +
                    '</div>' +
                    '<div class="modal-actions">' +
                        '<button type="button" class="btn btn-ghost" id="appConfirmCancel">' + esc(opts.cancelText || 'Cancel') + '</button>' +
                        '<button type="button" class="btn ' + (opts.danger === false ? 'btn-primary' : 'btn-danger') + '" id="appConfirmOk">' + esc(opts.confirmText || 'Confirm') + '</button>' +
                    '</div>' +
                '</div>';
            document.body.appendChild(overlay);

            var okBtn = overlay.querySelector('#appConfirmOk');
            var cancelBtn = overlay.querySelector('#appConfirmCancel');
            var settled = false;

            function close(result) {
                if (settled) return;
                settled = true;
                document.removeEventListener('keydown', onKey);
                overlay.removeEventListener('mousedown', onBackdrop);
                overlay.remove();
                resolve(result);
            }
            function onBackdrop(e) { if (e.target === overlay) close(false); }
            function onKey(e) { if (e.key === 'Escape') close(false); }

            overlay.addEventListener('mousedown', onBackdrop);
            document.addEventListener('keydown', onKey);
            cancelBtn.focus();
            okBtn.addEventListener('click', function () { close(true); });
            cancelBtn.addEventListener('click', function () { close(false); });
        });
    };
})();
