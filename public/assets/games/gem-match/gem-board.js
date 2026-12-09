import { GEM_GRID_SIZE } from './gem-levels.js';

export const SPECIAL_NONE = 'none';
export const SPECIAL_LINE_H = 'line-h';
export const SPECIAL_LINE_V = 'line-v';
export const SPECIAL_PRISM = 'prism';

let nextGemUid = 1;

export function createGemCell(type, special = SPECIAL_NONE, spawnOffset = 0) {
    return {
        uid: nextGemUid++,
        type,
        special,
        spawnOffset,
    };
}

export function resetGemUidCounter(start = 1) {
    nextGemUid = start;
}

export function cloneGrid(grid) {
    return grid.map((row) =>
        row.map((cell) => (cell ? { ...cell } : null))
    );
}

export function keyOf(r, c) {
    return `${r},${c}`;
}

export function parseKey(key) {
    const [r, c] = key.split(',').map(Number);
    return { r, c };
}

export function inBounds(r, c, rows = GEM_GRID_SIZE, cols = rows) {
    return r >= 0 && r < rows && c >= 0 && c < cols;
}

export function areAdjacent(a, b) {
    if (!a || !b) {
        return false;
    }
    return Math.abs(a.r - b.r) + Math.abs(a.c - b.c) === 1;
}

/**
 * Find all horizontal and vertical runs of >= 3 identical gem types.
 * Returns raw runs and merged match groups (for T/L/4/5 bonus detection).
 */
export function findMatches(grid) {
    const rows = grid.length;
    const cols = rows > 0 ? grid[0].length : 0;
    const runs = [];

    // Horizontal runs
    for (let r = 0; r < rows; r += 1) {
        let c = 0;
        while (c < cols) {
            const startCell = grid[r][c];
            if (!startCell || startCell.special === SPECIAL_PRISM) {
                c += 1;
                continue;
            }
            const type = startCell.type;
            let end = c + 1;
            while (
                end < cols
                && grid[r][end]
                && grid[r][end].special !== SPECIAL_PRISM
                && grid[r][end].type === type
            ) {
                end += 1;
            }
            const length = end - c;
            if (length >= 3) {
                const cells = [];
                for (let k = c; k < end; k += 1) {
                    cells.push({ r, c: k });
                }
                runs.push({ orientation: 'h', type, length, cells });
            }
            c = end;
        }
    }

    // Vertical runs
    for (let c = 0; c < cols; c += 1) {
        let r = 0;
        while (r < rows) {
            const startCell = grid[r][c];
            if (!startCell || startCell.special === SPECIAL_PRISM) {
                r += 1;
                continue;
            }
            const type = startCell.type;
            let end = r + 1;
            while (
                end < rows
                && grid[end][c]
                && grid[end][c].special !== SPECIAL_PRISM
                && grid[end][c].type === type
            ) {
                end += 1;
            }
            const length = end - r;
            if (length >= 3) {
                const cells = [];
                for (let k = r; k < end; k += 1) {
                    cells.push({ r: k, c });
                }
                runs.push({ orientation: 'v', type, length, cells });
            }
            r = end;
        }
    }

    if (runs.length === 0) {
        return {
            hasMatches: false,
            matchedKeys: new Set(),
            groups: [],
            runs: [],
        };
    }

    // Merge overlapping runs of the same gem type into connected match groups
    // so T/L shapes and 4/5-matches are scored accurately.
    const cellToRunIndices = new Map();
    runs.forEach((run, idx) => {
        run.cells.forEach(({ r, c }) => {
            const k = keyOf(r, c);
            if (!cellToRunIndices.has(k)) {
                cellToRunIndices.set(k, []);
            }
            cellToRunIndices.get(k).push(idx);
        });
    });

    const visitedRuns = new Array(runs.length).fill(false);
    const groups = [];
    const matchedKeys = new Set();

    for (let i = 0; i < runs.length; i += 1) {
        if (visitedRuns[i]) {
            continue;
        }
        const queue = [i];
        visitedRuns[i] = true;
        const groupCellKeys = new Set();
        let hasHorizontal = false;
        let hasVertical = false;
        let maxRunLength = 0;
        const type = runs[i].type;

        while (queue.length > 0) {
            const idx = queue.shift();
            const run = runs[idx];
            if (run.orientation === 'h') {
                hasHorizontal = true;
            } else {
                hasVertical = true;
            }
            maxRunLength = Math.max(maxRunLength, run.length);

            run.cells.forEach(({ r, c }) => {
                const k = keyOf(r, c);
                groupCellKeys.add(k);
                matchedKeys.add(k);
                const neighbors = cellToRunIndices.get(k) || [];
                neighbors.forEach((nIdx) => {
                    if (!visitedRuns[nIdx] && runs[nIdx].type === type) {
                        visitedRuns[nIdx] = true;
                        queue.push(nIdx);
                    }
                });
            });
        }

        const cells = Array.from(groupCellKeys).map(parseKey);
        const isCornerShape = hasHorizontal && hasVertical;
        groups.push({
            type,
            cells,
            cellCount: cells.length,
            maxRunLength,
            isCornerShape,
            primaryOrientation: hasHorizontal && !hasVertical ? 'h' : (hasVertical && !hasHorizontal ? 'v' : 'both'),
        });
    }

    return {
        hasMatches: true,
        matchedKeys,
        groups,
        runs,
    };
}

/**
 * Check if swapping (r1, c1) and (r2, c2) is a valid scoring move.
 */
export function wouldSwapMatch(grid, r1, c1, r2, c2) {
    if (!inBounds(r1, c1, grid.length, grid[0].length) || !inBounds(r2, c2, grid.length, grid[0].length)) {
        return false;
    }
    if (!areAdjacent({ r: r1, c: c1 }, { r: r2, c: c2 })) {
        return false;
    }
    const a = grid[r1][c1];
    const b = grid[r2][c2];
    if (!a || !b) {
        return false;
    }

    // Swapping with a Prism special gem is always a valid move!
    if (a.special === SPECIAL_PRISM || b.special === SPECIAL_PRISM) {
        return true;
    }

    if (a.type === b.type) {
        return false;
    }

    // Temporarily swap in place and restore immediately
    grid[r1][c1] = b;
    grid[r2][c2] = a;
    const matched = hasLocalMatchAt(grid, r1, c1) || hasLocalMatchAt(grid, r2, c2);
    grid[r1][c1] = a;
    grid[r2][c2] = b;

    return matched;
}

function hasLocalMatchAt(grid, r, c) {
    const cell = grid[r][c];
    if (!cell || cell.special === SPECIAL_PRISM) {
        return false;
    }
    const rows = grid.length;
    const cols = grid[0].length;
    const type = cell.type;

    let hCount = 1;
    for (let dc = c - 1; dc >= 0 && grid[r][dc] && grid[r][dc].special !== SPECIAL_PRISM && grid[r][dc].type === type; dc -= 1) {
        hCount += 1;
    }
    for (let dc = c + 1; dc < cols && grid[r][dc] && grid[r][dc].special !== SPECIAL_PRISM && grid[r][dc].type === type; dc += 1) {
        hCount += 1;
    }
    if (hCount >= 3) {
        return true;
    }

    let vCount = 1;
    for (let dr = r - 1; dr >= 0 && grid[dr][c] && grid[dr][c].special !== SPECIAL_PRISM && grid[dr][c].type === type; dr -= 1) {
        vCount += 1;
    }
    for (let dr = r + 1; dr < rows && grid[dr][c] && grid[dr][c].special !== SPECIAL_PRISM && grid[dr][c].type === type; dr += 1) {
        vCount += 1;
    }
    return vCount >= 3;
}

export function findValidMoves(grid) {
    const rows = grid.length;
    const cols = rows > 0 ? grid[0].length : 0;
    const moves = [];

    for (let r = 0; r < rows; r += 1) {
        for (let c = 0; c < cols; c += 1) {
            if (c + 1 < cols && wouldSwapMatch(grid, r, c, r, c + 1)) {
                moves.push({ r1: r, c1: c, r2: r, c2: c + 1 });
            }
            if (r + 1 < rows && wouldSwapMatch(grid, r, c, r + 1, c)) {
                moves.push({ r1: r, c1: c, r2: r + 1, c2: c });
            }
        }
    }

    return moves;
}

/**
 * Create a rows x cols initial board with zero automatic 3-matches and >= 1
 * valid move. Rectangular boards are fully supported (e.g. 5x7, 8x10).
 */
export function createBoard(rows = GEM_GRID_SIZE, gemCount = 6, rng = Math.random, cols = rows) {
    const safeGemCount = Math.max(4, gemCount);

    for (let attempt = 0; attempt < 100; attempt += 1) {
        const grid = Array.from({ length: rows }, () => new Array(cols).fill(null));

        for (let r = 0; r < rows; r += 1) {
            for (let c = 0; c < cols; c += 1) {
                const forbidden = new Set();
                if (c >= 2 && grid[r][c - 1].type === grid[r][c - 2].type) {
                    forbidden.add(grid[r][c - 1].type);
                }
                if (r >= 2 && grid[r - 1][c].type === grid[r - 2][c].type) {
                    forbidden.add(grid[r - 1][c].type);
                }
                const candidates = [];
                for (let t = 0; t < safeGemCount; t += 1) {
                    if (!forbidden.has(t)) {
                        candidates.push(t);
                    }
                }
                const picked = candidates[Math.floor(rng() * candidates.length)] ?? 0;
                grid[r][c] = createGemCell(picked, SPECIAL_NONE, 0);
            }
        }

        if (findValidMoves(grid).length > 0 && !findMatches(grid).hasMatches) {
            return grid;
        }
    }

    // Deterministic guaranteed-valid fallback if random generation ever misses
    const fallback = Array.from({ length: rows }, (_, r) =>
        Array.from({ length: cols }, (_, c) =>
            createGemCell((r * 2 + c) % safeGemCount, SPECIAL_NONE, 0)
        )
    );
    // Guarantee move at (0,0)<->(0,1)
    fallback[0][0] = createGemCell(0);
    fallback[0][1] = createGemCell(1);
    fallback[0][2] = createGemCell(0);
    fallback[0][3] = createGemCell(0);
    return fallback;
}

/**
 * Compute all cleared coordinates when matched gems + triggered special gems
 * (Line Striker row/column, Prism Nova same-color sweep) detonate.
 */
export function resolveClearsAndSpawns(grid, matchResult, swapContext = null) {
    const rows = grid.length;
    const cols = rows > 0 ? grid[0].length : 0;
    const clearSet = new Set();
    const triggeredSpecials = [];
    const spawns = [];

    // Handle direct Prism swap first if triggered by player swap
    if (swapContext && swapContext.prismTrigger) {
        const { prismPos, targetType } = swapContext.prismTrigger;
        clearSet.add(keyOf(prismPos.r, prismPos.c));
        triggeredSpecials.push({ r: prismPos.r, c: prismPos.c, special: SPECIAL_PRISM });

        if (targetType === 'ALL') {
            // Double Prism swap clears the entire board!
            for (let r = 0; r < rows; r += 1) {
                for (let c = 0; c < cols; c += 1) {
                    if (grid[r][c]) {
                        clearSet.add(keyOf(r, c));
                    }
                }
            }
        } else {
            for (let r = 0; r < rows; r += 1) {
                for (let c = 0; c < cols; c += 1) {
                    if (grid[r][c] && grid[r][c].type === targetType) {
                        clearSet.add(keyOf(r, c));
                    }
                }
            }
        }
    }

    // Determine which matched groups spawn a special gem (Match 4 -> Line, Match 5+ -> Prism)
    const spawnKeys = new Set();
    if (matchResult && matchResult.hasMatches) {
        matchResult.groups.forEach((group) => {
            group.cells.forEach(({ r, c }) => clearSet.add(keyOf(r, c)));

            if (group.maxRunLength >= 5 || group.cellCount >= 5) {
                const anchor = pickSpawnAnchor(group.cells, swapContext);
                const ak = keyOf(anchor.r, anchor.c);
                if (!spawnKeys.has(ak)) {
                    spawnKeys.add(ak);
                    spawns.push({ r: anchor.r, c: anchor.c, type: group.type, special: SPECIAL_PRISM });
                }
            } else if (group.maxRunLength === 4) {
                const anchor = pickSpawnAnchor(group.cells, swapContext);
                const ak = keyOf(anchor.r, anchor.c);
                if (!spawnKeys.has(ak)) {
                    spawnKeys.add(ak);
                    const special = group.primaryOrientation === 'v' ? SPECIAL_LINE_H : SPECIAL_LINE_V;
                    spawns.push({ r: anchor.r, c: anchor.c, type: group.type, special });
                }
            }
        });
    }

    // Chain-detonate any special gems caught inside clearSet
    const processedSpecials = new Set();
    const queue = Array.from(clearSet);
    while (queue.length > 0) {
        const k = queue.shift();
        const { r, c } = parseKey(k);
        const cell = grid[r][c];
        if (!cell || cell.special === SPECIAL_NONE || processedSpecials.has(k)) {
            continue;
        }
        processedSpecials.add(k);
        triggeredSpecials.push({ r, c, special: cell.special });

        if (cell.special === SPECIAL_LINE_H) {
            for (let cc = 0; cc < cols; cc += 1) {
                const nk = keyOf(r, cc);
                if (!clearSet.has(nk) && grid[r][cc]) {
                    clearSet.add(nk);
                    queue.push(nk);
                }
            }
        } else if (cell.special === SPECIAL_LINE_V) {
            for (let rr = 0; rr < rows; rr += 1) {
                const nk = keyOf(rr, c);
                if (!clearSet.has(nk) && grid[rr][c]) {
                    clearSet.add(nk);
                    queue.push(nk);
                }
            }
        } else if (cell.special === SPECIAL_PRISM) {
            // If detonated passively by a line blast, clear a random/dominant color or its own color
            const targetType = cell.type;
            for (let rr = 0; rr < rows; rr += 1) {
                for (let cc = 0; cc < cols; cc += 1) {
                    if (grid[rr][cc] && grid[rr][cc].type === targetType) {
                        const nk = keyOf(rr, cc);
                        if (!clearSet.has(nk)) {
                            clearSet.add(nk);
                            queue.push(nk);
                        }
                    }
                }
            }
        }
    }

    // Do not erase anchor cells that will transform into newly forged special gems
    spawns.forEach((sp) => {
        clearSet.delete(keyOf(sp.r, sp.c));
    });

    return {
        clearedCells: Array.from(clearSet).map(parseKey),
        spawns,
        triggeredSpecials,
    };
}

function pickSpawnAnchor(cells, swapContext) {
    if (swapContext) {
        const candidates = [swapContext.a, swapContext.b].filter(Boolean);
        for (const cand of candidates) {
            if (cells.some((cell) => cell.r === cand.r && cell.c === cand.c)) {
                return { r: cand.r, c: cand.c };
            }
        }
    }
    return cells[Math.floor(cells.length / 2)];
}

/**
 * Remove cleared cells, upgrade spawned specials, drop surviving gems down,
 * and refill empty top slots with new gems.
 */
export function applyGravityAndRefill(grid, clearedCells, spawns = [], gemCount = 6, rng = Math.random) {
    const rows = grid.length;
    const cols = rows > 0 ? grid[0].length : 0;

    clearedCells.forEach(({ r, c }) => {
        grid[r][c] = null;
    });

    spawns.forEach(({ r, c, type, special }) => {
        grid[r][c] = createGemCell(type, special, 0);
    });

    for (let c = 0; c < cols; c += 1) {
        let writeRow = rows - 1;
        for (let r = rows - 1; r >= 0; r -= 1) {
            if (grid[r][c] !== null) {
                const cell = grid[r][c];
                cell.spawnOffset = 0;
                if (writeRow !== r) {
                    grid[writeRow][c] = cell;
                    grid[r][c] = null;
                }
                writeRow -= 1;
            }
        }

        const emptyCount = writeRow + 1;
        for (let r = writeRow; r >= 0; r -= 1) {
            const type = Math.floor(rng() * Math.max(4, gemCount));
            grid[r][c] = createGemCell(type, SPECIAL_NONE, emptyCount);
        }
    }

    return grid;
}

/**
 * Shuffle the board in place when deadlocked so zero automatic matches exist
 * and at least one valid move is guaranteed.
 */
export function shuffleBoard(grid, gemCount = 6, rng = Math.random) {
    const rows = grid.length;
    const cols = rows > 0 ? grid[0].length : 0;
    const pool = [];

    for (let r = 0; r < rows; r += 1) {
        for (let c = 0; c < cols; c += 1) {
            if (grid[r][c]) {
                pool.push(grid[r][c]);
            }
        }
    }

    for (let attempt = 0; attempt < 40; attempt += 1) {
        // Fisher-Yates shuffle
        for (let i = pool.length - 1; i > 0; i -= 1) {
            const j = Math.floor(rng() * (i + 1));
            [pool[i], pool[j]] = [pool[j], pool[i]];
        }

        let idx = 0;
        for (let r = 0; r < rows; r += 1) {
            for (let c = 0; c < cols; c += 1) {
                const cell = pool[idx++];
                cell.spawnOffset = 0;
                grid[r][c] = cell;
            }
        }

        if (!findMatches(grid).hasMatches && findValidMoves(grid).length > 0) {
            return grid;
        }
    }

    // Fallback: rebuild cleanly while preserving valid playable state
    const fresh = createBoard(rows, gemCount, rng, cols);
    for (let r = 0; r < rows; r += 1) {
        for (let c = 0; c < cols; c += 1) {
            grid[r][c] = fresh[r][c];
        }
    }
    return grid;
}

/**
 * Calculate score for one resolution step (matches + special bonuses + cascade multiplier).
 */
export function calculateStepScore({
    groups = [],
    clearedCount = 0,
    cascadeStep = 1,
    triggeredSpecialCount = 0,
    isPrismSwap = false,
}) {
    const basePoints = Math.max(0, clearedCount) * 20;
    let bonusPoints = 0;
    let maxGroupLength = 0;

    groups.forEach((group) => {
        maxGroupLength = Math.max(maxGroupLength, group.maxRunLength, group.cellCount);
        if (group.maxRunLength === 4) {
            bonusPoints += 40;
        } else if (group.maxRunLength >= 5) {
            bonusPoints += 120;
        }
        if (group.isCornerShape) {
            bonusPoints += 60;
        }
    });

    if (triggeredSpecialCount > 0) {
        bonusPoints += triggeredSpecialCount * 60;
    }
    if (isPrismSwap) {
        bonusPoints += 100;
    }

    const multiplier = 1 + Math.max(0, cascadeStep - 1) * 0.5;
    const totalPoints = Math.round((basePoints + bonusPoints) * multiplier);

    return {
        points: totalPoints,
        basePoints,
        bonusPoints,
        multiplier,
        maxGroupLength,
    };
}
