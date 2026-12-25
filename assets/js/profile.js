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
                return '<div class="bookmark-item"><strong>' + api.escapeHtml(b.category_name) + '</strong> · ' + api.escapeHtml(b.difficulty) + '<p>' + api.escapeHtml(b.question_text) + '</p></div>';
            }).join('') : '<p class="table-empty">No bookmarks yet.</p>';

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

    document.getElementById('saveProfile').addEventListener('click', async function () {
        try {
            await api.post('api/profile.php', {
                action: 'save_profile',
                avatar_url: document.getElementById('avatarUrl').value,
                display_name: document.getElementById('displayName').value,
                bio: document.getElementById('bio').value,
                favorite_category_id: document.getElementById('favoriteCategory').value
            });
            alert('Profile saved');
            load();
        } catch (e) { alert(e.message); }
    });

    document.getElementById('changePassword').addEventListener('click', async function () {
        try {
            await api.post('api/profile.php', {
                action: 'change_password',
                current_password: document.getElementById('currentPassword').value,
                new_password: document.getElementById('newPassword').value
            });
            alert('Password updated');
        } catch (e) { alert(e.message); }
    });

    load();
})();
