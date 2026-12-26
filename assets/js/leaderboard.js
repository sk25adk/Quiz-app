(function () {
    var filter = document.getElementById('leaderboardFilter');
    var diffFilter = document.getElementById('leaderboardDiff');
    var tbody = document.getElementById('leaderboardBody');
    var tableWrap = document.getElementById('leaderboardTableWrap');
    var stateEl = document.getElementById('leaderboardState');
    if (!tbody) return;

    function setLeaderboardBusy(value) {
        if (!tbody) return;
        var table = tbody.closest('table');
        if (table) table.setAttribute('aria-busy', value ? 'true' : 'false');
    }

    function showSkeleton() {
        if (stateEl) stateEl.classList.add('hidden');
        if (tableWrap) tableWrap.classList.remove('hidden');
        tbody.innerHTML = Array.from({ length: 5 }).map(function () {
            return '<tr aria-hidden="true"><td colspan="6"><span class="skeleton skeleton-line" style="width:80%;height:1rem"></span></td></tr>';
        }).join('');
        setLeaderboardBusy(true);
    }

    function showState(kind, title, message, actions) {
        if (tableWrap) tableWrap.classList.add('hidden');
        setLeaderboardBusy(false);
        if (stateEl) QuizUI.render(stateEl, { kind: kind, title: title, message: message, actions: actions });
    }

    function showTable() {
        if (tableWrap) tableWrap.classList.remove('hidden');
        if (stateEl) stateEl.classList.add('hidden');
        setLeaderboardBusy(false);
    }

    function loadCategories() {
        QuizAPI.get('api/categories.php')
            .then(function (res) {
                (res.categories || []).forEach(function (cat) {
                    var opt = document.createElement('option');
                    opt.value = cat.slug;
                    opt.textContent = cat.name;
                    filter.appendChild(opt);
                });
            })
            .catch(function () {
                // Keep default "All Categories" option
            });
    }

    var LOAD_TIMEOUT = 12000;

    function loadLeaderboard(category, difficulty) {
        showSkeleton();

        var params = 'category=' + encodeURIComponent(category || 'all') +
            '&difficulty=' + encodeURIComponent(difficulty || 'all');

        var settled = false;
        var timer = setTimeout(function () {
            if (settled) return;
            settled = true;
            showState('error', 'The leaderboard is taking too long', 'The request did not finish in time. Try again in a moment.', [
                { label: 'Try again', onClick: function () { loadLeaderboard(category, difficulty); } }
            ]);
        }, LOAD_TIMEOUT);

        QuizAPI.get('api/leaderboard.php?' + params)
            .then(function (res) {
                if (settled) return;
                settled = true;
                clearTimeout(timer);
                var rows = res.entries || [];
                if (!rows.length) {
                    var filtered = (category && category !== 'all') || (difficulty && difficulty !== 'all');
                    showState(
                        'empty',
                        filtered ? 'No scores for this filter' : 'No scores yet',
                        filtered ? 'Try a different category or difficulty, or clear your filters.' : 'Be the first player to set a score on this leaderboard.',
                        filtered
                            ? [{ label: 'Clear filters', onClick: function () {
                                filter.value = 'all';
                                if (diffFilter) diffFilter.value = 'all';
                                reload();
                            } }]
                            : [{ label: 'Play a quiz', href: 'modes.php?mode=practice' }]
                    );
                    return;
                }

                showTable();

                tbody.innerHTML = rows.map(function (entry) {
                    var rankCls = entry.rank <= 3 ? ' rank-' + entry.rank : '';
                    var pct = Math.round(entry.best_percentage);
                    return (
                        '<tr>' +
                            '<td><span class="rank-badge' + rankCls + '">' + entry.rank + '</span></td>' +
                            '<td><strong>' + (entry.user_id ? '<a href="public-profile.php?user=' + encodeURIComponent(entry.user_id) + '">' + QuizAPI.escapeHtml(entry.username) + '</a>' : QuizAPI.escapeHtml(entry.username)) + '</strong></td>' +
                            '<td>' + QuizAPI.escapeHtml(entry.category_name) + '</td>' +
                            '<td><span class="pct-pill ' + QuizAPI.pctClass(pct) + '">' + pct + '%</span></td>' +
                            '<td>' + entry.attempts + '</td>' +
                            '<td>' + QuizAPI.formatTime(entry.fastest_time) + '</td>' +
                        '</tr>'
                    );
                }).join('');
            })
            .catch(function (err) {
                if (settled) return;
                settled = true;
                clearTimeout(timer);
                showState('error', 'Could not load leaderboard', err && err.message ? err.message : 'Check your connection and try again.', [
                    { label: 'Try again', onClick: function () { loadLeaderboard(category, difficulty); } }
                ]);
            });
    }

    function reload() {
        loadLeaderboard(filter.value, diffFilter ? diffFilter.value : 'all');
    }

    filter.addEventListener('change', reload);
    if (diffFilter) diffFilter.addEventListener('change', reload);

    loadCategories();
    loadLeaderboard('all', 'all');
})();
