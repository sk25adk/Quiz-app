(function () {
    var filter = document.getElementById('leaderboardFilter');
    var diffFilter = document.getElementById('leaderboardDiff');
    var tbody = document.getElementById('leaderboardBody');
    if (!tbody) return;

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
        tbody.innerHTML = '<tr><td colspan="6" class="table-empty">Loading leaderboard…</td></tr>';

        var params = 'category=' + encodeURIComponent(category || 'all') +
            '&difficulty=' + encodeURIComponent(difficulty || 'all');

        var settled = false;
        var timer = setTimeout(function () {
            if (settled) return;
            settled = true;
            tbody.innerHTML = '<tr><td colspan="6" class="table-empty">Taking longer than expected. <button type="button" class="btn btn-ghost btn-sm" id="lbRetry">Retry</button></td></tr>';
            var retry = document.getElementById('lbRetry');
            if (retry) retry.addEventListener('click', function () { loadLeaderboard(category, difficulty); });
        }, LOAD_TIMEOUT);

        QuizAPI.get('api/leaderboard.php?' + params)
            .then(function (res) {
                if (settled) return;
                settled = true;
                clearTimeout(timer);
                var rows = res.entries || [];
                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="6" class="table-empty">No scores recorded yet for this filter. Be the first to play!</td></tr>';
                    return;
                }

                tbody.innerHTML = rows.map(function (entry) {
                    var rankCls = entry.rank <= 3 ? ' rank-' + entry.rank : '';
                    var pct = Math.round(entry.best_percentage);
                    return (
                        '<tr>' +
                            '<td><span class="rank-badge' + rankCls + '">' + entry.rank + '</span></td>' +
                            '<td><strong>' + QuizAPI.escapeHtml(entry.username) + '</strong></td>' +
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
                tbody.innerHTML = '<tr><td colspan="6" class="table-empty">' + QuizAPI.escapeHtml(err.message) + '</td></tr>';
            });
    }

    function reload() {
        loadLeaderboard(filter.value, diffFilter ? diffFilter.value : 'all');
    }

    filter.addEventListener('change', reload);
    if (diffFilter) diffFilter.addEventListener('change', reload);

    loadCategories();
    loadLeaderboard('all', 'all');
