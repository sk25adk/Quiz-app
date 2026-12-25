(function () {
    var filter = document.getElementById('leaderboardFilter');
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

    function loadLeaderboard(slug) {
        tbody.innerHTML = '<tr><td colspan="6" class="table-empty">Loading leaderboard…</td></tr>';

        QuizAPI.get('api/leaderboard.php?category=' + encodeURIComponent(slug || 'all'))
            .then(function (res) {
                var rows = res.entries || [];
                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="6" class="table-empty">No scores recorded yet. Be the first to play!</td></tr>';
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
                tbody.innerHTML = '<tr><td colspan="6" class="table-empty">' + QuizAPI.escapeHtml(err.message) + '</td></tr>';
            });
    }

    filter.addEventListener('change', function () {
        loadLeaderboard(filter.value);
    });

    loadCategories();
    loadLeaderboard('all');
})();
