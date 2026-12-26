(function () {
    var app = document.getElementById('modesApp');
    if (!app) return;

    var mode = app.getAttribute('data-mode') || 'practice';
    var lastResult = null;

    var MODE_INFO = {
        practice: {
            pill: 'Untimed Study',
            desc: 'Learn at your own pace with no countdown timer. Get instant feedback and explanations after every question.',
            btn: 'Start Practice',
            lbTitle: '',
        },
        survival: {
            pill: 'High Stakes',
            desc: 'Answer correctly to build your streak. Lose all your lives and the run ends immediately.',
            btn: 'Start Survival',
            lbTitle: 'Survival Top Streaks',
        },
        daily: {
            pill: 'Daily Reset',
            desc: 'Everyone plays the exact same 10 questions today. Beat the clock and climb today’s Daily Leaderboard.',
            btn: 'Start Daily Challenge',
            lbTitle: "Today's Daily Leaderboard",
        },
        custom: {
            pill: 'Custom Builder',
            desc: 'Mix multiple categories, pick your exact question count, difficulty level, and optional countdown timer.',
            btn: 'Launch Custom Quiz',
            lbTitle: '',
        },
        blitz: {
            pill: '60-Second Sprint',
            desc: 'Rapid-fire speed round! Every answer flashes instantly and auto-advances so you can rack up as many points as possible in 60 seconds.',
            btn: 'Start 60s Blitz',
            lbTitle: 'Blitz High Scores',
        },
    };

    var info = MODE_INFO[mode] || MODE_INFO.practice;

    var elSetup = document.getElementById('modeSetup');
    var elLoading = document.getElementById('modeLoading');
    var elPlay = document.getElementById('modePlay');
    var elResults = document.getElementById('modeResults');
    var elAlert = document.getElementById('modeAlert');
    var elConfig = document.getElementById('modeConfig');
    var elDailyInfo = document.getElementById('dailyInfo');
    var elCatChecks = document.getElementById('modeCategoryChecks');

    var elSetupLbWrap = document.getElementById('setupLeaderboardWrap');
    var elSetupLbTitle = document.getElementById('setupLbTitle');
    var elSetupLbBody = document.getElementById('setupLbBody');

    var elDiff = document.getElementById('modeDifficulty');
    var elLimit = document.getElementById('modeLimit');
    var elLives = document.getElementById('modeLives');
    var elTimer = document.getElementById('modeTimer');
    var startBtn = document.getElementById('startModeBtn');

    var elPlayCatBadge = document.getElementById('playCatBadge');
    var elPlayCounter = document.getElementById('playCounter');
    var elHudScore = document.getElementById('hudScore');
    var elHudLives = document.getElementById('hudLives');
    var elTimerDisplay = document.getElementById('playTimerDisplay');
    var elTimerText = document.getElementById('playTimerText');
    var elProgressWrap = document.getElementById('playProgressWrap');
    var elProgressFill = document.getElementById('playProgressFill');
    var elPlayDiff = document.getElementById('playDiff');
    var elPlayQuestion = document.getElementById('playQuestion');
    var elPlayMedia = document.getElementById('playMedia');
    var elPlayOptions = document.getElementById('playOptions');
    var elInstantFb = document.getElementById('instantFeedback');
    var elFbHeading = document.getElementById('fbHeading');
    var elFbText = document.getElementById('fbText');
    var elPlayDots = document.getElementById('playDots');

    var quitBtn = document.getElementById('playQuitBtn');
    var nextBtn = document.getElementById('playNextBtn');
    var finishBtn = document.getElementById('playFinishBtn');
    var replayBtn = document.getElementById('modeReplayBtn');

    var state = {
        questions: [],
        answers: {},
        checked: {},
        currentIndex: 0,
        score: 0,
        answeredCount: 0,
        livesAllowed: null,
        livesLeft: null,
        remaining: 0,
        elapsed: 0,
        timerId: null,
        busy: false,
        finished: false,
        metaLabel: '',
    };

    function showSection(el) {
        [elSetup, elLoading, elPlay, elResults].forEach(function (s) {
            s.classList.add('hidden');
        });
        el.classList.remove('hidden');
    }

    function showAlert(msg) {
        elAlert.textContent = msg;
        elAlert.classList.remove('hidden');
    }

    function hideAlert() {
        elAlert.classList.add('hidden');
        elAlert.textContent = '';
    }

    function renderLeaderboardRows(tbody, entries) {
        if (!entries || !entries.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="table-empty">No scores recorded yet. Be the first!</td></tr>';
            return;
        }
        tbody.innerHTML = entries.map(function (e) {
            var rCls = e.rank <= 3 ? ' rank-' + e.rank : '';
            var scoreText = (mode === 'daily') ? (e.best_score + ' / ' + e.total_answered) : e.best_score;
            return (
                '<tr>' +
                    '<td><span class="rank-badge' + rCls + '">' + e.rank + '</span></td>' +
                    '<td><strong>' + QuizAPI.escapeHtml(e.username) + '</strong></td>' +
                    '<td><span class="pct-pill pct-high">' + QuizAPI.escapeHtml(scoreText) + '</span></td>' +
                    '<td>' + QuizAPI.formatTime(e.best_time) + '</td>' +
                '</tr>'
            );
        }).join('');
    }

    function configureSetupUI() {
        document.getElementById('modePill').textContent = info.pill;
        document.getElementById('modeDesc').textContent = info.desc;
        startBtn.textContent = info.btn;

        var gLimit = document.getElementById('groupLimit');
        var gLives = document.getElementById('groupLives');
        var gTimer = document.getElementById('groupTimer');

        gLimit.classList.add('hidden');
        gLives.classList.add('hidden');
        gTimer.classList.add('hidden');
        elConfig.classList.remove('hidden');
        elDailyInfo.classList.add('hidden');
        elSetupLbWrap.classList.add('hidden');

        if (mode === 'practice') {
            gLimit.classList.remove('hidden');
        } else if (mode === 'survival') {
            gLives.classList.remove('hidden');
            elSetupLbWrap.classList.remove('hidden');
            elSetupLbTitle.textContent = info.lbTitle;
            loadModeLeaderboard('survival');
        } else if (mode === 'daily') {
            elConfig.classList.add('hidden');
            elDailyInfo.classList.remove('hidden');
            elSetupLbWrap.classList.remove('hidden');
            elSetupLbTitle.textContent = info.lbTitle;
            QuizAPI.get('api/modes.php?mode=daily')
                .then(function (res) {
                    document.getElementById('dailyDateLabel').textContent = 'Daily Challenge — ' + res.date;
                    var badge = document.getElementById('dailyStatusBadge');
                    if (res.played_today) {
                        badge.textContent = 'Played Today';
                        badge.className = 'status-pill status-disabled';
                    }
                    renderLeaderboardRows(elSetupLbBody, res.leaderboard);
                })
                .catch(function (err) {
                    showAlert(err.message);
                });
        } else if (mode === 'custom') {
            gLimit.classList.remove('hidden');
            gTimer.classList.remove('hidden');
        } else if (mode === 'blitz') {
            elSetupLbWrap.classList.remove('hidden');
            elSetupLbTitle.textContent = info.lbTitle;
            loadModeLeaderboard('blitz');
        }
    }

    function loadModeLeaderboard(target) {
        QuizAPI.get('api/modes.php?mode=leaderboard&target=' + encodeURIComponent(target))
            .then(function (res) {
                renderLeaderboardRows(elSetupLbBody, res.entries);
            })
            .catch(function () {
                elSetupLbBody.innerHTML = '<tr><td colspan="4" class="table-empty">Could not load leaderboard.</td></tr>';
            });
    }

    function loadCategoryCheckboxes() {
        QuizAPI.get('api/categories.php')
            .then(function (res) {
                var cats = res.categories || [];
                elCatChecks.innerHTML = cats.map(function (c) {
                    return (
                        '<label class="cat-check-chip">' +
                            '<input type="checkbox" value="' + c.id + '" data-name="' + QuizAPI.escapeHtml(c.name) + '">' +
                            '<span>' + QuizAPI.escapeHtml(c.name) + '</span>' +
                        '</label>'
                    );
                }).join('');
            })
            .catch(function () {
                elCatChecks.innerHTML = '<span class="table-sub">All active categories will be included.</span>';
            });
    }

    function getSelectedCategories() {
        var ids = [];
        var names = [];
        elCatChecks.querySelectorAll('input[type="checkbox"]:checked').forEach(function (cb) {
            ids.push(cb.value);
            names.push(cb.getAttribute('data-name'));
        });
        return { ids: ids, names: names };
    }

    function renderLives() {
        if (mode !== 'survival' || state.livesAllowed === null) {
            elHudLives.classList.add('hidden');
            return;
        }
        elHudLives.classList.remove('hidden');
        var hearts = '';
        for (var i = 0; i < state.livesAllowed; i++) {
            hearts += i < state.livesLeft ? '<span class="heart full">&#9829;</span>' : '<span class="heart empty">&#9825;</span>';
        }
        elHudLives.innerHTML = hearts;
    }

    function startTimer(seconds) {
        clearInterval(state.timerId);
        state.elapsed = 0;
        state._w30 = false;
        state._w15 = false;
        if (seconds > 0) {
            state.remaining = seconds;
            elTimerDisplay.classList.remove('hidden', 'warning', 'danger');
            elTimerText.textContent = QuizAPI.formatTime(state.remaining);
            state.timerId = setInterval(function () {
                if (state.finished) {
                    clearInterval(state.timerId);
                    return;
                }
                state.remaining--;
                state.elapsed++;
                elTimerText.textContent = QuizAPI.formatTime(state.remaining);
                elTimerDisplay.classList.remove('warning', 'danger');
                if (state.remaining <= 15) elTimerDisplay.classList.add('danger');
                else if (state.remaining <= 30) elTimerDisplay.classList.add('warning');

                if (state.remaining <= 30 && !state._w30) {
                    state._w30 = true;
                    if (window.QuizSound) QuizSound.playTimerWarning();
                }
                if (state.remaining <= 15 && !state._w15) {
                    state._w15 = true;
                    if (window.QuizSound) QuizSound.playTimeLow();
                }

                if (state.remaining <= 0) {
                    clearInterval(state.timerId);
                    finishMode();
                }
            }, 1000);
        } else {
            elTimerDisplay.classList.add('hidden');
            state.timerId = setInterval(function () {
                if (state.finished) {
                    clearInterval(state.timerId);
                    return;
                }
                state.elapsed++;
            }, 1000);
        }
    }

    function renderDots() {
        if (mode === 'survival' || mode === 'blitz') {
            elPlayDots.innerHTML = '';
            return;
        }
        elPlayDots.innerHTML = state.questions.map(function (q, idx) {
            var cls = ['q-dot'];
            if (idx === state.currentIndex) cls.push('active');
            if (state.answers[String(q.id)]) cls.push('answered');
            return '<button type="button" class="' + cls.join(' ') + '" data-idx="' + idx + '" aria-label="Question ' + (idx + 1) + '"></button>';
        }).join('');

        elPlayDots.querySelectorAll('.q-dot').forEach(function (dot) {
            dot.addEventListener('click', function () {
                state.currentIndex = parseInt(dot.getAttribute('data-idx'), 10);
                renderQuestion();
            });
        });
    }

    function renderQuestion() {
        var q = state.questions[state.currentIndex];
        var total = state.questions.length;
        if (!q) {
            finishMode();
            return;
        }

        var qType = q.question_type || 'mcq';
        elPlayCatBadge.textContent = q.category_name;
        elPlayDiff.textContent = q.difficulty + (qType !== 'mcq' ? ' • ' + QuizRich.typeLabel(qType) : '');
        elPlayDiff.className = 'diff-pill diff-' + q.difficulty;
        elPlayQuestion.textContent = q.question_text;

        if (elPlayMedia) {
            elPlayMedia.innerHTML = QuizRich.renderMediaHtml(q);
        }

        if (mode === 'blitz' || mode === 'survival') {
            elPlayCounter.textContent = 'Question #' + (state.currentIndex + 1);
            elProgressWrap.classList.add('hidden');
        } else {
            elPlayCounter.textContent = 'Question ' + (state.currentIndex + 1) + ' of ' + total;
            elProgressWrap.classList.remove('hidden');
            elProgressFill.style.width = Math.round(((state.currentIndex + 1) / total) * 100) + '%';
        }

        elHudScore.textContent = (mode === 'survival' ? 'Streak: ' : 'Score: ') + state.score;
        renderLives();

        var checkedInfo = state.checked[String(q.id)] || null;
        var selected = state.answers[String(q.id)] || '';
        var isBatch = (mode === 'daily' || mode === 'custom');

        if (qType === 'true_false') {
            elPlayOptions.innerHTML = ['TRUE', 'FALSE'].map(function (val) {
                var cls = 'option-btn';
                if (checkedInfo) {
                    if (val === checkedInfo.correct_option) cls += ' opt-correct';
                    else if (val === selected && !checkedInfo.is_correct) cls += ' opt-wrong';
                } else if (selected === val) {
                    cls += ' selected';
                }
                return (
                    '<button type="button" class="' + cls + '" data-option="' + val + '"' + (checkedInfo ? ' disabled' : '') + '>' +
                        '<span class="option-key">' + (val === 'TRUE' ? 'T' : 'F') + '</span>' +
                        '<span>' + (val === 'TRUE' ? 'True' : 'False') + '</span>' +
                    '</button>'
                );
            }).join('');
            elPlayOptions.querySelectorAll('.option-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    handleSelect(btn.getAttribute('data-option'));
                });
            });
        } else if (qType === 'short_answer') {
            elPlayOptions.innerHTML =
                '<div class="short-answer-wrap">' +
                    '<input type="text" class="select-control mono-input" id="modeShortInput" placeholder="Type your answer or code output…" value="' + QuizAPI.escapeHtml(selected) + '"' + (checkedInfo ? ' disabled' : '') + '>' +
                    (isBatch || checkedInfo ? '' : '<button type="button" class="btn btn-primary btn-sm" id="modeCheckShortBtn">Check Answer</button>') +
                '</div>';
            var sInp = document.getElementById('modeShortInput');
            if (isBatch) {
                sInp.addEventListener('input', function () {
                    if (sInp.value.trim() !== '') state.answers[String(q.id)] = sInp.value;
                    else delete state.answers[String(q.id)];
                    renderDots();
                });
            } else if (!checkedInfo) {
                var sBtn = document.getElementById('modeCheckShortBtn');
                if (sBtn) {
                    sBtn.addEventListener('click', function () {
                        if (sInp.value.trim() !== '') handleSelect(sInp.value.trim());
                    });
                }
            }
        } else if (qType === 'multi') {
            var chosen = selected ? String(selected).split(',').filter(Boolean) : [];
            var correctArr = checkedInfo ? String(checkedInfo.correct_option).split(',').filter(Boolean) : [];
            elPlayOptions.innerHTML = '<p class="multi-hint">Select all that apply:</p>' +
                ['A', 'B', 'C', 'D'].map(function (k) {
                    var cls = 'option-btn';
                    if (checkedInfo) {
                        if (correctArr.indexOf(k) !== -1) cls += ' opt-correct';
                        else if (chosen.indexOf(k) !== -1) cls += ' opt-wrong';
                    } else if (chosen.indexOf(k) !== -1) {
                        cls += ' selected';
                    }
                    return (
                        '<button type="button" class="' + cls + '" data-option="' + k + '"' + (checkedInfo ? ' disabled' : '') + '>' +
                            '<span class="option-key">' + k + '</span>' +
                            '<span>' + QuizAPI.escapeHtml(q.options[k]) + '</span>' +
                        '</button>'
                    );
                }).join('') +
                (!isBatch && !checkedInfo ? '<button type="button" class="btn btn-primary btn-sm" id="modeCheckMultiBtn" style="justify-self:start;">Check Answer</button>' : '');

            elPlayOptions.querySelectorAll('.option-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (checkedInfo) return;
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
            var mBtn = document.getElementById('modeCheckMultiBtn');
            if (mBtn) {
                mBtn.addEventListener('click', function () {
                    var val = state.answers[String(q.id)] || '';
                    if (val) handleSelect(val);
                });
            }
        } else {
            var keys = ['A', 'B', 'C', 'D'];
            elPlayOptions.innerHTML = keys.map(function (k) {
                var cls = 'option-btn';
                if (checkedInfo) {
                    if (k === checkedInfo.correct_option) cls += ' opt-correct';
                    else if (k === selected && !checkedInfo.is_correct) cls += ' opt-wrong';
                } else if (selected === k) {
                    cls += ' selected';
                }
                return (
                    '<button type="button" class="' + cls + '" data-option="' + k + '"' + (checkedInfo ? ' disabled' : '') + '>' +
                        '<span class="option-key">' + k + '</span>' +
                        '<span>' + QuizAPI.escapeHtml(q.options[k]) + '</span>' +
                    '</button>'
                );
            }).join('');

            elPlayOptions.querySelectorAll('.option-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    handleSelect(btn.getAttribute('data-option'));
                });
            });
        }

        // Show instant feedback for Practice / Survival when already checked
        if (checkedInfo && (mode === 'practice' || mode === 'survival')) {
            elInstantFb.className = 'instant-feedback ' + (checkedInfo.is_correct ? 'fb-good' : 'fb-bad');
            elFbHeading.textContent = checkedInfo.is_correct
                ? 'Correct!'
                : 'Incorrect — Correct answer is ' + checkedInfo.correct_option;
            elFbText.textContent = checkedInfo.explanation || '';
        } else {
            elInstantFb.classList.add('hidden');
        }

        var isLast = state.currentIndex >= total - 1;
        if (mode === 'blitz') {
            nextBtn.classList.add('hidden');
            finishBtn.classList.remove('hidden');
            finishBtn.textContent = 'End Round';
        } else if (mode === 'survival') {
            nextBtn.classList.toggle('hidden', !checkedInfo || state.livesLeft <= 0 || isLast);
            finishBtn.classList.toggle('hidden', !(isLast && checkedInfo) && !(state.livesLeft <= 0));
            finishBtn.textContent = 'See Results';
        } else {
            nextBtn.classList.toggle('hidden', isLast);
            finishBtn.classList.toggle('hidden', !isLast);
            finishBtn.textContent = mode === 'practice' ? 'Finish Study' : 'Submit Quiz';
        }

        renderDots();
    }

    function handleSelect(letter) {
        if (state.busy || state.finished) return;
        var q = state.questions[state.currentIndex];
        if (!q) return;
        var key = String(q.id);
        if (window.QuizSound) QuizSound.playClick();

        // Batch modes (daily, custom)
        if (mode === 'daily' || mode === 'custom') {
            state.answers[key] = letter;
            renderQuestion();
            return;
        }

        // Instant modes (practice, survival, blitz)
        if (state.checked[key]) return;
        state.busy = true;
        state.answers[key] = letter;

        QuizAPI.post('api/modes.php', {
            action: 'check',
            question_id: q.id,
            selected_option: letter,
            seed: state.seed,
        })
            .then(function (res) {
                state.checked[key] = res;
                state.answeredCount++;
                if (window.QuizSound) {
                    if (res.is_correct) QuizSound.playCorrect();
                    else QuizSound.playWrong();
                }
                if (res.is_correct) {
                    state.score++;
                } else if (mode === 'survival') {
                    state.livesLeft = Math.max(0, state.livesLeft - 1);
                }

                renderQuestion();

                if (mode === 'blitz') {
                    setTimeout(function () {
                        if (state.finished) return;
                        if (state.currentIndex < state.questions.length - 1) {
                            state.currentIndex++;
                            renderQuestion();
                        } else {
                            finishMode();
                        }
                    }, 260);
                } else if (mode === 'survival' && state.livesLeft <= 0) {
                    setTimeout(function () {
                        if (!state.finished) finishMode();
                    }, 950);
                }
            })
            .catch(function (err) {
                delete state.answers[key];
                showAlert(err.message);
                showSection(elSetup);
            })
            .finally(function () {
                state.busy = false;
            });
    }

    function finishMode() {
        if (state.finished) return;
        state.finished = true;
        clearInterval(state.timerId);

        var payload = {
            action: 'finish',
            mode: mode,
            seed: state.seed,
            time_taken_seconds: state.elapsed,
            meta_label: state.metaLabel,
            lives_allowed: state.livesAllowed,
        };

        if (mode === 'daily' || mode === 'custom') {
            var allAnswers = {};
            state.questions.forEach(function (q) {
                allAnswers[String(q.id)] = state.answers[String(q.id)] || '';
            });
            payload.answers = allAnswers;
        } else {
            payload.score = state.score;
            payload.total_answered = state.answeredCount;
        }

        QuizAPI.post('api/modes.php', payload)
            .then(async function (res) {
                var bm = (window.Bookmarks && Bookmarks.getMap) ? await Bookmarks.getMap() : {};
                renderResults(res.result, res.leaderboard, bm);
                if (res.result.percentage >= 80 && window.QuizConfetti) QuizConfetti.trigger();
                if (window.Recent) {
                    var titles = { practice: 'Practice', survival: 'Survival', daily: 'Daily Challenge', custom: 'Custom Quiz', blitz: 'Timed Blitz' };
                    Recent.add({
                        type: 'mode',
                        title: titles[mode] || mode,
                        meta: info.pill || 'Game mode',
                        score: res.result.score,
                        total: res.result.total_answered,
                        percentage: res.result.percentage,
                        time: res.result.time_taken_seconds,
                        created_at: new Date().toISOString()
                    });
                }
            })
            .catch(function (err) {
                showAlert(err.message);
                showSection(elSetup);
            });
    }

    function renderResults(result, leaderboard, bookmarkedMap) {
        bookmarkedMap = bookmarkedMap || {};
        lastResult = result;
        var ring = document.getElementById('modeScoreRing');
        var big = document.getElementById('modeResultBig');
        var headline = document.getElementById('modeResultHeadline');
        var summary = document.getElementById('modeResultSummary');

        if (mode === 'survival' || mode === 'blitz') {
            ring.style.setProperty('--pct', '100%');
            big.textContent = result.score;
            headline.textContent = mode === 'survival' ? 'Survival Run Ended!' : 'Time Up! Blitz Complete!';
            summary.textContent = mode === 'survival'
                ? 'You reached a streak of ' + result.score + ' correct answer(s) out of ' + result.total_answered + ' answered.'
                : 'You scored ' + result.score + ' correct answer(s) out of ' + result.total_answered + ' attempted in 60 seconds!';
        } else {
            var pct = Math.round(result.percentage);
            ring.style.setProperty('--pct', pct + '%');
            big.textContent = pct + '%';
            headline.textContent = pct >= 80 ? 'Awesome job!' : (pct >= 50 ? 'Solid run!' : 'Keep practicing!');
            summary.textContent = 'You got ' + result.score + ' out of ' + result.total_answered + ' correct.';
        }

        if (typeof result.percentile === 'number' && result.comparable_attempts > 0) {
            summary.textContent += ' · Better than ' + Math.round(result.percentile) + '% of ' + (info.pill || 'mode') + ' runs';
        }

        document.getElementById('modeResultMetaLabel').textContent = state.metaLabel || info.pill;
        document.getElementById('modeResultTime').textContent = 'Time: ' + QuizAPI.formatTime(result.time_taken_seconds);

        var lbWrap = document.getElementById('modeResultLbWrap');
        if (leaderboard && (mode === 'daily' || mode === 'survival' || mode === 'blitz')) {
            lbWrap.classList.remove('hidden');
            document.getElementById('modeResultLbTitle').textContent = info.lbTitle || 'Leaderboard';
            renderLeaderboardRows(document.getElementById('modeResultLbBody'), leaderboard);
        } else {
            lbWrap.classList.add('hidden');
        }

        var revWrap = document.getElementById('modeReviewWrap');
        var revList = document.getElementById('modeReviewList');
        if (result.review && result.review.length) {
            revWrap.classList.remove('hidden');
            revList.innerHTML = result.review.map(function (item, idx) {
                var cls = item.is_correct ? 'correct' : 'wrong';
                var userAns = QuizRich.formatAnswerDisplay(item, item.selected_option);
                var correctAns = QuizRich.formatAnswerDisplay(item, item.correct_option);
                var mediaHtml = QuizRich.renderMediaHtml(item);
                return (
                    '<article class="review-item ' + cls + '">' +
                        '<div class="review-top">' +
                            '<span class="diff-pill diff-' + QuizAPI.escapeHtml(item.difficulty) + '">Q' + (idx + 1) + ' &bull; ' + QuizAPI.escapeHtml(item.category_name) + '</span>' +
                            '<span class="review-status">' + (item.is_correct ? 'Correct' : 'Incorrect') + '</span>' +
                        '</div>' +
                        '<p class="review-q">' + QuizAPI.escapeHtml(item.question_text) + '</p>' +
                        (mediaHtml ? mediaHtml : '') +
                        '<div class="review-answers">' +
                            '<div>Your answer: <strong class="' + (item.is_correct ? 'good' : 'bad') + '">' + QuizAPI.escapeHtml(userAns) + '</strong></div>' +
                            (item.is_correct ? '' : '<div>Correct: <strong class="good">' + QuizAPI.escapeHtml(correctAns) + '</strong></div>') +
                        '</div>' +
                        (item.explanation ? '<p class="review-exp">' + QuizAPI.escapeHtml(item.explanation) + '</p>' : '') +
                        '<button type="button" class="btn btn-ghost btn-sm bookmark-btn' + (bookmarkedMap[item.question_id] ? ' is-bookmarked' : '') + '" data-qid="' + (item.question_id || '') + '">' + (bookmarkedMap[item.question_id] ? 'Bookmarked' : 'Bookmark') + '</button>' +
                    '</article>'
                );
            }).join('');

            revList.querySelectorAll('.bookmark-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var qid = parseInt(btn.getAttribute('data-qid'), 10);
                    if (!qid) return;
                    Bookmarks.toggle(qid, btn, { onChange: function (now) { bookmarkedMap[qid] = now; } });
                });
            });
        } else {
            revWrap.classList.add('hidden');
        }

        showSection(elResults);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function startMode() {
        hideAlert();
        showSection(elLoading);

        var params = new URLSearchParams();
        params.set('mode', mode);

        var selected = getSelectedCategories();
        if (selected.ids.length) {
            params.set('categories', selected.ids.join(','));
        }
        var diff = elDiff.value || 'all';
        params.set('difficulty', diff);

        if (mode === 'practice') {
            params.set('limit', String(parseInt(elLimit.value, 10) || 10));
        } else if (mode === 'survival') {
            params.set('lives', String(parseInt(elLives.value, 10) || 3));
        } else if (mode === 'custom') {
            params.set('limit', String(parseInt(elLimit.value, 10) || 10));
            params.set('timer', String(Math.max(0, parseInt(elTimer.value, 10) || 0)));
        }

        state.metaLabel = selected.names.length
            ? selected.names.join(', ')
            : 'All Categories';

        QuizAPI.get('api/modes.php?' + params.toString())
            .then(function (res) {
                state.questions = res.questions || [];
                state.seed = res.seed || null;
                state.answers = {};
                state.checked = {};
                state.currentIndex = 0;
                state.score = 0;
                state.answeredCount = 0;
                state.finished = false;
                state.busy = false;
                state.livesAllowed = res.lives || null;
                state.livesLeft = res.lives || null;

                if (!state.questions.length) {
                    showSection(elSetup);
                    showAlert('No questions found for this selection.');
                    return;
                }

                showSection(elPlay);
                renderQuestion();
                startTimer(res.timer || 0);
            })
            .catch(function (err) {
                showSection(elSetup);
                showAlert(err.message);
            });
    }

    startBtn.addEventListener('click', startMode);
    nextBtn.addEventListener('click', function () {
        if (state.currentIndex < state.questions.length - 1) {
            state.currentIndex++;
            renderQuestion();
        }
    });
    finishBtn.addEventListener('click', finishMode);
    quitBtn.addEventListener('click', function () {
        clearInterval(state.timerId);
        state.finished = true;
        showSection(elSetup);
        elSetupLbWrap.classList.toggle('hidden', !info.lbTitle);
    });
    replayBtn.addEventListener('click', startMode);

    var modePrintResultsBtn = document.getElementById('modePrintResultsBtn');
    if (modePrintResultsBtn) modePrintResultsBtn.addEventListener('click', function () { window.print(); });
    var modeEmailResultsBtn = document.getElementById('modeEmailResultsBtn');
    if (modeEmailResultsBtn) modeEmailResultsBtn.addEventListener('click', function () {
        if (!lastResult) return;
        modeEmailResultsBtn.disabled = true;
        var original = modeEmailResultsBtn.textContent;
        modeEmailResultsBtn.textContent = 'Sending…';
        QuizAPI.post('api/results_email.php', { result: lastResult, source: 'modes' })
            .then(function (res) {
                window.showToast(res.message || 'Results emailed.', 'success');
                modeEmailResultsBtn.textContent = original;
            })
            .catch(function (err) {
                window.showToast(err.message, 'error');
                modeEmailResultsBtn.textContent = original;
            })
            .finally(function () { modeEmailResultsBtn.disabled = false; });
    });

    document.addEventListener('keydown', function (e) {
        if (elPlay.classList.contains('hidden') || state.finished) return;
        var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
        var key = e.key.toUpperCase();
        if (['A', 'B', 'C', 'D'].indexOf(key) !== -1) {
            handleSelect(key);
        } else if (e.key === 'Enter' && !nextBtn.classList.contains('hidden')) {
            state.currentIndex++;
            renderQuestion();
        }
    });

    elSetupLbWrap.classList.add('hidden');
    loadCategoryCheckboxes();
    configureSetupUI();
})();
