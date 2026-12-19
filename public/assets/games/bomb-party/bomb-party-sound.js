/**
 * Bomb Party sound effects using Web Audio API (no external files).
 * Minimal, non-blocking, respects prefers-reduced-motion.
 */
const BombPartySound = (function() {
    let ctx = null;
    let enabled = true;
    let reducedMotion = false;

    function init() {
        if (ctx) return;
        try {
            ctx = new (window.AudioContext || window.webkitAudioContext)();
            reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        } catch (_) {
            enabled = false;
        }
    }

    function ensureCtx() {
        if (!ctx && enabled) init();
        return ctx;
    }

    function playTone(freq, duration, type = 'square', volume = 0.12) {
        const c = ensureCtx();
        if (!c || reducedMotion) return;
        if (c.state === 'suspended') c.resume().catch(() => {});
        const osc = c.createOscillator();
        const gain = c.createGain();
        osc.type = type;
        osc.frequency.value = freq;
        gain.gain.value = volume;
        gain.gain.exponentialRampToValueAtTime(0.001, c.currentTime + duration);
        osc.connect(gain).connect(c.destination);
        osc.start();
        osc.stop(c.currentTime + duration);
    }

    function playChord(freqs, duration, type = 'sine', volume = 0.08) {
        const c = ensureCtx();
        if (!c || reducedMotion) return;
        if (c.state === 'suspended') c.resume().catch(() => {});
        freqs.forEach(f => {
            const osc = c.createOscillator();
            const gain = c.createGain();
            osc.type = type;
            osc.frequency.value = f;
            gain.gain.value = volume;
            gain.gain.exponentialRampToValueAtTime(0.001, c.currentTime + duration);
            osc.connect(gain).connect(c.destination);
            osc.start();
            osc.stop(c.currentTime + duration);
        });
    }

    // Sound events
    return {
        enable() { enabled = true; },
        disable() { enabled = false; },

        // UI interactions
        click() { playTone(880, 0.06, 'square', 0.06); },
        hover() { playTone(1320, 0.04, 'sine', 0.03); },

        // Game events
        countdownTick() { playTone(523.25, 0.12, 'square', 0.1); },     // C5
        countdownGo() { playChord([659.25, 987.77, 1318.51], 0.25, 'sine', 0.07); }, // E5 B5 E6
        wordAccepted() { playChord([523.25, 659.25, 783.99], 0.3, 'sine', 0.08); },   // C5 E5 G5
        wordRejected() { playTone(220, 0.25, 'sawtooth', 0.1); },       // A3 - low buzz
        lifeLost() { playChord([174.61, 220, 293.66], 0.35, 'sawtooth', 0.1); },      // F3 A3 D4
        eliminated() { playChord([130.81, 164.81, 207.65], 0.5, 'sawtooth', 0.12); }, // C3 E3 G3
        turnStart() { playTone(440, 0.1, 'sine', 0.06); },              // A4
        matchWin() { playChord([659.25, 880, 1046.5, 1318.51], 0.6, 'sine', 0.07); }, // E5 A5 C6 E6
        matchLose() { playChord([196, 146.83], 0.5, 'sawtooth', 0.08); }, // G3 D3
        bombExplode() { playTone(80, 0.4, 'sawtooth', 0.15); },
        fuseWarning() { playTone(110, 0.15, 'square', 0.12); },         // A2
        rematch() { playChord([523.25, 659.25, 783.99, 1046.5], 0.4, 'sine', 0.07); },
    };
})();

// Export for use in game.js and bomb-party-view.js (ES module).
window.BombPartySound = BombPartySound;

export { BombPartySound };
