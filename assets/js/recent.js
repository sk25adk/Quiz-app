(function () {
    var KEY = 'qv_recent_v1';
    var MAX = 12;

    function get() {
        try {
            var raw = localStorage.getItem(KEY);
            var arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (e) { return []; }
    }

    function save(arr) {
        try { localStorage.setItem(KEY, JSON.stringify(arr.slice(0, MAX))); } catch (e) {}
    }

    function pctClass(p) {
        var v = Number(p) || 0;
        if (v >= 80) return 'pct-high';
        if (v >= 50) return 'pct-mid';
        return 'pct-low';
    }

    function formatTime(s) {
        if (window.QuizAPI && typeof QuizAPI.formatTime === 'function') return QuizAPI.formatTime(s);
        s = Math.max(0, parseInt(s, 10) || 0);
        var m = Math.floor(s / 60), sec = s % 60;
        return String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
    }

    function when(iso) {
        try {
            var d = new Date(iso);
            if (isNaN(d.getTime())) return '';
            var diff = (Date.now() - d.getTime()) / 1000;
            if (diff < 60) return 'Just now';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            return d.toLocaleDateString();
        } catch (e) { return ''; }
    }

    function render() {
        var box = document.getElementById('recentPlayed');
        if (!box) return;
        var list = get();

        if (!list.length) {
            QuizUI.render(box, {
                kind: 'empty',
                title: 'No locally played quizzes yet',
                message: 'Finish a quiz or mode to see it here.',
                actions: [
                    { label: 'Browse categories', href: 'dashboard.php#categories' },
                    { label: 'Play a practice quiz', href: 'modes.php?mode=practice', variant: 'secondary' }
                ]
            });
            return;
        }

        box.innerHTML = '<ul class="recent-list">' + list.map(function (e) {
            return '<li class="recent-item">' +
                '<div class="recent-main">' +
                    '<span class="recent-title">' + (e.type === 'mode' ? 'Mode: ' : '') + (e.title || 'Quiz') + '</span>' +
                    '<span class="recent-meta">' + (e.meta || '') + ' &bull; ' + when(e.created_at) + '</span>' +
                '</div>' +
                '<div class="recent-score">' +
                    '<span class="recent-n">' + e.score + ' / ' + e.total + '</span>' +
                    '<span class="pct-pill ' + pctClass(e.percentage) + '">' + Math.round(e.percentage) + '%</span>' +
                '</div>' +
                '<div class="recent-time">' + formatTime(e.time) + '</div>' +
            '</li>';
        }).join('') + '</ul>' +
        '<button type="button" id="recentClear" class="btn btn-ghost btn-sm">Clear local history</button>';

        var clr = document.getElementById('recentClear');
        if (clr) clr.addEventListener('click', function () {
            if (window.confirm('Clear locally stored quiz history?')) clear();
        });
    }

    function clear() {
        try { localStorage.removeItem(KEY); } catch (e) {}
        render();
    }

    function add(entry) {
        if (!entry) return;
        var list = get();
        var total = Number(entry.total) || 0;
        var score = Number(entry.score) || 0;
        var pct = (typeof entry.percentage === 'number') ? entry.percentage
            : (total > 0 ? Math.round((score / total) * 100) : 0);
        list.unshift({
            type: entry.type || 'quiz',
            title: entry.title || 'Quiz',
            meta: entry.meta || '',
            score: score,
            total: total,
            percentage: pct,
            time: Number(entry.time) || 0,
            created_at: entry.created_at || new Date().toISOString()
        });
        save(list);
        render();
        return list[0];
    }

    window.Recent = { get: get, add: add, clear: clear, render: render };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', render);
    else render();
})();
