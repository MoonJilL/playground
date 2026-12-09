import { GEM_TYPES } from './gem-levels.js';
import { SPECIAL_LINE_H, SPECIAL_LINE_V, SPECIAL_PRISM } from './gem-board.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

function svgEl(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => {
        el.setAttribute(k, String(v));
    });
    return el;
}

/**
 * Create a crisp, scalable geometric SVG gem graphic (no emojis).
 */
export function buildGemSvg(typeIndex, special = 'none', uid = 0) {
    const def = GEM_TYPES[typeIndex % GEM_TYPES.length] || GEM_TYPES[0];
    const gradId = `pg-gem-grad-${uid}-${typeIndex}`;
    const svg = svgEl('svg', {
        viewBox: '0 0 64 64',
        class: 'pg-gem__svg',
        'aria-hidden': 'true',
        focusable: 'false',
    });

    const defs = svgEl('defs');
    const grad = svgEl('linearGradient', { id: gradId, x1: '0%', y1: '0%', x2: '100%', y2: '100%' });

    if (special === SPECIAL_PRISM) {
        grad.append(
            svgEl('stop', { offset: '0%', 'stop-color': '#FFE066' }),
            svgEl('stop', { offset: '33%', 'stop-color': '#F43F5E' }),
            svgEl('stop', { offset: '66%', 'stop-color': '#7657E8' }),
            svgEl('stop', { offset: '100%', 'stop-color': '#38CFA3' })
        );
    } else {
        grad.append(
            svgEl('stop', { offset: '0%', 'stop-color': def.light }),
            svgEl('stop', { offset: '55%', 'stop-color': def.color }),
            svgEl('stop', { offset: '100%', 'stop-color': def.dark })
        );
    }
    defs.append(grad);
    svg.append(defs);

    let outerPath = '';
    let facetPath = '';

    if (special === SPECIAL_PRISM) {
        outerPath = 'M32 5 L40 22 L59 24 L45 37 L49 56 L32 47 L15 56 L19 37 L5 24 L24 22 Z';
        facetPath = 'M32 14 L37 26 L49 28 L40 36 L42 48 L32 42 L22 48 L24 36 L15 28 L27 26 Z';
    } else {
        switch (def.shape) {
            case 'diamond': // Ruby
                outerPath = 'M32 6 L56 32 L32 58 L8 32 Z';
                facetPath = 'M32 16 L46 32 L32 48 L18 32 Z';
                break;
            case 'drop': // Sapphire
                outerPath = 'M32 6 C42 18 52 28 52 39 C52 50 43 58 32 58 C21 58 12 50 12 39 C12 28 22 18 32 6 Z';
                facetPath = 'M32 18 C38 25 43 32 43 39 C43 45 38 50 32 50 C26 50 21 45 21 39 C21 32 26 25 32 18 Z';
                break;
            case 'octagon': // Emerald
                outerPath = 'M21 8 L43 8 L56 21 L56 43 L43 56 L21 56 L8 43 L8 21 Z';
                facetPath = 'M24 18 L40 18 L46 24 L46 40 L40 46 L24 46 L18 40 L18 24 Z';
                break;
            case 'hexagon': // Amber
                outerPath = 'M32 6 L54 19 L54 45 L32 58 L10 45 L10 19 Z';
                facetPath = 'M32 16 L45 24 L45 40 L32 48 L19 40 L19 24 Z';
                break;
            case 'star': // Amethyst
                outerPath = 'M32 6 L40 23 L58 26 L45 39 L48 57 L32 48 L16 57 L19 39 L6 26 L24 23 Z';
                facetPath = 'M32 17 L37 28 L48 30 L40 37 L42 47 L32 42 L22 47 L24 37 L16 30 L27 28 Z';
                break;
            case 'shield': // Aquamarine
            default:
                outerPath = 'M12 12 L52 12 L52 34 C52 46 42 54 32 58 C22 54 12 46 12 34 Z';
                facetPath = 'M20 20 L44 20 L44 33 C44 41 38 46 32 49 C26 46 20 41 20 33 Z';
                break;
        }
    }

    svg.append(
        svgEl('path', {
            d: outerPath,
            fill: `url(#${gradId})`,
            stroke: 'rgba(255,255,255,0.72)',
            'stroke-width': '2',
            'stroke-linejoin': 'round',
        }),
        svgEl('path', {
            d: facetPath,
            fill: 'rgba(255,255,255,0.2)',
            stroke: 'rgba(255,255,255,0.45)',
            'stroke-width': '1.2',
            'stroke-linejoin': 'round',
        }),
        svgEl('ellipse', {
            cx: '24',
            cy: '21',
            rx: '6.5',
            ry: '3.2',
            transform: 'rotate(-24 24 21)',
            fill: 'rgba(255,255,255,0.6)',
        })
    );

    if (special === SPECIAL_LINE_H) {
        svg.append(
            svgEl('rect', { x: '6', y: '29', width: '52', height: '6', rx: '3', fill: '#FFFFFF', opacity: '0.92' }),
            svgEl('path', { d: 'M12 26 L6 32 L12 38 M52 26 L58 32 L52 38', fill: 'none', stroke: '#202033', 'stroke-width': '2.2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' })
        );
    } else if (special === SPECIAL_LINE_V) {
        svg.append(
            svgEl('rect', { x: '29', y: '6', width: '6', height: '52', rx: '3', fill: '#FFFFFF', opacity: '0.92' }),
            svgEl('path', { d: 'M26 12 L32 6 L38 12 M26 52 L32 58 L38 52', fill: 'none', stroke: '#202033', 'stroke-width': '2.2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' })
        );
    }

    return svg;
}

export class GemEffects {
    constructor(fxLayer, boardWrap, reducedMotion = false, rows = 8, cols = 8) {
        this.fxLayer = fxLayer;
        this.boardWrap = boardWrap;
        this.reducedMotion = Boolean(reducedMotion);
        this.rows = rows;
        this.cols = cols;
    }

    setReducedMotion(reduced) {
        this.reducedMotion = Boolean(reduced);
    }

    setGridSize(rows, cols) {
        this.rows = Math.max(1, rows);
        this.cols = Math.max(1, cols);
    }

    spawnMatchParticles(cells, gridSnapshot) {
        if (!this.fxLayer || this.reducedMotion) {
            return;
        }
        cells.forEach(({ r, c }) => {
            const cell = gridSnapshot[r]?.[c];
            const def = cell ? GEM_TYPES[cell.type % GEM_TYPES.length] : GEM_TYPES[0];
            const cxPct = ((c + 0.5) / this.cols) * 100;
            const cyPct = ((r + 0.5) / this.rows) * 100;

            for (let i = 0; i < 4; i += 1) {
                const angle = (Math.PI * 2 * i) / 4 + Math.random() * 0.7;
                const dist = 16 + Math.random() * 20;
                const dx = Math.cos(angle) * dist;
                const dy = Math.sin(angle) * dist;

                const dot = document.createElement('span');
                dot.className = 'pg-gem__particle';
                dot.style.left = `${cxPct}%`;
                dot.style.top = `${cyPct}%`;
                dot.style.backgroundColor = def.light;
                dot.style.boxShadow = `0 0 8px ${def.color}`;
                dot.style.setProperty('--dx', `${dx.toFixed(1)}px`);
                dot.style.setProperty('--dy', `${dy.toFixed(1)}px`);
                this.fxLayer.append(dot);
                window.setTimeout(() => dot.remove(), 480);
            }
        });
    }

    spawnLineBeam(r, c, orientation) {
        if (!this.fxLayer || this.reducedMotion) {
            return;
        }
        const beam = document.createElement('span');
        beam.className = `pg-gem__beam pg-gem__beam--${orientation}`;
        if (orientation === 'h') {
            beam.style.top = `${((r + 0.5) / this.rows) * 100}%`;
        } else {
            beam.style.left = `${((c + 0.5) / this.cols) * 100}%`;
        }
        this.fxLayer.append(beam);
        window.setTimeout(() => beam.remove(), 380);
    }

    spawnFloatingText(cells, text, tone = 'default') {
        if (!this.fxLayer || !cells || cells.length === 0) {
            return;
        }
        let sumR = 0;
        let sumC = 0;
        cells.forEach(({ r, c }) => {
            sumR += r;
            sumC += c;
        });
        const avgR = sumR / cells.length;
        const avgC = sumC / cells.length;

        const label = document.createElement('span');
        label.className = `pg-gem__float pg-gem__float--${tone}`;
        label.style.left = `${Math.max(12, Math.min(88, ((avgC + 0.5) / this.cols) * 100))}%`;
        label.style.top = `${Math.max(12, Math.min(88, ((avgR + 0.5) / this.rows) * 100))}%`;
        label.textContent = text;
        this.fxLayer.append(label);
        window.setTimeout(() => label.remove(), this.reducedMotion ? 550 : 880);
    }

    pulseBoard(kind = 'combo') {
        if (!this.boardWrap || this.reducedMotion) {
            return;
        }
        const cls = `is-pulse-${kind}`;
        this.boardWrap.classList.remove('is-pulse-combo', 'is-pulse-shuffle', 'is-pulse-invalid');
        void this.boardWrap.offsetWidth;
        this.boardWrap.classList.add(cls);
        window.setTimeout(() => this.boardWrap.classList.remove(cls), 360);
    }

    clear() {
        if (this.fxLayer) {
            this.fxLayer.innerHTML = '';
        }
    }
}
