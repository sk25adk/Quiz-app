(function () {
    var catGrid = document.getElementById('dashboardCategories');
    var diffSelect = document.getElementById('difficultySelect');
    var historyBody = document.getElementById('historyBody');

    function currentDifficulty() {
        return diffSelect ? diffSelect.value : 'all';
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
                    catGrid.innerHTML = '<div class="cat-card"><p>No categories found. Import database/schema.sql first.</p></div>';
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
                catGrid.innerHTML = '<div class="cat-card"><p>' + QuizAPI.escapeHtml(err.message) + '</p></div>';
            });
    }

    function loadHistory() {
        QuizAPI.get('api/history.php')
            .then(function (res) {
                var stats = res.stats || {};
                document.getElementById('statAttempts').textContent = stats.total_attempts || 0;
                document.getElementById('statAverage').textContent = (stats.avg_percentage || 0) + '%';
                document.getElementById('statBest').textContent = (stats.best_percentage || 0) + '%';
                document.getElementById('statCorrect').textContent = stats.total_correct || 0;

                var list = res.history || [];
                if (!list.length) {
                    historyBody.innerHTML = '<tr><td colspan="5" class="table-empty">No quizzes played yet. Pick a category above to start!</td></tr>';
                    renderPagination(0, 0);
                    return;
                }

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

                var PAGE_SIZE = 10;
                var currentPage = 1;
                var totalPages = Math.max(1, Math.ceil(rows.length / PAGE_SIZE));

                function renderPage() {
                    var start = (currentPage - 1) * PAGE_SIZE;
                    historyBody.innerHTML = rows.slice(start, start + PAGE_SIZE).join('');
                    renderPagination(currentPage, totalPages);
                }

                function renderPagination(page, total) {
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
                            if (p >= 1 && p <= total && p !== page) { currentPage = p; renderPage(); }
                        });
                    });
                }

                renderPage();
            })
            .catch(function () {
                historyBody.innerHTML = '<tr><td colspan="5" class="table-empty">Could not load attempt history.</td></tr>';
                renderPagination(0, 0);
            });
    }

    loadCategories();
    loadHistory();
})();
