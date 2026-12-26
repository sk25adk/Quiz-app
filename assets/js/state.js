(function () {
    var ICONS = {
        empty: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 13h4l2 3h4l2-3h4"/><path d="M5.5 5.5h13l3 6.5v5a2 2 0 0 1-2 2H4.5a2 2 0 0 1-2-2v-5l3-6.5z"/></svg>',
        error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>',
        success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.2 2.4 2.4 4.6-4.8"/></svg>',
        search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
        trophy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4z"/><path d="M7 6H4v2a3 3 0 0 0 3 3M17 6h3v2a3 3 0 0 1-3 3"/></svg>',
        bookmark: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h12v18l-6-4-6 4V3z"/></svg>',
        award: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="9" r="5"/><path d="M8.5 14 7 21l5-2 5 2-1.5-7"/></svg>',
        home: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10.5z"/></svg>',
        refresh: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a9 9 0 1 1-2.6-6.3M21 3v6h-6"/></svg>',
        layers: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>',
        chart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>'
    };

    var DEFAULTS = {
        empty: { title: 'Nothing here yet', message: 'When you add or complete something, it will show up here.' },
        error: { title: 'Something went wrong', message: 'Please try again in a moment.' },
        loading: { title: 'Loading', message: 'Please wait a moment.' },
        success: { title: 'Done', message: 'Your changes were saved.' }
    };

    function actionElement(action) {
        var el = document.createElement(action.href ? 'a' : 'button');
        el.className = 'btn btn-' + (action.variant || 'primary');
        if (action.href) {
            el.href = action.href;
        } else {
            el.type = 'button';
        }
        if (action.onClick) el.addEventListener('click', action.onClick);
        if (action.id) el.id = action.id;
        if (action.disabled) el.disabled = true;
        el.textContent = action.label || action.title || 'Action';
        return el;
    }

    function state(options) {
        options = options || {};
        var kind = options.kind || 'empty';
        var defaults = DEFAULTS[kind] || DEFAULTS.empty;
        var title = options.title || defaults.title;
        var message = options.message || defaults.message;
        var actions = options.actions || (options.action ? [options.action] : []);
        var iconName = options.icon || kind;

        var el = document.createElement('div');
        el.className = 'state-card state-card--' + kind + (options.compact ? ' state-card--compact' : '');
        el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        el.setAttribute('aria-live', kind === 'error' ? 'assertive' : 'polite');
        if (kind === 'loading') el.setAttribute('aria-busy', 'true');

        var icon = document.createElement('div');
        icon.className = 'state-icon';
        icon.setAttribute('aria-hidden', 'true');
        if (kind === 'loading') {
            var spinner = document.createElement('span');
            spinner.className = 'state-spinner';
            icon.appendChild(spinner);
        } else {
            icon.innerHTML = ICONS[iconName] || ICONS.empty;
        }
        el.appendChild(icon);

        var heading = document.createElement('h3');
        heading.className = 'state-title';
        heading.textContent = title;
        el.appendChild(heading);

        if (message) {
            var text = document.createElement('p');
            text.className = 'state-text';
            text.textContent = message;
            el.appendChild(text);
        }

        if (actions.length) {
            var actionsWrap = document.createElement('div');
            actionsWrap.className = 'state-actions';
            actions.forEach(function (action) {
                actionsWrap.appendChild(actionElement(action));
            });
            el.appendChild(actionsWrap);
        }

        return el;
    }

    function setButtonLoading(button, loading, options) {
        if (!button) return;
        options = options || {};

        if (loading) {
            if (button.dataset.loading === 'true') return;
            button.dataset.loading = 'true';
            button.dataset.prevDisabled = button.disabled ? '1' : '0';
            button.dataset.prevAria = button.getAttribute('aria-label') || '';
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.setAttribute('aria-label', options.label || 'Loading…');
            button.classList.add('is-loading');

            var spinner = document.createElement('span');
            spinner.className = 'btn-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            button.appendChild(spinner);
        } else {
            if (button.dataset.loading !== 'true') return;
            button.classList.remove('is-loading');
            var existing = button.querySelector('.btn-spinner');
            if (existing) existing.remove();
            button.removeAttribute('aria-busy');
            button.disabled = button.dataset.prevDisabled === '1';
            if (button.dataset.prevAria) button.setAttribute('aria-label', button.dataset.prevAria);
            else button.removeAttribute('aria-label');
            button.dataset.loading = '';
            button.dataset.prevDisabled = '';
            button.dataset.prevAria = '';
        }
    }

    function render(container, options) {
        if (!container) return null;
        container.innerHTML = '';
        var el = state(options);
        container.appendChild(el);
        return el;
    }

    window.QuizUI = {
        state: state,
        render: render,
        setButtonLoading: setButtonLoading,
        icons: ICONS
    };
})();