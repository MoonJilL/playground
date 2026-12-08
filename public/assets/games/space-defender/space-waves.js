/**
 * Space Defender — enemy, power-up, and wave definitions.
 *
 * Pure data/math only. Kept separate from the Phaser scene so wave pacing can
 * be tuned and inspected without touching rendering or lifecycle code.
 */

export const ENEMY_TYPES = Object.freeze({
    grunt: Object.freeze({
        label: 'Raider',
        texture: 'sd-enemy-grunt',
        hp: 1,
        points: 10,
        speed: [96, 128],
        sway: [24, 54],
        swaySpeed: [1.5, 2.6],
        fire: [2450, 4150],
        fireSpeed: 215,
        body: [20, 16],
        spark: 'orange',
        scoreColor: '#ffb08a',
        dropChance: 0.1,
    }),
    fast: Object.freeze({
        label: 'Darter',
        texture: 'sd-enemy-fast',
        hp: 1,
        points: 15,
        speed: [212, 258],
        sway: [48, 86],
        swaySpeed: [3.1, 4.6],
        fire: null,
        fireSpeed: 0,
        body: [14, 18],
        spark: 'magenta',
        scoreColor: '#e8a8ff',
        dropChance: 0.13,
    }),
    tank: Object.freeze({
        label: 'Bulwark',
        texture: 'sd-enemy-tank',
        hp: 3,
        points: 35,
        speed: [50, 68],
        sway: [8, 22],
        swaySpeed: [0.8, 1.4],
        fire: [1850, 2650],
        fireSpeed: 185,
        body: [36, 28],
        spark: 'gold',
        scoreColor: '#ffe08a',
        dropChance: 0.26,
        spread: true,
    }),
});

export const POWER_DEFS = Object.freeze({
    rapid: Object.freeze({
        label: 'Rapid Fire',
        short: 'Rapid',
        durationMs: 9000,
        color: '#ffd166',
    }),
    spread: Object.freeze({
        label: 'Spread Shot',
        short: 'Spread',
        durationMs: 10000,
        color: '#20d9e8',
    }),
    shield: Object.freeze({
        label: 'Shield',
        short: 'Shield',
        durationMs: 8000,
        color: '#8fb4ff',
    }),
});

export const POWER_ORDER = Object.freeze(['rapid', 'spread', 'shield']);

export const WAVE_INTERMISSION_MS = 1800;

function shuffle(list) {
    const copy = list.slice();
    for (let index = copy.length - 1; index > 0; index -= 1) {
        const swap = Math.floor(Math.random() * (index + 1));
        [copy[index], copy[swap]] = [copy[swap], copy[index]];
    }
    return copy;
}

/**
 * Build a deterministic-size wave with rising pressure but capped concurrency.
 *
 * @param {number} wave 1-based wave number.
 * @returns {{
 *   wave: number,
 *   count: number,
 *   queue: string[],
 *   spawnIntervalMs: number,
 *   speedScale: number,
 *   fireScale: number,
 *   bonus: number,
 *   tankHp: number,
 * }}
 */
export function buildWave(wave) {
    const level = Math.max(1, Math.floor(Number(wave) || 1));
    const count = Math.min(30, 6 + level * 2);
    const tankCount = Math.min(4, Math.floor(level / 2));
    const fastCount = Math.min(12, 2 + Math.floor((level - 1) / 2));
    const gruntCount = Math.max(1, count - tankCount - fastCount);
    const queue = [];

    for (let index = 0; index < tankCount; index += 1) {
        queue.push('tank');
    }
    for (let index = 0; index < fastCount; index += 1) {
        queue.push('fast');
    }
    for (let index = 0; index < gruntCount; index += 1) {
        queue.push('grunt');
    }

    return {
        wave: level,
        count,
        queue: shuffle(queue),
        spawnIntervalMs: Math.max(300, 780 - level * 26),
        speedScale: Math.min(1.85, 1 + (level - 1) * 0.055),
        fireScale: Math.max(0.42, 1 - (level - 1) * 0.045),
        bonus: 50 * level,
        tankHp: Math.min(8, 3 + Math.floor((level - 1) / 4)),
    };
}

/**
 * @param {() => number} random
 * @returns {'rapid'|'spread'|'shield'}
 */
export function rollPowerUpType(random = Math.random) {
    const roll = random();
    if (roll < 0.38) {
        return 'rapid';
    }
    if (roll < 0.76) {
        return 'spread';
    }
    return 'shield';
}
