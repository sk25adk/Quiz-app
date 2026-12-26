(function () {
    var api = window.QuizAPI;
    var bookmarkCount = 0;
    async function load() {
        try {
            var data = await api.get('api/profile.php');
            var p = data.profile || {};
            document.getElementById('avatarUrl').value = p.avatar_url || '';
            document.getElementById('displayName').value = p.display_name || '';
            document.getElementById('bio').value = p.bio || '';
            var sel = document.getElementById('favoriteCategory');
            sel.innerHTML = '<option value="">None</option>' + data.categories.map(function (c) {
                return '<option value="' + c.id + '"' + (p.favorite_category_id == c.id ? ' selected' : '') + '>' + api.escapeHtml(c.name) + '</option>';
            }).join('');

            var preview = document.getElementById('avatarPreview');
            preview.innerHTML = p.avatar_url ? '<img src="' + api.escapeHtml(p.avatar_url) + '" alt="avatar">' : '<span>' + (p.display_name || 'U').charAt(0).toUpperCase() + '</span>';

            var mastery = document.getElementById('masteryBars');
            mastery.innerHTML = data.mastery.map(function (m) {
                return '<div class="mastery-item"><div class="mastery-head"><span>' + api.escapeHtml(m.name) + '</span><span>' + m.mastery + '%</span></div><div class="mastery-bar"><div class="mastery-fill" style="width:' + m.mastery + '%;background:' + m.accent_color + '"></div></div></div>';
            }).join('');

            var bookmarks = document.getElementById('bookmarks');
            bookmarks.innerHTML = data.bookmarks.length ? data.bookmarks.map(function (b) {
                return '<div class="bookmark-item"><div class="bookmark-body"><strong>' + api.escapeHtml(b.category_name) + '</strong> · ' + api.escapeHtml(b.difficulty) + '<p>' + api.escapeHtml(b.question_text) + '</p></div><button type="button" class="btn btn-ghost btn-sm bookmark-remove" data-qid="' + (b.question_id || '') + '" aria-label="Remove bookmark">Remove</button></div>';
            }).join('') : '<p class="table-empty">No bookmarks yet.</p>';

            bookmarkCount = data.bookmarks.length;
            var bookmarksTitle = document.getElementById('bookmarksTitle');
            if (bookmarksTitle && window.QuizI18n) {
                bookmarksTitle.textContent = QuizI18n.t('profile.bookmarks_count', { count: bookmarkCount });
            }

            bookmarks.querySelectorAll('.bookmark-remove').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    var qid = parseInt(btn.getAttribute('data-qid'), 10);
                    if (!qid) return;
                    try {
                        await api.post('api/profile.php', { action: 'toggle_bookmark', question_id: qid });
                        load();
                        showToast('Bookmark removed', 'success');
                    } catch (e) { showToast(e.message, 'error'); }
                });
            });

            // trend chart
            var ctx = document.getElementById('trendChart');
            if (ctx && window.Chart) {
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: data.trend.map(function (t) { return window.QuizI18n ? QuizI18n.formatDate(t.created_at) : t.created_at.substring(0, 10); }),
                        datasets: [{ label: 'Score %', data: data.trend.map(function (t) { return Number(t.percentage); }), borderColor: '#6366f1', fill: false }]
                    }
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    function bindProfileClear() {
        var fields = document.querySelectorAll('.profile-card .input-control, .profile-card .select-control');
        Array.prototype.forEach.call(fields, function (el) {
            el.addEventListener('input', function () { if (el.classList.contains('is-invalid')) Forms.clearError(el); });
            el.addEventListener('change', function () { if (el.classList.contains('is-invalid')) Forms.clearError(el); });
        });
    }

    document.getElementById('saveProfile').addEventListener('click', async function () {
        var avatarUrl = document.getElementById('avatarUrl');
        var displayName = document.getElementById('displayName');
        var bio = document.getElementById('bio');

        var ok = true;
        ok = Forms.validate(avatarUrl, [
            function (v) {
                v = v.trim();
                if (!v) return '';
                if (!/^https?:\/\/.+/i.test(v)) return 'Enter a valid http(s) URL.';
                return '';
            }
        ]) && ok;
        ok = Forms.validate(displayName, [
            function (v) { if (v.trim().length > 60) return 'Keep display name under 60 characters.'; return ''; }
        ]) && ok;
        ok = Forms.validate(bio, [
            function (v) { if (v.length > 300) return 'Keep bio under 300 characters.'; return ''; }
        ]) && ok;

        if (!ok) {
            var first = document.querySelector('.profile-card .is-invalid');
            if (first) first.focus();
            return;
        }

        try {
            await api.post('api/profile.php', {
                action: 'save_profile',
                avatar_url: avatarUrl.value.trim(),
                display_name: displayName.value.trim(),
                bio: bio.value.trim(),
                favorite_category_id: document.getElementById('favoriteCategory').value
            });
            showToast('Profile saved', 'success');
            load();
        } catch (e) { showToast(e.message, 'error'); }
    });

    document.getElementById('changePassword').addEventListener('click', async function () {
        var current = document.getElementById('currentPassword');
        var next = document.getElementById('newPassword');

        var ok = true;
        ok = Forms.validate(current, [
            function (v) { if (!v) return 'Enter your current password.'; return ''; }
        ]) && ok;
        ok = Forms.validate(next, [
            function (v) { if (!v) return 'Enter a new password.';
                if (v.length < 6) return 'Password must be at least 6 characters.';
                if (v === current.value) return 'New password must differ from the current one.';
                return ''; }
        ]) && ok;

        if (!ok) {
            var first = document.querySelector('.profile-card .is-invalid');
            if (first) first.focus();
            return;
        }

        try {
            await api.post('api/profile.php', {
                action: 'change_password',
                current_password: current.value,
                new_password: next.value
            });
            showToast('Password updated', 'success');
            current.value = '';
            next.value = '';
        } catch (e) { showToast(e.message, 'error'); }
    });

    function downloadFile(filename, content, type) {
        var blob = new Blob([content], { type: type });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function toCsv(rows) {
        if (!rows.length) return '';
        var headers = Object.keys(rows[0]);
        var esc = function (v) {
            var s = v === null || v === undefined ? '' : String(v);
            if (/[",\n\r]/.test(s)) s = '"' + s.replace(/"/g, '""') + '"';
            return s;
        };
        var lines = [headers.map(esc).join(',')];
        rows.forEach(function (r) {
            lines.push(headers.map(function (h) { return esc(r[h]); }).join(','));
        });
        return '\uFEFF' + lines.join('\r\n');
    }

    function exportRows(data) {
        var rows = [];
        (data.quiz_attempts || []).forEach(function (a) {
            var answers = a.answers || [];
            if (!answers.length) {
                rows.push({
                    attempt_id: a.attempt_id, created_at: a.created_at, category: a.category_name,
                    score: a.score, total_questions: a.total_questions, percentage: a.percentage,
                    time_taken_seconds: a.time_taken_seconds, question_id: '', question_text: '',
                    question_type: '', difficulty: '', selected_option: '', is_correct: '', explanation: ''
                });
                return;
            }
            answers.forEach(function (ans) {
                rows.push({
                    attempt_id: a.attempt_id, created_at: a.created_at, category: a.category_name,
                    score: a.score, total_questions: a.total_questions, percentage: a.percentage,
                    time_taken_seconds: a.time_taken_seconds, question_id: ans.question_id,
                    question_text: ans.question_text, question_type: ans.question_type,
                    difficulty: ans.difficulty, selected_option: ans.selected_option,
                    is_correct: ans.is_correct ? '1' : '0', explanation: ans.explanation || ''
                });
            });
        });
        return rows;
    }

    async function exportData(format) {
        try {
            var res = await api.post('api/profile.php', { action: 'export_data' });
            var data = res.data || {};
            var stamp = new Date().toISOString().slice(0, 10);
            if (format === 'json') {
                downloadFile('quizverse-data-' + stamp + '.json', JSON.stringify(data, null, 2), 'application/json');
            } else {
                downloadFile('quizverse-data-' + stamp + '.csv', toCsv(exportRows(data)), 'text/csv;charset=utf-8');
            }
            showToast('Export ready', 'success');
        } catch (e) { showToast(e.message, 'error'); }
    }

    var exportJsonBtn = document.getElementById('exportJsonBtn');
    var exportCsvBtn = document.getElementById('exportCsvBtn');
    if (exportJsonBtn) exportJsonBtn.addEventListener('click', function () { exportData('json'); });
    if (exportCsvBtn) exportCsvBtn.addEventListener('click', function () { exportData('csv'); });

    var deleteModal = document.getElementById('deleteAccountModal');
    var deleteOpen = document.getElementById('deleteAccountBtn');
    var deleteCancel = document.getElementById('deleteAccountCancel');
    var deleteConfirmBtn = document.getElementById('deleteAccountConfirm');
    var deletePassword = document.getElementById('deletePassword');
    var deleteConfirm = document.getElementById('deleteConfirm');
    var deleteAlert = document.getElementById('deleteAccountAlert');

    function showDeleteError(msg) {
        if (!deleteAlert) return;
        deleteAlert.textContent = msg;
        deleteAlert.classList.remove('hidden');
    }

    if (deleteOpen && deleteModal) {
        deleteOpen.addEventListener('click', function () {
            deleteModal.classList.remove('hidden');
            deletePassword.value = '';
            deleteConfirm.value = '';
            deleteAlert.classList.add('hidden');
            deleteAlert.textContent = '';
            Forms.clearError(deletePassword);
            Forms.clearError(deleteConfirm);
            deletePassword.focus();
        });
    }
    [deletePassword, deleteConfirm].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', function () { Forms.clearError(el); });
    });
    if (deleteCancel && deleteModal) deleteCancel.addEventListener('click', function () { deleteModal.classList.add('hidden'); });
    if (deleteModal) deleteModal.addEventListener('click', function (e) { if (e.target === deleteModal) deleteModal.classList.add('hidden'); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && deleteModal && !deleteModal.classList.contains('hidden')) deleteModal.classList.add('hidden');
    });
    if (deleteConfirmBtn) {
        deleteConfirmBtn.addEventListener('click', async function () {
            deleteAlert.classList.add('hidden');
            var ok = Forms.validate(deletePassword, [
                function (v) { if (!v) return 'Enter your current password.'; return ''; }
            ]);
            ok = Forms.validate(deleteConfirm, [
                function (v) { if (v.trim() !== 'DELETE') return 'Type DELETE to confirm.'; return ''; }
            ]) && ok;
            if (!ok) {
                var first = deleteModal.querySelector('.is-invalid');
                if (first) first.focus();
                return;
            }
            deleteConfirmBtn.disabled = true;
            var original = deleteConfirmBtn.textContent;
            deleteConfirmBtn.textContent = 'Deleting…';
            try {
                await api.post('api/profile.php', {
                    action: 'delete_account',
                    current_password: deletePassword.value,
                    confirmation: 'DELETE'
                });
                showToast('Account deleted.', 'success');
                setTimeout(function () { window.location.href = 'index.php'; }, 1200);
            } catch (e) {
                showDeleteError(e.message);
                deleteConfirmBtn.disabled = false;
                deleteConfirmBtn.textContent = original;
            }
        });
    }

    var langSel = document.getElementById('languageSelect');
    if (langSel) langSel.addEventListener('change', function () {
        var t = document.getElementById('bookmarksTitle');
        if (t && window.QuizI18n) t.textContent = QuizI18n.t('profile.bookmarks_count', { count: bookmarkCount });
    });

    bindProfileClear();
    load();
})();
