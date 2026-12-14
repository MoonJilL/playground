/**
 * Brain Battle — Phase 4.6 endless quiz survival game.
 *
 * Lifecycle, nonce, score submission, pause ownership, and game-over modal all
 * stay with the shared Playground Game Bridge. This module owns only the DOM
 * game loop, scoring, lives, streak skills, revive flow, and local effects.
 */

import { BrainAudio } from './brain-audio.js';
import {
    CATEGORIES,
    DIFFICULTY_META,
    QUESTIONS,
    createFallbackDeck,
    createQuestionDeck,
    getCategoryCounts,
    getCategoryMeta,
    prepareQuestion,
    rememberRecentQuestions,
    validateQuestionBank,
} from './questions.js';
import {
    LUCKY_BONUS_POINTS,
    REVIVE_BONUS_POINTS,
    TIME_FREEZE_MS,
    acquireSkill,
    createSkillState,
    getActiveSkillChips,
    getSkillById,
    pickSkill,
} from './skills.js';
import {
    createBrainView,
    iconSvg,
    renderAnswerButtons,
    renderHeartRow,
    renderSkillChips,
} from './brain-view.js';

const MAX_LIVES = 3;
const QUESTION_MS = 10000;
const COUNTDOWN_MS = 3200;
const COUNTDOWN_GO_MS = 200;
const SCORE_BASE = 100;
const SCORE_PER_SECOND = 10;
const MAX_SCORE_SECONDS = 10;
const STREAK_MILESTONE = 5;
const MAX_ANSWER_HISTORY = 12;
const VALID_THEME_IDS = new Set(CATEGORIES.map((category) => category.id));
const MUTE_STORAGE_KEY = 'pg_brain_battle_muted';

const CATEGORY_CLASS = {
    science: 'science',
    technology: 'technology',
    gaming: 'gaming',
    general: 'general',
    history: 'history',
    geography: 'geography',
};

function isLocalDebugEnabled() {
    const host = window.location.hostname;
    const isLocal = host === 'localhost' || host === '127.0.0.1';
    if (!isLocal) {
        return false;
    }
    return new URLSearchParams(window.location.search).get('brain_debug') === '1';
}

function formatScore(value) {
    return Math.max(0, Math.floor(Number(value) || 0)).toLocaleString('en-US');
}

function formatTimer(ms) {
    const tenths = Math.ceil(Math.max(0, Number(ms) || 0) / 100);
    return (tenths / 10).toFixed(1);
}

function formatMultiplier(value) {
    const num = Number(value) || 1;
    if (Number.isInteger(num)) {
        return `×${num.toFixed(1)}`;
    }
    if (Math.abs(num * 10 - Math.round(num * 10)) < 0.001) {
        return `×${num.toFixed(1)}`;
    }
    return `×${num}`;
}

function getStreakMultiplier(streak) {
    if (streak >= 8) {
        return 1.5;
    }
    if (streak >= 5) {
        return 1.25;
    }
    if (streak >= 3) {
        return 1.1;
    }
    return 1;
}

function getStreakTier(streak) {
    if (streak >= 8) {
        return 'blazing';
    }
    if (streak >= 5) {
        return 'hot';
    }
    if (streak >= 3) {
        return 'charged';
    }
    return 'warm';
}

function calculateScore(remainingMs, streakAfter, doubleActive) {
    const remainingSeconds = Math.min(
        MAX_SCORE_SECONDS,
        Math.max(0, Math.floor(Math.max(0, remainingMs) / 1000))
    );
    const speedBase = SCORE_BASE + SCORE_PER_SECOND * remainingSeconds;
    const streakMultiplier = getStreakMultiplier(streakAfter);
    const doubleMultiplier = doubleActive ? 2 : 1;
    const total = Math.round(speedBase * streakMultiplier * doubleMultiplier);

    return {
        remainingSeconds,
        speedBase,
        streakMultiplier,
        doubleMultiplier,
        total,
    };
}

function nextChestStreak(streak) {
    return (Math.floor(Math.max(0, streak) / STREAK_MILESTONE) + 1) * STREAK_MILESTONE;
}

function readMutedPreference() {
    try {
        return window.localStorage.getItem(MUTE_STORAGE_KEY) === '1';
    } catch (_error) {
        return false;
    }
}

function writeMutedPreference(muted) {
    try {
        window.localStorage.setItem(MUTE_STORAGE_KEY, muted ? '1' : '0');
    } catch (_error) {
        // Mute preference is optional.
    }
}

export function mountGame(host, bridge, context = {}) {
    const reducedMotion = Boolean(context.reducedMotion);
    const questionBankValidation = validateQuestionBank();
    if (!questionBankValidation.ok) {
        console.error('[Brain Battle] Question bank validation failed:', questionBankValidation.errors);
    }

    const audio = new BrainAudio();
    audio.setMuted(Boolean(context.muted ?? readMutedPreference()));

    const { root, el } = createBrainView(host, { reducedMotion });
    const categoryCounts = getCategoryCounts();

    const state = {
        mode: 'theme',
        started: false,
        runId: 0,
        destroyed: false,
        pausedFrom: null,
        selectedTheme: 'all',
        themeMeta: getCategoryMeta('all'),
        deck: [],
        deckIndex: 0,
        servedIds: [],
        recentFlushed: false,
        question: null,
        questionNumber: 1,
        answered: 0,
        correct: 0,
        score: 0,
        lives: MAX_LIVES,
        streak: 0,
        bestStreak: 0,
        answeredHistory: [],
        milestones: 0,
        revivesUsed: 0,
        revivesWon: 0,
        isReviveQuestion: false,
        reviveEntry: null,
        reviveChoices: [],
        timer: {
            remainingMs: QUESTION_MS,
            freezeMs: 0,
            resolved: true,
            locked: true,
            picks: [],
            secondChanceArmed: false,
            lastAriaSecond: null,
        },
        countdownMs: 0,
        lastCountdownLabel: '',
        skills: createSkillState(),
        chest: {
            skill: null,
            opened: false,
            revealed: false,
        },
        gameOverEmitted: false,
        lastTickTs: 0,
        rafId: 0,
        lastLiveMessage: '',
        lastTimerText: '',
    };

    const phaseTimers = new Map();
    let announceTimer = 0;
    let hitTimer = 0;
    let answerFocusFrame = 0;

    // -------------------------------------------------------------------------
    // Pause-aware phase timers. Only one short transition is pending at a time.
    // -------------------------------------------------------------------------
    function createTimerEntry(key, delayMs, callback) {
        return {
            key,
            callback,
            remainingMs: Math.max(0, delayMs),
            startedAt: performance.now(),
            handle: 0,
        };
    }

    function armTimerEntry(entry) {
        const delay = Math.max(0, entry.remainingMs);
        entry.handle = window.setTimeout(() => {
            phaseTimers.delete(entry.key);
            if (state.destroyed || state.mode === 'paused') {
                return;
            }
            entry.callback();
        }, delay);
    }

    function schedule(key, delayMs, callback) {
        cancelTimer(key);
        const entry = createTimerEntry(key, delayMs, callback);
        phaseTimers.set(key, entry);
        if (state.mode !== 'paused' && !state.destroyed) {
            armTimerEntry(entry);
        }
    }

    function cancelTimer(key) {
        const entry = phaseTimers.get(key);
        if (!entry) {
            return;
        }
        window.clearTimeout(entry.handle);
        phaseTimers.delete(key);
    }

    function cancelAllTimers() {
        phaseTimers.forEach((entry) => window.clearTimeout(entry.handle));
        phaseTimers.clear();
    }

    function freezePhaseTimers() {
        const now = performance.now();
        phaseTimers.forEach((entry) => {
            window.clearTimeout(entry.handle);
            entry.handle = 0;
            entry.remainingMs = Math.max(0, entry.remainingMs - Math.max(0, now - entry.startedAt));
        });
    }

    function resumePhaseTimers() {
        const now = performance.now();
        phaseTimers.forEach((entry) => {
            entry.startedAt = now;
            armTimerEntry(entry);
        });
    }

    function announce(message) {
        if (!el.live || !message) {
            return;
        }
        state.lastLiveMessage = message;
        window.clearTimeout(announceTimer);
        el.live.textContent = '';
        announceTimer = window.setTimeout(() => {
            if (!state.destroyed) {
                el.live.textContent = message;
            }
        }, 30);
    }

    // -------------------------------------------------------------------------
    // HUD and shared render helpers
    // -------------------------------------------------------------------------
    function getChestHint() {
        const target = nextChestStreak(state.streak);
        return `Next chest at ${target} streak`;
    }

    function renderHud() {
        renderHeartRow(el.hearts, state.lives, MAX_LIVES);
        el.streak.textContent = String(state.streak);
        el.streak.dataset.tier = getStreakTier(state.streak);

        const nextMultiplier = getStreakMultiplier(state.streak + 1);
        el.multiplier.textContent = formatMultiplier(nextMultiplier);
        el.multiplier.title = `Next correct answer: ×${nextMultiplier} streak multiplier`;
        el.multiplier.setAttribute(
            'aria-label',
            `Next correct answer multiplier ${formatMultiplier(nextMultiplier)}`
        );

        el.score.textContent = formatScore(state.score);
        el.qcount.textContent = String(Math.max(1, state.questionNumber));
        el.themeLabel.textContent = state.themeMeta.label;

        const chips = getActiveSkillChips(state.skills);
        renderSkillChips(el.skills, chips, 'Earn a reward chest every 5-streak.');
        el.chestHint.textContent = getChestHint();
    }

    function showScreen(name) {
        Object.entries(el.screens).forEach(([screenName, node]) => {
            if (node) {
                node.hidden = screenName !== name;
            }
        });
    }

    function showOverlay(node, visible) {
        if (node) {
            node.hidden = !visible;
        }
    }

    function hideAllOverlays() {
        showOverlay(el.countdown, false);
        showOverlay(el.reward, false);
        showOverlay(el.revive, false);
        showOverlay(el.gameover, false);
    }

    function resetTimerUi(remainingMs = QUESTION_MS) {
        state.timer.remainingMs = remainingMs;
        state.timer.freezeMs = 0;
        state.timer.resolved = true;
        state.timer.locked = true;
        state.timer.picks = [];
        state.timer.lastAriaSecond = null;
        el.timer.classList.remove('is-low', 'is-critical', 'is-frozen');
        el.timerFill.style.transform = 'scaleX(1)';
        el.freeze.hidden = true;
        state.lastTimerText = formatTimer(remainingMs);
        el.time.textContent = state.lastTimerText;
        el.timerTrack.setAttribute('aria-valuenow', '10');
    }

    function setExplanation(label, text, tone = 'info') {
        el.explainLabel.textContent = label;
        el.explainText.textContent = text;
        el.explanation.dataset.tone = tone;
    }

    function addFloater(text, tone = 'positive') {
        if (!text) {
            return;
        }
        const node = document.createElement('span');
        node.className = `pg-brain__floater pg-brain__floater--${tone}`;
        node.textContent = text;
        el.floaters.append(node);
        window.setTimeout(() => {
            node.remove();
        }, reducedMotion ? 350 : 1150);
    }

    function flashHit() {
        if (reducedMotion) {
            return;
        }
        root.classList.remove('is-hit');
        void root.offsetWidth;
        root.classList.add('is-hit');
        window.clearTimeout(hitTimer);
        hitTimer = window.setTimeout(() => root.classList.remove('is-hit'), 480);
    }

    function updateThemePreview() {
        const selected = state.themeMeta;
        const selectedCount = categoryCounts[selected.id] || 0;
        const scope = selected.id === 'all'
            ? `${questionBankValidation.count} questions across ${CATEGORIES.length - 1} themes`
            : `${selectedCount} ${selected.label} questions in the bank`;
        el.themeSub.textContent = `${scope}. 10 seconds each, ${MAX_LIVES} hearts, endless run.`;
        el.countdownTheme.textContent = selected.label;
        el.themeLabel.textContent = selected.label;
    }

    function selectTheme(themeId, options = {}) {
        if (!state.started || !VALID_THEME_IDS.has(themeId) || state.mode !== 'theme') {
            return false;
        }
        state.selectedTheme = themeId;
        state.themeMeta = getCategoryMeta(themeId);
        el.themes.querySelectorAll('[data-theme-id]').forEach((card) => {
            const selected = card.dataset.themeId === themeId;
            card.classList.toggle('is-selected', selected);
            card.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
        updateThemePreview();
        if (!options.silent) {
            audio.playSelect();
            announce(`${state.themeMeta.label} selected. ${categoryCounts[themeId] || 0} questions in this theme.`);
        }
        return true;
    }

    function beginThemeSelection() {
        state.themeMeta = getCategoryMeta(state.selectedTheme);
        updateThemePreview();
        renderHud();
        showScreen('theme');
        window.requestAnimationFrame(() => {
            if (state.mode !== 'theme' || state.destroyed) {
                return;
            }
            const selectedCard = el.themes.querySelector('.pg-brain__theme-card.is-selected');
            selectedCard?.focus({ preventScroll: true });
        });
    }

    function resetQuestionCard() {
        el.question.textContent = 'Question';
        el.answers.innerHTML = '';
        el.floaters.innerHTML = '';
        el.questionCard.classList.remove('is-correct', 'is-wrong', 'is-timeout', 'is-revive', 'is-second');
        el.frame.classList.remove('is-correct', 'is-wrong', 'is-frozen');
        el.reviveTag.hidden = true;
        setExplanation('Field note', 'Read quickly, trust your brain, and bank points while the clock is high.');
    }

    function flushRecentQuestions() {
        if (state.recentFlushed || state.servedIds.length === 0) {
            return;
        }
        rememberRecentQuestions(state.servedIds.slice());
        state.recentFlushed = true;
    }

    // -------------------------------------------------------------------------
    // Run lifecycle
    // -------------------------------------------------------------------------
    function startRun() {
        if (state.destroyed) {
            return;
        }

        flushRecentQuestions();
        cancelAllTimers();
        cancelAnimationFrame(answerFocusFrame);
        state.runId += 1;
        state.started = true;
        state.mode = 'theme';
        state.pausedFrom = null;
        state.deck = [];
        state.deckIndex = 0;
        state.servedIds = [];
        state.recentFlushed = false;
        state.question = null;
        state.questionNumber = 1;
        state.answered = 0;
        state.correct = 0;
        state.score = 0;
        state.lives = MAX_LIVES;
        state.streak = 0;
        state.bestStreak = 0;
        state.answeredHistory = [];
        state.milestones = 0;
        state.revivesUsed = 0;
        state.revivesWon = 0;
        state.isReviveQuestion = false;
        state.reviveEntry = null;
        state.reviveChoices = [];
        state.skills = createSkillState();
        state.chest = { skill: null, opened: false, revealed: false };
        state.gameOverEmitted = false;
        state.lastTickTs = 0;
        state.lastLiveMessage = '';
        state.countdownMs = 0;
        state.lastCountdownLabel = '';

        root.classList.remove('is-gameover', 'is-hit', 'is-finished');
        hideAllOverlays();
        resetQuestionCard();
        resetTimerUi();
        beginThemeSelection();

        if (!state.rafId) {
            state.rafId = window.requestAnimationFrame(tick);
        }
        announce('Choose a battle theme, then enter the arena.');
        bridge.emit('scoreUpdated', { score: 0 });
    }

    function startCountdown() {
        if (state.destroyed || !state.started || state.mode !== 'theme') {
            return;
        }

        const deck = createQuestionDeck(state.selectedTheme, QUESTIONS, Math.random);
        if (deck.length === 0) {
            announce('No questions are available for this theme yet.');
            return;
        }

        state.deck = deck;
        state.deckIndex = 0;
        state.countdownMs = COUNTDOWN_MS;
        state.lastCountdownLabel = '';
        state.mode = 'countdown';
        state.questionNumber = 1;
        state.answered = 0;
        state.correct = 0;
        state.score = 0;
        state.lives = MAX_LIVES;
        state.streak = 0;
        state.bestStreak = 0;
        state.answeredHistory = [];
        state.milestones = 0;
        state.revivesUsed = 0;
        state.revivesWon = 0;
        state.skills = createSkillState();
        state.chest = { skill: null, opened: false, revealed: false };
        state.lastTickTs = performance.now();

        resetQuestionCard();
        resetTimerUi();
        renderHud();

        showScreen('theme');
        el.countdownTheme.textContent = state.themeMeta.label;
        el.countdownNum.textContent = '3';
        el.countdownCopy.textContent = 'Get ready to think fast.';
        el.countdown.querySelector('.pg-brain__count-card')?.classList.remove('is-go');
        showOverlay(el.countdown, true);
        state.lastCountdownLabel = '3';
        audio.playThemeStart();
        playCountdownStep('3');
        announce(`Entering the ${state.themeMeta.label} arena.`);
    }

    function playCountdownStep(label) {
        if (label === 'GO!') {
            audio.playCountdown(0);
            return;
        }
        const numeric = Number(label);
        if (Number.isFinite(numeric)) {
            audio.playCountdown(numeric);
        }
    }

    function updateCountdown(deltaMs) {
        state.countdownMs = Math.max(0, state.countdownMs - deltaMs);
        const label = state.countdownMs > 2200
            ? '3'
            : state.countdownMs > 1200
                ? '2'
                : state.countdownMs > COUNTDOWN_GO_MS
                    ? '1'
                    : 'GO!';

        if (label !== state.lastCountdownLabel) {
            state.lastCountdownLabel = label;
            el.countdownNum.textContent = label;
            const card = el.countdown.querySelector('.pg-brain__count-card');
            card?.classList.toggle('is-go', label === 'GO!');
            el.countdownCopy.textContent = label === 'GO!'
                ? 'First question incoming!'
                : label === '1'
                    ? 'Lock in. The clock is about to start.'
                    : label === '2'
                        ? 'Read fast. Points are highest early.'
                        : 'Get ready to think fast.';
            playCountdownStep(label);
        }

        if (state.countdownMs <= 0) {
            finishCountdown();
        }
    }

    function finishCountdown() {
        if (state.mode !== 'countdown') {
            return;
        }
        showOverlay(el.countdown, false);
        nextQuestion();
    }

    // -------------------------------------------------------------------------
    // Question presentation
    // -------------------------------------------------------------------------
    function nextQuestion() {
        if (state.destroyed || state.gameOverEmitted) {
            return;
        }

        let raw = null;

        if (state.deckIndex >= state.deck.length) {
            if (state.deck.length > 0) {
                state.deck = createFallbackDeck(
                    state.selectedTheme,
                    QUESTIONS,
                    state.question ? state.question.raw.id : null
                );
                state.deckIndex = 0;
            }
        }

        if (state.deckIndex < state.deck.length) {
            raw = state.deck[state.deckIndex];
            state.deckIndex += 1;
        }

        if (!raw) {
            console.error('[Brain Battle] No question could be served for theme:', state.selectedTheme);
            announce('No questions available. Ending the run.');
            beginGameOverSplash();
            return;
        }

        if (!state.servedIds.includes(raw.id)) {
            state.servedIds.push(raw.id);
        }

        presentQuestion(raw, { revive: false });
    }

    function presentQuestion(raw, { revive = false } = {}) {
        const prepared = prepareQuestion(raw, Math.random);
        const category = getCategoryMeta(raw.category);
        const difficulty = DIFFICULTY_META[raw.difficulty] || DIFFICULTY_META.easy;

        cancelAllTimers();
        state.question = {
            raw,
            answers: prepared.answers,
            correctText: raw.options[raw.correct],
            correctIndex: raw.correct,
        };
        state.isReviveQuestion = Boolean(revive);
        state.reviveEntry = revive ? state.reviveEntry : null;
        state.questionNumber = Math.max(1, revive ? state.answered : state.answered + 1);
        state.timer = {
            remainingMs: QUESTION_MS,
            freezeMs: !revive && state.skills.timeFreezePending ? TIME_FREEZE_MS : 0,
            resolved: false,
            locked: false,
            picks: [],
            secondChanceArmed: !revive && state.skills.secondChance > 0,
            lastAriaSecond: null,
        };

        if (!revive && state.skills.timeFreezePending) {
            state.skills.timeFreezePending = false;
        }

        state.mode = revive ? 'revive-question' : 'question';
        state.lastTickTs = performance.now();
        hideAllOverlays();
        showScreen('arena');

        el.category.textContent = category.label;
        el.category.dataset.category = CATEGORY_CLASS[raw.category] || 'general';
        el.category.style.setProperty('--tag-tone', category.tone);
        el.difficulty.textContent = difficulty.label;
        el.difficulty.dataset.difficulty = raw.difficulty;
        el.difficulty.style.setProperty('--tag-tone', difficulty.tone);
        el.qcount.textContent = String(state.questionNumber);
        el.reviveTag.hidden = !revive;

        el.question.textContent = raw.question;
        el.questionCard.classList.remove('is-correct', 'is-wrong', 'is-timeout', 'is-second');
        el.questionCard.classList.toggle('is-revive', Boolean(revive));
        el.frame.classList.remove('is-correct', 'is-wrong', 'is-frozen');
        el.floaters.innerHTML = '';

        const answerButtons = renderAnswerButtons(el.answers, prepared.answers);
        answerButtons.forEach((button) => {
            button.setAttribute('aria-describedby', 'pg-brain-question');
        });

        el.timer.classList.remove('is-low', 'is-critical');
        el.timerFill.style.transform = 'scaleX(1)';
        el.timerTrack.setAttribute('aria-valuenow', '10');
        state.lastTimerText = formatTimer(QUESTION_MS);
        el.time.textContent = state.lastTimerText;

        if (state.timer.freezeMs > 0) {
            el.timer.classList.add('is-frozen');
            el.frame.classList.add('is-frozen');
            el.freeze.hidden = false;
            el.freezeTime.textContent = formatTimer(state.timer.freezeMs);
            setExplanation(
                'Time Freeze active',
                `The clock is frozen for ${formatTimer(state.timer.freezeMs)} seconds. Pick carefully before it starts.`,
                'freeze'
            );
            audio.playFreeze();
            announce(`Time Freeze! ${formatTimer(state.timer.freezeMs)} seconds before the clock starts.`);
        } else if (revive) {
            el.freeze.hidden = true;
            setExplanation('Revive replay', `Answer correctly for +${REVIVE_BONUS_POINTS} points and resume. Wrong or timeout ends the run.`, 'revive');
            announce('Revive question. Answer for 500 bonus points.');
        } else if (state.timer.secondChanceArmed) {
            el.freeze.hidden = true;
            setExplanation('Second Chance armed', 'One wrong pick can be changed on this question. The timer keeps running.', 'second');
        } else {
            el.freeze.hidden = true;
            setExplanation(
                'Field note',
                'Faster answers score more. A 5-streak opens a reward chest.',
                'info'
            );
        }

        renderHud();
        bridge.emit('scoreUpdated', { score: state.score });

        cancelAnimationFrame(answerFocusFrame);
        answerFocusFrame = window.requestAnimationFrame(() => {
            if (state.destroyed || state.mode === 'paused') {
                return;
            }
            const first = el.answers.querySelector('[data-answer-index="0"]');
            first?.focus({ preventScroll: true });
        });

        if (!state.timer.freezeMs && !revive) {
            announce(`Question ${state.questionNumber}. ${category.label}. ${difficulty.label}.`);
        }
    }

    // -------------------------------------------------------------------------
    // Main frame loop (pause-aware)
    // -------------------------------------------------------------------------
    function tick(now) {
        if (state.destroyed) {
            return;
        }
        state.rafId = window.requestAnimationFrame(tick);

        if (state.lastTickTs === 0) {
            state.lastTickTs = now;
            return;
        }

        const rawDelta = now - state.lastTickTs;
        state.lastTickTs = now;
        if (state.mode === 'paused') {
            return;
        }

        // A throttled/background frame must not consume seconds instantly.
        const delta = Math.min(180, Math.max(0, rawDelta));

        if (state.mode === 'countdown') {
            updateCountdown(delta);
            return;
        }

        if ((state.mode === 'question' || state.mode === 'revive-question') && !state.timer.resolved) {
            updateQuestionTimer(delta);
        }
    }

    function updateQuestionTimer(deltaMs) {
        let activeDelta = deltaMs;

        if (state.timer.freezeMs > 0) {
            const frozenUse = Math.min(activeDelta, state.timer.freezeMs);
            state.timer.freezeMs = Math.max(0, state.timer.freezeMs - frozenUse);
            activeDelta -= frozenUse;

            if (state.timer.freezeMs <= 0) {
                el.timer.classList.remove('is-frozen');
                el.frame.classList.remove('is-frozen');
                el.freeze.hidden = true;
                setExplanation(
                    'Field note',
                    'Time Freeze over — the clock is running. Bank points before it drops.',
                    'info'
                );
                audio.playSkillActivated();
                announce('Time Freeze over. Clock running.');
            } else {
                el.freezeTime.textContent = formatTimer(state.timer.freezeMs);
            }
        }

        if (activeDelta > 0) {
            state.timer.remainingMs = Math.max(0, state.timer.remainingMs - activeDelta);
        }

        renderTimer();

        if (state.timer.remainingMs <= 0 && !state.timer.resolved) {
            handleTimeout();
        }
    }

    function renderTimer() {
        const remaining = Math.max(0, state.timer.remainingMs);
        const ratio = Math.min(1, remaining / QUESTION_MS);
        const text = formatTimer(remaining);

        el.timerFill.style.transform = `scaleX(${ratio.toFixed(4)})`;

        if (text !== state.lastTimerText) {
            state.lastTimerText = text;
            el.time.textContent = text;
        }

        const ariaSecond = Math.ceil(remaining / 1000);
        if (ariaSecond !== state.timer.lastAriaSecond) {
            state.timer.lastAriaSecond = ariaSecond;
            el.timerTrack.setAttribute('aria-valuenow', String(ariaSecond));
        }

        const isLow = remaining <= 3500;
        const isCritical = remaining <= 1500;
        el.timer.classList.toggle('is-low', isLow);
        el.timer.classList.toggle('is-critical', isCritical);
        el.timerFill.classList.toggle('is-low', isLow);
        el.timerFill.classList.toggle('is-critical', isCritical);
    }

    // -------------------------------------------------------------------------
    // Answer resolution, score rules, and penalties
    // -------------------------------------------------------------------------
    const FEEDBACK_WRONG_MS = reducedMotion ? 850 : 1750;
    const FEEDBACK_FATAL_MS = reducedMotion ? 1050 : 2050;
    const REWARD_SHAKE_MS = reducedMotion ? 250 : 700;
    const REVIVE_RESULT_MS = reducedMotion ? 750 : 1400;
    const GAMEOVER_SPLASH_MS = reducedMotion ? 900 : 1550;

    function scheduleForRun(key, delayMs, callback) {
        const runId = state.runId;
        schedule(key, delayMs, () => {
            if (runId !== state.runId) {
                return;
            }
            callback();
        });
    }

    function getAnswerButton(index) {
        return el.answers.querySelector(`[data-answer-index="${index}"]`);
    }

    function getCorrectButtonIndex() {
        if (!state.question) {
            return -1;
        }
        return state.question.answers.findIndex((answer) => answer.isCorrect);
    }

    function setAnswerMark(button, iconName) {
        const mark = button?.querySelector('.pg-brain__answer-mark');
        if (mark) {
            mark.innerHTML = iconName ? iconSvg(iconName) : '';
        }
    }

    function lockAnswerButtons(pickedIndex, { timedOut = false } = {}) {
        const correctIndex = getCorrectButtonIndex();
        el.answers.querySelectorAll('[data-answer-index]').forEach((button) => {
            const index = Number(button.dataset.answerIndex);
            button.disabled = true;
            button.classList.remove('is-correct', 'is-wrong', 'is-dimmed', 'is-void');

            if (index === correctIndex) {
                button.classList.add('is-correct');
                setAnswerMark(button, 'check');
            } else if (!timedOut && index === pickedIndex) {
                button.classList.add('is-wrong');
                setAnswerMark(button, 'cross');
            } else {
                button.classList.add('is-dimmed');
            }
        });
    }

    function stopQuestionClock() {
        state.timer.resolved = true;
        state.timer.locked = true;
        state.timer.freezeMs = 0;
        state.mode = 'feedback';
        el.timer.classList.remove('is-frozen');
        el.frame.classList.remove('is-frozen');
        el.freeze.hidden = true;
    }

    function recordAnswered({ raw, chosenText, wasCorrect, timedOut = false }) {
        const entry = {
            id: raw.id,
            raw,
            question: raw.question,
            category: raw.category,
            difficulty: raw.difficulty,
            chosenText: chosenText || null,
            correctText: raw.options[raw.correct],
            wasCorrect,
            timedOut,
        };
        state.answeredHistory.push(entry);
        if (state.answeredHistory.length > MAX_ANSWER_HISTORY) {
            state.answeredHistory.shift();
        }
        return entry;
    }

    function expireSecondChance() {
        if (state.skills.secondChance > 0) {
            state.skills.secondChance = 0;
        }
    }

    function consumeDoubleCharge() {
        if (state.skills.doubleQuestions > 0) {
            state.skills.doubleQuestions = Math.max(0, state.skills.doubleQuestions - 1);
        }
    }

    function getAnswerText(index) {
        const answer = state.question?.answers?.[index];
        return answer ? answer.text : '';
    }

    function handleAnswer(index) {
        if (state.destroyed || !state.started || (state.mode !== 'question' && state.mode !== 'revive-question')) {
            return;
        }
        if (state.timer.resolved || state.timer.locked) {
            return;
        }

        const button = getAnswerButton(index);
        const answer = state.question?.answers?.[index];
        if (!button || !answer || button.disabled) {
            return;
        }

        if (state.isReviveQuestion) {
            if (answer.isCorrect) {
                finalizeReviveCorrect(index);
            } else {
                finalizeReviveWrong(index);
            }
            return;
        }

        if (answer.isCorrect) {
            finalizeCorrect(index);
            return;
        }

        if (state.timer.secondChanceArmed) {
            useSecondChance(index);
            return;
        }

        finalizeWrong(index, { timedOut: false });
    }

    function advanceAfterCorrect(totalPoints) {
        nextQuestion();
        el.questionCard.classList.add('is-correct');
        el.frame.classList.add('is-correct');
        addFloater(`+${formatScore(totalPoints)}`, 'positive');
        window.setTimeout(() => {
            el.questionCard.classList.remove('is-correct');
            el.frame.classList.remove('is-correct');
        }, reducedMotion ? 160 : 520);
    }

    function finalizeCorrect(index) {
        if (state.timer.resolved || !state.question) {
            return;
        }

        const raw = state.question.raw;
        const remainingMs = state.timer.remainingMs;
        const previousStreak = state.streak;
        const previousTier = getStreakTier(previousStreak);
        const doubleActive = state.skills.doubleQuestions > 0;

        stopQuestionClock();
        state.answered += 1;
        state.correct += 1;
        state.streak += 1;
        state.bestStreak = Math.max(state.bestStreak, state.streak);
        state.timer.picks.push(index);

        const result = calculateScore(remainingMs, state.streak, doubleActive);
        state.score += result.total;
        bridge.emit('scoreUpdated', { score: state.score });

        consumeDoubleCharge();
        expireSecondChance();
        recordAnswered({
            raw,
            chosenText: state.question.answers[index].text,
            wasCorrect: true,
        });

        lockAnswerButtons(index);
        el.questionCard.classList.add('is-correct');
        el.frame.classList.add('is-correct');
        window.setTimeout(() => el.frame.classList.remove('is-correct'), reducedMotion ? 160 : 520);
        setAnswerMark(getAnswerButton(index), 'check');
        addFloater(`+${formatScore(result.total)}`, 'positive');

        const doubleNote = result.doubleMultiplier > 1 ? ' × 2 Double Points' : '';
        setExplanation(
            `Correct · +${formatScore(result.total)} pts`,
            `${raw.explanation} Score: ${result.speedBase} base × ${formatMultiplier(result.streakMultiplier)} streak${doubleNote} = ${formatScore(result.total)}.`,
            'correct'
        );

        audio.playCorrect(state.streak);
        if (getStreakTier(state.streak) !== previousTier) {
            audio.playStreak(state.streak);
        }

        const milestone = state.streak % STREAK_MILESTONE === 0;
        if (milestone) {
            audio.playMilestone();
        }
        announce(
            `Correct! ${formatScore(result.total)} points. Streak ${state.streak}.${milestone ? ' Reward chest unlocked.' : ''}`
        );

        renderHud();

        if (milestone) {
            scheduleForRun('advance', 0, openRewardChest);
        } else {
            scheduleForRun('advance', 0, () => advanceAfterCorrect(result.total));
        }
    }

    function useSecondChance(index) {
        if (!state.timer.secondChanceArmed) {
            return;
        }

        state.timer.secondChanceArmed = false;
        state.timer.picks.push(index);
        state.skills.secondChance = 0;

        const button = getAnswerButton(index);
        if (button) {
            button.disabled = true;
            button.classList.add('is-void');
            setAnswerMark(button, 'cross');
        }

        el.questionCard.classList.add('is-second');
        window.setTimeout(() => el.questionCard.classList.remove('is-second'), reducedMotion ? 200 : 600);
        setExplanation(
            'Second Chance used',
            `That pick was not correct. Pick another answer — the clock is still running.`,
            'second'
        );
        addFloater('SECOND CHANCE', 'notice');
        renderHud();
        audio.playSecondChance();
        announce('Second Chance used. Pick another answer. The clock is still running.');
    }

    function finalizeWrong(index, { timedOut = false } = {}) {
        if (state.timer.resolved || !state.question) {
            return;
        }

        const raw = state.question.raw;
        const chosenText = timedOut ? '' : getAnswerText(index);
        const previousStreak = state.streak;
        stopQuestionClock();
        state.timer.picks.push(index);
        state.answered += 1;

        let streakSaved = false;
        if (state.skills.streakGuard > 0) {
            state.skills.streakGuard = 0;
            streakSaved = true;
        } else {
            state.streak = 0;
        }

        let heartBlocked = false;
        let lifeLost = false;
        if (state.skills.heartGuard > 0) {
            state.skills.heartGuard = 0;
            heartBlocked = true;
        } else {
            state.lives = Math.max(0, state.lives - 1);
            lifeLost = true;
        }

        const fatal = state.lives <= 0;
        consumeDoubleCharge();
        expireSecondChance();
        recordAnswered({
            raw,
            chosenText,
            wasCorrect: false,
            timedOut,
        });

        if (timedOut) {
            state.timer.remainingMs = 0;
            renderTimer();
        }

        lockAnswerButtons(index, { timedOut });
        el.questionCard.classList.add(timedOut ? 'is-timeout' : 'is-wrong');
        el.frame.classList.add('is-wrong');
        window.setTimeout(() => el.frame.classList.remove('is-wrong'), reducedMotion ? 160 : 520);

        const notes = [];
        notes.push(timedOut ? "Time's up." : `You picked ${chosenText}.`);
        notes.push(`Correct answer: ${raw.options[raw.correct]}.`);
        if (streakSaved) {
            notes.push('Streak Guard kept your streak alive.');
        } else if (previousStreak > 0) {
            notes.push('Streak reset to 0.');
        }
        if (heartBlocked) {
            notes.push('Heart Guard blocked the heart loss.');
        } else {
            notes.push('One heart lost.');
        }

        setExplanation(
            timedOut ? `Time's up · ${raw.options[raw.correct]}` : `Not quite · ${raw.options[raw.correct]}`,
            `${notes.join(' ')} ${raw.explanation}`,
            'wrong'
        );

        addFloater(
            heartBlocked
                ? 'HEART GUARD'
                : streakSaved
                    ? 'STREAK SAVED'
                    : '-1 HEART',
            heartBlocked || streakSaved ? 'guard' : 'negative'
        );

        if (timedOut) {
            audio.playTimeout();
        } else {
            audio.playWrong();
        }
        if (heartBlocked || streakSaved) {
            audio.playGuardBlock();
        }
        if (lifeLost) {
            audio.playLifeLost();
            flashHit();
        }

        const reviveAvailable = fatal && state.skills.revive > 0 && state.answeredHistory.length > 0;
        announce(
            `${timedOut ? "Time's up." : 'Wrong answer.'} Correct answer: ${raw.options[raw.correct]}. ` +
            `${heartBlocked ? 'Heart Guard blocked the damage.' : 'One heart lost.'} ` +
            `${fatal ? (reviveAvailable ? 'Revive available.' : 'Run over.') : ''}`
        );

        renderHud();

        if (fatal) {
            if (reviveAvailable) {
                scheduleForRun('revive-offer', FEEDBACK_FATAL_MS, openReviveOffer);
            } else {
                scheduleForRun('gameover', FEEDBACK_FATAL_MS, beginGameOverSplash);
            }
            return;
        }

        scheduleForRun('advance', FEEDBACK_WRONG_MS, nextQuestion);
    }

    function handleTimeout() {
        if (state.timer.resolved) {
            return;
        }
        state.timer.remainingMs = 0;
        renderTimer();
        if (state.isReviveQuestion) {
            finalizeReviveWrong(-1, { timedOut: true });
        } else {
            finalizeWrong(-1, { timedOut: true });
        }
    }

    // -------------------------------------------------------------------------
    // Streak reward chest and skills
    // -------------------------------------------------------------------------
    function openRewardChest() {
        if (state.destroyed) {
            return;
        }

        cancelAllTimers();
        state.mode = 'reward';
        state.milestones += 1;
        state.chest = { skill: null, opened: false, revealed: false };

        el.chest.classList.remove('is-open', 'is-shaking', 'is-revealed');
        el.rewardReveal.hidden = true;
        el.rewardIcon.innerHTML = '';
        el.rewardName.textContent = 'Skill';
        el.rewardDesc.textContent = '';
        el.rewardUsage.textContent = '';
        el.rewardCopy.textContent = `You reached a ${state.streak}-streak. Open the chest to claim a battle skill.`;
        el.openChestBtn.hidden = false;
        el.openChestBtn.disabled = false;
        el.rewardContinueBtn.hidden = true;

        showOverlay(el.reward, true);
        renderHud();
        audio.playChestRattle();
        announce('Reward chest unlocked. Open it to claim a skill.');

        window.requestAnimationFrame(() => {
            if (!state.destroyed && state.mode === 'reward') {
                el.openChestBtn.focus({ preventScroll: true });
            }
        });
    }

    function openChestNow() {
        if (state.destroyed || state.mode !== 'reward' || state.chest.opened) {
            return;
        }
        state.chest.opened = true;
        el.openChestBtn.disabled = true;
        el.openChestBtn.classList.add('is-loading');
        el.chest.classList.add('is-shaking');
        audio.playChestOpen();
        announce('Opening reward chest.');

        scheduleForRun('reward-reveal', REWARD_SHAKE_MS, revealChestSkill);
    }

    function revealChestSkill() {
        if (state.destroyed || state.mode !== 'reward') {
            return;
        }

        const skill = pickSkill({ skills: state.skills }, Math.random);
        const acquired = acquireSkill(skill, state.skills);

        if (acquired.instantPoints > 0) {
            state.score += acquired.instantPoints;
            bridge.emit('scoreUpdated', { score: state.score });
        }

        state.chest.skill = skill.id;
        state.chest.revealed = true;

        el.chest.classList.remove('is-shaking');
        el.chest.classList.add('is-open', 'is-revealed');
        el.openChestBtn.hidden = true;
        el.openChestBtn.classList.remove('is-loading');
        el.rewardReveal.hidden = false;
        el.rewardIcon.style.setProperty('--skill-tone', skill.tone);
        el.rewardIcon.innerHTML = iconSvg(skill.icon);
        el.rewardName.textContent = skill.name;
        el.rewardDesc.textContent = skill.description;
        el.rewardUsage.textContent = acquired.usage;
        el.rewardCopy.textContent = acquired.instantPoints > 0
            ? `Lucky Bonus! +${formatScore(acquired.instantPoints)} points added instantly.`
            : 'Skill acquired. It is active for the next part of your run.';
        el.rewardContinueBtn.hidden = false;

        audio.playSkillAcquired();
        renderHud();
        announce(`${skill.name} acquired. ${acquired.usage}`);
        window.requestAnimationFrame(() => {
            if (!state.destroyed && state.mode === 'reward') {
                el.rewardContinueBtn.focus({ preventScroll: true });
            }
        });
    }

    function continueFromReward() {
        if (state.destroyed || state.mode !== 'reward' || !state.chest.revealed) {
            return;
        }
        showOverlay(el.reward, false);
        audio.playSkillActivated();
        nextQuestion();
    }

    // -------------------------------------------------------------------------
    // Revive flow
    // -------------------------------------------------------------------------
    function openReviveOffer() {
        if (state.destroyed || state.gameOverEmitted) {
            return;
        }
        if (state.skills.revive <= 0 || state.answeredHistory.length === 0) {
            beginGameOverSplash();
            return;
        }

        cancelAllTimers();
        state.mode = 'revive';
        state.skills.revive = 0;
        state.lives = 1;
        state.revivesUsed += 1;
        state.reviveEntry = null;
        state.timer.resolved = true;

        state.reviveChoices = state.answeredHistory.slice(-3).reverse();
        el.reviveList.innerHTML = '';

        state.reviveChoices.forEach((entry, index) => {
            const category = getCategoryMeta(entry.category);
            const difficulty = DIFFICULTY_META[entry.difficulty] || DIFFICULTY_META.easy;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'pg-brain__revive-choice';
            button.dataset.reviveIndex = String(index);
            button.setAttribute('aria-label', `Replay question: ${entry.question}`);

            const meta = document.createElement('span');
            meta.className = 'pg-brain__revive-meta';
            meta.textContent = `${category.label} · ${difficulty.label}`;

            const title = document.createElement('strong');
            title.className = 'pg-brain__revive-question';
            title.textContent = entry.question;

            const pick = document.createElement('span');
            pick.className = 'pg-brain__revive-pick';
            pick.textContent = entry.timedOut
                ? 'You timed out on this question'
                : `Your previous pick: ${entry.chosenText || '—'}`;

            button.append(meta, title, pick);
            el.reviveList.append(button);
        });

        showOverlay(el.revive, true);
        renderHud();
        audio.playReviveOffered();
        announce('Revive available. Choose one previous question to replay for 500 bonus points.');

        window.requestAnimationFrame(() => {
            if (state.destroyed || state.mode !== 'revive') {
                return;
            }
            el.reviveList.querySelector('[data-revive-index]')?.focus({ preventScroll: true });
        });
    }

    function startReviveReplay(index) {
        if (state.destroyed || state.mode !== 'revive') {
            return;
        }
        const entry = state.reviveChoices[index];
        if (!entry) {
            return;
        }

        state.reviveEntry = entry;
        showOverlay(el.revive, false);
        audio.playSelect();
        presentQuestion(entry.raw, { revive: true });
    }

    function finalizeReviveCorrect(index) {
        if (state.timer.resolved || !state.question) {
            return;
        }

        const raw = state.question.raw;
        stopQuestionClock();
        state.timer.picks.push(index);
        state.score += REVIVE_BONUS_POINTS;
        state.revivesWon += 1;
        bridge.emit('scoreUpdated', { score: state.score });

        lockAnswerButtons(index);
        el.questionCard.classList.add('is-correct');
        el.frame.classList.add('is-correct');
        window.setTimeout(() => el.frame.classList.remove('is-correct'), reducedMotion ? 160 : 520);
        addFloater(`+${formatScore(REVIVE_BONUS_POINTS)}`, 'revive');

        setExplanation(
            `Revive success · +${formatScore(REVIVE_BONUS_POINTS)} pts`,
            `${raw.explanation} Your run continues with one heart restored.`,
            'revive'
        );
        audio.playReviveSuccess();
        announce(`Revive success! ${REVIVE_BONUS_POINTS} bonus points. The run continues.`);
        renderHud();

        scheduleForRun('revive-resume', REVIVE_RESULT_MS, () => {
            state.isReviveQuestion = false;
            state.reviveEntry = null;
            nextQuestion();
        });
    }

    function finalizeReviveWrong(index, { timedOut = false } = {}) {
        if (state.timer.resolved || !state.question) {
            return;
        }

        const raw = state.question.raw;
        stopQuestionClock();
        state.timer.picks.push(index);
        state.lives = 0;

        if (timedOut) {
            state.timer.remainingMs = 0;
            renderTimer();
        }

        lockAnswerButtons(index, { timedOut });
        el.questionCard.classList.add(timedOut ? 'is-timeout' : 'is-wrong');
        el.frame.classList.add('is-wrong');
        window.setTimeout(() => el.frame.classList.remove('is-wrong'), reducedMotion ? 160 : 520);

        setExplanation(
            'Revive failed',
            `${timedOut ? "Time's up." : 'The replay answer was wrong.'} Correct answer: ${raw.options[raw.correct]}. ${raw.explanation}`,
            'wrong'
        );

        if (timedOut) {
            audio.playTimeout();
        } else {
            audio.playWrong();
        }
        audio.playLifeLost();
        flashHit();
        renderHud();
        announce('Revive failed. The run is over.');

        scheduleForRun('gameover', REVIVE_RESULT_MS, beginGameOverSplash);
    }

    // -------------------------------------------------------------------------
    // Game over summary and handoff to the shared modal
    // -------------------------------------------------------------------------
    function getAccuracy() {
        if (state.answered <= 0) {
            return 0;
        }
        return Math.round((state.correct / state.answered) * 100);
    }

    function beginGameOverSplash() {
        if (state.destroyed || state.gameOverEmitted) {
            return;
        }

        cancelAllTimers();
        state.mode = 'gameover';
        bridge.emit('gameplayEnded');
        state.timer.resolved = true;
        state.timer.locked = true;
        state.timer.freezeMs = 0;
        el.freeze.hidden = true;
        el.timer.classList.remove('is-frozen');
        el.frame.classList.remove('is-frozen');

        hideAllOverlays();
        showOverlay(el.gameover, true);
        root.classList.add('is-gameover');

        el.finalScore.textContent = formatScore(state.score);
        el.finalQuestions.textContent = String(state.answered);
        el.finalStreak.textContent = String(state.bestStreak);
        el.finalAccuracy.textContent = `${getAccuracy()}%`;

        renderHud();
        audio.playGameOver();
        announce(`Run complete. Final score ${formatScore(state.score)}. ${state.answered} questions answered. Best streak ${state.bestStreak}.`);

        window.requestAnimationFrame(() => {
            if (!state.destroyed && state.mode === 'gameover') {
                el.seeResultsBtn.focus({ preventScroll: true });
            }
        });

        scheduleForRun('gameover-emit', GAMEOVER_SPLASH_MS, emitGameOver);
    }

    function emitGameOver() {
        if (state.destroyed || state.gameOverEmitted) {
            return;
        }

        state.gameOverEmitted = true;
        cancelTimer('gameover-emit');
        showOverlay(el.gameover, false);
        root.classList.add('is-finished');
        flushRecentQuestions();

        let durationSeconds = 1;
        try {
            if (typeof bridge.getElapsedSeconds === 'function') {
                durationSeconds = Math.max(1, Math.floor(Number(bridge.getElapsedSeconds()) || 1));
            }
        } catch (_error) {
            durationSeconds = 1;
        }

        bridge.emit('gameOver', {
            score: Math.max(0, Math.floor(state.score)),
            durationSeconds,
            meta: {
                theme: state.selectedTheme,
                questions: state.answered,
                correct: state.correct,
                accuracy: getAccuracy(),
                bestStreak: state.bestStreak,
                milestones: state.milestones,
                revivesUsed: state.revivesUsed,
                revivesWon: state.revivesWon,
            },
        });
    }

    // -------------------------------------------------------------------------
    // Pause ownership stays with the shared bridge; this module only freezes
    // its own frame loop and pending transitions.
    // -------------------------------------------------------------------------
    function pauseGame() {
        if (state.destroyed || state.mode === 'paused' || state.gameOverEmitted) {
            return;
        }
        state.pausedFrom = state.mode;
        state.mode = 'paused';
        state.lastTickTs = 0;
        freezePhaseTimers();
    }

    function resumeGame() {
        if (state.destroyed || state.mode !== 'paused') {
            return;
        }
        state.mode = state.pausedFrom || 'question';
        state.pausedFrom = null;
        state.lastTickTs = performance.now();
        resumePhaseTimers();
    }

    // -------------------------------------------------------------------------
    // Keyboard input: the bridge prevents page scroll during play, so every
    // game key is handled explicitly here. Space is activated manually because
    // the shell calls preventDefault() on it while the run is playing.
    // -------------------------------------------------------------------------
    function onGlobalKeyDown(event) {
        if (state.destroyed || state.mode === 'paused') {
            return;
        }

        audio.unlock();
        if (event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }

        const target = event.target;
        if (target instanceof HTMLElement) {
            const tag = target.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable) {
                return;
            }
        }

        const key = event.key;
        if (!state.started) {
            return;
        }

        if (key === ' ' || key === 'Spacebar') {
            const active = document.activeElement;
            if (active instanceof HTMLElement && active.tagName === 'BUTTON' && root.contains(active)) {
                event.preventDefault();
                active.click();
            }
            return;
        }

        if (state.mode === 'question' || state.mode === 'revive-question') {
            if (/^[1-4]$/.test(key)) {
                event.preventDefault();
                handleAnswer(Number(key) - 1);
                return;
            }

            const letter = key.toLowerCase();
            if (letter === 'a' || letter === 'b' || letter === 'c' || letter === 'd') {
                event.preventDefault();
                handleAnswer(letter.charCodeAt(0) - 97);
                return;
            }

            if (['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown', 'Home', 'End'].includes(key)) {
                const buttons = Array.from(el.answers.querySelectorAll('[data-answer-index]:not([disabled])'));
                if (!buttons.length) {
                    return;
                }
                const currentIndex = buttons.indexOf(document.activeElement);
                let nextIndex = 0;

                if (key === 'End') {
                    nextIndex = buttons.length - 1;
                } else if (key === 'ArrowLeft' || key === 'ArrowUp') {
                    nextIndex = currentIndex <= 0 ? buttons.length - 1 : currentIndex - 1;
                } else if (key === 'Home') {
                    nextIndex = 0;
                } else {
                    nextIndex = currentIndex < 0 ? 0 : (currentIndex + 1) % buttons.length;
                }

                event.preventDefault();
                buttons[nextIndex].focus({ preventScroll: true });
                return;
            }
            return;
        }

        if (state.mode === 'theme') {
            if (['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown', 'Home', 'End'].includes(key)) {
                const focusables = Array.from(
                    el.screens.theme.querySelectorAll('.pg-brain__theme-card, [data-brain-begin]')
                );
                if (!focusables.length) {
                    return;
                }
                const currentIndex = focusables.indexOf(document.activeElement);
                let nextIndex = 0;

                if (key === 'End') {
                    nextIndex = focusables.length - 1;
                } else if (key === 'ArrowLeft' || key === 'ArrowUp') {
                    nextIndex = currentIndex <= 0 ? focusables.length - 1 : currentIndex - 1;
                } else if (key === 'Home') {
                    nextIndex = 0;
                } else {
                    nextIndex = currentIndex < 0 ? 0 : (currentIndex + 1) % focusables.length;
                }

                event.preventDefault();
                focusables[nextIndex].focus({ preventScroll: true });
            }
            return;
        }

        if (state.mode === 'revive') {
            if (['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown', 'Home', 'End'].includes(key)) {
                const choices = Array.from(el.reviveList.querySelectorAll('[data-revive-index]'));
                if (!choices.length) {
                    return;
                }
                const currentIndex = choices.indexOf(document.activeElement);
                let nextIndex = 0;

                if (key === 'End') {
                    nextIndex = choices.length - 1;
                } else if (key === 'ArrowLeft' || key === 'ArrowUp') {
                    nextIndex = currentIndex <= 0 ? choices.length - 1 : currentIndex - 1;
                } else if (key === 'Home') {
                    nextIndex = 0;
                } else {
                    nextIndex = currentIndex < 0 ? 0 : (currentIndex + 1) % choices.length;
                }

                event.preventDefault();
                choices[nextIndex].focus({ preventScroll: true });
            }
        }
    }

    function bindEvents() {
        el.themes.addEventListener('click', (event) => {
            const targetEl = event.target instanceof Element ? event.target : null;
            const card = targetEl ? targetEl.closest('[data-theme-id]') : null;
            if (!card || !el.themes.contains(card)) {
                return;
            }
            selectTheme(card.dataset.themeId || 'all');
        });

        el.beginBtn.addEventListener('click', () => {
            if (state.mode === 'theme') {
                startCountdown();
            }
        });

        el.answers.addEventListener('click', (event) => {
            const targetEl = event.target instanceof Element ? event.target : null;
            const button = targetEl ? targetEl.closest('[data-answer-index]') : null;
            if (!button || !el.answers.contains(button)) {
                return;
            }
            handleAnswer(Number(button.dataset.answerIndex));
        });

        el.openChestBtn.addEventListener('click', openChestNow);
        el.rewardContinueBtn.addEventListener('click', continueFromReward);

        el.reviveList.addEventListener('click', (event) => {
            const targetEl = event.target instanceof Element ? event.target : null;
            const button = targetEl ? targetEl.closest('[data-revive-index]') : null;
            if (!button || !el.reviveList.contains(button)) {
                return;
            }
            startReviveReplay(Number(button.dataset.reviveIndex));
        });

        el.seeResultsBtn.addEventListener('click', emitGameOver);

        root.addEventListener('pointerdown', () => audio.unlock(), { passive: true });
        window.addEventListener('keydown', onGlobalKeyDown);
    }

    // -------------------------------------------------------------------------
    // Localhost-only QA bridge (?brain_debug=1)
    // -------------------------------------------------------------------------
    const debugEnabled = isLocalDebugEnabled();

    function buildSnapshot() {
        const chips = getActiveSkillChips(state.skills);
        const current = state.question;
        const correctIndex = current ? current.answers.findIndex((answer) => answer.isCorrect) : -1;

        return {
            mode: state.mode,
            theme: state.selectedTheme,
            themeLabel: state.themeMeta.label,
            score: state.score,
            lives: state.lives,
            streak: state.streak,
            bestStreak: state.bestStreak,
            nextMultiplier: getStreakMultiplier(state.streak + 1),
            answered: state.answered,
            correct: state.correct,
            accuracy: getAccuracy(),
            questionNumber: state.questionNumber,
            deckIndex: state.deckIndex,
            deckLength: state.deck.length,
            deckRemaining: Math.max(0, state.deck.length - state.deckIndex),
            servedCount: state.servedIds.length,
            remainingMs: Math.round(state.timer.remainingMs),
            freezeMs: Math.round(state.timer.freezeMs),
            timerResolved: state.timer.resolved,
            timerLocked: state.timer.locked,
            picks: state.timer.picks.slice(),
            secondChanceArmed: state.timer.secondChanceArmed,
            skills: { ...state.skills },
            chips: chips.map((chip) => ({ id: chip.id, detail: chip.detail })),
            milestones: state.milestones,
            revivesUsed: state.revivesUsed,
            revivesWon: state.revivesWon,
            isReviveQuestion: state.isReviveQuestion,
            reviveChoices: state.reviveChoices.map((entry) => ({
                id: entry.id,
                question: entry.question,
                wasCorrect: entry.wasCorrect,
            })),
            answeredHistory: state.answeredHistory.map((entry) => ({
                id: entry.id,
                question: entry.question,
                wasCorrect: entry.wasCorrect,
                timedOut: entry.timedOut,
            })),
            currentQuestion: current ? {
                id: current.raw.id,
                category: current.raw.category,
                difficulty: current.raw.difficulty,
                question: current.raw.question,
                options: current.answers.map((answer) => answer.text),
                correctIndex,
                correctText: current.correctText,
                explanation: current.raw.explanation,
            } : null,
            gameOverEmitted: state.gameOverEmitted,
            themeCounts: { ...categoryCounts },
            bankValidation: {
                ok: questionBankValidation.ok,
                count: questionBankValidation.count,
                errors: questionBankValidation.errors.slice(),
                distribution: { ...questionBankValidation.distribution },
            },
        };
    }

    function setupDebugBridge() {
        if (!debugEnabled) {
            return;
        }

        window.__brainDebug = {
            snapshot: buildSnapshot,
            validation: () => ({
                ok: questionBankValidation.ok,
                count: questionBankValidation.count,
                errors: questionBankValidation.errors.slice(),
                distribution: { ...questionBankValidation.distribution },
                counts: { ...categoryCounts },
            }),
            chooseTheme: (themeId) => selectTheme(themeId, { silent: true }),
            begin: () => {
                if (state.mode !== 'theme') {
                    return false;
                }
                startCountdown();
                return true;
            },
            startWithTheme: (themeId) => {
                if (state.mode !== 'theme' || !VALID_THEME_IDS.has(themeId)) {
                    return false;
                }
                selectTheme(themeId, { silent: true });
                startCountdown();
                return true;
            },
            skipCountdown: () => {
                if (state.mode !== 'countdown') {
                    return false;
                }
                state.countdownMs = 0;
                finishCountdown();
                return true;
            },
            answer: (index) => {
                if (!Number.isInteger(index)) {
                    return false;
                }
                handleAnswer(index);
                return true;
            },
            answerCorrect: () => {
                if (!state.question || (state.mode !== 'question' && state.mode !== 'revive-question')) {
                    return -1;
                }
                const index = state.question.answers.findIndex((answer) => answer.isCorrect);
                if (index < 0) {
                    return -1;
                }
                handleAnswer(index);
                return index;
            },
            answerWrong: () => {
                if (!state.question || (state.mode !== 'question' && state.mode !== 'revive-question')) {
                    return -1;
                }
                const index = state.question.answers.findIndex(
                    (answer, answerIndex) => !answer.isCorrect && !state.timer.picks.includes(answerIndex)
                );
                if (index < 0) {
                    return -1;
                }
                handleAnswer(index);
                return index;
            },
            timeoutNow: () => {
                if (state.timer.resolved || (state.mode !== 'question' && state.mode !== 'revive-question')) {
                    return false;
                }
                state.timer.remainingMs = 0;
                renderTimer();
                handleTimeout();
                return true;
            },
            setTime: (ms) => {
                const next = Math.max(0, Math.min(QUESTION_MS, Math.floor(Number(ms) || 0)));
                state.timer.remainingMs = next;
                state.timer.freezeMs = 0;
                el.freeze.hidden = true;
                el.timer.classList.remove('is-frozen');
                el.frame.classList.remove('is-frozen');
                renderTimer();
                return next;
            },
            freezeNow: (ms = TIME_FREEZE_MS) => {
                const next = Math.max(0, Math.min(10000, Math.floor(Number(ms) || 0)));
                state.timer.freezeMs = next;
                el.freeze.hidden = next <= 0;
                el.timer.classList.toggle('is-frozen', next > 0);
                el.frame.classList.toggle('is-frozen', next > 0);
                el.freezeTime.textContent = formatTimer(next);
                return next;
            },
            grantSkill: (skillId) => {
                const skill = getSkillById(skillId);
                if (!skill) {
                    return null;
                }
                const acquired = acquireSkill(skill, state.skills);
                if (acquired.instantPoints > 0) {
                    state.score += acquired.instantPoints;
                    bridge.emit('scoreUpdated', { score: state.score });
                }
                renderHud();
                return {
                    id: skill.id,
                    usage: acquired.usage,
                    active: acquired.active,
                    instantPoints: acquired.instantPoints,
                };
            },
            setStreak: (value) => {
                state.streak = Math.max(0, Math.floor(Number(value) || 0));
                state.bestStreak = Math.max(state.bestStreak, state.streak);
                renderHud();
                return state.streak;
            },
            setLives: (value) => {
                state.lives = Math.max(0, Math.min(MAX_LIVES, Math.floor(Number(value) || 0)));
                renderHud();
                return state.lives;
            },
            setScore: (value) => {
                state.score = Math.max(0, Math.floor(Number(value) || 0));
                renderHud();
                bridge.emit('scoreUpdated', { score: state.score });
                return state.score;
            },
            openChest: () => {
                openChestNow();
                return state.chest.opened;
            },
            revealChest: () => {
                if (state.mode !== 'reward') {
                    return false;
                }
                cancelTimer('reward-reveal');
                state.chest.opened = true;
                revealChestSkill();
                return true;
            },
            continueReward: () => {
                continueFromReward();
                return state.mode !== 'reward';
            },
            reviveNow: (index = 0) => {
                startReviveReplay(index);
                return state.mode === 'revive-question';
            },
            forceGameOver: () => {
                beginGameOverSplash();
                return true;
            },
            finishGameOver: () => {
                emitGameOver();
                return state.gameOverEmitted;
            },
            activeSkillChips: () => getActiveSkillChips(state.skills).map((chip) => ({ ...chip })),
            skillIds: () => ['double_points', 'streak_guard', 'heart_guard', 'revive', 'time_freeze', 'lucky_bonus', 'second_chance'],
        };
    }

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------
    bindEvents();
    setupDebugBridge();
    resetQuestionCard();
    resetTimerUi();
    updateThemePreview();
    renderHud();
    showScreen('theme');

    bridge.emit('gameReady', { engine: 'dom' });

    function destroyGame() {
        if (state.destroyed) {
            return;
        }
        state.destroyed = true;
        state.runId += 1;
        cancelAllTimers();
        cancelAnimationFrame(state.rafId);
        cancelAnimationFrame(answerFocusFrame);
        window.clearTimeout(announceTimer);
        window.clearTimeout(hitTimer);
        window.removeEventListener('keydown', onGlobalKeyDown);
        flushRecentQuestions();
        audio.destroy();
        if (debugEnabled && window.__brainDebug) {
            delete window.__brainDebug;
        }
        host.innerHTML = '';
    }

    return {
        start() {
            startRun();
        },
        pause() {
            pauseGame();
        },
        resume() {
            resumeGame();
        },
        restart() {
            startRun();
        },
        setMuted(muted) {
            const next = Boolean(muted);
            audio.setMuted(next);
            writeMutedPreference(next);
        },
        destroy() {
            destroyGame();
        },
    };
}
