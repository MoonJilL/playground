/**
 * Dungeon Escape — procedural pixel-art textures.
 *
 * Everything is generated at runtime so the game ships without binary
 * sprites, keeps a consistent palette, and stays far below the asset budget.
 */

const PLAYER = {
    ink: 0x141528,
    steel: 0xd7ddff,
    steelDark: 0x7f88c9,
    teal: 0x4be3c8,
    tealDark: 0x1f9f95,
    armor: 0x5b4bb5,
    armorLight: 0x8170e6,
    armorDark: 0x352a76,
    gold: 0xe6b85c,
};

const ENEMY = {
    ink: 0x10111f,
    slime: 0x2fd39b,
    slimeLight: 0x7cf7c8,
    slimeDark: 0x147a68,
    bone: 0xe8e1cb,
    boneShade: 0xaaa38d,
    hood: 0x513d8f,
    eye: 0xff5f7e,
    brute: 0xa8425f,
    bruteLight: 0xd76a86,
    bruteDark: 0x55213d,
    gold: 0xffc857,
};

function makeGraphics(scene) {
    return scene.make.graphics({ x: 0, y: 0, add: false });
}

function drawFloor(g, ox, oy, variant) {
    const base = variant ? 0x1e2b31 : 0x202136;
    const slab = variant ? 0x273b3e : 0x2a2c4a;
    const light = variant ? 0x35524e : 0x363a5d;

    g.fillStyle(base, 1);
    g.fillRect(ox, oy, 32, 32);

    // Stone slab seam highlights.
    g.fillStyle(slab, 1);
    g.fillRect(ox, oy, 32, 2);
    g.fillRect(ox, oy, 2, 32);
    g.fillStyle(light, 0.8);
    g.fillRect(ox + 2, oy + 2, 28, 2);

    if (variant) {
        // Moss creeping out of the cracks.
        g.fillStyle(0x3d6b56, 1);
        g.fillRect(ox + 5, oy + 12, 6, 3);
        g.fillRect(ox + 19, oy + 21, 8, 3);
        g.fillRect(ox + 12, oy + 26, 4, 3);
        g.fillStyle(0x4f8a6b, 0.8);
        g.fillRect(ox + 6, oy + 12, 3, 2);
        g.fillRect(ox + 21, oy + 21, 3, 2);
    } else {
        // Cracks and chip marks.
        g.fillStyle(0x17182a, 0.9);
        g.fillRect(ox + 22, oy + 7, 2, 9);
        g.fillRect(ox + 24, oy + 15, 4, 2);
        g.fillRect(ox + 7, oy + 23, 7, 2);
        g.fillStyle(0x30334f, 0.65);
        g.fillRect(ox + 9, oy + 8, 4, 2);
        g.fillRect(ox + 15, oy + 17, 3, 2);
    }
}

function drawWall(g, ox, oy, dark) {
    const base = dark ? 0x2a2347 : 0x3a3061;
    const top = dark ? 0x352c5a : 0x4b3d7c;
    const mortar = dark ? 0x1c1734 : 0x241d40;
    const shade = dark ? 0x18132b : 0x1d1735;

    g.fillStyle(base, 1);
    g.fillRect(ox, oy, 32, 32);

    g.fillStyle(top, 1);
    g.fillRect(ox, oy, 32, 4);

    g.fillStyle(mortar, 1);
    g.fillRect(ox, oy + 4, 32, 2);
    g.fillRect(ox, oy + 16, 32, 2);
    g.fillRect(ox, oy + 28, 32, 2);
    g.fillRect(ox + 15, oy + 6, 2, 10);
    g.fillRect(ox + 5, oy + 18, 2, 10);
    g.fillRect(ox + 25, oy + 18, 2, 10);

    g.fillStyle(shade, 1);
    g.fillRect(ox, oy + 30, 32, 2);

    // Chunky brick highlights catch the torchlight.
    g.fillStyle(dark ? 0x57477f : 0x6d58a5, 0.55);
    g.fillRect(ox + 3, oy + 7, 10, 2);
    g.fillRect(ox + 20, oy + 19, 7, 2);
    g.fillRect(ox + 9, oy + 19, 8, 2);
}

function drawPlayer(g, frame) {
    const bob = frame === 2 ? 1 : 0;

    // Boots / legs.
    g.fillStyle(PLAYER.ink, 1);
    g.fillRect(9, 26, 6, 5);
    g.fillRect(18, 26, 6, 5);
    g.fillStyle(PLAYER.armorDark, 1);
    g.fillRect(10, 21 - bob, 5, 6);
    g.fillRect(18, 21 + bob, 5, 6);
    g.fillStyle(PLAYER.gold, 1);
    g.fillRect(8, 19, 17, 3);

    // Torso.
    g.fillStyle(PLAYER.ink, 1);
    g.fillRect(7, 10, 19, 11);
    g.fillStyle(PLAYER.armor, 1);
    g.fillRect(8, 10, 17, 10);
    g.fillStyle(PLAYER.armorLight, 1);
    g.fillRect(9, 11, 5, 7);
    g.fillStyle(PLAYER.armorDark, 1);
    g.fillRect(20, 11, 4, 9);

    // Shoulder guards.
    g.fillStyle(PLAYER.steelDark, 1);
    g.fillRect(5, 10, 4, 5);
    g.fillRect(24, 10, 4, 5);
    g.fillStyle(PLAYER.steel, 1);
    g.fillRect(5, 10, 3, 2);
    g.fillRect(24, 10, 3, 2);

    // Helmet + visor.
    g.fillStyle(PLAYER.ink, 1);
    g.fillRect(9, 3, 15, 9);
    g.fillStyle(PLAYER.steel, 1);
    g.fillRect(10, 4, 13, 7);
    g.fillStyle(PLAYER.steelDark, 1);
    g.fillRect(11, 10, 11, 2);
    g.fillStyle(PLAYER.teal, 1);
    g.fillRect(13, 7, 7, 3);
    g.fillStyle(0xbdfcf2, 1);
    g.fillRect(14, 7, 2, 1);
    g.fillStyle(PLAYER.tealDark, 1);
    g.fillRect(13, 6, 7, 1);

    // Plume.
    g.fillStyle(PLAYER.tealDark, 1);
    g.fillRect(15, 1, 4, 3);
    g.fillStyle(PLAYER.teal, 1);
    g.fillRect(16, 1, 2, 2);
}

function drawSword(g) {
    // Leather-wrapped grip and gold pommel.
    g.fillStyle(PLAYER.ink, 1);
    g.fillRect(0, 4, 11, 5);
    g.fillStyle(0x7a4a2c, 1);
    g.fillRect(1, 4, 8, 3);
    g.fillStyle(0xb97b45, 1);
    g.fillRect(2, 4, 2, 2);
    g.fillStyle(PLAYER.gold, 1);
    g.fillRect(0, 3, 2, 7);

    // Crossguard.
    g.fillStyle(PLAYER.ink, 1);
    g.fillRect(9, 1, 4, 10);
    g.fillStyle(PLAYER.gold, 1);
    g.fillRect(10, 2, 2, 8);

    // Steel blade.
    g.fillStyle(PLAYER.ink, 1);
    g.fillRect(12, 2, 19, 8);
    g.fillStyle(PLAYER.steel, 1);
    g.fillRect(12, 3, 18, 6);
    g.fillStyle(0xffffff, 1);
    g.fillRect(14, 3, 13, 1);
    g.fillStyle(PLAYER.steelDark, 1);
    g.fillRect(13, 7, 12, 1);
    g.fillStyle(PLAYER.teal, 0.85);
    g.fillRect(16, 5, 4, 1);

    // Tapered tip.
    g.fillStyle(PLAYER.ink, 1);
    g.fillTriangle(30, 2, 36, 6, 30, 10);
    g.fillStyle(PLAYER.steel, 1);
    g.fillTriangle(30, 3, 34, 6, 30, 9);
    g.fillStyle(0xffffff, 1);
    g.fillTriangle(31, 3, 33, 6, 31, 6);
}

function drawSlime(g, frame) {
    const squash = frame === 2 ? 1 : 0;
    const top = 5 + squash;
    const bottom = 21;

    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(4, bottom - 2, 20, 3);
    g.fillRect(6, top + 4, 16, 13);
    g.fillRect(8, top, 12, 3);

    g.fillStyle(ENEMY.slimeDark, 1);
    g.fillRect(6, top + 5, 16, 11);
    g.fillStyle(ENEMY.slime, 1);
    g.fillRect(7, top + 4, 14, 10);
    g.fillRect(9, top + 2, 10, 3);
    g.fillStyle(ENEMY.slimeLight, 1);
    g.fillRect(9, top + 4, 6, 2);
    g.fillRect(8, top + 8, 2, 3);

    // Eyes.
    g.fillStyle(0xf5fff8, 1);
    g.fillRect(10, top + 7, 4, 4);
    g.fillRect(17, top + 7, 4, 4);
    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(12, top + 8, 2, 3);
    g.fillRect(17, top + 8, 2, 3);

    // Tiny fangs.
    g.fillStyle(0xf5fff8, 1);
    g.fillRect(12, top + 13, 2, 2);
    g.fillRect(16, top + 13, 2, 2);
}

function drawSkeleton(g, frame) {
    const step = frame === 2 ? 1 : 0;

    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(9, 4, 12, 10);

    // Hood.
    g.fillStyle(ENEMY.hood, 1);
    g.fillRect(7, 2, 16, 7);
    g.fillRect(9, 9, 12, 5);
    g.fillStyle(0x6d55b0, 1);
    g.fillRect(8, 3, 4, 2);

    // Skull.
    g.fillStyle(ENEMY.bone, 1);
    g.fillRect(10, 6, 10, 8);
    g.fillStyle(ENEMY.boneShade, 1);
    g.fillRect(11, 12, 8, 2);
    g.fillStyle(ENEMY.eye, 1);
    g.fillRect(12, 9, 2, 2);
    g.fillRect(17, 9, 2, 2);
    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(14, 12, 2, 1);

    // Ribs / cloak.
    g.fillStyle(0x3e2f6b, 1);
    g.fillRect(8, 15, 12, 9);
    g.fillStyle(ENEMY.bone, 1);
    g.fillRect(10, 16, 8, 2);
    g.fillRect(10, 19, 8, 2);
    g.fillRect(10, 22, 8, 2);
    g.fillStyle(ENEMY.hood, 1);
    g.fillRect(7, 16, 2, 9);
    g.fillRect(19, 16, 2, 9);

    // Legs.
    g.fillStyle(ENEMY.bone, 1);
    g.fillRect(10, 25, 3, 7 - step);
    g.fillRect(17, 25, 3, 6 + step);
    g.fillStyle(ENEMY.boneShade, 1);
    g.fillRect(9, 31 - step, 4, 2);
    g.fillRect(17, 30 + step, 4, 2);
}

function drawBrute(g) {
    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(6, 6, 28, 30);

    // Horned helm.
    g.fillStyle(ENEMY.bruteDark, 1);
    g.fillRect(9, 2, 22, 12);
    g.fillStyle(ENEMY.brute, 1);
    g.fillRect(11, 4, 18, 9);
    g.fillStyle(ENEMY.gold, 1);
    g.fillRect(5, 2, 3, 7);
    g.fillRect(32, 2, 3, 7);
    g.fillStyle(ENEMY.eye, 1);
    g.fillRect(14, 8, 4, 3);
    g.fillRect(23, 8, 4, 3);

    // Armored torso.
    g.fillStyle(ENEMY.bruteDark, 1);
    g.fillRect(8, 15, 24, 16);
    g.fillStyle(ENEMY.brute, 1);
    g.fillRect(10, 16, 20, 14);
    g.fillStyle(ENEMY.bruteLight, 1);
    g.fillRect(12, 17, 5, 10);
    g.fillStyle(ENEMY.gold, 1);
    g.fillRect(9, 29, 22, 3);
    g.fillRect(18, 16, 4, 14);

    // Arms and boots.
    g.fillStyle(ENEMY.bruteDark, 1);
    g.fillRect(3, 17, 6, 13);
    g.fillRect(31, 17, 6, 13);
    g.fillStyle(ENEMY.brute, 1);
    g.fillRect(4, 18, 4, 9);
    g.fillRect(32, 18, 4, 9);
    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(9, 34, 8, 6);
    g.fillRect(23, 34, 8, 6);
}

function drawKey(g) {
    g.fillStyle(0x6b4715, 1);
    g.fillRect(2, 3, 9, 9);
    g.fillRect(9, 6, 15, 4);
    g.fillStyle(ENEMY.gold, 1);
    g.fillRect(3, 4, 7, 7);
    g.fillRect(10, 7, 12, 2);
    g.fillRect(18, 9, 2, 4);
    g.fillRect(22, 9, 2, 3);
    g.fillStyle(0xfff0b0, 1);
    g.fillRect(4, 5, 3, 2);
    g.fillRect(4, 8, 2, 2);
    g.fillRect(11, 7, 5, 1);
    g.fillStyle(0x6b4715, 1);
    g.fillRect(5, 6, 2, 2);
}

function drawCoin(g) {
    g.fillStyle(0x6b4715, 1);
    g.fillCircle(8, 8, 7);
    g.fillStyle(ENEMY.gold, 1);
    g.fillCircle(8, 8, 5);
    g.fillStyle(0xfff0b0, 1);
    g.fillRect(5, 4, 3, 2);
    g.fillRect(4, 7, 2, 3);
    g.fillStyle(0xc98d2f, 1);
    g.fillRect(10, 9, 2, 2);
}

function drawGem(g) {
    g.fillStyle(0x10172b, 1);
    g.fillTriangle(9, 1, 17, 8, 9, 18);
    g.fillTriangle(9, 1, 1, 8, 9, 18);
    g.fillStyle(0x4be3c8, 1);
    g.fillTriangle(9, 3, 15, 9, 9, 15);
    g.fillTriangle(9, 3, 3, 9, 9, 15);
    g.fillStyle(0x9b7bff, 1);
    g.fillTriangle(9, 3, 3, 9, 9, 10);
    g.fillStyle(0xd8fffa, 1);
    g.fillRect(7, 5, 2, 3);
}

function drawPotion(g) {
    g.fillStyle(ENEMY.ink, 1);
    g.fillRect(7, 2, 6, 4);
    g.fillRect(5, 6, 10, 4);
    g.fillRect(3, 10, 14, 14);
    g.fillStyle(0xd9e7ff, 1);
    g.fillRect(6, 7, 8, 3);
    g.fillRect(4, 11, 12, 3);
    g.fillStyle(0xd94b6a, 1);
    g.fillRect(4, 14, 12, 9);
    g.fillStyle(0xff7c8f, 1);
    g.fillRect(5, 14, 4, 6);
    g.fillStyle(0xffd6dd, 1);
    g.fillRect(6, 15, 2, 2);
    g.fillStyle(0x6b4715, 1);
    g.fillRect(7, 1, 4, 2);
}

function drawChest(g, open) {
    g.fillStyle(0x321f1f, 1);
    g.fillRect(2, 9, 26, 15);
    g.fillStyle(0x7a4a2c, 1);
    g.fillRect(3, 11, 24, 12);
    g.fillStyle(0x9c6338, 1);
    g.fillRect(4, 12, 22, 3);
    g.fillStyle(0xe6b85c, 1);
    g.fillRect(3, 15, 24, 2);
    g.fillRect(12, 11, 3, 12);
    g.fillStyle(0x5a331d, 1);
    g.fillRect(2, 22, 26, 3);

    if (open) {
        g.fillStyle(0x321f1f, 1);
        g.fillRect(2, 1, 26, 5);
        g.fillStyle(0x7a4a2c, 1);
        g.fillRect(3, 2, 24, 3);
        g.fillStyle(0xfff0b0, 0.9);
        g.fillRect(6, 6, 16, 4);
        g.fillStyle(0xffd166, 1);
        g.fillRect(9, 7, 10, 2);
    } else {
        g.fillStyle(0xe6b85c, 1);
        g.fillRect(11, 16, 5, 5);
        g.fillStyle(0x3a2418, 1);
        g.fillRect(13, 18, 2, 2);
    }
}

function drawPortal(g) {
    // Outer stone arch.
    g.fillStyle(0x141528, 1);
    g.fillRect(2, 6, 44, 56);
    g.fillStyle(0x4a3f7a, 1);
    g.fillRect(4, 8, 40, 54);
    g.fillStyle(0x2c2550, 1);
    g.fillRect(8, 12, 32, 46);
    g.fillStyle(0x5f52a0, 1);
    g.fillRect(5, 9, 4, 50);
    g.fillRect(39, 9, 4, 50);
    g.fillRect(9, 8, 30, 4);

    // Rune portal.
    g.fillStyle(0x07111f, 1);
    g.fillRect(11, 16, 26, 38);
    g.fillStyle(0x153c4b, 1);
    g.fillRect(13, 18, 22, 34);
    g.fillStyle(0x1d6b74, 0.9);
    g.fillRect(16, 21, 16, 28);
    g.fillStyle(0x53e6d0, 0.85);
    g.fillRect(20, 24, 3, 18);
    g.fillRect(25, 22, 2, 22);
    g.fillStyle(0x9b7bff, 0.8);
    g.fillRect(23, 27, 2, 2);
    g.fillRect(18, 31, 2, 2);
    g.fillRect(28, 34, 2, 2);

    // Steps.
    g.fillStyle(0x3a3061, 1);
    g.fillRect(0, 60, 48, 4);
    g.fillStyle(0x5a4b91, 1);
    g.fillRect(3, 58, 42, 3);
}

function drawTorch(g) {
    g.fillStyle(0x1b1730, 1);
    g.fillRect(7, 12, 4, 16);
    g.fillStyle(0x6b4715, 1);
    g.fillRect(6, 12, 6, 4);
    g.fillStyle(0x3a2a20, 1);
    g.fillRect(5, 10, 8, 3);
    g.fillStyle(0xff8a3d, 1);
    g.fillRect(6, 3, 6, 7);
    g.fillRect(4, 6, 10, 4);
    g.fillStyle(0xffd166, 1);
    g.fillRect(7, 2, 4, 6);
    g.fillRect(6, 5, 6, 3);
    g.fillStyle(0xfff3b0, 1);
    g.fillRect(8, 2, 2, 3);
}

function drawShadow(g) {
    g.fillStyle(0x000000, 0.32);
    g.fillRect(4, 2, 20, 8);
    g.fillRect(2, 4, 24, 4);
    g.fillStyle(0x000000, 0.18);
    g.fillRect(6, 0, 16, 10);
}

function drawSpark(g) {
    g.fillStyle(0xffffff, 1);
    g.fillRect(2, 0, 4, 8);
    g.fillRect(0, 2, 8, 4);
}

function drawSlash(g) {
    g.lineStyle(6, 0x9bfff0, 0.95);
    g.beginPath();
    g.arc(32, 32, 23, -Math.PI * 0.55, Math.PI * 0.55, false);
    g.strokePath();
    g.lineStyle(3, 0xffffff, 0.9);
    g.beginPath();
    g.arc(32, 32, 18, -Math.PI * 0.45, Math.PI * 0.45, false);
    g.strokePath();
    g.lineStyle(2, 0x6a55ff, 0.75);
    g.beginPath();
    g.arc(32, 32, 27, -Math.PI * 0.6, Math.PI * 0.6, false);
    g.strokePath();
}

function drawSpikes(g) {
    // Trap plate.
    g.fillStyle(0x10111f, 1);
    g.fillRect(2, 17, 28, 6);
    g.fillStyle(0x3a3061, 1);
    g.fillRect(3, 17, 26, 4);
    g.fillStyle(0x241d40, 1);
    g.fillRect(4, 21, 24, 2);

    for (let i = 0; i < 4; i += 1) {
        const x = 4 + i * 7;
        g.fillStyle(0x141528, 1);
        g.fillTriangle(x, 19, x + 6, 19, x + 3, 2);
        g.fillStyle(0xb9c3ef, 1);
        g.fillTriangle(x + 1, 18, x + 5, 18, x + 3, 4);
        g.fillStyle(0x6f7bb8, 1);
        g.fillTriangle(x + 3, 18, x + 5, 18, x + 3, 4);
        g.fillStyle(0xfff0b0, 1);
        g.fillRect(x + 2, 6, 1, 3);
    }
}

function drawGlow(scene) {
    if (scene.textures.exists('dungeon-glow')) {
        return;
    }

    const texture = scene.textures.createCanvas('dungeon-glow', 128, 128);
    if (!texture) {
        return;
    }
    const ctx = texture.getContext();
    const gradient = ctx.createRadialGradient(64, 64, 2, 64, 64, 64);
    gradient.addColorStop(0, 'rgba(255,255,255,0.95)');
    gradient.addColorStop(0.3, 'rgba(255,255,255,0.5)');
    gradient.addColorStop(0.7, 'rgba(255,255,255,0.12)');
    gradient.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 128, 128);
    texture.refresh();
}

export function createDungeonTextures(scene) {
    if (scene.textures.exists('dungeon-tiles')) {
        return;
    }

    const g = makeGraphics(scene);

    // 4-tile tileset: floor, mossy floor, wall, dark wall.
    drawFloor(g, 0, 0, false);
    drawFloor(g, 32, 0, true);
    drawWall(g, 64, 0, false);
    drawWall(g, 96, 0, true);
    g.generateTexture('dungeon-tiles', 128, 32);
    g.clear();

    // Player walk cycle.
    drawPlayer(g, 1);
    g.generateTexture('dungeon-player', 32, 32);
    g.clear();
    drawPlayer(g, 2);
    g.generateTexture('dungeon-player-2', 32, 32);
    g.clear();

    // Sword used by the character-anchored attack animation.
    drawSword(g);
    g.generateTexture('dungeon-sword', 36, 12);
    g.clear();

    drawSlime(g, 1);
    g.generateTexture('dungeon-slime', 28, 24);
    g.clear();
    drawSlime(g, 2);
    g.generateTexture('dungeon-slime-2', 28, 24);
    g.clear();

    drawSkeleton(g, 1);
    g.generateTexture('dungeon-skeleton', 28, 36);
    g.clear();
    drawSkeleton(g, 2);
    g.generateTexture('dungeon-skeleton-2', 28, 36);
    g.clear();

    drawBrute(g);
    g.generateTexture('dungeon-brute', 40, 44);
    g.clear();

    drawKey(g);
    g.generateTexture('dungeon-key', 26, 18);
    g.clear();

    drawCoin(g);
    g.generateTexture('dungeon-coin', 16, 16);
    g.clear();

    drawGem(g);
    g.generateTexture('dungeon-gem', 18, 20);
    g.clear();

    drawPotion(g);
    g.generateTexture('dungeon-potion', 18, 26);
    g.clear();

    drawChest(g, false);
    g.generateTexture('dungeon-chest', 30, 26);
    g.clear();

    drawChest(g, true);
    g.generateTexture('dungeon-chest-open', 30, 30);
    g.clear();

    drawPortal(g);
    g.generateTexture('dungeon-portal', 48, 64);
    g.clear();

    drawTorch(g);
    g.generateTexture('dungeon-torch', 18, 30);
    g.clear();

    drawShadow(g);
    g.generateTexture('dungeon-shadow', 28, 12);
    g.clear();

    drawSpark(g);
    g.generateTexture('dungeon-spark', 8, 8);
    g.clear();

    drawSlash(g);
    g.generateTexture('dungeon-slash', 64, 64);
    g.clear();

    drawSpikes(g);
    g.generateTexture('dungeon-spikes', 32, 24);
    g.clear();

    g.destroy();

    drawGlow(scene);
}
