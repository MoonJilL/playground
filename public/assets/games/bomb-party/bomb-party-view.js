/**
 * Bomb Party lobby DOM rendering.
 *
 * All dynamic text is written with textContent; no HTML is injected.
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

function qs(root, selector) {
    return root.querySelector(selector);
}

function badge(text, variant) {
    const span = document.createElement('span');
    span.className = `badge badge--${variant}`;
    span.textContent = text;
    return span;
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
                    ? 'Waiting for players… Share the code to invite friends.'
                    : 'Waiting for the host to start…';
            } else if (room.status === 'playing') {
                el.status.textContent = 'Match in progress…';
            } else {
                el.status.textContent = 'Room is closing…';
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
    };
}

/**
 * Arena rendering (Phase 4.9c).
 *
 * The countdown is driven entirely by server timestamps (`server_time`,
 * `ready_at`, `bomb_deadline_at`); no extra polling is needed to keep the
 * fuse honest. All dynamic text uses textContent.
 */
export function createArenaView(root) {
    const el = {
        arena: qs(root, '[data-bp-arena]'),
        arenaCode: qs(root, '[data-bp-arena-code]'),
        turnNo: qs(root, '[data-bp-turn-no]'),
        alive: qs(root, '[data-bp-alive]'),
        turn: qs(root, '[data-bp-turn]'),
        turnWho: qs(root, '[data-bp-turn-who]'),
        prompt: qs(root, '[data-bp-prompt]'),
        timer: qs(root, '[data-bp-timer]'),
        fuseBar: qs(root, '[data-bp-fuse-bar]'),
        notice: qs(root, '[data-bp-notice]'),
        noticeText: qs(root, '[data-bp-notice-text]'),
        wordForm: qs(root, '[data-bp-word-form]'),
        wordInput: qs(root, '[data-bp-word-input]'),
        wordSubmit: qs(root, '[data-bp-word-submit]'),
        wordFeedback: qs(root, '[data-bp-word-feedback]'),
        wordList: qs(root, '[data-bp-word-list]'),
        wordEmpty: qs(root, '[data-bp-word-empty]'),
        playerList: qs(root, '[data-bp-arena-player-list]'),
        result: qs(root, '[data-bp-result]'),
        resultTitle: qs(root, '[data-bp-result-title]'),
        resultSub: qs(root, '[data-bp-result-sub]'),
        rematch: qs(root, '[data-bp-rematch]'),
        rematchStatus: qs(root, '[data-bp-rematch-status]'),
        rematchTimer: qs(root, '[data-bp-rematch-timer]'),
        rematchRequest: qs(root, '[data-bp-rematch-request]'),
        rematchReady: qs(root, '[data-bp-rematch-ready]'),
        resultLeave: qs(root, '[data-bp-result-leave]'),
        leave: qs(root, '[data-bp-arena-leave]'),
        pollNote: qs(root, '[data-bp-arena-poll-note]'),
    };

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Clock sync: server time + elapsed local time since the last response.
    let serverNowMs = 0;
    let localNowMs = 0;
    let countdownTimer = null;
    let countdown = null; // { deadlineMs, spanMs, label }

    const syncClock = (serverTimeIso) => {
        const parsed = Date.parse(serverTimeIso);
        if (!Number.isFinite(parsed)) {
            return;
        }
        serverNowMs = parsed;
        localNowMs = Date.now();
    };

    const nowMs = () => (serverNowMs > 0 ? serverNowMs + (Date.now() - localNowMs) : 0);

    const parseIso = (value) => {
        if (typeof value !== 'string' || value === '') {
            return null;
        }
        const parsed = Date.parse(value);
        return Number.isFinite(parsed) ? parsed : null;
    };

    const formatSeconds = (ms) => `${(Math.max(0, ms) / 1000).toFixed(1)}s`;

    const stopCountdown = () => {
        if (countdownTimer !== null) {
            window.clearInterval(countdownTimer);
            countdownTimer = null;
        }
        countdown = null;
    };

    const tickCountdown = () => {
        if (!countdown) {
            return;
        }

        const remaining = countdown.deadlineMs - nowMs();
        el.timer.textContent = formatSeconds(remaining);

        if (countdown.spanMs > 0) {
            const ratio = Math.max(0, Math.min(1, remaining / countdown.spanMs));
            el.fuseBar.style.transform = `scaleX(${ratio.toFixed(3)})`;
            el.fuseBar.classList.toggle('is-low', ratio <= 0.25);
        }
    };

    const startCountdown = (deadlineMs, spanMs, label) => {
        stopCountdown();
        countdown = { deadlineMs, spanMs, label };
        const interval = reducedMotion ? 500 : 100;
        countdownTimer = window.setInterval(tickCountdown, interval);
        tickCountdown();
    };

    // Rematch window countdown (server timestamp driven).
    let rematchInterval = null;
    let rematchDeadlineMs = 0;

    const stopRematchCountdown = () => {
        if (rematchInterval !== null) {
            window.clearInterval(rematchInterval);
            rematchInterval = null;
        }
        rematchDeadlineMs = 0;
    };

    const tickRematch = () => {
        if (rematchDeadlineMs <= 0) {
            return;
        }
        const remaining = rematchDeadlineMs - nowMs();
        if (remaining <= 0) {
            el.rematchTimer.textContent = 'Rematch window closed.';
            stopRematchCountdown();
            return;
        }
        el.rematchTimer.textContent = `Rematch closes in ${Math.ceil(remaining / 1000)}s`;
    };

    const startRematchCountdown = (deadlineIso) => {
        stopRematchCountdown();
        const parsed = parseIso(deadlineIso);
        if (parsed === null) {
            return;
        }
        rematchDeadlineMs = parsed;
        const interval = reducedMotion ? 1000 : 500;
        rematchInterval = window.setInterval(tickRematch, interval);
        tickRematch();
    };

    const showNotice = (text) => {
        el.notice.hidden = false;
        el.noticeText.textContent = text;
    };

    const arenaMemberItem = (member, youId) => {
        const li = document.createElement('li');
        li.className = 'bp-player bp-arena-player';

        const seat = document.createElement('span');
        seat.className = 'bp-player__seat';
        if (member.seat_no !== null && member.seat_no !== undefined) {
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

        if (member.player_id === youId) {
            badges.appendChild(badge('You', 'secondary'));
        }
        if (member.is_current) {
            badges.appendChild(badge('Turn', 'accent'));
        }
        if (member.status === 'winner') {
            badges.appendChild(badge('Winner', 'primary'));
        } else if (member.status === 'eliminated') {
            const placement = member.placement !== null && member.placement !== undefined ? ` #${member.placement}` : '';
            badges.appendChild(badge(`Out${placement}`, 'secondary'));
        }
        if (typeof member.words_valid === 'number' && member.words_valid > 0) {
            badges.appendChild(badge(`${member.words_valid} word${member.words_valid === 1 ? '' : 's'}`, 'secondary'));
        }

        li.appendChild(seat);
        li.appendChild(name);
        li.appendChild(badges);

        if (member.status === 'eliminated') {
            li.classList.add('bp-player--eliminated');
        }

        return li;
    };

    const wordItem = (entry) => {
        const li = document.createElement('li');
        li.className = 'bp-word';

        const word = document.createElement('span');
        word.className = 'bp-word__text';
        word.textContent = entry.word;

        const who = document.createElement('span');
        who.className = 'bp-word__who';
        who.textContent = entry.nickname;

        li.appendChild(word);
        li.appendChild(who);

        return li;
    };

    return {
        show() {
            el.arena.hidden = false;
        },

        hide() {
            stopCountdown();
            stopRematchCountdown();
            el.arena.hidden = true;
        },

        setPollNote(text) {
            el.pollNote.textContent = text;
        },

        setSubmitting(isSubmitting) {
            el.wordSubmit.disabled = isSubmitting;
            el.wordSubmit.setAttribute('aria-busy', isSubmitting ? 'true' : 'false');
            el.wordSubmit.textContent = isSubmitting ? 'Sending…' : 'Submit';
        },

        getWordInputValue() {
            return (el.wordInput.value || '').trim();
        },

        clearWordInput() {
            el.wordInput.value = '';
        },

        focusWordInput() {
            if (!el.wordForm.hidden) {
                el.wordInput.focus();
            }
        },

        showWordFeedback(message, kind) {
            el.wordFeedback.textContent = message;
            el.wordFeedback.classList.remove('is-error', 'is-success');
            if (kind) {
                el.wordFeedback.classList.add(kind === 'error' ? 'is-error' : 'is-success');
            }
        },

        clearWordFeedback() {
            el.wordFeedback.textContent = '';
            el.wordFeedback.classList.remove('is-error', 'is-success');
        },

        /**
         * Render the whole arena from a state payload.
         */
        renderMatch(state) {
            const room = state.room || {};
            const you = state.you || {};
            const match = state.match || null;
            const result = state.result || null;
            const members = Array.isArray(state.players) ? state.players : [];
            const words = Array.isArray(state.words) ? state.words : [];

            syncClock(state.server_time);

            el.arenaCode.textContent = room.code || '------';
            el.turnNo.textContent = match ? `Turn ${match.turn_no}` : 'Turn —';
            el.alive.textContent = match ? `${match.alive_count} alive` : '0 alive';

            // Result state wins over everything else.
            if (result) {
                stopCountdown();
                el.turn.hidden = true;
                el.wordForm.hidden = true;
                el.notice.hidden = true;
                el.result.hidden = false;

                const winner = result.winner_player_id
                    ? (result.players || []).find((p) => p.player_id === result.winner_player_id)
                    : null;

                if (result.status === 'finished' && winner) {
                    if (winner.player_id === you.player_id) {
                        el.resultTitle.textContent = 'You win!';
                        el.resultSub.textContent = 'Last word standing. Nice fuse control.';
                    } else {
                        el.resultTitle.textContent = `${winner.nickname} wins!`;
                        el.resultSub.textContent = 'Better luck next match.';
                    }
                } else if (result.status === 'finished') {
                    el.resultTitle.textContent = 'Match finished';
                    el.resultSub.textContent = 'The match has ended.';
                } else {
                    el.resultTitle.textContent = 'Match abandoned';
                    el.resultSub.textContent = 'The room was closed before a winner was decided.';
                }

                renderRematch(you, state.rematch || null);
            } else {
                el.result.hidden = true;
                stopRematchCountdown();

                if (!match || match.status !== 'playing') {
                    stopCountdown();
                    el.turn.hidden = true;
                    el.wordForm.hidden = true;
                    el.notice.hidden = false;
                    showNotice('The match is not running.');
                } else {
                    el.notice.hidden = true;
                    renderTurn(match, you, members);
                }
            }

            // Word history.
            el.wordList.replaceChildren(...words.map(wordItem));
            el.wordEmpty.hidden = words.length > 0;

            // Players (match participants first, then spectators).
            const participants = members.filter((m) => m.role === 'player' && m.status !== 'left');
            const spectators = members.filter((m) => m.role === 'spectator' && m.status !== 'left');
            el.playerList.replaceChildren(...participants.concat(spectators).map((m) => arenaMemberItem(m, you.player_id)));
        },

        stopCountdown,
    };

    /**
     * Render the active turn area and choose between form and notice.
     */
    function renderTurn(match, you, members) {
        const isCurrent = match.current_player_id === you.player_id;
        const currentPlayer = members.find((m) => m.player_id === match.current_player_id);
        const currentPlayerName = currentPlayer ? currentPlayer.nickname : 'Player';
        const isEliminated = you.status === 'eliminated';
        const isSpectator = you.role === 'spectator';

        el.turn.hidden = false;
        el.prompt.textContent = match.prompt || '??';

        const readyMs = parseIso(match.ready_at);
        const bombMs = parseIso(match.bomb_deadline_at);
        const now = nowMs();

        if (readyMs !== null && now < readyMs) {
            // Handoff / get-ready phase: text countdown, fuse bar stays full.
            el.turnWho.textContent = isCurrent
                ? 'Your turn starts in a moment…'
                : `${currentPlayerName}'s turn starts soon…`;
            el.timer.textContent = formatSeconds(readyMs - now);
            el.fuseBar.style.transform = 'scaleX(1)';
            el.fuseBar.classList.remove('is-low');
            startCountdown(readyMs, 0, 'handoff');

            el.wordForm.hidden = true;
            if (isEliminated || isSpectator) {
                showNotice(isSpectator ? 'Spectating the match.' : 'You are out — spectating the match.');
                el.notice.hidden = false;
            } else if (!isCurrent) {
                showNotice(`Waiting for ${currentPlayerName}…`);
                el.notice.hidden = false;
            } else {
                showNotice('Get ready…');
                el.notice.hidden = false;
            }
            return;
        }

        if (bombMs !== null) {
            // Fuse burning (or grace window).
            const spanMs = Math.max(1, bombMs - (readyMs !== null ? readyMs : bombMs - (match.fuse_ms || 0)));
            el.turnWho.textContent = isCurrent ? 'Your turn — type a word!' : `${currentPlayerName} is typing…`;
            startCountdown(bombMs, spanMs, 'fuse');

            const canSubmit = isCurrent && !isEliminated && !isSpectator && match.turn_status === 'active';
            el.wordForm.hidden = !canSubmit;
            if (canSubmit) {
                el.notice.hidden = true;
            } else if (isEliminated || isSpectator) {
                showNotice(isSpectator ? 'Spectating the match.' : 'You are out — spectating the match.');
                el.notice.hidden = false;
            } else {
                showNotice(`Waiting for ${currentPlayerName}…`);
                el.notice.hidden = false;
            }
            return;
        }

        // No usable schedule: fall back to a neutral notice.
        el.turnWho.textContent = isCurrent ? 'Your turn.' : `${currentPlayerName}'s turn.`;
        el.timer.textContent = '--';
        stopCountdown();
        el.wordForm.hidden = !(isCurrent && !isEliminated && !isSpectator);
        if (el.wordForm.hidden) {
            showNotice(`Waiting for ${currentPlayerName}…`);
            el.notice.hidden = false;
        } else {
            el.notice.hidden = true;
        }
    }

    /**
     * Render the rematch block inside the result panel.
     */
    function renderRematch(you, rematch) {
        const isHost = Boolean(you.is_host);
        const isPlayer = you.role === 'player';
        const pending = Boolean(rematch && rematch.pending);

        el.rematch.hidden = false;
        el.rematchRequest.hidden = !isHost;
        el.rematchReady.hidden = !(pending && isPlayer);

        if (pending) {
            const readyCount = Number(rematch.ready_count) || 0;
            const eligible = Number(rematch.eligible_count) || 0;
            el.rematchStatus.textContent = `${readyCount}/${eligible} players ready`;
            el.rematchRequest.textContent = 'Extend Rematch';
            el.rematchReady.textContent = rematch.you_ready ? 'Cancel Ready' : "I'm Ready";
            el.rematchReady.classList.toggle('is-ready', Boolean(rematch.you_ready));
            startRematchCountdown(rematch.expires_at);
        } else {
            stopRematchCountdown();
            el.rematchTimer.textContent = '';
            el.rematchRequest.textContent = 'Rematch';
            el.rematchStatus.textContent = isHost
                ? 'Start a rematch with the same players.'
                : (isPlayer ? 'Waiting for the host to offer a rematch…' : '');
        }
    }
}
