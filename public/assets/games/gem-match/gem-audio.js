export class GemAudio {
    constructor() {
        this.ctx = null;
        this.muted = false;
    }

    setMuted(muted) {
        this.muted = Boolean(muted);
    }

    unlock() {
        if (this.muted) {
            return;
        }
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) {
            return;
        }
        if (!this.ctx) {
            try {
                this.ctx = new AudioCtx();
            } catch (_error) {
                this.ctx = null;
                return;
            }
        }
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
    }

    tone(freq, durationSec, type = 'sine', volume = 0.08, delaySec = 0, endFreq = null) {
        if (this.muted || !this.ctx || this.ctx.state !== 'running') {
            return;
        }
        try {
            const start = this.ctx.currentTime + delaySec;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, start);
            if (endFreq !== null) {
                osc.frequency.exponentialRampToValueAtTime(Math.max(40, endFreq), start + durationSec);
            }
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(volume, start + 0.014);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);
            osc.connect(gain);
            gain.connect(this.ctx.destination);
            osc.start(start);
            osc.stop(start + durationSec + 0.025);
        } catch (_error) {
            // Safely ignore scheduling errors if browser suspends audio.
        }
    }

    playSelect() {
        this.unlock();
        this.tone(540, 0.055, 'sine', 0.045, 0, 620);
    }

    playSwap() {
        this.unlock();
        this.tone(360, 0.08, 'triangle', 0.06, 0, 520);
    }

    playInvalidSwap() {
        this.unlock();
        this.tone(240, 0.1, 'sawtooth', 0.05, 0, 175);
        this.tone(185, 0.11, 'sawtooth', 0.045, 0.08, 130);
    }

    playMatch(cascadeStep = 1, maxGroupLength = 3) {
        this.unlock();
        const scale = [523.25, 587.33, 659.25, 783.99, 880, 987.77, 1046.5];
        const base = scale[Math.min(scale.length - 1, Math.max(0, cascadeStep - 1))];
        this.tone(base, 0.11, 'triangle', 0.085, 0);
        this.tone(base * 1.25, 0.14, 'sine', 0.07, 0.05);
        if (maxGroupLength >= 4) {
            this.tone(base * 1.5, 0.18, 'triangle', 0.075, 0.1);
        }
    }

    playCascade(cascadeStep = 2) {
        this.unlock();
        const root = Math.min(1180, 560 + (cascadeStep - 1) * 95);
        this.tone(root, 0.09, 'sine', 0.065, 0, root * 1.25);
        this.tone(root * 1.33, 0.12, 'triangle', 0.06, 0.055);
    }

    playCombo(comboCount = 2) {
        this.unlock();
        const root = Math.min(1320, 660 + comboCount * 65);
        this.tone(root, 0.08, 'triangle', 0.07, 0);
        this.tone(root * 1.25, 0.1, 'sine', 0.075, 0.05);
        this.tone(root * 1.5, 0.14, 'sine', 0.07, 0.1);
    }

    playShuffle() {
        this.unlock();
        this.tone(392, 0.08, 'triangle', 0.06, 0);
        this.tone(493.88, 0.08, 'triangle', 0.06, 0.07);
        this.tone(587.33, 0.1, 'triangle', 0.06, 0.14);
    }

    playLevelComplete() {
        this.unlock();
        [523.25, 659.25, 783.99, 1046.5].forEach((freq, idx) => {
            this.tone(freq, 0.18, 'triangle', 0.085, idx * 0.08);
        });
    }

    playVictory() {
        this.unlock();
        [523.25, 659.25, 783.99, 1046.5, 1318.5].forEach((freq, idx) => {
            this.tone(freq, 0.22, 'triangle', 0.09, idx * 0.09);
        });
    }

    playGameOver() {
        this.unlock();
        [392, 349.23, 311.13, 261.63].forEach((freq, idx) => {
            this.tone(freq, 0.2, 'sawtooth', 0.055, idx * 0.11);
        });
    }

    destroy() {
        if (this.ctx) {
            try {
                this.ctx.close();
            } catch (_error) {
                // Ignore close errors.
            }
            this.ctx = null;
        }
    }
}
