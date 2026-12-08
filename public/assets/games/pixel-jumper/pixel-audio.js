/**
 * Pixel Jumper — tiny Web Audio synth.
 *
 * The context is created lazily on a user gesture. No binary assets are
 * shipped and nothing autoplays.
 */

export class PixelAudio {
    constructor() {
        this.ctx = null;
        this.muted = false;
        this.master = null;
        this.lastCoinAt = 0;
        this.coinStep = 0;
    }

    setMuted(muted) {
        this.muted = Boolean(muted);
        if (this.master) {
            this.master.gain.value = this.muted ? 0 : 0.5;
        }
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
                this.master = this.ctx.createGain();
                this.master.gain.value = 0.5;
                this.master.connect(this.ctx.destination);
            } catch (_error) {
                this.ctx = null;
                this.master = null;
                return;
            }
        }

        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
    }

    tone(freq, durationSec, type = 'square', volume = 0.06, delay = 0, slideTo = null) {
        if (this.muted || !this.ctx || !this.master) {
            return;
        }

        const now = this.ctx.currentTime + Math.max(0, delay);
        const duration = Math.max(0.03, durationSec);
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();

        osc.type = type;
        osc.frequency.setValueAtTime(Math.max(30, freq), now);
        if (slideTo !== null) {
            osc.frequency.exponentialRampToValueAtTime(Math.max(30, slideTo), now + duration);
        }

        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), now + 0.012);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

        osc.connect(gain);
        gain.connect(this.master);
        osc.start(now);
        osc.stop(now + duration + 0.02);
    }

    noise(durationSec, volume = 0.04, delay = 0) {
        if (this.muted || !this.ctx || !this.master) {
            return;
        }

        const sampleRate = this.ctx.sampleRate;
        const length = Math.max(1, Math.floor(sampleRate * durationSec));
        const buffer = this.ctx.createBuffer(1, length, sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < length; i += 1) {
            data[i] = (Math.random() * 2 - 1) * (1 - i / length);
        }

        const source = this.ctx.createBufferSource();
        const gain = this.ctx.createGain();
        source.buffer = buffer;
        gain.gain.value = volume;
        source.connect(gain);
        gain.connect(this.master);
        source.start(this.ctx.currentTime + Math.max(0, delay));
    }

    playJump() {
        this.tone(300, 0.14, 'square', 0.05, 0, 620);
        this.tone(520, 0.1, 'triangle', 0.03, 0.04, 760);
    }

    playCoin() {
        const now = performance.now();
        if (now - this.lastCoinAt > 500) {
            this.coinStep = 0;
        } else {
            this.coinStep = (this.coinStep + 1) % 6;
        }
        this.lastCoinAt = now;
        const notes = [880, 988, 1109, 1175, 1319, 1480];
        const base = notes[this.coinStep];
        this.tone(base, 0.075, 'square', 0.035);
        this.tone(base * 1.5, 0.11, 'triangle', 0.03, 0.055);
    }

    playGem() {
        [660, 880, 1175, 1568].forEach((freq, index) => {
            this.tone(freq, 0.12, 'triangle', 0.045, index * 0.055);
        });
    }

    playHeart() {
        this.tone(523, 0.1, 'sine', 0.05);
        this.tone(784, 0.16, 'sine', 0.045, 0.07);
        this.tone(1047, 0.18, 'triangle', 0.035, 0.14);
    }

    playStomp() {
        this.tone(190, 0.11, 'square', 0.055, 0, 70);
        this.noise(0.08, 0.025);
    }

    playHurt() {
        this.tone(240, 0.22, 'sawtooth', 0.055, 0, 90);
        this.noise(0.14, 0.03);
    }

    playFall() {
        this.tone(420, 0.32, 'triangle', 0.05, 0, 110);
        this.tone(210, 0.38, 'sine', 0.04, 0.1, 70);
    }

    playCheckpoint() {
        [523, 659, 784, 1047].forEach((freq, index) => {
            this.tone(freq, 0.16, 'triangle', 0.055, index * 0.075);
        });
    }

    playStage() {
        [523, 659, 784, 1047, 1319].forEach((freq, index) => {
            this.tone(freq, 0.2, 'triangle', 0.055, index * 0.085);
            this.tone(freq / 2, 0.22, 'sine', 0.02, index * 0.085);
        });
    }

    playVictory() {
        const notes = [523, 659, 784, 1047, 1319, 1568, 2093];
        notes.forEach((freq, index) => {
            this.tone(freq, 0.34, 'triangle', 0.05, index * 0.13);
            this.tone(freq * 0.5, 0.36, 'sine', 0.02, index * 0.13);
        });
    }

    playGameOver() {
        [440, 370, 311, 247].forEach((freq, index) => {
            this.tone(freq, 0.3, 'triangle', 0.05, index * 0.16);
        });
    }

    playPause() {
        this.tone(520, 0.08, 'square', 0.03);
        this.tone(392, 0.12, 'square', 0.025, 0.08);
    }

    playStart() {
        [392, 523, 659].forEach((freq, index) => {
            this.tone(freq, 0.14, 'triangle', 0.05, index * 0.07);
        });
    }

    playDenied() {
        this.tone(220, 0.1, 'square', 0.035);
        this.tone(180, 0.14, 'square', 0.03, 0.09);
    }

    destroy() {
        if (this.ctx) {
            try {
                this.ctx.close();
            } catch (_error) {
                // Ignore close errors during teardown.
            }
        }
        this.ctx = null;
        this.master = null;
    }
}
