/**
 * Bomb Party lobby + arena DOM rendering (Phase 9E-2 "Pixel-Arcade Party").
 *
 * All dynamic text is written with textContent; no HTML is injected. Avatars,
 * hearts and bomb artwork are built from local DOM/SVG elements only.
 */

const SEAT_COLORS = [
    '#FF6B35',
    '#38CFA3',
    '#7657E8',
    '#FFB547',
    '#E5486D',
    '#20B8E8',
    '#A3E635',
    '#C084FC',
];

const AVATAR_PALETTES = [
    { bg: '#FF6B35', fg: '#2A0E05', accent: '#FFC857' },
    { bg: '#38CFA3', fg: '#06231C', accent: '#FFF6EE' },
    { bg: '#7657E8', fg: '#F4F0FF', accent: '#FFC857' },
    { bg: '#FFC857', fg: '#2A1603', accent: '#FF6B35' },
    { bg: '#20B8E8', fg: '#041E2A', accent: '#FFFFFF' },
    { bg: '#E5486D', fg: '#2B0712', accent: '#FFD166' },
    { bg: '#A3E635', fg: '#142503', accent: '#FF6B35' },
    { bg: '#C084FC', fg: '#210B3B', accent: '#FFF6EE' },
];

const AVATAR_PATTERNS = [
    [[1, 1, 'fg'], [3, 1, 'fg'], [1, 2, 'fg'], [3, 2, 'fg'], [2, 3, 'accent'], [1, 4, 'fg'], [3, 4, 'fg'], [0, 3, 'accent'], [4, 3, 'accent']],
    [[0, 0, 'fg'], [4, 0, 'fg'], [1, 1, 'fg'], [3, 1, 'fg'], [2, 2, 'accent'], [1, 3, 'fg'], [3, 3, 'fg'], [2, 4, 'accent']],
    [[2, 0, 'accent'], [1, 1, 'fg'], [3, 1, 'fg'], [0, 2, 'fg'], [4, 2, 'fg'], [1, 3, 'fg'], [2, 3, 'fg'], [3, 3, 'fg']],
    [[1, 1, 'fg'], [3, 1, 'fg'], [2, 2, 'fg'], [1, 3, 'fg'], [3, 3, 'fg'], [0, 4, 'fg'], [2, 4, 'fg'], [4, 4, 'fg']],
    [[1, 0, 'fg'], [2, 0, 'fg'], [3, 0, 'fg'], [0, 1, 'fg'], [4, 1, 'fg'], [2, 2, 'accent'], [1, 3, 'fg'], [3, 3, 'fg'], [1, 4, 'fg'], [3, 4, 'fg']],
    [[1, 1, 'accent'], [3, 1, 'accent'], [0, 2, 'fg'], [4, 2, 'fg'], [2, 2, 'fg'], [1, 3, 'accent'], [3, 3, 'accent'], [2, 4, 'fg']],
];

const HEART_ROWS = [
    '.##.##.',
    '#######',
    '#######',
    '.#####.',
    '..###..',
    '...#...',
];

const SVG_NS = 'http://www.w3.org/2000/svg';

function qs(root, selector) {
    return root.querySelector(selector);
}

function badge(text, variant) {
    const span = document.createElement('span');
    span.className = `badge badge--${variant}`;
    span.textContent = text;
    return span;
}

function hashString(value) {
    let hash = 2166136261;
    const text = String(value ?? '');
    for (let i = 0; i < text.length; i += 1) {
        hash ^= text.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
    }
    return hash >>> 0;
}

function colorForPlayer(playerId, seatNo) {
    if (Number.isInteger(seatNo) && seatNo >= 0) {
        return SEAT_COLORS[seatNo % SEAT_COLORS.length];
    }
    const numericId = Number(playerId);
    if (Number.isFinite(numericId) && numericId > 0) {
        return SEAT_COLORS[numericId % SEAT_COLORS.length];
    }
    return SEAT_COLORS[hashString(playerId) % SEAT_COLORS.length];
}

function avatarSpec(playerId, nickname) {
    const seed = hashString(`${playerId}:${nickname || ''}`);
    const palette = AVATAR_PALETTES[seed % AVATAR_PALETTES.length];
    const pattern = AVATAR_PATTERNS[(seed >>> 3) % AVATAR_PATTERNS.length];
    return { palette, pattern };
}

function createAvatar(playerId, nickname) {
    const wrap = document.createElement('span');
    wrap.className = 'bp-avatar';
    wrap.setAttribute('aria-hidden', 'true');

    const { palette, pattern } = avatarSpec(playerId, nickname);
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 5 5');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('shape-rendering', 'crispEdges');
    svg.classList.add('bp-avatar__svg');

    const bg = document.createElementNS(SVG_NS, 'rect');
    bg.setAttribute('width', '5');
    bg.setAttribute('height', '5');
    bg.setAttribute('fill', palette.bg);
    svg.appendChild(bg);

    // Subtle pixel highlight corner so avatars read as tiny arcade sprites.
    const corner = document.createElementNS(SVG_NS, 'rect');
    corner.setAttribute('x', '0');
    corner.setAttribute('y', '0');
    corner.setAttribute('width', '5');
    corner.setAttribute('height', '1');
    corner.setAttribute('fill', palette.accent);
    corner.setAttribute('opacity', '0.35');
    svg.appendChild(corner);

    for (const [x, y, tone] of pattern) {
        const rect = document.createElementNS(SVG_NS, 'rect');
        rect.setAttribute('x', String(x));
        rect.setAttribute('y', String(y));
        rect.setAttribute('width', '1');
        rect.setAttribute('height', '1');
        rect.setAttribute('fill', tone === 'accent' ? palette.accent : palette.fg);
        svg.appendChild(rect);
    }

    wrap.appendChild(svg);
    return wrap;
}

function createHeart(filled) {
    const span = document.createElement('span');
    span.className = filled ? 'bp-life is-full' : 'bp-life is-empty';

    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 7 6');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('shape-rendering', 'crispEdges');
    svg.classList.add('bp-life__svg');

    HEART_ROWS.forEach((row, y) => {
        for (let x = 0; x < row.length; x += 1) {
            if (row[x] !== '#') {
                continue;
            }
            const rect = document.createElementNS(SVG_NS, 'rect');
            rect.setAttribute('x', String(x));
            rect.setAttribute('y', String(y));
            rect.setAttribute('width', '1');
            rect.setAttribute('height', '1');
            rect.setAttribute('fill', 'currentColor');
            svg.appendChild(rect);
        }
    });

    span.appendChild(svg);
    return span;
}

function createLives(livesRemaining, startingLives) {
    const total = Math.max(1, Number(startingLives) || 3);
    const remaining = Math.max(0, Math.min(total, Number(livesRemaining) || 0));

    const wrap = document.createElement('span');
    wrap.className = 'bp-lives';
    if (remaining <= 1) {
        wrap.classList.add('is-critical');
    }
    wrap.setAttribute('role', 'img');
    wrap.setAttribute('aria-label', `${remaining} of ${total} lives left`);
    wrap.setAttribute('title', `${remaining}/${total} lives`);

    for (let i = 0; i < total; i += 1) {
        wrap.appendChild(createHeart(i < remaining));
    }

    return wrap;
}

function memberItem(member, kickContext) {
    const li = document.createElement('li');
    li.className = member.role === 'spectator' ? 'bp-player bp-player--spectator' : 'bp-player';

    const seat = document.createElement('span');
    seat.className = 'bp-player__seat';
    if (member.role === 'player' && member.seat_no !== null && member.seat_no !== undefined) {
        seat.textContent = String(member.seat_no + 1);
        seat.style.setProperty('--bp-seat-color', SEAT_COLORS[member.seat_no % SEAT_COLORS.length]);
    } else {
        seat.textContent = 'S';
        seat.classList.add('bp-player__seat--spectator');
    }

    const name = document.createElement('span');
    name.className = 'bp-player__name';
    name.textContent = member.nickname;

    const badges = document.createElement('span');
    badges.className = 'bp-player__badges';
    if (member.is_host) {
        badges.appendChild(badge('Host', 'primary'));
    }
    if (member.role === 'player' && member.ready) {
        badges.appendChild(badge('Ready', 'accent'));
    }
    if (member.status === 'eliminated') {
        badges.appendChild(badge('Spectator', 'secondary'));
    }

    li.appendChild(seat);
    li.appendChild(name);
    li.appendChild(badges);

    // Host-only lobby kick (Phase 4.9d). The host cannot kick themselves.
    if (kickContext && kickContext.canKick && !member.is_host) {
        const kick = document.createElement('button');
        kick.type = 'button';
        kick.className = 'bp-kick';
        kick.setAttribute('data-bp-kick', String(member.player_id));
        kick.setAttribute('data-bp-kick-name', member.nickname);
        kick.setAttribute('aria-label', `Kick ${member.nickname} from the room`);
        kick.setAttribute('title', `Kick ${member.nickname}`);
        kick.textContent = 'Kick';
        li.appendChild(kick);
    }

    return li;
}

export function createLobbyView(root) {
    const el = {
        entry: qs(root, '[data-bp-entry]'),
        identityNote: qs(root, '[data-bp-identity-note]'),
        create: qs(root, '[data-bp-create]'),
        joinForm: qs(root, '[data-bp-join-form]'),
        codeInput: qs(root, '[data-bp-code-input]'),
        join: qs(root, '[data-bp-join]'),
        setNickname: qs(root, '[data-bp-set-nickname]'),
        error: qs(root, '[data-bp-error]'),
        languageSelect: qs(root, '[data-bp-language-select]'),
        room: qs(root, '[data-bp-room]'),
        roomCode: qs(root, '[data-bp-room-code]'),
        status: qs(root, '[data-bp-room-status]'),
        playerCount: qs(root, '[data-bp-player-count]'),
        maxPlayers: qs(root, '[data-bp-max-players]'),
        playerList: qs(root, '[data-bp-player-list]'),
        spectatorWrap: qs(root, '[data-bp-spectator-wrap]'),
        spectatorCount: qs(root, '[data-bp-spectator-count]'),
        spectatorList: qs(root, '[data-bp-spectator-list]'),
        ready: qs(root, '[data-bp-ready]'),
        start: qs(root, '[data-bp-start]'),
        close: qs(root, '[data-bp-close]'),
        leave: qs(root, '[data-bp-leave]'),
        startHint: qs(root, '[data-bp-start-hint]'),
        pollNote: qs(root, '[data-bp-poll-note]'),
        spectatorNote: qs(root, '[data-bp-spectator-note]'),
        copyCode: qs(root, '[data-bp-copy-code]'),
        copyLink: qs(root, '[data-bp-copy-link]'),
        roomList: qs(root, '[data-bp-room-list]'),
        roomListCount: qs(root, '[data-bp-room-list-count]'),
        roomListEmpty: qs(root, '[data-bp-room-list-empty]'),
        roomListItems: qs(root, '[data-bp-room-list-items]'),
    };

    const minPlayers = Number(root.dataset.minPlayers) || 2;
    const busy = new Set();

    return {
        setIdentity(hasIdentity) {
            el.identityNote.hidden = hasIdentity;
        },

        showError(message) {
            el.error.textContent = message;
            el.error.hidden = false;
        },

        clearError() {
            el.error.textContent = '';
            el.error.hidden = true;
        },

        setBusy(action, isBusy) {
            if (isBusy) {
                busy.add(action);
            } else {
                busy.delete(action);
            }

            const map = {
                create: el.create,
                join: el.join,
                ready: el.ready,
                start: el.start,
                leave: el.leave,
                close: el.close,
            };
            const button = map[action];
            if (button) {
                button.disabled = isBusy;
                button.setAttribute('aria-busy', isBusy ? 'true' : 'false');
            }
        },

        isBusy(action) {
            return busy.has(action);
        },

        showEntry() {
            el.room.hidden = true;
            el.entry.hidden = false;
            el.pollNote.textContent = '';
        },

        showRoom() {
            el.entry.hidden = true;
            el.room.hidden = false;
        },

        hideRoom() {
            el.room.hidden = true;
        },

        setPollNote(text) {
            el.pollNote.textContent = text;
        },

        setStatus(text) {
            el.status.textContent = text;
        },

        getCodeInputValue() {
            return (el.codeInput.value || '').trim();
        },

        clearCodeInput() {
            el.codeInput.value = '';
        },

        setCodeInput(value) {
            el.codeInput.value = value;
        },

        renderRoom(state) {
            const room = state.room || {};
            const you = state.you || {};
            const members = Array.isArray(state.players) ? state.players : [];
            const players = members.filter((member) => member.role === 'player' && member.status !== 'left');
            const spectators = members.filter((member) => member.role === 'spectator' && member.status !== 'left');

            el.roomCode.textContent = room.code || '------';
            el.maxPlayers.textContent = String(room.max_players || 8);
            el.playerCount.textContent = String(players.length);

            const isWaiting = room.status === 'waiting';
            const isSpectator = you.role === 'spectator';
            const isHost = Boolean(you.is_host);

            // Kick buttons are host-only and lobby-only.
            const kickContext = { canKick: isHost && isWaiting };

            el.playerList.replaceChildren(...players.map((member) => memberItem(member, kickContext)));

            el.spectatorWrap.hidden = spectators.length === 0;
            el.spectatorCount.textContent = String(spectators.length);
            el.spectatorList.replaceChildren(...spectators.map((member) => memberItem(member, kickContext)));

            if (isWaiting) {
                el.status.textContent = isHost
                    ? 'Waiting for players. Share the code to invite friends.'
                    : 'Waiting for the host to start.';
            } else if (room.status === 'playing') {
                el.status.textContent = 'Match in progress.';
            } else {
                el.status.textContent = 'Room is closing.';
            }

            el.ready.hidden = !isWaiting || isSpectator;
            el.ready.textContent = you.ready ? 'Cancel Ready' : "I'm Ready";
            el.ready.classList.toggle('is-ready', Boolean(you.ready));

            el.start.hidden = !(isHost && isWaiting);
            el.start.disabled = players.length < minPlayers;
            el.close.hidden = !isHost;

            if (!isHost) {
                el.startHint.textContent = 'Only the host can start the match.';
            } else if (players.length < minPlayers) {
                el.startHint.textContent = `Need at least ${minPlayers} players (${players.length} here).`;
            } else {
                el.startHint.textContent = 'Everyone ready? Start the match.';
            }

            el.spectatorNote.hidden = !isSpectator;
        },

        // -----------------------------------------------------------------
        // Available Rooms list
        // -----------------------------------------------------------------

        getLanguage() {
            return el.languageSelect ? el.languageSelect.value : 'id';
        },

        renderRoomList(rooms) {
            const items = Array.isArray(rooms) ? rooms : [];
            el.roomListCount.textContent = String(items.length);

            if (items.length === 0) {
                el.roomListEmpty.hidden = false;
                el.roomListItems.replaceChildren();
                return;
            }

            el.roomListEmpty.hidden = true;

            const buildFact = (labelText, valueText, valueClass) => {
                const fact = document.createElement('div');
                fact.className = 'bp-room-card__fact';

                const label = document.createElement('dt');
                label.className = 'bp-room-card__label';
                label.textContent = labelText;

                const value = document.createElement('dd');
                value.className = valueClass
                    ? `bp-room-card__value ${valueClass}`
                    : 'bp-room-card__value';
                value.textContent = valueText;

                fact.appendChild(label);
                fact.appendChild(value);
                return fact;
            };

            el.roomListItems.replaceChildren(...items.map((room) => {
                const li = document.createElement('li');
                li.className = 'bp-room-card';
                li.dataset.bpRoomCode = room.code;

                const head = document.createElement('header');
                head.className = 'bp-room-card__head';

                const identity = document.createElement('div');
                identity.className = 'bp-room-card__identity';

                const code = document.createElement('span');
                code.className = 'bp-room-card__code';
                code.textContent = `Room ${room.code}`;

                const host = document.createElement('h3');
                host.className = 'bp-room-card__host';
                host.textContent = `${room.host_nickname}\u2019s room`;

                identity.appendChild(code);
                identity.appendChild(host);

                const waitBadge = document.createElement('span');
                waitBadge.className = 'badge badge--accent bp-room-card__badge';
                waitBadge.textContent = 'WAITING';

                head.appendChild(identity);
                head.appendChild(waitBadge);

                const info = document.createElement('dl');
                info.className = 'bp-room-card__info';
                info.appendChild(buildFact(
                    'Players',
                    `${room.player_count} / ${room.max_players}`,
                    'bp-room-card__value--players'
                ));
                const languageName = room.language === 'en'
                    ? 'English'
                    : (room.language === 'id' ? 'Indonesian' : 'Unknown');
                info.appendChild(buildFact('Language', languageName));
                info.appendChild(buildFact('Status', 'Waiting'));

                const actions = document.createElement('div');
                actions.className = 'bp-room-card__actions';

                const join = document.createElement('button');
                join.type = 'button';
                join.className = 'btn btn--primary bp-room-card__join';
                join.dataset.bpJoinRoom = room.code;
                join.textContent = 'Join Room';

                actions.appendChild(join);

                li.appendChild(head);
                li.appendChild(info);
                li.appendChild(actions);
                return li;
            }));
        },

        showRoomList() {
            el.roomList.hidden = false;
        },

        hideRoomList() {
            el.roomList.hidden = true;
        },
    };
}

/**
 * Arena rendering (Phase 4.9c + Phase 9E-2).
 *
 * Timer model (server-authoritative):
 * - Turn 1 opens in the "countdown" phase until `ready_at` (input disabled).
 * - Turn 2+ has `ready_at = created_at`, so it opens directly in the
 *   "answering" phase (never shows the countdown overlay).
 * - At `bomb_deadline_at` the client switches to "expired" and disables input
 *   while waiting for the server to resolve the turn on the next poll.
 *
 * The local clock is synced from `server_time` with half-RTT compensation for
 * every state/unchanged response. Phase changes are scheduled locally from the
 * cached state, so no refresh or extra request is required at `ready_at`.
 */
export function createArenaView(root, soundFx = window.BombPartySound) {
    const BombPartySound = soundFx || {};
    const el = {
        arena: qs(root, '[data-bp-arena]'),
        arenaCode: qs(root, '[data-bp-arena-code]'),
        arenaGrid: qs(root, '[data-bp-arena-grid]'),
        turnNo: qs(root, '[data-bp-turn-no]'),
        alive: qs(root, '[data-bp-alive]'),
        streak: qs(root, '[data-bp-streak]'),
        turn: qs(root, '[data-bp-turn]'),
        stage: qs(root, '[data-bp-stage]'),
        turnAvatar: qs(root, '[data-bp-turn-avatar]'),
        phaseLabel: qs(root, '[data-bp-phase-label]'),
        turnWho: qs(root, '[data-bp-turn-who]'),
        prompt: qs(root, '[data-bp-prompt]'),
        promptHint: qs(root, '[data-bp-prompt-hint]'),
        timer: qs(root, '[data-bp-timer]'),
        fuseBar: qs(root, '[data-bp-fuse-bar]'),
        fuseProgress: qs(root, '[data-bp-fuse-progress]'),
        bomb: qs(root, '[data-bp-bomb]'),
        countdown: qs(root, '[data-bp-countdown]'),
        countdownNum: qs(root, '[data-bp-countdown-num]'),
        fx: qs(root, '[data-bp-fx]'),
        notice: qs(root, '[data-bp-notice]'),
        noticeText: qs(root, '[data-bp-notice-text]'),
        wordForm: qs(root, '[data-bp-word-form]'),
        wordInput: qs(root, '[data-bp-word-input]'),
        wordSubmit: qs(root, '[data-bp-word-submit]'),
        wordFeedback: qs(root, '[data-bp-word-feedback]'),
        wordList: qs(root, '[data-bp-word-list]'),
        wordEmpty: qs(root, '[data-bp-word-empty]'),
        answerTag: qs(root, '[data-bp-answer-tag]'),
        playerList: qs(root, '[data-bp-arena-player-list]'),
        result: qs(root, '[data-bp-result]'),
        resultEyebrow: qs(root, '[data-bp-result-eyebrow]'),
        resultTitle: qs(root, '[data-bp-result-title]'),
        resultSub: qs(root, '[data-bp-result-sub]'),
        resultBoard: qs(root, '[data-bp-result-board]'),
        rematch: qs(root, '[data-bp-rematch]'),
        rematchStatus: qs(root, '[data-bp-rematch-status]'),
        rematchTimer: qs(root, '[data-bp-rematch-timer]'),
        rematchRequest: qs(root, '[data-bp-rematch-request]'),
        rematchReady: qs(root, '[data-bp-rematch-ready]'),
        resultLeave: qs(root, '[data-bp-result-leave]'),
        leave: qs(root, '[data-bp-arena-leave]'),
        pollNote: qs(root, '[data-bp-arena-poll-note]'),
        srStatus: qs(root, '[data-bp-sr-status]'),
    };

    const startingLivesDefault = Number(root.dataset.startingLives) || 3;
    const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    let reducedMotion = reducedMotionQuery.matches;
    if (typeof reducedMotionQuery.addEventListener === 'function') {
        reducedMotionQuery.addEventListener('change', (event) => {
            reducedMotion = event.matches;
        });
    }

    // -----------------------------------------------------------------
    // Clock sync
    // -----------------------------------------------------------------
    let clockServerMs = 0;
    let clockAnchorLocalMs = 0;
    let lastClockReceivedAt = 0;

    const nowMs = () => {
        if (clockServerMs > 0) {
            return clockServerMs + Math.max(0, Date.now() - clockAnchorLocalMs);
        }
        return Date.now();
    };

    const parseIso = (value) => {
        if (typeof value !== 'string' || value === '') {
            return null;
        }
        const parsed = Date.parse(value);
        return Number.isFinite(parsed) ? parsed : null;
    };

    /**
     * Sync the local clock estimate from a response payload.
     *
     * `server_time` is stamped on the server during request handling. We add
     * half of the measured round-trip time to approximate the server clock at
     * receipt, and anchor it to the client receive timestamp so later renders
     * remain accurate even if they happen a few milliseconds later.
     */
    const syncServerTime = (source) => {
        const payload = (source && typeof source === 'object') ? source : { server_time: source };
        const parsed = parseIso(payload.server_time);
        if (parsed === null) {
            return false;
        }

        const receivedAt = Number(payload.client_received_at);
        const anchor = Number.isFinite(receivedAt) && receivedAt > 0 ? receivedAt : Date.now();
        if (lastClockReceivedAt > 0 && anchor < lastClockReceivedAt - 25) {
            // A slower older response arrived after a newer one: keep newer.
            return false;
        }

        const rttRaw = Number(payload.rtt_ms);
        const rtt = Number.isFinite(rttRaw) ? Math.max(0, Math.min(rttRaw, 5000)) : 0;
        clockServerMs = parsed + (rtt / 2);
        clockAnchorLocalMs = anchor;
        lastClockReceivedAt = anchor;
        return true;
    };

    // -----------------------------------------------------------------
    // Live state / timers
    // -----------------------------------------------------------------
    let currentState = null;
    let submitting = false;
    let tickHandle = null;
    let fxTimeout = null;
    let liveTimingKey = '';
    let timingMeta = { turnKey: null, phase: null };
    let warningTurnKey = '';
    let lastWarningSecond = null;
    let explodedTurnKey = '';
    let lastExplosionAt = 0;
    let turnAvatarKey = '';
    let autoFocusTurnKey = '';
    let pendingRematch = null;
    let rematchDeadlineMs = 0;

    let lastMatchId = null;
    let seenWords = new Set();
    let wordsInitialized = false;
    let lastResultKey = '';
    let previousSnapshot = null;

    const formatSeconds = (ms) => `${(Math.max(0, ms) / 1000).toFixed(1)}s`;

    const resetWordFeedback = () => {
        if (!el.wordFeedback) {
            return;
        }
        el.wordFeedback.textContent = '';
        el.wordFeedback.classList.remove('is-error', 'is-success');
    };

    const announce = (text) => {
        if (el.srStatus) {
            el.srStatus.textContent = text;
        }
    };

    const setClassOnce = (element, className, active) => {
        if (!element) {
            return;
        }
        element.classList.toggle(className, Boolean(active));
    };

    const pulse = (element, className) => {
        if (!element) {
            return;
        }
        element.classList.remove(className);
        // Force a reflow so the CSS animation restarts reliably.
        void element.offsetWidth;
        element.classList.add(className);
    };

    const showFx = (kind, title, detail) => {
        if (!el.fx) {
            return;
        }
        if (fxTimeout !== null) {
            window.clearTimeout(fxTimeout);
            fxTimeout = null;
        }

        const card = document.createElement('span');
        card.className = 'bp-fx__card';
        const titleEl = document.createElement('strong');
        titleEl.className = 'bp-fx__title';
        titleEl.textContent = title;
        card.appendChild(titleEl);
        if (detail) {
            const detailEl = document.createElement('span');
            detailEl.className = 'bp-fx__detail';
            detailEl.textContent = detail;
            card.appendChild(detailEl);
        }

        el.fx.replaceChildren(card);
        el.fx.className = `bp-stage__fx bp-stage__fx--${kind} is-active`;
        const duration = reducedMotion ? 900 : 1500;
        fxTimeout = window.setTimeout(() => {
            el.fx.classList.remove('is-active');
            fxTimeout = null;
        }, duration);

        // Sound effects
        if (kind === 'go') {
            BombPartySound?.countdownGo();
        } else if (kind === 'boom') {
            // The timeout explosion already fired on the local fuse expiry;
            // avoid doubling it when the server confirms elimination a poll later.
            if (Date.now() - lastExplosionAt > 2500) {
                lastExplosionAt = Date.now();
                BombPartySound?.bombExplode();
            }
        } else if (kind === 'life') {
            BombPartySound?.lifeLost();
        }
    };

    const stopTick = () => {
        if (tickHandle !== null) {
            window.clearInterval(tickHandle);
            tickHandle = null;
        }
    };

    const ensureTick = () => {
        if (tickHandle !== null) {
            return;
        }
        const interval = reducedMotion ? 250 : 100;
        tickHandle = window.setInterval(tick, interval);
    };

    const tick = () => {
        updateLiveTiming(false);
        tickRematch();
    };

    // -----------------------------------------------------------------
    // Timing helpers
    // -----------------------------------------------------------------
    const computeTiming = (match) => {
        const now = nowMs();
        const readyMs = parseIso(match?.ready_at);
        const bombMs = parseIso(match?.bomb_deadline_at);
        const fuseMs = Number(match?.fuse_ms) > 0
            ? Number(match.fuse_ms)
            : (readyMs !== null && bombMs !== null ? Math.max(1, bombMs - readyMs) : 0);

        let phase = 'waiting';
        let remainingMs = 0;
        let ratio = 0;

        if (match && match.turn_status === 'active') {
            if (match.is_first_turn === true && readyMs !== null && now < readyMs) {
                phase = 'countdown';
                remainingMs = Math.max(0, readyMs - now);
                ratio = 0;
            } else if (bombMs !== null && now <= bombMs) {
                phase = 'answering';
                remainingMs = Math.max(0, bombMs - now);
                ratio = fuseMs > 0 ? Math.max(0, Math.min(1, remainingMs / fuseMs)) : 0;
            } else {
                phase = 'expired';
                remainingMs = 0;
                ratio = 0;
            }
        } else if (match && match.turn_status) {
            phase = 'waiting';
        }

        return { phase, remainingMs, ratio, readyMs, bombMs, fuseMs, now };
    };

    const isAnswerWindowOpen = () => {
        if (!currentState || currentState.result) {
            return false;
        }
        const match = currentState.match;
        const you = currentState.you || {};
        if (!match || match.status !== 'playing' || match.turn_status !== 'active') {
            return false;
        }
        if (you.role !== 'player' || you.status === 'eliminated' || you.status === 'left') {
            return false;
        }
        if (Number(match.current_player_id) !== Number(you.player_id)) {
            return false;
        }
        return computeTiming(match).phase === 'answering';
    };

    /**
     * Human-readable reason the answer form cannot be submitted right now, or
     * an empty string when submitting is allowed.
     */
    const getSubmitBlockedMessage = () => {
        if (!currentState || currentState.result) {
            return '';
        }
        const match = currentState.match;
        const you = currentState.you || {};
        if (!match || match.status !== 'playing' || match.turn_status !== 'active') {
            return '';
        }
        if (you.role !== 'player') {
            return 'Spectators cannot submit words.';
        }
        if (you.status === 'eliminated' || you.status === 'left') {
            return 'You are out of this match.';
        }
        if (Number(match.current_player_id) !== Number(you.player_id)) {
            return 'It is not your turn.';
        }
        const phase = computeTiming(match).phase;
        if (phase === 'countdown') {
            return 'Get ready — input unlocks at GO.';
        }
        if (phase === 'expired') {
            return 'Time is up — waiting for the next turn.';
        }
        return '';
    };

    const updateAnswerControls = (phase) => {
        const match = currentState?.match || null;
        const you = currentState?.you || {};
        const isCurrent = Boolean(match) && Number(match.current_player_id) === Number(you.player_id);
        const isEligible = Boolean(match)
            && match.status === 'playing'
            && match.turn_status === 'active'
            && you.role === 'player'
            && you.status !== 'eliminated'
            && you.status !== 'left'
            && isCurrent;

        const formVisible = isEligible && phase !== 'waiting' && phase !== 'idle';
        if (el.wordForm) {
            el.wordForm.hidden = !formVisible;
        }
        if (!formVisible) {
            return;
        }

        const answering = phase === 'answering';
        const locked = !answering || submitting;
        if (el.wordInput) {
            el.wordInput.disabled = locked;
            if (phase === 'countdown') {
                el.wordInput.placeholder = 'Get ready…';
            } else if (phase === 'expired') {
                el.wordInput.placeholder = 'Time is up';
            } else {
                el.wordInput.placeholder = 'Type a word…';
            }
        }
        if (el.wordSubmit) {
            el.wordSubmit.disabled = locked;
            el.wordSubmit.setAttribute('aria-busy', submitting ? 'true' : 'false');
            el.wordSubmit.textContent = submitting ? 'Sending…' : 'Submit';
        }
        if (el.answerTag) {
            if (phase === 'countdown') {
                el.answerTag.textContent = 'Locked until GO';
            } else if (phase === 'expired') {
                el.answerTag.textContent = 'Time is up';
            } else {
                el.answerTag.textContent = 'Contains the prompt';
            }
        }
    };

    /**
     * True only when the local player may actually type right now: the answer
     * form is visible and enabled, the match is live, the turn belongs to this
     * player, and the fuse is in the "answering" phase (not countdown/expired).
     */
    const answerInputReady = () => {
        if (document.hidden || !el.wordInput || el.wordInput.disabled) {
            return false;
        }
        if (!el.wordForm || el.wordForm.hidden) {
            return false;
        }
        const match = currentState?.match || null;
        const you = currentState?.you || {};
        if (!match || match.status !== 'playing' || match.turn_status !== 'active') {
            return false;
        }
        if (you.role !== 'player' || you.status === 'eliminated' || you.status === 'left') {
            return false;
        }
        if (Number(match.current_player_id) !== Number(you.player_id)) {
            return false;
        }
        return computeTiming(match).phase === 'answering';
    };

    /**
     * Move focus to the answer input on the next frame.
     *
     * Deferring matters: `updateAnswerControls()` runs during the same task
     * that may still have the submit busy flag set, and the rejected-word path
     * calls this before that flag is cleared. Re-checking inside the frame
     * means focus is only applied once the input is truly enabled.
     */
    const focusAnswerInput = () => {
        if (document.hidden) {
            return;
        }
        requestAnimationFrame(() => {
            if (!answerInputReady() || document.activeElement === el.wordInput) {
                return;
            }
            el.wordInput.focus();
        });
    };

    /**
     * Auto-focus once per turn. Called on every live render, but the turn key
     * guard keeps later polls from stealing focus while the player is typing.
     */
    const maybeAutoFocusAnswer = () => {
        const match = currentState?.match || null;
        if (!match) {
            return;
        }
        const key = `${match.id}:${match.turn_id}`;
        if (key === autoFocusTurnKey) {
            return;
        }
        autoFocusTurnKey = key;
        focusAnswerInput();
    };

    const updateTurnAvatar = (playerId, nickname) => {
        if (!el.turnAvatar) {
            return;
        }
        const key = `${playerId}:${nickname}`;
        if (key === turnAvatarKey) {
            return;
        }
        turnAvatarKey = key;
        const avatar = createAvatar(playerId, nickname);
        el.turnAvatar.replaceChildren(avatar);
    };

    const renderLivePhase = (match, you, members, timing, context) => {
        const isCurrent = Number(match.current_player_id) === Number(you.player_id);
        const currentMember = members.find((member) => Number(member.player_id) === Number(match.current_player_id));
        const currentName = currentMember?.nickname || 'Player';
        const isParticipant = you.role === 'player';
        const isOut = isParticipant && you.status === 'eliminated';
        const isSpectator = !isParticipant && you.role === 'spectator';
        const placement = you.placement !== null && you.placement !== undefined ? ` #${you.placement}` : '';
        const phase = timing.phase;

        updateTurnAvatar(Number(match.current_player_id) || 0, currentName);

        if (el.prompt) {
            el.prompt.textContent = match.prompt || '??';
        }

        let whoText = 'Waiting for the next turn…';
        let phaseLabel = 'Waiting';
        let promptHint = 'Waiting for the next word…';

        if (phase === 'countdown') {
            phaseLabel = 'Get ready';
            whoText = isCurrent ? 'You start first — get ready!' : `${currentName} starts first — get ready!`;
            promptHint = 'Memorize the letters…';
        } else if (phase === 'answering') {
            phaseLabel = isCurrent ? 'Your turn' : 'Turn in play';
            whoText = isCurrent ? 'Your turn — type a word!' : `${currentName}'s turn — type a word!`;
            promptHint = isCurrent ? 'Type a word that contains these letters' : 'Watch the fuse…';
        } else if (phase === 'expired') {
            phaseLabel = 'Time up';
            whoText = isCurrent ? 'Time is up!' : `${currentName} ran out of time…`;
            promptHint = 'Waiting for the server…';
        }

        if (el.phaseLabel) {
            el.phaseLabel.textContent = phaseLabel;
        }
        if (el.turnWho) {
            el.turnWho.textContent = whoText;
        }
        if (el.promptHint) {
            el.promptHint.textContent = promptHint;
        }

        const showForm = (phase === 'countdown' || phase === 'answering' || phase === 'expired')
            && isCurrent
            && isParticipant
            && !isOut;

        updateAnswerControls(phase);

        // Grab focus when the answering window opens for the local player
        // (countdown -> answering, turn handoff, or reconnect mid-turn).
        if (phase === 'answering' && isCurrent && isParticipant && !isOut) {
            maybeAutoFocusAnswer();
        }

        if (el.notice) {
            if (showForm) {
                if (phase === 'expired') {
                    el.notice.hidden = false;
                    if (el.noticeText) {
                        el.noticeText.textContent = "Time's up! Waiting for the server to resolve this turn.";
                    }
                } else {
                    el.notice.hidden = true;
                }
            } else {
                let noticeText = '';
                if (isSpectator) {
                    noticeText = phase === 'countdown'
                        ? `Spectating — ${currentName} starts first.`
                        : `Spectating the match — waiting for ${currentName}…`;
                } else if (isOut) {
                    noticeText = `You are out${placement} — spectating the match.`;
                } else if (phase === 'waiting') {
                    noticeText = 'Waiting for the next turn…';
                } else if (phase === 'expired') {
                    noticeText = `${currentName} ran out of time — resolving…`;
                } else if (phase === 'countdown') {
                    noticeText = `${currentName} starts first — get ready…`;
                } else {
                    noticeText = `Waiting for ${currentName} to find a word…`;
                }
                el.notice.hidden = false;
                if (el.noticeText) {
                    el.noticeText.textContent = noticeText;
                }
            }
        }

        if (el.countdown) {
            el.countdown.hidden = phase !== 'countdown';
        }

        el.stage?.setAttribute('data-bp-phase', phase);
        el.stage?.classList.toggle('bp-stage--own', isCurrent && !isOut && !isSpectator);
        el.stage?.classList.toggle('bp-stage--spectating', isSpectator || isOut);

        if (context?.turnChanged) {
            resetWordFeedback();
        }

        if (context?.phaseChanged && context.prevPhase === 'countdown' && phase === 'answering') {
            showFx('go', 'GO!', `Type a word containing “${match.prompt || '??'}”`);
            pulse(el.stage, 'is-turn-enter');
            announce(`Go! ${isCurrent ? 'Your turn' : `${currentName}'s turn`}. Contains ${match.prompt || 'the prompt'}.`);
            BombPartySound?.turnStart();
        } else if (context?.turnChanged && phase === 'answering') {
            pulse(el.stage, 'is-turn-enter');
            announce(`Turn ${match.turn_no}: ${isCurrent ? 'your turn' : `${currentName}'s turn`}. Contains ${match.prompt || 'the prompt'}.`);
            BombPartySound?.turnStart();
        } else if (context?.turnChanged && phase === 'countdown') {
            pulse(el.stage, 'is-turn-enter');
            announce(`Turn ${match.turn_no}: ${isCurrent ? 'you start' : `${currentName} starts`} first. Get ready for the prompt ${match.prompt || ''}.`);
        }
    };

    const updateTimingVisuals = (match, timing) => {
        const phase = timing.phase;
        const ratio = Math.max(0, Math.min(1, timing.ratio));
        const remaining = Math.max(0, timing.remainingMs);

        if (el.timer) {
            el.timer.textContent = phase === 'idle' || phase === 'waiting' ? '--' : formatSeconds(remaining);
        }

        if (el.fuseBar) {
            const scale = phase === 'countdown' ? 1 : (phase === 'answering' ? ratio : 0);
            el.fuseBar.style.transform = `scaleX(${scale.toFixed(3)})`;
            el.fuseBar.classList.toggle('is-low', phase === 'answering' && ratio <= 0.25);
        }

        if (el.fuseProgress) {
            const pct = phase === 'countdown' ? 100 : Math.round(ratio * 100);
            if (el.fuseProgress.getAttribute('aria-valuenow') !== String(pct)) {
                el.fuseProgress.setAttribute('aria-valuenow', String(pct));
            }
        }

        if (el.countdownNum && phase === 'countdown') {
            const secs = String(Math.max(1, Math.ceil(remaining / 1000)));
            if (el.countdownNum.textContent !== secs) {
                el.countdownNum.textContent = secs;
                // Countdown tick sound
                BombPartySound?.countdownTick();
            }
        }

        const danger = phase === 'answering' && ratio <= 0.3;
        const critical = phase === 'answering' && ratio <= 0.12;
        const turnKey = `${match?.id ?? 0}:${match?.turn_id ?? 0}`;

        if (phase === 'answering') {
            if (warningTurnKey !== turnKey) {
                warningTurnKey = turnKey;
                lastWarningSecond = null;
            }
            // Countdown warning: tick once per second for the last 5 seconds,
            // switching to a sharper urgent tick for the final 2 seconds.
            if (remaining <= 5000) {
                const second = Math.max(1, Math.ceil(remaining / 1000));
                if (lastWarningSecond !== second) {
                    lastWarningSecond = second;
                    BombPartySound?.fuseTick(remaining <= 2000);
                }
            }
        } else if (phase === 'expired' && explodedTurnKey !== turnKey) {
            explodedTurnKey = turnKey;
            lastExplosionAt = Date.now();
            BombPartySound?.bombExplode();
        }

        if (el.stage) {
            el.stage.style.setProperty('--bp-fuse', ratio.toFixed(3));
            setClassOnce(el.stage, 'is-countdown', phase === 'countdown');
            setClassOnce(el.stage, 'is-live', phase === 'answering');
            setClassOnce(el.stage, 'is-expired', phase === 'expired');
            setClassOnce(el.stage, 'is-danger', danger);
            setClassOnce(el.stage, 'is-critical', critical);
        }
        if (el.bomb) {
            setClassOnce(el.bomb, 'is-armed', phase === 'countdown');
            setClassOnce(el.bomb, 'is-burning', phase === 'answering');
            setClassOnce(el.bomb, 'is-danger', danger);
            setClassOnce(el.bomb, 'is-critical', critical);
            setClassOnce(el.bomb, 'is-exploded', phase === 'expired');
        }
    };

    const updateLiveTiming = (force) => {
        if (!currentState) {
            return;
        }
        const match = currentState.match;
        if (!match || currentState.result || match.status !== 'playing') {
            return;
        }

        const timing = computeTiming(match);
        const turnKey = `${match.id}:${match.turn_id}`;
        const sameTurn = timingMeta.turnKey === turnKey;
        const prevPhase = sameTurn ? timingMeta.phase : null;
        const phaseChanged = prevPhase !== timing.phase;
        const turnChanged = timingMeta.turnKey !== null && !sameTurn;
        const key = `${turnKey}:${timing.phase}`;

        if (force || phaseChanged || liveTimingKey !== key) {
            liveTimingKey = key;
            renderLivePhase(match, currentState.you || {}, Array.isArray(currentState.players) ? currentState.players : [], timing, {
                phaseChanged,
                prevPhase,
                turnChanged,
            });
        }

        timingMeta = { turnKey, phase: timing.phase };
        updateTimingVisuals(match, timing);
    };

    const refreshTiming = () => {
        updateLiveTiming(false);
        tickRematch();
    };

    // -----------------------------------------------------------------
    // Rematch countdown
    // -----------------------------------------------------------------
    const tickRematch = () => {
        if (!pendingRematch || rematchDeadlineMs <= 0) {
            return;
        }
        const remaining = rematchDeadlineMs - nowMs();
        if (remaining <= 0) {
            if (el.rematchTimer) {
                el.rematchTimer.textContent = 'Rematch window closed.';
            }
            rematchDeadlineMs = 0;
            return;
        }
        if (el.rematchTimer) {
            el.rematchTimer.textContent = `Rematch closes in ${Math.ceil(remaining / 1000)}s`;
        }
    };

    // -----------------------------------------------------------------
    // Render helpers
    // -----------------------------------------------------------------
    const wordItem = (entry, isNew) => {
        const li = document.createElement('li');
        li.className = isNew ? 'bp-word is-new' : 'bp-word';
        li.style.setProperty('--bp-word-color', colorForPlayer(entry.player_id));

        const dot = document.createElement('span');
        dot.className = 'bp-word__dot';
        dot.setAttribute('aria-hidden', 'true');

        const word = document.createElement('span');
        word.className = 'bp-word__text';
        word.textContent = entry.word;

        const who = document.createElement('span');
        who.className = 'bp-word__who';
        who.textContent = entry.nickname;

        li.appendChild(dot);
        li.appendChild(word);
        li.appendChild(who);
        return li;
    };

    const arenaMemberItem = (member, youId, match) => {
        const isParticipant = member.role === 'player';
        const isCurrent = Boolean(match) && match.status === 'playing' && Boolean(member.is_current);
        const isWinner = member.status === 'winner';
        const isEliminated = member.status === 'eliminated';
        const isLeft = member.status === 'left';

        const li = document.createElement('li');
        li.className = 'bp-player bp-arena-player';
        if (Number(member.player_id) === Number(youId)) {
            li.classList.add('bp-arena-player--you');
        }
        if (isCurrent) {
            li.classList.add('bp-arena-player--current');
        }
        if (isWinner) {
            li.classList.add('bp-arena-player--winner');
        }
        if (isEliminated) {
            li.classList.add('bp-arena-player--eliminated');
        }
        if (!isParticipant) {
            li.classList.add('bp-arena-player--spectator');
        }
        if (isLeft) {
            li.classList.add('bp-arena-player--left');
        }

        const seat = document.createElement('span');
        seat.className = 'bp-player__seat bp-arena-player__seat';
        if (isParticipant && member.seat_no !== null && member.seat_no !== undefined) {
            seat.textContent = String(member.seat_no + 1);
            seat.style.setProperty('--bp-seat-color', SEAT_COLORS[member.seat_no % SEAT_COLORS.length]);
        } else {
            seat.textContent = 'S';
            seat.classList.add('bp-player__seat--spectator');
        }

        const avatarWrap = document.createElement('span');
        avatarWrap.className = 'bp-arena-player__avatar';
        avatarWrap.appendChild(createAvatar(member.player_id, member.nickname));

        const info = document.createElement('div');
        info.className = 'bp-arena-player__info';

        const top = document.createElement('div');
        top.className = 'bp-arena-player__top';

        const name = document.createElement('span');
        name.className = 'bp-player__name bp-arena-player__name';
        name.textContent = member.nickname;

        const badges = document.createElement('span');
        badges.className = 'bp-player__badges bp-arena-player__badges';
        if (Number(member.player_id) === Number(youId)) {
            badges.appendChild(badge('You', 'secondary'));
        }
        if (isCurrent) {
            badges.appendChild(badge('Turn', 'accent'));
        }
        if (isWinner) {
            badges.appendChild(badge('Winner', 'primary'));
        } else if (isEliminated) {
            const placement = member.placement !== null && member.placement !== undefined ? ` #${member.placement}` : '';
            badges.appendChild(badge(`Out${placement}`, 'secondary'));
        }

        top.appendChild(name);
        top.appendChild(badges);

        const bottom = document.createElement('div');
        bottom.className = 'bp-arena-player__bottom';

        if (isParticipant) {
            const startingLives = Number(match?.starting_lives) || startingLivesDefault;
            const livesRemaining = member.lives_remaining !== undefined && member.lives_remaining !== null
                ? Number(member.lives_remaining)
                : (isEliminated ? 0 : startingLives);
            bottom.appendChild(createLives(livesRemaining, startingLives));

            if (!isLeft) {
                const words = document.createElement('span');
                words.className = 'bp-arena-player__words';
                const count = Number(member.words_valid) || 0;
                words.textContent = `${count} word${count === 1 ? '' : 's'}`;
                bottom.appendChild(words);
            }
        } else {
            const spectatorTag = document.createElement('span');
            spectatorTag.className = 'bp-arena-player__spectator-tag';
            spectatorTag.textContent = 'Spectator';
            bottom.appendChild(spectatorTag);
        }

        info.appendChild(top);
        info.appendChild(bottom);

        li.appendChild(seat);
        li.appendChild(avatarWrap);
        li.appendChild(info);
        return li;
    };

    const resultBoardRow = (player, youId) => {
        const li = document.createElement('li');
        li.className = 'bp-result-row';
        const isWinner = player.status === 'winner';
        const isYou = Number(player.player_id) === Number(youId);
        if (isWinner) {
            li.classList.add('bp-result-row--winner');
        }
        if (isYou) {
            li.classList.add('bp-result-row--you');
        }

        const rank = document.createElement('span');
        rank.className = 'bp-result-row__rank';
        rank.textContent = player.placement !== null && player.placement !== undefined
            ? `#${player.placement}`
            : '—';

        const avatar = document.createElement('span');
        avatar.className = 'bp-result-row__avatar';
        avatar.appendChild(createAvatar(player.player_id, player.nickname));

        const name = document.createElement('span');
        name.className = 'bp-result-row__name';
        name.textContent = player.nickname;

        const meta = document.createElement('span');
        meta.className = 'bp-result-row__meta';
        const words = Number(player.words_valid) || 0;
        const lives = Number(player.lives_remaining) || 0;
        meta.textContent = isWinner
            ? `${words} word${words === 1 ? '' : 's'} · ${lives} life${lives === 1 ? '' : 'lives'} left`
            : `${words} word${words === 1 ? '' : 's'}`;

        const outcome = document.createElement('span');
        outcome.className = 'bp-result-row__outcome';
        if (isWinner) {
            outcome.textContent = 'Winner';
        } else if (player.eliminated_reason === 'left') {
            outcome.textContent = 'Left';
        } else if (player.eliminated_reason === 'abandoned') {
            outcome.textContent = 'Abandoned';
        } else {
            outcome.textContent = 'Boom';
        }

        const who = document.createElement('span');
        who.className = 'bp-result-row__who';
        who.appendChild(name);
        if (isYou) {
            const youTag = document.createElement('span');
            youTag.className = 'bp-result-row__you';
            youTag.textContent = 'You';
            who.appendChild(youTag);
        }

        li.appendChild(rank);
        li.appendChild(avatar);
        li.appendChild(who);
        li.appendChild(meta);
        li.appendChild(outcome);
        return li;
    };

    const renderResult = (result, you, rematch) => {
        const players = Array.isArray(result.players) ? result.players : [];
        const winner = result.winner_player_id
            ? players.find((player) => Number(player.player_id) === Number(result.winner_player_id))
            : null;
        const isFinished = result.status === 'finished';
        const isYouWinner = Boolean(winner) && Number(winner.player_id) === Number(you.player_id);

        const resultKey = `${result.status}:${result.winner_player_id ?? 'none'}:${result.finished_at || ''}`;
        const isFresh = resultKey !== lastResultKey;
        lastResultKey = resultKey;

        el.result.hidden = false;
        el.arenaGrid.hidden = true;
        el.turn.hidden = true;
        el.wordForm.hidden = true;
        el.notice.hidden = true;
        el.countdown.hidden = true;

        el.result.classList.toggle('is-win', isFinished && isYouWinner);
        el.result.classList.toggle('is-loss', isFinished && !isYouWinner);
        el.result.classList.toggle('is-abandoned', !isFinished);
        if (isFresh) {
            void el.result.offsetWidth;
            el.result.classList.remove('is-fresh');
            void el.result.offsetWidth;
            el.result.classList.add('is-fresh');
        }

        if (isFinished && winner) {
            if (isYouWinner) {
                el.resultTitle.textContent = 'You win!';
                if (el.resultEyebrow) {
                    el.resultEyebrow.textContent = 'Victory!';
                }
                el.resultSub.textContent = 'Last player standing. The fuse never got you.';
                BombPartySound?.matchWin();
            } else {
                el.resultTitle.textContent = `${winner.nickname} wins!`;
                if (el.resultEyebrow) {
                    el.resultEyebrow.textContent = 'Match complete';
                }
                el.resultSub.textContent = you.role === 'spectator'
                    ? 'Thanks for watching — the fuse found its target.'
                    : 'Better luck next fuse — rematch with the same crew?';
                BombPartySound?.matchLose();
            }
        } else if (isFinished) {
            el.resultTitle.textContent = 'Match finished';
            if (el.resultEyebrow) {
                el.resultEyebrow.textContent = 'Match complete';
            }
            el.resultSub.textContent = 'The match has ended.';
        } else {
            el.resultTitle.textContent = 'Match abandoned';
            if (el.resultEyebrow) {
                el.resultEyebrow.textContent = 'Match closed';
            }
            el.resultSub.textContent = 'The room was closed before a winner was decided.';
        }

        const sorted = [...players].sort((a, b) => {
            const placeA = a.placement !== null && a.placement !== undefined ? Number(a.placement) : 999;
            const placeB = b.placement !== null && b.placement !== undefined ? Number(b.placement) : 999;
            if (placeA !== placeB) {
                return placeA - placeB;
            }
            return (Number(b.words_valid) || 0) - (Number(a.words_valid) || 0);
        });
        if (el.resultBoard) {
            el.resultBoard.replaceChildren(...sorted.map((player) => resultBoardRow(player, you.player_id)));
        }

        renderRematch(you, rematch);
    };

    const renderRematch = (you, rematch) => {
        const isHost = Boolean(you.is_host);
        const isPlayer = you.role === 'player';
        const pending = Boolean(rematch && rematch.pending);

        el.rematch.hidden = false;
        el.rematchRequest.hidden = !isHost;
        el.rematchReady.hidden = !(pending && isPlayer);

        if (pending) {
            pendingRematch = rematch;
            const readyCount = Number(rematch.ready_count) || 0;
            const eligible = Number(rematch.eligible_count) || 0;
            el.rematchStatus.textContent = `${readyCount}/${eligible} players ready`;
            el.rematchRequest.textContent = 'Extend Rematch';
            el.rematchReady.textContent = rematch.you_ready ? 'Cancel Ready' : "I'm Ready";
            el.rematchReady.classList.toggle('is-ready', Boolean(rematch.you_ready));
            rematchDeadlineMs = parseIso(rematch.expires_at) || 0;
            tickRematch();
        } else {
            pendingRematch = null;
            rematchDeadlineMs = 0;
            el.rematchTimer.textContent = '';
            el.rematchRequest.textContent = 'Rematch';
            el.rematchStatus.textContent = isHost
                ? 'Start a rematch with the same players.'
                : (isPlayer ? 'Waiting for the host to offer a rematch…' : '');
        }
    };

    const renderWordFeed = (words, matchId) => {
        if (matchId !== lastMatchId) {
            lastMatchId = matchId;
            seenWords = new Set();
            wordsInitialized = false;
        }

        const seenThisRender = new Set();
        const items = words.map((entry) => {
            const key = `${entry.player_id}:${entry.word}:${entry.created_at || ''}`;
            const isNew = wordsInitialized && !seenWords.has(key) && !seenThisRender.has(key);
            seenThisRender.add(key);
            return wordItem(entry, isNew);
        });

        el.wordList.replaceChildren(...items);
        el.wordEmpty.hidden = words.length > 0;
        for (const key of seenThisRender) {
            seenWords.add(key);
        }
        wordsInitialized = true;
    };

    const buildSnapshot = (state) => {
        const match = state.match || null;
        const result = state.result || null;
        const members = Array.isArray(state.players) ? state.players : [];
        const statuses = new Map();
        const lives = new Map();
        const names = new Map();
        for (const member of members) {
            if (member.role !== 'player') {
                continue;
            }
            const id = Number(member.player_id);
            statuses.set(id, String(member.status || ''));
            lives.set(id, Number(member.lives_remaining));
            names.set(id, String(member.nickname || 'Player'));
        }
        return {
            matchId: match ? Number(match.id) : null,
            turnId: match ? match.turn_id : null,
            turnNo: match ? match.turn_no : null,
            prompt: match ? match.prompt : null,
            resultKey: result ? `${result.status}:${result.winner_player_id ?? 'none'}:${result.finished_at || ''}` : null,
            statuses,
            lives,
            names,
        };
    };

    const applyTransitions = (prev, next, state) => {
        if (!prev || prev.matchId === null || prev.matchId !== next.matchId) {
            return;
        }
        if (state.result) {
            // The result panel carries its own reveal animation; skip combat FX.
            return;
        }

        const you = state.you || {};
        const match = state.match || null;
        for (const [playerId, prevStatus] of prev.statuses.entries()) {
            const nextStatus = next.statuses.has(playerId) ? next.statuses.get(playerId) : 'left';
            const name = next.names.get(playerId) || prev.names.get(playerId) || 'Player';
            const prevLives = prev.lives.get(playerId);
            const nextLives = next.lives.has(playerId) ? next.lives.get(playerId) : 0;

            const eliminatedNow = prevStatus === 'alive' && (nextStatus === 'eliminated' || nextStatus === ('left'));
            if (eliminatedNow) {
                const offline = nextStatus === 'left';
                showFx('boom', 'BOOM!', offline ? `${name} left the match` : `${name} is out of lives`);
                announce(offline ? `${name} left the match.` : `${name} is eliminated!`);
                const cards = el.playerList ? el.playerList.querySelectorAll('.bp-arena-player') : [];
                cards.forEach((card) => {
                    if (card.dataset.playerId === String(playerId)) {
                        pulse(card, 'is-hit');
                    }
                });
                if (you.role === 'player' && Number(you.player_id) === playerId && !offline) {
                    pulse(el.stage, 'is-shake');
                }
                continue;
            }

            if (prevStatus === 'alive' && nextStatus === 'alive'
                && Number.isFinite(prevLives) && Number.isFinite(nextLives) && nextLives < prevLives
            ) {
                showFx('life', '-1 LIFE', `${name} · ${nextLives} left`);
                announce(`${name} lost a life. ${nextLives} remaining.`);
                const cards = el.playerList ? el.playerList.querySelectorAll('.bp-arena-player') : [];
                cards.forEach((card) => {
                    if (card.dataset.playerId === String(playerId)) {
                        pulse(card, 'is-hit');
                    }
                });
                if (you.role === 'player' && Number(you.player_id) === playerId) {
                    pulse(el.stage, 'is-shake');
                }
            }
        }

        if (match && prev.turnId !== match.turn_id && prev.turnId !== null) {
            pulse(el.prompt, 'is-turn-pop');
        }
    };

    const resetArenaState = () => {
        currentState = null;
        submitting = false;
        pendingRematch = null;
        rematchDeadlineMs = 0;
        liveTimingKey = '';
        timingMeta = { turnKey: null, phase: null };
        warningTurnKey = '';
        lastWarningSecond = null;
        explodedTurnKey = '';
        lastExplosionAt = 0;
        turnAvatarKey = '';
        autoFocusTurnKey = '';
        lastMatchId = null;
        seenWords = new Set();
        wordsInitialized = false;
        lastResultKey = '';
        previousSnapshot = null;
        if (fxTimeout !== null) {
            window.clearTimeout(fxTimeout);
            fxTimeout = null;
        }
        if (el.turnAvatar) {
            el.turnAvatar.replaceChildren();
        }
    };

    return {
        show() {
            el.arena.hidden = false;
            ensureTick();
        },

        hide() {
            stopTick();
            resetArenaState();
            el.arena.hidden = true;
        },

        setPollNote(text) {
            el.pollNote.textContent = text;
        },

        syncServerTime,
        refreshTiming,

        isAnswerWindowOpen,
        getSubmitBlockedMessage,

        setSubmitting(isSubmitting) {
            submitting = Boolean(isSubmitting);
            const match = currentState?.match || null;
            const phase = match ? computeTiming(match).phase : 'idle';
            updateAnswerControls(phase);
        },

        getWordInputValue() {
            return (el.wordInput.value || '').trim();
        },

        clearWordInput() {
            el.wordInput.value = '';
        },

        focusWordInput() {
            // Explicit request: rejected word or the tab regaining visibility.
            // `focusAnswerInput()` re-checks the turn/phase on the next frame,
            // so a stale call never steals focus from the active player.
            focusAnswerInput();
        },

        showWordFeedback(message, kind) {
            el.wordFeedback.textContent = message;
            el.wordFeedback.classList.remove('is-error', 'is-success');
            if (kind) {
                el.wordFeedback.classList.add(kind === 'error' ? 'is-error' : 'is-success');
            }
            // Sound feedback for word submission result
            if (kind === 'success') {
                BombPartySound?.wordAccepted();
            } else if (kind === 'error') {
                BombPartySound?.wordRejected();
            }
        },

        clearWordFeedback() {
            resetWordFeedback();
        },

        /**
         * Render the whole arena from a state payload.
         */
        renderMatch(state) {
            const previousState = currentState;
            const hadFinishedMatch = previousState?.result?.status === 'finished';
            currentState = state;
            syncServerTime(state);

            const room = state.room || {};
            const you = state.you || {};
            const match = state.match || null;
            const result = state.result || null;
            const members = Array.isArray(state.players) ? state.players : [];
            const words = Array.isArray(state.words) ? state.words : [];

            el.arenaCode.textContent = room.code || '------';
            el.turnNo.textContent = match && match.turn_no ? `Turn ${match.turn_no}` : 'Turn —';
            el.alive.textContent = match ? `${match.alive_count} alive` : '0 alive';
            if (el.streak) {
                const streak = match && match.status === 'playing' ? (Number(match.current_streak) || 0) : 0;
                el.streak.hidden = streak < 1;
                el.streak.textContent = streak >= 1 ? `Streak ×${streak}` : '';
            }

            const snapshot = buildSnapshot(state);
            applyTransitions(previousSnapshot, snapshot, state);
            previousSnapshot = snapshot;

            // Rematch sound: new match started after a finished match
            if (hadFinishedMatch && match && match.status === 'playing') {
                BombPartySound?.rematch();
            }

            // Players (match participants first, then spectators).
            const participants = members.filter((member) => member.role === 'player' && member.status !== 'left');
            const spectators = members.filter((member) => member.role === 'spectator' && member.status !== 'left');
            const ordered = participants.concat(spectators);
            el.playerList.replaceChildren(...ordered.map((member) => {
                const item = arenaMemberItem(member, you.player_id, match);
                item.dataset.playerId = String(member.player_id);
                return item;
            }));

            renderWordFeed(words, match ? Number(match.id) : 0);

            if (result) {
                stopTickForResult();
                renderResult(result, you, state.rematch || null);
                return;
            }

            // Live match area.
            el.result.hidden = true;
            el.arenaGrid.hidden = false;
            el.rematch.hidden = true;
            pendingRematch = null;
            rematchDeadlineMs = 0;
            lastResultKey = '';
            stopFx();

            if (!match || match.status !== 'playing') {
                el.turn.hidden = true;
                el.wordForm.hidden = true;
                el.notice.hidden = false;
                if (el.noticeText) {
                    el.noticeText.textContent = 'The match is not running.';
                }
                return;
            }

            el.turn.hidden = false;
            ensureTick();
            updateLiveTiming(true);
        },

        stopCountdown() {
            stopTick();
        },
    };

    function stopFx() {
        if (fxTimeout !== null) {
            window.clearTimeout(fxTimeout);
            fxTimeout = null;
        }
        if (el.fx) {
            el.fx.className = 'bp-stage__fx';
            el.fx.replaceChildren();
        }
        if (el.stage) {
            el.stage.classList.remove('is-shake');
        }
    }

    function stopTickForResult() {
        // Keep ticking while the arena is visible so the rematch timer runs;
        // live timing becomes a no-op when a result is present.
        ensureTick();
    }
}
