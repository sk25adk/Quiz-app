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
    var scrim = document.getElementById('navScrim');
    var closeBtn = document.getElementById('navClose');
    var mobileQuery = window.matchMedia('(max-width: 900px)');
    if (toggle && links) {
        function isOpen() { return links.classList.contains('open'); }
        function syncInert() {
            if (!mobileQuery.matches) {
                if ('inert' in links) links.inert = false;
                return;
            }
            if ('inert' in links) links.inert = !isOpen();
        }
        function openNav() {
            links.classList.add('open');
            toggle.setAttribute('aria-expanded', 'true');
            if (scrim) scrim.classList.add('show');
            document.body.classList.add('nav-drawer-open');
            syncInert();
            if (closeBtn) closeBtn.focus();
        }
        function closeNav(returnFocus) {
            links.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
            if (scrim) scrim.classList.remove('show');
            document.body.classList.remove('nav-drawer-open');
            syncInert();
            if (returnFocus && toggle) toggle.focus();
        }
        function trapFocus(e) {
            var focusables = Array.prototype.slice.call(links.querySelectorAll('a[href], button:not([disabled]), select, input, textarea'));
            if (!focusables.length) return;
            var first = focusables[0];
            var last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
        toggle.addEventListener('click', function () {
            if (isOpen()) closeNav(false);
            else openNav();
        });
        if (closeBtn) closeBtn.addEventListener('click', function () { closeNav(true); });
        links.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () { closeNav(false); });
        });
        document.addEventListener('click', function (e) {
            if (!isOpen()) return;
            if (scrim && e.target === scrim) { closeNav(true); return; }
            if (!links.contains(e.target) && !toggle.contains(e.target)) closeNav(false);
        });
        document.addEventListener('keydown', function (e) {
            if (!isOpen()) return;
            if (e.key === 'Escape') { e.preventDefault(); closeNav(true); }
            else if (e.key === 'Tab') trapFocus(e);
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900 && isOpen()) closeNav(false);
            syncInert();
        });
        syncInert();
    }
            var navbar = document.querySelector('.navbar');
            function updateNavbarScroll() {
                if (navbar) navbar.classList.toggle('is-scrolled', window.scrollY > 8);
            }
            window.addEventListener('scroll', updateNavbarScroll, { passive: true });
            window.addEventListener('resize', updateNavbarScroll);
            updateNavbarScroll();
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
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/api.js?v=2"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/state.js?v=2"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/i18n.js?v=2"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/rich-question.js?v=7"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/forms.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/recent.js?v=2"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/bookmarks.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/sound.js"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/confetti.js?v=2"></script>
    <script src="<?= e(isset($basePath) ? $basePath : '') ?>assets/js/shortcuts.js"></script>
    <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
        <?php foreach ($pageScripts as $src): ?>
            <script src="<?= e($src) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
