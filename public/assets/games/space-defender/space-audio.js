/**
 * Space Defender — lightweight Web Audio synth.
 *
 * No binary audio assets and no autoplay. The audio context is created only
 * after a user gesture (Start, joystick, fire, or keyboard).
 */

export class SpaceAudio {
    constructor() {
        this.ctx = null;
        this.master = null;
        this.muted = false;
        this.noiseBuffer = null;
        this.lastShootAt = 0;
        this.lastHitAt = 0;
        this.lastDownAt = 0;
    }

    setMuted(muted) {
        this.muted = Boolean(muted);
        if (this.master && this.ctx) {
            this.master.gain.setTargetAtTime(this.muted ? 0 : 0.5, this.ctx.currentTime, 0.01);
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

        if (this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
    }

    tone(freq, durationSec, type = 'sine', volume = 0.05, delaySec = 0) {
        if (this.muted || !this.ctx || !this.master || this.ctx.state !== 'running') {
            return;
        }

        try {
            const start = this.ctx.currentTime + delaySec;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(Math.max(20, freq), start);
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), start + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);
            osc.connect(gain);
            gain.connect(this.master);
            osc.start(start);
            osc.stop(start + durationSec + 0.03);
        } catch (_error) {
            // Audio must never interrupt gameplay.
        }
    }

    sweep(startFreq, endFreq, durationSec, type = 'sawtooth', volume = 0.045, delaySec = 0) {
        if (this.muted || !this.ctx || !this.master || this.ctx.state !== 'running') {
            return;
        }

        try {
            const start = this.ctx.currentTime + delaySec;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(Math.max(20, startFreq), start);
            osc.frequency.exponentialRampToValueAtTime(Math.max(20, endFreq), start + durationSec);
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), start + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);
            osc.connect(gain);
            gain.connect(this.master);
            osc.start(start);
            osc.stop(start + durationSec + 0.03);
        } catch (_error) {
            // Ignore.
        }
    }

    noise(durationSec, volume = 0.035, cutoff = 1400, delaySec = 0) {
        if (this.muted || !this.ctx || !this.master || this.ctx.state !== 'running') {
            return;
        }

        try {
            if (!this.noiseBuffer) {
                const length = Math.max(1, Math.floor(this.ctx.sampleRate * 0.45));
                this.noiseBuffer = this.ctx.createBuffer(1, length, this.ctx.sampleRate);
                const data = this.noiseBuffer.getChannelData(0);
                for (let index = 0; index < length; index += 1) {
                    data[index] = Math.random() * 2 - 1;
                }
            }

            const start = this.ctx.currentTime + delaySec;
            const source = this.ctx.createBufferSource();
            const filter = this.ctx.createBiquadFilter();
            const gain = this.ctx.createGain();
            source.buffer = this.noiseBuffer;
            filter.type = 'lowpass';
            filter.frequency.setValueAtTime(Math.max(120, cutoff), start);
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), start + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);
            source.connect(filter);
            filter.connect(gain);
            gain.connect(this.master);
            source.start(start);
            source.stop(start + durationSec + 0.03);
        } catch (_error) {
            // Ignore.
        }
    }

    playStart() {
        this.unlock();
        [261.63, 392, 523.25].forEach((frequency, index) => {
            this.tone(frequency, 0.16, 'triangle', 0.05, index * 0.09);
        });
    }

    playShoot() {
        const now = Date.now();
        if (now - this.lastShootAt < 42) {
            return;
        }
        this.lastShootAt = now;
        this.sweep(1080, 520, 0.06, 'square', 0.022);
    }

    playHit() {
        const now = Date.now();
        if (now - this.lastHitAt < 35) {
            return;
        }
        this.lastHitAt = now;
        this.tone(190, 0.035, 'square', 0.018);
    }

    playEnemyDown() {
        const now = Date.now();
        if (now - this.lastDownAt < 55) {
            return;
        }
        this.lastDownAt = now;
        this.sweep(240, 62, 0.2, 'sawtooth', 0.035);
        this.noise(0.14, 0.024, 900);
    }

    playPlayerHit() {
        this.sweep(220, 58, 0.34, 'sawtooth', 0.06);
        this.noise(0.24, 0.045, 620);
        this.tone(65, 0.28, 'sine', 0.045, 0.03);
    }

    playShieldHit() {
        this.sweep(920, 300, 0.14, 'triangle', 0.045);
        this.tone(1240, 0.08, 'sine', 0.024, 0.02);
    }

    playPower() {
        [660, 880, 1175].forEach((frequency, index) => {
            this.tone(frequency, 0.12, 'triangle', 0.055, index * 0.075);
        });
    }

    playWaveStart() {
        this.tone(220, 0.11, 'square', 0.028);
        this.tone(330, 0.14, 'triangle', 0.04, 0.1);
    }

    playWaveClear() {
        [392, 523, 659, 784].forEach((frequency, index) => {
            this.tone(frequency, 0.16, 'triangle', 0.055, index * 0.085);
        });
    }

    playGameOver() {
        [330, 247, 165, 110].forEach((frequency, index) => {
            this.tone(frequency, 0.24, 'triangle', 0.055, index * 0.12);
        });
        this.noise(0.4, 0.04, 420, 0.08);
    }

    playPause() {
        this.tone(330, 0.07, 'sine', 0.035);
    }

    destroy() {
        if (this.ctx && typeof this.ctx.close === 'function') {
            this.ctx.close().catch(() => {});
            this.ctx = null;
            this.master = null;
        }
        this.noiseBuffer = null;
    }
}
