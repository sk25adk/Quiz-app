    </main>
    <footer class="footer">
        <div class="container footer-inner">
            <p>&copy; <?= date('Y') ?> <strong>QuizVerse</strong> — Built with PHP, MySQL, HTML, CSS &amp; JavaScript.</p>
            <div class="footer-links">
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>index.php">Home</a>
                <a href="<?= e(isset($basePath) ? $basePath : '') ?>leaderboard.php">Leaderboard</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?= e(isset($basePath) ? $basePath : '') ?>dashboard.php">Dashboard</a>
                <?php else: ?>
                    <a href="<?= e(isset($basePath) ? $basePath : '') ?>register.php">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </footer>
    <script>
        (function () {
            var toggle = document.getElementById('navToggle');
            var links = document.getElementById('navLinks');
            if (toggle && links) {
                toggle.addEventListener('click', function () {
                    var open = links.classList.toggle('open');
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }
            var themeBtn = document.getElementById('themeToggle');
            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    var root = document.documentElement;
                    var isLight = root.classList.toggle('theme-light');
                    try { localStorage.setItem('qv_theme', isLight ? 'light' : 'dark'); } catch (e) {}
                });
            }
            var langSel = document.getElementById('languageSelect');
            if (langSel && window.QuizI18n) {
                langSel.addEventListener('change', function () { window.QuizI18n.set(langSel.value); });
            }
            var skip = document.querySelector('.skip-link');
            if (skip) {
                skip.addEventListener('click', function (e) {
                    var target = document.getElementById('mainContent');
                    if (target) {
                        e.preventDefault();
                        target.focus();
                        target.scrollIntoView({ block: 'start' });
                    }
                });
            }
        })();
    </script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/api.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/i18n.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/rich-question.js"></script>
    <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
        <?php foreach ($pageScripts as $src): ?>
            <script src="<?= e($src) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
