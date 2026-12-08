/**
 * Brain Battle — lightweight Web Audio synth.
 *
 * No binary audio assets, no autoplay, no music loops. The AudioContext is
 * created only after an explicit user gesture and every effect is short.
 */

export class BrainAudio {
    constructor() {
        this.ctx = null;
        this.master = null;
        this.muted = false;
        this.noiseBuffer = null;
        this.lastTickAt = 0;
    }

    setMuted(muted) {
        this.muted = Boolean(muted);
        if (this.master && this.ctx) {
            this.master.gain.setTargetAtTime(this.muted ? 0 : 0.42, this.ctx.currentTime, 0.01);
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
                this.master.gain.value = 0.42;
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

    tone(freq, durationSec, type = 'sine', volume = 0.06, delaySec = 0, endFreq = null) {
        if (this.muted || !this.ctx || !this.master || this.ctx.state !== 'running') {
            return;
        }

        try {
            const start = this.ctx.currentTime + delaySec;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(Math.max(20, freq), start);
            if (endFreq !== null) {
                osc.frequency.exponentialRampToValueAtTime(Math.max(20, endFreq), start + durationSec);
            }
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), start + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);
            osc.connect(gain);
            gain.connect(this.master);
            osc.start(start);
            osc.stop(start + durationSec + 0.025);
        } catch (_error) {
            // Audio must never interrupt gameplay.
        }
    }

    noise(durationSec, volume = 0.025, cutoff = 1600, delaySec = 0) {
        if (this.muted || !this.ctx || !this.master || this.ctx.state !== 'running') {
            return;
        }

        try {
            if (!this.noiseBuffer) {
                const length = Math.max(1, Math.floor(this.ctx.sampleRate * 0.35));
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
            filter.frequency.setValueAtTime(Math.max(100, cutoff), start);
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), start + 0.008);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);
            source.connect(filter);
            filter.connect(gain);
            gain.connect(this.master);
            source.start(start);
            source.stop(start + durationSec + 0.02);
        } catch (_error) {
            // Ignore scheduling errors.
        }
    }

    playSelect() {
        this.unlock();
        this.tone(540, 0.05, 'square', 0.03, 0, 660);
    }

    playThemeStart() {
        this.unlock();
        [392, 523.25, 659.25, 783.99].forEach((freq, index) => {
            this.tone(freq, 0.15, 'triangle', 0.055, index * 0.06);
        });
    }

    playCountdown(step) {
        this.unlock();
        const freq = step <= 0 ? 880 : 440 + step * 55;
        this.tone(freq, step <= 0 ? 0.22 : 0.1, step <= 0 ? 'square' : 'triangle', 0.045, 0, step <= 0 ? 1046.5 : null);
    }

    playCorrect(streak = 1) {
        this.unlock();
        const root = 523.25 + Math.min(14, Math.max(0, streak - 1)) * 24;
        this.tone(root, 0.1, 'triangle', 0.07, 0, root * 1.18);
        this.tone(root * 1.25, 0.12, 'sine', 0.055, 0.055);
        this.tone(root * 1.5, 0.16, 'triangle', 0.045, 0.11);
    }

    playWrong() {
        this.unlock();
        this.tone(180, 0.14, 'sawtooth', 0.05, 0, 130);
        this.tone(140, 0.18, 'square', 0.035, 0.07, 100);
    }

    playTimeout() {
        this.unlock();
        [392, 329.63, 261.63, 196].forEach((freq, index) => {
            this.tone(freq, 0.16, 'triangle', 0.05, index * 0.09);
        });
    }

    playStreak(streak = 2) {
        this.unlock();
        const freq = Math.min(1568, 660 + streak * 35);
        this.tone(freq, 0.08, 'sine', 0.045, 0, freq * 1.2);
    }

    playMilestone() {
        this.unlock();
        [659.25, 830.61, 987.77, 1318.51].forEach((freq, index) => {
            this.tone(freq, 0.13, 'triangle', 0.065, index * 0.06);
        });
    }

    playChestRattle() {
        this.unlock();
        this.noise(0.08, 0.025, 1200, 0);
        this.noise(0.07, 0.022, 900, 0.12);
        this.noise(0.06, 0.02, 700, 0.24);
        this.tone(220, 0.06, 'square', 0.025, 0.3);
    }

    playChestOpen() {
        this.unlock();
        this.noise(0.18, 0.035, 2200, 0);
        this.tone(392, 0.2, 'triangle', 0.045, 0.02, 783.99);
        this.tone(523.25, 0.24, 'sine', 0.05, 0.08, 1046.5);
    }

    playSkillAcquired() {
        this.unlock();
        [523.25, 659.25, 783.99, 1046.5, 1318.51].forEach((freq, index) => {
            this.tone(freq, 0.18, 'triangle', 0.06, index * 0.05);
        });
    }

    playSkillActivated() {
        this.unlock();
        this.tone(880, 0.08, 'sine', 0.04, 0, 1174.66);
        this.tone(1174.66, 0.12, 'triangle', 0.035, 0.07);
    }

    playSecondChance() {
        this.unlock();
        this.tone(330, 0.12, 'triangle', 0.05, 0, 494);
        this.tone(494, 0.14, 'sine', 0.045, 0.08);
    }

    playFreeze() {
        this.unlock();
        this.tone(1046.5, 0.16, 'sine', 0.035, 0, 1568);
        this.tone(1318.51, 0.2, 'sine', 0.03, 0.08);
        this.noise(0.2, 0.015, 3200, 0);
    }

    playLifeLost() {
        this.unlock();
        this.tone(196, 0.18, 'sawtooth', 0.055, 0, 110);
        this.tone(98, 0.24, 'square', 0.04, 0.1, 65);
    }

    playGuardBlock() {
        this.unlock();
        this.tone(523.25, 0.09, 'square', 0.04, 0, 783.99);
        this.tone(783.99, 0.13, 'triangle', 0.04, 0.06);
    }

    playReviveOffered() {
        this.unlock();
        [392, 523.25, 659.25, 783.99, 1046.5].forEach((freq, index) => {
            this.tone(freq, 0.24, 'sine', 0.06, index * 0.09);
        });
    }

    playReviveSuccess() {
        this.unlock();
        [523.25, 659.25, 783.99, 1046.5, 1318.51, 1567.98].forEach((freq, index) => {
            this.tone(freq, 0.2, 'triangle', 0.065, index * 0.07);
        });
    }

    playGameOver() {
        this.unlock();
        [392, 349.23, 311.13, 261.63, 196].forEach((freq, index) => {
            this.tone(freq, 0.24, 'sawtooth', 0.045, index * 0.11);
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
            this.master = null;
            this.noiseBuffer = null;
        }
    }
}
