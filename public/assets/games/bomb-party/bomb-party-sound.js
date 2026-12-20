/**
 * Bomb Party sound effects using Web Audio API (no external files).
 *
 * Audio is unlocked on the first user gesture (pointer/key/touch) because
 * browsers suspend AudioContext created outside a gesture. `prefers-reduced-motion`
 * only reduces visual motion; it must not mute the bomb sounds.
 */
const BombPartySound = (function() {
    let ctx = null;
    let enabled = true;
    let unlocked = false;

    function init() {
        if (ctx) return;
        try {
            const AudioCtor = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtor) {
                enabled = false;
                return;
            }
            ctx = new AudioCtor();
        } catch (_) {
            enabled = false;
        }
    }

    function ensureCtx() {
        if (!ctx && enabled) init();
        return ctx;
    }

    function resumeContext(c) {
        if (c.state === 'suspended') {
            c.resume().catch(() => {});
        }
    }

    /**
     * Must be called from a user-gesture event so desktop and mobile browsers
     * allow playback later from timers (fuse ticks and explosion).
     */
    function unlock() {
        const c = ensureCtx();
        if (!c) return;
        resumeContext(c);
        if (!unlocked) {
            try {
                // Silent buffer for older iOS Safari unlock behavior.
                const buffer = c.createBuffer(1, 1, 22050);
                const source = c.createBufferSource();
                source.buffer = buffer;
                source.connect(c.destination);
                source.start(0);
                unlocked = true;
            } catch (_) {
                unlocked = true;
            }
        }
    }

    if (typeof window !== 'undefined' && typeof window.addEventListener === 'function') {
        window.addEventListener('pointerdown', unlock, { passive: true, capture: true });
        window.addEventListener('touchstart', unlock, { passive: true, capture: true });
        window.addEventListener('keydown', unlock, { passive: true, capture: true });
    }

    function playTone(freq, duration, type = 'square', volume = 0.12) {
        const c = ensureCtx();
        if (!c) return;
        resumeContext(c);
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
        if (!c) return;
        resumeContext(c);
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

    /**
     * Noise burst + low sine sweep for a punchy bomb explosion.
     * Falls back gracefully when AudioBuffer creation is unavailable.
     */
    function playExplosion() {
        const c = ensureCtx();
        if (!c) return;
        resumeContext(c);
        const now = c.currentTime;

        try {
            const length = Math.max(1, Math.floor(c.sampleRate * 0.45));
            const buffer = c.createBuffer(1, length, c.sampleRate);
            const data = buffer.getChannelData(0);
            for (let i = 0; i < length; i++) {
                const decay = 1 - (i / length);
                data[i] = (Math.random() * 2 - 1) * decay * decay;
            }
            const src = c.createBufferSource();
            src.buffer = buffer;

            const filter = c.createBiquadFilter();
            filter.type = 'lowpass';
            filter.frequency.setValueAtTime(1400, now);
            filter.frequency.exponentialRampToValueAtTime(120, now + 0.42);

            const noiseGain = c.createGain();
            noiseGain.gain.setValueAtTime(0.3, now);
            noiseGain.gain.exponentialRampToValueAtTime(0.001, now + 0.45);

            src.connect(filter).connect(noiseGain).connect(c.destination);
            src.start(now);
            src.stop(now + 0.45);
        } catch (_) {
            // Ignore and rely on the low sweep below.
        }

        const osc = c.createOscillator();
        const gain = c.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(150, now);
        osc.frequency.exponentialRampToValueAtTime(38, now + 0.45);
        gain.gain.setValueAtTime(0.28, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.5);
        osc.connect(gain).connect(c.destination);
        osc.start(now);
        osc.stop(now + 0.5);
    }

    // Sound events
    return {
        enable() { enabled = true; },
        disable() { enabled = false; },
        unlock,
        getState() {
            const c = ensureCtx();
            return c ? c.state : 'unavailable';
        },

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
        bombExplode() { playExplosion(); },
        fuseTick(urgent = false) {
            if (urgent) {
                playTone(1046.5, 0.07, 'square', 0.11); // C6 urgent
            } else {
                playTone(659.25, 0.05, 'square', 0.075); // E5 tick
            }
        },
        fuseWarning() { this.fuseTick(true); },
        rematch() { playChord([523.25, 659.25, 783.99, 1046.5], 0.4, 'sine', 0.07); },
    };
})();

// Export for use in game.js and bomb-party-view.js (ES module).
window.BombPartySound = BombPartySound;

export { BombPartySound };
