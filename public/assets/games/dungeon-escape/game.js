/**
 * Dungeon Escape — Phaser 3 top-down dungeon crawler.
 *
 * Runs inside the shared Playground play shell. Player identity, play-session
 * nonces, run timing and score submission are owned by PlaygroundGameBridge.
 */

import {
    TILE,
    TILE_SIZE,
    findPath,
    generateDungeon,
    hasLineOfSight,
    pixelToTile,
    randomTileInRoom,
    tileCenter,
} from './dungeon-map.js';
import { createDungeonTextures } from './dungeon-textures.js';
import { DungeonAudio } from './dungeon-audio.js';

const VIEW_WIDTH = 960;
const VIEW_HEIGHT = 768;
const MAX_DEPTH = 10;
const MAX_HEALTH = 5;
const PLAYER_SPEED = 152;
const ATTACK_COOLDOWN_MS = 320;
const ATTACK_RANGE = 78;
const ATTACK_DOT = 0.4;
const ATTACK_WINDUP_MS = 95;
const ATTACK_STRIKE_MS = 75;
const ATTACK_RECOVERY_MS = 105;
const ATTACK_REDUCED_WINDUP_MS = 45;
const ATTACK_REDUCED_STRIKE_MS = 45;
const ATTACK_REDUCED_RECOVERY_MS = 55;
const JOYSTICK_DEAD_ZONE = 0.16;
const JOYSTICK_TRAVEL_RATIO = 0.26;
const INVULN_MS = 1050;
const CAMERA_ZOOM = 2;
const TRAP_CYCLE_MS = 2600;

const ENEMY_DEFS = {
    slime: {
        texture: 'dungeon-slime',
        anim: 'dungeon-slime-walk',
        hp: 2,
        patrolSpeed: 28,
        chaseSpeed: 64,
        damage: 1,
        points: 25,
        detectTiles: 5.5,
        body: [16, 10],
        offset: [6, 12],
        shadowOffset: 9,
        shadowScale: 0.8,
        label: 'Slime',
    },
    skeleton: {
        texture: 'dungeon-skeleton',
        anim: 'dungeon-skeleton-walk',
        hp: 3,
        patrolSpeed: 36,
        chaseSpeed: 86,
        damage: 1,
        points: 40,
        detectTiles: 7,
        body: [15, 10],
        offset: [7, 24],
        shadowOffset: 16,
        shadowScale: 0.9,
        label: 'Skeleton',
    },
    brute: {
        texture: 'dungeon-brute',
        anim: '',
        hp: 5,
        patrolSpeed: 24,
        chaseSpeed: 72,
        damage: 2,
        points: 75,
        detectTiles: 7.5,
        body: [20, 12],
        offset: [10, 30],
        shadowOffset: 20,
        shadowScale: 1.4,
        label: 'Brute',
    },
};

const HEART_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 21.2 9.6 19C5 14.8 2 12.1 2 8.6 2 5.8 4.2 3.6 7 3.6c1.9 0 3.7 1 4.9 2.6C13.1 4.6 14.9 3.6 16.8 3.6c2.8 0 5 2.2 5 5 0 3.5-3 6.2-7.6 10.4L12 21.2Z"/></svg>';
const COIN_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3.2" fill="currentColor"/></svg>';
const KEY_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="3.6" fill="none" stroke="currentColor" stroke-width="2"/><path d="m10.7 10.7 8.6 8.6M16.5 16.5l2.2-2.2M13.8 13.8l2.2-2.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
const ATTACK_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 20 15.5 8.5M14 4l6 6-3 2.5L12.5 8 14 4Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M5 15l4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

function shuffle(list) {
    const copy = list.slice();
    for (let i = copy.length - 1; i > 0; i -= 1) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
}

function buildDungeonDom(host) {
    host.innerHTML = `
        <div class="pg-dungeon" data-dungeon-root>
            <div class="pg-dungeon__frame" data-dungeon-frame>
                <div class="pg-dungeon__hud">
                    <div class="pg-dungeon__hud-group">
                        <div class="pg-dungeon__hearts" data-dungeon-hearts role="img" aria-label="Health ${MAX_HEALTH} of ${MAX_HEALTH}"></div>
                        <span class="pg-dungeon__chip pg-dungeon__chip--coins" aria-label="Coins collected">
                            ${COIN_SVG}<span data-dungeon-coins>0</span>
                        </span>
                        <span class="pg-dungeon__chip pg-dungeon__chip--key" data-dungeon-key-chip aria-label="Dungeon key">
                            ${KEY_SVG}<span data-dungeon-key>0/1</span>
                        </span>
                    </div>
                    <span class="pg-dungeon__depth" data-dungeon-depth>Depth 1 / ${MAX_DEPTH}</span>
                </div>

                <div class="pg-dungeon__viewport">
                    <div class="pg-dungeon__canvas" data-dungeon-canvas></div>
                    <canvas class="pg-dungeon__minimap" data-dungeon-minimap width="120" height="84" role="img" aria-label="Dungeon minimap"></canvas>
                    <div class="pg-dungeon__objective" data-dungeon-objective data-state="idle" role="status" aria-live="polite">
                        <span class="pg-dungeon__objective-dot" aria-hidden="true"></span>
                        <span data-dungeon-objective-text>Press Start to enter the dungeon</span>
                    </div>
                    <div class="pg-dungeon__banner" data-dungeon-banner hidden aria-live="polite">
                        <span class="pg-dungeon__banner-kicker" data-dungeon-banner-kicker></span>
                        <strong class="pg-dungeon__banner-title" data-dungeon-banner-title></strong>
                    </div>
                    <div class="pg-dungeon__toast" data-dungeon-toast hidden role="status" aria-live="polite"></div>
                </div>

                <div class="pg-dungeon__controls" data-dungeon-controls>
                    <div
                        class="pg-dungeon__joystick"
                        data-dungeon-joystick
                        role="group"
                        aria-label="Virtual joystick. Drag to move, release to stop."
                        aria-disabled="true"
                    >
                        <div class="pg-dungeon__joystick-base" data-dungeon-joystick-base aria-hidden="true">
                            <span class="pg-dungeon__joystick-ticks"></span>
                            <span class="pg-dungeon__joystick-axis pg-dungeon__joystick-axis--x"></span>
                            <span class="pg-dungeon__joystick-axis pg-dungeon__joystick-axis--y"></span>
                            <span class="pg-dungeon__joystick-knob" data-dungeon-joystick-knob>
                                <span class="pg-dungeon__joystick-knob-core"></span>
                            </span>
                        </div>
                    </div>
                    <button type="button" class="pg-dungeon__attack" data-dungeon-attack aria-label="Attack with sword">
                        ${ATTACK_SVG}<span>Attack</span>
                    </button>
                </div>

                <p class="pg-dungeon__hint"><kbd>WASD</kbd> / <kbd>Arrows</kbd> to move · <kbd>Space</kbd> to attack</p>
            </div>
        </div>
    `;

    const root = host.querySelector('[data-dungeon-root]');
    return {
        root,
        frame: host.querySelector('[data-dungeon-frame]'),
        hearts: host.querySelector('[data-dungeon-hearts]'),
        coins: host.querySelector('[data-dungeon-coins]'),
        keyChip: host.querySelector('[data-dungeon-key-chip]'),
        key: host.querySelector('[data-dungeon-key]'),
        depth: host.querySelector('[data-dungeon-depth]'),
        canvasHost: host.querySelector('[data-dungeon-canvas]'),
        minimap: host.querySelector('[data-dungeon-minimap]'),
        objective: host.querySelector('[data-dungeon-objective]'),
        objectiveText: host.querySelector('[data-dungeon-objective-text]'),
        banner: host.querySelector('[data-dungeon-banner]'),
        bannerKicker: host.querySelector('[data-dungeon-banner-kicker]'),
        bannerTitle: host.querySelector('[data-dungeon-banner-title]'),
        toast: host.querySelector('[data-dungeon-toast]'),
        controls: host.querySelector('[data-dungeon-controls]'),
        joystick: host.querySelector('[data-dungeon-joystick]'),
        joystickBase: host.querySelector('[data-dungeon-joystick-base]'),
        joystickKnob: host.querySelector('[data-dungeon-joystick-knob]'),
        attack: host.querySelector('[data-dungeon-attack]'),
    };
}

class DungeonHud {
    constructor(dom, options = {}) {
        this.dom = dom;
        this.reducedMotion = Boolean(options.reducedMotion);
        this.onAttack = null;
        this.onInteract = null;
        this.joystickPointerId = null;
        this.joystickEnabled = false;
        this.joystickRect = null;
        this.joystickVector = { x: 0, y: 0, magnitude: 0, active: false };
        this.cleanups = [];
        this.bannerTimer = 0;
        this.toastTimer = 0;
        this.hurtTimer = 0;
        this.minimapAt = 0;
        this.dungeon = null;
        this.minimapCtx = null;
        this.minimapBase = null;

        this.buildHearts();
        this.bindControls();
        this.setHealth(MAX_HEALTH);
        this.setCoins(0);
        this.setKey(false);
        this.setDepth(1);
    }

    buildHearts() {
        this.dom.hearts.innerHTML = Array.from({ length: MAX_HEALTH }, () => (
            `<span class="pg-dungeon__heart">${HEART_SVG}</span>`
        )).join('');
        this.heartEls = Array.from(this.dom.hearts.querySelectorAll('.pg-dungeon__heart'));
    }

    listen(target, type, handler, options) {
        target.addEventListener(type, handler, options);
        this.cleanups.push(() => target.removeEventListener(type, handler, options));
    }

    setHealth(health) {
        const safeHealth = Math.max(0, Math.min(MAX_HEALTH, Math.floor(health)));
        this.heartEls.forEach((heart, index) => {
            heart.classList.toggle('is-empty', index >= safeHealth);
        });
        this.dom.hearts.setAttribute('aria-label', `Health ${safeHealth} of ${MAX_HEALTH}`);
    }

    setCoins(coins) {
        this.dom.coins.textContent = String(Math.max(0, Math.floor(coins)));
    }

    setKey(hasKey) {
        this.dom.key.textContent = hasKey ? '1/1' : '0/1';
        this.dom.keyChip.classList.toggle('is-found', Boolean(hasKey));
    }

    setDepth(depth) {
        this.dom.depth.textContent = `Depth ${depth} / ${MAX_DEPTH}`;
    }

    setObjective(text, state = 'search') {
        this.dom.objectiveText.textContent = text;
        this.dom.objective.dataset.state = state;
    }

    setPlaying(playing) {
        const enabled = Boolean(playing);
        this.dom.root.classList.toggle('is-playing', enabled);
        this.joystickEnabled = enabled;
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
                if (this.joystickPointerId === null && !this.joystickVector.active) {
                    return;
                }
                this.resetJoystick();
            };

            this.listen(this.dom.joystick, 'pointerdown', (event) => {
                if (!this.joystickEnabled || this.joystickPointerId !== null) {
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

            // Keep the page stationary on engines that still emit touch events
            // even when Pointer Events are also available.
            const blockTouchScroll = (event) => {
                if (this.joystickEnabled) {
                    event.preventDefault();
                }
            };
            this.listen(this.dom.joystick, 'touchstart', blockTouchScroll, { passive: false });
            this.listen(this.dom.joystick, 'touchmove', blockTouchScroll, { passive: false });
        }

        if (this.dom.attack) {
            const setPressed = (pressed) => this.dom.attack.classList.toggle('is-pressed', pressed);
            this.listen(this.dom.attack, 'pointerdown', (event) => {
                if (this.dom.attack.disabled) {
                    return;
                }
                event.preventDefault();
                setPressed(true);
                if (this.onInteract) {
                    this.onInteract();
                }
                if (this.onAttack) {
                    this.onAttack();
                }
            });
            this.listen(this.dom.attack, 'pointerup', () => setPressed(false));
            this.listen(this.dom.attack, 'pointercancel', () => setPressed(false));
            this.listen(this.dom.attack, 'pointerleave', () => setPressed(false));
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
        this.joystickVector = {
            x: nx * magnitude,
            y: ny * magnitude,
            magnitude,
            active: magnitude > 0,
        };
    }

    resetJoystick() {
        this.joystickPointerId = null;
        this.joystickRect = null;
        this.joystickVector = { x: 0, y: 0, magnitude: 0, active: false };
        if (this.dom.joystick) {
            this.dom.joystick.classList.remove('is-active');
        }
        if (this.dom.joystickKnob) {
            this.dom.joystickKnob.style.transform = 'translate3d(0px, 0px, 0)';
        }
    }

    getMoveVector() {
        return this.joystickVector;
    }

    showBanner(kicker, title, durationMs = 1900) {
        window.clearTimeout(this.bannerTimer);
        this.dom.bannerKicker.textContent = kicker;
        this.dom.bannerTitle.textContent = title;
        this.dom.banner.hidden = false;
        this.dom.banner.classList.remove('is-visible');
        // Force a reflow so consecutive banners still animate in.
        void this.dom.banner.offsetWidth;
        this.dom.banner.classList.add('is-visible');

        this.bannerTimer = window.setTimeout(() => {
            this.dom.banner.classList.remove('is-visible');
            this.bannerTimer = window.setTimeout(() => {
                this.dom.banner.hidden = true;
            }, this.reducedMotion ? 0 : 320);
        }, Math.max(600, durationMs));
    }

    showToast(message, durationMs = 2400) {
        window.clearTimeout(this.toastTimer);
        this.dom.toast.textContent = message;
        this.dom.toast.hidden = false;
        this.dom.toast.classList.remove('is-visible');
        void this.dom.toast.offsetWidth;
        this.dom.toast.classList.add('is-visible');

        this.toastTimer = window.setTimeout(() => {
            this.dom.toast.classList.remove('is-visible');
            this.toastTimer = window.setTimeout(() => {
                this.dom.toast.hidden = true;
            }, this.reducedMotion ? 0 : 280);
        }, Math.max(900, durationMs));
    }

    flashDamage() {
        window.clearTimeout(this.hurtTimer);
        this.dom.frame.classList.remove('is-hurt');
        void this.dom.frame.offsetWidth;
        this.dom.frame.classList.add('is-hurt');
        this.hurtTimer = window.setTimeout(() => {
            this.dom.frame.classList.remove('is-hurt');
        }, 320);
    }

    paintMinimapBase(ctx, dungeon) {
        const { grid, width, height } = dungeon;
        ctx.fillStyle = '#070913';
        ctx.fillRect(0, 0, width * 2, height * 2);

        for (let y = 0; y < height; y += 1) {
            for (let x = 0; x < width; x += 1) {
                const tile = grid[y][x];
                if (tile === TILE.WALL || tile === TILE.WALL_DARK) {
                    continue;
                }
                ctx.fillStyle = tile === TILE.FLOOR_ALT ? '#2c2c4b' : '#232440';
                ctx.fillRect(x * 2, y * 2, 2, 2);
            }
        }
    }

    setMinimap(dungeon) {
        this.dungeon = dungeon;
        this.minimapCtx = this.dom.minimap.getContext('2d');
        this.dom.minimap.width = dungeon.width * 2;
        this.dom.minimap.height = dungeon.height * 2;
        if (this.minimapCtx) {
            this.minimapCtx.imageSmoothingEnabled = false;
        }

        // Static map tiles never change between frames, so paint them once per
        // dungeon into an offscreen canvas. Only markers are redrawn live.
        const base = document.createElement('canvas');
        base.width = dungeon.width * 2;
        base.height = dungeon.height * 2;
        const baseCtx = base.getContext('2d');
        if (baseCtx) {
            baseCtx.imageSmoothingEnabled = false;
            this.paintMinimapBase(baseCtx, dungeon);
            this.minimapBase = base;
        } else {
            this.minimapBase = null;
        }
        this.minimapAt = 0;
    }

    updateMinimap(player, hasKey) {
        if (!this.dungeon || !this.minimapCtx || !player) {
            return;
        }

        const now = window.performance.now();
        if (now - this.minimapAt < 120) {
            return;
        }
        this.minimapAt = now;

        const ctx = this.minimapCtx;
        const { width, height, key, exit } = this.dungeon;
        if (this.minimapBase) {
            ctx.drawImage(this.minimapBase, 0, 0);
        } else {
            this.paintMinimapBase(ctx, this.dungeon);
        }

        if (!hasKey) {
            ctx.fillStyle = '#ffd166';
            ctx.fillRect(key.x * 2 - 1, key.y * 2 - 1, 4, 4);
        }

        ctx.fillStyle = hasKey ? '#7cf7c8' : '#3f8d8c';
        ctx.fillRect(exit.x * 2 - 1, exit.y * 2 - 1, 4, 4);

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(Math.round(player.x / TILE_SIZE) * 2 - 1, Math.round(player.y / TILE_SIZE) * 2 - 1, 4, 4);
    }

    destroy() {
        window.clearTimeout(this.bannerTimer);
        window.clearTimeout(this.toastTimer);
        window.clearTimeout(this.hurtTimer);
        this.cleanups.forEach((cleanup) => cleanup());
        this.cleanups = [];
        this.resetJoystick();
    }
}

function createDungeonSceneClass(deps) {
    const { Phaser, bridge, hud, audio, reducedMotion } = deps;

    return class DungeonScene extends Phaser.Scene {
        constructor() {
            super('DungeonEscapeScene');
            this.mode = 'idle';
            this.depth = 1;
            this.score = 0;
            this.coins = 0;
            this.health = MAX_HEALTH;
            this.keyHeld = false;
            this.activePlayMs = 0;
            this.levelStartAt = 0;
            this.attackReadyAt = 0;
            this.attackState = null;
            this.attackWeapon = null;
            this.attackSlash = null;
            this.invulnUntil = 0;
            this.stunUntil = 0;
            this.portalHintAt = 0;
            this.lastAlertAt = 0;
            this.gameOverEmitted = false;
            this.playerFacing = null;
            this.keyState = { up: false, down: false, left: false, right: false };
            this.keyCleanup = null;
            this.player = null;
            this.playerShadow = null;
            this.dungeon = null;
            this.tilemap = null;
            this.mapLayer = null;
            this.portal = null;
            this.portalGlow = null;
            this.portalCenter = null;
            this.keySprite = null;
            this.keyGlow = null;
            this.items = [];
            this.traps = [];
            this.levelColliders = [];
            this.roomTiles = [];
            this.occupied = new Set();
            this.itemPool = [];
            this.enemyPool = [];
        }

        create() {
            this.cameras.main.setBackgroundColor('#080a13');
            this.cameras.main.roundPixels = true;
            createDungeonTextures(this);
            this.createAnimations();

            this.enemies = this.physics.add.group({ allowGravity: false });
            this.levelGroup = this.add.group();
            this.playerFacing = new Phaser.Math.Vector2(0, 1);
            this.bindKeyboard();

            if (this.input.mouse) {
                this.input.mouse.disableContextMenu();
            }
            this.input.on('pointerdown', this.handlePointerDown, this);

            this.buildLevel(1);
            this.mode = 'idle';
            hud.setPlaying(false);
            hud.setObjective('Press Start to enter the dungeon', 'idle');

            if (!reducedMotion) {
                this.cameras.main.fadeIn(420, 8, 10, 20);
            }

            deps.onDebugScene?.(this);
            deps.onReady?.();
        }

        createAnimations() {
            if (!this.anims.exists('dungeon-hero-walk')) {
                this.anims.create({
                    key: 'dungeon-hero-walk',
                    frames: [{ key: 'dungeon-player' }, { key: 'dungeon-player-2' }],
                    frameRate: 8,
                    repeat: -1,
                });
            }
            if (!this.anims.exists('dungeon-slime-walk')) {
                this.anims.create({
                    key: 'dungeon-slime-walk',
                    frames: [{ key: 'dungeon-slime' }, { key: 'dungeon-slime-2' }],
                    frameRate: 5,
                    repeat: -1,
                });
            }
            if (!this.anims.exists('dungeon-skeleton-walk')) {
                this.anims.create({
                    key: 'dungeon-skeleton-walk',
                    frames: [{ key: 'dungeon-skeleton' }, { key: 'dungeon-skeleton-2' }],
                    frameRate: 6,
                    repeat: -1,
                });
            }
        }

        bindKeyboard() {
            const state = this.keyState;
            const directionFor = (key) => {
                switch (key) {
                    case 'ArrowUp':
                    case 'w':
                    case 'W':
                        return 'up';
                    case 'ArrowDown':
                    case 's':
                    case 'S':
                        return 'down';
                    case 'ArrowLeft':
                    case 'a':
                    case 'A':
                        return 'left';
                    case 'ArrowRight':
                    case 'd':
                    case 'D':
                        return 'right';
                    default:
                        return null;
                }
            };

            const onKeyDown = (event) => {
                if (event.altKey || event.ctrlKey || event.metaKey || this.scene.isPaused() || this.mode !== 'playing') {
                    return;
                }
                const direction = directionFor(event.key);
                if (direction) {
                    state[direction] = true;
                    return;
                }
                if (event.key === ' ' || event.key === 'Spacebar' || event.key === 'j' || event.key === 'J') {
                    this.attack();
                }
            };

            const onKeyUp = (event) => {
                const direction = directionFor(event.key);
                if (direction) {
                    state[direction] = false;
                }
            };

            const resetKeys = () => {
                state.up = false;
                state.down = false;
                state.left = false;
                state.right = false;
            };

            window.addEventListener('keydown', onKeyDown);
            window.addEventListener('keyup', onKeyUp);
            window.addEventListener('blur', resetKeys);
            this.input.keyboard?.resetKeys();

            this.keyCleanup = () => {
                window.removeEventListener('keydown', onKeyDown);
                window.removeEventListener('keyup', onKeyUp);
                window.removeEventListener('blur', resetKeys);
                resetKeys();
                this.keyCleanup = null;
            };
            this.events.once('shutdown', this.keyCleanup);
            this.events.once('destroy', this.keyCleanup);
        }

        resetKeys() {
            this.keyState.up = false;
            this.keyState.down = false;
            this.keyState.left = false;
            this.keyState.right = false;
        }

        resumeIfPaused() {
            if (this.scene.isPaused()) {
                this.scene.resume();
            }
            this.resetKeys();
        }

        startRun() {
            this.resumeIfPaused();
            this.cancelAttack();
            this.score = 0;
            this.coins = 0;
            this.health = MAX_HEALTH;
            this.depth = 1;
            this.activePlayMs = 0;
            this.attackReadyAt = 0;
            this.attackState = null;
            this.invulnUntil = 0;
            this.stunUntil = 0;
            this.portalHintAt = 0;
            this.lastAlertAt = 0;
            this.gameOverEmitted = false;
            this.keyHeld = false;

            hud.setHealth(this.health);
            hud.setCoins(0);
            hud.setKey(false);

            this.buildLevel(1);
            this.mode = 'playing';
            this.player.setAlpha(1);
            this.player.clearTint();
            hud.setPlaying(true);
            bridge.emit('scoreUpdated', { score: 0 });
            audio.playStart();
            this.announceLevel(true);

            if (!reducedMotion) {
                this.cameras.main.fadeIn(280, 8, 10, 20);
            }
        }

        pauseGame() {
            if (!this.scene.isPaused()) {
                this.resetKeys();
                this.cancelAttack();
                hud.resetJoystick();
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
            this.resetKeys();
            hud.resetJoystick();
            hud.setPlaying(this.mode === 'playing');
        }

        announceLevel(firstLevel) {
            hud.setDepth(this.depth);
            hud.setKey(false);
            hud.setObjective('Find the ancient key', 'key');
            if (this.depth === MAX_DEPTH) {
                hud.showBanner(`Depth ${this.depth} / ${MAX_DEPTH}`, 'The final gate. Escape the dungeon!', 2100);
            } else if (firstLevel) {
                hud.showBanner(`Depth ${this.depth} / ${MAX_DEPTH}`, 'Find the ancient key and escape', 2100);
            } else {
                hud.showBanner(`Depth ${this.depth} / ${MAX_DEPTH}`, 'Deeper still. Find the key.', 1900);
            }
        }

        buildLevel(level) {
            this.clearLevel();
            this.depth = level;
            this.keyHeld = false;
            this.items = [];
            this.traps = [];
            this.portalHintAt = 0;
            this.lastAlertAt = 0;
            this.attackReadyAt = 0;
            this.stunUntil = 0;
            this.invulnUntil = 0;
            this.levelStartAt = this.time.now;

            const dungeon = generateDungeon(level, Math.random);
            this.dungeon = dungeon;
            this.startTile = dungeon.start;

            const worldWidth = dungeon.width * TILE_SIZE;
            const worldHeight = dungeon.height * TILE_SIZE;
            this.physics.world.setBounds(0, 0, worldWidth, worldHeight);

            const map = this.make.tilemap({
                data: dungeon.grid,
                tileWidth: TILE_SIZE,
                tileHeight: TILE_SIZE,
            });
            const tileset = map.addTilesetImage('dungeon-tiles', 'dungeon-tiles', TILE_SIZE, TILE_SIZE, 0, 0);
            const layer = map.createLayer(0, tileset, 0, 0);
            layer.setCollision([TILE.WALL, TILE.WALL_DARK]);
            layer.setDepth(0);
            this.tilemap = map;
            this.mapLayer = layer;

            this.roomTiles = this.collectRoomTiles(dungeon);
            this.occupied = new Set();
            this.markOccupied(dungeon.start);
            this.markOccupied(dungeon.key);
            this.markOccupied(dungeon.exit);

            this.itemPool = shuffle(this.roomTiles.filter((tile) => (
                !this.occupied.has(this.tileKey(tile))
                && this.tileDistance(tile, dungeon.start) >= 2
            )));
            this.enemyPool = shuffle(this.roomTiles.filter((tile) => (
                !this.occupied.has(this.tileKey(tile))
                && this.tileDistance(tile, dungeon.start) >= 7
                && this.tileDistance(tile, dungeon.key) >= 2
                && this.tileDistance(tile, dungeon.exit) >= 2
            )));

            this.createPlayer();
            this.createPortal();
            this.createKey();
            this.spawnTorches();
            this.spawnCollectibles();
            this.spawnTraps();
            this.spawnEnemies();
            this.createColliders();
            this.configureCamera();

            hud.setDepth(level);
            hud.setHealth(this.health);
            hud.setCoins(this.coins);
            hud.setKey(false);
            hud.setMinimap(dungeon);
            hud.setObjective('Find the ancient key', 'key');

            if (!reducedMotion) {
                this.cameras.main.fadeIn(260, 8, 10, 20);
            }
        }

        clearLevel() {
            this.cancelAttack();
            this.tweens.killAll();
            this.time.removeAllEvents();
            this.cameras.main.stopFollow();

            this.levelColliders.forEach((collider) => {
                if (collider && typeof collider.destroy === 'function') {
                    collider.destroy();
                }
            });
            this.levelColliders = [];

            if (this.enemies) {
                this.enemies.clear(true, true);
            }
            if (this.levelGroup) {
                this.levelGroup.clear(true, true);
            }
            if (this.player) {
                this.player.destroy();
            }
            this.player = null;
            this.playerShadow = null;

            if (this.mapLayer) {
                this.mapLayer.destroy();
            }
            if (this.tilemap) {
                this.tilemap.destroy();
            }
            this.mapLayer = null;
            this.tilemap = null;

            this.portal = null;
            this.portalGlow = null;
            this.portalCenter = null;
            this.keySprite = null;
            this.keyGlow = null;
            this.dungeon = null;
            this.items = [];
            this.traps = [];
            this.roomTiles = [];
            this.occupied = new Set();
            this.itemPool = [];
            this.enemyPool = [];
        }

        collectRoomTiles(dungeon) {
            const tiles = [];
            dungeon.rooms.forEach((room) => {
                for (let y = room.y + 1; y < room.y + room.h - 1; y += 1) {
                    for (let x = room.x + 1; x < room.x + room.w - 1; x += 1) {
                        if (dungeon.grid[y][x] === TILE.FLOOR || dungeon.grid[y][x] === TILE.FLOOR_ALT) {
                            tiles.push({ x, y, room });
                        }
                    }
                }
            });
            return tiles;
        }

        tileKey(tile) {
            return `${tile.x},${tile.y}`;
        }

        markOccupied(tile) {
            this.occupied.add(this.tileKey(tile));
        }

        tileDistance(a, b) {
            return Math.abs(a.x - b.x) + Math.abs(a.y - b.y);
        }

        pickFreeTile(pool, options = {}) {
            const minStart = options.minStart ?? 0;
            const avoidKey = options.avoidKey ?? 0;
            const avoidExit = options.avoidExit ?? 0;
            const dungeon = this.dungeon;

            while (pool.length > 0) {
                const tile = pool.pop();
                if (this.occupied.has(this.tileKey(tile))) {
                    continue;
                }
                if (minStart > 0 && this.tileDistance(tile, this.startTile) < minStart) {
                    continue;
                }
                if (avoidKey > 0 && this.tileDistance(tile, dungeon.key) < avoidKey) {
                    continue;
                }
                if (avoidExit > 0 && this.tileDistance(tile, dungeon.exit) < avoidExit) {
                    continue;
                }
                return tile;
            }
            return null;
        }

        createPlayer() {
            const spawn = tileCenter(this.dungeon.start.x, this.dungeon.start.y);
            this.player = this.physics.add.sprite(spawn.x, spawn.y, 'dungeon-player');
            this.player.body.setSize(15, 11);
            this.player.body.setOffset(8, 18);
            this.player.setCollideWorldBounds(true);
            this.player.setDepth(spawn.y + 1);
            this.playerShadow = this.add.image(spawn.x, spawn.y + 13, 'dungeon-shadow')
                .setDepth(spawn.y - 1)
                .setAlpha(0.55)
                .setScale(0.95);
            this.levelGroup.add(this.playerShadow);

            this.playerFacing.set(0, 1);
            this.player.setFlipX(false);
            this.playerTinted = false;
        }

        createPortal() {
            const exit = tileCenter(this.dungeon.exit.x, this.dungeon.exit.y);
            this.portalCenter = { x: exit.x, y: exit.y - 14 };

            this.portalGlow = this.add.image(exit.x, exit.y - 12, 'dungeon-glow')
                .setTint(0x4be3c8)
                .setAlpha(0.2)
                .setScale(1.1)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setDepth(exit.y - 4);
            this.levelGroup.add(this.portalGlow);

            this.portal = this.add.image(exit.x, exit.y + 16, 'dungeon-portal')
                .setOrigin(0.5, 1)
                .setDepth(exit.y + 4);
            this.levelGroup.add(this.portal);

            if (!reducedMotion) {
                this.tweens.add({
                    targets: this.portalGlow,
                    alpha: { from: 0.16, to: 0.3 },
                    scale: { from: 1.05, to: 1.25 },
                    yoyo: true,
                    repeat: -1,
                    duration: 1800,
                    ease: 'Sine.inOut',
                });
                this.tweens.add({
                    targets: this.portal,
                    alpha: { from: 0.86, to: 1 },
                    yoyo: true,
                    repeat: -1,
                    duration: 1200,
                    ease: 'Sine.inOut',
                });
            }

            this.updatePortalLock();
        }

        createKey() {
            const key = tileCenter(this.dungeon.key.x, this.dungeon.key.y);
            this.keyGlow = this.add.image(key.x, key.y + 2, 'dungeon-glow')
                .setTint(0xffd166)
                .setAlpha(0.4)
                .setScale(0.55)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setDepth(key.y - 1);
            this.levelGroup.add(this.keyGlow);

            this.keySprite = this.add.image(key.x, key.y, 'dungeon-key')
                .setDepth(key.y + 1);
            this.levelGroup.add(this.keySprite);

            if (!reducedMotion) {
                this.tweens.add({
                    targets: this.keySprite,
                    y: key.y - 4,
                    yoyo: true,
                    repeat: -1,
                    duration: 760,
                    ease: 'Sine.inOut',
                });
                this.tweens.add({
                    targets: this.keyGlow,
                    alpha: { from: 0.28, to: 0.5 },
                    scale: { from: 0.5, to: 0.66 },
                    yoyo: true,
                    repeat: -1,
                    duration: 1100,
                    ease: 'Sine.inOut',
                });
            }
        }

        updatePortalLock() {
            if (!this.portal) {
                return;
            }

            this.tweens.killTweensOf(this.portalGlow);
            if (this.keyHeld) {
                this.portal.clearTint();
                this.portalGlow.setTint(0x4be3c8).setAlpha(0.42).setScale(1.2);
                if (!reducedMotion) {
                    this.tweens.add({
                        targets: this.portalGlow,
                        alpha: { from: 0.34, to: 0.58 },
                        scale: { from: 1.15, to: 1.4 },
                        yoyo: true,
                        repeat: -1,
                        duration: 850,
                        ease: 'Sine.inOut',
                    });
                }
            } else {
                this.portal.setTint(0x8f8cb2);
                this.portalGlow.setTint(0x7f8fa8).setAlpha(0.14).setScale(1.05);
            }
        }

        spawnTorches() {
            const grid = this.dungeon.grid;
            this.dungeon.rooms.forEach((room) => {
                const candidates = [];
                for (let x = room.x + 1; x < room.x + room.w - 1; x += 1) {
                    if (!this.isWalkable(x, room.y - 1)) {
                        candidates.push(x);
                    }
                }
                if (candidates.length === 0) {
                    return;
                }

                const count = room.w >= 9 && Math.random() < 0.45 ? 2 : 1;
                const chosen = shuffle(candidates).slice(0, count);
                chosen.forEach((tileX) => {
                    const x = tileX * TILE_SIZE + TILE_SIZE / 2;
                    const y = room.y * TILE_SIZE + 12;
                    const torch = this.add.image(x, y, 'dungeon-torch')
                        .setOrigin(0.5, 1)
                        .setDepth(2);
                    this.levelGroup.add(torch);

                    const glow = this.add.image(x, y - 12, 'dungeon-glow')
                        .setTint(0xffa94d)
                        .setAlpha(0.3)
                        .setScale(0.72)
                        .setBlendMode(Phaser.BlendModes.ADD)
                        .setDepth(3);
                    this.levelGroup.add(glow);

                    if (!reducedMotion) {
                        this.tweens.add({
                            targets: glow,
                            alpha: { from: 0.22, to: 0.4 },
                            scale: { from: 0.66, to: 0.82 },
                            yoyo: true,
                            repeat: -1,
                            duration: 900 + Math.random() * 700,
                            ease: 'Sine.inOut',
                            delay: Math.random() * 500,
                        });
                    }
                });
            });
        }

        spawnCollectibles() {
            const coinCount = Math.min(30, 8 + this.depth * 2);
            for (let i = 0; i < coinCount; i += 1) {
                const tile = this.pickFreeTile(this.itemPool, { minStart: 2 });
                if (!tile) {
                    break;
                }
                this.markOccupied(tile);
                this.createPickup('coin', tile);
            }

            const gemCount = Math.min(4, 1 + Math.floor(this.depth / 2));
            for (let i = 0; i < gemCount; i += 1) {
                const tile = this.pickFreeTile(this.itemPool, { minStart: 3, avoidExit: 2 });
                if (!tile) {
                    break;
                }
                this.markOccupied(tile);
                this.createPickup('gem', tile);
            }

            const potionCount = this.depth >= 6 ? 2 : 1;
            for (let i = 0; i < potionCount; i += 1) {
                const tile = this.pickFreeTile(this.itemPool, { minStart: 3 });
                if (!tile) {
                    break;
                }
                this.markOccupied(tile);
                this.createPickup('potion', tile);
            }

            const chestCount = this.depth >= 5 ? 2 : 1;
            for (let i = 0; i < chestCount; i += 1) {
                const tile = this.pickFreeTile(this.itemPool, { minStart: 4, avoidKey: 2 });
                if (!tile) {
                    break;
                }
                this.markOccupied(tile);
                this.createPickup('chest', tile);
            }
        }

        createPickup(type, tile) {
            const center = tileCenter(tile.x, tile.y);
            const config = {
                coin: { texture: 'dungeon-coin', value: 10, radius: 20, glow: 0x000000, bob: true },
                gem: { texture: 'dungeon-gem', value: 75, radius: 24, glow: 0x4be3c8, bob: true },
                potion: { texture: 'dungeon-potion', value: 0, radius: 24, glow: 0xff6b8a, bob: true },
                chest: { texture: 'dungeon-chest', value: 150, radius: 30, glow: 0xffd166, bob: false },
            }[type];

            let glow = null;
            if (config.glow) {
                glow = this.add.image(center.x, center.y + 4, 'dungeon-glow')
                    .setTint(config.glow)
                    .setAlpha(0.22)
                    .setScale(type === 'chest' ? 0.7 : 0.45)
                    .setBlendMode(Phaser.BlendModes.ADD)
                    .setDepth(center.y - 2);
                this.levelGroup.add(glow);
                if (!reducedMotion) {
                    this.tweens.add({
                        targets: glow,
                        alpha: { from: 0.14, to: 0.32 },
                        scale: { from: 0.4, to: 0.55 },
                        yoyo: true,
                        repeat: -1,
                        duration: 950 + Math.random() * 500,
                        ease: 'Sine.inOut',
                    });
                }
            }

            const sprite = this.add.image(center.x, center.y, config.texture)
                .setDepth(center.y + 1);
            this.levelGroup.add(sprite);

            if (config.bob && !reducedMotion) {
                this.tweens.add({
                    targets: sprite,
                    y: center.y - 4,
                    yoyo: true,
                    repeat: -1,
                    duration: 650 + Math.random() * 450,
                    ease: 'Sine.inOut',
                });
            }

            this.items.push({
                type,
                sprite,
                glow,
                x: center.x,
                y: center.y,
                radius: config.radius,
                value: config.value,
            });
        }

        spawnTraps() {
            const trapCount = Math.min(7, 2 + Math.floor(this.depth / 2));
            for (let i = 0; i < trapCount; i += 1) {
                const tile = this.pickFreeTile(this.itemPool, {
                    minStart: 4,
                    avoidKey: 2,
                    avoidExit: 3,
                });
                if (!tile) {
                    break;
                }
                this.markOccupied(tile);

                const center = tileCenter(tile.x, tile.y);
                const sprite = this.add.image(center.x, center.y + 12, 'dungeon-spikes')
                    .setOrigin(0.5, 1)
                    .setDepth(center.y - 1);
                this.levelGroup.add(sprite);

                this.traps.push({
                    sprite,
                    x: center.x,
                    y: center.y,
                    phase: Math.random() * TRAP_CYCLE_MS,
                    active: false,
                    state: '',
                });
            }
        }

        spawnEnemies() {
            const count = Math.min(16, 4 + this.depth);
            for (let i = 0; i < count; i += 1) {
                const tile = this.pickFreeTile(this.enemyPool, {
                    minStart: 7,
                    avoidKey: 2,
                    avoidExit: 2,
                });
                if (!tile) {
                    break;
                }
                this.markOccupied(tile);
                this.spawnEnemy(this.pickEnemyType(), tile);
            }
        }

        pickEnemyType() {
            if (this.depth <= 1) {
                return 'slime';
            }
            const roll = Math.random();
            if (this.depth === 2) {
                return roll < 0.68 ? 'slime' : 'skeleton';
            }
            if (this.depth <= 4) {
                if (roll < 0.42) {
                    return 'slime';
                }
                return roll < 0.8 ? 'skeleton' : 'brute';
            }
            if (roll < 0.24) {
                return 'slime';
            }
            return roll < 0.68 ? 'skeleton' : 'brute';
        }

        spawnEnemy(type, tile) {
            const def = ENEMY_DEFS[type];
            const center = tileCenter(tile.x, tile.y);
            const level = this.depth;

            const enemy = this.enemies.create(center.x, center.y, def.texture);
            enemy.setCollideWorldBounds(true);
            enemy.setDepth(center.y + 1);
            enemy.body.setSize(def.body[0], def.body[1]);
            enemy.body.setOffset(def.offset[0], def.offset[1]);

            enemy.enemyType = type;
            enemy.hp = def.hp + Math.floor((level - 1) / (type === 'brute' ? 2 : 3));
            enemy.maxHp = enemy.hp;
            enemy.damage = def.damage + (level >= 8 && type === 'brute' ? 1 : 0);
            enemy.patrolSpeed = def.patrolSpeed + level * 1.4;
            enemy.chaseSpeed = def.chaseSpeed + level * 2.4;
            enemy.detectRange = def.detectTiles * TILE_SIZE;
            enemy.homeRoom = tile.room;
            enemy.state = 'patrol';
            enemy.path = [];
            enemy.waypointIndex = 0;
            enemy.nextThinkAt = 0;
            enemy.patrolWaitUntil = this.time.now + Math.random() * 1200;
            enemy.hurtUntil = 0;
            enemy.lostAt = 0;
            enemy.shadow = this.add.image(center.x, center.y + def.shadowOffset, 'dungeon-shadow')
                .setAlpha(0.45)
                .setScale(def.shadowScale)
                .setDepth(center.y - 1);
            this.levelGroup.add(enemy.shadow);

            if (def.anim) {
                enemy.anims.play(def.anim);
            }
        }

        createColliders() {
            this.levelColliders.push(this.physics.add.collider(this.player, this.mapLayer));
            this.levelColliders.push(this.physics.add.collider(this.enemies, this.mapLayer));
            this.levelColliders.push(this.physics.add.overlap(
                this.player,
                this.enemies,
                this.handleEnemyContact,
                null,
                this
            ));
        }

        configureCamera() {
            const worldWidth = this.dungeon.width * TILE_SIZE;
            const worldHeight = this.dungeon.height * TILE_SIZE;
            const camera = this.cameras.main;
            camera.setBounds(0, 0, worldWidth, worldHeight);
            camera.setZoom(CAMERA_ZOOM);
            camera.roundPixels = true;
            camera.centerOn(this.player.x, this.player.y);
            camera.startFollow(this.player, true, 0.14, 0.14);
        }

        isWalkable(tx, ty) {
            const grid = this.dungeon?.grid;
            if (!grid || !grid[ty] || grid[ty][tx] === undefined) {
                return false;
            }
            return grid[ty][tx] === TILE.FLOOR || grid[ty][tx] === TILE.FLOOR_ALT;
        }

        entityTile(entity) {
            return pixelToTile(entity.x, entity.y + 8);
        }

        update(time, delta) {
            const dt = Math.min(50, Math.max(0, Number(delta) || 16));

            if (this.mode === 'playing') {
                this.activePlayMs += dt;
                this.updatePlayer(time);
                this.updateAttack(time);
                this.updateEnemies(time);
                this.updatePickups(time);
                this.updateInvuln(time);
            } else if (this.player && this.player.body && this.player.body.enable) {
                this.player.body.setVelocity(0, 0);
            }

            this.updateTraps(time);
            this.updateSorting();
            hud.updateMinimap(this.player, this.keyHeld);
        }

        updatePlayer(time) {
            if (!this.player || !this.player.active) {
                return;
            }

            const keyboard = this.keyState;
            const joystick = hud.getMoveVector();
            let x = joystick.x;
            let y = joystick.y;

            x += (keyboard.right ? 1 : 0) - (keyboard.left ? 1 : 0);
            y += (keyboard.down ? 1 : 0) - (keyboard.up ? 1 : 0);

            const length = Math.hypot(x, y);
            const moving = length > 0.01 && time >= this.stunUntil;
            const body = this.player.body;

            if (moving) {
                const nx = x / length;
                const ny = y / length;
                const intensity = Math.min(1, length);
                body.setVelocity(nx * PLAYER_SPEED * intensity, ny * PLAYER_SPEED * intensity);
                this.playerFacing.set(nx, ny);
                if (!this.attackState && Math.abs(nx) > 0.05) {
                    this.player.setFlipX(nx < 0);
                }
                if (!this.player.anims.isPlaying) {
                    this.player.anims.play('dungeon-hero-walk', true);
                }
            } else {
                body.setVelocity(0, 0);
                if (this.player.anims.isPlaying) {
                    this.player.anims.stop();
                    this.player.setTexture('dungeon-player');
                }
            }

            this.playerShadow.setPosition(this.player.x, this.player.y + 13);
        }

        handlePointerDown(pointer) {
            if (this.mode !== 'playing' || !this.player || this.scene.isPaused()) {
                return;
            }
            audio.unlock();
            const world = this.cameras.main.getWorldPoint(pointer.x, pointer.y);
            const dx = world.x - this.player.x;
            const dy = world.y - this.player.y;
            let dir = null;
            if (Math.hypot(dx, dy) > 4) {
                dir = new Phaser.Math.Vector2(dx, dy).normalize();
            }
            this.attack(dir);
        }

        attack(direction = null) {
            if (this.mode !== 'playing' || !this.player || !this.player.active || this.scene.isPaused()) {
                return;
            }
            if (this.attackState) {
                return;
            }
            const now = this.time.now;
            if (now < this.attackReadyAt) {
                return;
            }

            let dir = direction && Number.isFinite(Number(direction.x)) && Number.isFinite(Number(direction.y))
                ? new Phaser.Math.Vector2(Number(direction.x), Number(direction.y))
                : null;
            if (!dir || dir.lengthSq() < 0.01) {
                const move = hud.getMoveVector();
                dir = move.active && move.magnitude > 0.2
                    ? new Phaser.Math.Vector2(move.x, move.y)
                    : this.playerFacing.clone();
            }
            if (!dir || dir.lengthSq() < 0.01) {
                dir = new Phaser.Math.Vector2(0, 1);
            }
            dir.normalize();

            this.playerFacing.copy(dir);
            if (Math.abs(dir.x) > 0.05) {
                this.player.setFlipX(dir.x < 0);
            }

            const windup = reducedMotion ? ATTACK_REDUCED_WINDUP_MS : ATTACK_WINDUP_MS;
            const strike = reducedMotion ? ATTACK_REDUCED_STRIKE_MS : ATTACK_STRIKE_MS;
            const recovery = reducedMotion ? ATTACK_REDUCED_RECOVERY_MS : ATTACK_RECOVERY_MS;
            const angle = Math.atan2(dir.y, dir.x);

            this.attackState = {
                startAt: now,
                impactAt: now + windup,
                strikeEndAt: now + windup + strike,
                endAt: now + windup + strike + recovery,
                dir: dir.clone(),
                angle,
                hitApplied: false,
                reduced: reducedMotion,
            };
            this.attackReadyAt = now + ATTACK_COOLDOWN_MS;

            this.attackWeapon = this.add.image(this.player.x, this.player.y - 2, 'dungeon-sword')
                .setOrigin(0.16, 0.5)
                .setDepth(this.player.y + 2)
                .setAlpha(reducedMotion ? 0.9 : 1);
            this.attackSlash = this.add.image(this.player.x, this.player.y - 3, 'dungeon-slash')
                .setRotation(angle)
                .setBlendMode(Phaser.BlendModes.ADD)
                .setAlpha(0)
                .setScale(1.1)
                .setVisible(false)
                .setDepth(this.player.y + 3);
            this.levelGroup.add(this.attackWeapon);
            this.levelGroup.add(this.attackSlash);

            audio.unlock();
            audio.playSlash();
            this.updateAttack(now);
        }

        updateAttack(time) {
            const state = this.attackState;
            if (!state) {
                return;
            }
            if (this.mode !== 'playing' || !this.player || !this.player.active) {
                this.cancelAttack();
                return;
            }
            // Apply the hit on the first frame at or after the impact moment so a
            // dropped frame cannot skip the short strike window entirely.
            if (time >= state.impactAt && !state.hitApplied) {
                state.hitApplied = true;
                this.applyAttackHits(state);
            }
            if (time >= state.endAt) {
                this.cancelAttack();
                return;
            }

            let swing = 0;
            let lean = 0;
            let bodyScale = 0;
            let slashVisible = false;
            let slashAlpha = 0;
            let slashScale = 1.1;

            if (time < state.impactAt) {
                const p = Phaser.Math.Clamp(
                    (time - state.startAt) / Math.max(1, state.impactAt - state.startAt),
                    0,
                    1
                );
                swing = -1 + p * p;
                lean = -0.08 * Math.sin(p * Math.PI);
                bodyScale = 0.02 * p;
            } else if (time < state.strikeEndAt) {
                const p = Phaser.Math.Clamp(
                    (time - state.impactAt) / Math.max(1, state.strikeEndAt - state.impactAt),
                    0,
                    1
                );
                const eased = 1 - Math.pow(1 - p, 2);
                swing = eased * 1.25;
                lean = 0.13 * Math.sin(p * Math.PI);
                bodyScale = 0.045 * Math.sin(p * Math.PI);
                slashVisible = true;
                slashAlpha = 0.95 - p * 0.3;
                slashScale = 1.1 + p * 0.3;
            } else {
                const p = Phaser.Math.Clamp(
                    (time - state.strikeEndAt) / Math.max(1, state.endAt - state.strikeEndAt),
                    0,
                    1
                );
                swing = 1.25 * (1 - p) * (1 - p);
                lean = 0.12 * (1 - p);
                bodyScale = 0.02 * (1 - p);
                slashVisible = true;
                slashAlpha = 0.65 * (1 - p);
                slashScale = 1.4;
            }

            const dir = state.dir;
            const swingScale = state.reduced ? 0.5 : 1;
            const weaponAngle = state.angle + swing * swingScale;
            const perpX = -dir.y;
            const perpY = dir.x;
            const handX = this.player.x + dir.x * 7 + perpX * 4;
            const handY = this.player.y - 2 + dir.y * 7 + perpY * 4;

            if (this.attackWeapon) {
                this.attackWeapon
                    .setPosition(handX, handY)
                    .setRotation(weaponAngle)
                    .setDepth(this.player.y + 2)
                    .setAlpha(state.reduced ? 0.9 : 1);
            }
            if (this.attackSlash) {
                this.attackSlash
                    .setPosition(
                        this.player.x + dir.x * 30,
                        this.player.y - 3 + dir.y * 30
                    )
                    .setRotation(state.angle)
                    .setScale(slashScale)
                    .setAlpha(slashAlpha)
                    .setVisible(slashVisible)
                    .setDepth(this.player.y + 3);
            }

            if (!state.reduced) {
                this.player.setRotation(lean);
                this.player.setScale(1 + bodyScale, 1 - bodyScale * 0.35);
            }
        }

        applyAttackHits(state) {
            if (!this.player || !this.dungeon) {
                return;
            }
            const dir = state.dir;
            const playerTile = this.entityTile(this.player);
            let hits = 0;

            this.enemies.getChildren().forEach((enemy) => {
                if (!enemy.active || enemy.state === 'dead') {
                    return;
                }
                const dx = enemy.x - this.player.x;
                const dy = enemy.y - this.player.y;
                const distance = Math.hypot(dx, dy);
                if (distance > ATTACK_RANGE + 8 || distance < 0.01) {
                    return;
                }
                const dot = (dx / distance) * dir.x + (dy / distance) * dir.y;
                if (dot < ATTACK_DOT) {
                    return;
                }
                if (!hasLineOfSight(this.dungeon.grid, playerTile, this.entityTile(enemy))) {
                    return;
                }
                const def = ENEMY_DEFS[enemy.enemyType];
                const contactDistance = Math.max(0, distance - Math.max(6, def.body[0] / 2));
                this.damageEnemy(enemy, 1, this.player, dir, {
                    x: this.player.x + (dx / distance) * contactDistance,
                    y: this.player.y - 3 + (dy / distance) * contactDistance,
                });
                hits += 1;
            });

            if (hits > 0) {
                if (!state.reduced) {
                    this.cameras.main.shake(75, 0.003);
                }
            }
        }

        cancelAttack() {
            if (this.attackWeapon) {
                this.attackWeapon.destroy();
                this.attackWeapon = null;
            }
            if (this.attackSlash) {
                this.attackSlash.destroy();
                this.attackSlash = null;
            }
            this.attackState = null;
            this.resetPlayerPose();
        }

        resetPlayerPose() {
            if (this.player && this.player.active) {
                this.player.setRotation(0);
                this.player.setScale(1);
            }
        }

        damageEnemy(enemy, amount, source, dir, impactPoint = null) {
            if (!enemy.active || enemy.state === 'dead' || this.mode !== 'playing') {
                return;
            }

            enemy.hp -= amount;
            if (enemy.hp > 0) {
                audio.playHit();
                enemy.recoilTween?.stop();
                enemy.recoilTween = null;
                enemy.setScale(1);
                enemy.setAngle(0);
                enemy.setTintFill(0xffffff);
                this.time.delayedCall(65, () => {
                    if (enemy.active) {
                        enemy.clearTint();
                    }
                });
                enemy.hurtUntil = this.time.now + 190;
                const angle = dir
                    ? Math.atan2(dir.y, dir.x)
                    : Math.atan2(enemy.y - source.y, enemy.x - source.x);
                enemy.body.setVelocity(Math.cos(angle) * 150, Math.sin(angle) * 150);
                if (!reducedMotion) {
                    enemy.recoilTween = this.tweens.add({
                        targets: enemy,
                        scaleX: 1.16,
                        scaleY: 0.84,
                        angle: dir ? (dir.x < 0 ? -7 : 7) : 0,
                        duration: 55,
                        yoyo: true,
                        ease: 'Quad.out',
                        onComplete: () => {
                            enemy.recoilTween = null;
                            if (enemy.active) {
                                enemy.setScale(1);
                                enemy.setAngle(0);
                            }
                        },
                    });
                }
                this.spawnBurst(
                    impactPoint ? impactPoint.x : enemy.x,
                    impactPoint ? impactPoint.y : enemy.y - 6,
                    0xffe3a3,
                    6
                );
                return;
            }

            this.killEnemy(enemy);
        }

        killEnemy(enemy) {
            if (!enemy.active || enemy.state === 'dead') {
                return;
            }
            const def = ENEMY_DEFS[enemy.enemyType];
            enemy.recoilTween?.stop();
            enemy.recoilTween = null;
            enemy.setScale(1);
            enemy.setAngle(0);
            enemy.state = 'dead';
            enemy.body.enable = false;
            this.enemies.remove(enemy, false, false);
            this.levelGroup.add(enemy);

            audio.playHit();
            this.spawnBurst(enemy.x, enemy.y - 8, 0xff6b8a, 14);
            this.addScore(def.points, { x: enemy.x, y: enemy.y - 18 }, '#ffe3a3');

            const shadow = enemy.shadow;
            this.tweens.add({
                targets: shadow ? [enemy, shadow] : [enemy],
                alpha: 0,
                duration: reducedMotion ? 80 : 240,
                ease: 'Quad.out',
                onComplete: () => {
                    if (shadow) {
                        shadow.destroy();
                    }
                    enemy.destroy();
                },
            });
        }

        handleEnemyContact(player, enemy) {
            if (!enemy.active || enemy.state === 'dead') {
                return;
            }
            this.applyDamage(enemy.damage, enemy);
        }

        applyDamage(amount, source) {
            if (this.mode !== 'playing' || this.time.now < this.invulnUntil || !this.player) {
                return;
            }

            const damage = Math.max(1, Math.floor(amount));
            this.health = Math.max(0, this.health - damage);
            this.invulnUntil = this.time.now + INVULN_MS;
            this.stunUntil = this.time.now + 180;

            hud.setHealth(this.health);
            hud.flashDamage();
            audio.playHurt();
            this.spawnBurst(this.player.x, this.player.y - 6, 0xff6b8a, 12);

            if (!reducedMotion) {
                this.cameras.main.shake(170, 0.008);
                this.cameras.main.flash(110, 150, 20, 45, false);
            }

            const sourceX = source && Number.isFinite(source.x) ? source.x : this.player.x;
            const sourceY = source && Number.isFinite(source.y) ? source.y : this.player.y - 20;
            const dx = this.player.x - sourceX;
            const dy = this.player.y - sourceY;
            const length = Math.hypot(dx, dy) || 1;
            this.player.body.setVelocity((dx / length) * 250, (dy / length) * 250);
            this.player.setTint(0xff9aa9);
            this.playerTinted = true;

            if (this.health <= 0) {
                this.die();
            }
        }

        die() {
            if (this.mode === 'dying' || this.mode === 'gameover') {
                return;
            }
            this.mode = 'dying';
            bridge.emit('gameplayEnded');
            hud.setPlaying(false);
            hud.setObjective('You fell in the dungeon', 'danger');
            this.stopActors();
            this.player.body.enable = false;
            this.player.setTint(0xff4f72);
            audio.playDeath();

            if (!reducedMotion) {
                this.cameras.main.shake(360, 0.014);
                this.tweens.add({
                    targets: this.player,
                    alpha: 0,
                    scale: 0.6,
                    angle: 80,
                    duration: 520,
                    ease: 'Cubic.in',
                });
            } else {
                this.player.setAlpha(0.2);
            }

            this.time.delayedCall(900, () => this.emitGameOver());
        }

        updateInvuln(time) {
            if (!this.player || !this.player.active) {
                return;
            }
            if (time < this.invulnUntil) {
                this.player.setAlpha(Math.floor(time / 95) % 2 === 0 ? 0.35 : 1);
            } else if (this.player.alpha !== 1 || this.playerTinted) {
                this.player.setAlpha(1);
                this.player.clearTint();
                this.playerTinted = false;
            }
        }

        stopActors() {
            this.cancelAttack();
            if (this.player && this.player.body && this.player.body.enable) {
                this.player.body.setVelocity(0, 0);
                this.player.anims.stop();
                this.player.setTexture('dungeon-player');
            }
            if (this.enemies) {
                this.enemies.getChildren().forEach((enemy) => {
                    if (enemy.body && enemy.body.enable) {
                        enemy.body.setVelocity(0, 0);
                    }
                    if (enemy.anims.isPlaying) {
                        enemy.anims.stop();
                    }
                });
            }
        }

        updateSorting() {
            if (this.player && this.player.active) {
                this.player.setDepth(this.player.y + 1);
                if (this.playerShadow) {
                    this.playerShadow.setDepth(this.player.y - 1);
                }
            }
            if (this.enemies) {
                this.enemies.getChildren().forEach((enemy) => {
                    if (enemy.active) {
                        enemy.setDepth(enemy.y + 1);
                        if (enemy.shadow) {
                            enemy.shadow.setPosition(enemy.x, enemy.y + ENEMY_DEFS[enemy.enemyType].shadowOffset);
                            enemy.shadow.setDepth(enemy.y - 1);
                        }
                    }
                });
            }
        }

        updatePickups(time) {
            if (!this.player) {
                return;
            }

            for (let i = this.items.length - 1; i >= 0; i -= 1) {
                const item = this.items[i];
                const distance = Phaser.Math.Distance.Between(this.player.x, this.player.y, item.x, item.y);
                if (distance <= item.radius) {
                    this.items.splice(i, 1);
                    this.collectItem(item);
                }
            }

            if (!this.keyHeld && this.keySprite) {
                const keyX = this.keySprite.x;
                const keyY = this.keySprite.y;
                if (Phaser.Math.Distance.Between(this.player.x, this.player.y, keyX, keyY) <= 30) {
                    this.collectKey();
                }
            }

            this.updatePortal(time);
        }

        collectItem(item) {
            const { sprite, glow, type } = item;
            this.tweens.killTweensOf(sprite);
            if (glow) {
                this.tweens.killTweensOf(glow);
            }

            if (type === 'coin') {
                this.coins += 1;
                hud.setCoins(this.coins);
                audio.playCoin();
                this.addScore(item.value, { x: item.x, y: item.y - 14 }, '#ffd166');
                this.spawnBurst(item.x, item.y, 0xffd166, 8);
            } else if (type === 'gem') {
                audio.playGem();
                this.addScore(item.value, { x: item.x, y: item.y - 16 }, '#7cf7c8');
                this.spawnBurst(item.x, item.y, 0x4be3c8, 16);
            } else if (type === 'potion') {
                audio.playPotion();
                if (this.health < MAX_HEALTH) {
                    this.health += 1;
                    hud.setHealth(this.health);
                    hud.showToast('Health restored by the crimson potion.', 1800);
                } else {
                    this.addScore(40, { x: item.x, y: item.y - 16 }, '#ff9aa9');
                    hud.showToast('Already at full health — potion converted to bonus points.', 1900);
                }
                this.spawnBurst(item.x, item.y, 0xff6b8a, 14);
            } else if (type === 'chest') {
                audio.playChest();
                this.addScore(item.value, { x: item.x, y: item.y - 18 }, '#ffd166');
                sprite.setTexture('dungeon-chest-open');
                if (!reducedMotion) {
                    this.tweens.add({
                        targets: sprite,
                        alpha: 0,
                        y: item.y - 8,
                        duration: 460,
                        ease: 'Quad.out',
                        onComplete: () => sprite.destroy(),
                    });
                } else {
                    sprite.destroy();
                }
                this.spawnBurst(item.x, item.y - 4, 0xffd166, 20);
                hud.showToast('Treasure chest opened! +150', 1600);
            }

            if (glow) {
                this.tweens.add({
                    targets: glow,
                    alpha: 0,
                    duration: reducedMotion ? 60 : 180,
                    onComplete: () => glow.destroy(),
                });
            }
            if (type !== 'chest') {
                sprite.destroy();
            }
        }

        collectKey() {
            if (this.keyHeld) {
                return;
            }
            this.keyHeld = true;
            audio.playKey();
            hud.setKey(true);
            hud.setObjective('Portal unlocked — escape!', 'exit');
            hud.showToast('Ancient key acquired. The portal is open!', 2300);
            this.addScore(100, { x: this.keySprite.x, y: this.keySprite.y - 20 }, '#ffd166');
            this.spawnBurst(this.keySprite.x, this.keySprite.y, 0xffd166, 24);

            if (this.keyGlow) {
                this.tweens.killTweensOf(this.keyGlow);
                this.keyGlow.destroy();
                this.keyGlow = null;
            }
            if (this.keySprite) {
                this.tweens.killTweensOf(this.keySprite);
                this.keySprite.destroy();
                this.keySprite = null;
            }

            this.updatePortalLock();
            if (!reducedMotion) {
                this.cameras.main.flash(160, 60, 170, 140, false);
            }
        }

        updatePortal(time) {
            if (!this.portal || !this.portalCenter || this.mode !== 'playing') {
                return;
            }
            const distance = Phaser.Math.Distance.Between(
                this.player.x,
                this.player.y,
                this.portalCenter.x,
                this.portalCenter.y
            );
            if (distance > 38) {
                return;
            }

            if (this.keyHeld) {
                this.finishLevel();
            } else if (time > this.portalHintAt) {
                this.portalHintAt = time + 2400;
                audio.playDenied();
                hud.showToast('The portal is sealed. Find the ancient key first.', 2300);
            }
        }

        finishLevel() {
            if (this.mode !== 'playing') {
                return;
            }
            this.mode = 'clearing';
            hud.setPlaying(false);
            this.stopActors();
            this.player.setAlpha(1);
            this.player.clearTint();
            this.playerTinted = false;

            const seconds = Math.max(1, (this.time.now - this.levelStartAt) / 1000);
            const timeBonus = Math.max(0, Math.round((110 - Math.min(110, seconds)) * 2));
            const bonus = 200 + this.depth * 40 + this.health * 35 + timeBonus;
            this.addScore(bonus, { x: this.player.x, y: this.player.y - 34 }, '#7cf7c8');
            audio.playLevel();
            hud.showBanner(`Depth ${this.depth} cleared`, `+${bonus} escape bonus`, 1600);
            this.spawnBurst(this.portalCenter.x, this.portalCenter.y, 0x4be3c8, 32);

            if (!reducedMotion) {
                this.cameras.main.flash(180, 40, 170, 140, false);
                this.tweens.add({
                    targets: this.portal,
                    alpha: 0,
                    scaleX: 1.35,
                    scaleY: 1.35,
                    duration: 500,
                    ease: 'Quad.out',
                });
            }

            this.time.delayedCall(1500, () => {
                if (this.depth >= MAX_DEPTH) {
                    this.finishVictory();
                    return;
                }
                this.depth += 1;
                this.health = Math.min(MAX_HEALTH, this.health + 1);
                hud.setHealth(this.health);
                this.buildLevel(this.depth);
                this.mode = 'playing';
                this.player.setAlpha(1);
                this.player.clearTint();
                hud.setPlaying(true);
                this.announceLevel(false);
            });
        }

        finishVictory() {
            if (this.gameOverEmitted) {
                return;
            }
            this.mode = 'victory';
            bridge.emit('gameplayEnded');
            this.addScore(2500, { x: this.player.x, y: this.player.y - 40 }, '#7cf7c8');
            audio.playKey();
            hud.setPlaying(false);
            hud.setObjective('Dungeon conquered', 'exit');
            hud.showBanner('You escaped!', '+2500 legendary bonus', 2400);
            this.spawnBurst(this.player.x, this.player.y - 10, 0x4be3c8, 48);

            if (!reducedMotion) {
                this.cameras.main.flash(260, 80, 200, 170, false);
            }

            this.time.delayedCall(1900, () => this.emitGameOver());
        }

        emitGameOver() {
            if (this.gameOverEmitted) {
                return;
            }
            this.gameOverEmitted = true;
            this.mode = 'gameover';
            const durationSeconds = Math.max(
                1,
                Math.round(Number(bridge.getElapsedSeconds ? bridge.getElapsedSeconds() : this.activePlayMs / 1000))
            );
            bridge.emit('gameOver', {
                score: Math.max(0, Math.floor(this.score)),
                durationSeconds,
                meta: { depth: this.depth, coins: this.coins },
            });
        }

        addScore(points, worldPos = null, color = '#ffffff') {
            const value = Math.max(0, Math.round(points));
            if (value <= 0) {
                return;
            }
            this.score += value;
            bridge.emit('scoreUpdated', { score: this.score });
            if (worldPos) {
                this.spawnFloatingText(worldPos.x, worldPos.y, `+${value}`, color);
            }
        }

        spawnFloatingText(x, y, text, color) {
            if (reducedMotion) {
                return;
            }
            const label = this.add.text(x, y, text, {
                fontFamily: 'Inter, sans-serif',
                fontSize: '16px',
                fontStyle: 'bold',
                color,
                stroke: '#0b0d1a',
                strokeThickness: 3,
            }).setOrigin(0.5).setDepth(this.player ? this.player.y + 200 : 100000);
            this.levelGroup.add(label);
            this.tweens.add({
                targets: label,
                y: y - 30,
                alpha: 0,
                duration: 650,
                ease: 'Cubic.out',
                onComplete: () => label.destroy(),
            });
        }

        spawnBurst(x, y, tint, count = 12) {
            if (reducedMotion) {
                return;
            }
            const emitter = this.add.particles(x, y, 'dungeon-spark', {
                speed: { min: 40, max: 150 },
                angle: { min: 0, max: 360 },
                lifespan: { min: 250, max: 520 },
                scale: { start: 0.9, end: 0 },
                alpha: { start: 0.95, end: 0 },
                tint,
                blendMode: 'ADD',
                emitting: false,
            });
            emitter.setDepth(100000 + y);
            this.levelGroup.add(emitter);
            emitter.explode(count);
            this.time.delayedCall(720, () => emitter.destroy());
        }

        updateTraps(time) {
            if (!this.player) {
                return;
            }

            this.traps.forEach((trap) => {
                const phase = (time + trap.phase) % TRAP_CYCLE_MS;
                let state = 'safe';
                let scaleY = 0.16;
                let alpha = 0.3;
                let active = false;

                if (phase < 450) {
                    state = 'warn';
                    scaleY = 0.16 + (phase / 450) * 0.62;
                    alpha = 0.72;
                } else if (phase < 1350) {
                    state = 'active';
                    scaleY = 1;
                    alpha = 1;
                    active = true;
                }

                trap.active = active;
                if (state !== trap.state) {
                    trap.state = state;
                    if (state === 'active') {
                        trap.sprite.clearTint();
                    } else if (state === 'warn') {
                        trap.sprite.setTint(0xffb547);
                    } else {
                        trap.sprite.setTint(0x6f6bb0);
                    }
                }

                trap.sprite.setScale(1, scaleY);
                trap.sprite.setAlpha(alpha);

                if (active && this.mode === 'playing' && time >= this.invulnUntil) {
                    const distance = Phaser.Math.Distance.Between(this.player.x, this.player.y, trap.x, trap.y);
                    if (distance <= 18) {
                        this.applyDamage(1, trap);
                    }
                }
            });
        }

        updateEnemies(time) {
            if (!this.player || !this.dungeon) {
                return;
            }
            const playerTile = this.entityTile(this.player);

            this.enemies.getChildren().forEach((enemy) => {
                if (!enemy.active || enemy.state === 'dead') {
                    return;
                }
                if (time < enemy.hurtUntil) {
                    return;
                }

                const def = ENEMY_DEFS[enemy.enemyType];
                const enemyTile = this.entityTile(enemy);
                const distance = Phaser.Math.Distance.Between(this.player.x, this.player.y, enemy.x, enemy.y);
                const hasSight = distance < 680
                    && hasLineOfSight(this.dungeon.grid, enemyTile, playerTile);

                if (enemy.state !== 'chase' && distance <= enemy.detectRange && hasSight) {
                    this.enterChase(enemy, time);
                } else if (enemy.state === 'chase' && distance > enemy.detectRange * 1.5) {
                    if (enemy.lostAt === 0) {
                        enemy.lostAt = time;
                    } else if (time - enemy.lostAt > 1600) {
                        enemy.state = 'patrol';
                        enemy.lostAt = 0;
                        enemy.path = [];
                        enemy.waypointIndex = 0;
                        enemy.patrolWaitUntil = time + 400;
                    }
                } else if (enemy.state === 'chase') {
                    enemy.lostAt = 0;
                }

                if (enemy.state === 'chase') {
                    if (hasSight) {
                        enemy.path = [];
                        enemy.waypointIndex = 0;
                        const moved = this.moveEnemyToward(
                            enemy,
                            this.player.x,
                            this.player.y,
                            enemy.chaseSpeed,
                            def
                        );
                        if (!moved) {
                            enemy.body.setVelocity(0, 0);
                        }
                    } else {
                        if (time >= enemy.nextThinkAt) {
                            const path = findPath(this.dungeon.grid, enemyTile, playerTile);
                            enemy.path = path || [];
                            enemy.waypointIndex = 0;
                            enemy.nextThinkAt = time + 420;
                        }
                        const moved = this.followEnemyPath(enemy, enemy.chaseSpeed, def);
                        if (!moved) {
                            enemy.body.setVelocity(0, 0);
                        }
                    }
                } else if (time < enemy.patrolWaitUntil) {
                    enemy.body.setVelocity(0, 0);
                    this.updateEnemyAnimation(enemy, def, false);
                } else if (enemy.path.length === 0) {
                    this.choosePatrolTarget(enemy, enemyTile);
                } else {
                    const moved = this.followEnemyPath(enemy, enemy.patrolSpeed, def);
                    if (!moved) {
                        enemy.patrolWaitUntil = time + 800 + Math.random() * 1600;
                    }
                }
            });
        }

        enterChase(enemy, time) {
            enemy.state = 'chase';
            enemy.path = [];
            enemy.waypointIndex = 0;
            enemy.nextThinkAt = 0;
            enemy.lostAt = 0;
            if (time > this.lastAlertAt) {
                this.lastAlertAt = time + 900;
                audio.playAlert();
                this.spawnFloatingText(enemy.x, enemy.y - 30, '!', '#ff5f7e');
            }
        }

        choosePatrolTarget(enemy, enemyTile) {
            const room = enemy.homeRoom || this.dungeon.startRoom;
            for (let attempt = 0; attempt < 6; attempt += 1) {
                const target = randomTileInRoom(room, Math.random, 1);
                if (target.x === enemyTile.x && target.y === enemyTile.y) {
                    continue;
                }
                const path = findPath(this.dungeon.grid, enemyTile, target);
                if (path && path.length > 0) {
                    enemy.path = path;
                    enemy.waypointIndex = 0;
                    return;
                }
            }
            enemy.patrolWaitUntil = this.time.now + 900;
        }

        followEnemyPath(enemy, speed, def) {
            if (!enemy.path || enemy.waypointIndex >= enemy.path.length) {
                enemy.body.setVelocity(0, 0);
                this.updateEnemyAnimation(enemy, def, false);
                return false;
            }

            while (enemy.waypointIndex < enemy.path.length) {
                const tile = enemy.path[enemy.waypointIndex];
                const target = tileCenter(tile.x, tile.y);
                const distance = Phaser.Math.Distance.Between(enemy.x, enemy.y, target.x, target.y);
                if (distance < 8) {
                    enemy.waypointIndex += 1;
                    continue;
                }
                this.moveEnemyToward(enemy, target.x, target.y, speed, def);
                return true;
            }

            enemy.body.setVelocity(0, 0);
            this.updateEnemyAnimation(enemy, def, false);
            return false;
        }

        moveEnemyToward(enemy, targetX, targetY, speed, def) {
            const dx = targetX - enemy.x;
            const dy = targetY - enemy.y;
            const distance = Math.hypot(dx, dy);
            if (distance < 5) {
                enemy.body.setVelocity(0, 0);
                this.updateEnemyAnimation(enemy, def, false);
                return false;
            }
            enemy.body.setVelocity((dx / distance) * speed, (dy / distance) * speed);
            if (Math.abs(dx) > 1.5) {
                enemy.setFlipX(dx < 0);
            }
            this.updateEnemyAnimation(enemy, def, true);
            return true;
        }

        updateEnemyAnimation(enemy, def, moving) {
            if (!def.anim) {
                return;
            }
            if (moving) {
                if (!enemy.anims.isPlaying) {
                    enemy.anims.play(def.anim, true);
                }
            } else if (enemy.anims.isPlaying) {
                enemy.anims.stop();
                enemy.setTexture(def.texture);
            }
        }

        debugSnapshot() {
            const now = this.time.now;
            return {
                mode: this.mode,
                depth: this.depth,
                health: this.health,
                score: this.score,
                coins: this.coins,
                keyHeld: this.keyHeld,
                enemyCount: this.enemies ? this.enemies.countActive(true) : 0,
                enemies: this.enemies
                    ? this.enemies.getChildren().slice(0, 10).map((enemy) => ({
                        type: enemy.enemyType,
                        hp: enemy.hp,
                        state: enemy.state,
                        x: Math.round(enemy.x),
                        y: Math.round(enemy.y),
                    }))
                    : [],
                player: this.player ? {
                    x: Math.round(this.player.x),
                    y: Math.round(this.player.y),
                    rotation: Number(this.player.rotation.toFixed(3)),
                    scaleX: Number(this.player.scaleX.toFixed(3)),
                    scaleY: Number(this.player.scaleY.toFixed(3)),
                } : null,
                facing: this.playerFacing ? {
                    x: Number(this.playerFacing.x.toFixed(3)),
                    y: Number(this.playerFacing.y.toFixed(3)),
                } : null,
                joystick: hud.getMoveVector(),
                attack: this.attackState ? {
                    phase: now < this.attackState.impactAt
                        ? 'windup'
                        : (now < this.attackState.strikeEndAt ? 'strike' : 'recovery'),
                    hitApplied: this.attackState.hitApplied,
                    dir: {
                        x: Number(this.attackState.dir.x.toFixed(3)),
                        y: Number(this.attackState.dir.y.toFixed(3)),
                    },
                    hasWeapon: Boolean(this.attackWeapon),
                    hasSlash: Boolean(this.attackSlash),
                    slashVisible: Boolean(this.attackSlash?.visible),
                } : null,
                dungeon: this.dungeon ? {
                    width: this.dungeon.width,
                    height: this.dungeon.height,
                    start: this.dungeon.start,
                    key: this.dungeon.key,
                    exit: this.dungeon.exit,
                } : null,
            };
        }

        debugTeleportTo(target) {
            if (!this.player || !this.dungeon) {
                return false;
            }
            if (target === 'exit' && !this.keyHeld) {
                this.keyHeld = true;
                hud.setKey(true);
                hud.setObjective('Portal unlocked — escape!', 'exit');
                this.updatePortalLock();
            }
            const tile = target === 'exit'
                ? this.dungeon.exit
                : (target === 'key' ? this.dungeon.key : this.dungeon.start);
            const center = tileCenter(tile.x, tile.y);
            this.player.body.reset(center.x, center.y);
            this.cameras.main.centerOn(center.x, center.y);
            return true;
        }

        debugDamage(amount = 1) {
            this.applyDamage(Math.max(1, Number(amount) || 1), {
                x: this.player.x,
                y: this.player.y - 24,
            });
            return this.health;
        }

        debugSetHealth(health) {
            this.health = Math.max(0, Math.min(MAX_HEALTH, Math.floor(Number(health) || 0)));
            hud.setHealth(this.health);
            return this.health;
        }

        debugAttack(x = 0, y = 1) {
            if (this.mode !== 'playing') {
                return false;
            }
            const dir = new Phaser.Math.Vector2(Number(x) || 0, Number(y) || 0);
            if (dir.lengthSq() < 0.01) {
                dir.set(0, 1);
            }
            this.attack(dir.normalize());
            return true;
        }

        debugDefeatEnemies() {
            if (this.mode !== 'playing') {
                return false;
            }
            this.enemies.getChildren().slice().forEach((enemy) => {
                this.damageEnemy(enemy, 999, this.player, null);
            });
            return true;
        }
    };
}

function isLocalDebugEnabled() {
    try {
        const hostname = window.location.hostname;
        const isLocal = hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]';
        return isLocal && new URLSearchParams(window.location.search).has('dungeon_debug');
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

    const dom = buildDungeonDom(host);
    const hud = new DungeonHud(dom, { reducedMotion: Boolean(context.reducedMotion) });
    const audio = new DungeonAudio();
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
        window.__dungeonDebug = {
            scene: () => scene,
            snapshot: () => scene.debugSnapshot(),
            teleportToKey: () => scene.debugTeleportTo('key'),
            teleportToExit: () => scene.debugTeleportTo('exit'),
            teleportToStart: () => scene.debugTeleportTo('start'),
            damage: (amount = 1) => scene.debugDamage(amount),
            setHealth: (health) => scene.debugSetHealth(health),
            attack: (x = 0, y = 1) => scene.debugAttack(x, y),
            defeatEnemies: () => scene.debugDefeatEnemies(),
        };
    };

    const SceneClass = createDungeonSceneClass({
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
        backgroundColor: '#080a13',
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
    hud.onAttack = () => scene?.attack();
    hud.onInteract = () => audio.unlock();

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
            if (debugEnabled && window.__dungeonDebug) {
                delete window.__dungeonDebug;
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





