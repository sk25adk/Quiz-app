<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, username, email, role, password_hash FROM users WHERE username = ? LIMIT 1');
$stmt->execute(['qvmobileadmin']);
$user = $stmt->fetch();
if (!$user || !password_verify('Mobile123!', $user['password_hash'])) {
    http_response_code(403);
    exit('Harness auth failed');
}
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['username'] = (string)$user['username'];
$_SESSION['email'] = (string)$user['email'];
$_SESSION['role'] = 'admin';
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Mobile harness</title>
<style>
    body { font-family: sans-serif; margin: 0; padding: 12px; background: #f3f4f6; }
    h1 { font-size: 18px; }
    .row { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .wrap { width: <?= (int)($_GET['w'] ?? 390) ?>px; flex: 0 0 auto; }
    iframe { width: 100%; height: 900px; border: 1px solid #888; display: block; }
    pre { background: #111; color: #0f0; padding: 12px; white-space: pre-wrap; }
</style>
</head>
<body>
<h1>Mobile harness <?= (int)($_GET['w'] ?? 390) ?></h1>
<div id="frames"></div>
<pre id="harnessResult">running</pre>
<script>
(function () {
    var pages = [
        'dashboard.php',
        'leaderboard.php',
        'profile.php',
        'public-profile.php?user=1',
        'quiz.php?category=html&difficulty=all',
        'modes.php',
        'admin/index.php',
        'admin/questions.php',
        'admin/users.php'
    ];
    var width = parseInt(new URLSearchParams(location.search).get('w') || '390', 10);
    var framesBox = document.getElementById('frames');
    var results = [];

    function waitFor(win, doc, select, timeout) {
        var start = Date.now();
        return new Promise(function (resolve, reject) {
            (function poll() {
                var el = doc.querySelector(select);
                if (el) return resolve(el);
                if (Date.now() - start > timeout) return reject(new Error('timeout ' + select));
                setTimeout(poll, 100);
            })();
        });
    }

    function inScroller(el) {
        var node = el.parentElement;
        while (node && node !== el.ownerDocument.body) {
            var cs = getComputedStyle(node);
            if ((cs.overflowX === 'auto' || cs.overflowX === 'scroll') && node.scrollWidth > node.clientWidth + 2) return true;
            node = node.parentElement;
        }
        return false;
    }

    function measure(doc, win) {
        var overflowX = doc.documentElement.scrollWidth - win.innerWidth;
        var small = [];
        doc.querySelectorAll('a,button,input,select,textarea,[role="button"],[role="link"]').forEach(function (el) {
            if (el.closest('#navLinks, #navScrim')) return;
            var r = el.getBoundingClientRect();
            if (r.width < 1 || r.height < 1) return;
            if (el.closest('.modal-backdrop')) return;
            if (el.offsetParent === null && getComputedStyle(el).position !== 'fixed') return;
            if (r.width < 44 || r.height < 44) {
                if ((el.tagName === 'INPUT' && /^(checkbox|radio)$/i.test(el.type)) && el.closest('label')) return;
                var label = (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 24);
                small.push(el.tagName.toLowerCase() + ':' + label + ':' + Math.round(r.width) + 'x' + Math.round(r.height));
            }
        });
        var overflowing = [];
        doc.querySelectorAll('body *').forEach(function (el) {
            if (el.closest('#navLinks, #navScrim')) return;
            var r = el.getBoundingClientRect();
            if (r.width < 2 || r.height < 2) return;
            if (el.closest('.modal-backdrop')) return;
            var cs = getComputedStyle(el);
            if (cs.position === 'fixed' || cs.position === 'absolute') return;
            if (r.right > win.innerWidth + 1 || r.left < -1) {
                if (inScroller(el)) return;
                if (el.scrollWidth > el.clientWidth + 2 && cs.overflowX === 'auto') return;
                overflowing.push({
                    tag: el.tagName.toLowerCase(),
                    cls: el.className && el.className.baseVal !== undefined ? el.className.baseVal : el.className,
                    id: el.id || '',
                    box: Math.round(r.left) + '-' + Math.round(r.right),
                    html: el.outerHTML.slice(0, 240)
                });
            }
        });
        var opts = doc.querySelectorAll('#optionsGrid .option-btn');
        var optionHeights = Array.from(opts).map(function (b) { return Math.round(b.getBoundingClientRect().height); });
        var next = doc.getElementById('nextBtn');
        var submit = doc.getElementById('submitBtn');
        var question = doc.getElementById('questionText');
        return {
            overflowX: overflowX,
            smallTargets: small,
            smallCount: small.length,
            overflowing: overflowing,
            overflowCount: overflowing.length,
            optionCount: opts.length,
            optionHeights: optionHeights,
            optionEqual: optionHeights.length > 1 ? Math.max.apply(null, optionHeights) - Math.min.apply(null, optionHeights) <= 1 : true,
            optionFont: optionHeights.length ? getComputedStyle(opts[0]).fontSize : null,
            questionFont: question ? getComputedStyle(question).fontSize : null,
            nextSize: next ? Math.round(next.getBoundingClientRect().width) + 'x' + Math.round(next.getBoundingClientRect().height) : null,
            submitSize: submit ? Math.round(submit.getBoundingClientRect().width) + 'x' + Math.round(submit.getBoundingClientRect().height) : null
        };
    }

    function testDrawer(doc, win) {
        var toggle = doc.getElementById('navToggle');
        if (!toggle) return Promise.resolve({ tested: false });
        return new Promise(function (resolve) {
            function state() {
                var links = doc.getElementById('navLinks');
                var scrim = doc.getElementById('navScrim');
                return {
                    open: !!(links && links.classList.contains('open')),
                    scrim: !!(scrim && scrim.classList.contains('show')),
                    linksVisible: !!(links && links.getBoundingClientRect().width > 0)
                };
            }
            toggle.click();
            setTimeout(function () {
                var opened = state();
                var close = doc.getElementById('navClose') || scrim;
                if (close) close.click();
                setTimeout(function () {
                    resolve({ tested: true, opened: opened, closed: state() });
                }, 350);
            }, 350);
        });
    }

    pages.forEach(function (page) {
        var wrap = document.createElement('div');
        wrap.className = 'wrap';
        wrap.style.width = width + 'px';
        var frame = document.createElement('iframe');
        frame.src = page;
        wrap.appendChild(frame);
        framesBox.appendChild(wrap);

        (function (frame, page) {
            frame.addEventListener('load', function () {
                try {
                    var doc = frame.contentDocument;
                    var win = frame.contentWindow;
                    waitFor(win, doc, 'body', 3000).then(function () {
                        return new Promise(function (r) { setTimeout(r, 3500); });
                    }).then(async function () {
                        var m = measure(doc, win);
                        m.drawer = await testDrawer(doc, win);
                        results.push({ page: page, width: width, m: m });
                        if (results.length === pages.length) {
                            document.getElementById('harnessResult').textContent = 'HARNESS_DONE ' + JSON.stringify(results);
                        }
                    }).catch(function (e) {
                        results.push({ page: page, width: width, error: e.message });
                        if (results.length === pages.length) {
                            document.getElementById('harnessResult').textContent = 'HARNESS_DONE ' + JSON.stringify(results);
                        }
                    });
                } catch (e) {
                    results.push({ page: page, width: width, error: 'access ' + e.message });
                    if (results.length === pages.length) {
                        document.getElementById('harnessResult').textContent = 'HARNESS_DONE ' + JSON.stringify(results);
                    }
                }
            });
        })(frame, page);
    });
})();
</script>
</body>
</html>