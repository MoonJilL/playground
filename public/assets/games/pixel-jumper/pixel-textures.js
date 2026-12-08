/**
 * Pixel Jumper — procedural pixel art and generated backgrounds.
 *
 * No binary assets: every texture is drawn once at boot (or per stage for the
 * sky) with Phaser Graphics / Canvas textures.
 */

const HERO = {
    ink: 0x17122b,
    hood: 0x6d4bd1,
    hoodHi: 0x9a7bff,
    hoodShade: 0x4b2fa0,
    visor: 0x67e8f9,
    visorHi: 0xc8fbff,
    visorHurt: 0xff8fab,
    scarf: 0xffb454,
    scarfShade: 0xd9822b,
    body: 0x2e2858,
    bodyHi: 0x443a7d,
    gold: 0xffd166,
    boot: 0x1c1733,
};

const BUG = {
    ink: 0x1a1224,
    shell: 0xe05b4f,
    shellHi: 0xff9a72,
    shellDark: 0x91302f,
    body: 0xb8443c,
    eye: 0xfff3d6,
    pupil: 0x24162b,
    leg: 0x3a2230,
};

function graphics(scene) {
    return scene.make.graphics({ x: 0, y: 0, add: false });
}

function resetGraphics(g) {
    g.clear();
    return g;
}

function generate(g, key, width, height) {
    g.generateTexture(key, width, height);
    g.clear();
}

function drawHero(g, frame) {
    resetGraphics(g);

    let bob = 0;
    let headX = 0;
    let headY = 0;
    let scarf = { x: 3, y: 15, w: 6, h: 3 };
    let leftLeg = { x: 9, y: 25, w: 5, h: 6 };
    let rightLeg = { x: 18, y: 25, w: 5, h: 6 };
    let leftArmY = 16;
    let rightArmY = 16;

    switch (frame) {
        case 1:
            bob = -1;
            scarf = { x: 2, y: 14, w: 7, h: 3 };
            leftLeg.y = 24;
            rightLeg.y = 24;
            break;
        case 2:
            leftLeg = { x: 7, y: 26, w: 6, h: 5 };
            rightLeg = { x: 18, y: 24, w: 5, h: 7 };
            leftArmY = 18;
            rightArmY = 14;
            break;
        case 3:
            bob = -1;
            leftLeg = { x: 11, y: 25, w: 5, h: 6 };
            rightLeg = { x: 18, y: 26, w: 6, h: 5 };
            leftArmY = 14;
            rightArmY = 18;
            break;
        case 4:
            leftLeg = { x: 10, y: 24, w: 5, h: 7 };
            rightLeg = { x: 20, y: 26, w: 6, h: 5 };
            leftArmY = 14;
            rightArmY = 18;
            break;
        case 5:
            bob = -1;
            leftLeg = { x: 13, y: 26, w: 6, h: 5 };
            rightLeg = { x: 18, y: 25, w: 5, h: 6 };
            leftArmY = 18;
            rightArmY = 14;
            break;
        case 6:
            bob = -1;
            leftLeg = { x: 10, y: 24, w: 5, h: 4 };
            rightLeg = { x: 18, y: 24, w: 5, h: 4 };
            scarf = { x: 3, y: 10, w: 6, h: 3 };
            leftArmY = 13;
            rightArmY = 13;
            break;
        case 7:
            leftLeg = { x: 8, y: 25, w: 6, h: 6 };
            rightLeg = { x: 19, y: 25, w: 6, h: 6 };
            scarf = { x: 2, y: 18, w: 7, h: 3 };
            leftArmY = 17;
            rightArmY = 17;
            break;
        case 8:
            headX = 2;
            headY = 1;
            bob = 1;
            scarf = { x: 2, y: 16, w: 7, h: 3 };
            leftLeg = { x: 7, y: 25, w: 5, h: 5 };
            rightLeg = { x: 20, y: 24, w: 5, h: 6 };
            leftArmY = 13;
            rightArmY = 19;
            break;
        default:
            break;
    }

    // Scarf tails behind the body.
    g.fillStyle(HERO.scarfShade, 1);
    g.fillRect(scarf.x, scarf.y + 2, scarf.w, scarf.h);
    g.fillStyle(HERO.scarf, 1);
    g.fillRect(scarf.x, scarf.y, scarf.w, scarf.h);
    g.fillStyle(0xffd9a1, 0.75);
    g.fillRect(scarf.x + 1, scarf.y, Math.max(1, scarf.w - 2), 1);

    // Legs.
    [leftLeg, rightLeg].forEach((leg) => {
        g.fillStyle(HERO.ink, 1);
        g.fillRect(leg.x - 1, leg.y - 1, leg.w + 2, leg.h + 2);
        g.fillStyle(HERO.body, 1);
        g.fillRect(leg.x, leg.y, leg.w, leg.h);
        g.fillStyle(HERO.boot, 1);
        g.fillRect(leg.x, leg.y + leg.h - 3, leg.w, 3);
        g.fillStyle(HERO.gold, 0.85);
        g.fillRect(leg.x, leg.y + leg.h - 4, leg.w, 1);
    });

    // Back arm.
    g.fillStyle(HERO.ink, 1);
    g.fillRect(6, leftArmY + bob, 4, 7);
    g.fillStyle(HERO.hoodShade, 1);
    g.fillRect(7, leftArmY + bob + 1, 2, 5);

    // Torso.
    g.fillStyle(HERO.ink, 1);
    g.fillRect(8, 13 + bob, 16, 12);
    g.fillStyle(HERO.body, 1);
    g.fillRect(9, 14 + bob, 14, 10);
    g.fillStyle(HERO.bodyHi, 1);
    g.fillRect(10, 15 + bob, 4, 5);
    g.fillStyle(HERO.gold, 1);
    g.fillRect(9, 22 + bob, 14, 2);
    g.fillStyle(HERO.ink, 1);
    g.fillRect(15, 22 + bob, 3, 2);

    // Front arm.
    g.fillStyle(HERO.ink, 1);
    g.fillRect(23, rightArmY + bob, 4, 7);
    g.fillStyle(HERO.hood, 1);
    g.fillRect(24, rightArmY + bob + 1, 2, 5);

    // Hood + visor.
    g.fillStyle(HERO.ink, 1);
    g.fillRect(10 + headX, 3 + headY + bob, 14, 11);
    g.fillStyle(HERO.hood, 1);
    g.fillRect(11 + headX, 4 + headY + bob, 12, 9);
    g.fillStyle(HERO.hoodHi, 1);
    g.fillRect(12 + headX, 4 + headY + bob, 8, 2);
    g.fillStyle(HERO.hoodShade, 1);
    g.fillRect(21 + headX, 6 + headY + bob, 2, 7);
    g.fillStyle(HERO.gold, 1);
    g.fillRect(22 + headX, 3 + headY + bob, 2, 2);

    g.fillStyle(HERO.ink, 1);
    g.fillRect(13 + headX, 7 + headY + bob, 9, 5);
    g.fillStyle(frame === 8 ? HERO.visorHurt : HERO.visor, 1);
    g.fillRect(14 + headX, 8 + headY + bob, 7, 3);
    g.fillStyle(frame === 8 ? 0xffd4de : HERO.visorHi, 1);
    g.fillRect(15 + headX, 8 + headY + bob, 3, 1);

    // Scarf wrap above the buckle.
    g.fillStyle(HERO.scarf, 1);
    g.fillRect(8, 12 + bob, 15, 2);
    g.fillStyle(HERO.scarfShade, 1);
    g.fillRect(8, 14 + bob, 4, 2);
}

function drawBug(g, frame) {
    resetGraphics(g);
    const step = frame === 1;
    const legXs = step ? [6, 11, 17, 22] : [5, 10, 18, 23];

    g.fillStyle(BUG.ink, 1);
    g.fillRect(4, 6, 20, 11);

    g.fillStyle(BUG.shellDark, 1);
    g.fillRect(5, 8, 18, 7);
    g.fillStyle(BUG.shell, 1);
    g.fillRect(6, 7, 16, 6);
    g.fillStyle(BUG.shellHi, 1);
    g.fillRect(7, 6, 11, 2);
    g.fillRect(9, 10, 3, 2);

    g.fillStyle(BUG.body, 1);
    g.fillRect(5, 12, 18, 3);

    // Eyes on the right-facing head.
    g.fillStyle(BUG.eye, 1);
    g.fillRect(19, 9, 2, 2);
    g.fillRect(22, 9, 2, 2);
    g.fillStyle(BUG.pupil, 1);
    g.fillRect(20, 10, 1, 1);
    g.fillRect(22, 10, 1, 1);

    g.fillStyle(BUG.leg, 1);
    legXs.forEach((x, index) => {
        const lift = step ? (index % 2 === 0 ? 1 : 0) : (index % 2 === 0 ? 0 : 1);
        g.fillRect(x, 16 - lift, 2, 3 + lift);
        g.fillRect(x - 1, 18, 4, 1);
    });
}

function drawCoin(g) {
    resetGraphics(g);
    const dark = 0xb8862b;
    const gold = 0xffd166;
    const light = 0xfff3bf;

    g.fillStyle(dark, 1);
    g.fillRect(3, 1, 6, 1);
    g.fillRect(2, 2, 8, 2);
    g.fillRect(1, 4, 10, 4);
    g.fillRect(2, 8, 8, 2);
    g.fillRect(3, 10, 6, 1);

    g.fillStyle(gold, 1);
    g.fillRect(4, 2, 4, 1);
    g.fillRect(3, 3, 6, 2);
    g.fillRect(2, 5, 8, 2);
    g.fillRect(3, 7, 6, 2);
    g.fillRect(4, 9, 4, 1);

    g.fillStyle(light, 1);
    g.fillRect(4, 3, 2, 2);
    g.fillRect(3, 5, 1, 1);
    g.fillRect(7, 6, 1, 1);
}

function drawGem(g) {
    resetGraphics(g);
    const outline = 0x1a4a63;
    const cyan = 0x3ee0c8;
    const light = 0xa8fff0;
    const deep = 0x1d8f9c;

    g.fillStyle(outline, 1);
    g.fillRect(6, 1, 2, 1);
    g.fillRect(5, 2, 4, 2);
    g.fillRect(3, 4, 8, 3);
    g.fillRect(2, 7, 10, 4);
    g.fillRect(4, 11, 6, 4);
    g.fillRect(6, 15, 2, 1);

    g.fillStyle(cyan, 1);
    g.fillRect(6, 2, 2, 1);
    g.fillRect(5, 3, 4, 2);
    g.fillRect(4, 5, 6, 3);
    g.fillRect(3, 8, 8, 2);
    g.fillRect(5, 10, 4, 3);
    g.fillRect(6, 13, 2, 1);

    g.fillStyle(deep, 1);
    g.fillRect(8, 5, 2, 3);
    g.fillRect(7, 9, 3, 3);
    g.fillStyle(light, 1);
    g.fillRect(5, 5, 2, 2);
    g.fillRect(4, 8, 1, 1);
}

function drawHeart(g) {
    resetGraphics(g);
    const pink = 0xff5f7e;
    const light = 0xffb3c4;
    const ink = 0x4a1830;

    g.fillStyle(ink, 1);
    g.fillRect(2, 3, 4, 2);
    g.fillRect(8, 3, 4, 2);
    g.fillRect(1, 5, 12, 4);
    g.fillRect(3, 9, 8, 2);
    g.fillRect(5, 11, 4, 1);

    g.fillStyle(pink, 1);
    g.fillRect(3, 4, 3, 2);
    g.fillRect(8, 4, 3, 2);
    g.fillRect(2, 5, 10, 3);
    g.fillRect(3, 8, 8, 2);
    g.fillRect(5, 10, 4, 1);

    g.fillStyle(light, 1);
    g.fillRect(3, 5, 2, 2);
    g.fillRect(2, 7, 1, 1);
}

function drawSpike(g) {
    resetGraphics(g);
    const base = 0x2a2f50;
    const steel = 0x9aa6c8;
    const light = 0xe8eeff;
    const tip = 0xff7a9c;

    // Two 7px-wide spikes on a 16px base.
    [1, 8].forEach((x) => {
        g.fillStyle(base, 1);
        g.fillRect(x, 13, 7, 3);
        g.fillStyle(steel, 1);
        g.fillRect(x + 2, 4, 3, 2);
        g.fillRect(x + 1, 6, 5, 2);
        g.fillRect(x, 8, 7, 5);
        g.fillStyle(light, 1);
        g.fillRect(x + 2, 4, 1, 2);
        g.fillRect(x + 1, 6, 1, 2);
        g.fillStyle(tip, 1);
        g.fillRect(x + 2, 4, 2, 1);
        g.fillRect(x + 1, 6, 2, 1);
    });
}

function drawSaw(g) {
    resetGraphics(g);
    const teeth = 8;
    const cx = 14;
    const cy = 14;

    g.fillStyle(0x2a2f50, 1);
    for (let i = 0; i < teeth; i += 1) {
        const angle = (i / teeth) * Math.PI * 2;
        const next = ((i + 0.42) / teeth) * Math.PI * 2;
        const x1 = cx + Math.cos(angle) * 13;
        const y1 = cy + Math.sin(angle) * 13;
        const x2 = cx + Math.cos(next) * 5;
        const y2 = cy + Math.sin(next) * 5;
        const x3 = cx + Math.cos(next) * 12;
        const y3 = cy + Math.sin(next) * 12;
        g.fillTriangle(x1, y1, x2, y2, x3, y3);
    }

    g.fillStyle(0x6d789e, 1);
    g.fillCircle(cx, cy, 10);
    g.fillStyle(0x353b62, 1);
    g.fillCircle(cx, cy, 7);
    g.fillStyle(0xff7a9c, 1);
    g.fillCircle(cx, cy, 3);
    g.fillStyle(0xffd1de, 1);
    g.fillRect(cx - 1, cy - 1, 2, 2);
}

function drawPortal(g) {
    resetGraphics(g);
    g.fillStyle(0x151a33, 1);
    g.fillCircle(32, 38, 28);
    g.lineStyle(5, 0x4c3d8f, 1);
    g.strokeCircle(32, 38, 25);
    g.lineStyle(2, 0x8ef0e0, 0.95);
    g.strokeCircle(32, 38, 20);
    g.lineStyle(1, 0xc8fff8, 0.7);
    g.strokeCircle(32, 38, 14);
    g.fillStyle(0x2b8f9b, 0.35);
    g.fillCircle(32, 38, 18);
    g.fillStyle(0x9ffff2, 0.9);
    g.fillCircle(32, 38, 3);
    // Stone feet.
    g.fillStyle(0x293052, 1);
    g.fillRect(8, 62, 48, 8);
    g.fillStyle(0x46507c, 1);
    g.fillRect(8, 62, 48, 2);
}

function drawStone(g) {
    resetGraphics(g);
    const base = 0x30365c;
    const slab = 0x3d4471;
    const seam = 0x1d223d;
    const light = 0x525b8c;
    const chip = 0x272c4b;

    g.fillStyle(base, 1);
    g.fillRect(0, 0, 32, 32);

    g.fillStyle(seam, 1);
    g.fillRect(0, 0, 32, 2);
    g.fillRect(0, 15, 32, 2);
    g.fillRect(0, 30, 32, 2);
    g.fillRect(14, 2, 2, 13);
    g.fillRect(22, 17, 2, 13);

    g.fillStyle(slab, 1);
    g.fillRect(2, 4, 10, 9);
    g.fillRect(18, 4, 12, 9);
    g.fillRect(2, 19, 18, 9);
    g.fillRect(25, 19, 5, 9);

    g.fillStyle(light, 0.85);
    g.fillRect(3, 4, 8, 2);
    g.fillRect(19, 4, 7, 2);
    g.fillRect(3, 19, 10, 2);
    g.fillStyle(chip, 0.9);
    g.fillRect(8, 8, 3, 2);
    g.fillRect(21, 10, 2, 2);
    g.fillRect(12, 23, 5, 2);
}

function drawTop(g) {
    resetGraphics(g);
    const dark = 0x5f7188;
    const mid = 0x9fb4c4;
    const light = 0xe2f2f7;

    g.fillStyle(dark, 1);
    g.fillRect(0, 0, 32, 8);
    g.fillStyle(mid, 1);
    g.fillRect(0, 0, 32, 5);
    g.fillStyle(light, 1);
    g.fillRect(0, 0, 32, 2);
    // Little tufts so the edge reads as moss/grass rather than a plain bar.
    g.fillStyle(mid, 1);
    g.fillRect(4, 5, 2, 2);
    g.fillRect(11, 4, 2, 3);
    g.fillRect(19, 5, 2, 2);
    g.fillRect(27, 4, 2, 3);
}

function drawMover(g) {
    resetGraphics(g);
    drawStone(g);

    g.fillStyle(0xffd166, 1);
    g.fillRect(0, 0, 32, 3);
    g.fillStyle(0xfff3bf, 1);
    g.fillRect(0, 0, 32, 1);
    g.fillStyle(0x7a5a1f, 1);
    g.fillRect(0, 3, 32, 1);

    // Arrow markers to sell the moving-platform behavior.
    g.fillStyle(0xffd166, 0.85);
    g.fillRect(6, 11, 4, 2);
    g.fillRect(9, 9, 2, 6);
    g.fillRect(18, 11, 4, 2);
    g.fillRect(17, 9, 2, 6);
}

function drawFlag(g) {
    resetGraphics(g);
    g.fillStyle(0x1a2038, 1);
    g.fillRect(1, 1, 24, 16);
    g.fillStyle(0xdbe4ff, 1);
    g.fillRect(2, 2, 22, 14);
    g.fillStyle(0xaebbe8, 1);
    g.fillRect(2, 11, 22, 5);
    g.fillStyle(0xffffff, 0.85);
    g.fillRect(3, 3, 18, 2);
    g.fillStyle(0xffd166, 1);
    g.fillRect(8, 6, 8, 2);
    g.fillRect(11, 5, 3, 5);
}

function drawPole(g) {
    resetGraphics(g);
    g.fillStyle(0x1a2038, 1);
    g.fillRect(0, 0, 6, 58);
    g.fillStyle(0x8f9cc4, 1);
    g.fillRect(1, 1, 3, 56);
    g.fillStyle(0xdbe4ff, 1);
    g.fillRect(2, 2, 1, 52);
    g.fillStyle(0xffd166, 1);
    g.fillCircle(3, 3, 3);
    g.fillStyle(0x293052, 1);
    g.fillRect(0, 55, 6, 3);
}

function drawHeartPickup(g) {
    drawHeart(g);
    // A tiny glow rim differentiates pickups from HUD hearts.
    g.fillStyle(0xffd1de, 0.8);
    g.fillRect(6, 4, 1, 1);
}

function drawTuft(g) {
    resetGraphics(g);
    g.fillStyle(0xffffff, 0.9);
    g.fillRect(2, 6, 1, 4);
    g.fillRect(5, 3, 1, 7);
    g.fillRect(8, 5, 1, 5);
    g.fillRect(11, 2, 1, 8);
    g.fillRect(14, 6, 1, 4);
}

function drawSpark(g) {
    resetGraphics(g);
    g.fillStyle(0xffffff, 1);
    g.fillRect(3, 0, 2, 8);
    g.fillRect(0, 3, 8, 2);
    g.fillStyle(0xfff3bf, 0.85);
    g.fillRect(1, 1, 2, 2);
    g.fillRect(5, 1, 2, 2);
    g.fillRect(1, 5, 2, 2);
    g.fillRect(5, 5, 2, 2);
}

function drawParticle(g) {
    resetGraphics(g);
    g.fillStyle(0xffffff, 1);
    g.fillRect(0, 0, 4, 4);
}

function createCanvasTexture(scene, key, width, height, painter) {
    if (scene.textures.exists(key)) {
        return key;
    }
    const texture = scene.textures.createCanvas(key, width, height);
    if (!texture) {
        return key;
    }
    const ctx = texture.getContext();
    painter(ctx, width, height);
    texture.refresh();
    return key;
}

function createOrb(scene, key) {
    createCanvasTexture(scene, key, 128, 128, (ctx, width) => {
        const gradient = ctx.createRadialGradient(width / 2, width / 2, 2, width / 2, width / 2, width / 2);
        gradient.addColorStop(0, 'rgba(255,255,255,1)');
        gradient.addColorStop(0.36, 'rgba(255,255,255,0.9)');
        gradient.addColorStop(0.62, 'rgba(255,255,255,0.32)');
        gradient.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, width, width);
    });
}

function createGlow(scene, key) {
    createCanvasTexture(scene, key, 64, 64, (ctx) => {
        const gradient = ctx.createRadialGradient(32, 32, 2, 32, 32, 32);
        gradient.addColorStop(0, 'rgba(255,255,255,0.9)');
        gradient.addColorStop(0.4, 'rgba(255,255,255,0.32)');
        gradient.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 64, 64);
    });
}

function createMountain(scene, key, seed, baseY, amplitude, frequency) {
    createCanvasTexture(scene, key, 960, 540, (ctx) => {
        ctx.fillStyle = '#ffffff';
        ctx.beginPath();
        ctx.moveTo(0, 540);
        ctx.lineTo(0, baseY);

        const steps = 96;
        for (let i = 0; i <= steps; i += 1) {
            const t = i / steps;
            const angle = t * Math.PI * 2;
            const wave = 0.32
                + 0.28 * Math.sin(angle * frequency + seed)
                + 0.2 * Math.cos(angle * (frequency + 2) - seed * 1.7)
                + 0.12 * Math.sin(angle * (frequency + 5) + seed * 0.6);
            const x = t * 960;
            const y = baseY - amplitude * Math.max(0.08, wave);
            ctx.lineTo(x, y);
        }

        ctx.lineTo(960, 540);
        ctx.closePath();
        ctx.fill();
    });
}

function createClouds(scene, key) {
    createCanvasTexture(scene, key, 960, 200, (ctx) => {
        ctx.fillStyle = '#ffffff';
        const clusters = [
            [90, 64, 1.0], [230, 128, 0.7], [420, 56, 1.25],
            [610, 118, 0.85], [800, 70, 1.05], [900, 150, 0.6],
        ];
        clusters.forEach(([x, y, scale]) => {
            const blocks = [
                [0, 16, 58, 14], [12, 8, 38, 12], [26, 2, 24, 10],
                [44, 10, 32, 12], [62, 18, 30, 10],
            ];
            blocks.forEach(([bx, by, bw, bh]) => {
                ctx.globalAlpha = 0.5;
                ctx.fillRect(x + bx * scale, y + by * scale, bw * scale, bh * scale);
            });
        });
        ctx.globalAlpha = 1;
    });
}

function createRuins(scene, key, seed) {
    createCanvasTexture(scene, key, 960, 540, (ctx) => {
        ctx.fillStyle = '#ffffff';
        const towers = [
            [40, 300, 55, 240], [120, 340, 34, 200], [210, 268, 46, 272],
            [330, 330, 28, 210], [410, 286, 62, 254], [540, 348, 38, 192],
            [640, 272, 44, 268], [740, 322, 66, 218], [860, 292, 40, 248],
        ];
        towers.forEach(([x, y, w, h], index) => {
            ctx.fillRect(x, y, w, h);
            // Broken crenellations.
            const count = Math.max(1, Math.floor(w / 18));
            for (let i = 0; i < count; i += 1) {
                if ((i + index + seed) % 3 !== 1) {
                    ctx.fillRect(x + i * 18, y - 12, 10, 12);
                }
            }
            // Arched windows are cut out to let the parallax sky through.
            ctx.clearRect(x + Math.max(4, w / 2 - 5), y + 40, 10, 28);
            if (w > 45) {
                ctx.clearRect(x + Math.max(4, w / 2 - 5), y + 100, 10, 28);
            }
        });
    });
}

export function createPixelTextures(scene) {
    const g = graphics(scene);

    if (!scene.textures.exists('pj-hero-0')) {
        for (let frame = 0; frame < 9; frame += 1) {
            drawHero(g, frame);
            generate(g, `pj-hero-${frame}`, 32, 32);
        }
    }
    if (!scene.textures.exists('pj-bug-0')) {
        drawBug(g, 0);
        generate(g, 'pj-bug-0', 28, 20);
        drawBug(g, 1);
        generate(g, 'pj-bug-1', 28, 20);
    }
    if (!scene.textures.exists('pj-coin')) {
        drawCoin(g);
        generate(g, 'pj-coin', 12, 12);
    }
    if (!scene.textures.exists('pj-gem')) {
        drawGem(g);
        generate(g, 'pj-gem', 14, 18);
    }
    if (!scene.textures.exists('pj-heart')) {
        drawHeart(g);
        generate(g, 'pj-heart', 14, 14);
    }
    if (!scene.textures.exists('pj-spike')) {
        drawSpike(g);
        generate(g, 'pj-spike', 16, 16);
    }
    if (!scene.textures.exists('pj-saw')) {
        drawSaw(g);
        generate(g, 'pj-saw', 28, 28);
    }
    if (!scene.textures.exists('pj-portal')) {
        drawPortal(g);
        generate(g, 'pj-portal', 64, 84);
    }
    if (!scene.textures.exists('pj-stone')) {
        drawStone(g);
        generate(g, 'pj-stone', 32, 32);
    }
    if (!scene.textures.exists('pj-top')) {
        drawTop(g);
        generate(g, 'pj-top', 32, 8);
    }
    if (!scene.textures.exists('pj-mover')) {
        drawMover(g);
        generate(g, 'pj-mover', 32, 24);
    }
    if (!scene.textures.exists('pj-flag')) {
        drawFlag(g);
        generate(g, 'pj-flag', 26, 18);
    }
    if (!scene.textures.exists('pj-pole')) {
        drawPole(g);
        generate(g, 'pj-pole', 6, 58);
    }
    if (!scene.textures.exists('pj-heart-pickup')) {
        drawHeartPickup(g);
        generate(g, 'pj-heart-pickup', 14, 14);
    }
    if (!scene.textures.exists('pj-tuft')) {
        drawTuft(g);
        generate(g, 'pj-tuft', 16, 10);
    }
    if (!scene.textures.exists('pj-spark')) {
        drawSpark(g);
        generate(g, 'pj-spark', 8, 8);
    }
    if (!scene.textures.exists('pj-particle')) {
        drawParticle(g);
        generate(g, 'pj-particle', 4, 4);
    }

    g.destroy();

    createOrb(scene, 'pj-orb');
    createGlow(scene, 'pj-glow');
    createMountain(scene, 'pj-mountains-far', 1.7, 392, 150, 7);
    createMountain(scene, 'pj-mountains-near', 4.2, 448, 98, 5);
    createClouds(scene, 'pj-clouds');
    createRuins(scene, 'pj-ruins', 2);
}

/**
 * Build the stage sky with a vertical gradient, stars, and a soft orb halo.
 */
export function createStageSky(scene, stage) {
    const key = `pj-sky-${stage.index}`;
    if (scene.textures.exists(key)) {
        return key;
    }

    const theme = stage.theme;
    const toCss = (value, alpha = 1) => {
        const r = (value >> 16) & 0xff;
        const g = (value >> 8) & 0xff;
        const b = value & 0xff;
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    };

    createCanvasTexture(scene, key, 960, 540, (ctx, width, height) => {
        const sky = ctx.createLinearGradient(0, 0, 0, height);
        sky.addColorStop(0, toCss(theme.skyTop));
        sky.addColorStop(0.58, toCss(theme.skyMid));
        sky.addColorStop(1, toCss(theme.skyBottom));
        ctx.fillStyle = sky;
        ctx.fillRect(0, 0, width, height);

        // Deterministic star field.
        let seed = stage.index * 971 + 13;
        const rand = () => {
            seed = (seed * 1664525 + 1013904223) % 4294967296;
            return seed / 4294967296;
        };
        const starCount = Math.round(28 + theme.starAlpha * 80);
        for (let i = 0; i < starCount; i += 1) {
            const x = Math.floor(rand() * width);
            const y = Math.floor(rand() * 310);
            const size = rand() > 0.82 ? 3 : 2;
            ctx.fillStyle = `rgba(255, 244, 214, ${theme.starAlpha * (0.45 + rand() * 0.55)})`;
            ctx.fillRect(x, y, size, size);
        }

        // Horizon haze behind the orb.
        const halo = ctx.createRadialGradient(
            theme.orbX, theme.orbY, 4,
            theme.orbX, theme.orbY, 220
        );
        halo.addColorStop(0, toCss(theme.orbGlow, 0.45));
        halo.addColorStop(0.35, toCss(theme.orbGlow, 0.14));
        halo.addColorStop(1, toCss(theme.orbGlow, 0));
        ctx.fillStyle = halo;
        ctx.fillRect(0, 0, width, height);

        // Low horizon mist.
        const mist = ctx.createLinearGradient(0, 310, 0, 470);
        mist.addColorStop(0, toCss(theme.skyBottom, 0));
        mist.addColorStop(0.7, toCss(theme.skyBottom, 0.22));
        mist.addColorStop(1, toCss(theme.skyBottom, 0.62));
        ctx.fillStyle = mist;
        ctx.fillRect(0, 300, width, 210);
    });

    return key;
}
