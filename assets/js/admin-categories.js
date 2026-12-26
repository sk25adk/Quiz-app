(function () {
    var tbody = document.getElementById('adminCategoriesBody');
    var pageAlert = document.getElementById('catAlert');
    var newBtn = document.getElementById('newCategoryBtn');

    var modal = document.getElementById('categoryModal');
    var modalTitle = document.getElementById('modalTitle');
    var modalAlert = document.getElementById('modalAlert');
    var form = document.getElementById('categoryForm');
    var saveBtn = document.getElementById('saveCategoryBtn');

    var inpId = document.getElementById('catId');
    var inpName = document.getElementById('catName');
    var inpSlug = document.getElementById('catSlug');
    var inpDesc = document.getElementById('catDescription');
    var inpIcon = document.getElementById('catIcon');
    var inpColor = document.getElementById('catColor');
    var inpColorPicker = document.getElementById('catColorPicker');
    var inpTime = document.getElementById('catTimeLimit');
    var inpOrder = document.getElementById('catSortOrder');
    var inpActive = document.getElementById('catIsActive');

    var previewIcon = document.getElementById('previewIcon');
    var previewName = document.getElementById('previewName');
    var previewDesc = document.getElementById('previewDesc');

    var categoriesCache = [];
    var slugManuallyEdited = false;

    function slugify(str) {
        return String(str || '')
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 40);
    }

    function showPageAlert(msg, type) {
        if (window.showToast) { window.showToast(msg, type); return; }
        pageAlert.textContent = msg;
        pageAlert.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hidePageAlert() {
        pageAlert.className = 'alert hidden';
        pageAlert.textContent = '';
    }

    function showModalAlert(msg) {
        modalAlert.textContent = msg;
        modalAlert.classList.remove('hidden');
    }

    function hideModalAlert() {
        modalAlert.classList.add('hidden');
        modalAlert.textContent = '';
    }

    function updatePreview() {
        var color = /^#[0-9a-fA-F]{6}$/.test(inpColor.value) ? inpColor.value : '#6366f1';
        previewIcon.textContent = inpIcon.value.trim() || '?';
        previewIcon.style.color = color;
        previewName.textContent = inpName.value.trim() || 'Category Preview';
        previewDesc.textContent = inpDesc.value.trim() || 'How the badge will appear on cards.';
    }

    function openModal(category) {
        hideModalAlert();
        if (category) {
            modalTitle.textContent = 'Edit Category';
            inpId.value = category.id;
            inpName.value = category.name;
            inpSlug.value = category.slug;
            inpDesc.value = category.description;
            inpIcon.value = category.icon;
            inpColor.value = category.accent_color;
            inpColorPicker.value = category.accent_color;
            inpTime.value = category.time_limit_seconds;
            inpOrder.value = category.sort_order;
            inpActive.checked = !!category.is_active;
            slugManuallyEdited = true;
        } else {
            modalTitle.textContent = 'Add Category';
            inpId.value = '';
            form.reset();
            inpColor.value = '#6366f1';
            inpColorPicker.value = '#6366f1';
            inpTime.value = 300;
            inpOrder.value = categoriesCache.length + 1;
            inpActive.checked = true;
            slugManuallyEdited = false;
        }
        updatePreview();
        modal.classList.remove('hidden');
        inpName.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    function loadCategories() {
        QuizAPI.get('../api/admin/categories.php')
            .then(function (res) {
                categoriesCache = res.categories || [];
                if (!categoriesCache.length) {
                    tbody.innerHTML = '<tr><td colspan="8" class="table-empty">No categories yet. Click "+ Add Category" to create one.</td></tr>';
                    return;
                }

                tbody.innerHTML = categoriesCache.map(function (cat) {
                    var statusCls = cat.is_active ? 'status-active' : 'status-disabled';
                    var statusText = cat.is_active ? 'Enabled' : 'Disabled';
                    var toggleLabel = cat.is_active ? 'Disable' : 'Enable';
                    var mins = Math.round(cat.time_limit_seconds / 60 * 10) / 10;
                    return (
                        '<tr class="' + (cat.is_active ? '' : 'row-muted') + '">' +
                            '<td>' +
                                '<div class="cat-cell">' +
                                    '<span class="cat-mini-icon" style="color:' + QuizAPI.escapeHtml(cat.accent_color) + '">' + QuizAPI.escapeHtml(cat.icon) + '</span>' +
                                    '<div><strong>' + QuizAPI.escapeHtml(cat.name) + '</strong><br><span class="table-sub">' + QuizAPI.escapeHtml(cat.description) + '</span></div>' +
                                '</div>' +
                            '</td>' +
                            '<td><code>' + QuizAPI.escapeHtml(cat.slug) + '</code></td>' +
                            '<td>' + cat.question_count + '</td>' +
                            '<td>' + cat.attempts_count + '</td>' +
                            '<td>' + mins + 'm</td>' +
                            '<td>' + cat.sort_order + '</td>' +
                            '<td><span class="status-pill ' + statusCls + '">' + statusText + '</span></td>' +
                            '<td>' +
                                '<div class="row-actions">' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="edit" data-id="' + cat.id + '">Edit</button>' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="toggle" data-id="' + cat.id + '">' + toggleLabel + '</button>' +
                                    '<button type="button" class="btn btn-danger-ghost btn-xs" data-action="delete" data-id="' + cat.id + '">Delete</button>' +
                                '</div>' +
                            '</td>' +
                        '</tr>'
                    );
                }).join('');
            })
            .catch(function (err) {
                showPageAlert(err.message, 'error');
                tbody.innerHTML = '<tr><td colspan="8" class="table-empty">Could not load categories.</td></tr>';
            });
    }

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var cat = categoriesCache.find(function (c) { return c.id === id; });
        if (!cat) return;

        hidePageAlert();

        if (action === 'edit') {
            openModal(cat);
            return;
        }

        if (action === 'toggle') {
            btn.disabled = true;
            QuizAPI.post('../api/admin/categories.php', { action: 'toggle', id: id })
                .then(function (res) {
                    showPageAlert(
                        'Category "' + cat.name + '" is now ' + (res.is_active ? 'enabled' : 'disabled') + '.',
                        'success'
                    );
                    loadCategories();
                })
                .catch(function (err) {
                    showPageAlert(err.message, 'error');
                    btn.disabled = false;
                });
            return;
        }

        if (action === 'delete') {
            var warning = 'Permanently delete "' + cat.name + '"?';
            if (cat.question_count > 0 || cat.attempts_count > 0) {
                warning += '\n\nThis will also delete ' + cat.question_count + ' question(s) and ' + cat.attempts_count + ' past attempt(s). Consider disabling it instead.';
            }
            window.confirmAction({
                title: 'Delete category',
                message: warning,
                confirmText: 'Delete category',
                danger: true
            }).then(function (ok) {
                if (!ok) return;
                btn.disabled = true;
                QuizAPI.post('../api/admin/categories.php', { action: 'delete', id: id })
                    .then(function () {
                        showPageAlert('Category "' + cat.name + '" deleted.', 'success');
                        loadCategories();
                    })
                    .catch(function (err) {
                        showPageAlert(err.message, 'error');
                        btn.disabled = false;
                    });
            });
        }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        hideModalAlert();

        var isEdit = inpId.value !== '';
        var payload = {
            action: isEdit ? 'update' : 'create',
            name: inpName.value.trim(),
            slug: inpSlug.value.trim(),
            description: inpDesc.value.trim(),
            icon: inpIcon.value.trim(),
            accent_color: inpColor.value.trim(),
            time_limit_seconds: parseInt(inpTime.value, 10) || 300,
            sort_order: parseInt(inpOrder.value, 10) || 0,
            is_active: inpActive.checked ? 1 : 0,
        };
        if (isEdit) {
            payload.id = parseInt(inpId.value, 10);
        }

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving…';

        QuizAPI.post('../api/admin/categories.php', payload)
            .then(function () {
                closeModal();
                showPageAlert(isEdit ? 'Category updated successfully.' : 'Category created successfully.', 'success');
                loadCategories();
            })
            .catch(function (err) {
                showModalAlert(err.message);
            })
            .finally(function () {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save Category';
            });
    });

    inpName.addEventListener('input', function () {
        if (!slugManuallyEdited) {
            inpSlug.value = slugify(inpName.value);
        }
        updatePreview();
    });
    inpSlug.addEventListener('input', function () {
        slugManuallyEdited = true;
    });
    inpDesc.addEventListener('input', updatePreview);
    inpIcon.addEventListener('input', updatePreview);
    inpColorPicker.addEventListener('input', function () {
        inpColor.value = inpColorPicker.value;
        updatePreview();
    });
    inpColor.addEventListener('input', function () {
        if (/^#[0-9a-fA-F]{6}$/.test(inpColor.value)) {
            inpColorPicker.value = inpColor.value;
        }
        updatePreview();
    });

    newBtn.addEventListener('click', function () { openModal(null); });
    document.getElementById('closeModalBtn').addEventListener('click', closeModal);
    document.getElementById('cancelModalBtn').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    loadCategories();
})();
