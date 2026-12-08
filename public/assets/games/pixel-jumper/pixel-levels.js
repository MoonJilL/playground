/**
 * Pixel Jumper — stage definitions, themes, and deterministic collectible layout.
 *
 * Coordinates are world pixels. Platforms use top-left `x`/`y` + `w`/`h`;
 * entities use bottom-center anchors (feet on the platform top).
 */

export const PIXEL_STAGE_COUNT = 5;
export const PIXEL_GROUND_Y = 464;

const THEMES = [
    {
        name: 'Sunrise Steps',
        subtitle: 'Warm up your boots and chase the dawn.',
        skyTop: 0x1b1f45,
        skyMid: 0x5a3f86,
        skyBottom: 0xf2a35c,
        orb: 0xffd28a,
        orbGlow: 0xff9e5e,
        orbX: 720,
        orbY: 128,
        orbRadius: 34,
        starAlpha: 0.16,
        mountainFar: 0x3b356e,
        mountainNear: 0x2a2758,
        ruins: 0x221f4a,
        cloud: 0xf7c6a3,
        cloudAlpha: 0.24,
        topTint: 0x8ef0c1,
        stoneTint: 0xffffff,
        accent: '#8ef0c1',
        accentSoft: 'rgba(142, 240, 193, 0.2)',
    },
    {
        name: 'Ruined Arches',
        subtitle: 'Leap the broken arches and keep climbing.',
        skyTop: 0x142a4c,
        skyMid: 0x245d75,
        skyBottom: 0x67d6bf,
        orb: 0xfff0b8,
        orbGlow: 0x74e7cf,
        orbX: 760,
        orbY: 104,
        orbRadius: 30,
        starAlpha: 0.1,
        mountainFar: 0x27476e,
        mountainNear: 0x1b3558,
        ruins: 0x122742,
        cloud: 0xbef7e8,
        cloudAlpha: 0.2,
        topTint: 0x62e6b6,
        stoneTint: 0xdfe9ff,
        accent: '#62e6b6',
        accentSoft: 'rgba(98, 230, 182, 0.2)',
    },
    {
        name: 'Twilight Cliffs',
        subtitle: 'The wind is rising. Watch the moving stones.',
        skyTop: 0x2a1550,
        skyMid: 0x7a3374,
        skyBottom: 0xf07aa8,
        orb: 0xffd6ef,
        orbGlow: 0xff86c1,
        orbX: 690,
        orbY: 94,
        orbRadius: 32,
        starAlpha: 0.2,
        mountainFar: 0x533278,
        mountainNear: 0x3a235f,
        ruins: 0x2a1848,
        cloud: 0xffc9df,
        cloudAlpha: 0.2,
        topTint: 0xffc2e8,
        stoneTint: 0xf2e4ff,
        accent: '#ff9ed8',
        accentSoft: 'rgba(255, 158, 216, 0.2)',
    },
    {
        name: 'Storm Run',
        subtitle: 'Cross the thunderline before the storm breaks.',
        skyTop: 0x0b1026,
        skyMid: 0x242b52,
        skyBottom: 0x46537d,
        orb: 0xbcd1ff,
        orbGlow: 0x6d8fff,
        orbX: 780,
        orbY: 88,
        orbRadius: 26,
        starAlpha: 0.26,
        mountainFar: 0x232c50,
        mountainNear: 0x18203d,
        ruins: 0x10162c,
        cloud: 0x9fb4e8,
        cloudAlpha: 0.26,
        topTint: 0x7dd3fc,
        stoneTint: 0xd7e2ff,
        accent: '#7dd3fc',
        accentSoft: 'rgba(125, 211, 252, 0.2)',
    },
    {
        name: 'Sky Citadel',
        subtitle: 'The final ascent. Reach the citadel gate.',
        skyTop: 0x080a1e,
        skyMid: 0x261a52,
        skyBottom: 0x44348a,
        orb: 0xf0f3ff,
        orbGlow: 0x9fa8ff,
        orbX: 730,
        orbY: 82,
        orbRadius: 30,
        starAlpha: 0.38,
        mountainFar: 0x1e2450,
        mountainNear: 0x141838,
        ruins: 0x0c0f24,
        cloud: 0xc7d2ff,
        cloudAlpha: 0.18,
        topTint: 0xffd166,
        stoneTint: 0xffffff,
        accent: '#ffd166',
        accentSoft: 'rgba(255, 209, 102, 0.2)',
    },
];

const STAGE_BLUEPRINTS = [
    {
        width: 4400,
        grounds: [[0, 820], [940, 640], [1700, 700], [2540, 560], [3240, 1160]],
        platforms: [
            [600, 368, 150], [790, 312, 120], [1050, 352, 150], [1250, 296, 130],
            [1460, 344, 140], [1740, 368, 160], [1960, 304, 140], [2180, 352, 140],
            [2370, 368, 140], [2660, 368, 150], [2880, 304, 130], [3090, 352, 140],
            [3400, 344, 160], [3640, 288, 130], [3870, 344, 150],
        ],
        movers: [],
        spikes: [],
        saws: [],
        enemies: [
            [1200, 980, 1560], [2760, 2560, 3080],
        ],
        checkpoints: [2600],
        goalX: 4280,
    },
    {
        width: 5000,
        grounds: [[0, 720], [870, 510], [1620, 480], [2240, 500], [2870, 550], [3600, 1400]],
        platforms: [
            [540, 352, 150], [760, 296, 120], [930, 336, 150], [1150, 288, 130],
            [1740, 328, 150], [1960, 272, 130], [2320, 344, 150], [2520, 288, 130],
            [2960, 336, 150], [3180, 280, 130], [3460, 336, 150], [3760, 328, 160],
            [4000, 280, 130], [4240, 336, 150], [4500, 304, 130],
        ],
        movers: [
            [1390, 1524, 400, 96, 70],
        ],
        spikes: [[1880, 64], [3120, 64]],
        saws: [],
        enemies: [
            [1120, 890, 1360], [2440, 2260, 2720], [3000, 2890, 3400], [3800, 3620, 4300],
        ],
        checkpoints: [2280],
        goalX: 4900,
    },
    {
        width: 5600,
        grounds: [[0, 640], [810, 430], [1440, 420], [2040, 420], [2680, 440], [3300, 420], [3920, 480], [4580, 1020]],
        platforms: [
            [480, 352, 140], [660, 296, 120], [900, 336, 140], [1080, 280, 120],
            [1520, 336, 140], [1720, 280, 120], [2120, 344, 150], [2320, 288, 130],
            [2760, 336, 150], [2960, 280, 130], [3380, 344, 150], [3600, 288, 130],
            [4000, 336, 150], [4200, 280, 130], [4650, 336, 150], [4880, 288, 130],
            [5100, 344, 150], [5350, 300, 130],
        ],
        movers: [
            [1248, 1344, 400, 96, 62], [2468, 2584, 390, 96, 74],
        ],
        spikes: [[1680, 64], [2860, 96], [4180, 64]],
        saws: [
            [2060, 2420, 380, 95], [5000, 5380, 400, 110],
        ],
        enemies: [
            [1000, 830, 1220], [1500, 1460, 1840], [2200, 2060, 2440],
            [3450, 3320, 3700], [4050, 3940, 4380],
        ],
        checkpoints: [2100, 3960],
        goalX: 5480,
    },
    {
        width: 6200,
        grounds: [[0, 560], [720, 400], [1340, 380], [1920, 380], [2540, 420], [3160, 400], [3800, 440], [4440, 460], [5080, 1120]],
        platforms: [
            [440, 344, 140], [620, 288, 120], [850, 336, 140], [1030, 280, 120],
            [1450, 336, 140], [1650, 280, 120], [2040, 344, 140], [2220, 288, 120],
            [2640, 336, 140], [2840, 280, 120], [3260, 344, 140], [3460, 288, 120],
            [3900, 336, 140], [4100, 280, 120], [4540, 344, 140], [4740, 288, 120],
            [5180, 336, 150], [5420, 280, 130], [5660, 344, 140], [5900, 300, 130],
        ],
        movers: [
            [1128, 1244, 400, 96, 72], [1728, 1824, 390, 96, 66],
            [2308, 2444, 400, 96, 82], [3568, 3704, 380, 96, 88],
        ],
        spikes: [[1590, 64], [2760, 96], [4050, 64], [4700, 64]],
        saws: [
            [1360, 1680, 370, 110], [2320, 2520, 380, 90], [5500, 5900, 410, 120],
        ],
        enemies: [
            [900, 740, 1100], [1500, 1360, 1700], [2700, 2560, 2940],
            [4000, 3820, 4220], [4600, 4460, 4880], [5350, 5100, 5600],
        ],
        checkpoints: [2000, 3860, 5150],
        goalX: 6080,
    },
    {
        width: 6800,
        grounds: [[0, 600], [770, 410], [1410, 410], [2030, 410], [2690, 410], [3320, 420], [3980, 420], [4620, 440], [5320, 1480]],
        platforms: [
            [480, 344, 140], [660, 288, 120], [910, 336, 140], [1090, 280, 120],
            [1500, 336, 140], [1700, 280, 120], [2120, 344, 140], [2320, 288, 120],
            [2780, 336, 140], [2980, 280, 120], [3420, 344, 140], [3620, 288, 120],
            [3830, 368, 110],
            [4070, 336, 140], [4270, 280, 120], [4470, 368, 100],
            [4720, 344, 140], [4940, 288, 120],
            [5400, 336, 150], [5640, 280, 130], [5880, 344, 150], [6140, 288, 130],
            [6400, 336, 140],
        ],
        movers: [
            [1188, 1314, 398, 96, 80], [1828, 1934, 388, 96, 72],
            [2448, 2594, 400, 96, 92], [3108, 3224, 384, 96, 84],
            [5068, 5224, 396, 96, 96],
        ],
        spikes: [[1650, 96], [2860, 96], [4150, 96], [5800, 96]],
        saws: [
            [2060, 2400, 370, 120], [2840, 3060, 380, 100], [5900, 6400, 408, 140],
        ],
        enemies: [
            [980, 790, 1170], [1580, 1430, 1800], [2200, 2050, 2420],
            [3000, 2710, 3090], [3500, 3340, 3720], [4100, 4000, 4380],
            [4750, 4640, 5040], [5500, 5340, 5780], [6000, 5800, 6400],
        ],
        checkpoints: [2100, 4050, 5400],
        goalX: 6680,
    },
];

function buildCollectibles(stage) {
    const coins = [];
    const hearts = [];

    stage.platforms.forEach((platform, index) => {
        const { x, y, w } = platform;
        coins.push({ x: Math.round(x + w * 0.34), y: y - 24, type: 'coin' });
        coins.push({
            x: Math.round(x + w * 0.68),
            y: y - 24,
            type: index % 3 === 2 ? 'gem' : 'coin',
        });
    });

    // Heart pickups are rare: on average one every 3-4 stages, never more
    // than one per stage, and the spot varies between runs and stages.
    const HEART_DROP_CHANCE = 0.3;
    const heartSpots = stage.platforms.filter((platform, index) => index > 1 && platform.w >= 80);
    if (heartSpots.length > 0 && Math.random() < HEART_DROP_CHANCE) {
        const spot = heartSpots[Math.floor(Math.random() * heartSpots.length)];
        hearts.push({ x: Math.round(spot.x + spot.w / 2), y: spot.y - 42 });
    }

    stage.grounds.forEach((ground, index) => {
        const { x, w } = ground;
        if (w >= 360) {
            coins.push({ x: x + 150, y: PIXEL_GROUND_Y - 26, type: 'coin' });
            coins.push({ x: x + 194, y: PIXEL_GROUND_Y - 26, type: 'coin' });
        }
        if (w >= 500) {
            coins.push({
                x: Math.round(x + w * 0.5),
                y: PIXEL_GROUND_Y - 28,
                type: index % 2 === 1 ? 'gem' : 'coin',
            });
        }
    });

    // A reward in every gap: a coin for short hops, a gem over mover gaps.
    for (let i = 0; i < stage.grounds.length - 1; i += 1) {
        const end = stage.grounds[i].x + stage.grounds[i].w;
        const start = stage.grounds[i + 1].x;
        const gap = start - end;
        const center = Math.round(end + gap / 2);
        coins.push({
            x: center,
            y: gap > 190 ? 336 : 392,
            type: gap > 190 ? 'gem' : 'coin',
        });
    }

    stage.coins = coins;
    stage.hearts = hearts;
}

export function getPixelStage(index) {
    const safeIndex = Math.max(1, Math.min(PIXEL_STAGE_COUNT, Math.floor(index)));
    const blueprint = STAGE_BLUEPRINTS[safeIndex - 1];
    const theme = THEMES[safeIndex - 1];

    const stage = {
        index: safeIndex,
        name: theme.name,
        subtitle: theme.subtitle,
        theme,
        width: blueprint.width,
        groundY: PIXEL_GROUND_Y,
        start: { x: 110, y: PIXEL_GROUND_Y },
        goal: { x: blueprint.goalX, y: PIXEL_GROUND_Y },
        grounds: blueprint.grounds.map(([x, w]) => ({ x, y: PIXEL_GROUND_Y, w, h: 180 })),
        platforms: blueprint.platforms.map(([x, y, w]) => ({ x, y, w, h: 20 })),
        movers: blueprint.movers.map(([x1, x2, y, w, speed]) => ({ x1, x2, y, w, h: 24, speed })),
        spikes: blueprint.spikes.map(([x, w]) => ({ x, y: PIXEL_GROUND_Y, w, h: 16 })),
        saws: blueprint.saws.map(([x1, x2, y, speed]) => ({ x1, x2, y, speed })),
        enemies: blueprint.enemies.map(([x, min, max]) => ({ x, y: PIXEL_GROUND_Y, min, max })),
        checkpoints: blueprint.checkpoints.map((x) => ({ x, y: PIXEL_GROUND_Y })),
        coins: [],
        hearts: [],
    };

    buildCollectibles(stage);
    return stage;
}

/**
 * Lightweight sanity checks used by the local debug suite.
 * Returns an array of human-readable problems (empty = valid).
 */
export function validatePixelStage(stage) {
    const problems = [];
    const inGround = (x) => stage.grounds.some((ground) => x >= ground.x && x <= ground.x + ground.w);

    if (!inGround(stage.start.x)) problems.push('start is not over solid ground');
    if (!inGround(stage.goal.x)) problems.push('goal is not over solid ground');
    stage.checkpoints.forEach((checkpoint, index) => {
        if (!inGround(checkpoint.x)) problems.push(`checkpoint ${index + 1} is not over solid ground`);
    });
    stage.enemies.forEach((enemy, index) => {
        if (!inGround(enemy.x)) problems.push(`enemy ${index + 1} is not over solid ground`);
        if (enemy.min < 0 || enemy.max > stage.width || enemy.min >= enemy.max) {
            problems.push(`enemy ${index + 1} has an invalid patrol range`);
        }
    });

    for (let i = 0; i < stage.grounds.length - 1; i += 1) {
        const ground = stage.grounds[i];
        const next = stage.grounds[i + 1];
        const gap = next.x - (ground.x + ground.w);
        if (gap > 200 && stage.movers.length === 0) {
            problems.push(`gap ${i + 1} is ${gap}px with no moving platform`);
        }
    }

    return problems;
}
