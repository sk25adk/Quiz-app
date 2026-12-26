(function () {
    var tbody = document.getElementById('adminUsersManageBody');
    var pageAlert = document.getElementById('userAlert');
    var countLabel = document.getElementById('userCountLabel');
    var searchInput = document.getElementById('userSearchInput');
    var filterSelect = document.getElementById('userFilterSelect');
    var refreshBtn = document.getElementById('refreshUsersBtn');

    var usersCache = [];
    var searchTimer = null;
    var paginationEl = document.getElementById('usersPagination');
    var currentPage = 1;
    var perPage = 25;
    var totalPages = 1;

    function renderUsersPagination(total) {
        if (!paginationEl) return;
        var html = '';
        html += '<button type="button" class="btn btn-ghost btn-sm" id="usersPrev"' + (currentPage <= 1 ? ' disabled' : '') + '>Prev</button>';
        html += '<span class="pagination-info">Page ' + currentPage + ' of ' + totalPages + ' · ' + total + ' user' + (total === 1 ? '' : 's') + '</span>';
        html += '<button type="button" class="btn btn-ghost btn-sm" id="usersNext"' + (currentPage >= totalPages ? ' disabled' : '') + '>Next</button>';
        paginationEl.innerHTML = html;

        var prev = document.getElementById('usersPrev');
        var next = document.getElementById('usersNext');
        if (prev) prev.addEventListener('click', function () { if (currentPage > 1) { currentPage--; loadUsers(); } });
        if (next) next.addEventListener('click', function () { if (currentPage < totalPages) { currentPage++; loadUsers(); } });
    }

    function showAlert(msg, type) {
        if (window.showToast) { window.showToast(msg, type); return; }
        pageAlert.textContent = msg;
        pageAlert.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hideAlert() {
        pageAlert.className = 'alert hidden';
        pageAlert.textContent = '';
    }

    function loadUsers() {
        var params = new URLSearchParams();
        var q = searchInput.value.trim();
        var filter = filterSelect.value || 'all';
        if (q !== '') params.set('q', q);
        if (filter !== 'all') params.set('filter', filter);
        params.set('page', String(currentPage));
        params.set('per_page', String(perPage));

        var url = '../api/admin/users.php' + (params.toString() ? '?' + params.toString() : '');

        QuizAPI.get(url)
            .then(function (res) {
                usersCache = res.users || [];
                var total = res.total != null ? res.total : usersCache.length;
                totalPages = Math.max(1, Math.ceil(total / perPage));
                currentPage = res.pagination ? res.pagination.page : currentPage;
                countLabel.textContent = total + (total === 1 ? ' user' : ' users');

                if (!usersCache.length) {
                    tbody.innerHTML = '<tr><td colspan="7" class="table-empty">No users match your search.</td></tr>';
                    renderUsersPagination(total);
                    return;
                }

                tbody.innerHTML = usersCache.map(function (u) {
                    var roleCls = u.role === 'admin' ? 'role-admin' : 'role-user';
                    var statusCls = u.is_suspended ? 'status-suspended' : 'status-active';
                    var statusText = u.is_suspended ? 'Suspended' : 'Active';
                    var dateStr = u.created_at ? u.created_at.replace('T', ' ').slice(0, 10) : '';
                    var avg = Math.round(u.avg_score);
                    var avgHtml = u.total_attempts > 0
                        ? '<span class="pct-pill ' + QuizAPI.pctClass(avg) + '">' + avg + '%</span>'
                        : '<span class="table-sub">—</span>';

                    var selfBadge = u.is_self ? ' <span class="you-pill">You</span>' : '';
                    var roleBtnLabel = u.role === 'admin' ? 'Demote' : 'Make Admin';
                    var susBtnLabel = u.is_suspended ? 'Unsuspend' : 'Suspend';

                    return (
                        '<tr class="' + (u.is_suspended ? 'row-muted' : '') + '">' +
                            '<td><strong>' + QuizAPI.escapeHtml(u.username) + '</strong>' + selfBadge + '<br><span class="table-sub">' + QuizAPI.escapeHtml(u.email) + '</span></td>' +
                            '<td><span class="role-badge ' + roleCls + '">' + QuizAPI.escapeHtml(u.role) + '</span></td>' +
                            '<td><span class="status-pill ' + statusCls + '">' + statusText + '</span></td>' +
                            '<td>' + QuizAPI.escapeHtml(dateStr) + '</td>' +
                            '<td>' + u.total_attempts + '</td>' +
                            '<td>' + avgHtml + '</td>' +
                            '<td>' +
                                '<div class="row-actions">' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="toggle_role" data-id="' + u.id + '"' + (u.is_self ? ' disabled title="Cannot change your own role"' : '') + '>' + roleBtnLabel + '</button>' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="toggle_suspend" data-id="' + u.id + '"' + (u.is_self ? ' disabled title="Cannot suspend yourself"' : '') + '>' + susBtnLabel + '</button>' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="reset_history" data-id="' + u.id + '"' + (u.total_attempts === 0 ? ' disabled' : '') + '>Reset History</button>' +
                                    '<button type="button" class="btn btn-danger-ghost btn-xs" data-action="delete" data-id="' + u.id + '"' + (u.is_self ? ' disabled title="Cannot delete yourself"' : '') + '>Delete</button>' +
                                '</div>' +
                            '</td>' +
                        '</tr>'
                    );
                }).join('');
                renderUsersPagination(total);
            })
            .catch(function (err) {
                showAlert(err.message, 'error');
                tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Could not load users.</td></tr>';
                if (paginationEl) paginationEl.innerHTML = '';
            });
    }

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-action]');
        if (!btn || btn.disabled) return;

        var action = btn.getAttribute('data-action');
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var u = usersCache.find(function (item) { return item.id === id; });
        if (!u) return;

        hideAlert();

        var confirmMsg = '';
        if (action === 'toggle_role') {
            confirmMsg = u.role === 'admin'
                ? 'Demote "' + u.username + '" from Admin to regular Player?'
                : 'Promote "' + u.username + '" to Admin? They will gain access to the Admin Console.';
        } else if (action === 'toggle_suspend') {
            confirmMsg = u.is_suspended
                ? 'Unsuspend "' + u.username + '" so they can log in again?'
                : 'Suspend "' + u.username + '"? They will be blocked from logging in until unsuspended.';
        } else if (action === 'reset_history') {
            confirmMsg = 'Reset all ' + u.total_attempts + ' quiz attempt(s) for "' + u.username + '"? This cannot be undone.';
        } else if (action === 'delete') {
            confirmMsg = 'Permanently delete user "' + u.username + '" and all their quiz history? This cannot be undone.';
        }

        var confirmText = 'Confirm';
        if (action === 'delete') confirmText = 'Delete user';
        else if (action === 'reset_history') confirmText = 'Reset history';
        else if (action === 'toggle_suspend') confirmText = (u.is_suspended ? 'Unsuspend' : 'Suspend');
        else if (action === 'toggle_role') confirmText = (u.role === 'admin' ? 'Demote' : 'Promote');

        window.confirmAction({
            title: 'Confirm ' + (action === 'delete' ? 'deletion' : action === 'reset_history' ? 'history reset' : action === 'toggle_suspend' ? (u.is_suspended ? 'unsuspend' : 'suspend') : 'role change'),
            message: confirmMsg,
            confirmText: confirmText,
            danger: true
        }).then(function (ok) {
            if (!ok) return;
            btn.disabled = true;
            QuizAPI.post('../api/admin/users.php', { action: action, id: id })
                .then(function (res) {
                    if (action === 'toggle_role') {
                        showAlert('Updated "' + u.username + '" role to ' + res.role + '.', 'success');
                    } else if (action === 'toggle_suspend') {
                        showAlert('Account "' + u.username + '" is now ' + (res.is_suspended ? 'suspended' : 'active') + '.', 'success');
                    } else if (action === 'reset_history') {
                        showAlert('Cleared ' + res.deleted_attempts + ' attempt(s) for "' + u.username + '".', 'success');
                    } else if (action === 'delete') {
                        showAlert('Deleted user "' + u.username + '".', 'success');
                    }
                    loadUsers();
                }).catch(function (err) {
                    showAlert(err.message, 'error');
                    btn.disabled = false;
                });
        });
    });

    filterSelect.addEventListener('change', function () { currentPage = 1; loadUsers(); });
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { currentPage = 1; loadUsers(); }, 220);
    });
    if (refreshBtn) {
        refreshBtn.addEventListener('click', loadUsers);
    }

    loadUsers();
})();
