(function () {
    var app = document.getElementById('quizApp');
    if (!app) return;

    var categorySlug = app.getAttribute('data-category');
    var difficulty = app.getAttribute('data-difficulty') || 'all';

    var elLoading = document.getElementById('quizLoading');
    var elError = document.getElementById('quizError');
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
    var navigatorSummaryEl = document.getElementById('navigatorSummary');

    var prevBtn = document.getElementById('prevBtn');
    var nextBtn = document.getElementById('nextBtn');
    var submitBtn = document.getElementById('submitBtn');
    var retryBtn = document.getElementById('retryBtn');
    var flagBtn = document.getElementById('flagBtn');
    var flagReviewModal = document.getElementById('flagReviewModal');
    var flagReviewList = document.getElementById('flagReviewList');
    var flagReviewSummary = document.getElementById('flagReviewSummary');
    var flagReviewDone = document.getElementById('flagReviewDone');
    var reviewBtn = document.getElementById('reviewBtn');
    var reviewModal = document.getElementById('reviewModal');
    var reviewModalList = document.getElementById('reviewModalList');
    var reviewModalSummary = document.getElementById('reviewModalSummary');
    var reviewModalClose = document.getElementById('reviewModalClose');
    var reviewModalFilters = document.getElementById('reviewModalFilters');
    var reviewModalSubmit = document.getElementById('reviewModalSubmit');
    var reviewModalMode = 'review';
    var reviewModalFilter = 'all';
    var reviewSummaryEl = document.getElementById('reviewSummary');
    var reviewFlaggedEl = document.getElementById('reviewFlagged');
    var reviewTotalEl = document.getElementById('reviewTotal');
    var elFeedback = document.getElementById('questionFeedback');
    var elStudyMode = document.getElementById('studyMode');

    var state = {
        category: null,
        questions: [],
        answers: {},
        questionStarts: {},
        currentIndex: 0,
        timeLimit: 300,
        remaining: 300,
        elapsed: 0,
        timerId: null,
        submitted: false,
        dirty: false,
        flagged: {},
        feedback: {},
        studyMode: false,
    };
    var lastResult = null;

    var urlParams = new URLSearchParams(window.location.search);
    var missedMode = urlParams.get('missed') === '1';
    var fixedIds = urlParams.get('ids')
        ? urlParams.get('ids').split(',').map(function (v) { return parseInt(v, 10); }).filter(function (v) { return v > 0; })
        : null;

    function showSection(section) {
        [elLoading, elError, elPlay, elResults].forEach(function (el) {
            el.classList.add('hidden');
        });
        section.classList.remove('hidden');
    }

    function showError(msg, actions, title) {
        var defaultActions = [
            { label: 'Try again', onClick: loadQuiz },
            { label: 'Back to Dashboard', href: 'dashboard.php' }
        ];
        QuizUI.render(elError, {
            kind: 'error',
            title: title || 'Could not start quiz',
            message: msg || 'Something went wrong.',
            actions: actions || defaultActions
        });
        showSection(elError);
    }

    var lastWarn = -1;

    function startTimer() {
        clearInterval(state.timerId);
        lastWarn = -1;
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
        if (state.remaining <= 10) {
            elTimerDisplay.classList.add('danger');
            if (lastWarn !== 10) { lastWarn = 10; if (window.QuizSound) QuizSound.playTimeLow(); }
        } else if (state.remaining <= 30) {
            elTimerDisplay.classList.add('danger');
            if (lastWarn !== 30) { lastWarn = 30; if (window.QuizSound) QuizSound.playTimerWarning(); }
        } else if (state.remaining <= 60) {
            elTimerDisplay.classList.add('warning');
        }
    }

    function hasAnswer(q) {
        var value = state.answers[String(q.id)];
        return value !== undefined && value !== null && value !== '';
    }

    function renderDots() {
        var answeredCount = 0;
        var flaggedCount = 0;

        elDots.innerHTML = state.questions.map(function (q, idx) {
            var key = String(q.id);
            var answered = hasAnswer(q);
            var flagged = !!state.flagged[key];
            if (answered) answeredCount++;
            if (flagged) flaggedCount++;

            var classes = ['q-chip'];
            if (idx === state.currentIndex) classes.push('current');
            if (answered) classes.push('answered');
            if (flagged) classes.push('flagged');

            var status = flagged ? 'flagged' : (answered ? 'answered' : 'unanswered');
            var label = 'Question ' + (idx + 1) + ', ' + status;
            if (flagged && answered) label += ', answered';
            if (idx === state.currentIndex) label += ', current';

            return '<button type="button" class="' + classes.join(' ') + '" data-idx="' + idx + '" aria-label="' + QuizAPI.escapeHtml(label) + '">' +
                (idx + 1) +
            '</button>';
        }).join('');

        elDots.querySelectorAll('.q-chip').forEach(function (dot) {
            dot.addEventListener('click', function () {
                state.currentIndex = parseInt(dot.getAttribute('data-idx'), 10);
                renderQuestion();
            });
        });

        if (navigatorSummaryEl) {
            navigatorSummaryEl.textContent = answeredCount + ' answered • ' + flaggedCount + ' flagged';
        }
    }

    function updateFeedback() {
        if (!elFeedback) return;
        var q = state.questions[state.currentIndex];
        if (!q) return;
        if (!state.studyMode) {
            elFeedback.classList.add('hidden');
            elFeedback.innerHTML = '';
            return;
        }
        var answer = state.answers[String(q.id)];
        if (answer === undefined || answer === '') {
            elFeedback.classList.add('hidden');
            elFeedback.innerHTML = '';
            return;
        }
        if (state.feedback[String(q.id)]) {
            renderFeedback(state.feedback[String(q.id)]);
            return;
        }
        elFeedback.innerHTML = '<p class="feedback-msg">Checking…</p>';
        elFeedback.classList.remove('hidden');
        QuizAPI.post('api/check_answer.php', { question_id: q.id, answer: answer })
            .then(function (res) {
                state.feedback[String(q.id)] = res.result;
                renderFeedback(res.result);
            })
            .catch(function (err) {
                elFeedback.innerHTML = '<p class="feedback-msg">' + QuizAPI.escapeHtml(err.message) + '</p>';
            });
    }

    function renderFeedback(result) {
        if (!elFeedback) return;
        var cls = result.is_correct ? 'feedback-correct' : 'feedback-wrong';
        var label = result.is_correct ? 'Correct' : 'Not quite';
        var correctText = String(result.correct);
        elFeedback.className = 'feedback-box ' + cls;
        elFeedback.innerHTML =
            '<div class="feedback-verdict">' + label + '</div>' +
            '<div class="feedback-correct">Correct answer: <strong>' + QuizAPI.escapeHtml(correctText) + '</strong></div>' +
            (result.explanation ? '<div class="feedback-exp">' + QuizAPI.escapeHtml(result.explanation) + '</div>' : '');
        elFeedback.classList.remove('hidden');
    }

    function equalizeOptionHeights() {
        if (!elOptionsGrid) return;
        var buttons = elOptionsGrid.querySelectorAll('.option-btn');
        if (!buttons.length) return;

        buttons.forEach(function (btn) {
            btn.style.minHeight = '';
        });

        var maxHeight = 0;
        buttons.forEach(function (btn) {
            maxHeight = Math.max(maxHeight, btn.getBoundingClientRect().height);
        });

        if (maxHeight > 0) {
            buttons.forEach(function (btn) {
                btn.style.minHeight = maxHeight + 'px';
            });
        }
    }

    function renderQuestion() {
        var q = state.questions[state.currentIndex];
        var total = state.questions.length;
        if (!q) return;
        state.questionStarts[q.id] = Date.now();
        updateFeedback();

        var qType = q.question_type || 'mcq';
        elCounter.textContent = 'Question ' + (state.currentIndex + 1) + ' of ' + total;
        var answeredCount = Object.keys(state.answers).length;
        var progressPct = total > 0 ? Math.round((answeredCount / total) * 100) : 0;
        elProgressFill.style.width = progressPct + '%';
        elProgressFill.setAttribute('aria-valuenow', progressPct);
        if (reviewSummaryEl) reviewSummaryEl.textContent = 'Answered ' + answeredCount + ' of ' + total;
        if (reviewFlaggedEl) reviewFlaggedEl.textContent = 'Flagged ' + Object.keys(state.flagged).length;
        if (reviewTotalEl) reviewTotalEl.textContent = total;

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
                    '<button type="button" class="option-btn' + isSel + '" data-option="' + val + '" aria-pressed="' + (selected === val ? 'true' : 'false') + '">' +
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
                state.dirty = true;
                delete state.feedback[String(q.id)];
                renderDots();
                updateFeedback();
            });
        } else if (qType === 'multi') {
            var chosen = selected ? String(selected).split(',').filter(Boolean) : [];
            elOptionsGrid.innerHTML = '<p class="multi-hint">Select all that apply:</p>' +
                ['A', 'B', 'C', 'D'].map(function (k) {
                    var isSel = chosen.indexOf(k) !== -1 ? ' selected' : '';
                    return (
                        '<button type="button" class="option-btn' + isSel + '" data-option="' + k + '" aria-pressed="' + (chosen.indexOf(k) !== -1 ? 'true' : 'false') + '">' +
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
                    state.dirty = true;
                    delete state.feedback[String(q.id)];
                    renderQuestion();
                });
            });
        } else {
            var keys = ['A', 'B', 'C', 'D'];
            elOptionsGrid.innerHTML = keys.map(function (k) {
                var isSel = selected === k ? ' selected' : '';
                return (
                    '<button type="button" class="option-btn' + isSel + '" data-option="' + k + '" aria-pressed="' + (selected === k ? 'true' : 'false') + '">' +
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
        if (flagBtn) {
            var flagged = !!state.flagged[String(q.id)];
            flagBtn.textContent = flagged ? 'Unflag for review' : 'Flag for review';
            flagBtn.classList.toggle('flag-active', flagged);
        }

        renderDots();
        equalizeOptionHeights();
    }

    function selectOption(letter) {
        var q = state.questions[state.currentIndex];
        if (!q) return;
        state.answers[String(q.id)] = letter;
        state.dirty = true;
        delete state.feedback[String(q.id)];
        if (window.QuizSound) QuizSound.playClick();
        renderQuestion();
    }

    function submitQuiz(autoSubmitted, skipReview) {
        if (state.submitted) return;

        var flaggedCount = Object.keys(state.flagged).length;
        if (!autoSubmitted && !skipReview && flaggedCount > 0 && flagReviewModal) {
            openFlagReview();
            return;
        }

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
        QuizUI.setButtonLoading(submitBtn, true, { label: 'Submitting…' });

        // Include unanswered questions as empty string so all questions are graded
        var payloadAnswers = {};
        state.questions.forEach(function (q) {
            payloadAnswers[String(q.id)] = state.answers[String(q.id)] || '';
        });

        var answerTimes = {};
        state.questions.forEach(function (q) {
            var start = state.questionStarts[q.id];
            var answer = state.answers[String(q.id)];
            if (start && answer !== undefined && answer !== '') {
                answerTimes[q.id] = Math.max(0, Math.round((Date.now() - start) / 1000));
            }
        });

        QuizAPI.post('api/submit.php', {
            category: categorySlug,
            answers: payloadAnswers,
            answer_times: answerTimes,
            time_taken_seconds: state.elapsed,
            seed: state.seed,
        })
            .then(function (res) {
                var mapPromise = (window.Bookmarks && Bookmarks.getMap) ? Bookmarks.getMap() : Promise.resolve({});
                return mapPromise.then(function (bm) {
renderResults(res.result, bm);
                if (res.result.percentage >= 80 && window.QuizConfetti) QuizConfetti.trigger();
                if (window.Recent) {
                        Recent.add({
                            type: 'quiz',
                            title: res.result.category || 'Quiz',
                            meta: 'Category quiz',
                            score: res.result.score,
                            total: res.result.total_questions,
                            percentage: res.result.percentage,
                            time: res.result.time_taken_seconds,
                            created_at: new Date().toISOString()
                        });
                    }
                });
            })
            .catch(function (err) {
                state.submitted = false;
                showError(err.message);
            })
            .finally(function () {
                QuizUI.setButtonLoading(submitBtn, false);
            });
    }

    function renderResults(result, bookmarkedMap) {
        bookmarkedMap = bookmarkedMap || {};
        var pct = Math.round(result.percentage);
        if (window.QuizSound) {
            if (pct >= 80) QuizSound.playCorrect();
            else QuizSound.playWrong();
        }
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

        var pctEl = document.getElementById('sumPercentile');
        if (pctEl) {
            if (typeof result.percentile === 'number' && result.comparable_attempts > 0) {
                pctEl.textContent = Math.round(result.percentile) + '%';
            } else {
                pctEl.textContent = '—';
            }
        }

        var pmBtn = document.getElementById('practiceMissedBtn');
        if (pmBtn) {
            var missed = (result.review || []).filter(function (it) { return !it.is_correct; });
            if (missed.length) {
                pmBtn.classList.remove('hidden');
                pmBtn.textContent = 'Practice missed (' + missed.length + ')';
                pmBtn.onclick = function () {
                    window.location.href = 'quiz.php?category=' + encodeURIComponent(categorySlug) +
                        '&missed=1&ids=' + missed.map(function (it) { return it.question_id; }).join(',');
                };
            } else {
                pmBtn.classList.add('hidden');
                pmBtn.onclick = null;
            }
        }

        var certBtn = document.getElementById('certificateBtn');
        if (certBtn) {
            if (result.certificate_ready && result.attempt_id) {
                certBtn.classList.remove('hidden');
                if (result.certificate_code) {
                    certBtn.href = 'certificate.php?code=' + encodeURIComponent(result.certificate_code);
                } else {
                    certBtn.href = 'certificate.php?attempt=' + encodeURIComponent(result.attempt_id);
                }
            } else {
                certBtn.classList.add('hidden');
                certBtn.href = '#';
            }
        }

        var shareBtn = document.getElementById('shareLinkBtn');
        if (shareBtn) {
            if (result.attempt_id) {
                shareBtn.classList.remove('hidden');
                shareBtn.onclick = async function () {
                    shareBtn.disabled = true;
                    try {
                        var res = await QuizAPI.post('api/share.php', { attempt_id: result.attempt_id });
                        var url = res.url || '';
                        var text = (result.category || 'Quiz') + ': ' + result.score + '/' + result.total_questions + ' (' + Math.round(result.percentage) + '%)';
                        if (navigator.share) {
                            try {
                                await navigator.share({ title: 'QuizVerse result', text: text, url: url });
                                return;
                            } catch (err) {
                                if (err && err.name === 'AbortError') return;
                            }
                        }
                        try {
                            await navigator.clipboard.writeText(url);
                            showToast('Share link copied.', 'success');
                        } catch (err) {
                            window.prompt('Copy this share link:', url);
                        }
                    } catch (err) {
                        showToast(err.message || 'Could not create share link.', 'error');
                    } finally {
                        shareBtn.disabled = false;
                    }
                };
            } else {
                shareBtn.classList.add('hidden');
                shareBtn.onclick = null;
            }
        }

        if (result.gamification) {
            var g = result.gamification;
            if (g.leveled_up) {
                showToast('Level up! You are now level ' + g.level + '.', 'success');
            } else if (g.new_badges && g.new_badges.length && g.new_badges[0].name) {
                showToast('New badge unlocked: ' + g.new_badges[0].name, 'success');
            }
        }

        // Summary cards
        var total = result.total_questions || 0;
        var correct = result.score || 0;
        var incorrect = Math.max(0, total - correct);
        var passMark = 60;
        var passed = pct >= passMark;
        document.getElementById('sumScore').textContent = correct + ' / ' + total;
        document.getElementById('sumAccuracy').textContent = pct + '%';
        document.getElementById('sumTime').textContent = QuizAPI.formatTime(result.time_taken_seconds);
        document.getElementById('sumCorrect').textContent = correct;
        document.getElementById('sumIncorrect').textContent = incorrect;
        var badge = document.getElementById('passFailBadge');
        badge.className = 'pass-fail ' + (passed ? 'pass' : 'fail');
        badge.textContent = (passed ? '✓ Pass' : '✗ Fail') + ' (pass mark ' + passMark + '%)';
        badge.dataset.icon = passed ? '✓' : '✗';

        lastResult = result;

        var hero = document.getElementById('resultHero');
        if (hero) {
            hero.classList.toggle('result-pass', passed);
            hero.classList.toggle('result-fail', !passed);
        }

        var statusEl = document.getElementById('resultStatus');
        if (statusEl) {
            statusEl.textContent = passed
                ? 'You passed this quiz. ' + correct + ' of ' + total + ' correct (' + pct + '%).'
                : 'You did not pass this quiz. ' + incorrect + ' of ' + total + ' need review before your next attempt.';
        }

        var certHint = document.getElementById('certificateHint');
        if (certHint) {
            if (result.certificate_ready && result.attempt_id) {
                certHint.textContent = 'Your certificate is ready. Open it with the Certificate button above.';
            } else {
                certHint.textContent = 'Certificates unlock at 80% or higher. ' + (pct >= 80 ? '' : 'You are ' + Math.max(0, 80 - pct) + ' points away.');
            }
        }

        var printSummary = document.getElementById('resultPrintSummary');
        if (printSummary) {
            var completedAt = new Date();
            printSummary.innerHTML =
                '<p><strong>Result:</strong> ' + (passed ? 'Pass' : 'Fail') + ' (' + pct + '%)</p>' +
                '<p><strong>Category:</strong> ' + QuizAPI.escapeHtml(result.category) + '</p>' +
                '<p><strong>Score:</strong> ' + correct + ' / ' + total + '</p>' +
                '<p><strong>Accuracy:</strong> ' + pct + '%</p>' +
                '<p><strong>Time:</strong> ' + QuizAPI.formatTime(result.time_taken_seconds) + '</p>' +
                '<p><strong>Completed:</strong> ' + completedAt.toLocaleString() + '</p>';
        }
        var printDate = document.getElementById('printDate');
        if (printDate) printDate.textContent = new Date().toLocaleString();

        var progress = document.getElementById('reviewProgressBar');
        if (progress) progress.style.width = (total > 0 ? Math.round((correct / total) * 100) : 0) + '%';

        var correctCountEl = document.getElementById('reviewCorrectCount');
        if (correctCountEl) correctCountEl.textContent = correct;
        var incorrectCountEl = document.getElementById('reviewIncorrectCount');
        if (incorrectCountEl) incorrectCountEl.textContent = incorrect;

        var review = result.review || [];
        var incorrectItems = review.filter(function (it) { return !it.is_correct; });
        var correctItems = review.filter(function (it) { return it.is_correct; });

        function reviewItemHtml(entry) {
            var item = entry.item;
            var index = entry.index;
            var cls = item.is_correct ? 'correct' : 'wrong';
            var statusLabel = item.is_correct ? 'Correct' : 'Incorrect';
            var userAnswer = QuizRich.formatAnswerDisplay(item, item.selected_option);
            var correctAnswer = QuizRich.formatAnswerDisplay(item, item.correct_option);

            return (
                '<article class="review-item ' + cls + '">' +
                    '<div class="review-top">' +
                        '<span class="diff-pill diff-' + QuizAPI.escapeHtml(item.difficulty) + '">' +
                            'Q' + index + ' &bull; ' + QuizAPI.escapeHtml(item.difficulty) +
                        '</span>' +
                        '<span class="review-verdict" aria-hidden="true">' + (item.is_correct ? '✓' : '✗') + '</span>' +
                        '<span class="review-status">' + statusLabel + '</span>' +
                    '</div>' +
                    '<p class="review-q">' + QuizAPI.escapeHtml(item.question_text) + '</p>' +
                    QuizRich.renderMediaHtml(item) +
                    '<div class="review-answers">' +
                        '<div>Your answer: <strong class="' + (item.is_correct ? 'good' : 'bad') + '">' + QuizAPI.escapeHtml(userAnswer) + '</strong></div>' +
                        (item.is_correct ? '' : '<div>Correct answer: <strong class="good">' + QuizAPI.escapeHtml(correctAnswer) + '</strong></div>') +
                    '</div>' +
                    (item.explanation ? '<p class="review-exp">' + QuizAPI.escapeHtml(item.explanation) + '</p>' : '') +
                    '<button type="button" class="btn btn-ghost btn-sm report-btn" data-qid="' + (item.question_id || '') + '" data-qtext="' + QuizAPI.escapeHtml(item.question_text || '') + '">Report question</button>' +
                    '<button type="button" class="btn btn-ghost btn-sm bookmark-btn' + (bookmarkedMap[item.question_id] ? ' is-bookmarked' : '') + '" data-qid="' + (item.question_id || '') + '">' + (bookmarkedMap[item.question_id] ? 'Bookmarked' : 'Bookmark') + '</button>' +
                '</article>'
            );
        }

        function groupSection(id, title, subtitle, entries) {
            var head =
                '<div class="review-section-head">' +
                    '<div><h4>' + title + '</h4><p class="text-muted">' + subtitle + '</p></div>' +
                    '<span class="review-section-count">' + entries.length + '</span>' +
                '</div>';
            if (!entries.length) {
                return '<section class="review-section" id="' + id + '">' + head +
                    '<div class="review-empty">No questions in this section.</div></section>';
            }
            return '<section class="review-section" id="' + id + '">' + head +
                '<div class="review-list">' + entries.map(reviewItemHtml).join('') + '</div></section>';
        }

        var indexedReview = review.map(function (item, i) { return { item: item, index: i + 1 }; });
        var incorrectIndexed = indexedReview.filter(function (entry) { return !entry.item.is_correct; });
        var correctIndexed = indexedReview.filter(function (entry) { return entry.item.is_correct; });

        reviewList.innerHTML =
            groupSection('review-incorrect', 'Incorrect answers', 'Review the questions you missed before retrying.', incorrectIndexed) +
            groupSection('review-correct', 'Correct answers', 'A quick look at what you got right.', correctIndexed);

        reviewList.querySelectorAll('.report-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var qid = parseInt(btn.getAttribute('data-qid'), 10);
                var qtext = btn.getAttribute('data-qtext') || '';
                if (!qid) return;

                var overlay = document.createElement('div');
                overlay.className = 'modal';
                overlay.innerHTML =
                    '<div class="modal-card report-modal">' +
                        '<div class="report-head">' +
                            '<div class="report-head-icon" aria-hidden="true">⚠️</div>' +
                            '<div>' +
                                '<h3>Report question</h3>' +
                                '<p class="text-muted">Help us fix this question for everyone.</p>' +
                            '</div>' +
                        '</div>' +
                        '<div class="report-question">' + QuizAPI.escapeHtml(qtext) + '</div>' +
                        '<label class="field-label" for="reportReason">Reason</label>' +
                        '<select id="reportReason" class="select-control">' +
                            '<option value="wrong_answer">Wrong answer</option>' +
                            '<option value="typo">Typo / formatting</option>' +
                            '<option value="duplicate">Duplicate question</option>' +
                            '<option value="broken_media">Broken media / code</option>' +
                            '<option value="other">Other issue</option>' +
                        '</select>' +
                        '<label class="field-label" for="reportComment">Details (optional)</label>' +
                        '<textarea id="reportComment" class="input-control" rows="3" placeholder="Describe the issue…"></textarea>' +
                        '<div class="form-error hidden" id="reportError" role="alert"></div>' +
                        '<div class="modal-actions">' +
                            '<button type="button" class="btn btn-ghost" id="reportCancel">Cancel</button>' +
                            '<button type="button" class="btn btn-primary" id="reportSend">Submit report</button>' +
                        '</div>' +
                    '</div>';
                document.body.appendChild(overlay);

                var reasonSel = overlay.querySelector('#reportReason');
                var comment = overlay.querySelector('#reportComment');
                var errorBox = overlay.querySelector('#reportError');
                var sendBtn = overlay.querySelector('#reportSend');
                var settle;

                function close(result) {
                    overlay.removeEventListener('mousedown', onBackdrop);
                    overlay.remove();
                    if (settle) settle(result);
                }
                function onBackdrop(e) { if (e.target === overlay) close(null); }
                function showError(msg) {
                    errorBox.textContent = msg;
                    errorBox.classList.remove('hidden');
                }

                var promise = new Promise(function (resolve) {
                    settle = resolve;
                    overlay.addEventListener('mousedown', onBackdrop);
                    overlay.querySelector('#reportCancel').addEventListener('click', function () { close(null); });
                    sendBtn.addEventListener('click', function () {
                        errorBox.classList.add('hidden');
                        sendBtn.disabled = true;
                        var original = sendBtn.textContent;
                        sendBtn.textContent = 'Submitting…';
                        QuizAPI.post('api/reports.php', {
                            question_id: qid,
                            reason: reasonSel.value,
                            comment: comment.value.trim()
                        }).then(function () {
                            // Success view (no alert)
                            overlay.querySelector('.modal-card').innerHTML =
                                '<div class="report-head report-success">' +
                                    '<div class="report-head-icon" aria-hidden="true">✅</div>' +
                                    '<div>' +
                                        '<h3>Thanks for flagging this!</h3>' +
                                        '<p class="text-muted">The question has been sent to our review team.</p>' +
                                    '</div>' +
                                '</div>' +
                                '<div class="modal-actions">' +
                                    '<button type="button" class="btn btn-primary" id="reportDone">Done</button>' +
                                '</div>';
                            showToast('Question reported for review', 'success');
                            overlay.querySelector('#reportDone').addEventListener('click', function () { close({ done: true }); });
                        }).catch(function (err) {
                            sendBtn.disabled = false;
                            sendBtn.textContent = original;
                            showError(err.message || 'Could not submit report. Please try again.');
                        });
                    });
                    reasonSel.focus();
                });

                promise.then(function (res) {
                    if (res && res.done) {
                        // modal already closed by Done button
                    }
                });
            });
        });

        reviewList.querySelectorAll('.bookmark-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var qid = parseInt(btn.getAttribute('data-qid'), 10);
                if (!qid) return;
                Bookmarks.toggle(qid, btn, { onChange: function (now) { bookmarkedMap[qid] = now; } });
            });
        });

        var backToTop = document.getElementById('reviewBackToTop');
        if (backToTop) backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        var reviewScroll = document.getElementById('reviewScroll');
        var reviewScrollProgress = document.getElementById('reviewScrollProgress');
        function updateReviewScroll() {
            if (!reviewScroll) return;
            var max = reviewScroll.scrollHeight - reviewScroll.clientHeight;
            var pct = max > 0 ? Math.round((reviewScroll.scrollTop / max) * 100) : 100;
            if (reviewScrollProgress) reviewScrollProgress.style.width = pct + '%';
            reviewScroll.classList.toggle('review-scroll--at-top', reviewScroll.scrollTop <= 1);
            reviewScroll.classList.toggle('review-scroll--at-bottom', reviewScroll.scrollTop >= max - 1);
        }
        if (reviewScroll) {
            reviewScroll.addEventListener('scroll', updateReviewScroll, { passive: true });
            updateReviewScroll();
        }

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
                .catch(function (err) { showToast(err.message, 'error'); });
        });
    }

    var printResultsBtn = document.getElementById('printResultsBtn');
    if (printResultsBtn) printResultsBtn.addEventListener('click', function () { window.print(); });
    var emailResultsBtn = document.getElementById('emailResultsBtn');
    if (emailResultsBtn) emailResultsBtn.addEventListener('click', function () {
        if (!lastResult) return;
        emailResultsBtn.disabled = true;
        var original = emailResultsBtn.textContent;
        emailResultsBtn.textContent = 'Sending…';
        QuizAPI.post('api/results_email.php', { result: lastResult, source: 'quiz' })
            .then(function (res) {
                showToast(res.message || 'Results emailed.', 'success');
                emailResultsBtn.textContent = original;
            })
            .catch(function (err) {
                showToast(err.message, 'error');
                emailResultsBtn.textContent = original;
            })
            .finally(function () { emailResultsBtn.disabled = false; });
    });

    function applyQuizResponse(res) {
        state.category = res.category;
        state.questions = res.questions || [];
        state.seed = res.seed || null;
        state.questionStarts = {};
        state.timeLimit = state.category.time_limit_seconds || 300;
        state.remaining = state.timeLimit;

        if (!state.questions.length) {
            showError('No questions are available for this category yet.', [
                { label: 'Back to Dashboard', href: 'dashboard.php' }
            ], 'No questions available');
            return;
        }

        elCategoryBadge.textContent = state.category.name;
        showSection(elPlay);
        renderQuestion();
        startTimer();
    }

    function loadQuiz() {
        clearInterval(state.timerId);
        state.answers = {};
        state.currentIndex = 0;
        state.elapsed = 0;
        state.submitted = false;
        state.flagged = {};
        state.feedback = {};
        QuizUI.setButtonLoading(submitBtn, false);

        showSection(elLoading);

        if (missedMode) {
            if (!categorySlug) {
                showError('Choose a category for missed-question practice.', [
                    { label: 'Browse categories', href: 'dashboard.php' }
                ], 'No category selected');
                return;
            }
            var mq = 'api/missed.php?limit=50&category=' + encodeURIComponent(categorySlug);
            QuizAPI.get(mq)
                .then(function (mres) {
                    var ids = (fixedIds && fixedIds.length) ? fixedIds : (mres.question_ids || []);
                    if (!ids.length) {
                        showError('No missed questions to practice yet. Finish a quiz and review your mistakes first.', [
                            { label: 'Back to Dashboard', href: 'dashboard.php' }
                        ], 'No missed questions');
                        return null;
                    }
                    return QuizAPI.get('api/questions.php?category=' + encodeURIComponent(categorySlug) + '&ids=' + ids.join(','));
                })
                .then(function (res) { if (res) applyQuizResponse(res); })
                .catch(function (err) { showError(err.message); });
            return;
        }

        QuizAPI.get('api/questions.php?category=' + encodeURIComponent(categorySlug) +
            '&difficulty=' + encodeURIComponent(difficulty))
            .then(applyQuizResponse)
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
        if (reviewModal) {
            openReview('submit');
        } else {
            submitQuiz(false);
        }
    });

    retryBtn.addEventListener('click', loadQuiz);

    // Unsaved-changes protection
    var leaveModal = document.getElementById('leaveModal');
    var leaveConfirm = document.getElementById('leaveConfirm');
    var leaveStay = document.getElementById('leaveStay');
    var pendingNav = null;

    function isQuizInProgress() {
        return !elPlay.classList.contains('hidden') && !state.submitted && state.questions.length > 0;
    }

    function hasUnsavedAnswers() {
        return isQuizInProgress() && Object.keys(state.answers).length > 0;
    }

    function openLeaveModal(href) {
        pendingNav = href || null;
        if (leaveModal) leaveModal.classList.remove('hidden');
    }

    function closeLeaveModal() {
        if (leaveModal) leaveModal.classList.add('hidden');
        pendingNav = null;
    }

    if (leaveStay) leaveStay.addEventListener('click', closeLeaveModal);
    if (leaveConfirm) leaveConfirm.addEventListener('click', function () {
        closeLeaveModal();
        if (pendingNav) window.location.href = pendingNav;
    });

    // Flag-for-review
    function openFlagReview() {
        if (!flagReviewModal) return;
        var ids = Object.keys(state.flagged);
        if (!ids.length) return;
        if (flagReviewSummary) {
            flagReviewSummary.textContent = ids.length + ' question(s) marked for review. Jump to any to revisit before submitting.';
        }
        if (flagReviewList) {
            flagReviewList.innerHTML = ids.map(function (id) {
                var idx = state.questions.findIndex(function (q) { return String(q.id) === id; });
                if (idx === -1) return '';
                var q = state.questions[idx];
                return (
                    '<div class="review-item">' +
                        '<div class="review-top">' +
                            '<span class="diff-pill">Q' + (idx + 1) + ' &bull; ' + QuizAPI.escapeHtml(q.difficulty) + '</span>' +
                        '</div>' +
                        '<p class="review-q">' + QuizAPI.escapeHtml(q.question_text) + '</p>' +
                        '<button type="button" class="btn btn-ghost btn-sm flag-jump" data-idx="' + idx + '">Go to question</button>' +
                    '</div>'
                );
            }).join('');
            flagReviewList.querySelectorAll('.flag-jump').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.currentIndex = parseInt(btn.getAttribute('data-idx'), 10);
                    flagReviewModal.classList.add('hidden');
                    renderQuestion();
                });
            });
        }
        flagReviewModal.classList.remove('hidden');
    }

    if (flagBtn) {
        flagBtn.addEventListener('click', function () {
            var q = state.questions[state.currentIndex];
            if (!q) return;
            var key = String(q.id);
            if (state.flagged[key]) delete state.flagged[key];
            else state.flagged[key] = true;
            renderQuestion();
        });
    }
    if (flagReviewDone) flagReviewDone.addEventListener('click', function () {
        if (flagReviewModal) flagReviewModal.classList.add('hidden');
    });
    var flagReviewSubmit = document.getElementById('flagReviewSubmit');
    if (flagReviewSubmit) flagReviewSubmit.addEventListener('click', function () {
        if (flagReviewModal) flagReviewModal.classList.add('hidden');
        submitQuiz(false, true);
    });

    // Review modal with filters and optional submit action
    function reviewItemHtml(q, idx) {
        var key = String(q.id);
        var answered = hasAnswer(q);
        var flagged = !!state.flagged[key];
        var isCurrent = idx === state.currentIndex;
        var status = flagged ? (answered ? 'Answered • Flagged' : 'Flagged') : (answered ? 'Answered' : 'Unanswered');
        var cls = flagged ? 'wrong' : (answered ? 'correct' : '');

        return (
            '<div class="review-item ' + cls + '">' +
                '<div class="review-top">' +
                    '<span class="diff-pill">Q' + (idx + 1) + ' &bull; ' + QuizAPI.escapeHtml(q.difficulty) + '</span>' +
                    '<span class="review-status">' + status + (isCurrent ? ' • Current' : '') + '</span>' +
                '</div>' +
                '<p class="review-q">' + QuizAPI.escapeHtml(q.question_text) + '</p>' +
                '<button type="button" class="btn btn-ghost btn-sm review-jump" data-idx="' + idx + '">Jump to question</button>' +
            '</div>'
        );
    }

    function renderReviewModalList(filter) {
        if (!reviewModalList) return;

        var items = state.questions.map(function (q, idx) {
            var key = String(q.id);
            var answered = hasAnswer(q);
            var flagged = !!state.flagged[key];

            if (filter === 'answered' && !answered) return '';
            if (filter === 'unanswered' && answered) return '';
            if (filter === 'flagged' && !flagged) return '';
            return reviewItemHtml(q, idx);
        }).join('');

        if (!items) {
            items = '<div class="review-empty">No questions in this filter.</div>';
        }

        reviewModalList.innerHTML = items;
        reviewModalList.querySelectorAll('.review-jump').forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.currentIndex = parseInt(btn.getAttribute('data-idx'), 10);
                if (reviewModal) reviewModal.classList.add('hidden');
                renderQuestion();
            });
        });
    }

    function buildReviewModalFilters(answered, unanswered, flagged) {
        if (!reviewModalFilters) return;

        var filters = [
            { key: 'all', label: 'All', count: state.questions.length },
            { key: 'answered', label: 'Answered', count: answered },
            { key: 'unanswered', label: 'Unanswered', count: unanswered },
            { key: 'flagged', label: 'Flagged', count: flagged }
        ];

        reviewModalFilters.innerHTML = filters.map(function (filter) {
            return '<button type="button" class="filter-chip' + (filter.key === reviewModalFilter ? ' active' : '') + '" data-filter="' + filter.key + '" aria-pressed="' + (filter.key === reviewModalFilter) + '">' +
                filter.label +
                '<span class="count">' + filter.count + '</span>' +
            '</button>';
        }).join('');

        reviewModalFilters.querySelectorAll('.filter-chip').forEach(function (btn) {
            btn.addEventListener('click', function () {
                reviewModalFilter = btn.getAttribute('data-filter');
                reviewModalFilters.querySelectorAll('.filter-chip').forEach(function (other) {
                    var active = other === btn;
                    other.classList.toggle('active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                renderReviewModalList(reviewModalFilter);
            });
        });
    }

    function openReview(mode) {
        if (!reviewModal) return;

        reviewModalMode = mode === 'submit' ? 'submit' : 'review';
        reviewModalFilter = 'all';

        var total = state.questions.length;
        var answered = state.questions.filter(hasAnswer).length;
        var unanswered = total - answered;
        var flagged = Object.keys(state.flagged).length;

        if (reviewModalTitle) {
            reviewModalTitle.textContent = reviewModalMode === 'submit' ? 'Review before submit' : 'Quiz Review';
        }
        if (reviewModalSummary) {
            reviewModalSummary.textContent = 'Answered ' + answered + ' of ' + total + ' • Unanswered ' + unanswered + ' • Flagged ' + flagged + '.';
        }
        if (reviewModalSubmit) {
            reviewModalSubmit.classList.toggle('hidden', reviewModalMode !== 'submit');
        }

        buildReviewModalFilters(answered, unanswered, flagged);
        renderReviewModalList('all');
        reviewModal.classList.remove('hidden');
    }

    if (reviewBtn) reviewBtn.addEventListener('click', function () {
        openReview('review');
    });
    if (reviewModalSubmit) reviewModalSubmit.addEventListener('click', function () {
        submitQuiz(false, true);
    });
    if (reviewModalClose) reviewModalClose.addEventListener('click', function () {
        if (reviewModal) reviewModal.classList.add('hidden');
    });

    if (elStudyMode) {
        elStudyMode.checked = !!state.studyMode;
        elStudyMode.addEventListener('change', function () {
            state.studyMode = elStudyMode.checked;
            state.feedback = {};
            updateFeedback();
        });
    }

    window.addEventListener('beforeunload', function (e) {
        if (hasUnsavedAnswers()) {
            e.preventDefault();
            e.returnValue = '';
            return '';
        }
    });

    document.addEventListener('click', function (e) {
        if (!hasUnsavedAnswers()) return;
        var el = e.target;
        var link = el && el.closest ? el.closest('a[href]') : null;
        if (!link) return;
        var href = link.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return;
        // Only intercept actual navigation away from the quiz page.
        if (href.indexOf('quiz.php') === 0 && href.indexOf('?') === -1) return;
        e.preventDefault();
        openLeaveModal(href);
    });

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

    var optionResizeTimer = null;
    window.addEventListener('resize', function () {
        if (optionResizeTimer) clearTimeout(optionResizeTimer);
        optionResizeTimer = setTimeout(function () {
            if (!elPlay.classList.contains('hidden') && !state.submitted) {
                equalizeOptionHeights();
            }
        }, 150);
    });

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () {
            equalizeOptionHeights();
        });
    }

    loadQuiz();
})();
