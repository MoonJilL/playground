/**
 * Pixel Jumper — Phaser 3 platformer module.
 *
 * Mounted by `game-bridge.js` inside the shared play shell. Everything below
 * (HUD, touch controls, audio, procedural art) is scoped to the game host so
 * the rest of the Playground UI stays untouched.
 */

import { PixelAudio } from './pixel-audio.js';
import { PIXEL_STAGE_COUNT, getPixelStage } from './pixel-levels.js';
import { createPixelTextures, createStageSky } from './pixel-textures.js';

const VIEW_WIDTH = 960;
const VIEW_HEIGHT = 600;
const MAX_HEALTH = 3;
const MAX_LIVES = 3;
const PLAYER_SPEED = 300;
const PLAYER_SCALE = 1.5;
const PLAYER_FOOT_OFFSET = 16 * PLAYER_SCALE;
const GROUND_ACCEL = 2600;
const AIR_ACCEL = 1750;
const GROUND_FRICTION = 2800;
const AIR_FRICTION = 420;
const JUMP_VELOCITY = -760;
const MAX_FALL_SPEED = 980;
const COYOTE_MS = 110;
const JUMP_BUFFER_MS = 150;
const INVULN_MS = 1200;
const COMBO_WINDOW_MS = 2600;
const FALL_Y = VIEW_HEIGHT + 70;

const HEART_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 21.2 9.6 19C5 14.8 2 12.1 2 8.6 2 5.8 4.2 3.6 7 3.6c1.9 0 3.7 1 4.9 2.6C13.1 4.6 14.9 3.6 16.8 3.6c2.8 0 5 2.2 5 5 0 3.5-3 6.2-7.6 10.4L12 21.2Z"/></svg>';
const COIN_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3.2" fill="currentColor"/></svg>';
const LIFE_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3.4 19 6v5.6c0 4.6-3 7.9-7 9-4-1.1-7-4.4-7-9V6l7-2.6Z" fill="none" stroke="currentColor" stroke-width="2"/><path d="m8.8 12 2.2 2.2 4.4-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
const ARROW_SVG = {
    left: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5 8 12l7 7"/></svg>',
    right: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 5 7 7-7 7"/></svg>',
    jump: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5M6 11l6-6 6 6"/></svg>',
};

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
}

function overlaps(ax, ay, aw, ah, bx, by, bw, bh) {
    return ax < bx + bw && ax + aw > bx && ay < by + bh && ay + ah > by;
}

function buildPixelDom(host) {
    host.innerHTML = `
        <div class="pg-pixel" data-pixel-root>
            <div class="pg-pixel__frame" data-pixel-frame>
                <div class="pg-pixel__hud">
                    <div class="pg-pixel__hud-row">
                        <div class="pg-pixel__hud-group">
                            <div class="pg-pixel__hearts" data-pixel-hearts role="img" aria-label="Health ${MAX_HEALTH} of ${MAX_HEALTH}"></div>
                            <span class="pg-pixel__chip" data-pixel-lives-chip aria-label="Lives remaining">
                                ${LIFE_SVG}<span>×<b data-pixel-lives>${MAX_LIVES}</b></span>
                            </span>
                            <span class="pg-pixel__chip pg-pixel__chip--coin" aria-label="Collectibles">
                                ${COIN_SVG}<b data-pixel-coins>0</b>
                            </span>
                            <span class="pg-pixel__chip pg-pixel__chip--combo" data-pixel-combo-chip hidden>
                                COMBO <b data-pixel-combo>×1</b>
                            </span>
                        </div>
                        <span class="pg-pixel__stage" data-pixel-stage>1 / ${PIXEL_STAGE_COUNT} · Sunrise Steps</span>
                    </div>
                    <div class="pg-pixel__progress-row">
                        <span class="pg-pixel__progress-label">Stage progress</span>
                        <div class="pg-pixel__progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-pixel-progress-track>
                            <i data-pixel-progress-bar></i>
                        </div>
                        <b class="pg-pixel__progress-value" data-pixel-progress>0%</b>
                    </div>
                </div>

                <div class="pg-pixel__viewport">
                    <div class="pg-pixel__canvas" data-pixel-canvas></div>
                    <div class="pg-pixel__objective" data-pixel-objective data-state="idle" role="status" aria-live="polite">
                        <span class="pg-pixel__objective-dot" aria-hidden="true"></span>
                        <span data-pixel-objective-text>Press Start to begin the climb</span>
                    </div>
                    <div class="pg-pixel__banner" data-pixel-banner hidden aria-live="polite">
                        <span class="pg-pixel__banner-kicker" data-pixel-banner-kicker></span>
                        <strong class="pg-pixel__banner-title" data-pixel-banner-title></strong>
                    </div>
                    <div class="pg-pixel__toast" data-pixel-toast hidden role="status" aria-live="polite"></div>
                </div>

                <div class="pg-pixel__controls" data-pixel-controls>
                    <div class="pg-pixel__move" role="group" aria-label="Movement controls">
                        <button type="button" class="pg-pixel__pad" data-pixel-left aria-label="Move left">${ARROW_SVG.left}</button>
                        <button type="button" class="pg-pixel__pad" data-pixel-right aria-label="Move right">${ARROW_SVG.right}</button>
                    </div>
                    <button type="button" class="pg-pixel__jump" data-pixel-jump aria-label="Jump">${ARROW_SVG.jump}<span>Jump</span></button>
                </div>

                <p class="pg-pixel__hint">
                    <kbd>A</kbd> <kbd>D</kbd> / <kbd>←</kbd> <kbd>→</kbd> to move ·
                    <kbd>Space</kbd> / <kbd>W</kbd> to jump · <kbd>P</kbd> to pause
                </p>
            </div>
        </div>
    `;

    return {
        root: host.querySelector('[data-pixel-root]'),
        frame: host.querySelector('[data-pixel-frame]'),
        hearts: host.querySelector('[data-pixel-hearts]'),
        livesChip: host.querySelector('[data-pixel-lives-chip]'),
        lives: host.querySelector('[data-pixel-lives]'),
        coins: host.querySelector('[data-pixel-coins]'),
        combo: host.querySelector('[data-pixel-combo]'),
        comboPill: host.querySelector('[data-pixel-combo-chip]'),
        stage: host.querySelector('[data-pixel-stage]'),
        progressTrack: host.querySelector('[data-pixel-progress-track]'),
        progressBar: host.querySelector('[data-pixel-progress-bar]'),
        progressValue: host.querySelector('[data-pixel-progress]'),
        canvasHost: host.querySelector('[data-pixel-canvas]'),
        objective: host.querySelector('[data-pixel-objective]'),
        objectiveText: host.querySelector('[data-pixel-objective-text]'),
        banner: host.querySelector('[data-pixel-banner]'),
        bannerKicker: host.querySelector('[data-pixel-banner-kicker]'),
        bannerTitle: host.querySelector('[data-pixel-banner-title]'),
        toast: host.querySelector('[data-pixel-toast]'),
        controls: host.querySelector('[data-pixel-controls]'),
        left: host.querySelector('[data-pixel-left]'),
        right: host.querySelector('[data-pixel-right]'),
        jump: host.querySelector('[data-pixel-jump]'),
    };
}

class PixelHud {
    constructor(dom, options = {}) {
        this.dom = dom;
        this.reducedMotion = Boolean(options.reducedMotion);
        this.onDirection = null;
        this.onJump = null;
        this.onInteract = null;
        this.touchPointers = new Map();
        this.cleanups = [];
        this.bannerTimer = 0;
        this.bannerHideTimer = 0;
        this.toastTimer = 0;
        this.toastHideTimer = 0;
        this.hurtTimer = 0;
        this.jumpPressed = false;

        this.buildHearts();
        this.bindControls();
        this.setHealth(MAX_HEALTH);
        this.setLives(MAX_LIVES);
        this.setCoins(0);
        this.setCombo(0);
        this.setProgress(0);
    }

    buildHearts() {
        this.dom.hearts.innerHTML = Array.from({ length: MAX_HEALTH }, () => (
            `<span class="pg-pixel__heart">${HEART_SVG}</span>`
        )).join('');
        this.heartEls = Array.from(this.dom.hearts.querySelectorAll('.pg-pixel__heart'));
    }

    listen(target, type, handler, options) {
        target.addEventListener(type, handler, options);
        this.cleanups.push(() => target.removeEventListener(type, handler, options));
    }

    setTheme(theme) {
        this.dom.root.style.setProperty('--pj-accent', theme.accent);
        this.dom.root.style.setProperty('--pj-accent-soft', theme.accentSoft);
    }

    setHealth(health) {
        const safeHealth = clamp(Math.floor(health), 0, MAX_HEALTH);
        this.heartEls.forEach((heart, index) => {
            heart.classList.toggle('is-empty', index >= safeHealth);
        });
        this.dom.hearts.setAttribute('aria-label', `Health ${safeHealth} of ${MAX_HEALTH}`);
        this.dom.hearts.classList.toggle('is-critical', safeHealth === 1);
    }

    setLives(lives) {
        const safeLives = clamp(Math.floor(lives), 0, MAX_LIVES);
        this.dom.lives.textContent = String(safeLives);
        this.dom.livesChip.classList.toggle('is-low', safeLives <= 1);
        this.dom.livesChip.setAttribute('aria-label', `${safeLives} ${safeLives === 1 ? 'life' : 'lives'} remaining`);
    }

    setCoins(coins) {
        this.dom.coins.textContent = String(Math.max(0, Math.floor(coins)));
    }

    setCombo(multiplier) {
        const value = clamp(Math.floor(multiplier), 0, 5);
        this.dom.combo.textContent = `×${Math.max(1, value)}`;
        this.dom.comboPill.hidden = value < 2;
        this.dom.comboPill.classList.toggle('is-hot', value >= 4);
    }

    setStage(index, total, name) {
        this.dom.stage.textContent = `${index} / ${total} · ${name}`;
    }

    setProgress(percent) {
        const value = clamp(Math.round(percent), 0, 100);
        this.dom.progressBar.style.width = `${value}%`;
        this.dom.progressValue.textContent = `${value}%`;
        this.dom.progressTrack.setAttribute('aria-valuenow', String(value));
    }

    setObjective(text, state = 'reach') {
        this.dom.objectiveText.textContent = text;
        this.dom.objective.dataset.state = state;
    }

    setPlaying(playing) {
        this.dom.root.classList.toggle('is-playing', Boolean(playing));
        [this.dom.left, this.dom.right, this.dom.jump].forEach((button) => {
            button.disabled = !playing;
        });
        if (!playing) {
            this.touchPointers.clear();
            this.syncDirection();
            this.resetJump();
            this.dom.left.classList.remove('is-pressed');
            this.dom.right.classList.remove('is-pressed');
        }
    }

    bindControls() {
        const releasePointer = (event) => {
            if (this.touchPointers.delete(event.pointerId)) {
                this.syncDirection();
            }
        };

        [this.dom.left, this.dom.right].forEach((button) => {
            const direction = button === this.dom.left ? 'left' : 'right';
            this.listen(button, 'pointerdown', (event) => {
                if (button.disabled) {
                    return;
                }
                event.preventDefault();
                this.touchPointers.set(event.pointerId, direction);
                button.classList.add('is-pressed');
                this.syncDirection();
                if (this.onInteract) {
                    this.onInteract();
                }
            });
            this.listen(button, 'pointerup', releasePointer);
            this.listen(button, 'pointercancel', releasePointer);
            this.listen(button, 'pointerleave', releasePointer);
            this.listen(button, 'lostpointercapture', releasePointer);
        });

        this.listen(this.dom.jump, 'pointerdown', (event) => {
            if (this.dom.jump.disabled) {
                return;
            }
            event.preventDefault();
            this.jumpPressed = true;
            this.dom.jump.classList.add('is-pressed');
            if (this.onInteract) {
                this.onInteract();
            }
            if (this.onJump) {
                this.onJump(true);
            }
        });

        const releaseJump = () => this.resetJump();
        this.listen(window, 'pointerup', (event) => {
            releasePointer(event);
            releaseJump();
        });
        this.listen(window, 'pointercancel', (event) => {
            releasePointer(event);
            releaseJump();
        });
        this.listen(this.dom.jump, 'pointerup', releaseJump);
        this.listen(this.dom.jump, 'pointercancel', releaseJump);
        this.listen(this.dom.jump, 'pointerleave', releaseJump);

        this.listen(window, 'blur', () => {
            this.touchPointers.clear();
            this.syncDirection();
            this.dom.left.classList.remove('is-pressed');
            this.dom.right.classList.remove('is-pressed');
            releaseJump();
        });

        this.listen(this.dom.root, 'contextmenu', (event) => event.preventDefault());
    }

    resetJump() {
        if (this.jumpPressed) {
            this.jumpPressed = false;
            this.dom.jump.classList.remove('is-pressed');
            if (this.onJump) {
                this.onJump(false);
            }
        }
    }

    syncDirection() {
        const directions = new Set(this.touchPointers.values());
        this.dom.left.classList.toggle('is-pressed', directions.has('left'));
        this.dom.right.classList.toggle('is-pressed', directions.has('right'));
        if (this.onDirection) {
            this.onDirection({
                left: directions.has('left'),
                right: directions.has('right'),
            });
        }
    }

    showBanner(kicker, title, durationMs = 2000) {
        window.clearTimeout(this.bannerTimer);
        window.clearTimeout(this.bannerHideTimer);
        this.dom.bannerKicker.textContent = kicker;
        this.dom.bannerTitle.textContent = title;
        this.dom.banner.hidden = false;
        this.dom.banner.classList.remove('is-visible');
        // Force a reflow so consecutive banners animate in.
        void this.dom.banner.offsetWidth;
        this.dom.banner.classList.add('is-visible');

        this.bannerTimer = window.setTimeout(() => {
            this.dom.banner.classList.remove('is-visible');
            this.bannerHideTimer = window.setTimeout(() => {
                this.dom.banner.hidden = true;
            }, this.reducedMotion ? 0 : 280);
        }, Math.max(700, durationMs));
    }

    showToast(message, durationMs = 2300) {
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
        }, 340);
    }

    destroy() {
        window.clearTimeout(this.bannerTimer);
        window.clearTimeout(this.bannerHideTimer);
        window.clearTimeout(this.toastTimer);
        window.clearTimeout(this.toastHideTimer);
        window.clearTimeout(this.hurtTimer);
        this.cleanups.forEach((cleanup) => cleanup());
        this.cleanups = [];
        this.touchPointers.clear();
    }
}

function createPixelSceneClass(deps) {
    const { Phaser, bridge, hud, audio, reducedMotion } = deps;

    return class PixelJumperScene extends Phaser.Scene {
        constructor() {
            super('PixelJumperScene');

            this.mode = 'idle';
            this.stage = null;
            this.stageIndex = 1;
            this.score = 0;
            this.coins = 0;
            this.gems = 0;
            this.health = MAX_HEALTH;
            this.lives = MAX_LIVES;
            this.combo = 0;
            this.comboExpiresAt = 0;
            this.runVictory = false;
            this.gameOverEmitted = false;

            this.player = null;
            this.keyState = { left: false, right: false };
            this.touchState = { left: false, right: false };
            this.jumpHeld = false;
            this.jumpBufferedAt = -1;
            this.jumpCutAvailable = false;
            this.lastGroundedAt = -9999;
            this.invulnUntil = 0;
            this.hurtPoseUntil = 0;

            this.respawnPoint = { x: 110, y: 448 };
            this.activeCheckpoint = -1;
            this.stageStartedAt = 0;
            this.lastProgressPct = -1;
            this.transitionEvent = null;

            this.movers = [];
            this.saws = [];
            this.hazards = [];
            this.enemies = [];
            this.pickups = [];
            this.checkpoints = [];
            this.portal = null;
            this.portalGlow = null;

            this.solids = null;
            this.moverBodies = null;
            this.decor = null;
            this.pickupGroup = null;
            this.keyCleanup = null;
            this.startedAt = 0;
        }

        create() {
            this.cameras.main.setBackgroundColor('#090c1b');
            createPixelTextures(this);
            this.createAnimations();
            this.createBackdrop();
            this.createGroups();
            this.createPlayer();
            this.createColliders();
            this.bindKeys();

            this.buildStage(1, { announce: false });
            this.mode = 'idle';
            hud.setPlaying(false);
            hud.setObjective('Press Start to begin the climb', 'idle');
            hud.setStage(1, PIXEL_STAGE_COUNT, this.stage.name);
            hud.setProgress(0);

            this.events.once('shutdown', () => this.cleanupKeys());
            this.events.once('destroy', () => this.cleanupKeys());

            deps.onDebugScene(this);
            deps.onReady();
        }

        createAnimations() {
            if (!this.anims.exists('pj-idle')) {
                this.anims.create({
                    key: 'pj-idle',
                    frames: [{ key: 'pj-hero-0' }, { key: 'pj-hero-1' }],
                    frameRate: 2,
                    repeat: -1,
                });
            }
            if (!this.anims.exists('pj-run')) {
                this.anims.create({
                    key: 'pj-run',
                    frames: [
                        { key: 'pj-hero-2' },
                        { key: 'pj-hero-3' },
                        { key: 'pj-hero-4' },
                        { key: 'pj-hero-5' },
                    ],
                    frameRate: 12,
                    repeat: -1,
                });
            }
            if (!this.anims.exists('pj-jump')) {
                this.anims.create({ key: 'pj-jump', frames: [{ key: 'pj-hero-6' }], frameRate: 1 });
            }
            if (!this.anims.exists('pj-fall')) {
                this.anims.create({ key: 'pj-fall', frames: [{ key: 'pj-hero-7' }], frameRate: 1 });
            }
            if (!this.anims.exists('pj-hurt')) {
                this.anims.create({ key: 'pj-hurt', frames: [{ key: 'pj-hero-8' }], frameRate: 1 });
            }
        }

        createBackdrop() {
            this.sky = this.add.image(0, 0, 'pj-sky-1')
                .setOrigin(0, 0)
                .setScrollFactor(0)
                .setDepth(0)
                .setDisplaySize(VIEW_WIDTH, VIEW_HEIGHT);

            this.orb = this.add.image(720, 128, 'pj-orb')
                .setScrollFactor(0)
                .setDepth(1)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setAlpha(0.9);

            this.clouds = this.add.tileSprite(0, 48, VIEW_WIDTH, 200, 'pj-clouds')
                .setOrigin(0, 0)
                .setScrollFactor(0)
                .setDepth(2);

            this.mountainsFar = this.add.tileSprite(0, 0, VIEW_WIDTH, 540, 'pj-mountains-far')
                .setOrigin(0, 0)
                .setScrollFactor(0)
                .setDepth(3)
                .setAlpha(0.55);

            this.ruins = this.add.tileSprite(0, 0, VIEW_WIDTH, 540, 'pj-ruins')
                .setOrigin(0, 0)
                .setScrollFactor(0)
                .setDepth(4)
                .setAlpha(0.72);

            this.mountainsNear = this.add.tileSprite(0, 0, VIEW_WIDTH, 540, 'pj-mountains-near')
                .setOrigin(0, 0)
                .setScrollFactor(0)
                .setDepth(5)
                .setAlpha(0.86);

            this.abyss = this.add.rectangle(0, 464, VIEW_WIDTH, VIEW_HEIGHT - 464, 0x070a18, 0.94)
                .setOrigin(0, 0)
                .setScrollFactor(0)
                .setDepth(6);
        }

        createGroups() {
            this.solids = this.physics.add.staticGroup();
            this.moverBodies = this.physics.add.staticGroup();
            this.decor = this.add.group();
            this.pickupGroup = this.add.group();
        }

        createPlayer() {
            this.player = this.physics.add.sprite(110, 448, 'pj-hero-0');
            this.player.setDepth(30);
            this.player.setCollideWorldBounds(true);
            this.player.body.setSize(16, 28);
            this.player.body.setOffset(8, 4);
            this.player.setMaxVelocity(PLAYER_SPEED, MAX_FALL_SPEED);
            this.player.setScale(PLAYER_SCALE);
            this.player.play('pj-idle');
        }

        createColliders() {
            this.physics.add.collider(this.player, this.solids);
            this.physics.add.collider(this.player, this.moverBodies);
        }

        applyStageBackdrop(stage) {
            const theme = stage.theme;
            const skyKey = createStageSky(this, stage);
            this.sky.setTexture(skyKey);
            this.sky.setDisplaySize(VIEW_WIDTH, VIEW_HEIGHT);

            this.orb
                .setPosition(theme.orbX, theme.orbY)
                .setTint(theme.orb)
                .setDisplaySize(theme.orbRadius * 2.8, theme.orbRadius * 2.8)
                .setAlpha(0.86);

            this.clouds
                .setTint(theme.cloud)
                .setAlpha(Math.min(0.62, theme.cloudAlpha * 1.7));

            this.mountainsFar.setTint(theme.mountainFar);
            this.ruins.setTint(theme.ruins);
            this.mountainsNear.setTint(theme.mountainNear);

            hud.setTheme(theme);
        }

        updateBackdrop(time) {
            if (!this.sky) {
                return;
            }

            if (reducedMotion) {
                this.clouds.tilePositionX = 0;
                this.mountainsFar.tilePositionX = 0;
                this.ruins.tilePositionX = 0;
                this.mountainsNear.tilePositionX = 0;
                return;
            }

            const scrollX = this.cameras.main.scrollX;
            this.clouds.tilePositionX = scrollX * 0.03 + time * 0.002;
            this.mountainsFar.tilePositionX = scrollX * 0.06;
            this.ruins.tilePositionX = scrollX * 0.13;
            this.mountainsNear.tilePositionX = scrollX * 0.22;
        }

        addSolid(cx, cy, width, height) {
            const rect = this.add.rectangle(cx, cy, width, height, 0x000000, 0);
            this.solids.add(rect);
            if (!rect.body) {
                this.physics.add.existing(rect, true);
            }
            rect.body.updateFromGameObject();
            return rect;
        }

        buildStage(index, options = {}) {
            const stageIndex = clamp(Math.floor(Number(index) || 1), 1, PIXEL_STAGE_COUNT);
            const stage = getPixelStage(stageIndex);

            if (this.transitionEvent) {
                this.transitionEvent.remove(false);
                this.transitionEvent = null;
            }

            this.tweens.killAll();
            this.solids.clear(true, true);
            this.moverBodies.clear(true, true);
            this.decor.clear(true, true);
            this.pickupGroup.clear(true, true);

            this.movers = [];
            this.saws = [];
            this.hazards = [];
            this.enemies = [];
            this.pickups = [];
            this.checkpoints = [];
            this.portal = null;
            this.portalGlow = null;

            this.stage = stage;
            this.stageIndex = stageIndex;
            this.stageStartedAt = this.time.now;
            this.respawnPoint = { x: stage.start.x, y: stage.start.y - PLAYER_FOOT_OFFSET };
            this.activeCheckpoint = -1;
            this.combo = 0;
            this.comboExpiresAt = 0;
            this.lastProgressPct = -1;
            this.jumpBufferedAt = -1;
            this.jumpHeld = false;
            this.jumpCutAvailable = false;
            this.hurtPoseUntil = 0;

            this.applyStageBackdrop(stage);

            this.physics.world.setBounds(0, -240, stage.width, VIEW_HEIGHT + 520);
            this.cameras.main.setBounds(0, 0, stage.width, VIEW_HEIGHT);

            this.buildGrounds(stage);
            this.buildPlatforms(stage);
            this.buildMovers(stage);
            this.buildHazards(stage);
            this.buildEnemies(stage);
            this.buildPickups(stage);
            this.buildCheckpoints(stage);
            this.buildPortal(stage);

            this.player.setVisible(true).setAlpha(1).clearTint();
            this.player.body.enable = true;
            this.player.body.setAllowGravity(true);
            this.player.body.reset(this.respawnPoint.x, this.respawnPoint.y);
            this.player.body.setVelocity(0, 0);
            this.player.setFlipX(false);
            this.player.play('pj-idle');

            this.cameras.main.startFollow(this.player, true, 0.14, 0.14);
            this.cameras.main.setDeadzone(180, 120);
            this.cameras.main.centerOn(this.respawnPoint.x, this.respawnPoint.y);

            hud.setHealth(this.health);
            hud.setLives(this.lives);
            hud.setCoins(this.coins);
            hud.setCombo(0);
            hud.setStage(stageIndex, PIXEL_STAGE_COUNT, stage.name);
            hud.setProgress(0);

            if (options.announce !== false) {
                this.announceStage();
            }
        }

        announceStage() {
            const finalStage = this.stageIndex === PIXEL_STAGE_COUNT;
            hud.showBanner(
                `Stage ${this.stageIndex} / ${PIXEL_STAGE_COUNT}`,
                this.stage.name,
                finalStage ? 2400 : 1900
            );
            hud.setObjective(
                finalStage ? 'Reach the citadel gate — final stage' : 'Reach the golden gate →',
                finalStage ? 'final' : 'reach'
            );
            if (finalStage) {
                hud.showToast('The last climb. Watch the saws and keep your footing.', 2600);
            } else if (this.stageIndex > 1) {
                hud.showToast(this.stage.subtitle, 2300);
            }
        }

        buildGrounds(stage) {
            stage.grounds.forEach((ground, groundIndex) => {
                this.addSolid(ground.x + ground.w / 2, ground.y + ground.h / 2, ground.w, ground.h);

                const stone = this.add.tileSprite(ground.x, ground.y + 8, ground.w, 140, 'pj-stone')
                    .setOrigin(0, 0)
                    .setDepth(10);
                this.decor.add(stone);

                const top = this.add.tileSprite(ground.x, ground.y, ground.w, 8, 'pj-top')
                    .setOrigin(0, 0)
                    .setDepth(12);
                this.decor.add(top);

                const tuftCount = Math.min(9, Math.floor(ground.w / 120));
                for (let i = 0; i < tuftCount; i += 1) {
                    const x = ground.x + 24 + ((i * 137 + groundIndex * 61) % Math.max(1, ground.w - 48));
                    const tuft = this.add.image(x, ground.y + 1, 'pj-tuft')
                        .setOrigin(0.5, 1)
                        .setAlpha(0.55)
                        .setDepth(13);
                    this.decor.add(tuft);
                }
            });
        }

        buildPlatforms(stage) {
            stage.platforms.forEach((platform, index) => {
                this.addSolid(platform.x + platform.w / 2, platform.y + platform.h / 2, platform.w, platform.h);

                const stone = this.add.tileSprite(platform.x, platform.y, platform.w, platform.h, 'pj-stone')
                    .setOrigin(0, 0)
                    .setDepth(10);
                this.decor.add(stone);

                const top = this.add.tileSprite(platform.x, platform.y, platform.w, 8, 'pj-top')
                    .setOrigin(0, 0)
                    .setDepth(12);
                this.decor.add(top);

                const shadow = this.add.rectangle(platform.x + 2, platform.y + platform.h, platform.w - 4, 3, 0x05070f, 0.28)
                    .setOrigin(0, 0)
                    .setDepth(9);
                this.decor.add(shadow);

                if (index % 2 === 0) {
                    const tuft = this.add.image(
                        platform.x + platform.w * 0.6,
                        platform.y + 1,
                        'pj-tuft'
                    ).setOrigin(0.5, 1).setAlpha(0.5).setDepth(13);
                    this.decor.add(tuft);
                }
            });
        }

        buildMovers(stage) {
            stage.movers.forEach((mover, index) => {
                const sprite = this.add.tileSprite(
                    mover.x1 + mover.w / 2,
                    mover.y + mover.h / 2,
                    mover.w,
                    mover.h,
                    'pj-mover'
                ).setDepth(12);
                this.moverBodies.add(sprite);
                if (!sprite.body) {
                    this.physics.add.existing(sprite, true);
                }
                sprite.body.updateFromGameObject();

                this.movers.push({
                    sprite,
                    x1: mover.x1,
                    x2: mover.x2,
                    y: mover.y,
                    w: mover.w,
                    h: mover.h,
                    speed: mover.speed,
                    phase: (index * 0.37) % 1,
                    dx: 0,
                });
            });
        }

        buildHazards(stage) {
            stage.spikes.forEach((spike, index) => {
                const spikes = this.add.tileSprite(spike.x, spike.y, spike.w, 16, 'pj-spike')
                    .setOrigin(0, 1)
                    .setDepth(14);
                this.decor.add(spikes);
                this.hazards.push({
                    type: 'spikes',
                    x: spike.x,
                    y: spike.y,
                    w: spike.w,
                    h: 16,
                    index,
                });
            });

            stage.saws.forEach((saw, index) => {
                const sprite = this.add.image(saw.x1, saw.y, 'pj-saw').setDepth(16);
                this.decor.add(sprite);
                this.saws.push({
                    sprite,
                    x1: saw.x1,
                    x2: saw.x2,
                    y: saw.y,
                    speed: saw.speed,
                    phase: (index * 0.29) % 1,
                    rotation: index * 0.7,
                });
            });
        }

        buildEnemies(stage) {
            stage.enemies.forEach((enemy, index) => {
                const sprite = this.add.image(enemy.x, stage.groundY, 'pj-bug-0')
                    .setOrigin(0.5, 1)
                    .setDepth(22);
                const shadow = this.add.ellipse(enemy.x, stage.groundY - 1, 26, 7, 0x000000, 0.26)
                    .setDepth(21);
                this.decor.add(sprite);
                this.decor.add(shadow);

                this.enemies.push({
                    sprite,
                    shadow,
                    min: enemy.min,
                    max: enemy.max,
                    dir: index % 2 === 0 ? 1 : -1,
                    speed: 42 + stage.index * 5,
                    frame: 0,
                    animAt: 0,
                    alive: true,
                });
            });
        }

        buildPickups(stage) {
            stage.coins.forEach((coin, index) => {
                const key = coin.type === 'gem' ? 'pj-gem' : 'pj-coin';
                const sprite = this.add.image(coin.x, coin.y, key).setDepth(20);
                this.pickupGroup.add(sprite);

                if (!reducedMotion) {
                    this.tweens.add({
                        targets: sprite,
                        y: coin.y - 4,
                        yoyo: true,
                        repeat: -1,
                        duration: 680 + (index % 6) * 55,
                        ease: 'Sine.inOut',
                        delay: (index % 5) * 90,
                    });
                }

                this.pickups.push({
                    type: coin.type,
                    sprite,
                    x: coin.x,
                    y: coin.y,
                    radius: coin.type === 'gem' ? 22 : 18,
                });
            });

            stage.hearts.forEach((heart, index) => {
                const sprite = this.add.image(heart.x, heart.y, 'pj-heart-pickup').setDepth(20);
                this.pickupGroup.add(sprite);

                if (!reducedMotion) {
                    this.tweens.add({
                        targets: sprite,
                        y: heart.y - 5,
                        yoyo: true,
                        repeat: -1,
                        duration: 820 + index * 80,
                        ease: 'Sine.inOut',
                    });
                }

                this.pickups.push({ type: 'heart', sprite, x: heart.x, y: heart.y, radius: 21 });
            });
        }

        buildCheckpoints(stage) {
            stage.checkpoints.forEach((checkpoint, index) => {
                const pole = this.add.image(checkpoint.x, stage.groundY, 'pj-pole')
                    .setOrigin(0.5, 1)
                    .setDepth(18);
                const flag = this.add.image(checkpoint.x + 3, stage.groundY - 55, 'pj-flag')
                    .setOrigin(0, 0)
                    .setTint(0x8b93b8)
                    .setDepth(19);
                this.decor.add(pole);
                this.decor.add(flag);

                this.checkpoints.push({
                    x: checkpoint.x,
                    y: stage.groundY,
                    pole,
                    flag,
                    glow: null,
                    active: false,
                    index,
                });
            });
        }

        buildPortal(stage) {
            const goal = stage.goal;
            const theme = stage.theme;

            this.portalGlow = this.add.image(goal.x, goal.y - 42, 'pj-glow')
                .setTint(theme.topTint)
                .setScale(1.9)
                .setAlpha(0.34)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setDepth(17);
            this.decor.add(this.portalGlow);

            this.portal = this.add.image(goal.x, goal.y, 'pj-portal')
                .setOrigin(0.5, 1)
                .setDepth(19);
            this.decor.add(this.portal);

            if (!reducedMotion) {
                this.tweens.add({
                    targets: this.portalGlow,
                    alpha: { from: 0.24, to: 0.46 },
                    scale: { from: 1.7, to: 2.1 },
                    yoyo: true,
                    repeat: -1,
                    duration: 1450,
                    ease: 'Sine.inOut',
                });
                this.tweens.add({
                    targets: this.portal,
                    alpha: { from: 0.88, to: 1 },
                    yoyo: true,
                    repeat: -1,
                    duration: 1100,
                    ease: 'Sine.inOut',
                });
            }
        }

        bindKeys() {
            const isJump = (event) => (
                event.code === 'Space'
                || event.code === 'KeyW'
                || event.code === 'ArrowUp'
                || event.code === 'KeyZ'
            );

            const onKeyDown = (event) => {
                if (event.altKey || event.ctrlKey || event.metaKey) {
                    return;
                }
                if (this.mode !== 'playing' || this.scene.isPaused()) {
                    return;
                }

                if (event.code === 'ArrowLeft' || event.code === 'KeyA') {
                    this.keyState.left = true;
                    event.preventDefault();
                    return;
                }
                if (event.code === 'ArrowRight' || event.code === 'KeyD') {
                    this.keyState.right = true;
                    event.preventDefault();
                    return;
                }
                if (isJump(event) && !event.repeat) {
                    audio.unlock();
                    this.pressJump();
                    event.preventDefault();
                }
            };

            const onKeyUp = (event) => {
                if (event.code === 'ArrowLeft' || event.code === 'KeyA') {
                    this.keyState.left = false;
                    return;
                }
                if (event.code === 'ArrowRight' || event.code === 'KeyD') {
                    this.keyState.right = false;
                    return;
                }
                if (isJump(event)) {
                    this.releaseJump();
                }
            };

            const reset = () => {
                this.keyState.left = false;
                this.keyState.right = false;
                this.releaseJump();
            };

            window.addEventListener('keydown', onKeyDown);
            window.addEventListener('keyup', onKeyUp);
            window.addEventListener('blur', reset);

            this.keyCleanup = () => {
                window.removeEventListener('keydown', onKeyDown);
                window.removeEventListener('keyup', onKeyUp);
                window.removeEventListener('blur', reset);
                reset();
                this.keyCleanup = null;
            };
        }

        cleanupKeys() {
            if (this.keyCleanup) {
                this.keyCleanup();
            }
        }

        setTouchDirection(direction) {
            this.touchState.left = Boolean(direction.left);
            this.touchState.right = Boolean(direction.right);
        }

        setTouchJump(pressed) {
            if (this.mode !== 'playing' || this.scene.isPaused()) {
                return;
            }
            if (pressed) {
                this.pressJump();
            } else {
                this.releaseJump();
            }
        }

        pressJump() {
            if (this.mode !== 'playing' || this.scene.isPaused()) {
                return;
            }
            this.jumpHeld = true;
            this.jumpBufferedAt = this.time.now;
            if (this.canJump()) {
                this.doJump();
            }
        }

        releaseJump() {
            this.jumpHeld = false;
            if (this.jumpCutAvailable && this.player && this.player.body.velocity.y < -220) {
                this.player.body.setVelocityY(this.player.body.velocity.y * 0.48);
            }
            this.jumpCutAvailable = false;
        }

        canJump() {
            if (!this.player || !this.player.body) {
                return false;
            }
            const onGround = this.player.body.blocked.down || this.player.body.touching.down;
            return onGround || this.time.now - this.lastGroundedAt <= COYOTE_MS;
        }

        doJump() {
            this.player.body.setVelocityY(JUMP_VELOCITY);
            this.jumpBufferedAt = -1;
            this.jumpCutAvailable = true;
            this.lastGroundedAt = -9999;
            audio.playJump();
            this.spawnBurst(this.player.x, this.player.y + PLAYER_FOOT_OFFSET, 0xd8e0ff, 5);
        }

        startRun() {
            this.resumeIfPaused();
            this.score = 0;
            this.coins = 0;
            this.gems = 0;
            this.health = MAX_HEALTH;
            this.lives = MAX_LIVES;
            this.combo = 0;
            this.comboExpiresAt = 0;
            this.invulnUntil = 0;
            this.gameOverEmitted = false;
            this.runVictory = false;
            this.jumpHeld = false;
            this.jumpBufferedAt = -1;
            this.jumpCutAvailable = false;
            this.startedAt = this.time.now;

            hud.setHealth(this.health);
            hud.setLives(this.lives);
            hud.setCoins(0);
            hud.setCombo(0);
            this.buildStage(1, { announce: false });

            this.mode = 'playing';
            hud.setPlaying(true);
            hud.setObjective('Reach the golden gate →', 'reach');
            this.announceStage();
            bridge.emit('scoreUpdated', { score: 0 });
            audio.unlock();
            audio.playStart();

            if (!reducedMotion) {
                this.cameras.main.fadeIn(280, 8, 11, 24);
            }
        }

        pauseGame() {
            if (!this.scene.isPaused()) {
                this.keyState.left = false;
                this.keyState.right = false;
                this.releaseJump();
                hud.setPlaying(false);
                audio.playPause();
                this.scene.pause();
            }
        }

        resumeGame() {
            if (this.scene.isPaused()) {
                this.scene.resume();
                audio.playPause();
            }
            this.keyState.left = false;
            this.keyState.right = false;
            this.releaseJump();
            if (this.mode === 'playing') {
                hud.setPlaying(true);
            }
        }

        resumeIfPaused() {
            if (this.scene.isPaused()) {
                this.scene.resume();
            }
            this.keyState.left = false;
            this.keyState.right = false;
            this.releaseJump();
        }

        update(time, delta) {
            this.updateBackdrop(time);

            if (!this.player || !this.stage) {
                return;
            }

            if (this.mode !== 'playing') {
                this.updateIdleEffects(time);
                return;
            }

            const dt = clamp(delta, 0, 34) / 1000;

            this.updateMovers(time);
            this.carryOnMovers();
            this.updatePlayer(time, dt);
            this.updateSaws(time, dt);
            this.updateEnemies(time, dt);
            this.updatePickups(time);
            this.updateCheckpoints();
            this.updateCombo(time);
            this.updateProgress();
            this.updatePortal();

            if (this.player.y > FALL_Y) {
                this.handleFall();
            }
        }

        updateIdleEffects(time) {
            this.updateMovers(time);
            this.updateSaws(time, 0.016);
        }

        updateMovers(time) {
            this.movers.forEach((mover) => {
                const span = Math.max(1, mover.x2 - mover.x1);
                const cycle = ((time / 1000) * (mover.speed / span) + mover.phase) % 2;
                const offset = cycle <= 1 ? cycle : 2 - cycle;
                const nextX = mover.x1 + offset * span + mover.w / 2;
                mover.dx = nextX - mover.sprite.x;
                mover.sprite.x = nextX;
                mover.sprite.body.updateFromGameObject();
            });
        }

        carryOnMovers() {
            if (!this.player || !this.player.body) {
                return;
            }
            const feet = this.player.y + PLAYER_FOOT_OFFSET;
            const body = this.player.body;

            this.movers.forEach((mover) => {
                if (Math.abs(mover.dx) < 0.001) {
                    return;
                }
                const onTop = Math.abs(feet - mover.y) <= 9;
                const withinX = this.player.x + 8 > mover.sprite.x - mover.w / 2 - 2
                    && this.player.x - 8 < mover.sprite.x + mover.w / 2 + 2;
                if (onTop && withinX && body.velocity.y >= -20) {
                    this.player.x += mover.dx;
                }
            });
        }

        updatePlayer(time, dt) {
            const body = this.player.body;
            const onGround = body.blocked.down || body.touching.down;
            if (onGround) {
                this.lastGroundedAt = time;
            }

            const left = this.keyState.left || this.touchState.left;
            const right = this.keyState.right || this.touchState.right;
            const direction = (right ? 1 : 0) - (left ? 1 : 0);

            if (direction !== 0) {
                body.setAccelerationX(direction * (onGround ? GROUND_ACCEL : AIR_ACCEL));
                this.player.setFlipX(direction < 0);
            } else {
                body.setAccelerationX(0);
                const deceleration = (onGround ? GROUND_FRICTION : AIR_FRICTION) * dt;
                const vx = body.velocity.x;
                if (Math.abs(vx) <= deceleration) {
                    body.setVelocityX(0);
                } else {
                    body.setVelocityX(vx - Math.sign(vx) * deceleration);
                }
            }

            if (Math.abs(body.velocity.x) > PLAYER_SPEED) {
                body.setVelocityX(clamp(body.velocity.x, -PLAYER_SPEED, PLAYER_SPEED));
            }

            if (this.jumpBufferedAt >= 0 && time - this.jumpBufferedAt <= JUMP_BUFFER_MS) {
                if (onGround || time - this.lastGroundedAt <= COYOTE_MS) {
                    this.doJump();
                }
            }

            if (!this.jumpHeld && this.jumpCutAvailable && body.velocity.y < -220) {
                body.setVelocityY(body.velocity.y * 0.48);
                this.jumpCutAvailable = false;
            }

            if (body.velocity.y > MAX_FALL_SPEED) {
                body.setVelocityY(MAX_FALL_SPEED);
            }

            const invulnerable = time < this.invulnUntil;
            if (invulnerable) {
                this.player.setTint(0xffb3c4);
            } else if (this.player.isTinted) {
                this.player.clearTint();
            }

            if (!onGround) {
                if (time < this.hurtPoseUntil) {
                    this.player.play('pj-hurt', true);
                } else if (body.velocity.y < -40) {
                    this.player.play('pj-jump', true);
                } else {
                    this.player.play('pj-fall', true);
                }
            } else if (time < this.hurtPoseUntil) {
                this.player.play('pj-hurt', true);
            } else if (Math.abs(body.velocity.x) > 24) {
                this.player.play('pj-run', true);
            } else {
                this.player.play('pj-idle', true);
            }
        }

        updateSaws(time, dt) {
            this.saws.forEach((saw) => {
                const span = Math.max(1, saw.x2 - saw.x1);
                const cycle = ((time / 1000) * (saw.speed / span) + saw.phase) % 2;
                const offset = cycle <= 1 ? cycle : 2 - cycle;
                saw.sprite.x = saw.x1 + offset * span;
                saw.sprite.y = saw.y;
                saw.rotation += dt * 3.4;
                saw.sprite.setRotation(saw.rotation);

                if (this.mode !== 'playing' || !this.player) {
                    return;
                }
                const body = this.player.body;
                const nearestX = clamp(saw.sprite.x, body.x, body.x + body.width);
                const nearestY = clamp(saw.sprite.y, body.y, body.y + body.height);
                const dx = saw.sprite.x - nearestX;
                const dy = saw.sprite.y - nearestY;
                if (dx * dx + dy * dy < 15 * 15) {
                    this.hurtPlayer(1, saw.sprite.x, 'saw');
                }
            });
        }

        updateEnemies(time, dt) {
            this.enemies.forEach((enemy) => {
                if (!enemy.alive) {
                    return;
                }

                enemy.sprite.x += enemy.dir * enemy.speed * dt;
                if (enemy.sprite.x <= enemy.min) {
                    enemy.sprite.x = enemy.min;
                    enemy.dir = 1;
                } else if (enemy.sprite.x >= enemy.max) {
                    enemy.sprite.x = enemy.max;
                    enemy.dir = -1;
                }
                enemy.sprite.setFlipX(enemy.dir < 0);
                enemy.shadow.x = enemy.sprite.x;

                if (!reducedMotion && time >= enemy.animAt) {
                    enemy.frame = enemy.frame === 0 ? 1 : 0;
                    enemy.sprite.setTexture(`pj-bug-${enemy.frame}`);
                    enemy.animAt = time + 190;
                }

                if (!this.player) {
                    return;
                }

                const body = this.player.body;
                const enemyRect = {
                    x: enemy.sprite.x - 12,
                    y: enemy.sprite.y - 18,
                    w: 24,
                    h: 18,
                };
                if (!overlaps(body.x, body.y, body.width, body.height, enemyRect.x, enemyRect.y, enemyRect.w, enemyRect.h)) {
                    return;
                }

                const feet = body.y + body.height;
                const falling = body.velocity.y > 40;
                if (falling && feet <= enemyRect.y + 12) {
                    this.stompEnemy(enemy);
                } else {
                    this.hurtPlayer(1, enemy.sprite.x, 'enemy');
                }
            });
        }

        stompEnemy(enemy) {
            if (!enemy.alive) {
                return;
            }
            enemy.alive = false;
            this.player.body.setVelocityY(-430);
            this.jumpCutAvailable = false;
            this.jumpHeld = false;

            const multiplier = this.registerCombo();
            const points = 100 * multiplier;
            this.addScore(points, { x: enemy.sprite.x, y: enemy.sprite.y - 24 }, '#ffd166', multiplier);
            audio.playStomp();
            this.spawnBurst(enemy.sprite.x, enemy.sprite.y - 8, 0xffb454, 12);

            enemy.shadow.destroy();
            if (reducedMotion) {
                enemy.sprite.destroy();
            } else {
                this.tweens.add({
                    targets: enemy.sprite,
                    scaleY: 0.35,
                    alpha: 0,
                    y: enemy.sprite.y + 2,
                    duration: 180,
                    ease: 'Quad.out',
                    onComplete: () => enemy.sprite.destroy(),
                });
            }
        }

        updatePickups(time) {
            for (let i = this.pickups.length - 1; i >= 0; i -= 1) {
                const pickup = this.pickups[i];
                if (!pickup.sprite.active) {
                    this.pickups.splice(i, 1);
                    continue;
                }

                const dx = this.player.x - pickup.sprite.x;
                const dy = (this.player.y + 2) - pickup.sprite.y;
                if (dx * dx + dy * dy <= pickup.radius * pickup.radius) {
                    this.pickups.splice(i, 1);
                    this.collectPickup(pickup);
                }
            }

            this.hazards.forEach((hazard) => {
                if (hazard.type !== 'spikes') {
                    return;
                }
                const body = this.player.body;
                if (overlaps(body.x + 2, body.y, body.width - 4, body.height, hazard.x + 3, hazard.y - 13, hazard.w - 6, 13)) {
                    this.hurtPlayer(1, hazard.x + hazard.w / 2, 'spikes');
                }
            });
        }

        collectPickup(pickup) {
            this.tweens.killTweensOf(pickup.sprite);

            if (pickup.type === 'heart') {
                if (this.health < MAX_HEALTH) {
                    this.health += 1;
                    hud.setHealth(this.health);
                    hud.showToast('Heart collected — health restored.', 1700);
                    audio.playHeart();
                } else {
                    this.addScore(80, { x: pickup.sprite.x, y: pickup.sprite.y - 16 }, '#ff9ab3');
                    hud.showToast('Already at full health — heart converted to +80.', 1900);
                    audio.playGem();
                }
                this.spawnBurst(pickup.sprite.x, pickup.sprite.y, 0xff5f7e, 10);
                pickup.sprite.destroy();
                return;
            }

            const multiplier = this.registerCombo();
            const base = pickup.type === 'gem' ? 50 : 10;
            const points = base * multiplier;
            this.coins += 1;
            if (pickup.type === 'gem') {
                this.gems += 1;
                audio.playGem();
                this.spawnBurst(pickup.sprite.x, pickup.sprite.y, 0x4be3c8, 12);
            } else {
                audio.playCoin();
                this.spawnBurst(pickup.sprite.x, pickup.sprite.y, 0xffd166, 7);
            }

            hud.setCoins(this.coins);
            this.addScore(points, { x: pickup.sprite.x, y: pickup.sprite.y - 14 }, pickup.type === 'gem' ? '#7cf7c8' : '#ffd166', multiplier);
            pickup.sprite.destroy();
        }

        updateCheckpoints() {
            this.checkpoints.forEach((checkpoint, index) => {
                if (checkpoint.active) {
                    return;
                }
                const feet = this.player.y + PLAYER_FOOT_OFFSET;
                if (Math.abs(this.player.x - checkpoint.x) < 40 && feet > checkpoint.y - 52) {
                    this.activateCheckpoint(checkpoint, index);
                }
            });
        }

        activateCheckpoint(checkpoint, index) {
            checkpoint.active = true;
            this.activeCheckpoint = index;
            this.respawnPoint = { x: checkpoint.x, y: checkpoint.y - PLAYER_FOOT_OFFSET };

            checkpoint.flag.clearTint();
            checkpoint.glow = this.add.image(checkpoint.x, checkpoint.y - 30, 'pj-glow')
                .setTint(0x8ef0c1)
                .setScale(0.9)
                .setAlpha(0.34)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setDepth(17);
            this.decor.add(checkpoint.glow);

            if (!reducedMotion) {
                this.tweens.add({
                    targets: checkpoint.glow,
                    alpha: { from: 0.22, to: 0.48 },
                    scale: { from: 0.8, to: 1.05 },
                    yoyo: true,
                    repeat: -1,
                    duration: 1250,
                    ease: 'Sine.inOut',
                });
                this.cameras.main.flash(130, 120, 240, 193, false);
            }

            this.addScore(150, { x: checkpoint.x, y: checkpoint.y - 64 }, '#8ef0c1');
            audio.playCheckpoint();
            this.spawnBurst(checkpoint.x, checkpoint.y - 40, 0x8ef0c1, 16);
            hud.setObjective('Checkpoint secured — keep climbing', 'checkpoint');
            hud.showToast(`Checkpoint ${index + 1} saved. Respawn point updated.`, 2200);
        }

        updateCombo(time) {
            if (this.combo > 0 && time > this.comboExpiresAt) {
                this.combo = 0;
                hud.setCombo(0);
            }
        }

        registerCombo() {
            const time = this.time.now;
            if (this.combo > 0 && time <= this.comboExpiresAt) {
                this.combo = Math.min(5, this.combo + 1);
            } else {
                this.combo = 1;
            }
            this.comboExpiresAt = time + COMBO_WINDOW_MS;
            hud.setCombo(this.combo);
            return Math.max(1, this.combo);
        }

        updateProgress() {
            const startX = 40;
            const endX = Math.max(startX + 1, this.stage.goal.x - 40);
            const percent = clamp(((this.player.x - startX) / (endX - startX)) * 100, 0, 100);
            const rounded = Math.round(percent);
            if (rounded !== this.lastProgressPct) {
                this.lastProgressPct = rounded;
                hud.setProgress(rounded);
            }

            if (percent >= 86 && this.stageIndex < PIXEL_STAGE_COUNT) {
                hud.setObjective('The gate is just ahead — don\'t stop now', 'final');
            } else if (this.stageIndex === PIXEL_STAGE_COUNT && percent >= 86) {
                hud.setObjective('The citadel gate is within reach', 'final');
            }
        }

        updatePortal() {
            if (!this.portal) {
                return;
            }
            const goal = this.stage.goal;
            const body = this.player.body;
            const portalBox = { x: goal.x - 32, y: goal.y - 84, w: 64, h: 84 };
            if (overlaps(body.x, body.y, body.width, body.height, portalBox.x, portalBox.y, portalBox.w, portalBox.h)) {
                this.finishStage();
            }
        }

        addScore(points, worldPos = null, color = '#ffffff', multiplier = 0) {
            const value = Math.max(0, Math.round(points));
            if (value <= 0) {
                return;
            }

            this.score += value;
            bridge.emit('scoreUpdated', { score: this.score });

            if (worldPos) {
                const suffix = multiplier >= 2 ? ` ×${multiplier}` : '';
                this.spawnFloatingText(worldPos.x, worldPos.y, `+${value}${suffix}`, color);
            }
        }

        spawnFloatingText(x, y, text, color) {
            const label = this.add.text(x, y, text, {
                fontFamily: 'Inter, sans-serif',
                fontSize: '16px',
                fontStyle: 'bold',
                color,
                stroke: '#080b18',
                strokeThickness: 3,
            }).setOrigin(0.5).setDepth(40);
            this.decor.add(label);

            if (reducedMotion) {
                this.time.delayedCall(500, () => label.destroy());
                return;
            }

            this.tweens.add({
                targets: label,
                y: y - 28,
                alpha: 0,
                duration: 720,
                ease: 'Quad.out',
                onComplete: () => label.destroy(),
            });
        }

        spawnBurst(x, y, color, count = 10) {
            if (reducedMotion) {
                return;
            }
            for (let i = 0; i < count; i += 1) {
                const angle = (Math.PI * 2 * i) / count + Math.random() * 0.6;
                const distance = 18 + Math.random() * 34;
                const particle = this.add.image(x, y, 'pj-particle')
                    .setTint(color)
                    .setDepth(36)
                    .setScale(1 + Math.random());
                this.decor.add(particle);
                this.tweens.add({
                    targets: particle,
                    x: x + Math.cos(angle) * distance,
                    y: y + Math.sin(angle) * distance - 12,
                    alpha: 0,
                    scale: 0.2,
                    duration: 320 + Math.random() * 260,
                    ease: 'Quad.out',
                    onComplete: () => particle.destroy(),
                });
            }
        }

        hurtPlayer(amount, fromX, source = 'hazard') {
            if (this.mode !== 'playing') {
                return;
            }
            const time = this.time.now;
            if (time < this.invulnUntil) {
                return;
            }

            this.health = Math.max(0, this.health - Math.max(1, Math.floor(amount)));
            this.combo = 0;
            hud.setCombo(0);
            hud.setHealth(this.health);
            hud.flashDamage();
            audio.playHurt();
            this.spawnBurst(this.player.x, this.player.y, 0xff8fab, 8);

            if (!reducedMotion) {
                this.cameras.main.shake(120, 0.004);
            }

            if (this.health <= 0) {
                this.loseLife(source);
                return;
            }

            this.invulnUntil = time + INVULN_MS;
            this.hurtPoseUntil = time + 260;
            const knockback = this.player.x < fromX ? -1 : 1;
            this.player.body.setVelocity(knockback * 230, -320);
            this.player.setTint(0xffb3c4);
            this.player.play('pj-hurt', true);
        }

        loseLife(source = 'hazard') {
            this.lives = Math.max(0, this.lives - 1);
            hud.setLives(this.lives);
            this.combo = 0;
            hud.setCombo(0);

            if (this.lives <= 0) {
                this.health = 0;
                hud.setHealth(0);
                this.finishGameOver();
                return;
            }

            this.health = MAX_HEALTH;
            hud.setHealth(this.health);
            hud.showBanner('Life lost', `${this.lives} ${this.lives === 1 ? 'life' : 'lives'} remaining`, 1700);
            this.respawnPlayer();
            this.invulnUntil = this.time.now + 1600;
            audio.playFall();
            hud.showToast(
                source === 'fall' ? 'Watch the gaps — respawning at the last checkpoint.' : 'Respawned at the last checkpoint.',
                2200
            );
        }

        handleFall() {
            if (this.mode !== 'playing') {
                return;
            }

            this.health = Math.max(0, this.health - 1);
            hud.setHealth(this.health);
            hud.flashDamage();
            audio.playFall();
            this.combo = 0;
            hud.setCombo(0);

            if (this.health <= 0) {
                this.loseLife('fall');
                return;
            }

            this.respawnPlayer();
            this.invulnUntil = this.time.now + 1500;
            hud.showToast('Watch the gaps — respawning at the last checkpoint.', 2200);
        }

        respawnPlayer() {
            const respawn = this.respawnPoint;
            this.player.body.reset(respawn.x, respawn.y);
            this.player.body.setVelocity(0, 0);
            this.player.setAlpha(1);
            this.player.clearTint();
            this.player.play('pj-idle');
            this.cameras.main.centerOn(respawn.x, respawn.y);
            this.cameras.main.startFollow(this.player, true, 0.14, 0.14);
            if (!reducedMotion) {
                this.cameras.main.fadeIn(220, 8, 11, 24);
            }
        }

        finishStage() {
            if (this.mode !== 'playing') {
                return;
            }

            this.mode = 'clearing';
            hud.setPlaying(false);
            this.keyState.left = false;
            this.keyState.right = false;
            this.releaseJump();
            this.player.body.setAcceleration(0, 0);
            this.player.body.setVelocity(0, 0);
            this.player.body.setAllowGravity(false);
            this.player.anims.play('pj-idle', true);

            const elapsed = Math.max(1, (this.time.now - this.stageStartedAt) / 1000);
            const parSeconds = 58 + this.stageIndex * 7;
            const timeBonus = Math.max(0, Math.round(((parSeconds - Math.min(parSeconds, elapsed)) / parSeconds) * 320));
            const healthBonus = this.health * 70;
            const stageBonus = 420 + this.stageIndex * 90 + healthBonus + timeBonus;
            this.addScore(stageBonus, { x: this.player.x, y: this.player.y - 30 }, '#ffd166');
            this.player.setTint(0xffe9a8);

            audio.playStage();
            this.spawnBurst(this.stage.goal.x, this.stage.groundY - 42, this.stage.theme.topTint, 28);
            hud.setProgress(100);
            hud.setObjective('Gate reached', 'done');
            hud.showBanner(
                `${this.stage.name} cleared`,
                `+${stageBonus} stage bonus`,
                1700
            );

            if (!reducedMotion) {
                this.cameras.main.flash(180, 120, 240, 193, false);
            }

            if (this.stageIndex >= PIXEL_STAGE_COUNT) {
                this.transitionEvent = this.time.delayedCall(1500, () => this.finishVictory());
                return;
            }

            this.transitionEvent = this.time.delayedCall(1500, () => {
                this.transitionEvent = null;
                this.health = Math.min(MAX_HEALTH, this.health + 1);
                this.buildStage(this.stageIndex + 1, { announce: false });
                this.mode = 'playing';
                hud.setPlaying(true);
                this.player.body.setAllowGravity(true);
                this.player.setTint(0xffffff);
                this.player.clearTint();
                this.announceStage();
                hud.showToast(`Stage ${this.stageIndex} · ${this.stage.subtitle}`, 2500);
                if (!reducedMotion) {
                    this.cameras.main.fadeIn(260, 8, 11, 24);
                }
            });
        }

        finishVictory() {
            if (this.gameOverEmitted || this.mode === 'victory') {
                return;
            }
            this.runVictory = true;
            this.mode = 'victory';
            this.addScore(2500, { x: this.player.x, y: this.player.y - 40 }, '#ffd166');
            hud.setPlaying(false);
            hud.setObjective('Sky Citadel conquered', 'done');
            hud.showBanner('You reached the Sky Citadel!', '+2500 victory bonus', 2600);
            audio.playVictory();
            this.spawnBurst(this.player.x, this.player.y - 10, 0xffd166, 40);

            if (!reducedMotion) {
                this.cameras.main.flash(260, 255, 209, 102, false);
            }

            this.scheduleGameOver(2100);
        }

        finishGameOver() {
            if (this.gameOverEmitted || this.mode === 'gameover') {
                return;
            }
            this.mode = 'gameover';
            hud.setPlaying(false);
            hud.setObjective('Run over — restart to try again', 'danger');
            hud.showBanner('Run over', 'No lives remaining', 1900);
            audio.playGameOver();
            this.player.body.setVelocity(0, 0);
            this.player.body.setAllowGravity(false);
            this.player.setTint(0x8890b0);
            this.scheduleGameOver(1600);
        }

        scheduleGameOver(delayMs) {
            if (this.transitionEvent) {
                this.transitionEvent.remove(false);
            }
            this.transitionEvent = this.time.delayedCall(delayMs, () => {
                this.transitionEvent = null;
                this.emitGameOver();
            });
        }

        emitGameOver() {
            if (this.gameOverEmitted) {
                return;
            }
            this.gameOverEmitted = true;
            const durationSeconds = Math.max(
                1,
                Math.round(Number(bridge.getElapsedSeconds ? bridge.getElapsedSeconds() : (this.time.now - this.startedAt) / 1000))
            );
            const payload = {
                score: Math.max(0, Math.floor(this.score)),
                durationSeconds,
                meta: {
                    stage: this.stageIndex,
                    coins: this.coins,
                    lives: this.lives,
                    victory: Boolean(this.runVictory),
                },
            };
            hud.setPlaying(false);
            bridge.emit('gameOver', payload);
        }

        debugSnapshot() {
            const player = this.player;
            const body = player ? player.body : null;
            return {
                mode: this.mode,
                stage: this.stageIndex,
                stageName: this.stage ? this.stage.name : '',
                score: this.score,
                health: this.health,
                lives: this.lives,
                coins: this.coins,
                gems: this.gems,
                combo: this.combo,
                player: player && body ? {
                    x: Math.round(player.x),
                    y: Math.round(player.y),
                    vx: Math.round(body.velocity.x),
                    vy: Math.round(body.velocity.y),
                    onGround: Boolean(body.blocked.down || body.touching.down),
                } : null,
                respawn: this.respawnPoint,
                activeCheckpoint: this.activeCheckpoint,
                goalX: this.stage ? this.stage.goal.x : 0,
                stageWidth: this.stage ? this.stage.width : 0,
                progress: this.lastProgressPct,
                pickups: this.pickups.filter((pickup) => pickup.sprite.active).length,
                enemies: this.enemies.filter((enemy) => enemy.alive).length,
                victory: this.runVictory,
                gameOverEmitted: this.gameOverEmitted,
                reducedMotion,
            };
        }

        debugTeleport(x, y) {
            if (!this.player || !this.stage) {
                return false;
            }
            const targetX = clamp(Number(x) || 0, 16, this.stage.width - 16);
            const targetY = Number.isFinite(Number(y)) ? Number(y) : this.stage.start.y - PLAYER_FOOT_OFFSET;
            this.player.body.reset(targetX, targetY);
            this.player.body.setVelocity(0, 0);
            this.cameras.main.centerOn(targetX, targetY);
            return true;
        }

        debugSetHealth(value) {
            this.health = clamp(Math.floor(Number(value) || 0), 0, MAX_HEALTH);
            hud.setHealth(this.health);
            return this.health;
        }

        debugSetLives(value) {
            this.lives = clamp(Math.floor(Number(value) || 0), 0, MAX_LIVES);
            hud.setLives(this.lives);
            return this.lives;
        }

        debugDamage(amount = 1) {
            this.invulnUntil = 0;
            this.hurtPlayer(Math.max(1, Number(amount) || 1), this.player.x + 60, 'debug');
            return this.health;
        }

        debugAddScore(points) {
            this.addScore(Math.max(0, Math.floor(Number(points) || 0)));
            return this.score;
        }

        debugSetScore(points) {
            this.score = Math.max(0, Math.floor(Number(points) || 0));
            bridge.emit('scoreUpdated', { score: this.score });
            return this.score;
        }

        debugCollectNearest() {
            if (!this.pickups.length) {
                return false;
            }
            let best = 0;
            let bestDistance = Number.POSITIVE_INFINITY;
            this.pickups.forEach((pickup, index) => {
                const dx = pickup.sprite.x - this.player.x;
                const dy = pickup.sprite.y - this.player.y;
                const distance = dx * dx + dy * dy;
                if (distance < bestDistance) {
                    bestDistance = distance;
                    best = index;
                }
            });
            const pickup = this.pickups.splice(best, 1)[0];
            this.collectPickup(pickup);
            return true;
        }

        debugListPickups(limit = 8) {
            return this.pickups.slice(0, limit).map((pickup) => ({
                type: pickup.type,
                x: Math.round(pickup.sprite.x),
                y: Math.round(pickup.sprite.y),
            }));
        }

        debugCompleteStage() {
            if (this.mode !== 'playing') {
                return false;
            }
            this.finishStage();
            return true;
        }

        debugFall() {
            if (this.mode !== 'playing') {
                return false;
            }
            this.handleFall();
            return true;
        }

        debugJump() {
            if (this.mode !== 'playing') {
                return false;
            }
            this.pressJump();
            this.time.delayedCall(120, () => this.releaseJump());
            return true;
        }
    };
}

function isLocalDebugEnabled() {
    try {
        const hostname = window.location.hostname;
        const isLocal = hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]';
        return isLocal && new URLSearchParams(window.location.search).has('pixel_debug');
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

    const dom = buildPixelDom(host);
    const hud = new PixelHud(dom, { reducedMotion: Boolean(context.reducedMotion) });
    const audio = new PixelAudio();
    const reducedMotion = Boolean(context.reducedMotion);
    audio.setMuted(Boolean(context.muted));

    const debugEnabled = isLocalDebugEnabled();
    let game = null;
    let scene = null;
    let readyEmitted = false;

    const installDebug = () => {
        if (!debugEnabled || !scene) {
            return;
        }
        window.__pixelDebug = {
            scene: () => scene,
            snapshot: () => scene.debugSnapshot(),
            teleport: (x, y) => scene.debugTeleport(x, y),
            setHealth: (value) => scene.debugSetHealth(value),
            setLives: (value) => scene.debugSetLives(value),
            damage: (amount) => scene.debugDamage(amount),
            addScore: (points) => scene.debugAddScore(points),
            setScore: (points) => scene.debugSetScore(points),
            collectNearest: () => scene.debugCollectNearest(),
            listPickups: (limit) => scene.debugListPickups(limit),
            completeStage: () => scene.debugCompleteStage(),
            fall: () => scene.debugFall(),
            jump: () => scene.debugJump(),
        };
    };

    const SceneClass = createPixelSceneClass({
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
        onDebugScene: (instance) => {
            scene = instance;
            installDebug();
        },
    });

    game = new Phaser.Game({
        type: Phaser.AUTO,
        parent: dom.canvasHost,
        width: VIEW_WIDTH,
        height: VIEW_HEIGHT,
        backgroundColor: '#090c1b',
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
                gravity: { x: 0, y: 1800 },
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
    hud.onDirection = (direction) => scene?.setTouchDirection(direction);
    hud.onJump = (pressed) => {
        audio.unlock();
        scene?.setTouchJump(pressed);
    };
    hud.onInteract = () => audio.unlock();

    game.events.once('ready', () => {
        try {
            game.canvas.setAttribute('aria-label', 'Pixel Jumper game canvas');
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
            if (debugEnabled && window.__pixelDebug) {
                delete window.__pixelDebug;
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
