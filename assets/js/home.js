(function () {
    var container = document.getElementById('homeCategories');
    if (!container) return;

    function renderFallback(msg) {
        container.innerHTML = '<div class="cat-card"><p>' + QuizAPI.escapeHtml(msg) + '</p></div>';
    }

    QuizAPI.get('api/categories.php')
        .then(function (res) {
            var cats = res.categories || [];
            if (!cats.length) {
                renderFallback('Categories will appear here once database/schema.sql is imported.');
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
        .catch(function () {
            renderFallback('Connect your MySQL database in config/db.php and import database/schema.sql to load categories.');
        });
})();
