import { qs, on } from './dom.js';
import { prefersReducedMotion } from './motion.js';

const AUDIO_MUTE_STORAGE_KEY = 'pg_audio_muted';

function getBaseUrl() {
    return document.body?.dataset?.baseUrl || '';
}

function getCsrfToken() {
    const meta = qs('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
}

function getActivePlayer() {
    const id = (document.body?.dataset?.currentPlayerId || '').trim();
    const nickname = (document.body?.dataset?.currentPlayerNickname || '').trim();
    if (!id || !nickname) {
        return null;
    }
    return { id, nickname };
}

function readMutedPreference() {
    try {
        return window.localStorage.getItem(AUDIO_MUTE_STORAGE_KEY) === '1';
    } catch (_error) {
        return false;
    }
}

function writeMutedPreference(muted) {
    try {
        window.localStorage.setItem(AUDIO_MUTE_STORAGE_KEY, muted ? '1' : '0');
    } catch (_error) {
        // Ignore storage errors if localStorage is blocked.
    }
}

function formatHudTime(totalSeconds) {
    const secs = Math.max(0, Math.floor(totalSeconds));
    const mins = Math.floor(secs / 60);
    const rem = secs % 60;
    return `${String(mins).padStart(2, '0')}:${String(rem).padStart(2, '0')}`;
}

function formatReadableDuration(totalSeconds) {
    const secs = Math.max(0, Math.floor(totalSeconds));
    const mins = Math.floor(secs / 60);
    const rem = secs % 60;
    if (mins > 0) {
        return `${mins}m ${String(rem).padStart(2, '0')}s`;
    }
    return `${rem}s`;
}

export class PlaygroundGameBridge {
    constructor(root) {
        this.root = root;
        this.slug = root.dataset.gameSlug || '';
        this.title = root.dataset.gameTitle || 'Game';
        this.moduleUrl = root.dataset.moduleUrl || '';
        this.bestScore = Number(root.dataset.bestScore || 0);
        this.hasBest = root.dataset.hasBest === '1';

        this.state = 'loading';
        this.currentScore = 0;
        this.playNonce = null;
        this.activeElapsedMs = 0;
        this.lastTickTs = 0;
        this.timerInterval = null;
        this.muted = readMutedPreference();
        this.instance = null;
        this.lastSubmitPayload = null;
        this.isSubmitting = false;

        this.el = {
            host: qs('[data-game-host]', root),
            statusBadge: qs('[data-hud-status]'),
            hudScore: qs('[data-hud-score]', root),
            hudBest: qs('[data-hud-best]', root),
            hudTime: qs('[data-hud-time]', root),
            loadingOverlay: qs('[data-overlay-loading]', root),
            readyOverlay: qs('[data-overlay-ready]', root),
            pausedOverlay: qs('[data-overlay-paused]', root),
            readyIdentityNote: qs('[data-ready-identity-note]', root),
            readyError: qs('[data-ready-error]', root),
            startBtn: qs('[data-play-start]', root),
            resumeBtn: qs('[data-play-resume]', root),
            restartOverlayBtn: qs('[data-play-restart-overlay]', root),
            muteBtn: qs('[data-play-mute]'),
            muteLabel: qs('[data-mute-label]'),
            pauseBtn: qs('[data-play-pause]'),
            restartBtn: qs('[data-play-restart]'),
            gameoverBackdrop: qs('[data-play-gameover]', root),
            gameoverScore: qs('[data-gameover-score]', root),
            gameoverDuration: qs('[data-gameover-duration]', root),
            gameoverBest: qs('[data-gameover-best]', root),
            gameoverNewBest: qs('[data-gameover-new-best]', root),
            gameoverStatus: qs('[data-gameover-submit-status]', root),
            gameoverRetryBtn: qs('[data-gameover-retry]', root),
            playAgainBtn: qs('[data-play-again]', root),
        };

        this.cleanups = [];
    }

    async init() {
        this.syncMuteUI();
        this.bindShellEvents();
        this.setState('loading');

        if (!this.moduleUrl || !this.el.host) {
            this.showReadyError('Game module configuration is missing.');
            return;
        }

        try {
            const mod = await import(this.moduleUrl);
            if (typeof mod.mountGame !== 'function') {
                throw new Error('Game module does not export mountGame().');
            }

            this.instance = mod.mountGame(this.el.host, this, {
                slug: this.slug,
                title: this.title,
                bestScore: this.bestScore,
                muted: this.muted,
                reducedMotion: prefersReducedMotion(),
            });

            if (this.instance && typeof this.instance.setMuted === 'function') {
                this.instance.setMuted(this.muted);
            }
        } catch (err) {
            this.setState('ready');
            this.showReadyError(err instanceof Error ? err.message : 'Unable to load game module.');
        }
    }

    emit(eventName, payload = {}) {
        switch (eventName) {
            case 'gameReady':
                this.onGameReady();
                break;
            case 'gameStarted':
                this.onGameStarted();
                break;
            case 'scoreUpdated':
                this.onScoreUpdated(Number(payload.score ?? 0));
                break;
            case 'gamePaused':
                this.onGamePaused();
                break;
            case 'gameResumed':
                this.onGameResumed();
                break;
            case 'gameOver':
                this.onGameOver(payload);
                break;
            default:
                break;
        }
    }

    getElapsedSeconds() {
        let totalMs = this.activeElapsedMs;
        if (this.state === 'playing' && this.lastTickTs > 0) {
            totalMs += Math.max(0, performance.now() - this.lastTickTs);
        }
        return Math.max(1, Math.round(totalMs / 1000));
    }

    setState(nextState) {
        this.state = nextState;

        if (this.el.loadingOverlay) {
            this.el.loadingOverlay.hidden = nextState !== 'loading';
        }
        if (this.el.readyOverlay) {
            this.el.readyOverlay.hidden = nextState !== 'ready';
        }
        if (this.el.pausedOverlay) {
            this.el.pausedOverlay.hidden = nextState !== 'paused';
        }

        if (this.el.pauseBtn) {
            const canPauseOrResume = nextState === 'playing' || nextState === 'paused';
            this.el.pauseBtn.disabled = !canPauseOrResume;
            this.el.pauseBtn.textContent = nextState === 'paused' ? 'Resume' : 'Pause';
        }
        if (this.el.restartBtn) {
            this.el.restartBtn.disabled = nextState === 'loading' || nextState === 'ready';
        }

        const labelMap = {
            loading: ['Loading', 'badge--neutral'],
            ready: ['Ready', 'badge--primary'],
            playing: ['Playing', 'badge--accent'],
            paused: ['Paused', 'badge--secondary'],
            gameOver: ['Game Over', 'badge--secondary'],
            scoreSubmission: ['Saving Score', 'badge--primary'],
        };
        if (this.el.statusBadge && labelMap[nextState]) {
            const [text, badgeClass] = labelMap[nextState];
            this.el.statusBadge.textContent = text;
            this.el.statusBadge.className = `badge ${badgeClass}`;
        }
    }

    onGameReady() {
        if (this.state === 'loading') {
            this.setState('ready');
        }
    }

    onGameStarted() {
        this.lastTickTs = performance.now();
        this.startTimer();
        this.setState('playing');
    }

    onScoreUpdated(score) {
        const cleanScore = Math.max(0, Math.floor(Number.isFinite(score) ? score : 0));
        this.currentScore = cleanScore;
        if (this.el.hudScore) {
            this.el.hudScore.textContent = cleanScore.toLocaleString('en-US');
            if (window.gsap && !prefersReducedMotion()) {
                window.gsap.fromTo(
                    this.el.hudScore,
                    { scale: 1.15 },
                    { scale: 1, duration: 0.22, ease: 'power2.out', overwrite: 'auto' }
                );
            }
        }
    }

    onGamePaused() {
        if (this.state !== 'playing') {
            return;
        }
        if (this.lastTickTs > 0) {
            this.activeElapsedMs += Math.max(0, performance.now() - this.lastTickTs);
            this.lastTickTs = 0;
        }
        this.stopTimer();
        this.setState('paused');
    }

    onGameResumed() {
        if (this.state !== 'paused') {
            return;
        }
        this.lastTickTs = performance.now();
        this.startTimer();
        this.setState('playing');
    }

    async onGameOver(payload = {}) {
        if (this.state === 'gameOver' || this.state === 'scoreSubmission') {
            return;
        }

        if (this.lastTickTs > 0) {
            this.activeElapsedMs += Math.max(0, performance.now() - this.lastTickTs);
            this.lastTickTs = 0;
        }
        this.stopTimer();

        const finalScore = Math.max(0, Math.floor(Number(payload.score ?? this.currentScore ?? 0)));
        const elapsedSeconds = this.getElapsedSeconds();
        const durationSeconds = Math.max(
            1,
            Math.floor(Number.isFinite(Number(payload.durationSeconds)) ? Number(payload.durationSeconds) : elapsedSeconds)
        );

        this.currentScore = finalScore;
        if (this.el.hudScore) {
            this.el.hudScore.textContent = finalScore.toLocaleString('en-US');
        }
        if (this.el.hudTime) {
            this.el.hudTime.textContent = formatHudTime(durationSeconds);
        }

        this.setState('gameOver');
        this.openGameOverModal(finalScore, durationSeconds);

        await this.submitScore(finalScore, durationSeconds);
    }

    async startNewRun() {
        this.showReadyError('');
        if (this.el.startBtn) {
            this.el.startBtn.disabled = true;
            this.el.startBtn.classList.add('is-loading');
        }

        try {
            const hasIdentity = await this.ensurePlayerIdentity();
            if (!hasIdentity) {
                this.showReadyError('Please pick a nickname to start playing and save your scores.');
                return;
            }

            const nonce = await this.requestPlayNonce();
            this.playNonce = nonce;
            this.currentScore = 0;
            this.activeElapsedMs = 0;
            this.lastTickTs = 0;
            this.lastSubmitPayload = null;

            if (this.el.hudScore) {
                this.el.hudScore.textContent = '0';
            }
            if (this.el.hudTime) {
                this.el.hudTime.textContent = '00:00';
            }

            this.closeGameOverModal();

            if (this.instance && typeof this.instance.start === 'function') {
                this.instance.start();
            }
            this.onGameStarted();
        } catch (err) {
            this.setState('ready');
            this.showReadyError(err instanceof Error ? err.message : 'Unable to start play session.');
        } finally {
            if (this.el.startBtn) {
                this.el.startBtn.disabled = false;
                this.el.startBtn.classList.remove('is-loading');
            }
        }
    }

    async restartRun() {
        if (this.state === 'loading' || this.state === 'scoreSubmission') {
            return;
        }

        this.stopTimer();
        this.closeGameOverModal();

        if (this.el.restartBtn) {
            this.el.restartBtn.disabled = true;
        }

        try {
            const hasIdentity = await this.ensurePlayerIdentity();
            if (!hasIdentity) {
                this.setState('ready');
                this.showReadyError('Please pick a nickname to start playing.');
                return;
            }

            const nonce = await this.requestPlayNonce();
            this.playNonce = nonce;
            this.currentScore = 0;
            this.activeElapsedMs = 0;
            this.lastTickTs = 0;
            this.lastSubmitPayload = null;

            if (this.el.hudScore) {
                this.el.hudScore.textContent = '0';
            }
            if (this.el.hudTime) {
                this.el.hudTime.textContent = '00:00';
            }

            if (this.instance && typeof this.instance.restart === 'function') {
                this.instance.restart();
            } else if (this.instance && typeof this.instance.start === 'function') {
                this.instance.start();
            }

            this.onGameStarted();
        } catch (err) {
            this.setState('ready');
            this.showReadyError(err instanceof Error ? err.message : 'Unable to restart play session.');
        } finally {
            if (this.el.restartBtn) {
                this.el.restartBtn.disabled = false;
            }
        }
    }

    pause() {
        if (this.state !== 'playing') {
            return;
        }
        if (this.instance && typeof this.instance.pause === 'function') {
            this.instance.pause();
        }
        this.onGamePaused();
    }

    resume() {
        if (this.state !== 'paused') {
            return;
        }
        if (this.instance && typeof this.instance.resume === 'function') {
            this.instance.resume();
        }
        this.onGameResumed();
    }

    toggleMute() {
        this.muted = !this.muted;
        writeMutedPreference(this.muted);
        this.syncMuteUI();
        if (this.instance && typeof this.instance.setMuted === 'function') {
            this.instance.setMuted(this.muted);
        }
    }

    syncMuteUI() {
        if (this.el.muteBtn) {
            this.el.muteBtn.setAttribute('aria-pressed', this.muted ? 'true' : 'false');
        }
        if (this.el.muteLabel) {
            this.el.muteLabel.textContent = this.muted ? 'Muted' : 'Sound On';
        }
    }

    async ensurePlayerIdentity() {
        if (getActivePlayer() !== null) {
            return true;
        }

        return new Promise((resolve) => {
            let settled = false;

            const modalIsOpen = () => {
                const modal = qs('[data-nickname-modal]');
                return Boolean(modal && !modal.hidden);
            };

            const finish = (ok, afterClose = false) => {
                if (settled) {
                    return;
                }
                settled = true;
                offUpdated();
                offClosed();
                if (ok && afterClose) {
                    // Let the modal fade-out finish so gameplay never starts behind it.
                    window.setTimeout(() => resolve(true), 260);
                    return;
                }
                resolve(ok);
            };

            const offUpdated = on(document, 'pg:player-updated', (event) => {
                if (!event.detail || !event.detail.player) {
                    return;
                }
                // If the nickname modal is still open, wait for its close event so
                // the first run does not begin while the dialog is covering the stage.
                if (modalIsOpen()) {
                    return;
                }
                finish(true);
            });

            const offClosed = on(document, 'pg:nickname-modal-closed', (event) => {
                finish(Boolean(event.detail && event.detail.hasPlayer), true);
            });

            document.dispatchEvent(new CustomEvent('pg:open-nickname-modal', {
                detail: { trigger: this.el.startBtn },
            }));
        });
    }

    async requestPlayNonce() {
        const response = await fetch(`${getBaseUrl()}/api/play-sessions`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': getCsrfToken(),
            },
            body: JSON.stringify({
                game_slug: this.slug,
                _token: getCsrfToken(),
            }),
        });

        const data = await response.json().catch(() => null);
        if (!response.ok || !data || !data.ok || !data.play_nonce) {
            throw new Error(data && data.error ? String(data.error) : 'Could not initialize play session.');
        }

        return String(data.play_nonce);
    }

    async submitScore(score, durationSeconds) {
        if (this.isSubmitting) {
            return;
        }

        const nonce = this.playNonce;
        if (!nonce) {
            this.setSubmitStatus('danger', 'Missing play session token. Start a new run to record scores.');
            return;
        }

        this.lastSubmitPayload = { score, durationSeconds, nonce };
        this.isSubmitting = true;
        this.setState('scoreSubmission');
        this.setSubmitStatus('info', 'Saving score to your profile & leaderboard...');
        if (this.el.gameoverRetryBtn) {
            this.el.gameoverRetryBtn.hidden = true;
        }

        try {
            const response = await fetch(`${getBaseUrl()}/api/scores`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': getCsrfToken(),
                },
                body: JSON.stringify({
                    game_slug: this.slug,
                    score,
                    duration_seconds: durationSeconds,
                    play_nonce: nonce,
                    _token: getCsrfToken(),
                }),
            });

            const data = await response.json().catch(() => null);

            if (!response.ok || !data || !data.ok) {
                const msg = data && data.error ? String(data.error) : 'Failed to save score.';
                this.setSubmitStatus('danger', msg);
                // Only allow retry on transient network/5xx/429 where nonce may still remain or on network loss.
                if (this.el.gameoverRetryBtn && (response.status >= 500 || response.status === 429)) {
                    this.el.gameoverRetryBtn.hidden = false;
                } else {
                    this.playNonce = null;
                }
                this.setState('gameOver');
                return;
            }

            this.playNonce = null;
            this.lastSubmitPayload = null;

            const newBest = Number(data.personal_best ?? score);
            this.bestScore = Math.max(this.bestScore, newBest);
            this.hasBest = true;

            if (this.el.hudBest) {
                this.el.hudBest.textContent = this.bestScore.toLocaleString('en-US');
            }
            if (this.el.gameoverBest) {
                this.el.gameoverBest.textContent = this.bestScore.toLocaleString('en-US');
            }
            if (this.el.gameoverNewBest) {
                this.el.gameoverNewBest.hidden = !data.is_new_best;
            }

            this.setSubmitStatus(
                'success',
                data.is_new_best
                    ? 'Score saved! You set a new personal best on this game.'
                    : 'Score saved to your profile and the leaderboard.'
            );
            this.setState('gameOver');
        } catch (_err) {
            this.setSubmitStatus('danger', 'Network error while saving score. You can retry below.');
            if (this.el.gameoverRetryBtn) {
                this.el.gameoverRetryBtn.hidden = false;
            }
            this.setState('gameOver');
        } finally {
            this.isSubmitting = false;
        }
    }

    openGameOverModal(score, durationSeconds) {
        if (!this.el.gameoverBackdrop) {
            return;
        }
        if (this.el.gameoverScore) {
            this.el.gameoverScore.textContent = score.toLocaleString('en-US');
        }
        if (this.el.gameoverDuration) {
            this.el.gameoverDuration.textContent = formatReadableDuration(durationSeconds);
        }
        if (this.el.gameoverBest) {
            const shownBest = this.hasBest ? Math.max(this.bestScore, score) : score;
            this.el.gameoverBest.textContent = shownBest.toLocaleString('en-US');
        }
        if (this.el.gameoverNewBest) {
            this.el.gameoverNewBest.hidden = true;
        }

        this.el.gameoverBackdrop.hidden = false;
        window.requestAnimationFrame(() => {
            this.el.gameoverBackdrop.classList.add('is-open');
            this.el.playAgainBtn?.focus();
        });
    }

    closeGameOverModal() {
        if (!this.el.gameoverBackdrop || this.el.gameoverBackdrop.hidden) {
            return;
        }
        this.el.gameoverBackdrop.classList.remove('is-open');
        window.setTimeout(() => {
            if (!this.el.gameoverBackdrop.classList.contains('is-open')) {
                this.el.gameoverBackdrop.hidden = true;
            }
        }, 200);
    }

    setSubmitStatus(kind, message) {
        if (!this.el.gameoverStatus) {
            return;
        }
        const classMap = {
            info: 'alert alert--info gameover-status',
            success: 'alert alert--success gameover-status',
            danger: 'alert alert--danger gameover-status',
        };
        this.el.gameoverStatus.className = classMap[kind] || classMap.info;
        this.el.gameoverStatus.textContent = message;
    }

    showReadyError(message) {
        if (!this.el.readyError) {
            return;
        }
        if (!message) {
            this.el.readyError.hidden = true;
            this.el.readyError.textContent = '';
            return;
        }
        this.el.readyError.hidden = false;
        this.el.readyError.textContent = message;
    }

    startTimer() {
        this.stopTimer();
        this.timerInterval = window.setInterval(() => {
            if (this.state !== 'playing' || !this.el.hudTime) {
                return;
            }
            const totalMs = this.activeElapsedMs + Math.max(0, performance.now() - this.lastTickTs);
            this.el.hudTime.textContent = formatHudTime(totalMs / 1000);
        }, 250);
    }

    stopTimer() {
        if (this.timerInterval !== null) {
            window.clearInterval(this.timerInterval);
            this.timerInterval = null;
        }
    }

    bindShellEvents() {
        if (this.el.startBtn) {
            this.cleanups.push(on(this.el.startBtn, 'click', () => this.startNewRun()));
        }
        if (this.el.pauseBtn) {
            this.cleanups.push(on(this.el.pauseBtn, 'click', () => {
                if (this.state === 'playing') {
                    this.pause();
                } else if (this.state === 'paused') {
                    this.resume();
                }
            }));
        }
        if (this.el.resumeBtn) {
            this.cleanups.push(on(this.el.resumeBtn, 'click', () => this.resume()));
        }
        if (this.el.restartBtn) {
            this.cleanups.push(on(this.el.restartBtn, 'click', () => this.restartRun()));
        }
        if (this.el.restartOverlayBtn) {
            this.cleanups.push(on(this.el.restartOverlayBtn, 'click', () => this.restartRun()));
        }
        if (this.el.playAgainBtn) {
            this.cleanups.push(on(this.el.playAgainBtn, 'click', () => this.restartRun()));
        }
        if (this.el.muteBtn) {
            this.cleanups.push(on(this.el.muteBtn, 'click', () => this.toggleMute()));
        }
        if (this.el.gameoverRetryBtn) {
            this.cleanups.push(on(this.el.gameoverRetryBtn, 'click', () => {
                if (this.lastSubmitPayload) {
                    this.submitScore(this.lastSubmitPayload.score, this.lastSubmitPayload.durationSeconds);
                }
            }));
        }

        // Keep identity note in Ready overlay updated when player sets nickname.
        this.cleanups.push(on(document, 'pg:player-updated', (event) => {
            const p = event.detail?.player;
            if (this.el.readyIdentityNote && p && p.nickname) {
                this.el.readyIdentityNote.innerHTML = '';
                this.el.readyIdentityNote.append('Playing as ');
                const strong = document.createElement('strong');
                strong.textContent = String(p.nickname);
                this.el.readyIdentityNote.append(strong, '. Your score will be saved automatically when the run ends.');
            }
        }));

        // Prevent unintended scrolling during active gameplay & support Pause shortcuts.
        this.cleanups.push(on(window, 'keydown', (event) => {
            const target = event.target;
            const inInput = target instanceof HTMLElement
                && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT');
            if (inInput) {
                return;
            }

            if (this.state === 'playing' && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', ' ', 'Spacebar'].includes(event.key)) {
                event.preventDefault();
            }

            if (event.key === 'p' || event.key === 'P' || event.key === 'Escape') {
                if (this.state === 'playing') {
                    event.preventDefault();
                    this.pause();
                } else if (this.state === 'paused') {
                    event.preventDefault();
                    this.resume();
                }
            } else if (event.key === ' ' && this.state === 'paused') {
                event.preventDefault();
                this.resume();
            }
        }));

        // Auto-pause when tab becomes hidden or window loses focus.
        this.cleanups.push(on(document, 'visibilitychange', () => {
            if (document.visibilityState === 'hidden' && this.state === 'playing') {
                this.pause();
            }
        }));
        this.cleanups.push(on(window, 'blur', () => {
            if (this.state === 'playing') {
                this.pause();
            }
        }));

        this.cleanups.push(on(window, 'pagehide', () => this.destroy()));
    }

    destroy() {
        this.stopTimer();
        this.cleanups.forEach((fn) => fn());
        this.cleanups = [];
        if (this.instance && typeof this.instance.destroy === 'function') {
            this.instance.destroy();
            this.instance = null;
        }
    }
}

function bootGameBridge() {
    const root = qs('[data-game-play-root]');
    if (!root) {
        return;
    }

    const bridge = new PlaygroundGameBridge(root);
    window.PlaygroundGameBridge = bridge;
    bridge.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootGameBridge, { once: true });
} else {
    bootGameBridge();
}
