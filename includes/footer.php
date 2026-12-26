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
    <div id="shortcutsModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="shortcutsTitle">
      <div class="modal-card">
        <div class="modal-header"><h3 id="shortcutsTitle">Keyboard Shortcuts</h3></div>
        <div style="padding:1rem 1.25rem;">
          <ul style="margin:0;padding-left:1.2rem;line-height:1.8;">
            <li><kbd>1</kbd>–<kbd>4</kbd> — select answer</li>
            <li><kbd>Enter</kbd> — next / submit</li>
            <li><kbd>?</kbd> — toggle this help</li>
            <li><kbd>Esc</kbd> — close dialogs / leave</li>
          </ul>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-primary" data-shortcuts-close>Got it</button>
        </div>
      </div>
    </div>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/api.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/i18n.js?v=2"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/rich-question.js?v=7"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/forms.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/recent.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/bookmarks.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/sound.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/confetti.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/shortcuts.js"></script>
    <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
        <?php foreach ($pageScripts as $src): ?>
            <script src="<?= e($src) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
