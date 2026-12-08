/**
 * Dungeon Escape — procedural dungeon generation and grid helpers.
 *
 * Pure data / no Phaser dependency so map logic stays testable and cheap.
 */

export const TILE_SIZE = 32;

export const TILE = {
    FLOOR: 0,
    FLOOR_ALT: 1,
    WALL: 2,
    WALL_DARK: 3,
};

export function isWalkableTile(tile) {
    return tile === TILE.FLOOR || tile === TILE.FLOOR_ALT;
}

export function tileCenter(tx, ty) {
    return {
        x: tx * TILE_SIZE + TILE_SIZE / 2,
        y: ty * TILE_SIZE + TILE_SIZE / 2,
    };
}

export function pixelToTile(x, y) {
    return {
        x: Math.floor(x / TILE_SIZE),
        y: Math.floor(y / TILE_SIZE),
    };
}

function randInt(rng, min, max) {
    const lo = Math.ceil(min);
    const hi = Math.floor(max);
    return lo + Math.floor(rng() * (hi - lo + 1));
}

function roomOverlaps(a, b, padding = 0) {
    return (
        a.x - padding < b.x + b.w
        && a.x + a.w + padding > b.x
        && a.y - padding < b.y + b.h
        && a.y + a.h + padding > b.y
    );
}

function roomCenter(room) {
    return {
        x: room.x + Math.floor(room.w / 2),
        y: room.y + Math.floor(room.h / 2),
    };
}

function roomDistance(a, b) {
    return Math.abs(a.x - b.x) + Math.abs(a.y - b.y);
}

function tryBuildRooms(width, height, target, rng) {
    const rooms = [];
    let attempts = 0;

    while (rooms.length < target && attempts < 260) {
        attempts += 1;

        const w = randInt(rng, 7, 11);
        const h = randInt(rng, 5, 8);
        const x = randInt(rng, 2, Math.max(2, width - w - 3));
        const y = randInt(rng, 2, Math.max(2, height - h - 3));

        if (x + w > width - 2 || y + h > height - 2) {
            continue;
        }

        const candidate = { x, y, w, h };
        if (rooms.some((room) => roomOverlaps(candidate, room, 2))) {
            continue;
        }

        rooms.push(candidate);
    }

    return rooms;
}

function fallbackRooms(width, height) {
    const roomW = Math.max(6, Math.min(11, Math.floor((width - 10) / 3)));
    const roomH = Math.max(5, Math.min(8, Math.floor((height - 9) / 2)));
    const rooms = [];
    const startX = Math.max(2, Math.floor((width - (roomW * 3 + 6)) / 2));
    const startY = Math.max(2, Math.floor((height - (roomH * 2 + 4)) / 2));

    for (let row = 0; row < 2; row += 1) {
        for (let col = 0; col < 3; col += 1) {
            rooms.push({
                x: startX + col * (roomW + 3),
                y: startY + row * (roomH + 4),
                w: roomW,
                h: roomH,
            });
        }
    }

    return rooms;
}

export function generateDungeon(level = 1, rng = Math.random) {
    const safeLevel = Math.max(1, Math.floor(level));
    const width = 41 + Math.min(16, (safeLevel - 1) * 2);
    const height = 31 + Math.min(10, Math.floor((safeLevel - 1) / 2) * 2);
    const roomTarget = 7 + Math.min(6, safeLevel);

    let rooms = [];
    for (let attempt = 0; attempt < 8; attempt += 1) {
        const candidate = tryBuildRooms(width, height, roomTarget, rng);
        if (candidate.length > rooms.length) {
            rooms = candidate;
        }
        if (rooms.length >= roomTarget) {
            break;
        }
    }

    if (rooms.length < 5) {
        rooms = fallbackRooms(width, height);
    }

    const grid = Array.from({ length: height }, () => Array(width).fill(TILE.WALL));

    const carveRect = (x, y, w, h) => {
        for (let ty = y; ty < y + h; ty += 1) {
            for (let tx = x; tx < x + w; tx += 1) {
                if (tx <= 0 || ty <= 0 || tx >= width - 1 || ty >= height - 1) {
                    continue;
                }
                grid[ty][tx] = rng() < 0.16 ? TILE.FLOOR_ALT : TILE.FLOOR;
            }
        }
    };

    for (const room of rooms) {
        carveRect(room.x, room.y, room.w, room.h);
    }

    const carveCorridor = (from, to) => {
        const minX = Math.min(from.x, to.x);
        const maxX = Math.max(from.x, to.x);
        const minY = Math.min(from.y, to.y);
        const maxY = Math.max(from.y, to.y);

        // Two-tile corridors keep movement comfortable on touch screens.
        carveRect(minX, from.y, maxX - minX + 1, 2);
        carveRect(to.x, minY, 2, maxY - minY + 1);
    };

    for (let i = 1; i < rooms.length; i += 1) {
        carveCorridor(roomCenter(rooms[i - 1]), roomCenter(rooms[i]));
    }

    // A few loops keep the dungeon from feeling like a single snake corridor.
    for (let i = 0; i < rooms.length - 2; i += 1) {
        if (rng() < 0.34) {
            carveCorridor(roomCenter(rooms[i]), roomCenter(rooms[i + 2]));
        }
    }

    for (let y = 1; y < height - 1; y += 1) {
        for (let x = 1; x < width - 1; x += 1) {
            if (grid[y][x] === TILE.WALL) {
                grid[y][x] = rng() < 0.28 ? TILE.WALL_DARK : TILE.WALL;
            }
        }
    }

    const startRoom = rooms[0];
    const start = roomCenter(startRoom);
    const exitRoom = rooms
        .slice(1)
        .sort((a, b) => roomDistance(roomCenter(b), start) - roomDistance(roomCenter(a), start))[0] || rooms[rooms.length - 1];
    const exit = roomCenter(exitRoom);

    const keyCandidates = rooms.filter((room) => room !== startRoom && room !== exitRoom);
    const keyRoom = (keyCandidates.length > 0 ? keyCandidates : rooms.slice(1))
        .sort((a, b) => {
            const aCenter = roomCenter(a);
            const bCenter = roomCenter(b);
            const aScore = Math.min(roomDistance(aCenter, start), roomDistance(aCenter, exit));
            const bScore = Math.min(roomDistance(bCenter, start), roomDistance(bCenter, exit));
            return bScore - aScore;
        })[0] || startRoom;
    const key = roomCenter(keyRoom);

    return {
        level: safeLevel,
        width,
        height,
        grid,
        rooms,
        startRoom,
        exitRoom,
        keyRoom,
        start,
        exit,
        key,
    };
}

export function isWalkablePoint(grid, x, y) {
    return Boolean(
        grid[y]
        && grid[y][x] !== undefined
        && isWalkableTile(grid[y][x])
    );
}

export function findPath(grid, start, goal) {
    if (!start || !goal) {
        return null;
    }

    const height = grid.length;
    const width = grid[0].length;
    if (!isWalkablePoint(grid, start.x, start.y) || !isWalkablePoint(grid, goal.x, goal.y)) {
        return null;
    }

    if (start.x === goal.x && start.y === goal.y) {
        return [];
    }

    const size = width * height;
    const prev = new Int32Array(size).fill(-1);
    const seen = new Uint8Array(size);
    const queue = new Int32Array(size);
    const startIndex = start.y * width + start.x;
    const goalIndex = goal.y * width + goal.x;
    let head = 0;
    let tail = 0;

    seen[startIndex] = 1;
    queue[tail] = startIndex;
    tail += 1;

    const dirs = [
        [0, -1],
        [0, 1],
        [-1, 0],
        [1, 0],
    ];

    while (head < tail) {
        const current = queue[head];
        head += 1;
        if (current === goalIndex) {
            break;
        }

        const cx = current % width;
        const cy = Math.floor(current / width);

        for (const [dx, dy] of dirs) {
            const nx = cx + dx;
            const ny = cy + dy;
            if (!isWalkablePoint(grid, nx, ny)) {
                continue;
            }
            const index = ny * width + nx;
            if (seen[index]) {
                continue;
            }
            seen[index] = 1;
            prev[index] = current;
            queue[tail] = index;
            tail += 1;
        }
    }

    if (!seen[goalIndex]) {
        return null;
    }

    const path = [];
    let cursor = goalIndex;
    while (cursor !== startIndex && cursor >= 0) {
        path.push({
            x: cursor % width,
            y: Math.floor(cursor / width),
        });
        cursor = prev[cursor];
    }

    path.reverse();
    return path;
}

export function hasLineOfSight(grid, from, to) {
    if (!from || !to) {
        return false;
    }

    let x0 = from.x;
    let y0 = from.y;
    let x1 = to.x;
    let y1 = to.y;

    const dx = Math.abs(x1 - x0);
    const sx = x0 < x1 ? 1 : -1;
    const dy = -Math.abs(y1 - y0);
    const sy = y0 < y1 ? 1 : -1;
    let error = dx + dy;

    while (true) {
        if (!isWalkablePoint(grid, x0, y0)) {
            return false;
        }
        if (x0 === x1 && y0 === y1) {
            return true;
        }
        const doubled = error * 2;
        if (doubled >= dy) {
            error += dy;
            x0 += sx;
        }
        if (doubled <= dx) {
            error += dx;
            y0 += sy;
        }
    }
}

export function randomTileInRoom(room, rng = Math.random, inset = 1) {
    const minX = room.x + inset;
    const maxX = room.x + room.w - 1 - inset;
    const minY = room.y + inset;
    const maxY = room.y + room.h - 1 - inset;

    return {
        x: randInt(rng, Math.min(minX, maxX), Math.max(minX, maxX)),
        y: randInt(rng, Math.min(minY, maxY), Math.max(minY, maxY)),
    };
}
