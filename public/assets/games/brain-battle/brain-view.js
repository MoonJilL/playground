/**
 * Brain Battle — DOM view layer (Phase 4.6).
 *
 * The view module owns static markup, pixel icons, and small reusable render
 * helpers. Game rules and lifecycle stay in game.js so the view has no timers,
 * scoring, or hidden state.
 */

import { CATEGORIES, getCategoryCounts } from './questions.js';

const ICONS = {
    brain: `
        <path d="M6 1h4v1h2v1h1v2h1v5h-1v2h-1v1h-2v1H8v1H6v-1H4v-1H2v-1H1V9H0V5h1V3h1V2h2V1h2z"/>
        <path fill="#071324" d="M5 5h2v1h1v2H7v1H5v1H3V7h1V6h1zM9 5h2v1h2v2h-1v2H9V9H8V7h1z"/>
        <rect x="7" y="8" width="2" height="5" fill="#071324"/>
    `,
    all: `
        <rect x="2" y="2" width="5" height="5"/>
        <rect x="9" y="2" width="5" height="5" opacity=".68"/>
        <rect x="2" y="9" width="5" height="5" opacity=".68"/>
        <rect x="9" y="9" width="5" height="5"/>
    `,
    flask: `
        <path d="M6 1h4v2H9v3l4 6v2H3v-2l4-6V3H6z"/>
        <rect x="5" y="9" width="6" height="2" fill="#fffdf4" opacity=".55"/>
    `,
    chip: `
        <rect x="4" y="4" width="8" height="8"/>
        <rect x="6" y="6" width="4" height="4" fill="#fffdf4" opacity=".55"/>
        <rect x="6" y="0" width="2" height="3"/>
        <rect x="10" y="0" width="2" height="3"/>
        <rect x="6" y="13" width="2" height="3"/>
        <rect x="10" y="13" width="2" height="3"/>
        <rect x="0" y="6" width="3" height="2"/>
        <rect x="0" y="10" width="3" height="2"/>
        <rect x="13" y="6" width="3" height="2"/>
        <rect x="13" y="10" width="3" height="2"/>
    `,
    pad: `
        <path d="M4 4h8v1h2v2h1v5h-1v1h-3v-2H5v2H2v-1H1V7h1V5h2z"/>
        <rect x="3" y="7" width="3" height="1" fill="#fffdf4"/>
        <rect x="4" y="6" width="1" height="3" fill="#fffdf4"/>
        <rect x="10" y="6" width="1" height="1" fill="#fffdf4"/>
        <rect x="12" y="8" width="1" height="1" fill="#fffdf4"/>
    `,
    bulb: `
        <path d="M6 1h4v1h2v2h1v4h-1v2h-1v2H9v2H7v-2H5v-2H3V8H2V4h1V2h2V1z"/>
        <rect x="6" y="12" width="4" height="1" fill="#fffdf4" opacity=".65"/>
        <rect x="7" y="14" width="2" height="1" fill="#fffdf4" opacity=".65"/>
        <rect x="7" y="4" width="2" height="4" fill="#fffdf4" opacity=".55"/>
    `,
    column: `
        <path d="M2 2h12v2H2zM3 4h2v7H3zM7 4h2v7H7zM11 4h2v7h-2zM2 11h12v2H2zM1 13h14v2H1z"/>
    `,
    globe: `
        <path d="M4 1h8v1h2v2h1v8h-1v2h-2v1H4v-1H2v-2H1V4h1V2h2z"/>
        <rect x="4" y="4" width="3" height="3" fill="#fffdf4" opacity=".6"/>
        <rect x="9" y="4" width="3" height="2" fill="#fffdf4" opacity=".6"/>
        <rect x="7" y="8" width="5" height="4" fill="#fffdf4" opacity=".6"/>
    `,
    heart: `
        <rect x="3" y="2" width="4" height="2"/>
        <rect x="9" y="2" width="4" height="2"/>
        <rect x="1" y="4" width="14" height="3"/>
        <rect x="2" y="7" width="12" height="2"/>
        <rect x="4" y="9" width="8" height="2"/>
        <rect x="6" y="11" width="4" height="2"/>
        <rect x="7" y="13" width="2" height="1"/>
    `,
    check: `<path d="M2 7h3v2h2v2h2V9h2V7h3v3h-1v2h-2v2H8v1H6v-1H4v-2H3V9H2z"/>`,
    cross: `<path d="M3 2h3v2h4V2h3v2h-2v2h-2v2h2v2h2v2h-3v-2H6v2H3v-2h2V8h2V6H5V4H3z"/>`,
    lock: `
        <path d="M5 1h6v2h1v4H4V3h1z"/>
        <rect x="2" y="7" width="12" height="8"/>
        <rect x="7" y="9" width="2" height="4" fill="#fffdf4" opacity=".8"/>
    `,
    star: `<path d="M7 1h2v3h3v2h2v2h-2v2h1v4h-2v-1H9v-1H7v1H5v1H3v-4h1V8H2V6h2V4h3z"/>`,
    bolt: `<path d="M9 0h5L9 6h4l-7 10v-7H2L7 3h2z"/>`,
    shield: `
        <path d="M3 1h10v2h2v6h-1v3h-2v2H9v1H7v-1H4v-2H2V9H1V3h2z"/>
        <rect x="7" y="4" width="2" height="5" fill="#fffdf4" opacity=".65"/>
    `,
    double: `
        <path d="M2 2h4v4H2zM10 2h4v4h-4zM6 6h4v4H6zM2 10h4v4H2zM10 10h4v4h-4z"/>
    `,
    streak: `
        <path d="M8 0h3v3h2v3h2v5h-1v3h-2v2H4v-2H2v-3H1V8h2V5h2v3h2V5h1z"/>
        <path fill="#fffdf4" opacity=".55" d="M7 7h2v3h2v2H8v2H6v-2H5v-2h2z"/>
    `,
    heart_guard: `
        <path d="M3 1h10v2h2v6h-1v3h-2v2H9v1H7v-1H4v-2H2V9H1V3h2z"/>
        <path fill="#fffdf4" d="M4 4h2v1h1v1h2V5h1V4h2v2h1v2h-1v2h-1v1H9v1H7v-1H6v-1H5V8H4z"/>
    `,
    revive: `
        <rect x="6" y="1" width="4" height="4"/>
        <rect x="1" y="4" width="4" height="4"/>
        <rect x="11" y="4" width="4" height="4"/>
        <rect x="4" y="6" width="8" height="4"/>
        <rect x="6" y="9" width="4" height="3"/>
        <rect x="7" y="11" width="2" height="4"/>
        <rect x="6" y="12" width="4" height="2"/>
    `,
    freeze: `
        <rect x="7" y="1" width="2" height="14"/>
        <rect x="1" y="7" width="14" height="2"/>
        <rect x="3" y="3" width="2" height="2"/>
        <rect x="11" y="3" width="2" height="2"/>
        <rect x="2" y="11" width="2" height="2"/>
        <rect x="12" y="11" width="2" height="2"/>
        <rect x="5" y="5" width="2" height="2"/>
        <rect x="9" y="5" width="2" height="2"/>
        <rect x="4" y="9" width="2" height="2"/>
        <rect x="10" y="9" width="2" height="2"/>
    `,
    lucky: `
        <path d="M5 3h2v2h2V3h2v2h2v2h-2v2h2v2h-2v2H9v-2H7v2H5v-2H3v-2h2V7H3V5h2z"/>
        <rect x="7" y="6" width="2" height="4" fill="#fffdf4" opacity=".65"/>
    `,
    second: `
        <path d="M2 2h3v2h4V2h4v1h1v3h-1v2h-1v2h-1v2H7v1H3v-1H1V9h2v1h4v-1h2V8h1V5h-2v1H4V5H2z"/>
    `,
    chest: `
        <path d="M2 2h12v3h1v10H1V5h1z"/>
        <rect x="2" y="6" width="12" height="2" fill="#fffdf4" opacity=".5"/>
        <rect x="7" y="5" width="2" height="5" fill="#fffdf4" opacity=".8"/>
    `,
    clock: `
        <path d="M4 1h8v1h2v2h1v8h-1v2h-2v1H4v-1H2v-2H1V4h1V2h2z"/>
        <rect x="7" y="4" width="2" height="4" fill="#fffdf4"/>
        <rect x="8" y="7" width="3" height="2" fill="#fffdf4"/>
    `,
    sparkle: `
        <path d="M6 0h4v5h5v4h-5v5H6V9H1V5h5zM12 1h2v2h2v2h-2v2h-2V5h-1V3h1z"/>
    `,
};

export function iconSvg(name, className = '') {
    const body = ICONS[name] || ICONS.sparkle;
    return `<svg class="pg-brain__icon ${className}" viewBox="0 0 16 16" aria-hidden="true" focusable="false" shape-rendering="crispEdges">${body}</svg>`;
}

export function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

const TEMPLATE = `
    <div class="pg-brain__frame" data-brain-frame>
        <div class="pg-brain__pixels" aria-hidden="true"></div>

        <header class="pg-brain__topbar">
            <div class="pg-brain__brand">
                <span class="pg-brain__brand-mark">${iconSvg('brain')}</span>
                <span class="pg-brain__brand-text">
                    <strong>Brain Battle</strong>
                    <span class="pg-brain__theme-pill" data-brain-theme-label>All Themes</span>
                </span>
            </div>

            <div class="pg-brain__hud">
                <div class="pg-brain__hearts-wrap">
                    <span class="pg-brain__hud-label">Lives</span>
                    <div class="pg-brain__hearts" data-brain-hearts role="img" aria-label="3 of 3 lives"></div>
                </div>
                <div class="pg-brain__stat">
                    <span class="pg-brain__hud-label">Streak</span>
                    <strong class="pg-brain__stat-value pixel-num" data-brain-streak>0</strong>
                </div>
                <div class="pg-brain__stat">
                    <span class="pg-brain__hud-label">Next mult</span>
                    <strong class="pg-brain__stat-value pixel-num" data-brain-multiplier>&times;1.0</strong>
                </div>
                <div class="pg-brain__stat pg-brain__stat--score">
                    <span class="pg-brain__hud-label">Score</span>
                    <strong class="pg-brain__stat-value pixel-num" data-brain-score>0</strong>
                </div>
            </div>
        </header>

        <main class="pg-brain__viewport">
            <section class="pg-brain__screen pg-brain__screen--theme" data-brain-screen="theme" aria-labelledby="pg-brain-theme-title">
                <div class="pg-brain__screen-head">
                    <span class="pg-brain__eyebrow">Stage 01 / pick your arena</span>
                    <h2 id="pg-brain-theme-title" class="pg-brain__title">Choose your battle theme</h2>
                    <p class="pg-brain__sub" data-brain-theme-sub>359 questions. 10 seconds each. 3 hearts. One endless run.</p>
                </div>

                <div class="pg-brain__themes" data-brain-themes role="group" aria-label="Question themes"></div>

                <div class="pg-brain__briefing" aria-label="Run rules">
                    <div class="pg-brain__brief">
                        <span class="pg-brain__brief-icon" style="--brief-tone: var(--brain-cyan);">${iconSvg('clock')}</span>
                        <span class="pg-brain__brief-copy"><strong>10 seconds</strong> per question</span>
                    </div>
                    <div class="pg-brain__brief">
                        <span class="pg-brain__brief-icon" style="--brief-tone: var(--brain-red);">${iconSvg('heart')}</span>
                        <span class="pg-brain__brief-copy"><strong>3 lives</strong> one mistake costs one</span>
                    </div>
                    <div class="pg-brain__brief">
                        <span class="pg-brain__brief-icon" style="--brief-tone: var(--brain-yellow);">${iconSvg('chest')}</span>
                        <span class="pg-brain__brief-copy"><strong>5 streak</strong> opens a skill chest</span>
                    </div>
                    <div class="pg-brain__brief">
                        <span class="pg-brain__brief-icon" style="--brief-tone: var(--brain-mint);">${iconSvg('bolt')}</span>
                        <span class="pg-brain__brief-copy"><strong>Speed</strong> and streak multiply points</span>
                    </div>
                </div>

                <div class="pg-brain__theme-foot">
                    <p class="pg-brain__tip">
                        <span class="pg-brain__tip-desktop">
                            <span class="pg-brain__kbd">1&ndash;4</span> answers
                            <span class="pg-brain__tip-dot" aria-hidden="true">&middot;</span>
                            <span class="pg-brain__kbd">Tab</span> navigate
                            <span class="pg-brain__tip-dot" aria-hidden="true">&middot;</span>
                            <span class="pg-brain__kbd">Enter</span> select
                        </span>
                        <span class="pg-brain__tip-mobile">Tap a theme, then enter the arena.</span>
                    </p>
                    <button type="button" class="btn btn--primary btn--lg pg-brain__cta" data-brain-begin>
                        Enter the arena <span aria-hidden="true">&rarr;</span>
                    </button>
                </div>
            </section>

            <section class="pg-brain__screen pg-brain__screen--arena" data-brain-screen="arena" aria-label="Brain Battle arena" hidden>
                <div class="pg-brain__arena-top">
                    <div class="pg-brain__tags">
                        <span class="pg-brain__tag pg-brain__tag--q">Q<span data-brain-qcount>1</span></span>
                        <span class="pg-brain__tag" data-brain-category>Science</span>
                        <span class="pg-brain__tag pg-brain__tag--difficulty" data-brain-difficulty>Easy</span>
                        <span class="pg-brain__revive-tag" data-brain-revive-tag hidden>Revive replay &middot; +500</span>
                    </div>

                    <div class="pg-brain__timer" data-brain-timer role="timer" aria-label="Time remaining">
                        <span class="pg-brain__freeze-badge" data-brain-freeze hidden>${iconSvg('freeze')} <span data-brain-freeze-time>3.0</span></span>
                        <span class="pg-brain__timer-value pixel-num" data-brain-time>10.0</span>
                        <span class="pg-brain__timer-unit">sec</span>
                    </div>
                </div>

                <div class="pg-brain__timer-track" data-brain-timer-track role="progressbar" aria-label="Question timer" aria-valuemin="0" aria-valuemax="10" aria-valuenow="10">
                    <div class="pg-brain__timer-fill" data-brain-timer-fill></div>
                    <span class="pg-brain__timer-gloss" aria-hidden="true"></span>
                </div>

                <article class="pg-brain__question-card">
                    <h2 class="pg-brain__question" id="pg-brain-question" data-brain-question tabindex="-1">Question</h2>
                    <div class="pg-brain__answers" data-brain-answers role="group" aria-labelledby="pg-brain-question"></div>

                    <div class="pg-brain__explanation" data-brain-explanation>
                        <span class="pg-brain__explanation-label" data-brain-explain-label>Field note</span>
                        <p class="pg-brain__explanation-text" data-brain-explain-text>Read quickly, trust your brain, and bank the points while the clock is high.</p>
                    </div>

                    <div class="pg-brain__floaters" data-brain-floaters aria-hidden="true"></div>
                </article>

                <div class="pg-brain__rail">
                    <div class="pg-brain__skills-wrap">
                        <span class="pg-brain__rail-label">Skills</span>
                        <div class="pg-brain__skills" data-brain-skills>
                            <span class="pg-brain__skills-empty" data-brain-skills-empty>Earn a reward chest every 5-streak.</span>
                        </div>
                    </div>
                    <div class="pg-brain__next-chest">
                        <span class="pg-brain__chest-mini" aria-hidden="true">${iconSvg('chest')}</span>
                        <span data-brain-chest-hint>Next chest at 5 streak</span>
                    </div>
                </div>
            </section>

            <div class="pg-brain__overlay" data-brain-countdown hidden>
                <div class="pg-brain__count-card" role="status" aria-live="assertive">
                    <span class="pg-brain__eyebrow" data-brain-countdown-theme>All Themes</span>
                    <strong class="pg-brain__count-num pixel-num" data-brain-countdown-num>3</strong>
                    <p class="pg-brain__count-copy" data-brain-countdown-copy>Get ready to think fast.</p>
                    <div class="pg-brain__count-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                </div>
            </div>

            <div class="pg-brain__overlay" data-brain-reward hidden>
                <div class="pg-brain__modal pg-brain__modal--reward" role="dialog" aria-modal="true" aria-labelledby="pg-brain-reward-title">
                    <span class="pg-brain__modal-eyebrow">Streak reward</span>
                    <h2 id="pg-brain-reward-title" class="pg-brain__modal-title">Reward chest!</h2>

                    <div class="pg-brain__chest" data-brain-chest aria-hidden="true">
                        <span class="pg-brain__chest-lid"></span>
                        <span class="pg-brain__chest-body"><span class="pg-brain__chest-lock"></span></span>
                        <span class="pg-brain__chest-spark" data-brain-chest-spark>${iconSvg('sparkle')}</span>
                    </div>

                    <p class="pg-brain__modal-copy" data-brain-reward-copy>You reached a 5-streak. Open the chest to claim a battle skill.</p>

                    <div class="pg-brain__reward-reveal" data-brain-reward-reveal hidden>
                        <span class="pg-brain__reward-icon" data-brain-reward-icon></span>
                        <div class="pg-brain__reward-info">
                            <strong class="pg-brain__reward-name" data-brain-reward-name>Skill</strong>
                            <p class="pg-brain__reward-desc" data-brain-reward-desc></p>
                            <span class="pg-brain__reward-usage" data-brain-reward-usage></span>
                        </div>
                    </div>

                    <button type="button" class="btn btn--primary btn--lg pg-brain__modal-btn" data-brain-open-chest>Open chest</button>
                    <button type="button" class="btn btn--primary btn--lg pg-brain__modal-btn" data-brain-reward-continue hidden>Continue run</button>
                </div>
            </div>

            <div class="pg-brain__overlay" data-brain-revive hidden>
                <div class="pg-brain__modal pg-brain__modal--revive" role="dialog" aria-modal="true" aria-labelledby="pg-brain-revive-title">
                    <span class="pg-brain__modal-eyebrow">Revive ready</span>
                    <h2 id="pg-brain-revive-title" class="pg-brain__modal-title">Second wind!</h2>
                    <p class="pg-brain__modal-copy">Your last heart is gone. Spend Revive to restore 1 life, then replay one question you already faced.</p>
                    <div class="pg-brain__revive-list" data-brain-revive-list></div>
                    <p class="pg-brain__modal-note">Correct: +500 points and the run continues. Wrong or timeout: run over.</p>
                </div>
            </div>

            <div class="pg-brain__overlay pg-brain__overlay--gameover" data-brain-gameover hidden>
                <div class="pg-brain__modal pg-brain__modal--gameover" role="status" aria-live="assertive">
                    <span class="pg-brain__modal-eyebrow">Run complete</span>
                    <h2 class="pg-brain__modal-title">Brain overloaded!</h2>
                    <div class="pg-brain__gameover-stats">
                        <div><span>Final score</span><strong class="pixel-num" data-brain-final-score>0</strong></div>
                        <div><span>Questions</span><strong class="pixel-num" data-brain-final-questions>0</strong></div>
                        <div><span>Best streak</span><strong class="pixel-num" data-brain-final-streak>0</strong></div>
                        <div><span>Accuracy</span><strong class="pixel-num" data-brain-final-accuracy>0%</strong></div>
                    </div>
                    <button type="button" class="btn btn--primary pg-brain__modal-btn" data-brain-see-results>See results</button>
                </div>
            </div>

            <div class="pg-brain__sr" data-brain-live aria-live="polite" aria-atomic="true"></div>
        </main>

        <footer class="pg-brain__footer">
            <span><span class="pg-brain__kbd">1&ndash;4</span> or <span class="pg-brain__kbd">A&ndash;D</span> to answer</span>
            <span class="pg-brain__footer-divider" aria-hidden="true">&bull;</span>
            <span><span class="pg-brain__kbd">&larr; &uarr; &darr; &rarr;</span> navigate</span>
            <span class="pg-brain__footer-divider" aria-hidden="true">&bull;</span>
            <span><span class="pg-brain__kbd">Enter</span> / <span class="pg-brain__kbd">Space</span> select</span>
            <span class="pg-brain__footer-brand">10s &middot; 3 hearts &middot; endless</span>
        </footer>
    </div>
`;

/**
 * Build the complete Brain Battle DOM inside the shared play stage host.
 * @param {HTMLElement} host
 * @param {{ reducedMotion?: boolean }} options
 */
export function createBrainView(host, options = {}) {
    host.innerHTML = '';

    const root = document.createElement('div');
    root.className = 'pg-brain';
    root.dataset.brainRoot = '1';
    root.dataset.engine = 'dom';
    if (options.reducedMotion) {
        root.classList.add('is-reduced-motion');
    }
    root.innerHTML = TEMPLATE;
    host.append(root);

    const el = {
        frame: root.querySelector('[data-brain-frame]'),
        screens: {
            theme: root.querySelector('[data-brain-screen="theme"]'),
            arena: root.querySelector('[data-brain-screen="arena"]'),
        },
        themeSub: root.querySelector('[data-brain-theme-sub]'),
        themes: root.querySelector('[data-brain-themes]'),
        beginBtn: root.querySelector('[data-brain-begin]'),
        themeLabel: root.querySelector('[data-brain-theme-label]'),

        hearts: root.querySelector('[data-brain-hearts]'),
        streak: root.querySelector('[data-brain-streak]'),
        multiplier: root.querySelector('[data-brain-multiplier]'),
        score: root.querySelector('[data-brain-score]'),

        qcount: root.querySelector('[data-brain-qcount]'),
        category: root.querySelector('[data-brain-category]'),
        difficulty: root.querySelector('[data-brain-difficulty]'),
        reviveTag: root.querySelector('[data-brain-revive-tag]'),

        timer: root.querySelector('[data-brain-timer]'),
        timerTrack: root.querySelector('[data-brain-timer-track]'),
        timerFill: root.querySelector('[data-brain-timer-fill]'),
        time: root.querySelector('[data-brain-time]'),
        freeze: root.querySelector('[data-brain-freeze]'),
        freezeTime: root.querySelector('[data-brain-freeze-time]'),

        questionCard: root.querySelector('.pg-brain__question-card'),
        question: root.querySelector('[data-brain-question]'),
        answers: root.querySelector('[data-brain-answers]'),
        explanation: root.querySelector('[data-brain-explanation]'),
        explainLabel: root.querySelector('[data-brain-explain-label]'),
        explainText: root.querySelector('[data-brain-explain-text]'),
        floaters: root.querySelector('[data-brain-floaters]'),

        skills: root.querySelector('[data-brain-skills]'),
        skillsEmpty: root.querySelector('[data-brain-skills-empty]'),
        chestHint: root.querySelector('[data-brain-chest-hint]'),

        countdown: root.querySelector('[data-brain-countdown]'),
        countdownTheme: root.querySelector('[data-brain-countdown-theme]'),
        countdownNum: root.querySelector('[data-brain-countdown-num]'),
        countdownCopy: root.querySelector('[data-brain-countdown-copy]'),

        reward: root.querySelector('[data-brain-reward]'),
        chest: root.querySelector('[data-brain-chest]'),
        chestSpark: root.querySelector('[data-brain-chest-spark]'),
        rewardCopy: root.querySelector('[data-brain-reward-copy]'),
        rewardReveal: root.querySelector('[data-brain-reward-reveal]'),
        rewardIcon: root.querySelector('[data-brain-reward-icon]'),
        rewardName: root.querySelector('[data-brain-reward-name]'),
        rewardDesc: root.querySelector('[data-brain-reward-desc]'),
        rewardUsage: root.querySelector('[data-brain-reward-usage]'),
        openChestBtn: root.querySelector('[data-brain-open-chest]'),
        rewardContinueBtn: root.querySelector('[data-brain-reward-continue]'),

        revive: root.querySelector('[data-brain-revive]'),
        reviveList: root.querySelector('[data-brain-revive-list]'),

        gameover: root.querySelector('[data-brain-gameover]'),
        finalScore: root.querySelector('[data-brain-final-score]'),
        finalQuestions: root.querySelector('[data-brain-final-questions]'),
        finalStreak: root.querySelector('[data-brain-final-streak]'),
        finalAccuracy: root.querySelector('[data-brain-final-accuracy]'),
        seeResultsBtn: root.querySelector('[data-brain-see-results]'),

        live: root.querySelector('[data-brain-live]'),
    };

    renderThemeCards(el.themes, 'all');
    renderHeartRow(el.hearts, 3);

    return { root, el, icons: iconSvg };
}

export function renderThemeCards(container, selectedId = 'all') {
    const counts = getCategoryCounts();

    container.innerHTML = CATEGORIES.map((category) => {
        const selected = category.id === selectedId;
        const featured = category.id === 'all' ? ' pg-brain__theme-card--all' : '';
        return `
            <button
                type="button"
                class="pg-brain__theme-card${featured}${selected ? ' is-selected' : ''}"
                data-theme-id="${escapeHtml(category.id)}"
                aria-pressed="${selected ? 'true' : 'false'}"
                style="--theme-tone: ${escapeHtml(category.tone)};"
            >
                <span class="pg-brain__theme-icon">${iconSvg(category.icon)}</span>
                <span class="pg-brain__theme-info">
                    <strong class="pg-brain__theme-name">${escapeHtml(category.label)}</strong>
                    <span class="pg-brain__theme-desc">${escapeHtml(category.description)}</span>
                </span>
                <span class="pg-brain__theme-count">${counts[category.id] || 0}<span>Q</span></span>
            </button>
        `;
    }).join('');
}

export function setThemeSelection(container, selectedId) {
    container.querySelectorAll('[data-theme-id]').forEach((card) => {
        const selected = card.dataset.themeId === selectedId;
        card.classList.toggle('is-selected', selected);
        card.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });
}

export function renderHeartRow(container, lives, maxLives = 3) {
    const safeLives = Math.max(0, Math.min(maxLives, Math.floor(Number(lives) || 0)));
    container.innerHTML = Array.from({ length: maxLives }, (_, index) => {
        const filled = index < safeLives;
        return `<span class="pg-brain__heart${filled ? '' : ' is-empty'}">${iconSvg('heart')}</span>`;
    }).join('');
    container.setAttribute('aria-label', `${safeLives} of ${maxLives} lives remaining`);
    container.classList.toggle('is-critical', safeLives === 1);
    container.classList.toggle('is-empty', safeLives === 0);
}

/**
 * @param {HTMLElement} container
 * @param {Array<{text:string}>} answers
 */
export function renderAnswerButtons(container, answers) {
    container.innerHTML = answers.map((answer, index) => {
        const letter = String.fromCharCode(65 + index);
        return `
            <button type="button" class="pg-brain__answer" data-answer-index="${index}" data-tone="${index}">
                <span class="pg-brain__answer-key" aria-hidden="true">${letter}</span>
                <span class="pg-brain__answer-text">${escapeHtml(answer.text)}</span>
                <span class="pg-brain__answer-mark" aria-hidden="true"></span>
            </button>
        `;
    }).join('');

    return Array.from(container.querySelectorAll('[data-answer-index]'));
}

/**
 * Active skill chips with visible remaining uses/duration.
 * @param {HTMLElement} container
 * @param {Array<{id:string,label:string,detail:string,tone:string,icon:string}>} chips
 * @param {string} emptyMessage
 */
export function renderSkillChips(container, chips, emptyMessage = 'Earn a reward chest every 5-streak.') {
    if (!chips.length) {
        container.innerHTML = `<span class="pg-brain__skills-empty">${escapeHtml(emptyMessage)}</span>`;
        return;
    }

    container.innerHTML = chips.map((chip) => `
        <span class="pg-brain__skill" data-skill-id="${escapeHtml(chip.id)}" style="--skill-tone: ${escapeHtml(chip.tone)};" title="${escapeHtml(chip.label)} — ${escapeHtml(chip.detail)}">
            <span class="pg-brain__skill-icon">${iconSvg(chip.icon)}</span>
            <span class="pg-brain__skill-label">${escapeHtml(chip.label)}</span>
            <span class="pg-brain__skill-detail">${escapeHtml(chip.detail)}</span>
        </span>
    `).join('');
}
