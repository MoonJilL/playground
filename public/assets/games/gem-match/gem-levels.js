export const GEM_GRID_SIZE = 8;

/**
 * 6 distinct gem types with unique geometric SVG silhouettes, high-contrast
 * facet palettes, and accessible labels (never relying on color or emoji alone).
 */
export const GEM_TYPES = [
    {
        id: 'ruby',
        name: 'Ruby',
        color: '#F43F5E',
        light: '#FDA4AF',
        dark: '#BE123C',
        glow: 'rgba(244, 63, 94, 0.45)',
        shape: 'diamond',
    },
    {
        id: 'sapphire',
        name: 'Sapphire',
        color: '#3B82F6',
        light: '#93C5FD',
        dark: '#1D4ED8',
        glow: 'rgba(59, 130, 246, 0.45)',
        shape: 'drop',
    },
    {
        id: 'emerald',
        name: 'Emerald',
        color: '#10B981',
        light: '#6EE7B7',
        dark: '#047857',
        glow: 'rgba(16, 185, 129, 0.45)',
        shape: 'octagon',
    },
    {
        id: 'amber',
        name: 'Amber',
        color: '#F59E0B',
        light: '#FDE68A',
        dark: '#B45309',
        glow: 'rgba(245, 158, 11, 0.45)',
        shape: 'hexagon',
    },
    {
        id: 'amethyst',
        name: 'Amethyst',
        color: '#8B5CF6',
        light: '#C4B5FD',
        dark: '#5B21B6',
        glow: 'rgba(139, 92, 246, 0.45)',
        shape: 'star',
    },
    {
        id: 'aqua',
        name: 'Aquamarine',
        color: '#06B6D4',
        light: '#A5F3FC',
        dark: '#0E7490',
        glow: 'rgba(6, 182, 212, 0.45)',
        shape: 'shield',
    },
];

export const GEM_LEVELS = [
    {
        level: 1,
        name: 'Crystal Meadow',
        subtitle: 'Warm up with clean 3-gem matches and cascades',
        targetScore: 800,
        moves: 25,
        gemCount: 6,
        moveBonus: 30,
        accent: '#38CFA3',
        challengeNote: 'Reach 800 level points within 25 moves',
    },
    {
        level: 2,
        name: 'Prism Cavern',
        subtitle: 'Match 4 in a row to forge Line Striker gems',
        targetScore: 1250,
        moves: 24,
        gemCount: 6,
        moveBonus: 35,
        accent: '#7657E8',
        challengeNote: 'Reach 1,250 level points within 24 moves',
    },
    {
        level: 3,
        name: 'Luminous Vault',
        subtitle: 'Chain cascades to multiply every clear',
        targetScore: 1700,
        moves: 23,
        gemCount: 6,
        moveBonus: 40,
        accent: '#3B82F6',
        challengeNote: 'Reach 1,700 level points within 23 moves',
    },
    {
        level: 4,
        name: 'Starlight Spire',
        subtitle: 'Match 5 gems to unleash a Rainbow Prism Nova',
        targetScore: 2150,
        moves: 22,
        gemCount: 6,
        moveBonus: 45,
        accent: '#FFB547',
        challengeNote: 'Reach 2,150 level points within 22 moves',
    },
    {
        level: 5,
        name: 'Crown Sanctuary',
        subtitle: 'Final challenge — master combos under pressure',
        targetScore: 2600,
        moves: 20,
        gemCount: 6,
        moveBonus: 55,
        accent: '#F43F5E',
        challengeNote: 'Reach 2,600 level points within 20 moves',
    },
];

export const GEM_LEVEL_COUNT = GEM_LEVELS.length;

export function getGemLevel(levelNumber) {
    const safe = Math.max(1, Math.min(GEM_LEVEL_COUNT, Math.floor(Number(levelNumber) || 1)));
    return GEM_LEVELS[safe - 1];
}
