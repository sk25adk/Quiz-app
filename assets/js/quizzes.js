(function () {
    function init() {
        var form = document.querySelector('.filter-bar');
        if (!form) return;

        var timer = null;
        var controls = form.querySelectorAll('input, select');

        function submitSoon() {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                form.submit();
            }, 350);
        }

        controls.forEach(function (control) {
            control.addEventListener('change', submitSoon);
            if (control.type === 'search') {
                control.addEventListener('input', submitSoon);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();