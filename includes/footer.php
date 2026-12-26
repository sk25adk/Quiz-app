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
    <button type="button" id="backToTop" class="back-to-top" aria-label="Back to top" title="Back to top">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
    </button>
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
                function syncThemeIcon() {
                    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    themeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                }
                themeBtn.addEventListener('click', function () {
                    var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                    var next = current === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-theme', next);
                    try { localStorage.setItem('theme', next); } catch (e) {}
                    syncThemeIcon();
                });
                syncThemeIcon();
            }
            var backToTop = document.getElementById('backToTop');
            if (backToTop) {
                var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                function toggleBackToTop() {
                    backToTop.classList.toggle('is-visible', window.scrollY > 400);
                }
                window.addEventListener('scroll', toggleBackToTop, { passive: true });
                window.addEventListener('resize', toggleBackToTop);
                toggleBackToTop();
                backToTop.addEventListener('click', function () {
                    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
                    var focusTarget = document.getElementById('mainContent');
                    if (focusTarget) {
                        focusTarget.setAttribute('tabindex', '-1');
                        focusTarget.focus({ preventScroll: true });
                    }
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
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/forms.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/recent.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/bookmarks.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/sound.js"></script>
    <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
        <?php foreach ($pageScripts as $src): ?>
            <script src="<?= e($src) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
