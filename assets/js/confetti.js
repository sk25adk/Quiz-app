(function () {
    var enabled = true;
    try { enabled = localStorage.getItem('qv_confetti') !== '0'; } catch (e) {}
    var canvas = null, ctx = null, parts = [], raf = null, running = false;

    function ensureCanvas() {
        if (canvas) return true;
        canvas = document.createElement('canvas');
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.position = 'fixed';
        canvas.style.left = '0';
        canvas.style.top = '0';
        canvas.style.pointerEvents = 'none';
        canvas.style.zIndex = '9999';
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        document.body.appendChild(canvas);
        ctx = canvas.getContext('2d');
        resize();
        window.addEventListener('resize', resize);
        return true;
    }

    function resize() {
        if (!canvas) return;
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }

    function launch() {
        if (!ensureCanvas()) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        if (running) return;
        running = true;
        var colors = ['#6366f1', '#22d3ee', '#34d399', '#facc15', '#f472b6', '#a78bfa'];
        var count = window.innerWidth < 600 ? 80 : 140;
        for (var i = 0; i < count; i++) {
            parts.push({
                x: Math.random() * canvas.width,
                y: -20 - Math.random() * canvas.height * 0.4,
                w: 6 + Math.random() * 8,
                h: 8 + Math.random() * 10,
                vy: 1.5 + Math.random() * 2.5,
                vx: -1.2 + Math.random() * 2.4,
                rot: Math.random() * Math.PI,
                vr: -0.15 + Math.random() * 0.3,
                color: colors[Math.floor(Math.random() * colors.length)]
            });
        }
        if (raf) cancelAnimationFrame(raf);
        var start = performance.now();
        function frame(now) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (var i = parts.length - 1; i >= 0; i--) {
                var p = parts[i];
                p.x += p.vx; p.y += p.vy; p.rot += p.vr;
                if (p.y > canvas.height + 40) { parts.splice(i, 1); continue; }
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rot);
                ctx.fillStyle = p.color;
                ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                ctx.restore();
            }
            if (parts.length && now - start < 4000) {
                raf = requestAnimationFrame(frame);
            } else {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                parts = [];
                running = false;
                raf = null;
            }
        }
        raf = requestAnimationFrame(frame);
    }

    function stop() {
        if (raf) cancelAnimationFrame(raf);
        raf = null;
        parts = [];
        running = false;
        if (ctx && canvas) ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    function syncButton() {
        var btn = document.getElementById('confettiToggle');
        if (!btn) return;
        btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        btn.setAttribute('aria-label', enabled ? 'Turn confetti off' : 'Turn confetti on');
        btn.title = enabled ? 'Turn confetti off' : 'Turn confetti on';
    }

    var btn = document.getElementById('confettiToggle');
    if (btn) {
        btn.addEventListener('click', function () {
            enabled = !enabled;
            try { localStorage.setItem('qv_confetti', enabled ? '1' : '0'); } catch (e) {}
            syncButton();
            if (enabled) launch(); else stop();
        });
        syncButton();
    }

    window.QuizConfetti = {
        trigger: function () { if (enabled) launch(); },
        isEnabled: function () { return enabled; },
        setEnabled: function (v) {
            enabled = !!v;
            try { localStorage.setItem('qv_confetti', enabled ? '1' : '0'); } catch (e) {}
            syncButton();
            if (enabled) launch(); else stop();
        }
    };
})();