(function () {
    async function getMap() {
        try {
            if (!window.QuizAPI) return {};
            var r = await window.QuizAPI.get('api/profile.php');
            var m = {};
            (r.bookmarks || []).forEach(function (b) { m[b.id] = true; });
            return m;
        } catch (e) { return {}; }
    }

    async function toggle(qid, btn, opts) {
        opts = opts || {};
        try {
            if (!window.QuizAPI) return false;
            var res = await window.QuizAPI.post('api/profile.php', { action: 'toggle_bookmark', question_id: qid });
            var now = !!(res && res.bookmarked);
            if (btn) {
                btn.setAttribute('data-bookmarked', now ? '1' : '0');
                btn.textContent = now ? 'Bookmarked' : 'Bookmark';
                btn.classList.toggle('is-bookmarked', now);
            }
            if (opts.onChange) opts.onChange(now);
            if (window.showToast) window.showToast(now ? 'Question bookmarked' : 'Bookmark removed', now ? 'success' : 'info');
            return now;
        } catch (e) {
            if (opts.onError) opts.onError(e);
            else if (window.showToast) window.showToast(e.message || 'Could not update bookmark', 'error');
            return null;
        }
    }

    window.Bookmarks = { getMap: getMap, toggle: toggle };
})();
