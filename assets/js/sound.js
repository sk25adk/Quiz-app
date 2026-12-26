(function () {
    var ctx = null;
    var enabled = true;
    try { enabled = localStorage.getItem('qv_sound') !== '0'; } catch (e) {}

    function ensure() {
        if (!ctx) {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return null;
            try { ctx = new AC(); } catch (e) { return null; }
        }
        if (ctx && ctx.state === 'suspended') { ctx.resume(); }
        return ctx;
    }

    function tone(freq, startOffset, duration, type, peak) {
        var c = ensure();
        if (!c) return;
        var t0 = c.currentTime + (startOffset || 0);
        var osc = c.createOscillator();
        var gain = c.createGain();
        osc.type = type || 'sine';
        osc.frequency.value = freq;
        gain.gain.setValueAtTime(0.0001, t0);
        gain.gain.exponentialRampToValueAtTime(peak || 0.05, t0 + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration);
        osc.connect(gain);
        gain.connect(c.destination);
        osc.start(t0);
        osc.stop(t0 + duration + 0.02);
    }

    function playClick() { if (!enabled) return; tone(900, 0, 0.05, 'sine', 0.035); }
    function playCorrect() {
        if (!enabled) return;
        tone(660, 0, 0.12, 'sine', 0.05);
        tone(880, 0.09, 0.16, 'sine', 0.05);
    }
    function playWrong() {
        if (!enabled) return;
        tone(220, 0, 0.18, 'sawtooth', 0.04);
        tone(180, 0.12, 0.22, 'sawtooth', 0.035);
    }
    function playTimerWarning() {
        if (!enabled) return;
        tone(440, 0, 0.12, 'square', 0.03);
    }
    function playTimeLow() {
        if (!enabled) return;
        tone(330, 0, 0.1, 'square', 0.035);
        tone(220, 0.12, 0.2, 'square', 0.035);
    }

    function syncButton() {
        var btn = document.getElementById('soundToggle');
        if (!btn) return;
        btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        btn.setAttribute('aria-label', enabled ? 'Mute sound effects' : 'Enable sound effects');
        btn.title = enabled ? 'Mute sound' : 'Enable sound';
    }

    function setEnabled(v) {
        enabled = !!v;
        try { localStorage.setItem('qv_sound', enabled ? '1' : '0'); } catch (e) {}
        syncButton();
        if (enabled) playClick();
    }

    var btn = document.getElementById('soundToggle');
    if (btn) {
        btn.addEventListener('click', function () { setEnabled(!enabled); });
        syncButton();
    }

    ['pointerdown', 'keydown'].forEach(function (ev) {
        document.addEventListener(ev, ensure, { once: true, passive: true });
    });

    window.QuizSound = {
        playClick: playClick,
        playCorrect: playCorrect,
        playWrong: playWrong,
        playTimerWarning: playTimerWarning,
        playTimeLow: playTimeLow,
        isEnabled: function () { return enabled; },
        setEnabled: setEnabled
    };
})();
