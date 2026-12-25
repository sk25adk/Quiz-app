(function () {
    var app = document.getElementById('quizApp');
    if (!app) return;

    var categorySlug = app.getAttribute('data-category');
    var difficulty = app.getAttribute('data-difficulty') || 'all';

    var elLoading = document.getElementById('quizLoading');
    var elError = document.getElementById('quizError');
    var elErrorMsg = document.getElementById('quizErrorMsg');
    var elPlay = document.getElementById('quizPlay');
    var elResults = document.getElementById('quizResults');

    var elCategoryBadge = document.getElementById('quizCategoryBadge');
    var elCounter = document.getElementById('questionCounter');
    var elTimerDisplay = document.getElementById('timerDisplay');
    var elTimerText = document.getElementById('timerText');
    var elProgressFill = document.getElementById('progressFill');
    var elDiff = document.getElementById('questionDifficulty');
    var elQuestionText = document.getElementById('questionText');
    var elQuestionMedia = document.getElementById('questionMedia');
    var elOptionsGrid = document.getElementById('optionsGrid');
    var elDots = document.getElementById('questionDots');

    var prevBtn = document.getElementById('prevBtn');
    var nextBtn = document.getElementById('nextBtn');
    var submitBtn = document.getElementById('submitBtn');
    var retryBtn = document.getElementById('retryBtn');

    var state = {
        category: null,
        questions: [],
        answers: {},
        currentIndex: 0,
        timeLimit: 300,
        remaining: 300,
        elapsed: 0,
        timerId: null,
        submitted: false,
    };
    var lastResult = null;

    function showSection(section) {
        [elLoading, elError, elPlay, elResults].forEach(function (el) {
            el.classList.add('hidden');
        });
        section.classList.remove('hidden');
    }

    function showError(msg) {
        elErrorMsg.textContent = msg || 'Unable to load quiz.';
        showSection(elError);
    }

    function startTimer() {
        clearInterval(state.timerId);
        updateTimerUI();

        state.timerId = setInterval(function () {
            if (state.submitted) {
                clearInterval(state.timerId);
                return;
            }
            state.remaining--;
            state.elapsed++;
            updateTimerUI();

            if (state.remaining <= 0) {
                clearInterval(state.timerId);
                submitQuiz(true);
            }
        }, 1000);
    }

    function updateTimerUI() {
        elTimerText.textContent = QuizAPI.formatTime(state.remaining);
        elTimerDisplay.classList.remove('warning', 'danger');
        if (state.remaining <= 30) {
            elTimerDisplay.classList.add('danger');
        } else if (state.remaining <= 60) {
            elTimerDisplay.classList.add('warning');
        }
    }

    function renderDots() {
        elDots.innerHTML = state.questions.map(function (q, idx) {
            var classes = ['q-dot'];
            if (idx === state.currentIndex) classes.push('active');
            if (state.answers[String(q.id)]) classes.push('answered');
            return '<button type="button" class="' + classes.join(' ') + '" data-idx="' + idx + '" aria-label="Go to question ' + (idx + 1) + '"></button>';
        }).join('');

        elDots.querySelectorAll('.q-dot').forEach(function (dot) {
            dot.addEventListener('click', function () {
                state.currentIndex = parseInt(dot.getAttribute('data-idx'), 10);
                renderQuestion();
            });
        });
    }

    function renderQuestion() {
        var q = state.questions[state.currentIndex];
        var total = state.questions.length;
        if (!q) return;

        var qType = q.question_type || 'mcq';
        elCounter.textContent = 'Question ' + (state.currentIndex + 1) + ' of ' + total;
        elProgressFill.style.width = Math.round(((state.currentIndex + 1) / total) * 100) + '%';

        elDiff.textContent = q.difficulty + (qType !== 'mcq' ? ' • ' + QuizRich.typeLabel(qType) : '');
        elDiff.className = 'diff-pill diff-' + q.difficulty;
        elQuestionText.textContent = q.question_text;

        if (elQuestionMedia) {
            elQuestionMedia.innerHTML = QuizRich.renderMediaHtml(q);
        }

        var selected = state.answers[String(q.id)] || '';

        if (qType === 'true_false') {
            elOptionsGrid.innerHTML = ['TRUE', 'FALSE'].map(function (val) {
                var isSel = selected === val ? ' selected' : '';
                var label = val === 'TRUE' ? 'True' : 'False';
                var key = val === 'TRUE' ? 'T' : 'F';
                return (
                    '<button type="button" class="option-btn' + isSel + '" data-option="' + val + '">' +
                        '<span class="option-key">' + key + '</span>' +
                        '<span>' + label + '</span>' +
                    '</button>'
                );
            }).join('');
            elOptionsGrid.querySelectorAll('.option-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectOption(btn.getAttribute('data-option'));
                });
            });
        } else if (qType === 'short_answer') {
            elOptionsGrid.innerHTML =
                '<div class="short-answer-wrap">' +
                    '<input type="text" class="select-control mono-input" id="shortAnswerInput" placeholder="Type your answer or code output…" value="' + QuizAPI.escapeHtml(selected) + '">' +
                '</div>';
            var inp = document.getElementById('shortAnswerInput');
            inp.addEventListener('input', function () {
                var val = inp.value;
                if (val.trim() !== '') state.answers[String(q.id)] = val;
                else delete state.answers[String(q.id)];
                renderDots();
            });
        } else if (qType === 'multi') {
            var chosen = selected ? String(selected).split(',').filter(Boolean) : [];
            elOptionsGrid.innerHTML = '<p class="multi-hint">Select all that apply:</p>' +
                ['A', 'B', 'C', 'D'].map(function (k) {
                    var isSel = chosen.indexOf(k) !== -1 ? ' selected' : '';
                    return (
                        '<button type="button" class="option-btn' + isSel + '" data-option="' + k + '">' +
                            '<span class="option-key">' + k + '</span>' +
                            '<span>' + QuizAPI.escapeHtml(q.options[k]) + '</span>' +
                        '</button>'
                    );
                }).join('');
            elOptionsGrid.querySelectorAll('.option-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var letter = btn.getAttribute('data-option');
                    var cur = state.answers[String(q.id)]
                        ? String(state.answers[String(q.id)]).split(',').filter(Boolean)
                        : [];
                    var idx = cur.indexOf(letter);
                    if (idx === -1) cur.push(letter);
                    else cur.splice(idx, 1);
                    cur.sort();
                    if (cur.length) state.answers[String(q.id)] = cur.join(',');
                    else delete state.answers[String(q.id)];
                    renderQuestion();
                });
            });
        } else {
            var keys = ['A', 'B', 'C', 'D'];
            elOptionsGrid.innerHTML = keys.map(function (k) {
                var isSel = selected === k ? ' selected' : '';
                return (
                    '<button type="button" class="option-btn' + isSel + '" data-option="' + k + '">' +
                        '<span class="option-key">' + k + '</span>' +
                        '<span>' + QuizAPI.escapeHtml(q.options[k]) + '</span>' +
                    '</button>'
                );
            }).join('');

            elOptionsGrid.querySelectorAll('.option-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectOption(btn.getAttribute('data-option'));
                });
            });
        }

        prevBtn.disabled = state.currentIndex === 0;
        var isLast = state.currentIndex === total - 1;
        nextBtn.classList.toggle('hidden', isLast);
        submitBtn.classList.toggle('hidden', !isLast);

        renderDots();
    }

    function selectOption(letter) {
        var q = state.questions[state.currentIndex];
        if (!q) return;
        state.answers[String(q.id)] = letter;
        renderQuestion();
    }

    function submitQuiz(autoSubmitted) {
        if (state.submitted) return;

        var answeredCount = Object.keys(state.answers).length;
        if (!autoSubmitted && answeredCount < state.questions.length) {
            var proceed = window.confirm(
                'You answered ' + answeredCount + ' of ' + state.questions.length +
                ' questions. Submit anyway?'
            );
            if (!proceed) return;
        }

        state.submitted = true;
        clearInterval(state.timerId);
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting…';

        // Include unanswered questions as empty string so all questions are graded
        var payloadAnswers = {};
        state.questions.forEach(function (q) {
            payloadAnswers[String(q.id)] = state.answers[String(q.id)] || '';
        });

        QuizAPI.post('api/submit.php', {
            category: categorySlug,
            answers: payloadAnswers,
            time_taken_seconds: state.elapsed,
        })
            .then(function (res) {
                renderResults(res.result);
            })
            .catch(function (err) {
                state.submitted = false;
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Quiz';
                showError(err.message);
            });
    }

    function renderResults(result) {
        var pct = Math.round(result.percentage);
        document.getElementById('scoreRing').style.setProperty('--pct', pct + '%');
        document.getElementById('resultPercent').textContent = pct + '%';

        var headline = 'Keep practicing!';
        if (pct >= 90) headline = 'Outstanding mastery!';
        else if (pct >= 75) headline = 'Great job!';
        else if (pct >= 50) headline = 'Solid effort!';

        document.getElementById('resultHeadline').textContent = headline;
        document.getElementById('resultSummary').textContent =
            'You scored ' + result.score + ' out of ' + result.total_questions + ' questions correctly.';
        document.getElementById('resultCategory').textContent = result.category;
        document.getElementById('resultTime').textContent = 'Time: ' + QuizAPI.formatTime(result.time_taken_seconds);

        lastResult = result;

        var reviewList = document.getElementById('reviewList');
        reviewList.innerHTML = (result.review || []).map(function (item, i) {
            var cls = item.is_correct ? 'correct' : 'wrong';
            var statusLabel = item.is_correct ? 'Correct' : 'Incorrect';
            var userAnswer = QuizRich.formatAnswerDisplay(item, item.selected_option);
            var correctAnswer = QuizRich.formatAnswerDisplay(item, item.correct_option);

            return (
                '<article class="review-item ' + cls + '">' +
                    '<div class="review-top">' +
                        '<span class="diff-pill diff-' + QuizAPI.escapeHtml(item.difficulty) + '">' +
                            'Q' + (i + 1) + ' &bull; ' + QuizAPI.escapeHtml(item.difficulty) +
                        '</span>' +
                        '<span class="review-status">' + statusLabel + '</span>' +
                    '</div>' +
                    '<p class="review-q">' + QuizAPI.escapeHtml(item.question_text) + '</p>' +
                    (item.code_snippet ? QuizRich.renderMediaHtml({ code_snippet: item.code_snippet, code_language: item.code_language }) : '') +
                    '<div class="review-answers">' +
                        '<div>Your answer: <strong class="' + (item.is_correct ? 'good' : 'bad') + '">' + QuizAPI.escapeHtml(userAnswer) + '</strong></div>' +
                        (item.is_correct ? '' : '<div>Correct answer: <strong class="good">' + QuizAPI.escapeHtml(correctAnswer) + '</strong></div>') +
                    '</div>' +
                    (item.explanation ? '<p class="review-exp">' + QuizAPI.escapeHtml(item.explanation) + '</p>' : '') +
                    '<button type="button" class="btn btn-ghost btn-sm report-btn" data-qid="' + (item.question_id || '') + '">Report question</button>' +
                '</article>'
            );
        }).join('');

        reviewList.querySelectorAll('.report-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var qid = btn.getAttribute('data-qid');
                if (!qid) return;
                var reason = prompt('Why are you reporting this question? (wrong_answer / typo / duplicate / broken_media / other)');
                if (!reason) return;
                QuizAPI.post('api/reports.php', {
                    question_id: parseInt(qid, 10),
                    reason: reason,
                    comment: ''
                }).then(function () {
                    alert('Thanks — the question has been flagged for review.');
                }).catch(function (err) {
                    alert(err.message);
                });
            });
        });

        showSection(elResults);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function buildShareCard(result) {
        var canvas = document.getElementById('shareCanvas');
        if (!canvas) return;
        var ctx = canvas.getContext('2d');
        var pct = Math.round(result.percentage);
        var grad = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
        grad.addColorStop(0, '#6366f1');
        grad.addColorStop(1, '#a78bfa');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 40px Inter, Arial, sans-serif';
        ctx.fillText('QuizVerse Score Card', 40, 70);
        ctx.font = 'bold 84px Inter, Arial, sans-serif';
        ctx.fillText(pct + '%', 40, 180);
        ctx.font = '28px Inter, Arial, sans-serif';
        ctx.fillText(result.category, 40, 230);
        ctx.fillText(result.score + ' / ' + result.total_questions + ' correct', 40, 275);
        ctx.font = '20px Inter, Arial, sans-serif';
        ctx.fillText('Time: ' + QuizAPI.formatTime(result.time_taken_seconds), 40, 315);

        var link = document.getElementById('shareDownload');
        link.href = canvas.toDataURL('image/png');
    }

    var shareCardBtn = document.getElementById('shareCardBtn');
    var shareModal = document.getElementById('shareCardModal');
    if (shareCardBtn && shareModal) {
        shareCardBtn.addEventListener('click', function () {
            if (!lastResult) return;
            buildShareCard(lastResult);
            shareModal.classList.remove('hidden');
        });
    }
    var shareClose = document.getElementById('shareClose');
    if (shareClose && shareModal) {
        shareClose.addEventListener('click', function () { shareModal.classList.add('hidden'); });
    }

    var challengeBtn = document.getElementById('challengeBtn');
    if (challengeBtn && lastResult) {
        challengeBtn.addEventListener('click', function () {
            var ids = (lastResult.review || []).map(function (r) { return r.question_id; });
            QuizAPI.post('api/challenges.php', { question_ids: ids })
                .then(function (res) {
                    var url = res.url;
                    prompt('Share this link for a 1v1 challenge:', url);
                })
                .catch(function (err) { alert(err.message); });
        });
    }

    function loadQuiz() {
        clearInterval(state.timerId);
        state.answers = {};
        state.currentIndex = 0;
        state.elapsed = 0;
        state.submitted = false;
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Quiz';

        showSection(elLoading);

        var url = 'api/questions.php?category=' + encodeURIComponent(categorySlug) +
            '&difficulty=' + encodeURIComponent(difficulty);

        QuizAPI.get(url)
            .then(function (res) {
                state.category = res.category;
                state.questions = res.questions || [];
                state.timeLimit = state.category.time_limit_seconds || 300;
                state.remaining = state.timeLimit;

                if (!state.questions.length) {
                    showError('No questions are available for this category yet.');
                    return;
                }

                elCategoryBadge.textContent = state.category.name;
                showSection(elPlay);
                renderQuestion();
                startTimer();
            })
            .catch(function (err) {
                showError(err.message);
            });
    }

    prevBtn.addEventListener('click', function () {
        if (state.currentIndex > 0) {
            state.currentIndex--;
            renderQuestion();
        }
    });

    nextBtn.addEventListener('click', function () {
        if (state.currentIndex < state.questions.length - 1) {
            state.currentIndex++;
            renderQuestion();
        }
    });

    submitBtn.addEventListener('click', function () {
        submitQuiz(false);
    });

    retryBtn.addEventListener('click', loadQuiz);

    // Keyboard shortcuts (A-D select, Enter next)
    document.addEventListener('keydown', function (e) {
        if (elPlay.classList.contains('hidden') || state.submitted) return;
        var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

        var key = e.key.toUpperCase();
        if (['A', 'B', 'C', 'D'].indexOf(key) !== -1) {
            selectOption(key);
        } else if (e.key === 'Enter' && state.currentIndex < state.questions.length - 1) {
            state.currentIndex++;
            renderQuestion();
        }
    });

    loadQuiz();
})();
