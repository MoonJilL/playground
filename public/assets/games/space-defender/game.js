/**
 * Space Defender — Phaser 3 vertical arcade shooter.
 *
 * Mounted by `game-bridge.js` in the shared Play Shell. Identity, play-session
 * nonces, run timing, pause lifecycle, and score submission are owned by the
 * bridge; this module owns only the simulation and presentation.
 */

import { SpaceAudio } from './space-audio.js';
import { createSpaceTextures } from './space-textures.js';
import {
    ENEMY_TYPES,
    POWER_DEFS,
    POWER_ORDER,
    WAVE_INTERMISSION_MS,
    buildWave,
    rollPowerUpType,
} from './space-waves.js';

const VIEW_WIDTH = 960;
const VIEW_HEIGHT = 720;
const MAX_HULL = 3;
const PLAYER_SPEED = 430;
const PLAYER_SCALE = 1.25;
const PLAYER_ENGINE_OFFSET_Y = 23 * PLAYER_SCALE;
const PLAYER_MUZZLE_OFFSET_Y = 29 * PLAYER_SCALE;
const PLAYER_BULLET_MUZZLE_OFFSET_Y = 27 * PLAYER_SCALE;
const PLAYER_MIN_X = 36;
const PLAYER_MAX_X = VIEW_WIDTH - 36;
const PLAYER_MIN_Y = 46;
// Preserve the original 8px bottom margin after proportionally scaling the ship.
const PLAYER_MAX_Y = VIEW_HEIGHT - Math.ceil(13 * PLAYER_SCALE + 8);
const PLAYER_START_INVULN_MS = 1100;
const PLAYER_INVULN_MS = 1400;
const SHIELD_HIT_INVULN_MS = 220;
const FIRE_COOLDOWN_MS = 220;
const RAPID_FIRE_COOLDOWN_MS = 92;
const PLAYER_BULLET_SPEED = 820;
const PLAYER_BULLET_MAX = 80;
const ENEMY_BULLET_MAX = 140;
const ENEMY_MAX_ACTIVE = 48;
const ENEMY_SCALE = 1.3;
const JOYSTICK_DEAD_ZONE = 0.16;
const JOYSTICK_TRAVEL_RATIO = 0.27;
const EMPTY_BUFFS = Object.freeze({ rapid: 0, spread: 0, shield: 0 });

const SHIP_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.3 16 9v7l3.2 3.1-4.2.7L12 21.8l-2.9-2-4.3-.7L8 16V9l4-6.7Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M12 7v8M9.6 12h4.8" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>';
const BOLT_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.2 2.5 5.4 13h5.3l-1 8.5L17.8 10h-5.2l.6-7.5Z" fill="currentColor"/></svg>';
const SPREAD_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 21V7M12 13 6 4M12 13l6-9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
const SHIELD_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.8 20 6v5.2c0 4.4-3.2 8.1-8 10-4.8-1.9-8-5.6-8-10V6l8-3.2Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 7v7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>';

const BUFF_ICONS = {
    rapid: BOLT_SVG,
    spread: SPREAD_SVG,
    shield: SHIELD_SVG,
};

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
}

function isTypingTarget(target) {
    if (!(target instanceof HTMLElement)) {
        return false;
    }
    const tag = target.tagName;
    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable;
}

function buildSpaceDom(host) {
    const buffs = POWER_ORDER.map((type) => `
        <div class="pg-space__buff" data-space-buff="${type}" data-power="${type}" hidden>
            <span class="pg-space__buff-icon" aria-hidden="true">${BUFF_ICONS[type]}</span>
            <span class="pg-space__buff-copy">
                <strong>${POWER_DEFS[type].short}</strong>
                <span data-space-buff-time>0s</span>
            </span>
            <span class="pg-space__buff-bar" aria-hidden="true"><span data-space-buff-fill></span></span>
        </div>
    `).join('');

    host.innerHTML = `
        <div class="pg-space" data-space-root>
            <div class="pg-space__frame" data-space-frame>
                <div class="pg-space__hud">
                    <div class="pg-space__hud-group">
                        <div class="pg-space__hull" data-space-hull role="img" aria-label="Hull ${MAX_HULL} of ${MAX_HULL}">
                            <span class="pg-space__hull-unit">${SHIP_SVG}</span>
                            <span class="pg-space__hull-unit">${SHIP_SVG}</span>
                            <span class="pg-space__hull-unit">${SHIP_SVG}</span>
                        </div>
                        <span class="pg-space__chip">
                            <span class="pg-space__chip-label">Wave</span>
                            <span data-space-wave>1</span>
                        </span>
                        <span class="pg-space__chip">
                            <span class="pg-space__chip-label">Kills</span>
                            <span data-space-kills>0</span>
                        </span>
                    </div>
                    <span class="pg-space__status" data-space-status data-tone="neutral">Awaiting launch</span>
                </div>

                <div class="pg-space__viewport" data-space-viewport>
                    <div class="pg-space__canvas" data-space-canvas></div>
                    <div class="pg-space__buffs" data-space-buffs aria-label="Active power-ups">
                        ${buffs}
                    </div>
                    <div class="pg-space__banner" data-space-banner hidden aria-live="polite">
                        <span class="pg-space__banner-kicker" data-space-banner-kicker></span>
                        <strong class="pg-space__banner-title" data-space-banner-title></strong>
                    </div>
                    <div class="pg-space__toast" data-space-toast hidden role="status" aria-live="polite"></div>
                </div>

                <div class="pg-space__controls" data-space-controls>
                    <div
                        class="pg-space__joystick"
                        data-space-joystick
                        role="group"
                        aria-label="Virtual joystick. Drag to move, release to stop."
                        aria-disabled="true"
                    >
                        <div class="pg-space__joystick-base" data-space-joystick-base aria-hidden="true">
                            <span class="pg-space__joystick-ticks"></span>
                            <span class="pg-space__joystick-axis pg-space__joystick-axis--x"></span>
                            <span class="pg-space__joystick-axis pg-space__joystick-axis--y"></span>
                            <span class="pg-space__joystick-knob" data-space-joystick-knob>
                                <span class="pg-space__joystick-knob-core"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <p class="pg-space__hint"><kbd>WASD</kbd> / <kbd>Arrows</kbd> to move · Auto-fire · <kbd>P</kbd> / <kbd>Esc</kbd> to pause</p>
            </div>
        </div>
    `;

    const buffEls = {};
    const buffTimes = {};
    const buffFills = {};
    POWER_ORDER.forEach((type) => {
        const el = host.querySelector(`[data-space-buff="${type}"]`);
        buffEls[type] = el;
        buffTimes[type] = el ? el.querySelector('[data-space-buff-time]') : null;
        buffFills[type] = el ? el.querySelector('[data-space-buff-fill]') : null;
    });

    return {
        root: host.querySelector('[data-space-root]'),
        frame: host.querySelector('[data-space-frame]'),
        hull: host.querySelector('[data-space-hull]'),
        hullEls: Array.from(host.querySelectorAll('.pg-space__hull-unit')),
        wave: host.querySelector('[data-space-wave]'),
        kills: host.querySelector('[data-space-kills]'),
        status: host.querySelector('[data-space-status]'),
        viewport: host.querySelector('[data-space-viewport]'),
        canvasHost: host.querySelector('[data-space-canvas]'),
        buffs: host.querySelector('[data-space-buffs]'),
        buffEls,
        buffTimes,
        buffFills,
        banner: host.querySelector('[data-space-banner]'),
        bannerKicker: host.querySelector('[data-space-banner-kicker]'),
        bannerTitle: host.querySelector('[data-space-banner-title]'),
        toast: host.querySelector('[data-space-toast]'),
        controls: host.querySelector('[data-space-controls]'),
        joystick: host.querySelector('[data-space-joystick]'),
        joystickBase: host.querySelector('[data-space-joystick-base]'),
        joystickKnob: host.querySelector('[data-space-joystick-knob]'),
    };
}

class SpaceHud {
    constructor(dom, options = {}) {
        this.dom = dom;
        this.reducedMotion = Boolean(options.reducedMotion);
        this.onInteract = null;
        this.joystickPointerId = null;
        this.joystickRect = null;
        this.controlsEnabled = false;
        this.moveVector = { x: 0, y: 0, magnitude: 0, active: false };
        this.cleanups = [];
        this.bannerTimer = 0;
        this.bannerHideTimer = 0;
        this.toastTimer = 0;
        this.toastHideTimer = 0;
        this.hurtTimer = 0;

        this.bindControls();
        this.setHull(MAX_HULL);
        this.setWave(1);
        this.setKills(0);
        this.setBuffs(EMPTY_BUFFS);
    }

    listen(target, type, handler, options) {
        target.addEventListener(type, handler, options);
        this.cleanups.push(() => target.removeEventListener(type, handler, options));
    }

    setHull(hull) {
        const nextHull = clamp(Math.floor(Number(hull) || 0), 0, MAX_HULL);
        this.dom.hullEls.forEach((element, index) => {
            element.classList.toggle('is-empty', index >= nextHull);
        });
        this.dom.hull.setAttribute('aria-label', `Hull ${nextHull} of ${MAX_HULL}`);
        this.dom.frame.classList.toggle('is-critical', nextHull <= 1);
    }

    setWave(wave) {
        const label = String(Math.max(1, Math.floor(Number(wave) || 1)));
        if (this.dom.wave.textContent !== label) {
            this.dom.wave.textContent = label;
        }
    }

    setKills(kills) {
        const label = String(Math.max(0, Math.floor(Number(kills) || 0)));
        if (this.dom.kills.textContent !== label) {
            this.dom.kills.textContent = label;
        }
    }

    setStatus(text, tone = 'neutral') {
        const message = String(text || '');
        if (this.dom.status.textContent !== message) {
            this.dom.status.textContent = message;
        }
        if (this.dom.status.dataset.tone !== tone) {
            this.dom.status.dataset.tone = tone;
        }
    }

    setBuffs(buffs) {
        POWER_ORDER.forEach((type) => {
            const element = this.dom.buffEls[type];
            if (!element) {
                return;
            }
            const remaining = Math.max(0, Number(buffs[type]) || 0);
            if (remaining <= 0) {
                if (!element.hidden) {
                    element.hidden = true;
                }
                return;
            }
            if (element.hidden) {
                element.hidden = false;
            }
            const seconds = Math.ceil(remaining / 1000);
            const timeLabel = `${seconds}s`;
            const timeElement = this.dom.buffTimes[type];
            if (timeElement && timeElement.textContent !== timeLabel) {
                timeElement.textContent = timeLabel;
            }
            const ratio = clamp(remaining / POWER_DEFS[type].durationMs, 0, 1);
            const fill = this.dom.buffFills[type];
            if (fill) {
                fill.style.transform = `scaleX(${ratio.toFixed(3)})`;
            }
            element.setAttribute('aria-label', `${POWER_DEFS[type].label}, ${seconds} seconds remaining`);
        });
    }

    setPlaying(playing) {
        const enabled = Boolean(playing);
        this.controlsEnabled = enabled;
        this.dom.root.classList.toggle('is-playing', enabled);
        this.dom.controls.querySelectorAll('button').forEach((button) => {
            button.disabled = !enabled;
        });
        if (this.dom.joystick) {
            this.dom.joystick.classList.toggle('is-disabled', !enabled);
            this.dom.joystick.setAttribute('aria-disabled', enabled ? 'false' : 'true');
        }
        if (!enabled) {
            this.resetJoystick();
        }
    }

    bindControls() {
        if (this.dom.joystick && this.dom.joystickBase) {
            const releaseJoystick = (event) => {
                if (event && event.pointerId !== undefined && event.pointerId !== this.joystickPointerId) {
                    return;
                }
                if (this.joystickPointerId === null && !this.moveVector.active) {
                    return;
                }
                this.resetJoystick();
            };

            this.listen(this.dom.joystick, 'pointerdown', (event) => {
                if (!this.controlsEnabled || this.joystickPointerId !== null) {
                    return;
                }
                event.preventDefault();
                this.joystickPointerId = event.pointerId;
                this.dom.joystick.classList.add('is-active');
                try {
                    this.dom.joystickBase.setPointerCapture(event.pointerId);
                } catch (_error) {
                    // Pointer capture is best-effort on older engines.
                }
                this.joystickRect = this.dom.joystickBase.getBoundingClientRect();
                this.updateJoystickFromEvent(event);
                if (this.onInteract) {
                    this.onInteract();
                }
            });
            this.listen(this.dom.joystick, 'pointerup', releaseJoystick);
            this.listen(this.dom.joystick, 'pointercancel', releaseJoystick);
            this.listen(this.dom.joystick, 'lostpointercapture', releaseJoystick);
            this.listen(window, 'pointermove', (event) => {
                if (event.pointerId !== this.joystickPointerId) {
                    return;
                }
                event.preventDefault();
                this.updateJoystickFromEvent(event);
            });
            this.listen(window, 'pointerup', releaseJoystick);
            this.listen(window, 'pointercancel', releaseJoystick);
            this.listen(window, 'blur', () => this.resetJoystick());
            this.listen(window, 'resize', () => this.resetJoystick());
            this.listen(document, 'visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    this.resetJoystick();
                }
            });

            const blockTouchScroll = (event) => {
                if (this.controlsEnabled) {
                    event.preventDefault();
                }
            };
            this.listen(this.dom.joystick, 'touchstart', blockTouchScroll, { passive: false });
            this.listen(this.dom.joystick, 'touchmove', blockTouchScroll, { passive: false });
        }

        this.listen(this.dom.root, 'contextmenu', (event) => event.preventDefault());
    }

    updateJoystickFromEvent(event) {
        if (!this.dom.joystickBase) {
            return;
        }
        const rect = this.joystickRect || this.dom.joystickBase.getBoundingClientRect();
        const radius = Math.max(16, Math.min(rect.width, rect.height) * JOYSTICK_TRAVEL_RATIO);
        const centerX = rect.left + rect.width / 2;
        const centerY = rect.top + rect.height / 2;
        const dx = event.clientX - centerX;
        const dy = event.clientY - centerY;
        const distance = Math.hypot(dx, dy);
        const clamped = Math.min(distance, radius);
        const nx = distance > 0 ? dx / distance : 0;
        const ny = distance > 0 ? dy / distance : 0;
        const rawMagnitude = distance > 0 ? clamped / radius : 0;
        const magnitude = rawMagnitude <= JOYSTICK_DEAD_ZONE
            ? 0
            : Math.min(1, (rawMagnitude - JOYSTICK_DEAD_ZONE) / (1 - JOYSTICK_DEAD_ZONE));

        if (this.dom.joystickKnob) {
            this.dom.joystickKnob.style.transform = `translate3d(${nx * clamped}px, ${ny * clamped}px, 0)`;
        }
        this.moveVector = {
            x: nx * magnitude,
            y: ny * magnitude,
            magnitude,
            active: magnitude > 0,
        };
    }

    resetJoystick() {
        this.joystickPointerId = null;
        this.joystickRect = null;
        this.moveVector = { x: 0, y: 0, magnitude: 0, active: false };
        if (this.dom.joystick) {
            this.dom.joystick.classList.remove('is-active');
        }
        if (this.dom.joystickKnob) {
            this.dom.joystickKnob.style.transform = 'translate3d(0px, 0px, 0)';
        }
    }

    getMoveVector() {
        return this.moveVector;
    }

    showBanner(kicker, title, durationMs = 1800) {
        window.clearTimeout(this.bannerTimer);
        window.clearTimeout(this.bannerHideTimer);
        this.dom.bannerKicker.textContent = kicker;
        this.dom.bannerTitle.textContent = title;
        this.dom.banner.hidden = false;
        this.dom.banner.classList.remove('is-visible');
        void this.dom.banner.offsetWidth;
        this.dom.banner.classList.add('is-visible');

        this.bannerTimer = window.setTimeout(() => {
            this.dom.banner.classList.remove('is-visible');
            this.bannerHideTimer = window.setTimeout(() => {
                this.dom.banner.hidden = true;
            }, this.reducedMotion ? 0 : 280);
        }, Math.max(700, durationMs));
    }

    showToast(message, durationMs = 2200) {
        window.clearTimeout(this.toastTimer);
        window.clearTimeout(this.toastHideTimer);
        this.dom.toast.textContent = message;
        this.dom.toast.hidden = false;
        this.dom.toast.classList.remove('is-visible');
        void this.dom.toast.offsetWidth;
        this.dom.toast.classList.add('is-visible');

        this.toastTimer = window.setTimeout(() => {
            this.dom.toast.classList.remove('is-visible');
            this.toastHideTimer = window.setTimeout(() => {
                this.dom.toast.hidden = true;
            }, this.reducedMotion ? 0 : 260);
        }, Math.max(900, durationMs));
    }

    flashDamage() {
        window.clearTimeout(this.hurtTimer);
        this.dom.frame.classList.remove('is-hurt');
        void this.dom.frame.offsetWidth;
        this.dom.frame.classList.add('is-hurt');
        this.hurtTimer = window.setTimeout(() => {
            this.dom.frame.classList.remove('is-hurt');
        }, 380);
    }

    destroy() {
        window.clearTimeout(this.bannerTimer);
        window.clearTimeout(this.bannerHideTimer);
        window.clearTimeout(this.toastTimer);
        window.clearTimeout(this.toastHideTimer);
        window.clearTimeout(this.hurtTimer);
        this.cleanups.forEach((cleanup) => cleanup());
        this.cleanups = [];
        this.resetJoystick();
    }
}

function createSpaceSceneClass(deps) {
    const { Phaser, bridge, hud, audio, reducedMotion } = deps;

    return class SpaceDefenderScene extends Phaser.Scene {
        constructor() {
            super('SpaceDefenderScene');
            this.mode = 'idle';
            this.modeBeforePause = 'playing';
            this.wave = 1;
            this.waveState = 'idle';
            this.waveBonus = 0;
            this.score = 0;
            this.kills = 0;
            this.hull = MAX_HULL;
            this.runId = 0;
            this.activePlayMs = 0;
            this.invulnUntil = 0;
            this.shieldPulseAt = 0;
            this.powerUntil = { rapid: 0, spread: 0, shield: 0 };
            this.nextFireAt = 0;
            this.nextBuffHudAt = 0;
            this.scoreDirty = false;
            this.lastScoreEmitAt = 0;
            this.spawnQueue = [];
            this.nextSpawnAt = 0;
            this.nextWaveAt = 0;
            this.spawnIntervalMs = 780;
            this.waveSpeedScale = 1;
            this.waveFireScale = 1;
            this.waveTankHp = 3;
            this.keyState = { left: false, right: false, up: false, down: false };
            this.windowCleanup = null;
            this.playerTilt = 0;
            this.muzzleLife = 0;
            this.playerFlashUntil = 0;
            this.nextEnemyInstanceId = 0;
            this.nextPlayerBulletInstanceId = 0;
            this.starScrollFar = 0;
            this.starScrollNear = 0;
            this.player = null;
            this.engineGlow = null;
            this.shieldRing = null;
            this.muzzle = null;
            this.playerBullets = null;
            this.enemyBullets = null;
            this.enemies = null;
            this.powerups = null;
            this.floaters = null;
            this.starsFar = null;
            this.starsNear = null;
            this.sparkEmitters = null;
        }

        create() {
            createSpaceTextures(this, VIEW_WIDTH, VIEW_HEIGHT);
            this.cameras.main.setBackgroundColor('#050a14');

            this.createBackground();
            this.createGroups();
            this.createPlayer();
            this.createParticles();
            this.createCollisions();
            this.bindKeyboard();

            hud.onInteract = () => audio.unlock();

            this.mode = 'ready';
            this.resetShip();
            hud.setHull(MAX_HULL);
            hud.setWave(1);
            hud.setKills(0);
            hud.setStatus('Awaiting launch', 'neutral');
            hud.setBuffs(EMPTY_BUFFS);
            hud.setPlaying(false);

            this.events.once('shutdown', () => this.cleanup());
            this.events.once('destroy', () => this.cleanup());

            deps.onScene(this);
            deps.onReady();
        }

        createBackground() {
            this.add.image(VIEW_WIDTH / 2, VIEW_HEIGHT / 2, 'sd-backdrop').setDepth(-30);
            this.starsFar = this.add.tileSprite(
                VIEW_WIDTH / 2,
                VIEW_HEIGHT / 2,
                VIEW_WIDTH,
                VIEW_HEIGHT,
                'sd-stars-far'
            ).setDepth(-29).setAlpha(0.72);
            this.starsNear = this.add.tileSprite(
                VIEW_WIDTH / 2,
                VIEW_HEIGHT / 2,
                VIEW_WIDTH,
                VIEW_HEIGHT,
                'sd-stars-near'
            ).setDepth(-28).setAlpha(0.9);
        }

        createGroups() {
            this.playerBullets = this.physics.add.group({ maxSize: PLAYER_BULLET_MAX });
            this.enemyBullets = this.physics.add.group({ maxSize: ENEMY_BULLET_MAX });
            this.enemies = this.physics.add.group({ maxSize: ENEMY_MAX_ACTIVE });
            this.powerups = this.physics.add.group({ maxSize: 6 });
            this.floaters = this.add.group();
        }

        createPlayer() {
            this.player = this.physics.add.image(VIEW_WIDTH / 2, VIEW_HEIGHT - 92, 'sd-player');
            this.player.setDepth(20);
            this.player.setScale(PLAYER_SCALE);
            this.player.setCollideWorldBounds(false);
            // Phaser applies the sprite scale to source-space body dimensions.
            this.player.body.setSize(22, 26, true);

            this.engineGlow = this.add.image(this.player.x, this.player.y + PLAYER_ENGINE_OFFSET_Y, 'sd-engine-glow')
                .setDepth(19)
                .setScale(PLAYER_SCALE)
                .setBlendMode(Phaser.BlendModes.ADD);
            this.shieldRing = this.add.image(this.player.x, this.player.y, 'sd-shield-ring')
                .setDepth(21)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setVisible(false);
            this.muzzle = this.add.image(this.player.x, this.player.y - PLAYER_MUZZLE_OFFSET_Y, 'sd-muzzle')
                .setDepth(25)
                .setScale(PLAYER_SCALE)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setVisible(false);
        }

        createParticles() {
            const makeEmitter = (texture) => this.add.particles(0, 0, texture, {
                speed: { min: 45, max: 190 },
                angle: { min: 0, max: 360 },
                lifespan: { min: 220, max: 520 },
                scale: { start: 1.3, end: 0 },
                alpha: { start: 1, end: 0 },
                gravityY: 55,
                blendMode: 'ADD',
                emitting: false,
                maxParticles: 120,
            }).setDepth(45);

            this.sparkEmitters = {
                orange: makeEmitter('sd-spark-orange'),
                magenta: makeEmitter('sd-spark-magenta'),
                gold: makeEmitter('sd-spark-gold'),
                cyan: makeEmitter('sd-spark-cyan'),
                red: makeEmitter('sd-spark-red'),
            };
        }

        createCollisions() {
            this.physics.add.overlap(this.playerBullets, this.enemies, (bullet, enemy) => {
                this.handleBulletHitsEnemy(bullet, enemy);
            });
            // Phaser passes the sprite first when a group overlaps a single
            // sprite, so the player arrives as the first callback argument.
            this.physics.add.overlap(this.enemyBullets, this.player, (_player, bullet) => {
                this.handleEnemyBulletHitsPlayer(bullet);
            });
            this.physics.add.overlap(this.enemies, this.player, (_player, enemy) => {
                this.handleEnemyHitsPlayer(enemy);
            });
            this.physics.add.overlap(this.powerups, this.player, (_player, powerup) => {
                this.handlePowerupCollected(powerup);
            });
        }

        bindKeyboard() {
            const onKeyDown = (event) => {
                if (isTypingTarget(event.target) || event.altKey || event.ctrlKey || event.metaKey) {
                    return;
                }

                // Pause/resume shortcuts are owned by the shared bridge so a
                // single keypress cannot toggle pause twice.
                if (event.code === 'KeyP' || event.code === 'Escape') {
                    return;
                }

                if (this.mode !== 'playing') {
                    return;
                }

                const gameKey = event.code === 'ArrowLeft'
                    || event.code === 'ArrowRight'
                    || event.code === 'ArrowUp'
                    || event.code === 'ArrowDown'
                    || event.code === 'KeyA'
                    || event.code === 'KeyD'
                    || event.code === 'KeyW'
                    || event.code === 'KeyS';
                if (gameKey) {
                    event.preventDefault();
                }

                switch (event.code) {
                    case 'ArrowLeft':
                    case 'KeyA':
                        this.keyState.left = true;
                        break;
                    case 'ArrowRight':
                    case 'KeyD':
                        this.keyState.right = true;
                        break;
                    case 'ArrowUp':
                    case 'KeyW':
                        this.keyState.up = true;
                        break;
                    case 'ArrowDown':
                    case 'KeyS':
                        this.keyState.down = true;
                        break;
                    default:
                        break;
                }
                audio.unlock();
            };

            const onKeyUp = (event) => {
                switch (event.code) {
                    case 'ArrowLeft':
                    case 'KeyA':
                        this.keyState.left = false;
                        break;
                    case 'ArrowRight':
                    case 'KeyD':
                        this.keyState.right = false;
                        break;
                    case 'ArrowUp':
                    case 'KeyW':
                        this.keyState.up = false;
                        break;
                    case 'ArrowDown':
                    case 'KeyS':
                        this.keyState.down = false;
                        break;
                    default:
                        break;
                }
            };

            const onBlur = () => {
                this.resetKeys();
                hud.resetJoystick();
            };

            window.addEventListener('keydown', onKeyDown);
            window.addEventListener('keyup', onKeyUp);
            window.addEventListener('blur', onBlur);

            this.windowCleanup = () => {
                window.removeEventListener('keydown', onKeyDown);
                window.removeEventListener('keyup', onKeyUp);
                window.removeEventListener('blur', onBlur);
                this.resetKeys();
            };
        }

        cleanup() {
            if (this.windowCleanup) {
                this.windowCleanup();
                this.windowCleanup = null;
            }
        }

        resetKeys() {
            this.keyState.left = false;
            this.keyState.right = false;
            this.keyState.up = false;
            this.keyState.down = false;
        }

        startRun() {
            this.runId += 1;
            if (this.scene.isPaused()) {
                this.scene.resume();
            }
            this.tweens.killTweensOf(this.player);
            this.clearCombat();

            this.mode = 'playing';
            this.modeBeforePause = 'playing';
            this.score = 0;
            this.kills = 0;
            this.hull = MAX_HULL;
            this.activePlayMs = 0;
            this.wave = 0;
            this.waveState = 'idle';
            this.waveBonus = 0;
            this.powerUntil = { rapid: 0, spread: 0, shield: 0 };
            this.nextFireAt = this.time.now;
            this.nextBuffHudAt = 0;
            this.scoreDirty = false;
            this.lastScoreEmitAt = this.time.now;
            this.invulnUntil = this.time.now + PLAYER_START_INVULN_MS;
            this.shieldPulseAt = 0;
            this.playerTilt = 0;
            this.muzzleLife = 0;
            this.playerFlashUntil = 0;
            this.resetKeys();

            this.player.setActive(true);
            this.player.setVisible(true);
            this.player.setAlpha(1);
            this.player.setScale(PLAYER_SCALE);
            this.player.setRotation(0);
            this.player.clearTint();
            this.player.body.enable = true;
            this.resetShip();

            hud.setHull(this.hull);
            hud.setKills(this.kills);
            hud.setBuffs(EMPTY_BUFFS);
            hud.setPlaying(true);
            bridge.emit('scoreUpdated', { score: 0 });

            audio.unlock();
            audio.playStart();
            this.startWave(1);
        }

        pauseGame() {
            if (this.scene.isPaused()) {
                return;
            }
            this.modeBeforePause = this.mode;
            if (this.mode === 'playing' || this.mode === 'dying') {
                this.mode = 'paused';
            }
            this.resetKeys();
            hud.setPlaying(false);
            audio.playPause();
            this.scene.pause();
        }

        resumeGame() {
            if (this.scene.isPaused()) {
                this.scene.resume();
            }
            this.mode = this.modeBeforePause === 'dying' ? 'dying' : 'playing';
            this.resetKeys();
            if (this.mode === 'playing' && this.nextFireAt < this.time.now) {
                // Consume time elapsed during pause without replaying a backlog.
                this.nextFireAt = this.time.now;
            }
            hud.setPlaying(this.mode === 'playing');
            audio.playPause();
        }

        resetShip() {
            if (!this.player) {
                return;
            }
            this.player.setPosition(VIEW_WIDTH / 2, VIEW_HEIGHT - 92);
            this.player.setVelocity(0, 0);
            this.engineGlow.setPosition(this.player.x, this.player.y + PLAYER_ENGINE_OFFSET_Y);
            this.shieldRing.setPosition(this.player.x, this.player.y);
            this.muzzle.setPosition(this.player.x, this.player.y - PLAYER_MUZZLE_OFFSET_Y);
        }

        startWave(wave) {
            this.wave = wave;
            this.waveState = 'spawning';
            const definition = buildWave(wave);
            this.waveBonus = definition.bonus;
            this.spawnQueue = definition.queue.slice();
            this.spawnIntervalMs = definition.spawnIntervalMs;
            this.waveSpeedScale = definition.speedScale;
            this.waveFireScale = definition.fireScale;
            this.waveTankHp = definition.tankHp;
            this.nextSpawnAt = this.time.now + 620;
            this.nextWaveAt = 0;

            hud.setWave(wave);
            hud.setStatus(
                wave === 1 ? 'Hostiles inbound' : `${definition.count} hostiles inbound`,
                'danger'
            );
            hud.showBanner(
                `Wave ${wave}`,
                wave === 1 ? 'Defend the sector' : wave % 5 === 0 ? 'Heavy formation detected' : 'Enemy formation inbound',
                wave === 1 ? 1600 : 1500
            );
            audio.playWaveStart();
        }

        updateWave(time) {
            if (this.waveState === 'spawning') {
                if (this.spawnQueue.length > 0 && time >= this.nextSpawnAt) {
                    const type = this.spawnQueue.shift();
                    this.spawnEnemy(type);
                    this.nextSpawnAt = time + this.spawnIntervalMs;
                    this.refreshWaveStatus();
                }
                if (this.spawnQueue.length === 0 && this.enemies.countActive(true) === 0) {
                    this.completeWave(time);
                }
            } else if (this.waveState === 'intermission' && time >= this.nextWaveAt) {
                this.startWave(this.wave + 1);
            }
        }

        completeWave(time) {
            if (this.waveState !== 'spawning') {
                return;
            }
            this.waveState = 'intermission';
            const bonus = this.waveBonus;
            this.addScore(bonus);
            this.nextWaveAt = time + WAVE_INTERMISSION_MS;
            hud.setStatus('Sector clear — next wave incoming', 'success');
            hud.showBanner(`Wave ${this.wave} cleared`, `+${bonus} wave bonus`, 1500);
            audio.playWaveClear();
        }

        refreshWaveStatus() {
            if (this.mode !== 'playing' || this.waveState !== 'spawning') {
                return;
            }
            const remaining = this.spawnQueue.length + this.enemies.countActive(true);
            hud.setStatus(
                remaining === 1 ? '1 hostile remains' : `${remaining} hostiles remain`,
                remaining <= 2 ? 'warn' : 'danger'
            );
        }

        spawnEnemy(type, xOverride, yOverride) {
            const definition = ENEMY_TYPES[type];
            if (!definition || this.enemies.countActive(true) >= ENEMY_MAX_ACTIVE) {
                return null;
            }

            const x = clamp(
                Number.isFinite(xOverride) ? xOverride : Phaser.Math.Between(72, VIEW_WIDTH - 72),
                52,
                VIEW_WIDTH - 52
            );
            const y = Number.isFinite(yOverride) ? yOverride : -46;
            const enemy = this.enemies.get(x, y, definition.texture);
            if (!enemy) {
                return null;
            }

            // Phaser may recycle an inactive pooled sprite. Reset every
            // per-instance value so no health, timing, tint, scale, or hit
            // state can leak into the next lifecycle.
            enemy.setTexture(definition.texture);
            enemy.setPosition(x, y);
            enemy.setDepth(10);
            enemy.setActive(true);
            enemy.setVisible(true);
            enemy.setAlpha(1);
            enemy.setScale(ENEMY_SCALE);
            // Remember the scale this instance was created with, so hit-flash
            // restoration can return to it without assuming a global value.
            enemy.setData('baseScale', ENEMY_SCALE);
            enemy.setRotation(0);
            enemy.clearTint();
            enemy.setVelocity(0, 0);
            enemy.body.enable = true;
            enemy.body.reset(x, y);
            enemy.body.setSize(definition.body[0], definition.body[1], true);
            enemy.setData('instanceId', ++this.nextEnemyInstanceId);
            enemy.setData('instanceState', 'active');
            enemy.setData('destroyed', false);
            enemy.setData('type', type);
            enemy.setData('hp', type === 'tank' ? this.waveTankHp : definition.hp);
            enemy.setData('maxHp', type === 'tank' ? this.waveTankHp : definition.hp);
            enemy.setData('baseX', x);
            enemy.setData('spawnAt', this.time.now);
            enemy.setData('phase', Math.random() * Math.PI * 2);
            enemy.setData('speed', Phaser.Math.Between(definition.speed[0], definition.speed[1]));
            enemy.setData('sway', Phaser.Math.Between(definition.sway[0], definition.sway[1]));
            enemy.setData('swaySpeed', Phaser.Math.FloatBetween(definition.swaySpeed[0], definition.swaySpeed[1]));
            enemy.setData('hitFlashUntil', 0);
            enemy.setData('nextFireAt', this.time.now + 1100 + Math.random() * 1800);
            return enemy;
        }

        recycleEnemy(enemy) {
            if (!enemy || !enemy.active) {
                return;
            }
            // Keep the sprite in an inactive pool, but invalidate every piece
            // of per-instance combat/lifecycle state before it can be reused.
            // This prevents any state from the previous lifecycle leaking into
            // the next enemy instance, which could cause double-damage or
            // double-effect issues (e.g., tint/flash persisting across enemy types).
            enemy.setActive(false);
            enemy.setVisible(false);
            enemy.setAlpha(1);
            enemy.setRotation(0);
            enemy.setVelocity(0, 0);
            enemy.clearTint();
            enemy.setData('hp', 0);
            enemy.setData('maxHp', 0);
            enemy.setData('instanceState', 'recycled');
            enemy.setData('destroyed', true);
            enemy.setData('hitFlashUntil', 0);
            enemy.setData('nextFireAt', 0);
            enemy.setData('phase', 0);
            enemy.setData('sway', 0);
            enemy.setData('swaySpeed', 0);
            enemy.setData('baseX', 0);
            enemy.setData('spawnAt', 0);
            enemy.setData('baseScale', 0);
            if (enemy.body) {
                enemy.body.stop();
                enemy.body.enable = false;
                enemy.body.setVelocity(0, 0);
                enemy.body.reset(enemy.x, enemy.y);
            }
        }

        updateEnemies(time, dt) {
            const enemies = this.enemies.getChildren();
            for (let index = enemies.length - 1; index >= 0; index -= 1) {
                const enemy = enemies[index];
                if (!enemy || !enemy.active) {
                    continue;
                }
                const type = enemy.getData('type');
                const definition = ENEMY_TYPES[type];
                if (!definition) {
                    this.recycleEnemy(enemy);
                    continue;
                }

                const hitFlashUntil = Number(enemy.getData('hitFlashUntil')) || 0;
                if (hitFlashUntil > 0 && time >= hitFlashUntil) {
                    enemy.clearTint();
                    enemy.setData('hitFlashUntil', 0);
                    // Restore the instance's own original scale rather than a
                    // global constant, so per-type/per-instance sizing stays intact.
                    enemy.setScale(Number(enemy.getData('baseScale')) || ENEMY_SCALE);
                    enemy.setAlpha(1);
                }

                const spawnAt = Number(enemy.getData('spawnAt')) || time;
                const phase = Number(enemy.getData('phase')) || 0;
                const sway = Number(enemy.getData('sway')) || 0;
                const swaySpeed = Number(enemy.getData('swaySpeed')) || 1;
                const baseX = Number(enemy.getData('baseX')) || enemy.x;
                const age = (time - spawnAt) / 1000;
                const halfWidth = Math.max(30, enemy.displayWidth / 2);
                const nextX = clamp(
                    baseX + Math.sin(age * swaySpeed + phase) * sway,
                    halfWidth,
                    VIEW_WIDTH - halfWidth
                );
                enemy.x = nextX;
                enemy.y += Number(enemy.getData('speed') || definition.speed[0]) * this.waveSpeedScale * dt;
                if (enemy.body && typeof enemy.body.updateFromGameObject === 'function') {
                    enemy.body.updateFromGameObject();
                }
                if (!reducedMotion) {
                    enemy.setRotation(Math.sin(age * swaySpeed + phase) * 0.12);
                }

                if (enemy.y > VIEW_HEIGHT + 54) {
                    this.recycleEnemy(enemy);
                    this.refreshWaveStatus();
                    continue;
                }

                if (definition.fire && enemy.y > 36 && enemy.y < VIEW_HEIGHT - 160 && time >= Number(enemy.getData('nextFireAt'))) {
                    this.fireEnemyBullets(enemy, definition);
                    enemy.setData(
                        'nextFireAt',
                        time + (definition.fire[0] + Math.random() * (definition.fire[1] - definition.fire[0])) * this.waveFireScale
                    );
                }
            }
        }

        fireEnemyBullets(enemy, definition) {
            const baseAngle = Math.atan2(this.player.y - enemy.y, this.player.x - enemy.x);
            const offsets = definition.spread ? [-0.24, 0, 0.24] : [0];
            const speed = Math.min(340, definition.fireSpeed * (1 + (this.wave - 1) * 0.018));
            offsets.forEach((offset) => {
                const angle = baseAngle + offset;
                this.spawnEnemyBullet(
                    enemy.x,
                    enemy.y + 12 * ENEMY_SCALE,
                    Math.cos(angle) * speed,
                    Math.sin(angle) * speed,
                    definition.spread ? 0xffc46b : 0xffffff
                );
            });
        }

        spawnEnemyBullet(x, y, velocityX, velocityY, tint = 0xffffff) {
            const bullet = this.enemyBullets.get(x, y, 'sd-bullet-enemy');
            if (!bullet) {
                return null;
            }
            bullet.setActive(true).setVisible(true).setDepth(15);
            bullet.setTint(tint);
            bullet.setAlpha(1);
            bullet.setScale(1);
            bullet.setRotation(0);
            bullet.body.enable = true;
            bullet.body.reset(x, y);
            bullet.body.setSize(8, 8, true);
            bullet.setVelocity(velocityX, velocityY);
            return bullet;
        }

        updateBullets() {
            const playerBullets = this.playerBullets.getChildren();
            for (let index = playerBullets.length - 1; index >= 0; index -= 1) {
                const bullet = playerBullets[index];
                if (!bullet.active) {
                    continue;
                }
                if (bullet.y < -32 || bullet.x < -32 || bullet.x > VIEW_WIDTH + 32) {
                    this.deactivateBullet(bullet);
                }
            }

            const enemyBullets = this.enemyBullets.getChildren();
            for (let index = enemyBullets.length - 1; index >= 0; index -= 1) {
                const bullet = enemyBullets[index];
                if (!bullet.active) {
                    continue;
                }
                if (bullet.y > VIEW_HEIGHT + 32 || bullet.x < -32 || bullet.x > VIEW_WIDTH + 32) {
                    this.deactivateBullet(bullet);
                }
            }
        }

        deactivateBullet(bullet) {
            if (!bullet || !bullet.active) {
                return;
            }
            bullet.setActive(false);
            bullet.setVisible(false);
            if (bullet.body) {
                bullet.body.stop();
                bullet.body.enable = false;
            }
        }

        handleBulletHitsEnemy(bullet, enemy) {
            if (!bullet || !bullet.active) {
                return;
            }
            if (!enemy || !enemy.active) {
                // Another projectile may already have resolved this pair in
                // the same physics frame; never double-count it.
                this.deactivateBullet(bullet);
                return;
            }
            if (this.mode !== 'playing') {
                return;
            }
            this.deactivateBullet(bullet);
            this.hitEnemy(enemy);
        }

        hitEnemy(enemy) {
            if (!enemy.active) {
                return;
            }
            const type = enemy.getData('type');
            const definition = ENEMY_TYPES[type] || ENEMY_TYPES.grunt;
            const currentHp = Number(enemy.getData('hp')) || 1;
            const nextHp = Math.max(0, currentHp - 1);
            enemy.setData('hp', nextHp);
            audio.playHit();
            this.explode(enemy.x, enemy.y, definition.spark, 3);

            if (nextHp > 0) {
                enemy.setTintFill(0xffffff);
                enemy.setData('hitFlashUntil', this.time.now + 52);
                return;
            }

            this.destroyEnemy(enemy, true);
        }

        destroyEnemy(enemy, award) {
            if (!enemy || !enemy.active) {
                return;
            }
            const type = enemy.getData('type');
            const definition = ENEMY_TYPES[type] || ENEMY_TYPES.grunt;
            const x = enemy.x;
            const y = enemy.y;
            this.recycleEnemy(enemy);
            this.explode(x, y, definition.spark, type === 'tank' ? 20 : 11);

            if (award) {
                this.kills += 1;
                hud.setKills(this.kills);
                this.addScore(definition.points, x, y, definition.scoreColor);
                this.maybeDropPowerUp(x, y, definition);
                audio.playEnemyDown();
            }
            this.refreshWaveStatus();
        }

        handleEnemyBulletHitsPlayer(bullet) {
            if (this.mode !== 'playing' || !bullet.active) {
                return;
            }
            this.deactivateBullet(bullet);
            this.damagePlayer(1);
        }

        handleEnemyHitsPlayer(enemy) {
            if (this.mode !== 'playing' || !enemy.active) {
                return;
            }
            const x = enemy.x;
            const y = enemy.y;
            this.recycleEnemy(enemy);
            this.explode(x, y, 'red', 7);
            this.damagePlayer(1);
            this.refreshWaveStatus();
        }

        handlePowerupCollected(powerup) {
            if (this.mode !== 'playing' || !powerup.active) {
                return;
            }
            const type = String(powerup.getData('powerType') || '');
            const x = powerup.x;
            const y = powerup.y;
            this.powerups.remove(powerup, true, true);
            this.activatePower(type);
            this.explode(x, y, 'gold', 12);
        }

        maybeDropPowerUp(x, y, definition) {
            if (this.powerups.countActive(true) >= 5) {
                return;
            }
            if (Math.random() > (definition.dropChance ?? 0.1)) {
                return;
            }
            this.spawnPowerup(rollPowerUpType(), x, y);
        }

        spawnPowerup(type, x, y) {
            const definition = POWER_DEFS[type];
            if (!definition) {
                return null;
            }
            if (this.powerups.countActive(true) >= 5) {
                return null;
            }
            const spawnX = clamp(x, 46, VIEW_WIDTH - 46);
            const spawnY = clamp(y, 34, VIEW_HEIGHT - 50);
            const powerup = this.powerups.get(spawnX, spawnY, `sd-power-${type}`);
            if (!powerup) {
                return null;
            }
            powerup.setActive(true).setVisible(true).setDepth(12);
            powerup.setScale(1);
            powerup.setAlpha(1);
            powerup.clearTint();
            powerup.setRotation(0);
            powerup.body.enable = true;
            powerup.body.reset(spawnX, spawnY);
            powerup.body.setSize(26, 26, true);
            powerup.setVelocity(0, 0);
            powerup.setData('powerType', type);
            powerup.setData('baseX', spawnX);
            powerup.setData('spawnAt', this.time.now);
            powerup.setData('phase', Math.random() * Math.PI * 2);
            return powerup;
        }

        updatePowerups(time, dt) {
            const powerups = this.powerups.getChildren();
            for (let index = powerups.length - 1; index >= 0; index -= 1) {
                const powerup = powerups[index];
                if (!powerup || !powerup.active) {
                    continue;
                }
                const baseX = Number(powerup.getData('baseX')) || powerup.x;
                const spawnAt = Number(powerup.getData('spawnAt')) || time;
                const phase = Number(powerup.getData('phase')) || 0;
                const age = (time - spawnAt) / 1000;
                powerup.x = clamp(baseX + Math.sin(age * 1.8 + phase) * 14, 24, VIEW_WIDTH - 24);
                powerup.y += 66 * dt;
                if (powerup.body && typeof powerup.body.updateFromGameObject === 'function') {
                    powerup.body.updateFromGameObject();
                }
                if (!reducedMotion) {
                    powerup.setRotation(Math.sin(age * 2 + phase) * 0.12);
                    powerup.setScale(1 + Math.sin(age * 4) * 0.04);
                }
                if (powerup.y > VIEW_HEIGHT + 28) {
                    this.powerups.remove(powerup, true, true);
                }
            }
        }

        activatePower(type) {
            const definition = POWER_DEFS[type];
            if (!definition) {
                return;
            }
            const now = this.time.now;
            this.powerUntil[type] = Math.max(now, this.powerUntil[type] || 0) + definition.durationMs;
            this.nextBuffHudAt = 0;
            this.updateBuffHud(now);
            hud.showToast(`${definition.label} engaged — ${Math.round(definition.durationMs / 1000)}s`, 2100);
            audio.playPower();
        }

        isPowerActive(type, time = this.time.now) {
            return (this.powerUntil[type] || 0) > time;
        }

        updateBuffHud(time) {
            if (time < this.nextBuffHudAt) {
                return;
            }
            this.nextBuffHudAt = time + 100;
            const remaining = {
                rapid: Math.max(0, this.powerUntil.rapid - time),
                spread: Math.max(0, this.powerUntil.spread - time),
                shield: Math.max(0, this.powerUntil.shield - time),
            };
            hud.setBuffs(remaining);
        }

        updatePlayer(time, dt) {
            let moveX = 0;
            let moveY = 0;
            if (this.keyState.left) {
                moveX -= 1;
            }
            if (this.keyState.right) {
                moveX += 1;
            }
            if (this.keyState.up) {
                moveY -= 1;
            }
            if (this.keyState.down) {
                moveY += 1;
            }

            const joystick = hud.getMoveVector();
            if (joystick && joystick.magnitude > 0) {
                moveX += joystick.x;
                moveY += joystick.y;
            }

            const length = Math.hypot(moveX, moveY);
            if (length > 1) {
                moveX /= length;
                moveY /= length;
            }

            this.player.setVelocity(moveX * PLAYER_SPEED, moveY * PLAYER_SPEED);
            const targetTilt = reducedMotion ? 0 : moveX * 0.12;
            this.playerTilt += (targetTilt - this.playerTilt) * Math.min(1, dt * 12);
            this.player.setRotation(this.playerTilt);

            const nextX = clamp(this.player.x, PLAYER_MIN_X, PLAYER_MAX_X);
            const nextY = clamp(this.player.y, PLAYER_MIN_Y, PLAYER_MAX_Y);
            if (nextX !== this.player.x || nextY !== this.player.y) {
                this.player.setPosition(nextX, nextY);
                if (this.player.body && typeof this.player.body.updateFromGameObject === 'function') {
                    this.player.body.updateFromGameObject();
                }
            }

            // Auto-fire remains active throughout playing; pause/game-over stop
            // `updatePlayer` and therefore stop all newly spawned projectiles.
            this.tryFire(time);
            this.updateEffects(time, dt);
            this.updateBuffHud(time);
        }

        tryFire(time) {
            if (time < this.nextFireAt) {
                return;
            }
            const rapid = this.isPowerActive('rapid', time);
            const spread = this.isPowerActive('spread', time);
            this.nextFireAt = time + (rapid ? RAPID_FIRE_COOLDOWN_MS : FIRE_COOLDOWN_MS);
            const angles = spread ? [-0.2, 0, 0.2] : [0];
            angles.forEach((angle) => this.spawnPlayerBullet(angle));
            this.flashMuzzle();
            audio.playShoot();
        }

        spawnPlayerBullet(angle) {
            const startX = this.player.x + Math.sin(angle) * 9 * PLAYER_SCALE;
            const startY = this.player.y - PLAYER_BULLET_MUZZLE_OFFSET_Y;
            const bullet = this.playerBullets.get(startX, startY, 'sd-bullet-player');
            if (!bullet) {
                return;
            }
            bullet.setActive(true).setVisible(true).setDepth(15);
            bullet.setRotation(angle);
            bullet.setAlpha(1);
            bullet.setScale(1);
            bullet.clearTint();
            bullet.setData('instanceId', ++this.nextPlayerBulletInstanceId);
            bullet.body.enable = true;
            bullet.body.reset(startX, startY);
            bullet.body.setSize(4, 12, true);
            bullet.setVelocity(
                Math.sin(angle) * PLAYER_BULLET_SPEED,
                -Math.cos(angle) * PLAYER_BULLET_SPEED
            );
        }

        flashMuzzle() {
            this.muzzle.setPosition(this.player.x, this.player.y - PLAYER_MUZZLE_OFFSET_Y);
            this.muzzle.setVisible(true);
            this.muzzle.setAlpha(0.9);
            this.muzzle.setScale(PLAYER_SCALE * (reducedMotion ? 0.9 : 0.72 + Math.random() * 0.35));
            this.muzzleLife = 0.09;
        }

        updateEffects(time, dt) {
            const playing = this.mode === 'playing';
            const playerVisible = Boolean(this.player && this.player.visible);

            if (this.playerFlashUntil > 0 && time >= this.playerFlashUntil) {
                if (this.player && this.player.active) {
                    this.player.clearTint();
                }
                this.playerFlashUntil = 0;
            }

            if (this.engineGlow) {
                const engineVisible = playerVisible && (playing || this.mode === 'ready');
                this.engineGlow.setVisible(engineVisible);
                if (engineVisible) {
                    this.engineGlow.setPosition(this.player.x, this.player.y + PLAYER_ENGINE_OFFSET_Y);
                    this.engineGlow.setAlpha(
                        reducedMotion ? 0.7 : 0.58 + Math.sin(time * 0.018) * 0.12
                    );
                    const verticalPulse = reducedMotion ? 1 : 0.88 + Math.sin(time * 0.03) * 0.14;
                    this.engineGlow.setScale(PLAYER_SCALE, PLAYER_SCALE * verticalPulse);
                }
            }

            if (this.shieldRing) {
                const shieldActive = playing && playerVisible && this.isPowerActive('shield', time);
                this.shieldRing.setVisible(shieldActive);
                if (shieldActive) {
                    this.shieldRing.setPosition(this.player.x, this.player.y);
                    if (!reducedMotion) {
                        this.shieldRing.rotation += dt * 0.55;
                    }
                    let pulse = 1;
                    if (time - this.shieldPulseAt < SHIELD_HIT_INVULN_MS) {
                        const progress = (time - this.shieldPulseAt) / SHIELD_HIT_INVULN_MS;
                        pulse = 1 + 0.16 * (1 - progress);
                    }
                    this.shieldRing.setScale(pulse);
                    this.shieldRing.setAlpha(
                        reducedMotion ? 0.78 : 0.6 + Math.sin(time * 0.008) * 0.16
                    );
                }
            }

            if (this.muzzleLife > 0) {
                this.muzzleLife = Math.max(0, this.muzzleLife - dt);
                this.muzzle.setAlpha(clamp(this.muzzleLife / 0.09, 0, 1) * 0.9);
                if (this.muzzleLife === 0) {
                    this.muzzle.setVisible(false);
                }
            }

            // Keep the ship itself solid. Invulnerability remains active for
            // damage protection, but no distracting alpha blinking occurs.
            if (this.player && this.mode !== 'dying') {
                this.player.setAlpha(1);
            }
        }

        damagePlayer(amount = 1) {
            if (this.mode !== 'playing') {
                return false;
            }
            const now = this.time.now;
            if (now < this.invulnUntil) {
                return false;
            }

            if (this.isPowerActive('shield', now)) {
                this.invulnUntil = now + SHIELD_HIT_INVULN_MS;
                this.shieldPulseAt = now;
                audio.playShieldHit();
                this.explode(this.player.x, this.player.y, 'cyan', 9);
                return false;
            }

            this.hull = Math.max(0, this.hull - Math.max(1, Math.floor(amount)));
            hud.setHull(this.hull);
            hud.flashDamage();
            audio.playPlayerHit();
            this.explode(this.player.x, this.player.y, 'red', 15);
            this.player.setTintFill(0xffffff);
            this.playerFlashUntil = now + 80;

            if (!reducedMotion) {
                this.cameras.main.shake(120, 0.005);
            }

            if (this.hull <= 0) {
                this.beginGameOver();
                return true;
            }

            this.invulnUntil = now + PLAYER_INVULN_MS;
            return true;
        }

        beginGameOver() {
            if (this.mode === 'dying' || this.mode === 'gameover') {
                return;
            }
            this.mode = 'dying';
            bridge.emit('gameplayEnded');
            this.player.body.enable = false;
            this.player.setVelocity(0, 0);
            this.resetKeys();
            hud.setPlaying(false);
            hud.setStatus('Hull breached', 'danger');
            audio.playGameOver();
            this.explode(this.player.x, this.player.y, 'orange', 26);
            this.explode(this.player.x, this.player.y, 'red', 18);
            if (!reducedMotion) {
                this.cameras.main.shake(260, 0.008);
            }

            this.tweens.add({
                targets: this.player,
                alpha: 0,
                scale: 0.6,
                duration: reducedMotion ? 100 : 420,
                ease: 'Cubic.in',
                onComplete: () => {
                    this.player.setVisible(false);
                    this.player.setActive(false);
                },
            });

            const runId = this.runId;
            this.time.delayedCall(reducedMotion ? 220 : 850, () => {
                if (runId !== this.runId || this.mode === 'gameover') {
                    return;
                }
                this.mode = 'gameover';
                this.clearCombat();
                hud.setBuffs(EMPTY_BUFFS);
                const durationSeconds = Math.max(
                    1,
                    Math.round(
                        typeof bridge.getElapsedSeconds === 'function'
                            ? bridge.getElapsedSeconds()
                            : this.activePlayMs / 1000
                    )
                );
                bridge.emit('gameOver', {
                    score: Math.max(0, Math.floor(this.score)),
                    durationSeconds,
                    meta: { wave: this.wave, kills: this.kills },
                });
            });
        }

        clearCombat() {
            this.spawnQueue = [];
            this.waveState = 'idle';
            this.nextWaveAt = 0;
            if (this.enemies) {
                this.enemies.clear(true, true);
            }
            if (this.powerups) {
                this.powerups.clear(true, true);
            }
            if (this.playerBullets) {
                this.playerBullets.getChildren().forEach((bullet) => this.deactivateBullet(bullet));
            }
            if (this.enemyBullets) {
                this.enemyBullets.getChildren().forEach((bullet) => this.deactivateBullet(bullet));
            }
            if (this.floaters) {
                this.floaters.getChildren().forEach((floater) => this.tweens.killTweensOf(floater));
                this.floaters.clear(true, true);
            }
            if (this.sparkEmitters) {
                Object.values(this.sparkEmitters).forEach((emitter) => {
                    if (emitter && typeof emitter.killAll === 'function') {
                        emitter.killAll();
                    }
                });
            }
            if (this.cameras && this.cameras.main && this.cameras.main.shakeEffect) {
                this.cameras.main.shakeEffect.reset();
            }
            if (this.muzzle) {
                this.muzzle.setVisible(false);
            }
            if (this.shieldRing) {
                this.shieldRing.setVisible(false);
            }
        }

        addScore(points, worldX, worldY, color = '#ffffff') {
            const value = Math.max(0, Math.round(Number(points) || 0));
            if (value <= 0) {
                return;
            }
            this.score += value;
            this.scoreDirty = true;
            if (Number.isFinite(worldX) && Number.isFinite(worldY)) {
                this.spawnFloater(worldX, worldY, `+${value}`, color);
            }
        }

        spawnFloater(x, y, text, color) {
            if (reducedMotion || this.floaters.countActive(true) > 12) {
                return;
            }
            const floater = this.add.text(x, y, text, {
                fontFamily: 'Inter, sans-serif',
                fontSize: '14px',
                fontStyle: 'bold',
                color,
                stroke: '#040812',
                strokeThickness: 3,
            }).setOrigin(0.5).setDepth(42);
            this.floaters.add(floater);
            this.tweens.add({
                targets: floater,
                y: y - 26,
                alpha: 0,
                duration: 620,
                ease: 'Cubic.out',
                onComplete: () => floater.destroy(),
            });
        }

        flushScore(time) {
            if (!this.scoreDirty || time - this.lastScoreEmitAt < 80) {
                return;
            }
            this.scoreDirty = false;
            this.lastScoreEmitAt = time;
            bridge.emit('scoreUpdated', { score: this.score });
        }

        explode(x, y, kind = 'orange', count = 10) {
            const emitter = this.sparkEmitters ? this.sparkEmitters[kind] : null;
            if (!emitter) {
                return;
            }
            const amount = reducedMotion ? Math.min(count, 4) : count;
            if (amount > 0) {
                emitter.emitParticleAt(x, y, amount);
            }
        }

        updateStars(dt) {
            if (reducedMotion || !this.starsFar || !this.starsNear) {
                return;
            }
            this.starScrollFar = (this.starScrollFar + dt * 9) % 256;
            this.starScrollNear = (this.starScrollNear + dt * 24) % 256;
            this.starsFar.tilePositionY = -this.starScrollFar;
            this.starsNear.tilePositionY = -this.starScrollNear;
        }

        update(time, delta) {
            const dt = clamp(delta, 0, 50) / 1000;

            if (this.mode === 'playing') {
                this.activePlayMs += clamp(delta, 0, 250);
                this.updateStars(dt);
                this.updatePlayer(time, dt);
                this.updateEnemies(time, dt);
                this.updateBullets();
                this.updatePowerups(time, dt);
                this.updateWave(time);
                this.flushScore(time);
            } else if (this.mode === 'dying') {
                this.updateStars(dt);
                this.updateEffects(time, dt);
            } else if (this.mode === 'ready') {
                this.updateEffects(time, dt);
            }
        }

        debugSnapshot() {
            const enemyTypes = { grunt: 0, fast: 0, tank: 0 };
            this.enemies.getChildren().forEach((enemy) => {
                if (enemy.active) {
                    const type = enemy.getData('type');
                    if (Object.prototype.hasOwnProperty.call(enemyTypes, type)) {
                        enemyTypes[type] += 1;
                    }
                }
            });

            return {
                mode: this.mode,
                wave: this.wave,
                waveState: this.waveState,
                waveBonus: this.waveBonus,
                score: this.score,
                kills: this.kills,
                hull: this.hull,
                activeEnemies: this.enemies.countActive(true),
                spawnQueue: this.spawnQueue.length,
                enemyTypes,
                remaining: this.spawnQueue.length + this.enemies.countActive(true),
                player: { x: Math.round(this.player.x), y: Math.round(this.player.y) },
                playerBullets: this.playerBullets.countActive(true),
                enemyBullets: this.enemyBullets.countActive(true),
                powerupsOnField: this.powerups.countActive(true),
                buffs: {
                    rapid: Math.max(0, Math.round(this.powerUntil.rapid - this.time.now)),
                    spread: Math.max(0, Math.round(this.powerUntil.spread - this.time.now)),
                    shield: Math.max(0, Math.round(this.powerUntil.shield - this.time.now)),
                },
                rapidActive: this.isPowerActive('rapid'),
                spreadActive: this.isPowerActive('spread'),
                shieldActive: this.isPowerActive('shield'),
                fireCooldownMs: this.isPowerActive('rapid') ? RAPID_FIRE_COOLDOWN_MS : FIRE_COOLDOWN_MS,
                invulnMs: Math.max(0, Math.round(this.invulnUntil - this.time.now)),
                activePlayMs: Math.round(this.activePlayMs),
                spawnIntervalMs: this.spawnIntervalMs,
                speedScale: this.waveSpeedScale,
                fireScale: this.waveFireScale,
                tankHp: this.waveTankHp,
                engineVersion: Phaser.VERSION,
            };
        }

        debugSpawn(type, x, y) {
            return Boolean(this.spawnEnemy(type, x, y));
        }

        debugDamage(times = 1) {
            const total = Math.max(1, Math.floor(Number(times) || 1));
            let applied = 0;
            for (let index = 0; index < total; index += 1) {
                if (this.mode !== 'playing') {
                    break;
                }
                this.invulnUntil = 0;
                if (this.damagePlayer(1)) {
                    applied += 1;
                }
            }
            return { applied, hull: this.hull, shield: this.isPowerActive('shield'), mode: this.mode };
        }

        debugSetHull(hull) {
            this.hull = clamp(Math.floor(Number(hull) || 0), 0, MAX_HULL);
            hud.setHull(this.hull);
            if (this.hull <= 0 && this.mode === 'playing') {
                this.beginGameOver();
            }
            return this.hull;
        }

        debugKillPlayer() {
            this.powerUntil.shield = 0;
            hud.setBuffs({
                rapid: Math.max(0, this.powerUntil.rapid - this.time.now),
                spread: Math.max(0, this.powerUntil.spread - this.time.now),
                shield: 0,
            });
            for (let index = 0; index < 10 && this.mode === 'playing'; index += 1) {
                this.invulnUntil = 0;
                this.damagePlayer(1);
            }
            return this.debugSnapshot();
        }

        debugAddPower(type) {
            this.activatePower(type);
            return this.debugSnapshot();
        }

        debugClearPowers() {
            this.powerUntil = { rapid: 0, spread: 0, shield: 0 };
            this.nextBuffHudAt = 0;
            this.updateBuffHud(this.time.now);
            return this.debugSnapshot();
        }

        debugSpawnPower(type, x, y) {
            const spawnX = Number.isFinite(x) ? x : this.player.x;
            const spawnY = Number.isFinite(y) ? y : this.player.y;
            return Boolean(this.spawnPowerup(type, spawnX, spawnY));
        }

        debugEnemyBulletAt(x, y) {
            const spawnX = Number.isFinite(x) ? x : this.player.x;
            const spawnY = Number.isFinite(y) ? y : this.player.y;
            return Boolean(this.spawnEnemyBullet(spawnX, spawnY, 0, 120));
        }

        debugForceWave(wave) {
            if (this.mode !== 'playing') {
                return false;
            }
            this.enemies.clear(true, true);
            this.powerups.clear(true, true);
            this.spawnQueue = [];
            this.playerBullets.getChildren().forEach((bullet) => this.deactivateBullet(bullet));
            this.enemyBullets.getChildren().forEach((bullet) => this.deactivateBullet(bullet));
            this.startWave(Math.max(1, Math.floor(Number(wave) || 1)));
            return this.debugSnapshot();
        }

        debugDefeatEnemies() {
            let defeated = 0;
            const enemies = this.enemies.getChildren().slice();
            enemies.forEach((enemy) => {
                if (enemy.active) {
                    this.destroyEnemy(enemy, true);
                    defeated += 1;
                }
            });
            return defeated;
        }

        debugClearEnemies() {
            const count = this.enemies.countActive(true);
            this.enemies.clear(true, true);
            this.refreshWaveStatus();
            return count;
        }

        debugSetScore(score) {
            this.score = Math.max(0, Math.floor(Number(score) || 0));
            this.scoreDirty = false;
            this.lastScoreEmitAt = this.time.now;
            bridge.emit('scoreUpdated', { score: this.score });
            return this.score;
        }

        debugSetInvuln(ms) {
            this.invulnUntil = this.time.now + Math.max(0, Number(ms) || 0);
            return this.invulnUntil - this.time.now;
        }
    };
}

function isLocalDebugEnabled() {
    try {
        const hostname = window.location.hostname;
        const isLocal = hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]';
        return isLocal && new URLSearchParams(window.location.search).has('space_debug');
    } catch (_error) {
        return false;
    }
}

export function mountGame(host, bridge, context = {}) {
    if (!window.Phaser) {
        throw new Error('Phaser engine failed to load. Refresh the page and try again.');
    }

    const Phaser = window.Phaser;
    if (!Phaser.VERSION || !/^3\./.test(String(Phaser.VERSION))) {
        throw new Error('Unsupported Phaser engine version.');
    }

    const dom = buildSpaceDom(host);
    const reducedMotion = Boolean(context.reducedMotion);
    const hud = new SpaceHud(dom, { reducedMotion });
    const audio = new SpaceAudio();
    audio.setMuted(Boolean(context.muted));
    hud.onInteract = () => audio.unlock();

    const debugEnabled = isLocalDebugEnabled();
    let game = null;
    let scene = null;
    let readyEmitted = false;

    const installDebug = () => {
        if (!debugEnabled || !scene) {
            return;
        }
        window.__spaceDebug = {
            scene: () => scene,
            snapshot: () => scene.debugSnapshot(),
            spawn: (type, x, y) => scene.debugSpawn(type, x, y),
            damage: (times = 1) => scene.debugDamage(times),
            setHull: (hull) => scene.debugSetHull(hull),
            killPlayer: () => scene.debugKillPlayer(),
            addPower: (type) => scene.debugAddPower(type),
            clearPowers: () => scene.debugClearPowers(),
            spawnPower: (type, x, y) => scene.debugSpawnPower(type, x, y),
            enemyBulletAt: (x, y) => scene.debugEnemyBulletAt(x, y),
            forceWave: (wave) => scene.debugForceWave(wave),
            defeatEnemies: () => scene.debugDefeatEnemies(),
            clearEnemies: () => scene.debugClearEnemies(),
            setScore: (score) => scene.debugSetScore(score),
            setInvuln: (ms) => scene.debugSetInvuln(ms),
        };
    };

    const SceneClass = createSpaceSceneClass({
        Phaser,
        bridge,
        hud,
        audio,
        reducedMotion,
        onReady: () => {
            if (readyEmitted) {
                return;
            }
            readyEmitted = true;
            bridge.emit('gameReady', { engine: 'phaser', version: Phaser.VERSION });
        },
        onScene: (instance) => {
            scene = instance;
            installDebug();
        },
    });

    game = new Phaser.Game({
        type: Phaser.AUTO,
        parent: dom.canvasHost,
        width: VIEW_WIDTH,
        height: VIEW_HEIGHT,
        backgroundColor: '#050a14',
        pixelArt: true,
        roundPixels: true,
        render: {
            antialias: false,
            pixelArt: true,
            roundPixels: true,
            powerPreference: 'high-performance',
        },
        physics: {
            default: 'arcade',
            arcade: {
                gravity: { x: 0, y: 0 },
                debug: false,
            },
        },
        scale: {
            mode: Phaser.Scale.FIT,
            autoCenter: Phaser.Scale.CENTER_BOTH,
            width: VIEW_WIDTH,
            height: VIEW_HEIGHT,
        },
        audio: {
            noAudio: true,
        },
        input: {
            activePointers: 3,
        },
        scene: [SceneClass],
    });

    dom.root.dataset.engine = 'phaser';
    dom.root.dataset.engineVersion = String(Phaser.VERSION);

    game.events.once('ready', () => {
        try {
            game.canvas.setAttribute('aria-label', 'Space Defender game canvas');
            game.canvas.setAttribute('role', 'img');
        } catch (_error) {
            // Canvas accessibility attributes are best-effort.
        }
    });

    return {
        start() {
            scene?.startRun();
        },
        pause() {
            scene?.pauseGame();
        },
        resume() {
            scene?.resumeGame();
        },
        restart() {
            scene?.startRun();
        },
        setMuted(muted) {
            audio.setMuted(Boolean(muted));
        },
        destroy() {
            hud.destroy();
            audio.destroy();
            if (debugEnabled && window.__spaceDebug) {
                delete window.__spaceDebug;
            }
            try {
                game?.destroy(true);
            } catch (_error) {
                // Ignore teardown errors during page unload.
            }
            game = null;
            scene = null;
            host.innerHTML = '';
        },
    };
}
