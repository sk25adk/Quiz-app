(function () {
    var alertBox = document.getElementById('adminAlert');
    var refreshBtn = document.getElementById('refreshAdminBtn');
    var attemptsBody = document.getElementById('adminAttemptsBody');
    var usersBody = document.getElementById('adminUsersBody');

    function showError(msg) {
        if (!alertBox) return;
        alertBox.textContent = msg;
        alertBox.classList.remove('hidden');
    }

    function hideError() {
        if (!alertBox) return;
        alertBox.classList.add('hidden');
        alertBox.textContent = '';
    }

    function loadOverview() {
        hideError();
        if (refreshBtn) {
            refreshBtn.disabled = true;
            refreshBtn.textContent = 'Refreshing…';
        }

        QuizAPI.get('../api/admin/overview.php')
            .then(function (res) {
                var stats = res.stats || {};
                document.getElementById('adminTotalUsers').textContent = stats.total_users != null ? stats.total_users : 0;
                document.getElementById('adminTotalCategories').textContent = stats.total_categories != null ? stats.total_categories : 0;
                document.getElementById('adminTotalQuestions').textContent = stats.total_questions != null ? stats.total_questions : 0;
                document.getElementById('adminTotalAttempts').textContent = stats.total_attempts != null ? stats.total_attempts : 0;
                document.getElementById('adminAvgScore').textContent = (stats.avg_score != null ? stats.avg_score : 0) + '%';

                var attempts = res.recent_attempts || [];
                if (!attempts.length) {
                    attemptsBody.innerHTML = '<tr><td colspan="5" class="table-empty">No quiz attempts recorded yet.</td></tr>';
                } else {
                    attemptsBody.innerHTML = attempts.map(function (row) {
                        var pct = Math.round(row.percentage);
                        return (
                            '<tr>' +
                                '<td><strong>' + QuizAPI.escapeHtml(row.username) + '</strong></td>' +
                                '<td>' + QuizAPI.escapeHtml(row.category_name) + '</td>' +
                                '<td>' + row.score + ' / ' + row.total_questions + '</td>' +
                                '<td><span class="pct-pill ' + QuizAPI.pctClass(pct) + '">' + pct + '%</span></td>' +
                                '<td>' + QuizAPI.formatTime(row.time_taken_seconds) + '</td>' +
                            '</tr>'
                        );
                    }).join('');
                }

                var users = res.recent_users || [];
                if (!users.length) {
                    usersBody.innerHTML = '<tr><td colspan="4" class="table-empty">No users found.</td></tr>';
                } else {
                    usersBody.innerHTML = users.map(function (u) {
                        var roleCls = u.role === 'admin' ? 'role-admin' : 'role-user';
                        var dateStr = u.created_at ? u.created_at.replace('T', ' ').slice(0, 10) : '';
                        return (
                            '<tr>' +
                                '<td><strong>' + QuizAPI.escapeHtml(u.username) + '</strong><br><span class="table-sub">' + QuizAPI.escapeHtml(u.email) + '</span></td>' +
                                '<td><span class="role-badge ' + roleCls + '">' + QuizAPI.escapeHtml(u.role) + '</span></td>' +
                                '<td>' + u.attempts_count + '</td>' +
                                '<td>' + QuizAPI.escapeHtml(dateStr) + '</td>' +
                            '</tr>'
                        );
                    }).join('');
                }
            })
            .catch(function (err) {
                showError(err.message);
                attemptsBody.innerHTML = '<tr><td colspan="5" class="table-empty">Unable to load attempts.</td></tr>';
                usersBody.innerHTML = '<tr><td colspan="4" class="table-empty">Unable to load users.</td></tr>';
            })
            .finally(function () {
                if (refreshBtn) {
                    refreshBtn.disabled = false;
                    refreshBtn.textContent = 'Refresh Stats';
                }
            });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', loadOverview);
    }

    loadOverview();
})();
