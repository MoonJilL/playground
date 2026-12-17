import {
    GEM_GRID_SIZE,
    GEM_LEVEL_COUNT,
    GEM_MAX_LEVEL_SECONDS,
    GEM_TYPES,
    getGemLevel,
} from './gem-levels.js';
import {
    SPECIAL_LINE_H,
    SPECIAL_LINE_V,
    SPECIAL_NONE,
    SPECIAL_PRISM,
    applyGravityAndRefill,
    areAdjacent,
    cloneGrid,
    createBoard,
    createGemCell,
    findMatches,
    findValidMoves,
    inBounds,
    keyOf,
    resolveClearsAndSpawns,
    shuffleBoard,
    wouldSwapMatch,
    calculateStepScore,
} from './gem-board.js';
import { GemAudio } from './gem-audio.js';
import { GemEffects, buildGemSvg } from './gem-effects.js';

function isLocalDebugEnabled() {
    const host = window.location.hostname;
    const isLocal = host === 'localhost' || host === '127.0.0.1';
    if (!isLocal) {
        return false;
    }
    return new URLSearchParams(window.location.search).get('gem_debug') === '1';
}

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
}

function formatNum(value) {
    return Math.max(0, Math.floor(Number(value) || 0)).toLocaleString('en-US');
}

export function mountGame(host, bridge, context = {}) {
    const reducedMotion = Boolean(context.reducedMotion);
    const audio = new GemAudio();
    audio.setMuted(Boolean(context.muted));

    host.innerHTML = '';

    // Build modular DOM shell inside #game-stage
    const root = document.createElement('div');
    root.className = 'pg-gem';
    root.dataset.gemRoot = '1';
    root.dataset.engine = 'dom';
    if (reducedMotion) {
        root.classList.add('is-reduced-motion');
    }

    root.innerHTML = `
        <div class="pg-gem__frame" data-gem-frame>
            <div class="pg-gem__topbar">
                <div class="pg-gem__level-pill">
                    <span class="pg-gem__level-tag" data-gem-level-num>Level 1 / ${GEM_LEVEL_COUNT}</span>
                    <strong class="pg-gem__level-name" data-gem-level-name>Crystal Meadow</strong>
                </div>

                <div class="pg-gem__counters">
                    <div class="pg-gem__stat pg-gem__stat--time" data-gem-time-box>
                        <span class="pg-gem__stat-label">Time</span>
                        <strong class="pg-gem__stat-val" data-gem-time>1:30</strong>
                    </div>
                    <div class="pg-gem__stat pg-gem__stat--moves" data-gem-moves-box>
                        <span class="pg-gem__stat-label">Moves</span>
                        <strong class="pg-gem__stat-val" data-gem-moves>45</strong>
                    </div>
                    <div class="pg-gem__stat pg-gem__stat--target">
                        <span class="pg-gem__stat-label">Level Goal</span>
                        <strong class="pg-gem__stat-val" data-gem-goal>0 / 700</strong>
                    </div>
                </div>
            </div>

            <div class="pg-gem__progress-row">
                <div class="pg-gem__progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-gem-progress-bar>
                    <div class="pg-gem__progress-fill" data-gem-progress-fill></div>
                </div>
                <span class="pg-gem__combo-badge" data-gem-combo hidden>Combo &times;1</span>
            </div>

            <div class="pg-gem__board-shell">
                <div class="pg-gem__board" data-gem-board tabindex="0" role="grid" aria-label="8 by 8 Gem Match board">
                    <div class="pg-gem__slots" data-gem-slots aria-hidden="true"></div>
                    <div class="pg-gem__pieces" data-gem-pieces></div>
                    <div class="pg-gem__fx" data-gem-fx aria-hidden="true"></div>
                    <div class="pg-gem__cursor" data-gem-cursor hidden aria-hidden="true"></div>
                </div>

                <div class="pg-gem__banner" data-gem-banner hidden role="status" aria-live="polite">
                    <span class="pg-gem__banner-text" data-gem-banner-text></span>
                </div>

                <!-- Level Complete Overlay -->
                <div class="pg-gem__modal-backdrop" data-gem-level-modal hidden>
                    <div class="pg-gem__modal" role="dialog" aria-modal="true" aria-labelledby="pg-gem-level-title">
                        <span class="badge badge--accent">Level Cleared</span>
                        <h3 id="pg-gem-level-title" class="pg-gem__modal-title" data-gem-modal-title>Crystal Meadow Complete!</h3>
                        <p class="pg-gem__modal-sub" data-gem-modal-sub>Target reached with moves to spare.</p>
                        <div class="pg-gem__modal-stats">
                            <div class="pg-gem__modal-stat">
                                <span>Level Score</span>
                                <strong data-gem-modal-lscore>0</strong>
                            </div>
                            <div class="pg-gem__modal-stat">
                                <span>Bonus</span>
                                <strong data-gem-modal-mbonus>+0</strong>
                            </div>
                            <div class="pg-gem__modal-stat">
                                <span>Total Score</span>
                                <strong data-gem-modal-tscore>0</strong>
                            </div>
                        </div>
                        <button type="button" class="btn btn--primary btn--lg pg-gem__modal-btn" data-gem-next-level>
                            Next Level &rarr;
                        </button>
                    </div>
                </div>

                <!-- Victory Overlay (all levels cleared before score save) -->
                <div class="pg-gem__modal-backdrop" data-gem-victory-modal hidden>
                    <div class="pg-gem__modal pg-gem__modal--victory" role="dialog" aria-modal="true" aria-labelledby="pg-gem-victory-title">
                        <span class="badge badge--secondary">All ${GEM_LEVEL_COUNT} Levels Cleared</span>
                        <h3 id="pg-gem-victory-title" class="pg-gem__modal-title">Crown Sanctuary Mastered!</h3>
                        <p class="pg-gem__modal-sub">Every puzzle goal cleared. Submitting your final score...</p>
                        <div class="pg-gem__modal-stats">
                            <div class="pg-gem__modal-stat">
                                <span>Bonus</span>
                                <strong data-gem-victory-bonus>+0</strong>
                            </div>
                            <div class="pg-gem__modal-stat">
                                <span>Final Total</span>
                                <strong data-gem-victory-total>0</strong>
                            </div>
                        </div>
                        <button type="button" class="btn btn--primary btn--lg pg-gem__modal-btn" data-gem-finish>
                            Save Score &amp; Finish
                        </button>
                    </div>
                </div>

                <!-- Restart Confirmation Overlay -->
                <div class="pg-gem__modal-backdrop" data-gem-confirm-modal hidden>
                    <div class="pg-gem__modal pg-gem__modal--compact" role="dialog" aria-modal="true" aria-labelledby="pg-gem-confirm-title">
                        <span class="badge badge--secondary">Confirm Restart</span>
                        <h3 id="pg-gem-confirm-title" class="pg-gem__modal-title">Restart from Level 1?</h3>
                        <p class="pg-gem__modal-sub">Your current progress and moves in this run will be reset.</p>
                        <div class="pg-gem__confirm-actions">
                            <button type="button" class="btn btn--secondary" data-gem-confirm-cancel>Keep Playing</button>
                            <button type="button" class="btn btn--primary" data-gem-confirm-yes>Restart Run</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pg-gem__footerbar">
                <span class="pg-gem__hint-copy" data-gem-status-copy>
                    Swap adjacent gems to match 3+. Match 4 for Line Strikers, 5 for Prism Nova.
                </span>
                <div class="pg-gem__footer-actions">
                    <button type="button" class="btn btn--secondary btn--sm pg-gem__tool-btn" data-gem-hint>
                        Hint
                    </button>
                    <button type="button" class="btn btn--ghost btn--sm pg-gem__tool-btn" data-gem-restart-ask>
                        Restart Run
                    </button>
                </div>
            </div>
        </div>
    `;

    host.append(root);

    const el = {
        frame: root.querySelector('[data-gem-frame]'),
        levelNum: root.querySelector('[data-gem-level-num]'),
        levelName: root.querySelector('[data-gem-level-name]'),
        timeBox: root.querySelector('[data-gem-time-box]'),
        time: root.querySelector('[data-gem-time]'),
        movesBox: root.querySelector('[data-gem-moves-box]'),
        moves: root.querySelector('[data-gem-moves]'),
        goal: root.querySelector('[data-gem-goal]'),
        progressBar: root.querySelector('[data-gem-progress-bar]'),
        progressFill: root.querySelector('[data-gem-progress-fill]'),
        comboBadge: root.querySelector('[data-gem-combo]'),
        board: root.querySelector('[data-gem-board]'),
        slots: root.querySelector('[data-gem-slots]'),
        pieces: root.querySelector('[data-gem-pieces]'),
        fx: root.querySelector('[data-gem-fx]'),
        cursor: root.querySelector('[data-gem-cursor]'),
        banner: root.querySelector('[data-gem-banner]'),
        bannerText: root.querySelector('[data-gem-banner-text]'),
        levelModal: root.querySelector('[data-gem-level-modal]'),
        modalTitle: root.querySelector('[data-gem-modal-title]'),
        modalSub: root.querySelector('[data-gem-modal-sub]'),
        modalLScore: root.querySelector('[data-gem-modal-lscore]'),
        modalMBonus: root.querySelector('[data-gem-modal-mbonus]'),
        modalTScore: root.querySelector('[data-gem-modal-tscore]'),
        nextLevelBtn: root.querySelector('[data-gem-next-level]'),
        victoryModal: root.querySelector('[data-gem-victory-modal]'),
        victoryBonus: root.querySelector('[data-gem-victory-bonus]'),
        victoryTotal: root.querySelector('[data-gem-victory-total]'),
        finishBtn: root.querySelector('[data-gem-finish]'),
        confirmModal: root.querySelector('[data-gem-confirm-modal]'),
        confirmCancelBtn: root.querySelector('[data-gem-confirm-cancel]'),
        confirmYesBtn: root.querySelector('[data-gem-confirm-yes]'),
        statusCopy: root.querySelector('[data-gem-status-copy]'),
        hintBtn: root.querySelector('[data-gem-hint]'),
        restartAskBtn: root.querySelector('[data-gem-restart-ask]'),
    };

    // Build the static background slots for the active level's board size
    function buildSlots(rows, cols) {
        el.slots.innerHTML = '';
        for (let r = 0; r < rows; r += 1) {
            for (let c = 0; c < cols; c += 1) {
                const slot = document.createElement('div');
                slot.className = 'pg-gem__slot';
                if ((r + c) % 2 === 1) {
                    slot.classList.add('is-alt');
                }
                slot.dataset.r = String(r);
                slot.dataset.c = String(c);
                el.slots.append(slot);
            }
        }
    }

    function boardRows() {
        return state.grid.length;
    }

    function boardCols() {
        return state.grid[0]?.length ?? GEM_GRID_SIZE;
    }

    const effects = new GemEffects(el.fx, el.board, reducedMotion);

    // Core mutable state
    const state = {
        mode: 'idle', // idle | playing | resolving | paused | levelComplete | victory | gameover
        modeBeforePause: 'playing',
        runId: 0,
        levelIndex: 1,
        level: getGemLevel(1),
        totalScore: 0,
        levelScore: 0,
        bonusScore: 0,
        movesLeft: 45,
        timeLeftMs: 90000,
        timerRafId: null,
        timerLastTs: 0,
        timeUpHandled: false,
        targetReached: false,
        combo: 0,
        maxCascadeInRun: 1,
        grid: createBoard(getGemLevel(1).rows, getGemLevel(1).gemCount, Math.random, getGemLevel(1).cols),
        pieceEls: new Map(), // uid -> HTMLElement
        selected: null, // { r, c } | null
        cursor: { r: 2, c: 3 },
        cursorVisible: false,
        hintCells: [],
        hintTimer: null,
        bannerTimer: null,
        victoryAutoTimer: null,
        gameOverEmitted: false,
        victoryAchieved: false,
        destroyed: false,
        drag: null,
        pendingVictoryData: null,
    };

    const timing = {
        swap: reducedMotion ? 85 : 185,
        pop: reducedMotion ? 90 : 210,
        drop: reducedMotion ? 95 : 230,
        shuffle: reducedMotion ? 110 : 280,
    };

    function isRunActive(runId) {
        return !state.destroyed && state.runId === runId;
    }

    /**
     * Pause-aware delay so cascades pause cleanly mid-resolution if P/Esc/tab blur occurs.
     */
    function waitGameMs(ms, runId) {
        return new Promise((resolve) => {
            let remaining = Math.max(0, ms);
            let last = performance.now();

            const step = (now) => {
                if (!isRunActive(runId)) {
                    resolve(false);
                    return;
                }
                const dt = Math.min(60, Math.max(0, now - last));
                last = now;
                if (state.mode !== 'paused') {
                    remaining -= dt;
                }
                if (remaining <= 0) {
                    resolve(true);
                    return;
                }
                window.requestAnimationFrame(step);
            };
            window.requestAnimationFrame(step);
        });
    }

    function clearTimers() {
        if (state.hintTimer !== null) {
            window.clearTimeout(state.hintTimer);
            state.hintTimer = null;
        }
        if (state.bannerTimer !== null) {
            window.clearTimeout(state.bannerTimer);
            state.bannerTimer = null;
        }
        if (state.victoryAutoTimer !== null) {
            window.clearTimeout(state.victoryAutoTimer);
            state.victoryAutoTimer = null;
        }
        stopLevelClock();
    }

    // ------------------------------------------------------------------
    // Level clock: a single rAF-driven countdown. It only accumulates while
    // the game is actively being played (playing/resolving), freezes on
    // pause, and is cancelled on level end/restart/destroy. runId guards
    // against overlapping clocks after restart or rapid level changes.
    // ------------------------------------------------------------------
    function stopLevelClock() {
        if (state.timerRafId !== null) {
            window.cancelAnimationFrame(state.timerRafId);
            state.timerRafId = null;
        }
        state.timerLastTs = 0;
    }

    function levelClockStep(ts) {
        state.timerRafId = null;
        if (state.destroyed) {
            return;
        }
        if (state.mode !== 'playing' && state.mode !== 'resolving') {
            // Paused, level-complete, victory, game-over: clock is frozen.
            return;
        }
        const dt = Math.min(250, Math.max(0, ts - (state.timerLastTs || ts)));
        state.timerLastTs = ts;
        state.timeLeftMs = Math.max(0, state.timeLeftMs - dt);
        syncHud();

        if (state.timeLeftMs <= 0) {
            stopLevelClock();
            // If the cascade is still resolving, the resolution loop will
            // detect the expired clock and finish the level cleanly instead.
            if (state.mode === 'playing' && !state.timeUpHandled) {
                state.timeUpHandled = true;
                handleTimeUp(state.runId);
            }
            return;
        }
        state.timerRafId = window.requestAnimationFrame(levelClockStep);
    }

    function startLevelClock(runId) {
        stopLevelClock();
        if (!isRunActive(runId)) {
            return;
        }
        state.timerLastTs = 0;
        state.timerRafId = window.requestAnimationFrame(levelClockStep);
    }

    function formatClock(ms) {
        const totalSeconds = Math.max(0, Math.ceil(ms / 1000));
        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        return `${minutes}:${String(seconds).padStart(2, '0')}`;
    }

    function showBanner(text, tone = 'info', durationMs = 1500) {
        if (!el.banner || !el.bannerText) {
            return;
        }
        if (state.bannerTimer !== null) {
            window.clearTimeout(state.bannerTimer);
            state.bannerTimer = null;
        }
        el.bannerText.textContent = text;
        el.banner.dataset.tone = tone;
        el.banner.hidden = false;
        if (durationMs > 0) {
            state.bannerTimer = window.setTimeout(() => {
                el.banner.hidden = true;
            }, durationMs);
        }
    }

    function hideModals() {
        el.levelModal.hidden = true;
        el.victoryModal.hidden = true;
        el.confirmModal.hidden = true;
    }

    function clearHint() {
        if (state.hintTimer !== null) {
            window.clearTimeout(state.hintTimer);
            state.hintTimer = null;
        }
        state.hintCells = [];
        state.pieceEls.forEach((node) => node.classList.remove('is-hint'));
    }

    function scheduleAutoHint() {
        clearHint();
        if (state.mode !== 'playing') {
            return;
        }
        const currentRun = state.runId;
        state.hintTimer = window.setTimeout(() => {
            if (!isRunActive(currentRun) || state.mode !== 'playing') {
                return;
            }
            revealHint();
        }, 7000);
    }

    function revealHint() {
        if (state.mode !== 'playing') {
            return false;
        }
        const moves = findValidMoves(state.grid);
        if (moves.length === 0) {
            return false;
        }
        clearHint();
        const pick = moves[0];
        state.hintCells = [
            { r: pick.r1, c: pick.c1 },
            { r: pick.r2, c: pick.c2 },
        ];
        [state.grid[pick.r1][pick.c1], state.grid[pick.r2][pick.c2]].forEach((cell) => {
            if (cell && state.pieceEls.has(cell.uid)) {
                state.pieceEls.get(cell.uid).classList.add('is-hint');
            }
        });
        return true;
    }

    // Cache the last rendered HUD values so the rAF-driven clock only writes
    // DOM/style when a displayed value actually changes (clock ~1×/s instead
    // of ~60×/s). Persisting across restarts is safe: DOM already holds the
    // cached value whenever the cache matches.
    const hudCache = {
        levelLabel: null,
        levelName: null,
        accent: null,
        clock: null,
        timeLow: null,
        timeZero: null,
        moves: null,
        movesLow: null,
        movesZero: null,
        goal: null,
        pct: null,
        combo: 0,
        hintDisabled: null,
        restartDisabled: null,
    };

    function syncHud() {
        const lvl = state.level;

        const levelLabel = `Level ${lvl.level} / ${GEM_LEVEL_COUNT}`;
        if (levelLabel !== hudCache.levelLabel) {
            hudCache.levelLabel = levelLabel;
            el.levelNum.textContent = levelLabel;
        }
        if (lvl.name !== hudCache.levelName) {
            hudCache.levelName = lvl.name;
            el.levelName.textContent = lvl.name;
        }
        if (lvl.accent !== hudCache.accent) {
            hudCache.accent = lvl.accent;
            root.style.setProperty('--gem-accent', lvl.accent);
        }

        const clock = formatClock(state.timeLeftMs);
        if (clock !== hudCache.clock) {
            hudCache.clock = clock;
            el.time.textContent = clock;
        }
        const timeLow = state.timeLeftMs <= 10000 && state.timeLeftMs > 0;
        if (timeLow !== hudCache.timeLow) {
            hudCache.timeLow = timeLow;
            el.timeBox.classList.toggle('is-low', timeLow);
        }
        const timeZero = state.timeLeftMs <= 0;
        if (timeZero !== hudCache.timeZero) {
            hudCache.timeZero = timeZero;
            el.timeBox.classList.toggle('is-zero', timeZero);
        }

        const moves = String(state.movesLeft);
        if (moves !== hudCache.moves) {
            hudCache.moves = moves;
            el.moves.textContent = moves;
        }
        const movesLow = state.movesLeft <= 5 && state.movesLeft > 0;
        if (movesLow !== hudCache.movesLow) {
            hudCache.movesLow = movesLow;
            el.movesBox.classList.toggle('is-low', movesLow);
        }
        const movesZero = state.movesLeft <= 0;
        if (movesZero !== hudCache.movesZero) {
            hudCache.movesZero = movesZero;
            el.movesBox.classList.toggle('is-zero', movesZero);
        }

        const goal = `${formatNum(state.levelScore)} / ${formatNum(lvl.targetScore)}`;
        if (goal !== hudCache.goal) {
            hudCache.goal = goal;
            el.goal.textContent = goal;
        }

        const pct = clamp(Math.round((state.levelScore / Math.max(1, lvl.targetScore)) * 100), 0, 100);
        if (pct !== hudCache.pct) {
            hudCache.pct = pct;
            el.progressFill.style.width = `${pct}%`;
            el.progressFill.classList.toggle('is-complete', pct >= 100);
            el.progressBar.setAttribute('aria-valuenow', String(pct));
        }

        const combo = state.combo > 1 ? state.combo : 0;
        if (combo !== hudCache.combo) {
            hudCache.combo = combo;
            if (combo > 1) {
                el.comboBadge.hidden = false;
                el.comboBadge.textContent = `Cascade ×${combo}`;
            } else {
                el.comboBadge.hidden = true;
            }
        }

        const hintDisabled = state.mode !== 'playing';
        if (hintDisabled !== hudCache.hintDisabled) {
            hudCache.hintDisabled = hintDisabled;
            el.hintBtn.disabled = hintDisabled;
        }

        const toolsDisabled = state.mode !== 'playing' && state.mode !== 'resolving';
        const restartDisabled = toolsDisabled && state.mode !== 'levelComplete';
        if (restartDisabled !== hudCache.restartDisabled) {
            hudCache.restartDisabled = restartDisabled;
            el.restartAskBtn.disabled = restartDisabled;
        }
    }

    function updateCursorVisual() {
        if (!state.cursorVisible || state.mode !== 'playing') {
            el.cursor.hidden = true;
            return;
        }
        el.cursor.hidden = false;
        el.cursor.style.setProperty('--col', String(state.cursor.c));
        el.cursor.style.setProperty('--row', String(state.cursor.r));
    }

    function updateSelectionVisuals() {
        for (let r = 0; r < boardRows(); r += 1) {
            for (let c = 0; c < boardCols(); c += 1) {
                const cell = state.grid[r][c];
                if (!cell) {
                    continue;
                }
                const node = state.pieceEls.get(cell.uid);
                if (!node) {
                    continue;
                }
                const isSelected = Boolean(state.selected && state.selected.r === r && state.selected.c === c);
                node.classList.toggle('is-selected', isSelected);
                node.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            }
        }
        updateCursorVisual();
    }

    function createGemElement(cell, r, c) {
        const def = GEM_TYPES[cell.type % GEM_TYPES.length] || GEM_TYPES[0];
        const node = document.createElement('div');
        node.className = `pg-gem__cell pg-gem__cell--${def.id}`;
        if (cell.special !== SPECIAL_NONE) {
            node.classList.add(`is-special-${cell.special}`);
        }
        node.dataset.uid = String(cell.uid);
        node.dataset.r = String(r);
        node.dataset.c = String(c);
        node.dataset.type = String(cell.type);
        node.dataset.special = cell.special;
        node.setAttribute('role', 'gridcell');
        node.setAttribute('aria-label', `${def.name}${cell.special !== SPECIAL_NONE ? ' special' : ''} gem at row ${r + 1}, column ${c + 1}`);
        node.style.setProperty('--gem-glow', def.glow);

        const inner = document.createElement('div');
        inner.className = 'pg-gem__inner';
        inner.append(buildGemSvg(cell.type, cell.special, cell.uid));
        node.append(inner);

        if (cell.spawnOffset > 0 && !reducedMotion) {
            const startRow = r - cell.spawnOffset - 0.5;
            node.style.setProperty('--col', String(c));
            node.style.setProperty('--row', String(startRow));
            node.classList.add('is-spawning');
            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => {
                    node.classList.remove('is-spawning');
                    node.style.setProperty('--row', String(r));
                });
            });
        } else {
            node.style.setProperty('--col', String(c));
            node.style.setProperty('--row', String(r));
        }

        return node;
    }

    function renderGridFull() {
        el.pieces.innerHTML = '';
        state.pieceEls.clear();

        for (let r = 0; r < boardRows(); r += 1) {
            for (let c = 0; c < boardCols(); c += 1) {
                const cell = state.grid[r][c];
                if (!cell) {
                    continue;
                }
                const node = createGemElement(cell, r, c);
                state.pieceEls.set(cell.uid, node);
                el.pieces.append(node);
            }
        }
        updateSelectionVisuals();
    }

    function syncGridPositions() {
        const activeUids = new Set();

        for (let r = 0; r < boardRows(); r += 1) {
            for (let c = 0; c < boardCols(); c += 1) {
                const cell = state.grid[r][c];
                if (!cell) {
                    continue;
                }
                activeUids.add(cell.uid);
                let node = state.pieceEls.get(cell.uid);
                if (!node) {
                    node = createGemElement(cell, r, c);
                    state.pieceEls.set(cell.uid, node);
                    el.pieces.append(node);
                } else {
                    node.dataset.r = String(r);
                    node.dataset.c = String(c);
                    node.style.setProperty('--col', String(c));
                    node.style.setProperty('--row', String(r));
                    const def = GEM_TYPES[cell.type % GEM_TYPES.length] || GEM_TYPES[0];
                    node.setAttribute('aria-label', `${def.name}${cell.special !== SPECIAL_NONE ? ' special' : ''} gem at row ${r + 1}, column ${c + 1}`);
                }
            }
        }

        for (const [uid, node] of state.pieceEls.entries()) {
            if (!activeUids.has(uid)) {
                node.remove();
                state.pieceEls.delete(uid);
            }
        }

        updateSelectionVisuals();
    }

    function loadLevel(levelNumber, { resetTotal = false } = {}) {
        clearTimers();
        hideModals();
        effects.clear();

        state.levelIndex = levelNumber;
        state.level = getGemLevel(levelNumber);
        if (resetTotal) {
            state.totalScore = 0;
            state.maxCascadeInRun = 1;
            state.gameOverEmitted = false;
            state.victoryAchieved = false;
            state.pendingVictoryData = null;
        }
        state.levelScore = 0;
        state.bonusScore = 0;
        state.movesLeft = state.level.moves;
        state.timeLeftMs = Math.min(
            GEM_MAX_LEVEL_SECONDS,
            Math.max(1, Math.floor(Number(state.level.timeSeconds) || 90))
        ) * 1000;
        state.timeUpHandled = false;
        state.targetReached = false;
        state.combo = 0;
        state.selected = null;
        state.cursor = {
            r: Math.floor(state.level.rows / 2),
            c: Math.floor(state.level.cols / 2),
        };
        state.grid = createBoard(state.level.rows, state.level.gemCount, Math.random, state.level.cols);

        // Board dimensions drive the CSS grid, cell sizing, and effects.
        root.style.setProperty('--gem-rows', String(state.level.rows));
        root.style.setProperty('--gem-cols', String(state.level.cols));
        root.style.setProperty('--gem-aspect', `${state.level.cols} / ${state.level.rows}`);
        el.board.setAttribute('aria-label', `${state.level.rows} by ${state.level.cols} Gem Match board`);
        effects.setGridSize(state.level.rows, state.level.cols);
        buildSlots(state.level.rows, state.level.cols);

        renderGridFull();
        syncHud();
        showBanner(`Level ${state.level.level}: ${state.level.name}`, 'info', 1800);
        el.statusCopy.textContent = state.level.challengeNote;
    }

    function setSelected(pos) {
        state.selected = pos ? { r: pos.r, c: pos.c } : null;
        updateSelectionVisuals();
    }

    async function attemptSwap(posA, posB) {
        if (state.mode !== 'playing') {
            return false;
        }
        if (!inBounds(posA.r, posA.c, boardRows(), boardCols()) || !inBounds(posB.r, posB.c, boardRows(), boardCols())) {
            return false;
        }
        if (!areAdjacent(posA, posB)) {
            return false;
        }

        const cellA = state.grid[posA.r][posA.c];
        const cellB = state.grid[posB.r][posB.c];
        if (!cellA || !cellB) {
            return false;
        }

        const runId = state.runId;
        clearHint();
        state.mode = 'resolving';
        setSelected(null);
        syncHud();

        // Perform visual swap
        state.grid[posA.r][posA.c] = cellB;
        state.grid[posB.r][posB.c] = cellA;
        syncGridPositions();
        audio.playSwap();

        const waitedSwap = await waitGameMs(timing.swap, runId);
        if (!waitedSwap) {
            return false;
        }

        // Check whether the swap forms a match or involves a Prism gem
        const isPrismA = cellA.special === SPECIAL_PRISM;
        const isPrismB = cellB.special === SPECIAL_PRISM;
        let swapContext = { a: posA, b: posB, prismTrigger: null };

        if (isPrismA && isPrismB) {
            swapContext.prismTrigger = { prismPos: posB, targetType: 'ALL' };
        } else if (isPrismA) {
            swapContext.prismTrigger = { prismPos: posB, targetType: cellB.type };
        } else if (isPrismB) {
            swapContext.prismTrigger = { prismPos: posA, targetType: cellA.type };
        }

        const initialMatch = findMatches(state.grid);

        if (!initialMatch.hasMatches && !swapContext.prismTrigger) {
            // Invalid swap — bounce gems back cleanly without costing a move
            audio.playInvalidSwap();
            effects.pulseBoard('invalid');

            const nodeA = state.pieceEls.get(cellA.uid);
            const nodeB = state.pieceEls.get(cellB.uid);
            nodeA?.classList.add('is-invalid');
            nodeB?.classList.add('is-invalid');

            state.grid[posA.r][posA.c] = cellA;
            state.grid[posB.r][posB.c] = cellB;
            syncGridPositions();

            const waitedBack = await waitGameMs(timing.swap, runId);
            nodeA?.classList.remove('is-invalid');
            nodeB?.classList.remove('is-invalid');
            if (!waitedBack) {
                return false;
            }

            if (state.mode === 'resolving') {
                // Timer may have expired during the bounce: resolve it now,
                // otherwise the clock would stay stopped at 0:00.
                if (state.timeLeftMs <= 0 && !state.timeUpHandled) {
                    state.timeUpHandled = true;
                    handleTimeUp(runId);
                    return false;
                }
                state.mode = 'playing';
                syncHud();
                updateSelectionVisuals();
                scheduleAutoHint();
            }
            return false;
        }

        // Valid move — consume 1 move and run resolution cascade loop
        state.movesLeft = Math.max(0, state.movesLeft - 1);
        syncHud();

        await resolveBoardLoop(runId, initialMatch, swapContext);
        return true;
    }

    async function resolveBoardLoop(runId, firstMatch = null, firstSwapContext = null) {
        let cascadeStep = 0;
        let matchResult = firstMatch || findMatches(state.grid);
        let swapContext = firstSwapContext;

        while (matchResult.hasMatches || (swapContext && swapContext.prismTrigger)) {
            if (!isRunActive(runId)) {
                return;
            }

            cascadeStep += 1;
            state.combo = cascadeStep;
            state.maxCascadeInRun = Math.max(state.maxCascadeInRun, cascadeStep);

            const gridBeforeClear = cloneGrid(state.grid);
            const { clearedCells, spawns, triggeredSpecials } = resolveClearsAndSpawns(
                state.grid,
                matchResult,
                swapContext
            );
            swapContext = null;

            const stepScore = calculateStepScore({
                groups: matchResult.groups,
                clearedCount: clearedCells.length + spawns.length,
                cascadeStep,
                triggeredSpecialCount: triggeredSpecials.length,
                isPrismSwap: triggeredSpecials.some((s) => s.special === SPECIAL_PRISM),
            });

            state.levelScore += stepScore.points;
            state.totalScore += stepScore.points;
            // Points earned after the target was already reached count as
            // bonus score for the level summary.
            if (state.targetReached) {
                state.bonusScore += stepScore.points;
            }
            bridge.emit('scoreUpdated', { score: state.totalScore });

            // Visual match feedback
            clearedCells.forEach(({ r, c }) => {
                const cell = state.grid[r][c];
                const node = cell ? state.pieceEls.get(cell.uid) : null;
                node?.classList.add('is-matching');
            });

            triggeredSpecials.forEach((sp) => {
                if (sp.special === SPECIAL_LINE_H) {
                    effects.spawnLineBeam(sp.r, sp.c, 'h');
                } else if (sp.special === SPECIAL_LINE_V) {
                    effects.spawnLineBeam(sp.r, sp.c, 'v');
                }
            });

            effects.spawnMatchParticles(clearedCells, gridBeforeClear);

            let floatLabel = `+${formatNum(stepScore.points)}`;
            let tone = 'default';
            if (triggeredSpecials.some((s) => s.special === SPECIAL_PRISM)) {
                floatLabel = `PRISM NOVA +${formatNum(stepScore.points)}`;
                tone = 'prism';
            } else if (cascadeStep >= 2) {
                floatLabel = `CASCADE ×${cascadeStep} +${formatNum(stepScore.points)}`;
                tone = 'combo';
            } else if (stepScore.maxGroupLength >= 5) {
                floatLabel = `5-MATCH +${formatNum(stepScore.points)}`;
                tone = 'prism';
            } else if (stepScore.maxGroupLength === 4) {
                floatLabel = `4-MATCH +${formatNum(stepScore.points)}`;
                tone = 'bonus';
            }

            const anchorCells = clearedCells.length > 0 ? clearedCells : spawns;
            effects.spawnFloatingText(anchorCells, floatLabel, tone);

            if (cascadeStep >= 2) {
                audio.playCascade(cascadeStep);
                if (cascadeStep >= 3) {
                    audio.playCombo(cascadeStep);
                }
                effects.pulseBoard('combo');
            } else {
                audio.playMatch(cascadeStep, stepScore.maxGroupLength);
            }

            syncHud();

            const waitedPop = await waitGameMs(timing.pop, runId);
            if (!waitedPop) {
                return;
            }

            // Apply gravity & refill new gems from top
            applyGravityAndRefill(
                state.grid,
                clearedCells,
                spawns,
                state.level.gemCount
            );

            // Force re-creation for upgraded special anchor cells
            spawns.forEach(({ r, c }) => {
                const cell = state.grid[r][c];
                if (cell && state.pieceEls.has(cell.uid)) {
                    state.pieceEls.get(cell.uid).remove();
                    state.pieceEls.delete(cell.uid);
                }
            });

            syncGridPositions();

            const waitedDrop = await waitGameMs(timing.drop, runId);
            if (!waitedDrop) {
                return;
            }

            matchResult = findMatches(state.grid);
        }

        if (!isRunActive(runId)) {
            return;
        }

        state.combo = 0;

        // The clock expired while the cascade was resolving: end the level.
        if (state.timeLeftMs <= 0 && !state.timeUpHandled) {
            state.timeUpHandled = true;
            handleTimeUp(runId);
            return;
        }

        // Target reached: mark it, but keep playing until the clock runs out.
        // Extra points from now on are recorded as bonus score.
        if (!state.targetReached && state.levelScore >= state.level.targetScore) {
            state.targetReached = true;
            showBanner('Target reached — keep matching for bonus points!', 'accent', 2000);
        }

        // Out of moves ends the run only while the target is still unmet.
        // After the target is reached, exhausted moves never end the level:
        // play continues (swaps included) until the clock hits zero.
        if (state.movesLeft <= 0 && !state.targetReached) {
            handleOutOfMoves(runId);
            return;
        }

        // Check deadlock -> auto-shuffle
        if (findValidMoves(state.grid).length === 0) {
            await performAutoShuffle(runId);
            if (!isRunActive(runId)) {
                return;
            }
        }

        state.mode = 'playing';
        syncHud();
        updateSelectionVisuals();
        scheduleAutoHint();
    }

    async function performAutoShuffle(runId) {
        showBanner('No valid moves — Shuffling board!', 'accent', 1500);
        audio.playShuffle();
        effects.pulseBoard('shuffle');
        el.pieces.classList.add('is-shuffling');

        const waitedHalf = await waitGameMs(timing.shuffle, runId);
        if (!waitedHalf) {
            return;
        }

        shuffleBoard(state.grid, state.level.gemCount);
        renderGridFull();
        el.pieces.classList.remove('is-shuffling');

        await waitGameMs(timing.shuffle, runId);
    }

    function handleLevelCleared(runId) {
        if (!isRunActive(runId)) {
            return;
        }
        // Settle the level result only once: guards against repeated calls
        // (e.g. a time-up racing with a debug clear) so the completion
        // bonus is never awarded twice.
        if (state.mode !== 'playing' && state.mode !== 'resolving') {
            return;
        }
        clearTimers();
        // Post-target match points (state.bonusScore) were already added to
        // totalScore while they were scored, so the completion bonus here is
        // only the remaining-moves bonus — this keeps bonus points from
        // being counted a second time.
        const moveBonus = state.movesLeft * state.level.moveBonus;
        const totalBonus = moveBonus;

        if (state.levelIndex >= GEM_LEVEL_COUNT) {
            const victoryBonus = 500;
            const grandBonus = totalBonus + victoryBonus;
            state.totalScore += grandBonus;
            state.levelScore += grandBonus;
            state.victoryAchieved = true;
            state.mode = 'victory';

            bridge.emit('scoreUpdated', { score: state.totalScore });
            syncHud();
            audio.playVictory();
            showBanner(`All ${GEM_LEVEL_COUNT} Levels Cleared!`, 'accent', 2200);

            el.victoryBonus.textContent = `+${formatNum(grandBonus)}`;
            el.victoryTotal.textContent = formatNum(state.totalScore);
            el.victoryModal.hidden = false;

            state.pendingVictoryData = {
                score: state.totalScore,
                level: state.levelIndex,
                maxCascade: state.maxCascadeInRun,
            };

            state.victoryAutoTimer = window.setTimeout(() => {
                finalizeRun(true);
            }, 2200);
            return;
        }

        state.totalScore += totalBonus;
        state.mode = 'levelComplete';
        bridge.emit('scoreUpdated', { score: state.totalScore });
        syncHud();
        audio.playLevelComplete();

        el.modalTitle.textContent = `${state.level.name} Cleared!`;
        el.modalSub.textContent = state.timeLeftMs <= 0
            ? `Target met — ${formatNum(state.bonusScore)} bonus points banked after the goal, plus +${formatNum(moveBonus)} from moves left.`
            : `Target met — ${formatNum(state.bonusScore)} bonus points banked after the goal.`;
        el.modalLScore.textContent = formatNum(state.levelScore);
        el.modalMBonus.textContent = `+${formatNum(totalBonus)}`;
        el.modalTScore.textContent = formatNum(state.totalScore);
        el.levelModal.hidden = false;
        el.nextLevelBtn.focus();
    }

    function handleTimeUp(runId) {
        if (!isRunActive(runId)) {
            return;
        }
        // Timer ran out with the target already reached: level cleared,
        // bonus score (post-target points + remaining move bonus) awarded.
        // The live score is checked as well as the flag: `targetReached` is
        // only set after the cascade loop settles, so a cascade that crosses
        // the goal on the same tick the clock expires must still count as
        // reached instead of failing the level.
        if (state.targetReached || state.levelScore >= state.level.targetScore) {
            handleLevelCleared(runId);
            return;
        }
        // Timer ran out before the target: level failed with no completion
        // bonus, using the existing game-over flow.
        finishFailedLevel(runId, "Time's Up!");
    }

    async function handleOutOfMoves(runId) {
        if (!isRunActive(runId)) {
            return;
        }
        // Only invoked while the target is unmet (resolveBoardLoop guards
        // this): fail the run with the existing game-over flow, no bonus.
        finishFailedLevel(runId, 'Out of Moves!');
    }

    async function finishFailedLevel(runId, label) {
        if (!isRunActive(runId)) {
            return;
        }
        clearTimers();
        state.mode = 'gameover';
        bridge.emit('gameplayEnded');
        syncHud();
        audio.playGameOver();
        showBanner(label, 'danger', 1600);

        const waited = await waitGameMs(reducedMotion ? 450 : 950, runId);
        if (!waited) {
            return;
        }
        finalizeRun(false);
    }

    function finalizeRun(victory) {
        if (state.gameOverEmitted || state.destroyed) {
            return;
        }
        clearTimers();
        hideModals();
        bridge.emit('gameplayEnded');
        state.gameOverEmitted = true;
        state.mode = victory ? 'victory' : 'gameover';
        syncHud();

        bridge.emit('gameOver', {
            score: Math.max(0, Math.floor(state.totalScore)),
            durationSeconds: bridge.getElapsedSeconds(),
            meta: {
                victory: Boolean(victory),
                level: state.levelIndex,
                maxCascade: state.maxCascadeInRun,
            },
        });
    }

    // -------------------------------------------------------------------------
    // Pointer (Mouse & Touch unified) + Keyboard Input
    // -------------------------------------------------------------------------
    function cellFromEventTarget(target) {
        const node = target instanceof Element ? target.closest('.pg-gem__cell') : null;
        if (!node || !el.pieces.contains(node)) {
            return null;
        }
        const r = Number(node.dataset.r);
        const c = Number(node.dataset.c);
        if (!inBounds(r, c, boardRows(), boardCols())) {
            return null;
        }
        return { r, c };
    }

    function handleTapCell(cellPos) {
        if (state.mode !== 'playing') {
            return;
        }
        state.cursor = { r: cellPos.r, c: cellPos.c };
        state.cursorVisible = false;

        if (!state.selected) {
            setSelected(cellPos);
            audio.playSelect();
            return;
        }

        if (state.selected.r === cellPos.r && state.selected.c === cellPos.c) {
            setSelected(null);
            return;
        }

        if (areAdjacent(state.selected, cellPos)) {
            attemptSwap(state.selected, cellPos);
            return;
        }

        setSelected(cellPos);
        audio.playSelect();
    }

    const onPointerDown = (event) => {
        if (state.mode !== 'playing') {
            return;
        }
        if (event.button !== undefined && event.button !== 0) {
            return;
        }
        const pos = cellFromEventTarget(event.target);
        if (!pos) {
            return;
        }
        audio.unlock();
        event.preventDefault();

        state.drag = {
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            pos,
            consumed: false,
        };
        try {
            el.board.setPointerCapture(event.pointerId);
        } catch (_err) {
            // Ignore capture errors on synthetic events.
        }
    };

    const onPointerMove = (event) => {
        if (!state.drag || state.drag.consumed || event.pointerId !== state.drag.pointerId) {
            return;
        }
        if (state.mode !== 'playing') {
            state.drag = null;
            return;
        }
        const dx = event.clientX - state.drag.startX;
        const dy = event.clientY - state.drag.startY;
        const threshold = 18;
        if (Math.hypot(dx, dy) < threshold) {
            return;
        }

        let targetR = state.drag.pos.r;
        let targetC = state.drag.pos.c;
        if (Math.abs(dx) >= Math.abs(dy)) {
            targetC += dx > 0 ? 1 : -1;
        } else {
            targetR += dy > 0 ? 1 : -1;
        }

        state.drag.consumed = true;
        const from = state.drag.pos;
        state.drag = null;

        if (inBounds(targetR, targetC, boardRows(), boardCols())) {
            attemptSwap(from, { r: targetR, c: targetC });
        }
    };

    const onPointerUp = (event) => {
        if (!state.drag || event.pointerId !== state.drag.pointerId) {
            return;
        }
        const drag = state.drag;
        state.drag = null;
        try {
            if (el.board.hasPointerCapture(event.pointerId)) {
                el.board.releasePointerCapture(event.pointerId);
            }
        } catch (_err) {}

        if (!drag.consumed && state.mode === 'playing') {
            handleTapCell(drag.pos);
        }
    };

    const onPointerCancel = () => {
        state.drag = null;
    };

    const onKeyDown = (event) => {
        if (state.mode !== 'playing') {
            return;
        }
        const target = event.target;
        if (target instanceof HTMLElement) {
            const tag = target.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
                return;
            }
            // Allow buttons outside the board (Hint, Restart, Shell buttons) to handle Enter/Space naturally
            if (tag === 'BUTTON' && (event.key === 'Enter' || event.key === ' ')) {
                return;
            }
        }
        const nicknameModal = document.querySelector('[data-nickname-modal]');
        if (nicknameModal && !nicknameModal.hidden) {
            return;
        }

        const dirMap = {
            ArrowUp: [-1, 0],
            w: [-1, 0],
            W: [-1, 0],
            ArrowDown: [1, 0],
            s: [1, 0],
            S: [1, 0],
            ArrowLeft: [0, -1],
            a: [0, -1],
            A: [0, -1],
            ArrowRight: [0, 1],
            d: [0, 1],
            D: [0, 1],
        };

        if (dirMap[event.key]) {
            event.preventDefault();
            audio.unlock();
            const [dr, dc] = dirMap[event.key];
            state.cursorVisible = true;
            const nextR = clamp(state.cursor.r + dr, 0, boardRows() - 1);
            const nextC = clamp(state.cursor.c + dc, 0, boardCols() - 1);

            if (state.selected) {
                const targetPos = {
                    r: state.selected.r + dr,
                    c: state.selected.c + dc,
                };
                if (inBounds(targetPos.r, targetPos.c, boardRows(), boardCols())) {
                    state.cursor = targetPos;
                    attemptSwap(state.selected, targetPos);
                    return;
                }
            }

            state.cursor = { r: nextR, c: nextC };
            updateSelectionVisuals();
            return;
        }

        if (event.key === ' ' || event.key === 'Enter') {
            event.preventDefault();
            audio.unlock();
            state.cursorVisible = true;
            const cur = { r: state.cursor.r, c: state.cursor.c };
            if (state.selected && state.selected.r === cur.r && state.selected.c === cur.c) {
                setSelected(null);
            } else if (state.selected && areAdjacent(state.selected, cur)) {
                attemptSwap(state.selected, cur);
            } else {
                setSelected(cur);
                audio.playSelect();
            }
            return;
        }

        if (event.key === 'Backspace' || event.key === 'c' || event.key === 'C') {
            if (state.selected) {
                setSelected(null);
            }
        }
    };

    const onNextLevelClick = () => {
        if (state.mode !== 'levelComplete') {
            return;
        }
        audio.unlock();
        loadLevel(state.levelIndex + 1, { resetTotal: false });
        state.mode = 'playing';
        syncHud();
        startLevelClock(state.runId);
        scheduleAutoHint();
    };

    const onFinishClick = () => {
        if (state.mode !== 'victory') {
            return;
        }
        audio.unlock();
        finalizeRun(true);
    };

    const onHintClick = () => {
        audio.unlock();
        revealHint();
    };

    const onRestartAskClick = () => {
        if (state.mode === 'idle' || state.mode === 'victory' || state.mode === 'gameover') {
            return;
        }
        audio.unlock();
        el.confirmModal.hidden = false;
        el.confirmYesBtn.focus();
    };

    const onConfirmCancel = () => {
        el.confirmModal.hidden = true;
    };

    const onConfirmYes = () => {
        el.confirmModal.hidden = true;
        bridge.restartRun();
    };

    el.board.addEventListener('pointerdown', onPointerDown);
    el.board.addEventListener('pointermove', onPointerMove);
    el.board.addEventListener('pointerup', onPointerUp);
    el.board.addEventListener('pointercancel', onPointerCancel);
    window.addEventListener('keydown', onKeyDown);
    el.nextLevelBtn.addEventListener('click', onNextLevelClick);
    el.finishBtn.addEventListener('click', onFinishClick);
    el.hintBtn.addEventListener('click', onHintClick);
    el.restartAskBtn.addEventListener('click', onRestartAskClick);
    el.confirmCancelBtn.addEventListener('click', onConfirmCancel);
    el.confirmYesBtn.addEventListener('click', onConfirmYes);

    // Initial ready render
    loadLevel(1, { resetTotal: true });
    state.mode = 'idle';
    syncHud();

    // -------------------------------------------------------------------------
    // Localhost-only QA Debug Bridge (?gem_debug=1)
    // -------------------------------------------------------------------------
    const debugEnabled = isLocalDebugEnabled();
    if (debugEnabled) {
        window.__gemDebug = {
            snapshot: () => ({
                mode: state.mode,
                level: state.levelIndex,
                levelName: state.level.name,
                rows: boardRows(),
                cols: boardCols(),
                levelScore: state.levelScore,
                targetScore: state.level.targetScore,
                targetReached: state.targetReached,
                bonusScore: state.bonusScore,
                timeLeftMs: Math.round(state.timeLeftMs),
                totalScore: state.totalScore,
                movesLeft: state.movesLeft,
                combo: state.combo,
                maxCascade: state.maxCascadeInRun,
                selected: state.selected,
                cursor: state.cursor,
                validMovesCount: findValidMoves(state.grid).length,
                initialMatchesCount: findMatches(state.grid).groups.length,
                gameOverEmitted: state.gameOverEmitted,
                victoryAchieved: state.victoryAchieved,
                gridTypes: state.grid.map((row) => row.map((cell) => (cell ? cell.type : -1))),
                gridSpecials: state.grid.map((row) => row.map((cell) => (cell ? cell.special : 'none'))),
            }),
            getValidMove: () => findValidMoves(state.grid)[0] || null,
            swap: (r1, c1, r2, c2) => attemptSwap({ r: r1, c: c1 }, { r: r2, c: c2 }),
            setMoves: (moves) => {
                state.movesLeft = Math.max(0, Math.floor(Number(moves) || 0));
                syncHud();
                return state.movesLeft;
            },
            addLevelScore: (pts) => {
                const add = Math.max(0, Math.floor(Number(pts) || 0));
                state.levelScore += add;
                state.totalScore += add;
                bridge.emit('scoreUpdated', { score: state.totalScore });
                syncHud();
                return { levelScore: state.levelScore, totalScore: state.totalScore };
            },
            forceGrid: (typeRows, specialRows = null) => {
                for (let r = 0; r < boardRows(); r += 1) {
                    for (let c = 0; c < boardCols(); c += 1) {
                        const t = typeRows[r][c];
                        const sp = specialRows ? specialRows[r][c] : SPECIAL_NONE;
                        state.grid[r][c] = createGemCell(t, sp, 0);
                    }
                }
                renderGridFull();
                return true;
            },
            triggerDeadlockCheck: async () => {
                if (state.mode !== 'playing') {
                    return false;
                }
                state.mode = 'resolving';
                await performAutoShuffle(state.runId);
                if (isRunActive(state.runId)) {
                    state.mode = 'playing';
                    syncHud();
                }
                return findValidMoves(state.grid).length;
            },
            clearLevelNow: () => {
                if (state.mode !== 'playing') {
                    return false;
                }
                const needed = Math.max(0, state.level.targetScore - state.levelScore);
                state.levelScore += needed;
                state.totalScore += needed;
                state.bonusScore += needed;
                state.targetReached = true;
                bridge.emit('scoreUpdated', { score: state.totalScore });
                handleLevelCleared(state.runId);
                return true;
            },
        };
    }

    bridge.emit('gameReady', { engine: 'dom' });

    function startRun() {
        state.runId += 1;
        state.drag = null;
        audio.unlock();
        loadLevel(1, { resetTotal: true });
        state.mode = 'playing';
        syncHud();
        startLevelClock(state.runId);
        scheduleAutoHint();
    }

    return {
        start() {
            startRun();
        },
        pause() {
            if (state.mode === 'paused' || state.mode === 'idle' || state.mode === 'gameover') {
                return;
            }
            state.modeBeforePause = state.mode;
            state.mode = 'paused';
            state.drag = null;
            clearHint();
            syncHud();
            updateSelectionVisuals();
        },
        resume() {
            if (state.mode !== 'paused') {
                return;
            }
            state.mode = state.modeBeforePause || 'playing';
            syncHud();
            updateSelectionVisuals();
            if (state.mode === 'playing' || state.mode === 'resolving') {
                startLevelClock(state.runId);
                scheduleAutoHint();
            }
        },
        restart() {
            startRun();
        },
        setMuted(muted) {
            audio.setMuted(Boolean(muted));
        },
        destroy() {
            state.destroyed = true;
            state.runId += 1;
            clearTimers();
            el.board.removeEventListener('pointerdown', onPointerDown);
            el.board.removeEventListener('pointermove', onPointerMove);
            el.board.removeEventListener('pointerup', onPointerUp);
            el.board.removeEventListener('pointercancel', onPointerCancel);
            window.removeEventListener('keydown', onKeyDown);
            el.nextLevelBtn.removeEventListener('click', onNextLevelClick);
            el.finishBtn.removeEventListener('click', onFinishClick);
            el.hintBtn.removeEventListener('click', onHintClick);
            el.restartAskBtn.removeEventListener('click', onRestartAskClick);
            el.confirmCancelBtn.removeEventListener('click', onConfirmCancel);
            el.confirmYesBtn.removeEventListener('click', onConfirmYes);
            audio.destroy();
            effects.clear();
            if (debugEnabled && window.__gemDebug) {
                delete window.__gemDebug;
            }
            host.innerHTML = '';
        },
    };
}
