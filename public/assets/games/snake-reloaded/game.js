const GRID_COLS = 20;
const GRID_ROWS = 16;
const BASE_STEP_MS = 135;
const MIN_STEP_MS = 74;
const SPEED_RAMP_PER_FOOD = 2.2;
const NORMAL_FOOD_POINTS = 10;
const BONUS_FOOD_POINTS = 35;
const BONUS_DURATION_MS = 7500;
const BONUS_SPAWN_EVERY = 5;

const DIRS = {
    up: { x: 0, y: -1 },
    down: { x: 0, y: 1 },
    left: { x: -1, y: 0 },
    right: { x: 1, y: 0 },
};

function isOpposite(a, b) {
    return a.x === -b.x && a.y === -b.y;
}

class SnakeAudioSynth {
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
            } catch (_e) {
                this.ctx = null;
                return;
            }
        }
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
    }

    tone(freq, durationSec, type = 'sine', volume = 0.08, delaySec = 0) {
        if (this.muted || !this.ctx || this.ctx.state !== 'running') {
            return;
        }
        try {
            const now = this.ctx.currentTime + delaySec;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, now);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(volume, now + 0.015);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + durationSec);
            osc.connect(gain);
            gain.connect(this.ctx.destination);
            osc.start(now);
            osc.stop(now + durationSec + 0.02);
        } catch (_e) {
            // Ignore audio scheduling errors safely.
        }
    }

    playStart() {
        this.unlock();
        this.tone(440, 0.09, 'triangle', 0.07, 0);
        this.tone(587.33, 0.12, 'triangle', 0.08, 0.07);
    }

    playEat(comboIndex = 0) {
        this.unlock();
        const pitch = Math.min(920, 520 + (comboIndex % 8) * 45);
        this.tone(pitch, 0.09, 'sine', 0.09, 0);
        this.tone(pitch * 1.25, 0.11, 'triangle', 0.06, 0.05);
    }

    playBonus() {
        this.unlock();
        this.tone(587.33, 0.09, 'triangle', 0.09, 0);
        this.tone(783.99, 0.09, 'triangle', 0.09, 0.07);
        this.tone(1046.5, 0.16, 'sine', 0.1, 0.14);
    }

    playTurn() {
        this.unlock();
        this.tone(240, 0.03, 'sine', 0.025, 0);
    }

    playPause() {
        this.tone(330, 0.08, 'sine', 0.05, 0);
    }

    playGameOver() {
        this.unlock();
        this.tone(360, 0.14, 'sawtooth', 0.06, 0);
        this.tone(260, 0.16, 'sawtooth', 0.06, 0.12);
        this.tone(175, 0.26, 'triangle', 0.08, 0.25);
    }

    destroy() {
        if (this.ctx && typeof this.ctx.close === 'function') {
            this.ctx.close().catch(() => {});
            this.ctx = null;
        }
    }
}

function createArenaDom(host) {
    host.innerHTML = '';

    const root = document.createElement('div');
    root.className = 'pg-snake';

    const meta = document.createElement('div');
    meta.className = 'pg-snake__meta';
    meta.innerHTML = `
        <div class="pg-snake__meta-group">
            <span class="pg-snake__stat">Length: <strong data-snake-length>3</strong></span>
            <span class="pg-snake__stat">Speed: <strong data-snake-speed>1.0x</strong></span>
        </div>
        <span class="pg-snake__bonus-pill" data-snake-bonus hidden>
            Bonus Star <span data-snake-bonus-sec>7s</span>
        </span>
    `;

    const canvasWrap = document.createElement('div');
    canvasWrap.className = 'pg-snake__canvas-wrap';

    const canvas = document.createElement('canvas');
    canvas.className = 'pg-snake__canvas';
    canvas.setAttribute('aria-label', 'Snake Reloaded game arena');
    canvasWrap.appendChild(canvas);

    const dpad = document.createElement('div');
    dpad.className = 'pg-snake__dpad';
    dpad.setAttribute('role', 'group');
    dpad.setAttribute('aria-label', 'Directional touch controls');
    dpad.innerHTML = `
        <button type="button" class="pg-snake__pad-btn pg-snake__pad-btn--up" data-dir="up" aria-label="Move Up">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
        </button>
        <button type="button" class="pg-snake__pad-btn pg-snake__pad-btn--left" data-dir="left" aria-label="Move Left">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <button type="button" class="pg-snake__pad-btn pg-snake__pad-btn--down" data-dir="down" aria-label="Move Down">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <button type="button" class="pg-snake__pad-btn pg-snake__pad-btn--right" data-dir="right" aria-label="Move Right">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
    `;

    root.append(meta, canvasWrap, dpad);
    host.appendChild(root);

    return {
        root,
        canvasWrap,
        canvas,
        dpad,
        lengthEl: meta.querySelector('[data-snake-length]'),
        speedEl: meta.querySelector('[data-snake-speed]'),
        bonusPill: meta.querySelector('[data-snake-bonus]'),
        bonusSecEl: meta.querySelector('[data-snake-bonus-sec]'),
    };
}

export function mountGame(host, bridge, context = {}) {
    const dom = createArenaDom(host);
    const ctx = dom.canvas.getContext('2d');
    const audio = new SnakeAudioSynth();
    const reducedMotion = Boolean(context.reducedMotion);

    audio.setMuted(Boolean(context.muted));

    let width = 640;
    let height = 512;
    let cellSize = 32;

    let running = false;
    let paused = false;
    let isGameOver = false;

    let snake = [];
    let prevSnake = [];
    let direction = DIRS.right;
    let inputQueue = [];
    let pendingGrow = 0;

    let food = null;
    let bonusFood = null;
    let bonusRemainingMs = 0;
    let foodsEaten = 0;
    let score = 0;

    let stepIntervalMs = BASE_STEP_MS;
    let stepAccumulatorMs = 0;
    let lastFrameTs = 0;
    let activePlayMs = 0;
    let rafId = null;

    let particles = [];
    let floatingTexts = [];
    let shakeTimeMs = 0;
    let flashAlpha = 0;
    let animClock = 0;
    let gameOverTimer = null;
    let bgGrad = null;
    let bgGradW = 0;
    let bgGradH = 0;

    let touchStartX = null;
    let touchStartY = null;

    function resetBoardState() {
        if (gameOverTimer !== null) {
            window.clearTimeout(gameOverTimer);
            gameOverTimer = null;
        }
        const startY = Math.floor(GRID_ROWS / 2);
        const startX = 6;

        snake = [
            { x: startX, y: startY },
            { x: startX - 1, y: startY },
            { x: startX - 2, y: startY },
        ];
        prevSnake = snake.map((s) => ({ ...s }));
        direction = DIRS.right;
        inputQueue = [];
        pendingGrow = 0;

        score = 0;
        foodsEaten = 0;
        stepIntervalMs = BASE_STEP_MS;
        stepAccumulatorMs = 0;
        activePlayMs = 0;

        bonusFood = null;
        bonusRemainingMs = 0;
        particles = [];
        floatingTexts = [];
        shakeTimeMs = 0;
        flashAlpha = 0;

        spawnNormalFood();
        syncMetaUI();
    }

    function isOccupied(x, y) {
        if (snake.some((seg) => seg.x === x && seg.y === y)) {
            return true;
        }
        if (food && food.x === x && food.y === y) {
            return true;
        }
        if (bonusFood && bonusFood.x === x && bonusFood.y === y) {
            return true;
        }
        return false;
    }

    function randomFreeCell() {
        const free = [];
        for (let y = 0; y < GRID_ROWS; y++) {
            for (let x = 0; x < GRID_COLS; x++) {
                if (!isOccupied(x, y)) {
                    free.push({ x, y });
                }
            }
        }
        if (free.length === 0) {
            return null;
        }
        return free[Math.floor(Math.random() * free.length)];
    }

    function spawnNormalFood() {
        food = randomFreeCell();
    }

    function spawnBonusFood() {
        const cell = randomFreeCell();
        if (!cell) {
            return;
        }
        bonusFood = cell;
        bonusRemainingMs = BONUS_DURATION_MS;
    }

    function syncMetaUI() {
        if (dom.lengthEl) {
            dom.lengthEl.textContent = String(snake.length);
        }
        if (dom.speedEl) {
            const mult = (BASE_STEP_MS / stepIntervalMs).toFixed(1);
            dom.speedEl.textContent = `${mult}x`;
        }
        if (dom.bonusPill && dom.bonusSecEl) {
            if (bonusFood && bonusRemainingMs > 0) {
                dom.bonusPill.hidden = false;
                dom.bonusSecEl.textContent = `${Math.ceil(bonusRemainingMs / 1000)}s`;
            } else {
                dom.bonusPill.hidden = true;
            }
        }
    }

    function emitParticles(cellX, cellY, color, count = 14) {
        if (reducedMotion) {
            return;
        }
        const cx = (cellX + 0.5) * cellSize;
        const cy = (cellY + 0.5) * cellSize;
        for (let i = 0; i < count; i++) {
            const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.4;
            const speed = 45 + Math.random() * 110;
            particles.push({
                x: cx,
                y: cy,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed,
                radius: 2 + Math.random() * 3,
                color,
                life: 0.45 + Math.random() * 0.2,
                maxLife: 0.65,
            });
        }
    }

    function emitFloatingText(cellX, cellY, text, color) {
        if (reducedMotion) {
            return;
        }
        floatingTexts.push({
            x: (cellX + 0.5) * cellSize,
            y: (cellY + 0.25) * cellSize,
            text,
            color,
            life: 0.75,
            maxLife: 0.75,
        });
    }

    function queueDirection(dirKey) {
        const nextDir = DIRS[dirKey];
        if (!nextDir || !running || paused || isGameOver) {
            return;
        }

        const lastPlanned = inputQueue.length > 0 ? inputQueue[inputQueue.length - 1] : direction;
        if ((nextDir.x === lastPlanned.x && nextDir.y === lastPlanned.y) || isOpposite(nextDir, lastPlanned)) {
            return;
        }

        if (inputQueue.length < 2) {
            inputQueue.push(nextDir);
            audio.playTurn();
        }
    }

    function stepSimulation() {
        prevSnake = snake.map((s) => ({ ...s }));

        if (inputQueue.length > 0) {
            direction = inputQueue.shift();
        }

        const head = snake[0];
        // Wrap-around arena: leaving one edge re-enters from the opposite
        // edge on the same grid cell. Collisions (self, food) are resolved
        // against the wrapped coordinates below.
        const nextX = (head.x + direction.x + GRID_COLS) % GRID_COLS;
        const nextY = (head.y + direction.y + GRID_ROWS) % GRID_ROWS;

        const willEatNormal = Boolean(food && food.x === nextX && food.y === nextY);
        const willEatBonus = Boolean(bonusFood && bonusFood.x === nextX && bonusFood.y === nextY);
        const willGrow = willEatNormal || willEatBonus || pendingGrow > 0;

        // Self collision (ignore tail cell if it vacates this tick)
        const checkLimit = willGrow ? snake.length : snake.length - 1;
        for (let i = 0; i < checkLimit; i++) {
            if (snake[i].x === nextX && snake[i].y === nextY) {
                triggerCrash();
                return;
            }
        }

        snake.unshift({ x: nextX, y: nextY });

        if (pendingGrow > 0) {
            pendingGrow -= 1;
        } else if (!willEatNormal && !willEatBonus) {
            snake.pop();
        }

        if (willEatNormal) {
            foodsEaten += 1;
            const speedBonus = Math.floor((BASE_STEP_MS - stepIntervalMs) / 15);
            const pts = NORMAL_FOOD_POINTS + speedBonus;
            score += pts;

            stepIntervalMs = Math.max(MIN_STEP_MS, BASE_STEP_MS - foodsEaten * SPEED_RAMP_PER_FOOD);
            audio.playEat(foodsEaten);
            emitParticles(nextX, nextY, '#FFB547', 12);
            emitFloatingText(nextX, nextY, `+${pts}`, '#FFB547');

            spawnNormalFood();
            if (foodsEaten % BONUS_SPAWN_EVERY === 0 && !bonusFood) {
                spawnBonusFood();
            }
            bridge.emit('scoreUpdated', { score });
        }

        if (willEatBonus) {
            score += BONUS_FOOD_POINTS;
            bonusFood = null;
            bonusRemainingMs = 0;
            audio.playBonus();
            emitParticles(nextX, nextY, '#E5486D', 20);
            emitFloatingText(nextX, nextY, `+${BONUS_FOOD_POINTS}`, '#38CFA3');
            bridge.emit('scoreUpdated', { score });
        }

        // Win condition: board completely filled
        if (!food && snake.length >= GRID_COLS * GRID_ROWS) {
            running = false;
            isGameOver = true;
            bridge.emit('gameplayEnded');
            bridge.emit('gameOver', {
                score,
                durationSeconds: Math.max(1, Math.round(activePlayMs / 1000)),
            });
            return;
        }

        syncMetaUI();
    }

    function triggerCrash() {
        running = false;
        isGameOver = true;
        bridge.emit('gameplayEnded');
        if (!reducedMotion) {
            shakeTimeMs = 260;
            flashAlpha = 0.35;
        }
        audio.playGameOver();
        const head = snake[0];
        if (head) {
            emitParticles(head.x, head.y, '#E5486D', 22);
        }

        const durationSeconds = Math.max(1, Math.round(activePlayMs / 1000));
        if (gameOverTimer !== null) {
            window.clearTimeout(gameOverTimer);
        }
        gameOverTimer = window.setTimeout(() => {
            gameOverTimer = null;
            bridge.emit('gameOver', { score, durationSeconds });
        }, reducedMotion ? 60 : 280);
    }

    function resizeCanvas() {
        const rect = dom.canvasWrap.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) {
            return;
        }

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = rect.width;
        height = rect.height;
        cellSize = Math.min(width / GRID_COLS, height / GRID_ROWS);

        dom.canvas.width = Math.round(width * dpr);
        dom.canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        render();
    }

    function drawRoundedRect(x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
    }

    function render() {
        if (!ctx) {
            return;
        }

        ctx.save();

        if (shakeTimeMs > 0 && !reducedMotion) {
            const intensity = (shakeTimeMs / 260) * 6;
            ctx.translate((Math.random() - 0.5) * intensity, (Math.random() - 0.5) * intensity);
        }

        // Arena backdrop (gradient cached per canvas size)
        if (!bgGrad || bgGradW !== width || bgGradH !== height) {
            bgGrad = ctx.createRadialGradient(width * 0.5, height * 0.4, 20, width * 0.5, height * 0.5, width * 0.75);
            bgGrad.addColorStop(0, '#1D2140');
            bgGrad.addColorStop(1, '#121528');
            bgGradW = width;
            bgGradH = height;
        }
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, width, height);

        // Subtle grid
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.045)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        for (let x = 1; x < GRID_COLS; x++) {
            const px = Math.round(x * cellSize) + 0.5;
            ctx.moveTo(px, 0);
            ctx.lineTo(px, height);
        }
        for (let y = 1; y < GRID_ROWS; y++) {
            const py = Math.round(y * cellSize) + 0.5;
            ctx.moveTo(0, py);
            ctx.lineTo(width, py);
        }
        ctx.stroke();

        // Normal food orb
        if (food) {
            const pulse = reducedMotion ? 1 : 1 + Math.sin(animClock * 0.007) * 0.1;
            const cx = (food.x + 0.5) * cellSize;
            const cy = (food.y + 0.5) * cellSize;
            const r = cellSize * 0.34 * pulse;

            if (!reducedMotion) {
                ctx.fillStyle = 'rgba(255, 181, 71, 0.22)';
                ctx.beginPath();
                ctx.arc(cx, cy, r * 1.55, 0, Math.PI * 2);
                ctx.fill();
            }

            const orbGrad = ctx.createRadialGradient(cx - r * 0.3, cy - r * 0.3, r * 0.1, cx, cy, r);
            orbGrad.addColorStop(0, '#FFE4A3');
            orbGrad.addColorStop(0.6, '#FFB547');
            orbGrad.addColorStop(1, '#E08312');
            ctx.fillStyle = orbGrad;
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.fill();
        }

        // Bonus Star Fruit with countdown ring
        if (bonusFood && bonusRemainingMs > 0) {
            const cx = (bonusFood.x + 0.5) * cellSize;
            const cy = (bonusFood.y + 0.5) * cellSize;
            const pulse = reducedMotion ? 1 : 1 + Math.sin(animClock * 0.012) * 0.12;
            const r = cellSize * 0.36 * pulse;
            const ratio = Math.max(0, bonusRemainingMs / BONUS_DURATION_MS);

            ctx.strokeStyle = 'rgba(229, 72, 109, 0.35)';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.arc(cx, cy, cellSize * 0.46, 0, Math.PI * 2);
            ctx.stroke();

            ctx.strokeStyle = '#38CFA3';
            ctx.beginPath();
            ctx.arc(cx, cy, cellSize * 0.46, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * ratio);
            ctx.stroke();

            ctx.fillStyle = '#E5486D';
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#FFFFFF';
            ctx.beginPath();
            ctx.arc(cx - r * 0.25, cy - r * 0.25, r * 0.25, 0, Math.PI * 2);
            ctx.fill();
        }

        // Snake segments (tail -> head) with smooth sub-step interpolation
        const interp = (running && !paused && !isGameOver && !reducedMotion)
            ? Math.min(1, stepAccumulatorMs / stepIntervalMs)
            : 1;

        for (let i = snake.length - 1; i >= 0; i--) {
            const curr = snake[i];
            const prev = prevSnake[i] || curr;
            // A segment that wrapped across the arena edge jumps by almost the
            // full board width/height; interpolating that delta would draw a
            // streak across the arena, so snap it to its wrapped cell instead.
            const wrapped = Math.abs(curr.x - prev.x) > 1 || Math.abs(curr.y - prev.y) > 1;
            const fromX = wrapped ? curr.x : prev.x;
            const fromY = wrapped ? curr.y : prev.y;
            const drawX = fromX + (curr.x - fromX) * interp;
            const drawY = fromY + (curr.y - fromY) * interp;

            const pad = i === 0 ? cellSize * 0.06 : cellSize * 0.11;
            const x = drawX * cellSize + pad;
            const y = drawY * cellSize + pad;
            const size = cellSize - pad * 2;
            const t = snake.length > 1 ? i / (snake.length - 1) : 0;

            if (i === 0) {
                ctx.fillStyle = '#4AE3B5';
            } else {
                // Smooth mint -> purple tail gradient
                const r = Math.round(56 + (118 - 56) * t);
                const g = Math.round(207 + (87 - 207) * t);
                const b = Math.round(163 + (232 - 163) * t);
                ctx.fillStyle = `rgb(${r}, ${g}, ${b})`;
            }

            drawRoundedRect(x, y, size, size, i === 0 ? size * 0.34 : size * 0.28);
            ctx.fill();

            // Subtle highlight on head + directional eyes
            if (i === 0) {
                const eyeR = Math.max(2, cellSize * 0.085);
                const cx = x + size / 2;
                const cy = y + size / 2;
                const forward = size * 0.18;
                const side = size * 0.22;

                const ex1 = cx + direction.x * forward - direction.y * side;
                const ey1 = cy + direction.y * forward + direction.x * side;
                const ex2 = cx + direction.x * forward + direction.y * side;
                const ey2 = cy + direction.y * forward - direction.x * side;

                ctx.fillStyle = '#121528';
                ctx.beginPath();
                ctx.arc(ex1, ey1, eyeR, 0, Math.PI * 2);
                ctx.arc(ex2, ey2, eyeR, 0, Math.PI * 2);
                ctx.fill();

                ctx.fillStyle = '#FFFFFF';
                ctx.beginPath();
                ctx.arc(ex1 - eyeR * 0.25, ey1 - eyeR * 0.25, eyeR * 0.36, 0, Math.PI * 2);
                ctx.arc(ex2 - eyeR * 0.25, ey2 - eyeR * 0.25, eyeR * 0.36, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        // Particles
        for (const p of particles) {
            const alpha = Math.max(0, p.life / p.maxLife);
            ctx.globalAlpha = alpha;
            ctx.fillStyle = p.color;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.globalAlpha = 1;

        // Floating score popups
        ctx.font = `700 ${Math.max(12, Math.round(cellSize * 0.45))}px Inter, sans-serif`;
        ctx.textAlign = 'center';
        for (const ft of floatingTexts) {
            const alpha = Math.max(0, ft.life / ft.maxLife);
            ctx.globalAlpha = alpha;
            ctx.fillStyle = ft.color;
            ctx.fillText(ft.text, ft.x, ft.y);
        }
        ctx.globalAlpha = 1;

        // Crash flash
        if (flashAlpha > 0) {
            ctx.fillStyle = `rgba(229, 72, 109, ${flashAlpha})`;
            ctx.fillRect(0, 0, width, height);
        }

        ctx.restore();
    }

    function frameLoop(nowTs) {
        if (!lastFrameTs) {
            lastFrameTs = nowTs;
        }
        const rawDt = nowTs - lastFrameTs;
        lastFrameTs = nowTs;
        const dtMs = Math.min(50, Math.max(0, rawDt));
        animClock += dtMs;

        if (running && !paused && !isGameOver) {
            activePlayMs += dtMs;
            stepAccumulatorMs += dtMs;

            while (stepAccumulatorMs >= stepIntervalMs && running && !isGameOver) {
                stepAccumulatorMs -= stepIntervalMs;
                stepSimulation();
            }

            if (bonusFood && bonusRemainingMs > 0) {
                bonusRemainingMs -= dtMs;
                if (bonusRemainingMs <= 0) {
                    bonusFood = null;
                    bonusRemainingMs = 0;
                    syncMetaUI();
                } else if (dom.bonusSecEl) {
                    dom.bonusSecEl.textContent = `${Math.ceil(bonusRemainingMs / 1000)}s`;
                }
            }
        }

        // Update particles & floating texts even right after crash
        if (particles.length > 0) {
            const dtSec = dtMs / 1000;
            particles = particles.filter((p) => {
                p.x += p.vx * dtSec;
                p.y += p.vy * dtSec;
                p.vx *= 0.94;
                p.vy *= 0.94;
                p.life -= dtSec;
                return p.life > 0;
            });
        }

        if (floatingTexts.length > 0) {
            const dtSec = dtMs / 1000;
            floatingTexts = floatingTexts.filter((ft) => {
                ft.y -= 34 * dtSec;
                ft.life -= dtSec;
                return ft.life > 0;
            });
        }

        if (shakeTimeMs > 0) {
            shakeTimeMs = Math.max(0, shakeTimeMs - dtMs);
        }
        if (flashAlpha > 0) {
            flashAlpha = Math.max(0, flashAlpha - dtMs * 0.0016);
        }

        render();
        rafId = window.requestAnimationFrame(frameLoop);
    }

    // Input handlers
    const keyMap = {
        ArrowUp: 'up',
        w: 'up',
        W: 'up',
        ArrowDown: 'down',
        s: 'down',
        S: 'down',
        ArrowLeft: 'left',
        a: 'left',
        A: 'left',
        ArrowRight: 'right',
        d: 'right',
        D: 'right',
    };

    const onKeyDown = (event) => {
        const target = event.target;
        if (target instanceof HTMLElement && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA')) {
            return;
        }
        const mapped = keyMap[event.key];
        if (mapped) {
            queueDirection(mapped);
        }
    };

    const onTouchStart = (event) => {
        if (!event.touches || event.touches.length === 0) {
            return;
        }
        touchStartX = event.touches[0].clientX;
        touchStartY = event.touches[0].clientY;
    };

    const onTouchMove = (event) => {
        if (touchStartX === null || touchStartY === null || !event.touches || event.touches.length === 0) {
            return;
        }
        const dx = event.touches[0].clientX - touchStartX;
        const dy = event.touches[0].clientY - touchStartY;
        const threshold = 22;

        if (Math.abs(dx) < threshold && Math.abs(dy) < threshold) {
            return;
        }

        if (Math.abs(dx) > Math.abs(dy)) {
            queueDirection(dx > 0 ? 'right' : 'left');
        } else {
            queueDirection(dy > 0 ? 'down' : 'up');
        }
        touchStartX = event.touches[0].clientX;
        touchStartY = event.touches[0].clientY;
    };

    const onTouchEnd = () => {
        touchStartX = null;
        touchStartY = null;
    };

    const dpadButtons = Array.from(dom.dpad.querySelectorAll('[data-dir]'));
    const dpadCleanups = dpadButtons.map((btn) => {
        const dir = btn.dataset.dir;
        const press = (event) => {
            event.preventDefault();
            btn.classList.add('is-pressed');
            queueDirection(dir);
        };
        const release = () => btn.classList.remove('is-pressed');
        btn.addEventListener('pointerdown', press);
        btn.addEventListener('pointerup', release);
        btn.addEventListener('pointercancel', release);
        btn.addEventListener('pointerleave', release);
        return () => {
            btn.removeEventListener('pointerdown', press);
            btn.removeEventListener('pointerup', release);
            btn.removeEventListener('pointercancel', release);
            btn.removeEventListener('pointerleave', release);
        };
    });

    window.addEventListener('keydown', onKeyDown);
    dom.canvasWrap.addEventListener('touchstart', onTouchStart, { passive: true });
    dom.canvasWrap.addEventListener('touchmove', onTouchMove, { passive: true });
    dom.canvasWrap.addEventListener('touchend', onTouchEnd, { passive: true });

    let resizeObserver = null;
    if (typeof window.ResizeObserver === 'function') {
        resizeObserver = new ResizeObserver(() => resizeCanvas());
        resizeObserver.observe(dom.canvasWrap);
    } else {
        window.addEventListener('resize', resizeCanvas, { passive: true });
    }

    resetBoardState();
    resizeCanvas();
    rafId = window.requestAnimationFrame(frameLoop);
    bridge.emit('gameReady', { engine: 'canvas' });

    return {
        start() {
            resetBoardState();
            running = true;
            paused = false;
            isGameOver = false;
            lastFrameTs = 0;
            audio.playStart();
        },
        pause() {
            if (running && !paused && !isGameOver) {
                paused = true;
                audio.playPause();
            }
        },
        resume() {
            if (running && paused && !isGameOver) {
                paused = false;
                lastFrameTs = 0;
            }
        },
        restart() {
            resetBoardState();
            running = true;
            paused = false;
            isGameOver = false;
            lastFrameTs = 0;
            audio.playStart();
        },
        setMuted(muted) {
            audio.setMuted(muted);
        },
        destroy() {
            if (gameOverTimer !== null) {
                window.clearTimeout(gameOverTimer);
                gameOverTimer = null;
            }
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            window.removeEventListener('keydown', onKeyDown);
            dom.canvasWrap.removeEventListener('touchstart', onTouchStart);
            dom.canvasWrap.removeEventListener('touchmove', onTouchMove);
            dom.canvasWrap.removeEventListener('touchend', onTouchEnd);
            dpadCleanups.forEach((fn) => fn());
            if (resizeObserver) {
                resizeObserver.disconnect();
            } else {
                window.removeEventListener('resize', resizeCanvas);
            }
            audio.destroy();
        },
    };
}
