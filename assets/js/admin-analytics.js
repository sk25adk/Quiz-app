(function () {
    var alertBox = document.getElementById('analyticsAlert');
    var refreshBtn = document.getElementById('refreshAnalyticsBtn');

    var tabAttemptsBtn = document.getElementById('tabAttemptsBtn');
    var tabInsightsBtn = document.getElementById('tabInsightsBtn');
    var panelAttempts = document.getElementById('panelAttempts');
    var panelInsights = document.getElementById('panelInsights');

    var attemptUserSearch = document.getElementById('attemptUserSearch');
    var attemptCatFilter = document.getElementById('attemptCategoryFilter');
    var attemptCountLabel = document.getElementById('attemptCountLabel');
    var attemptsLogBody = document.getElementById('attemptsLogBody');

    var insightCatFilter = document.getElementById('insightCategoryFilter');
    var insightsBody = document.getElementById('insightsBody');

    var inspectModal = document.getElementById('inspectModal');
    var inspectTitle = document.getElementById('inspectTitle');
    var inspectMeta = document.getElementById('inspectMeta');
    var inspectList = document.getElementById('inspectList');

    var activeView = 'attempts';
    var searchTimer = null;

    function showAlert(msg, type) {
        if (window.showToast) { window.showToast(msg, type); return; }
        alertBox.textContent = msg;
        alertBox.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hideAlert() {
        alertBox.className = 'alert hidden';
        alertBox.textContent = '';
    }

    function switchView(view) {
        activeView = view;
        var isAttempts = view === 'attempts';
        tabAttemptsBtn.classList.toggle('active', isAttempts);
        tabInsightsBtn.classList.toggle('active', !isAttempts);
        panelAttempts.classList.toggle('hidden', !isAttempts);
        panelInsights.classList.toggle('hidden', isAttempts);

        if (isAttempts) {
            loadAttempts();
        } else {
            loadInsights();
        }
    }

    function loadCategories() {
        return QuizAPI.get('../api/admin/categories.php')
            .then(function (res) {
                var cats = res.categories || [];
                var optionsHtml = '<option value="0">All Categories</option>' +
                    cats.map(function (c) {
                        return '<option value="' + c.id + '">' + QuizAPI.escapeHtml(c.name) + '</option>';
                    }).join('');
                attemptCatFilter.innerHTML = optionsHtml;
                insightCatFilter.innerHTML = optionsHtml;
            })
            .catch(function () {
                // Keep default option
            });
    }

    function loadAttempts() {
        var params = new URLSearchParams();
        params.set('view', 'attempts');
        var cid = parseInt(attemptCatFilter.value, 10) || 0;
        var q = attemptUserSearch.value.trim();
        if (cid > 0) params.set('category_id', String(cid));
        if (q !== '') params.set('q', q);

        QuizAPI.get('../api/admin/analytics.php?' + params.toString())
            .then(function (res) {
                var rows = res.attempts || [];
                attemptCountLabel.textContent = rows.length + (rows.length === 1 ? ' attempt' : ' attempts');

                if (!rows.length) {
                    attemptsLogBody.innerHTML = '<tr><td colspan="7" class="table-empty">No attempts match your filters.</td></tr>';
                    return;
                }

                attemptsLogBody.innerHTML = rows.map(function (row) {
                    var pct = Math.round(row.percentage);
                    var dateStr = row.created_at ? row.created_at.replace('T', ' ').slice(0, 16) : '';
                    return (
                        '<tr>' +
                            '<td><strong>' + QuizAPI.escapeHtml(row.username) + '</strong><br><span class="table-sub">' + QuizAPI.escapeHtml(row.email) + '</span></td>' +
                            '<td><span class="cat-tag" style="--tag-color:' + QuizAPI.escapeHtml(row.accent_color) + '">' + QuizAPI.escapeHtml(row.category_name) + '</span></td>' +
                            '<td>' + row.score + ' / ' + row.total_questions + '</td>' +
                            '<td><span class="pct-pill ' + QuizAPI.pctClass(pct) + '">' + pct + '%</span></td>' +
                            '<td>' + QuizAPI.formatTime(row.time_taken_seconds) + '</td>' +
                            '<td>' + QuizAPI.escapeHtml(dateStr) + '</td>' +
                            '<td>' +
                                '<div class="row-actions">' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="inspect" data-id="' + row.id + '">Inspect</button>' +
                                    '<button type="button" class="btn btn-danger-ghost btn-xs" data-action="delete" data-id="' + row.id + '" data-user="' + QuizAPI.escapeHtml(row.username) + '">Remove</button>' +
                                '</div>' +
                            '</td>' +
                        '</tr>'
                    );
                }).join('');
            })
            .catch(function (err) {
                showAlert(err.message, 'error');
                attemptsLogBody.innerHTML = '<tr><td colspan="7" class="table-empty">Could not load attempts.</td></tr>';
            });
    }

    function loadInsights() {
        var params = new URLSearchParams();
        params.set('view', 'insights');
        var cid = parseInt(insightCatFilter.value, 10) || 0;
        if (cid > 0) params.set('category_id', String(cid));

        QuizAPI.get('../api/admin/analytics.php?' + params.toString())
            .then(function (res) {
                var rows = res.insights || [];
                if (!rows.length) {
                    insightsBody.innerHTML = '<tr><td colspan="6" class="table-empty">No questions found for this category.</td></tr>';
                    return;
                }

                insightsBody.innerHTML = rows.map(function (q) {
                    var accHtml = q.accuracy !== null
                        ? '<span class="pct-pill ' + QuizAPI.pctClass(q.accuracy) + '">' + q.accuracy + '%</span>'
                        : '<span class="table-sub">No data yet</span>';
                    var countText = q.times_answered > 0
                        ? q.times_correct + ' / ' + q.times_answered
                        : '0';

                    return (
                        '<tr>' +
                            '<td class="q-col"><strong>' + QuizAPI.escapeHtml(q.question_text) + '</strong></td>' +
                            '<td><span class="cat-tag" style="--tag-color:' + QuizAPI.escapeHtml(q.accent_color) + '">' + QuizAPI.escapeHtml(q.category_name) + '</span></td>' +
                            '<td><span class="diff-pill diff-' + QuizAPI.escapeHtml(q.difficulty) + '">' + QuizAPI.escapeHtml(q.difficulty) + '</span></td>' +
                            '<td>' + countText + '</td>' +
                            '<td>' + accHtml + '</td>' +
                            '<td><a href="questions.php" class="btn btn-ghost btn-xs">Open Bank</a></td>' +
                        '</tr>'
                    );
                }).join('');
            })
            .catch(function (err) {
                showAlert(err.message, 'error');
                insightsBody.innerHTML = '<tr><td colspan="6" class="table-empty">Could not load question insights.</td></tr>';
            });
    }

    function openInspectModal(attemptId) {
        inspectTitle.textContent = 'Attempt #' + attemptId;
        inspectMeta.innerHTML = '';
        inspectList.innerHTML = '<div class="center-state"><div class="spinner"></div><p>Loading answers…</p></div>';
        inspectModal.classList.remove('hidden');

        QuizAPI.get('../api/admin/analytics.php?view=attempt_detail&id=' + encodeURIComponent(attemptId))
            .then(function (res) {
                var a = res.attempt;
                var pct = Math.round(a.percentage);
                inspectTitle.textContent = a.username + ' — ' + a.category_name;
                inspectMeta.innerHTML =
                    '<span><strong>Score:</strong> ' + a.score + '/' + a.total_questions + ' (' + pct + '%)</span>' +
                    '<span><strong>Time:</strong> ' + QuizAPI.formatTime(a.time_taken_seconds) + '</span>' +
                    '<span><strong>Date:</strong> ' + QuizAPI.escapeHtml((a.created_at || '').replace('T', ' ').slice(0, 16)) + '</span>';

                if (!a.answers || !a.answers.length) {
                    inspectList.innerHTML = '<p class="table-empty">No individual answers recorded for this attempt.</p>';
                    return;
                }

                inspectList.innerHTML = a.answers.map(function (item, idx) {
                    var cls = item.is_correct ? 'correct' : 'wrong';
                    var userAns = item.selected_option
                        ? item.selected_option + '. ' + item.options[item.selected_option]
                        : 'No answer';
                    var correctAns = item.correct_option + '. ' + item.options[item.correct_option];
                    return (
                        '<article class="review-item ' + cls + '">' +
                            '<div class="review-top">' +
                                '<span class="diff-pill diff-' + QuizAPI.escapeHtml(item.difficulty) + '">Q' + (idx + 1) + ' &bull; ' + QuizAPI.escapeHtml(item.difficulty) + '</span>' +
                                '<span class="review-status">' + (item.is_correct ? 'Correct' : 'Incorrect') + '</span>' +
                            '</div>' +
                            '<p class="review-q">' + QuizAPI.escapeHtml(item.question_text) + '</p>' +
                            '<div class="review-answers">' +
                                '<div>Selected: <strong class="' + (item.is_correct ? 'good' : 'bad') + '">' + QuizAPI.escapeHtml(userAns) + '</strong></div>' +
                                (item.is_correct ? '' : '<div>Correct: <strong class="good">' + QuizAPI.escapeHtml(correctAns) + '</strong></div>') +
                            '</div>' +
                        '</article>'
                    );
                }).join('');
            })
            .catch(function (err) {
                inspectList.innerHTML = '<p class="alert alert-error">' + QuizAPI.escapeHtml(err.message) + '</p>';
            });
    }

    function closeInspectModal() {
        inspectModal.classList.add('hidden');
    }

    attemptsLogBody.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');
        var id = parseInt(btn.getAttribute('data-id'), 10);

        hideAlert();

        if (action === 'inspect') {
            openInspectModal(id);
            return;
        }

        if (action === 'delete') {
            var username = btn.getAttribute('data-user') || 'this user';
            window.confirmAction({
                title: 'Remove attempt',
                message: 'Remove attempt #' + id + ' by "' + username + '" from the leaderboard and history? This cannot be undone.',
                confirmText: 'Remove attempt',
                danger: true
            }).then(function (ok) {
                if (!ok) return;
                btn.disabled = true;
                QuizAPI.post('../api/admin/analytics.php', { action: 'delete_attempt', id: id })
                    .then(function () {
                        showAlert('Attempt #' + id + ' removed from the leaderboard.', 'success');
                        loadAttempts();
                    })
                    .catch(function (err) {
                        showAlert(err.message, 'error');
                        btn.disabled = false;
                    });
            });
        }
    });

    tabAttemptsBtn.addEventListener('click', function () { switchView('attempts'); });
    tabInsightsBtn.addEventListener('click', function () { switchView('insights'); });

    attemptCatFilter.addEventListener('change', loadAttempts);
    attemptUserSearch.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadAttempts, 220);
    });
    insightCatFilter.addEventListener('change', loadInsights);

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            hideAlert();
            if (activeView === 'attempts') loadAttempts();
            else loadInsights();
        });
    }

    document.getElementById('closeInspectBtn').addEventListener('click', closeInspectModal);
    document.getElementById('closeInspectFooterBtn').addEventListener('click', closeInspectModal);
    inspectModal.addEventListener('click', function (e) {
        if (e.target === inspectModal) closeInspectModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !inspectModal.classList.contains('hidden')) closeInspectModal();
    });

    loadCategories().then(loadAttempts);
})();
