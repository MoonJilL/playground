/**
 * Dungeon Escape — lightweight Web Audio synth.
 *
 * No binary audio assets and no autoplay: the context is only created after a
 * user gesture via unlock().
 */

export class DungeonAudio {
    constructor() {
        this.ctx = null;
        this.muted = false;
        this.lastCoinAt = 0;
        this.coinPitch = 0;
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

    tone(freq, durationSec, type = 'sine', volume = 0.06, delaySec = 0) {
        if (this.muted || !this.ctx || this.ctx.state !== 'running') {
            return;
        }

        try {
            const now = this.ctx.currentTime + delaySec;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(Math.max(20, freq), now);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume), now + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + durationSec);
            osc.connect(gain);
            gain.connect(this.ctx.destination);
            osc.start(now);
            osc.stop(now + durationSec + 0.03);
        } catch (_error) {
            // Audio must never interrupt the game.
        }
    }

    sweep(startFreq, endFreq, durationSec, type = 'sawtooth', volume = 0.05) {
        if (this.muted || !this.ctx || this.ctx.state !== 'running') {
            return;
        }

        try {
            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(Math.max(20, startFreq), now);
            osc.frequency.exponentialRampToValueAtTime(Math.max(20, endFreq), now + durationSec);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(volume, now + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + durationSec);
            osc.connect(gain);
            gain.connect(this.ctx.destination);
            osc.start(now);
            osc.stop(now + durationSec + 0.03);
        } catch (_error) {
            // Ignore.
        }
    }

    playStart() {
        this.unlock();
        this.tone(261.63, 0.12, 'triangle', 0.06, 0);
        this.tone(329.63, 0.12, 'triangle', 0.06, 0.1);
        this.tone(392.0, 0.2, 'triangle', 0.07, 0.2);
    }

    playCoin() {
        const now = Date.now();
        if (now - this.lastCoinAt > 1800) {
            this.coinPitch = 0;
        }
        this.lastCoinAt = now;
        this.coinPitch = Math.min(7, this.coinPitch + 1);
        const pitch = 740 + this.coinPitch * 45;
        this.tone(pitch, 0.07, 'square', 0.035, 0);
        this.tone(pitch * 1.35, 0.08, 'triangle', 0.03, 0.045);
    }

    playGem() {
        this.tone(660, 0.1, 'triangle', 0.06, 0);
        this.tone(880, 0.12, 'triangle', 0.06, 0.08);
        this.tone(1174, 0.18, 'sine', 0.07, 0.16);
    }

    playSlash() {
        this.sweep(760, 220, 0.1, 'sawtooth', 0.035);
        this.tone(180, 0.05, 'square', 0.02, 0);
    }

    playHit() {
        this.sweep(200, 70, 0.09, 'square', 0.045);
        this.tone(90, 0.08, 'sawtooth', 0.03, 0.01);
    }

    playHurt() {
        this.sweep(220, 90, 0.18, 'sawtooth', 0.06);
        this.tone(70, 0.16, 'square', 0.04, 0.02);
    }

    playDeath() {
        this.sweep(240, 45, 0.55, 'sawtooth', 0.06);
        this.tone(120, 0.3, 'triangle', 0.05, 0.1);
        this.tone(60, 0.4, 'sine', 0.05, 0.3);
    }

    playKey() {
        this.tone(523, 0.12, 'triangle', 0.07, 0);
        this.tone(659, 0.12, 'triangle', 0.07, 0.1);
        this.tone(784, 0.2, 'triangle', 0.08, 0.2);
        this.tone(1046, 0.24, 'sine', 0.06, 0.3);
    }

    playChest() {
        this.tone(330, 0.08, 'square', 0.035, 0);
        this.tone(392, 0.08, 'square', 0.035, 0.07);
        this.tone(523, 0.16, 'triangle', 0.06, 0.14);
    }

    playPotion() {
        this.tone(440, 0.08, 'sine', 0.05, 0);
        this.tone(554, 0.09, 'sine', 0.05, 0.07);
        this.tone(659, 0.14, 'sine', 0.05, 0.14);
    }

    playLevel() {
        [392, 523, 659, 784].forEach((frequency, index) => {
            this.tone(frequency, 0.16, 'triangle', 0.065, index * 0.09);
        });
    }

    playDenied() {
        this.tone(180, 0.08, 'square', 0.045, 0);
        this.tone(140, 0.1, 'square', 0.04, 0.08);
    }

    playAlert() {
        this.tone(880, 0.04, 'square', 0.02, 0);
        this.tone(660, 0.05, 'square', 0.02, 0.055);
    }

    playPause() {
        this.tone(330, 0.08, 'sine', 0.04, 0);
    }

    destroy() {
        if (this.ctx && typeof this.ctx.close === 'function') {
            this.ctx.close().catch(() => {});
            this.ctx = null;
        }
    }
}
