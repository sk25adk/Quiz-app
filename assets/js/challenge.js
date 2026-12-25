(function () {
    var api = window.QuizAPI;
    var token = new URLSearchParams(window.location.search).get('t');
    var loading = document.getElementById('challengeLoading');
    var errBox = document.getElementById('challengeError');
    var errMsg = document.getElementById('challengeErrorMsg');
    var play = document.getElementById('challengePlay');
    var results = document.getElementById('challengeResults');

    var questions = [];
    var index = 0;
    var answers = {};

    function show(el) {
        [loading, errBox, play, results].forEach(function (e) { e.classList.add('hidden'); });
        el.classList.remove('hidden');
    }

    function render() {
        if (index >= questions.length) {
            show(results);
            document.getElementById('chResultHeadline').textContent = 'Challenge complete!';
            var pct = Math.round((answers.score / questions.length) * 100);
            document.getElementById('chResultSummary').textContent =
                'You scored ' + answers.score + ' / ' + questions.length + ' (' + pct + '%).';
            return;
        }
        var q = questions[index];
        document.getElementById('chSender').textContent = 'Challenge from ' + q.sender_name;
        document.getElementById('chCounter').textContent = 'Question ' + (index + 1) + '/' + questions.length;
        document.getElementById('chQuestion').textContent = q.question_text;
        var opts = q.options || {};
        document.getElementById('chOptions').innerHTML = ['A', 'B', 'C', 'D'].map(function (k) {
            return '<button type="button" class="option-btn" data-key="' + k + '"><strong>' + k + '.</strong> ' + api.escapeHtml(opts[k] || '') + '</button>';
        }).join('');
        document.getElementById('chOptions').querySelectorAll('.option-btn').forEach(function (b) {
            b.addEventListener('click', function () {
                answers[q.id] = b.getAttribute('data-key');
                render();
            });
        });
        document.getElementById('chNext').textContent = index === questions.length - 1 ? 'Submit' : 'Next';
    }

    document.getElementById('chNext').addEventListener('click', function () {
        if (index >= questions.length) return;
        if (document.getElementById('chNext').textContent === 'Submit') {
            api.post('api/challenge_submit.php', { token: token, answers: answers })
                .then(function (res) {
                    answers.score = res.score;
                    render();
                })
                .catch(function (err) { alert(err.message); });
            return;
        }
        index++;
        render();
    });

    api.get('api/challenges.php?token=' + encodeURIComponent(token))
        .then(function (res) {
            questions = res.questions || [];
            if (!questions.length) throw new Error('No questions in this challenge.');
            questions.forEach(function (q) { q.sender_name = res.challenge.sender_name; });
            show(play);
            render();
        })
        .catch(function (err) {
            errMsg.textContent = err.message;
            show(errBox);
        });
})();
