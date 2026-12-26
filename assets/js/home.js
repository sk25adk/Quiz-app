(function () {
    var container = document.getElementById('homeCategories');
    if (!container) return;

    function renderError(err) {
        QuizUI.render(container, {
            kind: 'error',
            title: 'Could not load categories',
            message: err && err.message ? err.message : 'Check your database connection and try again.',
            actions: [{ label: 'Try again', onClick: load }]
        });
    }

    function load() {
        QuizAPI.get('api/categories.php')
            .then(function (res) {
                var cats = res.categories || [];
                if (!cats.length) {
                    QuizUI.render(container, {
                        kind: 'empty',
                        title: 'No categories yet',
                        message: 'Categories will appear here once they are added to the database.',
                        actions: [
                            { label: 'Refresh categories', onClick: load },
                            { label: 'Try a game mode', href: 'modes.php?mode=practice', variant: 'secondary' }
                        ]
                    });
                    return;
                }

                container.innerHTML = cats.map(function (cat) {
                    var mins = Math.round((cat.time_limit_seconds || 300) / 60);
                    return (
                        '<a class="cat-card" href="quiz.php?category=' + encodeURIComponent(cat.slug) + '"' +
                        ' style="--cat-color:' + QuizAPI.escapeHtml(cat.accent_color) + '">' +
                            '<div class="cat-top">' +
                                '<div class="cat-icon">' + QuizAPI.escapeHtml(cat.icon) + '</div>' +
                                '<span class="cat-count">' + cat.question_count + ' Questions</span>' +
                            '</div>' +
                            '<h3>' + QuizAPI.escapeHtml(cat.name) + '</h3>' +
                            '<p>' + QuizAPI.escapeHtml(cat.description) + '</p>' +
                            '<div class="cat-meta">' +
                                '<span>' + mins + ' min timer</span>' +
                                '<span>Start quiz &rarr;</span>' +
                            '</div>' +
                        '</a>'
                    );
                }).join('');
            })
            .catch(renderError);
    }

    load();
})();
