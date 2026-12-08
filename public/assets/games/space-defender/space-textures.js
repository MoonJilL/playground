/**
 * Space Defender — procedural pixel art, UI icons, particles, and backdrop.
 *
 * Everything is generated once with Phaser Graphics / Canvas textures. No
 * binary asset requests and no external asset dependency.
 */

function makeGraphics(scene) {
    return scene.make.graphics({ x: 0, y: 0, add: false });
}

function generateTexture(scene, key, width, height, paint) {
    if (scene.textures.exists(key)) {
        return;
    }
    const graphics = makeGraphics(scene);
    paint(graphics);
    graphics.generateTexture(key, width, height);
    graphics.destroy();
}

function drawPlayer(g) {
    const outline = 0x061020;
    const hull = 0xd7e9ff;
    const shade = 0x8aa6d6;
    const dark = 0x2c4670;
    const accent = 0x20d9e8;
    const glass = 0x62e8ff;
    const cockpit = 0x062a44;
    const engine = 0xffa94d;
    const engineHi = 0xfff2b3;

    g.fillStyle(outline, 1);
    g.fillPoints([
        { x: 23, y: 1 }, { x: 28, y: 18 }, { x: 44, y: 34 }, { x: 41, y: 47 },
        { x: 30, y: 42 }, { x: 23, y: 51 }, { x: 16, y: 42 }, { x: 5, y: 47 },
        { x: 2, y: 34 }, { x: 18, y: 18 },
    ], true);

    g.fillStyle(hull, 1);
    g.fillPoints([
        { x: 23, y: 5 }, { x: 26, y: 20 }, { x: 39, y: 35 }, { x: 37, y: 43 },
        { x: 29, y: 39 }, { x: 23, y: 46 }, { x: 17, y: 39 }, { x: 9, y: 43 },
        { x: 7, y: 35 }, { x: 20, y: 20 },
    ], true);

    g.fillStyle(shade, 1);
    g.fillPoints([
        { x: 20, y: 21 }, { x: 7, y: 35 }, { x: 9, y: 42 }, { x: 17, y: 38 },
    ], true);
    g.fillPoints([
        { x: 26, y: 21 }, { x: 39, y: 35 }, { x: 37, y: 42 }, { x: 29, y: 38 },
    ], true);

    g.fillStyle(dark, 1);
    g.fillPoints([
        { x: 23, y: 7 }, { x: 27, y: 24 }, { x: 26, y: 43 }, { x: 20, y: 43 },
        { x: 19, y: 24 },
    ], true);
    g.fillStyle(hull, 1);
    g.fillPoints([
        { x: 23, y: 10 }, { x: 25, y: 24 }, { x: 24, y: 39 }, { x: 22, y: 39 },
        { x: 21, y: 24 },
    ], true);

    g.fillStyle(cockpit, 1);
    g.fillRect(19, 14, 8, 12);
    g.fillStyle(glass, 1);
    g.fillRect(21, 16, 4, 8);
    g.fillStyle(0xffffff, 0.9);
    g.fillRect(22, 17, 1, 4);

    g.lineStyle(2, accent, 1);
    g.beginPath();
    g.moveTo(18, 30);
    g.lineTo(9, 38);
    g.strokePath();
    g.beginPath();
    g.moveTo(28, 30);
    g.lineTo(37, 38);
    g.strokePath();
    g.lineStyle(1, 0xa5f3fc, 0.85);
    g.beginPath();
    g.moveTo(17, 24);
    g.lineTo(12, 33);
    g.strokePath();
    g.beginPath();
    g.moveTo(29, 24);
    g.lineTo(34, 33);
    g.strokePath();

    g.fillStyle(outline, 1);
    g.fillRoundedRect(12, 41, 8, 10, 2);
    g.fillRoundedRect(26, 41, 8, 10, 2);
    g.fillStyle(engine, 1);
    g.fillRoundedRect(14, 43, 4, 7, 1);
    g.fillRoundedRect(28, 43, 4, 7, 1);
    g.fillStyle(engineHi, 1);
    g.fillRect(15, 44, 1, 4);
    g.fillRect(29, 44, 1, 4);

    g.fillStyle(0xff5f7e, 1);
    g.fillRect(3, 33, 3, 3);
    g.fillStyle(0x7cf7c8, 1);
    g.fillRect(40, 33, 3, 3);
}

function drawGrunt(g) {
    g.fillStyle(0x1b0712, 1);
    g.fillPoints([
        { x: 16, y: 30 }, { x: 4, y: 20 }, { x: 2, y: 5 }, { x: 11, y: 9 },
        { x: 16, y: 5 }, { x: 21, y: 9 }, { x: 30, y: 5 }, { x: 28, y: 20 },
    ], true);

    g.fillStyle(0xd94a43, 1);
    g.fillPoints([
        { x: 16, y: 26 }, { x: 7, y: 19 }, { x: 5, y: 8 }, { x: 12, y: 12 },
        { x: 16, y: 9 }, { x: 20, y: 12 }, { x: 27, y: 8 }, { x: 25, y: 19 },
    ], true);
    g.fillStyle(0x8e2838, 1);
    g.fillPoints([
        { x: 5, y: 8 }, { x: 12, y: 12 }, { x: 8, y: 19 }, { x: 5, y: 17 },
    ], true);
    g.fillStyle(0xff8c5c, 1);
    g.fillPoints([
        { x: 27, y: 8 }, { x: 20, y: 12 }, { x: 24, y: 19 }, { x: 27, y: 17 },
    ], true);

    g.fillStyle(0x3a0e24, 1);
    g.fillRect(11, 15, 10, 7);
    g.fillStyle(0xffb347, 1);
    g.fillRect(13, 16, 6, 4);
    g.fillStyle(0xfff2b3, 1);
    g.fillRect(14, 17, 2, 2);

    g.fillStyle(0xff6f61, 1);
    g.fillRect(14, 1, 4, 4);
    g.fillStyle(0x641d3a, 1);
    g.fillRect(6, 20, 2, 5);
    g.fillRect(24, 20, 2, 5);
}

function drawFast(g) {
    g.fillStyle(0x180824, 1);
    g.fillPoints([
        { x: 13, y: 34 }, { x: 6, y: 24 }, { x: 2, y: 6 }, { x: 9, y: 13 },
        { x: 13, y: 3 }, { x: 17, y: 13 }, { x: 24, y: 6 }, { x: 20, y: 24 },
    ], true);

    g.fillStyle(0xd45bff, 1);
    g.fillPoints([
        { x: 13, y: 30 }, { x: 8, y: 22 }, { x: 6, y: 10 }, { x: 10, y: 15 },
        { x: 13, y: 7 }, { x: 16, y: 15 }, { x: 20, y: 10 }, { x: 18, y: 22 },
    ], true);
    g.fillStyle(0x7b3df0, 1);
    g.fillPoints([
        { x: 13, y: 30 }, { x: 10, y: 21 }, { x: 13, y: 10 }, { x: 16, y: 21 },
    ], true);
    g.fillStyle(0xffd166, 1);
    g.fillRect(11, 17, 4, 5);
    g.fillStyle(0xffffff, 0.85);
    g.fillRect(12, 18, 2, 2);
    g.fillStyle(0x5fe6ff, 1);
    g.fillRect(3, 8, 2, 2);
    g.fillRect(21, 8, 2, 2);
}

function drawTank(g) {
    g.fillStyle(0x09120f, 1);
    g.fillPoints([
        { x: 27, y: 46 }, { x: 9, y: 37 }, { x: 2, y: 22 }, { x: 11, y: 24 },
        { x: 15, y: 7 }, { x: 39, y: 7 }, { x: 43, y: 24 }, { x: 52, y: 22 },
        { x: 45, y: 37 },
    ], true);

    g.fillStyle(0x55756a, 1);
    g.fillPoints([
        { x: 27, y: 41 }, { x: 12, y: 34 }, { x: 7, y: 23 }, { x: 15, y: 26 },
        { x: 18, y: 11 }, { x: 36, y: 11 }, { x: 39, y: 26 }, { x: 47, y: 23 },
        { x: 42, y: 34 },
    ], true);
    g.fillStyle(0x7c9b8b, 1);
    g.fillPoints([
        { x: 27, y: 36 }, { x: 16, y: 31 }, { x: 12, y: 24 }, { x: 20, y: 28 },
        { x: 22, y: 15 }, { x: 32, y: 15 }, { x: 34, y: 28 }, { x: 42, y: 24 },
        { x: 38, y: 31 },
    ], true);

    g.fillStyle(0x314b43, 1);
    g.fillRect(21, 17, 12, 15);
    g.fillRect(18, 30, 6, 15);
    g.fillRect(30, 30, 6, 15);
    g.fillStyle(0x9db9a9, 1);
    g.fillRect(20, 31, 2, 13);
    g.fillRect(32, 31, 2, 13);

    g.fillStyle(0xff6b57, 1);
    g.fillCircle(27, 22, 5);
    g.fillStyle(0xffd166, 1);
    g.fillCircle(27, 22, 2.4);

    g.fillStyle(0x9db9a9, 1);
    g.fillRect(10, 25, 8, 3);
    g.fillRect(36, 25, 8, 3);
    g.fillStyle(0x2a4038, 1);
    g.fillRect(17, 12, 4, 2);
    g.fillRect(33, 12, 4, 2);
}

function drawPlayerBullet(g) {
    g.fillStyle(0x20d9e8, 0.22);
    g.fillRect(1, 0, 6, 18);
    g.fillStyle(0x20d9e8, 0.65);
    g.fillRect(2, 2, 4, 14);
    g.fillStyle(0xffffff, 1);
    g.fillRect(3, 4, 2, 10);
}

function drawEnemyBullet(g) {
    g.fillStyle(0xff4f9a, 0.18);
    g.fillCircle(5, 5, 5);
    g.fillStyle(0xff4f9a, 0.7);
    g.fillCircle(5, 5, 3.4);
    g.fillStyle(0xffe3f0, 1);
    g.fillCircle(5, 5, 1.8);
}

function powerOctagon() {
    return [
        { x: 9, y: 2 }, { x: 21, y: 2 }, { x: 28, y: 9 }, { x: 28, y: 21 },
        { x: 21, y: 28 }, { x: 9, y: 28 }, { x: 2, y: 21 }, { x: 2, y: 9 },
    ];
}

function drawPowerBase(g, color) {
    const points = powerOctagon();
    g.fillStyle(0x071324, 1);
    g.fillPoints(points, true);
    g.lineStyle(2, color, 1);
    g.strokePoints(points, true, true);
    g.lineStyle(1, color, 0.35);
    g.strokePoints(points.map((point) => ({ x: point.x * 0.86 + 2.1, y: point.y * 0.86 + 2.1 })), true, true);
    g.fillStyle(color, 0.1);
    g.fillPoints(points, true);
}

function drawPowerRapid(g) {
    drawPowerBase(g, 0xffd166);
    g.fillStyle(0xffd166, 1);
    g.fillPoints([
        { x: 16, y: 6 }, { x: 9, y: 16 }, { x: 14, y: 16 }, { x: 12, y: 24 },
        { x: 21, y: 13 }, { x: 15, y: 13 },
    ], true);
    g.fillStyle(0xfff3c4, 1);
    g.fillRect(14, 12, 3, 4);
}

function drawPowerSpread(g) {
    drawPowerBase(g, 0x20d9e8);
    g.lineStyle(2, 0x20d9e8, 1);
    g.beginPath();
    g.moveTo(15, 24);
    g.lineTo(15, 8);
    g.moveTo(15, 19);
    g.lineTo(7, 9);
    g.moveTo(15, 19);
    g.lineTo(23, 9);
    g.strokePath();
    g.fillStyle(0xa5f3fc, 1);
    g.fillTriangle(15, 5, 12, 10, 18, 10);
    g.fillTriangle(6, 6, 6, 12, 11, 9);
    g.fillTriangle(24, 6, 24, 12, 19, 9);
}

function drawPowerShield(g) {
    drawPowerBase(g, 0x8fb4ff);
    g.fillStyle(0x8fb4ff, 0.24);
    g.fillPoints([
        { x: 15, y: 6 }, { x: 23, y: 9 }, { x: 23, y: 16 }, { x: 15, y: 24 },
        { x: 7, y: 16 }, { x: 7, y: 9 },
    ], true);
    g.lineStyle(2, 0x9fc4ff, 1);
    g.strokePoints([
        { x: 15, y: 6 }, { x: 23, y: 9 }, { x: 23, y: 16 }, { x: 15, y: 24 },
        { x: 7, y: 16 }, { x: 7, y: 9 },
    ], true, true);
    g.fillStyle(0xd7e6ff, 1);
    g.fillRect(14, 11, 2, 7);
}

function drawShieldRing(g) {
    for (let index = 0; index < 8; index += 1) {
        const start = index * (Math.PI / 4) + 0.1;
        const end = (index + 1) * (Math.PI / 4) - 0.1;
        g.lineStyle(3, 0x8fe8ff, 0.8);
        g.beginPath();
        g.arc(48, 48, 40, start, end, false);
        g.strokePath();
    }
    g.lineStyle(1, 0xc8f7ff, 0.5);
    g.strokeCircle(48, 48, 33);
    g.lineStyle(1, 0x3b9fd8, 0.45);
    g.strokeCircle(48, 48, 45);
}

function drawMuzzle(g) {
    g.fillStyle(0x20d9e8, 0.32);
    g.fillCircle(10, 10, 10);
    g.fillStyle(0xa5f3fc, 0.9);
    g.fillPoints([
        { x: 10, y: 0 }, { x: 12, y: 7 }, { x: 20, y: 10 }, { x: 12, y: 12 },
        { x: 10, y: 20 }, { x: 8, y: 12 }, { x: 0, y: 10 }, { x: 8, y: 7 },
    ], true);
    g.fillStyle(0xffffff, 1);
    g.fillCircle(10, 10, 3);
}

function drawEngineGlow(g) {
    g.fillStyle(0xff7a3d, 0.12);
    g.fillCircle(15, 10, 10);
    g.fillStyle(0xffa94d, 0.25);
    g.fillCircle(15, 10, 7);
    g.fillStyle(0xffd166, 0.65);
    g.fillCircle(15, 11, 4);
    g.fillStyle(0xfff2b3, 0.9);
    g.fillCircle(15, 12, 2);
}

function drawSpark(g, color) {
    g.fillStyle(color, 1);
    g.fillRect(0, 0, 4, 4);
    g.fillStyle(0xffffff, 0.9);
    g.fillRect(1, 1, 2, 2);
}

function drawStars(ctx, width, height, count, minSize, maxSize, maxAlpha) {
    ctx.clearRect(0, 0, width, height);
    for (let index = 0; index < count; index += 1) {
        const x = Math.random() * width;
        const y = Math.random() * height;
        const size = minSize + Math.random() * (maxSize - minSize);
        const alpha = 0.18 + Math.random() * (maxAlpha - 0.18);
        ctx.fillStyle = `rgba(214, 241, 255, ${alpha.toFixed(3)})`;
        ctx.fillRect(x, y, size, size);
        if (size >= 2.4) {
            ctx.fillStyle = `rgba(165, 243, 252, ${(alpha * 0.38).toFixed(3)})`;
            ctx.fillRect(x - 2, y + size / 2, size + 4, 1);
            ctx.fillRect(x + size / 2, y - 2, 1, size + 4);
        }
    }
}

function drawBackdrop(ctx, width, height) {
    const sky = ctx.createLinearGradient(0, 0, 0, height);
    sky.addColorStop(0, '#03060f');
    sky.addColorStop(0.45, '#061020');
    sky.addColorStop(1, '#081a2c');
    ctx.fillStyle = sky;
    ctx.fillRect(0, 0, width, height);

    ctx.globalCompositeOperation = 'lighter';
    const nebulae = [
        { x: width * 0.18, y: height * 0.24, radius: width * 0.44, color: '104, 74, 220', alpha: 0.2 },
        { x: width * 0.78, y: height * 0.62, radius: width * 0.38, color: '16, 156, 188', alpha: 0.13 },
        { x: width * 0.32, y: height * 0.82, radius: width * 0.3, color: '214, 70, 150', alpha: 0.08 },
    ];
    nebulae.forEach((nebula) => {
        const gradient = ctx.createRadialGradient(nebula.x, nebula.y, 0, nebula.x, nebula.y, nebula.radius);
        gradient.addColorStop(0, `rgba(${nebula.color}, ${nebula.alpha})`);
        gradient.addColorStop(0.55, `rgba(${nebula.color}, ${nebula.alpha * 0.38})`);
        gradient.addColorStop(1, `rgba(${nebula.color}, 0)`);
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, width, height);
    });
    ctx.globalCompositeOperation = 'source-over';

    for (let index = 0; index < 190; index += 1) {
        const x = Math.random() * width;
        const y = Math.random() * height;
        const size = Math.random() < 0.9 ? 1 : 2;
        const alpha = 0.12 + Math.random() * 0.55;
        ctx.fillStyle = `rgba(210, 239, 255, ${alpha.toFixed(3)})`;
        ctx.fillRect(x, y, size, size);
    }

    const planetX = width * 0.8;
    const planetY = height * 0.2;
    const planetR = Math.min(width, height) * 0.16;

    const glow = ctx.createRadialGradient(planetX, planetY, planetR * 0.85, planetX, planetY, planetR * 1.9);
    glow.addColorStop(0, 'rgba(52, 178, 226, 0.18)');
    glow.addColorStop(0.55, 'rgba(43, 120, 210, 0.08)');
    glow.addColorStop(1, 'rgba(43, 120, 210, 0)');
    ctx.fillStyle = glow;
    ctx.fillRect(planetX - planetR * 2, planetY - planetR * 2, planetR * 4, planetR * 4);

    ctx.save();
    ctx.translate(planetX, planetY);
    ctx.rotate(-0.3);
    ctx.strokeStyle = 'rgba(109, 191, 240, 0.22)';
    ctx.lineWidth = Math.max(4, planetR * 0.08);
    ctx.beginPath();
    ctx.ellipse(0, 0, planetR * 1.65, planetR * 0.46, 0, 0, Math.PI * 2);
    ctx.stroke();
    ctx.strokeStyle = 'rgba(165, 243, 252, 0.12)';
    ctx.lineWidth = Math.max(1, planetR * 0.025);
    ctx.beginPath();
    ctx.ellipse(0, 0, planetR * 1.82, planetR * 0.54, 0, 0, Math.PI * 2);
    ctx.stroke();
    ctx.restore();

    ctx.save();
    ctx.beginPath();
    ctx.arc(planetX, planetY, planetR, 0, Math.PI * 2);
    ctx.clip();
    const surface = ctx.createLinearGradient(
        planetX - planetR,
        planetY - planetR,
        planetX + planetR,
        planetY + planetR
    );
    surface.addColorStop(0, '#2b6b97');
    surface.addColorStop(0.42, '#173f67');
    surface.addColorStop(0.72, '#0c2443');
    surface.addColorStop(1, '#071728');
    ctx.fillStyle = surface;
    ctx.fillRect(planetX - planetR, planetY - planetR, planetR * 2, planetR * 2);

    ctx.fillStyle = 'rgba(126, 212, 240, 0.12)';
    for (let band = -3; band <= 3; band += 1) {
        ctx.beginPath();
        ctx.ellipse(
            planetX + band * 6,
            planetY + band * planetR * 0.24,
            planetR * 0.96,
            planetR * (0.12 + Math.abs(band) * 0.018),
            0.08,
            0,
            Math.PI * 2
        );
        ctx.fill();
    }
    ctx.fillStyle = 'rgba(4, 12, 26, 0.34)';
    ctx.beginPath();
    ctx.ellipse(planetX + planetR * 0.45, planetY + planetR * 0.25, planetR * 0.85, planetR * 0.95, 0.2, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    ctx.strokeStyle = 'rgba(143, 224, 255, 0.36)';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.arc(planetX, planetY, planetR, 0, Math.PI * 2);
    ctx.stroke();

    const moonX = width * 0.14;
    const moonY = height * 0.82;
    const moonR = Math.min(width, height) * 0.045;
    const moonGlow = ctx.createRadialGradient(moonX, moonY, moonR * 0.7, moonX, moonY, moonR * 2.6);
    moonGlow.addColorStop(0, 'rgba(151, 204, 255, 0.18)');
    moonGlow.addColorStop(1, 'rgba(151, 204, 255, 0)');
    ctx.fillStyle = moonGlow;
    ctx.fillRect(moonX - moonR * 3, moonY - moonR * 3, moonR * 6, moonR * 6);
    const moonSurface = ctx.createRadialGradient(moonX - moonR * 0.3, moonY - moonR * 0.35, 0, moonX, moonY, moonR);
    moonSurface.addColorStop(0, '#b8d8ed');
    moonSurface.addColorStop(0.55, '#6c91b3');
    moonSurface.addColorStop(1, '#253c58');
    ctx.fillStyle = moonSurface;
    ctx.beginPath();
    ctx.arc(moonX, moonY, moonR, 0, Math.PI * 2);
    ctx.fill();

    const vignette = ctx.createRadialGradient(width / 2, height * 0.46, height * 0.24, width / 2, height / 2, height * 0.78);
    vignette.addColorStop(0, 'rgba(0, 0, 0, 0)');
    vignette.addColorStop(1, 'rgba(1, 4, 12, 0.55)');
    ctx.fillStyle = vignette;
    ctx.fillRect(0, 0, width, height);
}

function drawCanvasTexture(scene, key, width, height, paint) {
    if (scene.textures.exists(key)) {
        return;
    }
    const texture = scene.textures.createCanvas(key, width, height);
    if (!texture) {
        return;
    }
    paint(texture.getContext(), width, height);
    texture.refresh();
}

/**
 * @param {Phaser.Scene} scene
 * @param {number} width
 * @param {number} height
 */
export function createSpaceTextures(scene, width, height) {
    generateTexture(scene, 'sd-player', 46, 52, drawPlayer);
    generateTexture(scene, 'sd-enemy-grunt', 32, 31, drawGrunt);
    generateTexture(scene, 'sd-enemy-fast', 26, 35, drawFast);
    generateTexture(scene, 'sd-enemy-tank', 54, 47, drawTank);
    generateTexture(scene, 'sd-bullet-player', 8, 18, drawPlayerBullet);
    generateTexture(scene, 'sd-bullet-enemy', 10, 10, drawEnemyBullet);

    generateTexture(scene, 'sd-power-rapid', 30, 30, drawPowerRapid);
    generateTexture(scene, 'sd-power-spread', 30, 30, drawPowerSpread);
    generateTexture(scene, 'sd-power-shield', 30, 30, drawPowerShield);

    generateTexture(scene, 'sd-shield-ring', 96, 96, drawShieldRing);
    generateTexture(scene, 'sd-muzzle', 20, 20, drawMuzzle);
    generateTexture(scene, 'sd-engine-glow', 30, 22, drawEngineGlow);

    generateTexture(scene, 'sd-spark-orange', 4, 4, (g) => drawSpark(g, 0xffa94d));
    generateTexture(scene, 'sd-spark-magenta', 4, 4, (g) => drawSpark(g, 0xff5fc8));
    generateTexture(scene, 'sd-spark-gold', 4, 4, (g) => drawSpark(g, 0xffd166));
    generateTexture(scene, 'sd-spark-cyan', 4, 4, (g) => drawSpark(g, 0x64ecff));
    generateTexture(scene, 'sd-spark-red', 4, 4, (g) => drawSpark(g, 0xff5f7e));

    drawCanvasTexture(scene, 'sd-stars-far', 256, 256, (ctx, w, h) => {
        drawStars(ctx, w, h, 46, 1, 1.7, 0.55);
    });
    drawCanvasTexture(scene, 'sd-stars-near', 256, 256, (ctx, w, h) => {
        drawStars(ctx, w, h, 24, 1.4, 2.8, 0.9);
    });
    drawCanvasTexture(scene, 'sd-backdrop', width, height, drawBackdrop);
}
