(function () {
    var api = window.QuizAPI;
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
                        labels: data.trend.map(function (t) { return t.created_at.substring(0, 10); }),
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

    bindProfileClear();
    load();
})();
