/**
 * Brain Battle — data-driven skill rewards.
 *
 * Adding a new skill means adding one definition here (metadata, weight,
 * availability rule, acquisition effect) and, only if it introduces a brand
 * new mechanic, one small hook in the game loop.
 */

export const DOUBLE_POINTS_QUESTIONS = 5;
export const TIME_FREEZE_MS = 3000;
export const LUCKY_BONUS_POINTS = 250;
export const REVIVE_BONUS_POINTS = 500;
export const REVIVE_HEARTS = 1;

export const SKILLS = [
    {
        id: 'double_points',
        name: 'Double Points',
        short: 'Double',
        icon: 'double',
        tone: '#ffd166',
        weight: 24,
        effect: 'double',
        description: 'Doubles all points from correct answers for the next five questions. Re-awarding refreshes the duration instead of stacking.',
        acquire(skills) {
            skills.doubleQuestions = DOUBLE_POINTS_QUESTIONS;
            return {
                usage: `Next ${DOUBLE_POINTS_QUESTIONS} questions`,
                active: true,
            };
        },
        isAvailable() {
            return true;
        },
        status(skills) {
            return skills.doubleQuestions > 0
                ? `${skills.doubleQuestions} question${skills.doubleQuestions === 1 ? '' : 's'} of double scoring remaining.`
                : 'Waiting to be earned.';
        },
    },
    {
        id: 'streak_guard',
        name: 'Streak Guard',
        short: 'Streak',
        icon: 'streak',
        tone: '#ff8ac2',
        weight: 16,
        effect: 'streak_guard',
        description: 'Prevents one incorrect answer from resetting your streak. It does not prevent losing a heart.',
        acquire(skills) {
            skills.streakGuard = 1;
            return {
                usage: '1 charge held',
                active: true,
            };
        },
        isAvailable({ skills }) {
            return skills.streakGuard < 1;
        },
        status(skills) {
            return skills.streakGuard > 0
                ? 'One streak reset is protected.'
                : 'Waiting to be earned.';
        },
    },
    {
        id: 'heart_guard',
        name: 'Heart Guard',
        short: 'Heart',
        icon: 'heart_guard',
        tone: '#38cfa3',
        weight: 16,
        effect: 'heart_guard',
        description: 'Blocks the next one heart loss from a wrong answer or timeout. It does not protect your streak.',
        acquire(skills) {
            skills.heartGuard = 1;
            return {
                usage: '1 charge held',
                active: true,
            };
        },
        isAvailable({ skills }) {
            return skills.heartGuard < 1;
        },
        status(skills) {
            return skills.heartGuard > 0
                ? 'The next heart loss is blocked.'
                : 'Waiting to be earned.';
        },
    },
    {
        id: 'revive',
        name: 'Revive',
        short: 'Revive',
        icon: 'revive',
        tone: '#7cf7c8',
        weight: 10,
        effect: 'revive',
        description: 'When your last heart would be lost, restore one heart and replay a previously answered question for +500 points. A wrong answer or timeout ends the run.',
        acquire(skills) {
            skills.revive = 1;
            return {
                usage: '1 revive held',
                active: true,
            };
        },
        isAvailable({ skills }) {
            return skills.revive < 1;
        },
        status(skills) {
            return skills.revive > 0
                ? 'A revive is ready for the next fatal mistake.'
                : 'Waiting to be earned.';
        },
    },
    {
        id: 'time_freeze',
        name: 'Time Freeze',
        short: 'Freeze',
        icon: 'freeze',
        tone: '#7cc7ff',
        weight: 12,
        effect: 'time_freeze',
        description: 'Freezes the timer for three seconds on the next question. Re-awarding refreshes the effect instead of stacking.',
        acquire(skills) {
            skills.timeFreezePending = true;
            return {
                usage: 'Next question · 3 seconds',
                active: true,
            };
        },
        isAvailable() {
            return true;
        },
        status(skills) {
            return skills.timeFreezePending
                ? 'The next question starts with a 3-second freeze.'
                : 'Waiting to be earned.';
        },
    },
    {
        id: 'lucky_bonus',
        name: 'Lucky Bonus',
        short: 'Lucky',
        icon: 'lucky',
        tone: '#ffe28a',
        weight: 14,
        effect: 'lucky',
        description: 'Adds a fixed bonus of 250 points the moment it is opened. It is not affected by multipliers.',
        acquire() {
            return {
                usage: 'Immediate +250',
                active: false,
                instantPoints: LUCKY_BONUS_POINTS,
            };
        },
        isAvailable() {
            return true;
        },
        status() {
            return 'Bonus points are added immediately.';
        },
    },
    {
        id: 'second_chance',
        name: 'Second Chance',
        short: 'Second',
        icon: 'second',
        tone: '#c4b5fd',
        weight: 14,
        effect: 'second_chance',
        description: 'On your next question, one wrong pick can be changed while the timer keeps running. The final pick still decides the result.',
        acquire(skills) {
            skills.secondChance = 1;
            return {
                usage: 'Next question · 1 change',
                active: true,
            };
        },
        isAvailable({ skills }) {
            return skills.secondChance < 1;
        },
        status(skills) {
            return skills.secondChance > 0
                ? 'One answer change is ready for the next question.'
                : 'Waiting to be earned.';
        },
    },
];

export const SKILL_BY_ID = Object.fromEntries(SKILLS.map((skill) => [skill.id, skill]));

export function createSkillState() {
    return {
        doubleQuestions: 0,
        streakGuard: 0,
        heartGuard: 0,
        revive: 0,
        timeFreezePending: false,
        secondChance: 0,
    };
}

export function getSkillById(skillId) {
    return SKILL_BY_ID[skillId] || null;
}

/**
 * Weighted, availability-aware reward selection.
 * @param {{ skills: object }} context
 * @param {() => number} rng
 */
export function pickSkill(context, rng = Math.random) {
    const eligible = SKILLS.filter((skill) => skill.isAvailable(context));
    const pool = eligible.length > 0 ? eligible : SKILLS;
    const totalWeight = pool.reduce((sum, skill) => sum + skill.weight, 0);
    let roll = rng() * totalWeight;

    for (const skill of pool) {
        roll -= skill.weight;
        if (roll <= 0) {
            return skill;
        }
    }

    return pool[pool.length - 1];
}

/**
 * Apply an acquired skill to the mutable skill state.
 * @param {object} skill
 * @param {object} skills
 * @returns {{ usage: string, active: boolean, instantPoints: number }}
 */
export function acquireSkill(skill, skills) {
    const result = skill.acquire(skills) || { usage: '', active: false };
    return {
        usage: result.usage || '',
        active: Boolean(result.active),
        instantPoints: Math.max(0, Math.floor(Number(result.instantPoints) || 0)),
    };
}

/**
 * Compact chips shown above the arena.
 * @param {object} skills
 */
export function getActiveSkillChips(skills) {
    const chips = [];

    if (skills.doubleQuestions > 0) {
        chips.push({
            id: 'double_points',
            label: 'Double',
            detail: `${skills.doubleQuestions}Q`,
            tone: '#ffd166',
            icon: 'double',
        });
    }
    if (skills.streakGuard > 0) {
        chips.push({
            id: 'streak_guard',
            label: 'Streak',
            detail: '1',
            tone: '#ff8ac2',
            icon: 'streak',
        });
    }
    if (skills.heartGuard > 0) {
        chips.push({
            id: 'heart_guard',
            label: 'Heart',
            detail: '1',
            tone: '#38cfa3',
            icon: 'heart_guard',
        });
    }
    if (skills.revive > 0) {
        chips.push({
            id: 'revive',
            label: 'Revive',
            detail: 'Ready',
            tone: '#7cf7c8',
            icon: 'revive',
        });
    }
    if (skills.timeFreezePending) {
        chips.push({
            id: 'time_freeze',
            label: 'Freeze',
            detail: 'Next',
            tone: '#7cc7ff',
            icon: 'freeze',
        });
    }
    if (skills.secondChance > 0) {
        chips.push({
            id: 'second_chance',
            label: 'Second',
            detail: '1',
            tone: '#c4b5fd',
            icon: 'second',
        });
    }

    return chips;
}
