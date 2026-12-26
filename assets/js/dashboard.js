(function () {
    var catGrid = document.getElementById('dashboardCategories');
    var diffSelect = document.getElementById('difficultySelect');
    var historyBody = document.getElementById('historyBody');
    var statsState = document.getElementById('statsState');
    var historyState = document.getElementById('historyState');
    var historyTableWrap = document.getElementById('historyTableWrap');

    function formatCount(value) {
        return Number(value || 0).toLocaleString();
    }

    function formatPercent(value) {
        return (Number(value || 0)).toFixed(1) + '%';
    }

    function setStat(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    function currentDifficulty() {
        return diffSelect ? diffSelect.value : 'all';
    }

    function showStatsState(kind, title, message, actions) {
        var grid = document.getElementById('userStats');
        if (grid) grid.classList.add('hidden');
        if (statsState) QuizUI.render(statsState, { kind: kind, title: title, message: message, actions: actions });
    }

    function showStatsTable() {
        var grid = document.getElementById('userStats');
        if (grid) grid.classList.remove('hidden');
        if (statsState) statsState.classList.add('hidden');
    }

    function showHistoryState(kind, title, message, actions) {
        if (historyTableWrap) historyTableWrap.classList.add('hidden');
        setHistoryBusy(false);
        if (historyState) QuizUI.render(historyState, { kind: kind, title: title, message: message, actions: actions });
    }

    function showHistoryTable() {
        if (historyTableWrap) historyTableWrap.classList.remove('hidden');
        if (historyState) historyState.classList.add('hidden');
        setHistoryBusy(false);
    }

    function setHistoryBusy(value) {
        if (!historyBody) return;
        var table = historyBody.closest('table');
        if (table) table.setAttribute('aria-busy', value ? 'true' : 'false');
    }

    function updateCategoryLinks() {
        if (!catGrid) return;
        var diff = currentDifficulty();
        catGrid.querySelectorAll('a.cat-card').forEach(function (link) {
            var slug = link.getAttribute('data-slug');
            link.href = 'quiz.php?category=' + encodeURIComponent(slug) + '&difficulty=' + encodeURIComponent(diff);
        });
    }

    if (diffSelect) {
        diffSelect.addEventListener('change', updateCategoryLinks);
    }

    function loadCategories() {
        QuizAPI.get('api/categories.php')
            .then(function (res) {
                var cats = res.categories || [];
                if (!cats.length) {
                    QuizUI.render(catGrid, {
                        kind: 'empty',
                        title: 'No categories yet',
                        message: 'Add categories in the admin console to start exploring quizzes.',
                        actions: [
                            { label: 'Refresh categories', onClick: loadCategories },
                            { label: 'Try a game mode', href: 'modes.php?mode=practice', variant: 'secondary' }
                        ]
                    });
                    return;
                }

                catGrid.innerHTML = cats.map(function (cat) {
                    var mins = Math.round((cat.time_limit_seconds || 300) / 60);
                    var bestText = cat.attempts_count > 0
                        ? '<span class="best-score">Best: ' + Math.round(cat.best_percentage) + '%</span>'
                        : '<span>Not played yet</span>';
                    return (
                        '<a class="cat-card" data-slug="' + QuizAPI.escapeHtml(cat.slug) + '"' +
                        ' href="quiz.php?category=' + encodeURIComponent(cat.slug) + '&difficulty=' + encodeURIComponent(currentDifficulty()) + '"' +
                        ' style="--cat-color:' + QuizAPI.escapeHtml(cat.accent_color) + '">' +
                            '<div class="cat-top">' +
                                '<div class="cat-icon">' + QuizAPI.escapeHtml(cat.icon) + '</div>' +
                                '<span class="cat-count">' + cat.question_count + ' Questions</span>' +
                            '</div>' +
                            '<h3>' + QuizAPI.escapeHtml(cat.name) + '</h3>' +
                            '<p>' + QuizAPI.escapeHtml(cat.description) + '</p>' +
                            '<div class="cat-meta">' +
                                '<span>' + mins + ' min</span>' +
                                bestText +
                            '</div>' +
                        '</a>'
                    );
                }).join('');
            })
            .catch(function (err) {
                QuizUI.render(catGrid, {
                    kind: 'error',
                    title: 'Could not load categories',
                    message: err && err.message ? err.message : 'Check your database connection and try again.',
                    actions: [{ label: 'Try again', onClick: loadCategories }]
                });
            });
    }

    function loadHistory(page) {
        page = page || 1;
        QuizAPI.get('api/history.php?page=' + page + '&per_page=10')
            .then(function (res) {
                var stats = res.stats || {};
                var statsGrid = document.getElementById('userStats');
                if (statsGrid) statsGrid.setAttribute('aria-busy', 'false');
                showStatsTable();
                setStat('statAttempts', formatCount(stats.total_attempts));
                setStat('statAverage', formatPercent(stats.avg_percentage));
                setStat('statBest', formatPercent(stats.best_percentage));
                setStat('statCorrect', formatCount(stats.total_correct));

                var list = res.history || [];
                var pag = res.pagination || { page: 1, per_page: 10, total: 0, total_pages: 1 };
                if (!list.length) {
                    showHistoryState(
                        'empty',
                        'No quizzes played yet',
                        'Finish a quiz to see your recent attempts and stats here.',
                        [
                            { label: 'Browse categories', href: '#categories' },
                            { label: 'Practice a mode', href: 'modes.php?mode=practice', variant: 'secondary' }
                        ]
                    );
                    renderPagination(pag.page, pag.total_pages, function (p) { loadHistory(p); });
                    return;
                }

                showHistoryTable();

                var rows = list.map(function (row) {
                    var dateStr = row.created_at ? row.created_at.replace('T', ' ').slice(0, 16) : '';
                    var pct = Math.round(row.percentage);
                    return (
                        '<tr>' +
                            '<td><strong>' + QuizAPI.escapeHtml(row.category_name) + '</strong></td>' +
                            '<td>' + row.score + ' / ' + row.total_questions + '</td>' +
                            '<td><span class="pct-pill ' + QuizAPI.pctClass(pct) + '">' + pct + '%</span></td>' +
                            '<td>' + QuizAPI.formatTime(row.time_taken_seconds) + '</td>' +
                            '<td>' + QuizAPI.escapeHtml(dateStr) + '</td>' +
                        '</tr>'
                    );
                });

                historyBody.innerHTML = rows.join('');
                renderPagination(pag.page, pag.total_pages, function (p) { loadHistory(p); });
            })
            .catch(function (err) {
                var statsGrid = document.getElementById('userStats');
                if (statsGrid) statsGrid.setAttribute('aria-busy', 'false');
                showStatsState(
                    'error',
                    'Could not load statistics',
                    err && err.message ? err.message : 'Your quiz stats are unavailable right now.',
                    [{ label: 'Try again', onClick: function () { loadHistory(1); } }]
                );
                showHistoryState(
                    'error',
                    'Could not load your history',
                    err && err.message ? err.message : 'Your recent attempts could not be loaded.',
                    [{ label: 'Try again', onClick: function () { loadHistory(1); } }]
                );
                renderPagination(0, 0, function () {});
            });
    }

    function renderPagination(page, total, onPage) {
        var wrap = document.getElementById('historyPagination');
        if (!wrap) return;
        if (total <= 1) { wrap.innerHTML = ''; return; }
        wrap.innerHTML =
            '<button type="button" class="btn btn-ghost btn-sm" data-page="' + (page - 1) + '"' + (page === 1 ? ' disabled' : '') + '>Prev</button>' +
            '<span class="pagination-info">Page ' + page + ' of ' + total + '</span>' +
            '<button type="button" class="btn btn-ghost btn-sm" data-page="' + (page + 1) + '"' + (page === total ? ' disabled' : '') + '>Next</button>';
        wrap.querySelectorAll('[data-page]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var p = parseInt(btn.getAttribute('data-page'), 10);
                if (p >= 1 && p <= total && p !== page) onPage(p);
            });
        });
    }

    loadCategories();
    loadHistory();
})();
