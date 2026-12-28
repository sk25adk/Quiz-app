(function () {
    var api = window.QuizAPI;
    var bookmarkCount = 0;
    var profileState = document.getElementById('profileState');
    var trendState = document.getElementById('trendState');
    async function load() {
        if (profileState) profileState.classList.add('hidden');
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
            if (data.mastery && data.mastery.length) {
                mastery.innerHTML = data.mastery.map(function (m) {
                    return '<div class="mastery-item"><div class="mastery-head"><span>' + api.escapeHtml(m.name) + '</span><span>' + m.mastery + '%</span></div><div class="mastery-bar"><div class="mastery-fill" style="width:' + m.mastery + '%;background:' + m.accent_color + '"></div></div></div>';
                }).join('');
            } else {
                QuizUI.render(mastery, {
                    kind: 'empty',
                    icon: 'layers',
                    title: 'No mastery data yet',
                    message: 'Complete a quiz to see how you are doing across categories.',
                    actions: [{ label: 'Browse categories', href: 'dashboard.php#categories' }]
                });
            }

            var gam = data.gamification || {};
            document.getElementById('levelPill').textContent = 'Level ' + (gam.level || 1);
            document.getElementById('levelNumber').textContent = gam.level || 1;
            document.getElementById('xpText').textContent = (gam.xp || 0) + ' XP';
            document.getElementById('xpBar').style.width = (gam.level_progress || 0) + '%';
            document.getElementById('xpNextText').textContent = (gam.xp_to_next || 0) + ' XP to next level';
            document.getElementById('streakText').textContent = gam.current_streak || 0;
            document.getElementById('bestStreakText').textContent = gam.longest_streak || 0;
            document.getElementById('badgeCountText').textContent = gam.unlocked_count || 0;
            document.getElementById('badgeTotalText').textContent = gam.total_badges || 0;

            document.getElementById('badgeGrid').innerHTML = (gam.badges || []).map(function (b) {
                var unlocked = !!b.unlocked_at;
                return '<div class="badge-item ' + (unlocked ? 'is-unlocked' : 'is-locked') + '" style="--badge-color:' + api.escapeHtml(b.accent_color || '#6366f1') + '">' +
                    '<div class="badge-icon">' + (unlocked ? api.escapeHtml(b.icon || '★') : '•') + '</div>' +
                    '<strong>' + api.escapeHtml(b.name) + '</strong>' +
                    '<span class="table-sub">' + (unlocked ? 'Unlocked' : 'Locked') + '</span>' +
                '</div>';
            }).join('');

            var quests = data.quests || [];
            if (quests.length) {
                document.getElementById('questList').innerHTML = quests.map(function (q) {
                    var pct = q.target > 0 ? Math.min(100, Math.round((q.current / q.target) * 100)) : 0;
                    return '<div class="quest-item">' +
                        '<div class="quest-head"><strong>' + api.escapeHtml(q.title) + '</strong><span>' + q.current + '/' + q.target + '</span></div>' +
                        '<div class="table-sub">' + api.escapeHtml(q.description) + '</div>' +
                        '<div class="mastery-bar"><div class="mastery-fill' + (q.current >= q.target ? ' text-good' : '') + '" style="width:' + pct + '%"></div></div>' +
                    '</div>';
                }).join('');
            } else {
                QuizUI.render(document.getElementById('questList'), {
                    kind: 'empty',
                    icon: 'trophy',
                    title: 'No quests yet',
                    message: 'Complete quizzes to earn quests and progress.',
                    actions: [{ label: 'Browse categories', href: 'dashboard.php#categories' }]
                });
            }

            document.getElementById('certificateList').innerHTML = (data.certificates || []).length ? data.certificates.map(function (c) {
                return '<div class="bookmark-item"><div class="bookmark-body"><strong>' + api.escapeHtml(c.category_name) + '</strong> · ' + c.percentage + '%<br><span class="table-sub">' + api.escapeHtml(c.code) + ' · ' + api.escapeHtml(c.created_at) + '</span></div><a class="btn btn-ghost btn-sm" href="certificate.php?code=' + encodeURIComponent(c.code) + '">View</a></div>';
            }).join('') : '';
            if (!(data.certificates || []).length) {
                QuizUI.render(document.getElementById('certificateList'), {
                    kind: 'empty',
                    icon: 'award',
                    title: 'No certificates yet',
                    message: 'Score 80%+ on a category quiz to earn your first certificate.',
                    actions: [{ label: 'Browse categories', href: 'dashboard.php#categories' }]
                });
            }

            var bookmarks = document.getElementById('bookmarks');
            bookmarks.innerHTML = data.bookmarks.length ? data.bookmarks.map(function (b) {
                return '<div class="bookmark-item"><div class="bookmark-body"><strong>' + api.escapeHtml(b.category_name) + '</strong> · ' + api.escapeHtml(b.difficulty) + '<p>' + api.escapeHtml(b.question_text) + '</p></div><button type="button" class="btn btn-ghost btn-sm bookmark-remove" data-qid="' + (b.question_id || '') + '" aria-label="Remove bookmark">Remove</button></div>';
            }).join('') : '';
            if (!data.bookmarks.length) {
                QuizUI.render(bookmarks, {
                    kind: 'empty',
                    icon: 'bookmark',
                    title: 'No bookmarks yet',
                    message: 'Save questions while reviewing and they will appear here.',
                    actions: [{ label: 'Browse categories', href: 'dashboard.php#categories' }]
                });
            }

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

            var ctx = document.getElementById('trendChart');
            if (data.trend && data.trend.length) {
                if (trendState) trendState.classList.add('hidden');
                if (ctx) ctx.style.display = '';
                if (ctx && window.Chart) {
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.trend.map(function (t) { return window.QuizI18n ? QuizI18n.formatDate(t.created_at) : t.created_at.substring(0, 10); }),
                            datasets: [{ label: 'Score %', data: data.trend.map(function (t) { return Number(t.percentage); }), borderColor: '#6366f1', fill: false }]
                        }
                    });
                }
            } else {
                if (ctx) ctx.style.display = 'none';
                if (trendState) {
                    QuizUI.render(trendState, {
                        kind: 'empty',
                        icon: 'chart',
                        title: 'No score trends yet',
                        message: 'Complete a quiz to see your progress over time.',
                        actions: [{ label: 'Browse categories', href: 'dashboard.php#categories' }]
                    });
                }
            }
        } catch (e) {
            console.error(e);
            if (profileState) {
                QuizUI.render(profileState, {
                    kind: 'error',
                    title: 'Could not load your profile',
                    message: e && e.message ? e.message : 'Check your connection and try again.',
                    actions: [{ label: 'Try again', onClick: load }]
                });
            }
        }
    }

    function bindProfileClear() {
        var fields = document.querySelectorAll('.profile-card .input-control, .profile-card .select-control');
        Array.prototype.forEach.call(fields, function (el) {
            el.addEventListener('input', function () { if (el.classList.contains('is-invalid')) Forms.clearError(el); });
            el.addEventListener('change', function () { if (el.classList.contains('is-invalid')) Forms.clearError(el); });
        });
    }

    var avatarFile = document.getElementById('avatarFile');
    if (avatarFile) {
        avatarFile.addEventListener('change', async function () {
            var file = avatarFile.files && avatarFile.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                showToast('Avatar must be 2MB or smaller.', 'error');
                avatarFile.value = '';
                return;
            }
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrf = csrfMeta ? csrfMeta.content : '';
            var fd = new FormData();
            fd.append('action', 'upload_avatar');
            fd.append('csrf_token', csrf);
            fd.append('avatar', file);
            try {
                var res = await fetch('api/profile.php', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-Token': csrf }
                });
                var data = await res.json();
                if (!data.success) throw new Error(data.error || 'Upload failed.');
                var url = data.avatar_url;
                document.getElementById('avatarUrl').value = url;
                document.getElementById('avatarPreview').innerHTML = '<img src="' + api.escapeHtml(url) + '" alt="avatar">';
                showToast('Avatar uploaded.', 'success');
            } catch (e) {
                showToast(e.message || 'Avatar upload failed.', 'error');
                avatarFile.value = '';
            }
        });
    }

    document.getElementById('saveProfile').addEventListener('click', async function () {
        var saveBtn = document.getElementById('saveProfile');
        var avatarUrl = document.getElementById('avatarUrl');
        var displayName = document.getElementById('displayName');
        var bio = document.getElementById('bio');

        var ok = true;
        ok = Forms.validate(avatarUrl, [
            function (v) {
                v = v.trim();
                if (!v) return '';
                if (!/^https?:\/\/.+/i.test(v) && !/^uploads\/avatars\/[^/]+\.(png|jpe?g|webp|gif)$/i.test(v)) return 'Enter a valid image URL or upload a file.';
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

        QuizUI.setButtonLoading(saveBtn, true, { label: 'Saving…' });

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
        finally { QuizUI.setButtonLoading(saveBtn, false); }
    });

    var newPasswordInput = document.getElementById('newPassword');
    if (newPasswordInput && window.PasswordStrength) {
        newPasswordInput.addEventListener('input', function () {
            PasswordStrength.update(newPasswordInput, 'newPasswordStrength', 'newPasswordText', 'newPasswordFill');
        });
        PasswordStrength.update(newPasswordInput, 'newPasswordStrength', 'newPasswordText', 'newPasswordFill');
    }

    document.getElementById('changePassword').addEventListener('click', async function () {
        var changeBtn = document.getElementById('changePassword');
        var current = document.getElementById('currentPassword');
        var next = document.getElementById('newPassword');

        var ok = true;
        ok = Forms.validate(current, [
            function (v) { if (!v) return 'Enter your current password.'; return ''; }
        ]) && ok;
        ok = Forms.validate(next, [
            function (v) { if (!v) return 'Enter a new password.';
                if (window.PasswordStrength) return PasswordStrength.validate(v);
                if (v.length < 8) return 'Password must be at least 8 characters.';
                if (v === current.value) return 'New password must differ from the current one.';
                return ''; }
        ]) && ok;

        if (!ok) {
            var first = document.querySelector('.profile-card .is-invalid');
            if (first) first.focus();
            return;
        }

        QuizUI.setButtonLoading(changeBtn, true, { label: 'Updating…' });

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
        finally { QuizUI.setButtonLoading(changeBtn, false); }
    });

    async function loadTwoFactor() {
        var status = document.getElementById('twoFactorStatus');
        var enroll = document.getElementById('twoFactorEnroll');
        var disable = document.getElementById('twoFactorDisable');
        if (!status) return;
        try {
            var res = await api.get('api/two_factor_setup.php');
            if (res.enabled) {
                status.textContent = 'Enabled';
                if (disable) disable.classList.remove('hidden');
                if (enroll) enroll.classList.add('hidden');
                return;
            }
            status.textContent = 'Not enabled';
            if (disable) disable.classList.add('hidden');
            if (enroll) enroll.classList.remove('hidden');
            var secret = document.getElementById('twoFactorSecret');
            var uri = document.getElementById('twoFactorUri');
            if (secret) secret.textContent = res.secret || '';
            if (uri) uri.textContent = res.uri || '';
        } catch (e) {
            status.textContent = 'Could not load two-factor status.';
        }
    }

    async function postJson(url, payload) {
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = csrfMeta ? csrfMeta.content : '';
        var res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(Object.assign({ csrf_token: csrf }, payload))
        });
        var data = await res.json();
        if (!data.success) throw new Error(data.error || 'Request failed.');
        return data;
    }

    var twoFactorActivate = document.getElementById('twoFactorActivate');
    if (twoFactorActivate) {
        twoFactorActivate.addEventListener('click', async function () {
            var code = document.getElementById('twoFactorCode').value.trim();
            if (!code) { showToast('Enter the 6-digit code.', 'error'); return; }
            try {
                var res = await postJson('api/two_factor_setup.php', { action: 'confirm', code: code });
                var list = document.getElementById('twoFactorBackupList');
                list.innerHTML = (res.backup_codes || []).map(function (c) {
                    return '<div class="backup-code">' + api.escapeHtml(c) + '</div>';
                }).join('');
                document.getElementById('twoFactorBackupWrap').classList.remove('hidden');
                document.getElementById('twoFactorEnroll').classList.add('hidden');
                document.getElementById('twoFactorDisable').classList.remove('hidden');
                document.getElementById('twoFactorStatus').textContent = 'Enabled';
                showToast('2FA enabled.', 'success');
            } catch (e) { showToast(e.message, 'error'); }
        });
    }

    var twoFactorDisable = document.getElementById('twoFactorDisable');
    if (twoFactorDisable) {
        twoFactorDisable.addEventListener('click', async function () {
            var pw = prompt('Enter your current password to disable 2FA:');
            if (!pw) return;
            try {
                await postJson('api/two_factor_setup.php', { action: 'disable', current_password: pw });
                showToast('2FA disabled.', 'success');
                loadTwoFactor();
            } catch (e) { showToast(e.message, 'error'); }
        });
    }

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
            QuizUI.setButtonLoading(deleteConfirmBtn, true, { label: 'Deleting…' });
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
                QuizUI.setButtonLoading(deleteConfirmBtn, false);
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
    loadTwoFactor();
})();
