(function () {
    var tbody = document.getElementById('adminQuestionsBody');
    var pageAlert = document.getElementById('qAlert');
    var countLabel = document.getElementById('questionCountLabel');

    var searchInput = document.getElementById('searchInput');
    var filterCat = document.getElementById('filterCategory');
    var filterDiff = document.getElementById('filterDifficulty');
    var exportCsvBtn = document.getElementById('exportCsvBtn');
    var exportJsonBtn = document.getElementById('exportJsonBtn');

    var qModal = document.getElementById('questionModal');
    var qModalTitle = document.getElementById('qModalTitle');
    var qModalAlert = document.getElementById('qModalAlert');
    var qForm = document.getElementById('questionForm');
    var saveBtn = document.getElementById('saveQuestionBtn');

    var inpId = document.getElementById('qId');
    var inpCat = document.getElementById('qCategory');
    var inpDiff = document.getElementById('qDifficulty');
    var inpType = document.getElementById('qType');
    var inpCodeLang = document.getElementById('qCodeLang');
    var inpCodeSnippet = document.getElementById('qCodeSnippet');
    var inpMediaType = document.getElementById('qMediaType');
    var inpMediaUrl = document.getElementById('qMediaUrl');
    var grpMediaUrl = document.getElementById('qMediaUrlGroup');
    var grpOptions = document.getElementById('qOptionsBlock');
    var grpCorMcq = document.getElementById('qCorrectMcqGroup');
    var grpCorMulti = document.getElementById('qCorrectMultiGroup');
    var grpCorTf = document.getElementById('qCorrectTfGroup');
    var grpCorShort = document.getElementById('qCorrectShortGroup');
    var inpCorrect = document.getElementById('qCorrect');
    var inpCorrectTf = document.getElementById('qCorrectTf');
    var inpCorrectShort = document.getElementById('qCorrectShort');
    var inpText = document.getElementById('qText');
    var inpOptA = document.getElementById('qOptA');
    var inpOptB = document.getElementById('qOptB');
    var inpOptC = document.getElementById('qOptC');
    var inpOptD = document.getElementById('qOptD');
    var inpExp = document.getElementById('qExplanation');

    function syncTypeFields() {
        var t = inpType ? inpType.value : 'mcq';
        grpOptions.classList.toggle('hidden', t === 'true_false' || t === 'short_answer');
        grpCorMcq.classList.toggle('hidden', t !== 'mcq');
        grpCorMulti.classList.toggle('hidden', t !== 'multi');
        grpCorTf.classList.toggle('hidden', t !== 'true_false');
        grpCorShort.classList.toggle('hidden', t !== 'short_answer');
        grpMediaUrl.classList.toggle('hidden', inpMediaType.value === 'none');
    }
    if (inpType) inpType.addEventListener('change', syncTypeFields);
    if (inpMediaType) inpMediaType.addEventListener('change', syncTypeFields);

    var importModal = document.getElementById('importModal');
    var importForm = document.getElementById('importForm');
    var importAlert = document.getElementById('importAlert');
    var importFormat = document.getElementById('importFormat');
    var importFile = document.getElementById('importFile');
    var importContent = document.getElementById('importContent');
    var runImportBtn = document.getElementById('runImportBtn');

    var categoriesCache = [];
    var questionsCache = [];
    var searchTimer = null;

    function showPageAlert(msg, type) {
        if (window.showToast) { window.showToast(msg, type); return; }
        pageAlert.textContent = msg;
        pageAlert.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hidePageAlert() {
        pageAlert.className = 'alert hidden';
        pageAlert.textContent = '';
    }

    function showModalAlert(el, msg, type) {
        el.textContent = msg;
        el.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hideModalAlert(el) {
        el.className = 'alert hidden';
        el.textContent = '';
    }

    function buildQueryParams() {
        var params = new URLSearchParams();
        var cid = parseInt(filterCat.value, 10) || 0;
        var diff = filterDiff.value || 'all';
        var q = searchInput.value.trim();

        if (cid > 0) params.set('category_id', String(cid));
        if (diff !== 'all') params.set('difficulty', diff);
        if (q !== '') params.set('q', q);
        return params;
    }

    function updateExportLinks() {
        var csvParams = buildQueryParams();
        csvParams.set('export', 'csv');
        exportCsvBtn.href = '../api/admin/questions.php?' + csvParams.toString();

        var jsonParams = buildQueryParams();
        jsonParams.set('export', 'json');
        exportJsonBtn.href = '../api/admin/questions.php?' + jsonParams.toString();
    }

    function loadCategories() {
        return QuizAPI.get('../api/admin/categories.php')
            .then(function (res) {
                categoriesCache = res.categories || [];
                filterCat.innerHTML = '<option value="0">All Categories</option>' +
                    categoriesCache.map(function (c) {
                        return '<option value="' + c.id + '">' + QuizAPI.escapeHtml(c.name) + (c.is_active ? '' : ' (disabled)') + '</option>';
                    }).join('');

                inpCat.innerHTML = categoriesCache.map(function (c) {
                    return '<option value="' + c.id + '">' + QuizAPI.escapeHtml(c.name) + (c.is_active ? '' : ' (disabled)') + '</option>';
                }).join('');
            })
            .catch(function (err) {
                showPageAlert('Could not load categories: ' + err.message, 'error');
            });
    }

    function loadQuestions() {
        updateExportLinks();
        var params = buildQueryParams();
        var url = '../api/admin/questions.php' + (params.toString() ? '?' + params.toString() : '');

        QuizAPI.get(url)
            .then(function (res) {
                questionsCache = res.questions || [];
                var total = res.total != null ? res.total : questionsCache.length;
                countLabel.textContent = total + (total === 1 ? ' question' : ' questions');

                if (!questionsCache.length) {
                    tbody.innerHTML = '<tr><td colspan="5" class="table-empty">No questions match your filters.</td></tr>';
                    return;
                }

                tbody.innerHTML = questionsCache.map(function (q) {
                    var qType = q.question_type || 'mcq';
                    var badges = '';
                    if (qType !== 'mcq') badges += ' <span class="type-pill">' + QuizAPI.escapeHtml(QuizRich.typeLabel(qType)) + '</span>';
                    if (q.code_snippet) badges += ' <span class="type-pill type-code">Code</span>';
                    if (q.media_type && q.media_type !== 'none') badges += ' <span class="type-pill type-media">' + QuizAPI.escapeHtml(q.media_type) + '</span>';
                    var ansDisp = qType === 'mcq' ? q.correct_option : (q.correct_answer || q.correct_option);
                    var snippet = q.explanation
                        ? '<br><span class="table-sub">' + QuizAPI.escapeHtml(q.explanation) + '</span>'
                        : '';
                    return (
                        '<tr>' +
                            '<td class="q-col"><strong>' + QuizAPI.escapeHtml(q.question_text) + '</strong>' + badges + snippet + '</td>' +
                            '<td><span class="cat-tag" style="--tag-color:' + QuizAPI.escapeHtml(q.accent_color) + '">' + QuizAPI.escapeHtml(q.category_name) + '</span></td>' +
                            '<td><span class="diff-pill diff-' + QuizAPI.escapeHtml(q.difficulty) + '">' + QuizAPI.escapeHtml(q.difficulty) + '</span></td>' +
                            '<td><span class="ans-badge">' + QuizAPI.escapeHtml(ansDisp) + '</span></td>' +
                            '<td>' +
                                '<div class="row-actions">' +
                                    '<button type="button" class="btn btn-ghost btn-xs" data-action="edit" data-id="' + q.id + '">Edit</button>' +
                                    '<button type="button" class="btn btn-danger-ghost btn-xs" data-action="delete" data-id="' + q.id + '">Delete</button>' +
                                '</div>' +
                            '</td>' +
                        '</tr>'
                    );
                }).join('');
            })
            .catch(function (err) {
                showPageAlert(err.message, 'error');
                tbody.innerHTML = '<tr><td colspan="5" class="table-empty">Could not load questions.</td></tr>';
            });
    }

    function openQuestionModal(question) {
        hideModalAlert(qModalAlert);
        document.querySelectorAll('input[name="qMultiCor"]').forEach(function (cb) { cb.checked = false; });

        if (question) {
            qModalTitle.textContent = 'Edit Question';
            inpId.value = question.id;
            inpCat.value = question.category_id;
            inpDiff.value = question.difficulty;
            inpType.value = question.question_type || 'mcq';
            inpCodeLang.value = question.code_language || 'javascript';
            inpCodeSnippet.value = question.code_snippet || '';
            inpMediaType.value = question.media_type || 'none';
            inpMediaUrl.value = question.media_url || '';
            inpCorrect.value = question.correct_option;
            inpCorrectTf.value = (question.correct_answer === 'FALSE' || question.correct_option === 'B') ? 'FALSE' : 'TRUE';
            inpCorrectShort.value = question.question_type === 'short_answer' ? (question.correct_answer || '') : '';
            if (question.question_type === 'multi' && question.correct_answer) {
                var arr = question.correct_answer.split(',').map(function (s) { return s.trim().toUpperCase(); });
                document.querySelectorAll('input[name="qMultiCor"]').forEach(function (cb) {
                    cb.checked = arr.indexOf(cb.value) !== -1;
                });
            }
            inpText.value = question.question_text;
            inpOptA.value = question.option_a;
            inpOptB.value = question.option_b;
            inpOptC.value = question.option_c;
            inpOptD.value = question.option_d;
            inpExp.value = question.explanation || '';
        } else {
            qModalTitle.textContent = 'Add Question';
            inpId.value = '';
            qForm.reset();
            inpType.value = 'mcq';
            inpMediaType.value = 'none';
            if (parseInt(filterCat.value, 10) > 0) {
                inpCat.value = filterCat.value;
            }
            if (filterDiff.value !== 'all') {
                inpDiff.value = filterDiff.value;
            }
        }
        syncTypeFields();
        qModal.classList.remove('hidden');
        inpText.focus();
    }

    function closeQuestionModal() {
        qModal.classList.add('hidden');
    }

    function openImportModal() {
        hideModalAlert(importAlert);
        importForm.reset();
        importModal.classList.remove('hidden');
    }

    function closeImportModal() {
        importModal.classList.add('hidden');
    }

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var q = questionsCache.find(function (item) { return item.id === id; });
        if (!q) return;

        hidePageAlert();

        if (action === 'edit') {
            openQuestionModal(q);
            return;
        }

        if (action === 'delete') {
            window.confirmAction({
                title: 'Delete question',
                message: 'Delete this question?\n\n"' + q.question_text + '"\n\nThis cannot be undone.',
                confirmText: 'Delete question',
                danger: true
            }).then(function (ok) {
                if (!ok) return;
                btn.disabled = true;
                QuizAPI.post('../api/admin/questions.php', { action: 'delete', id: id })
                    .then(function () {
                        showPageAlert('Question deleted.', 'success');
                        loadQuestions();
                    })
                    .catch(function (err) {
                        showPageAlert(err.message, 'error');
                        btn.disabled = false;
                    });
            });
        }
    });

    qForm.addEventListener('submit', function (e) {
        e.preventDefault();
        hideModalAlert(qModalAlert);

        var isEdit = inpId.value !== '';
        var qType = inpType.value || 'mcq';
        var correctAnswer = inpCorrect.value;
        var correctOption = inpCorrect.value;

        if (qType === 'multi') {
            var checked = [];
            document.querySelectorAll('input[name="qMultiCor"]:checked').forEach(function (cb) {
                checked.push(cb.value);
            });
            correctAnswer = checked.sort().join(',');
            correctOption = checked[0] || 'A';
        } else if (qType === 'true_false') {
            correctAnswer = inpCorrectTf.value;
            correctOption = inpCorrectTf.value === 'FALSE' ? 'B' : 'A';
        } else if (qType === 'short_answer') {
            correctAnswer = inpCorrectShort.value.trim();
            correctOption = 'A';
        }

        var payload = {
            action: isEdit ? 'update' : 'create',
            category_id: parseInt(inpCat.value, 10) || 0,
            difficulty: inpDiff.value,
            question_type: qType,
            code_language: inpCodeLang.value,
            code_snippet: inpCodeSnippet.value,
            media_type: inpMediaType.value,
            media_url: inpMediaUrl.value.trim(),
            correct_option: correctOption,
            correct_answer: correctAnswer,
            question_text: inpText.value.trim(),
            option_a: inpOptA.value.trim(),
            option_b: inpOptB.value.trim(),
            option_c: inpOptC.value.trim(),
            option_d: inpOptD.value.trim(),
            explanation: inpExp.value.trim(),
        };
        if (isEdit) {
            payload.id = parseInt(inpId.value, 10);
        }

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving…';

        QuizAPI.post('../api/admin/questions.php', payload)
            .then(function () {
                closeQuestionModal();
                showPageAlert(isEdit ? 'Question updated.' : 'Question added.', 'success');
                loadQuestions();
            })
            .catch(function (err) {
                showModalAlert(qModalAlert, err.message, 'error');
            })
            .finally(function () {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save Question';
            });
    });

    importFile.addEventListener('change', function () {
        var file = importFile.files && importFile.files[0];
        if (!file) return;

        var ext = file.name.split('.').pop().toLowerCase();
        if (ext === 'json') importFormat.value = 'json';
        else if (ext === 'csv') importFormat.value = 'csv';

        var reader = new FileReader();
        reader.onload = function (ev) {
            importContent.value = String(ev.target.result || '');
        };
        reader.readAsText(file);
    });

    importForm.addEventListener('submit', function (e) {
        e.preventDefault();
        hideModalAlert(importAlert);

        var content = importContent.value.trim();
        if (!content) {
            showModalAlert(importAlert, 'Please upload a file or paste CSV/JSON content.', 'error');
            return;
        }

        runImportBtn.disabled = true;
        runImportBtn.textContent = 'Importing…';

        QuizAPI.post('../api/admin/questions.php', {
            action: 'import',
            format: importFormat.value,
            content: content,
        })
            .then(function (res) {
                var msg = 'Imported ' + res.imported + ' question(s)';
                if (res.skipped > 0) {
                    msg += ', skipped ' + res.skipped + '.';
                } else {
                    msg += ' successfully!';
                }
                if (res.errors && res.errors.length) {
                    msg += ' ' + res.errors.slice(0, 3).join(' | ');
                }
                showModalAlert(importAlert, msg, res.imported > 0 ? 'success' : 'error');
                loadQuestions();
            })
            .catch(function (err) {
                showModalAlert(importAlert, err.message, 'error');
            })
            .finally(function () {
                runImportBtn.disabled = false;
                runImportBtn.textContent = 'Import Questions';
            });
    });

    filterCat.addEventListener('change', loadQuestions);
    filterDiff.addEventListener('change', loadQuestions);
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadQuestions, 220);
    });

    document.getElementById('newQuestionBtn').addEventListener('click', function () { openQuestionModal(null); });
    document.getElementById('closeQModalBtn').addEventListener('click', closeQuestionModal);
    document.getElementById('cancelQModalBtn').addEventListener('click', closeQuestionModal);
    qModal.addEventListener('click', function (e) { if (e.target === qModal) closeQuestionModal(); });

    document.getElementById('importBtn').addEventListener('click', openImportModal);
    document.getElementById('closeImportModalBtn').addEventListener('click', closeImportModal);
    document.getElementById('cancelImportModalBtn').addEventListener('click', closeImportModal);
    importModal.addEventListener('click', function (e) { if (e.target === importModal) closeImportModal(); });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (!qModal.classList.contains('hidden')) closeQuestionModal();
            if (!importModal.classList.contains('hidden')) closeImportModal();
        }
    });

    loadCategories().then(loadQuestions);
})();
