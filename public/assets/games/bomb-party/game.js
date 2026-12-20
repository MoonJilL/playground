/**
 * Bomb Party lobby + arena entry point (Phase 4.9b + 4.9c).
 */

const root = document.querySelector('[data-bp-root]');

if (root) {
    const version = (root.dataset.moduleVersion || '').trim();
    const query = version !== '' ? `?v=${encodeURIComponent(version)}` : '';

    Promise.all([
        import('./bomb-party-client.js' + query),
        import('./bomb-party-view.js' + query),
        import('./bomb-party-tabs.js' + query),
        import('./bomb-party-sound.js' + query),
    ]).then(([client, viewModule, tabs, sound]) => {
        initLobby(root, {
            bombPartyApi: client.bombPartyApi,
            createLobbyPoller: client.createLobbyPoller,
            newActionId: client.newActionId,
            createLobbyView: viewModule.createLobbyView,
            createArenaView: viewModule.createArenaView,
            createTabCoordinator: tabs.createTabCoordinator,
            BombPartySound: sound.BombPartySound,
        });
    }).catch((error) => {
        console.error('Bomb Party failed to load.', error);
        const alert = root.querySelector('[data-bp-error]');
        if (alert) {
            alert.textContent = 'Could not load Bomb Party. Refresh the page and try again.';
            alert.hidden = false;
        }
    });
}

function initLobby(rootElement, modules) {
    const {
        bombPartyApi,
        createLobbyPoller,
        newActionId,
        createLobbyView,
        createArenaView,
        createTabCoordinator,
        BombPartySound,
    } = modules;
    const view = createLobbyView(rootElement);
    const arenaView = createArenaView(rootElement, BombPartySound);
    const maxPlayers = Number(rootElement.dataset.maxPlayers) || 8;

    let currentCode = '';
    let currentState = null;
    let currentCoordinator = null;
    let roomListTimer = null;

    const hasIdentity = () => Boolean((document.body.dataset.currentPlayerId || '').trim());

    // Multi-tab coordination (Phase 4.9d): one leader tab polls per room, the
    // rest sync through BroadcastChannel. Fail-safe: if coordination is
    // unavailable every tab polls as before.
    const destroyCoordinator = () => {
        if (currentCoordinator !== null) {
            currentCoordinator.destroy();
            currentCoordinator = null;
        }
    };

    const bindCoordinator = (code) => {
        destroyCoordinator();
        currentCoordinator = createTabCoordinator(code, {
            onState: (state) => {
                // A follower tab received the leader's state.
                applyState(state);
            },
            onLeadershipChange: (isLeader) => {
                if (isLeader) {
                    // enterRoom() already started an initial poll; only wake a
                    // poller that the coordinator previously paused, so gaining
                    // leadership never fires a second request within the 1s
                    // poll guard.
                    if (poller.isPaused()) {
                        poller.resumeNow();
                    }
                } else {
                    poller.pause();
                }
            },
        });
    };

    const isInArena = (state) => {
        if (!state || typeof state !== 'object') {
            return false;
        }
        const roomStatus = state.room?.status || '';
        return roomStatus === 'playing' || Boolean(state.result) || Boolean(state.match);
    };

    const applyState = (state) => {
        currentState = state;
        if (isInArena(state)) {
            view.hideRoom();
            arenaView.show();
            arenaView.renderMatch(state);
            arenaView.setPollNote('Watching for updates…');
        } else {
            arenaView.hide();
            view.showRoom();
            view.renderRoom(state);
            view.setPollNote('Watching for updates…');
        }
    };

    const poller = createLobbyPoller({
        fetchState: (code, sinceVersion) => bombPartyApi.getState(code, sinceVersion),
        onState: (state) => {
            applyState(state);
            // The leader tab shares its poll result with follower tabs.
            if (currentCoordinator !== null && currentCoordinator.isLeader()) {
                currentCoordinator.broadcastState(state);
            }
        },
        onUnchanged: (result) => {
            // Even when nothing changed on the server, this response carries a
            // fresh server_time + RTT. Feed it to the arena clock so the local
            // countdown/deadline phase transitions stay accurate, and
            // re-evaluate the phase in case ready_at or the deadline passed
            // while this poll was in flight.
            if (isInArena(currentState)) {
                arenaView.syncServerTime(result);
                arenaView.refreshTiming();
            }
            const seconds = Math.round((Number(result.next_poll_ms) || 4000) / 1000);
            const note = `No changes. Next check in ~${seconds}s.`;
            if (isInArena(currentState)) {
                arenaView.setPollNote(note);
            } else {
                view.setPollNote(note);
            }
        },
        onClosed: (result) => {
            currentCode = '';
            currentState = null;
            destroyCoordinator();
            arenaView.hide();
            view.showEntry();
            view.showError(result.error || 'This room is closed.');
            window.history.replaceState({}, '', window.location.pathname);
            startRoomListPolling();
        },
        onError: (result) => {
            const note = result.error || 'Connection problem. Retrying…';
            if (isInArena(currentState)) {
                arenaView.setPollNote(note);
            } else {
                view.setPollNote(note);
            }
        },
    });

    const requireIdentity = () => {
        if (hasIdentity()) {
            return true;
        }
        view.showError('Set a nickname first.');
        document.dispatchEvent(new CustomEvent('pg:open-nickname-modal'));
        return false;
    };

    const enterRoom = (code) => {
        currentCode = code;
        view.showRoom();
        view.clearError();
        stopRoomListPolling();
        view.hideRoomList();
        window.history.replaceState({}, '', `${window.location.pathname}?room=${encodeURIComponent(code)}`);
        // Start without since_version: the first poll must return the full room
        // state. Passing the create/join version made the server answer
        // "unchanged", so the lobby never rendered its players or controls.
        poller.start(code);
        // Coordinate with other tabs of this player after the poller exists.
        bindCoordinator(code);
    };

    const leaveRoom = async () => {
        if (view.isBusy('leave')) {
            return;
        }
        view.setBusy('leave', true);
        try {
            if (currentCode !== '') {
                await bombPartyApi.leaveRoom(currentCode);
            }
            poller.stop();
            destroyCoordinator();
            currentCode = '';
            currentState = null;
            arenaView.hide();
            view.showEntry();
            window.history.replaceState({}, '', window.location.pathname);
        } finally {
            view.setBusy('leave', false);
        }
        if (currentCode === '') {
            startRoomListPolling();
        }
    };

    // -----------------------------------------------------------------
    // Available Rooms list polling
    // -----------------------------------------------------------------

    const roomListRefreshButton = rootElement.querySelector('[data-bp-room-list-refresh]');
    let roomListBusy = false;
    let roomListLastStartedAt = 0;
    let roomListLoaded = false;

    const setRoomListRefreshing = (refreshing) => {
        if (roomListRefreshButton) {
            roomListRefreshButton.disabled = refreshing;
        }
    };

    const fetchRoomList = async ({ force = false } = {}) => {
        if (roomListBusy || currentCode !== '') {
            return;
        }
        const now = Date.now();
        if (!force && now - roomListLastStartedAt < 1000) {
            return;
        }
        roomListLastStartedAt = now;
        roomListBusy = true;
        setRoomListRefreshing(true);
        try {
            const result = await bombPartyApi.listRooms();
            if (currentCode !== '') {
                return;
            }
            if (result.ok) {
                roomListLoaded = true;
                view.renderRoomList(result.rooms || []);
                view.showRoomList();
            } else if (!roomListLoaded) {
                view.hideRoomList();
            }
        } catch (_error) {
            if (!roomListLoaded) {
                view.hideRoomList();
            }
        } finally {
            roomListBusy = false;
            setRoomListRefreshing(false);
        }
    };

    let roomListInterval = null;

    const startRoomListPolling = () => {
        stopRoomListPolling();
        // Refresh quickly on entry/focus, then poll at a modest cadence so
        // rooms created on another device appear without a manual reload.
        roomListInterval = setInterval(() => {
            if (!document.hidden) {
                fetchRoomList();
            }
        }, 8000);
        fetchRoomList({ force: true });
    };

    const stopRoomListPolling = () => {
        if (roomListInterval !== null) {
            clearInterval(roomListInterval);
            roomListInterval = null;
        }
    };

    roomListRefreshButton?.addEventListener('click', () => {
        fetchRoomList({ force: true });
    });

    const joinRoomFromList = async (code) => {
        if (view.isBusy('join') || !requireIdentity()) {
            return;
        }
        view.setBusy('join', true);
        view.clearError();
        try {
            const result = await bombPartyApi.joinRoom(code);
            if (result.ok) {
                view.clearCodeInput();
                enterRoom(code, result.state_version);
            } else {
                view.showError(result.error || 'Could not join the room.');
            }
        } finally {
            view.setBusy('join', false);
        }
    };

    let submittingWord = false;

    const submitWord = async () => {
        if (submittingWord || currentCode === '' || !currentState?.match) {
            return;
        }
        // The server rejects early submissions (TURN_NOT_STARTED) and overdue
        // ones, but keep the UI in lockstep with the visible phase: no request
        // is sent during the countdown or after the fuse has burned out.
        if (!arenaView.isAnswerWindowOpen()) {
            const blocked = arenaView.getSubmitBlockedMessage();
            if (blocked !== '') {
                arenaView.showWordFeedback(blocked, 'error');
            }
            return;
        }
        const word = arenaView.getWordInputValue();
        if (word === '') {
            arenaView.showWordFeedback('Type a word first.', 'error');
            return;
        }

        submittingWord = true;
        arenaView.setSubmitting(true);
        arenaView.clearWordFeedback();
        try {
            const result = await bombPartyApi.submitWord(
                currentCode,
                currentState.match.turn_id,
                word,
                newActionId()
            );

            if (result.ok) {
                arenaView.clearWordInput();
                applyState(result);
                arenaView.showWordFeedback(`Accepted: ${result.word}`, 'success');
                return;
            }

            // Expired turns, early submits and matches carry the latest state
            // with the error: re-render it first so the clock/phase resyncs,
            // then show the message (a new turn clears old feedback).
            if (result.state_version !== undefined && result.match !== undefined) {
                applyState(result);
            }
            arenaView.showWordFeedback(result.error || 'Could not submit the word.', 'error');
        } finally {
            submittingWord = false;
            arenaView.setSubmitting(false);
            // Restore focus after the busy flag clears so a rejected word can be
            // retyped immediately. The view re-checks the turn/phase, so this
            // is a no-op when the turn moved on.
            arenaView.focusWordInput();
        }
    };

    // ---------------------------------------------------------------
    // Actions (each guarded against duplicate in-flight requests)
    // ---------------------------------------------------------------
    rootElement.querySelector('[data-bp-create]')?.addEventListener('click', async () => {
        if (view.isBusy('create') || !requireIdentity()) {
            return;
        }
        view.setBusy('create', true);
        view.clearError();
        try {
            const language = view.getLanguage();
            const result = await bombPartyApi.createRoom(maxPlayers, language);
            if (result.ok) {
                enterRoom(result.room.code);
            } else if (result.code === 'ALREADY_IN_ROOM' && result.room_code) {
                enterRoom(String(result.room_code));
            } else {
                view.showError(result.error || 'Could not create a room.');
            }
        } finally {
            view.setBusy('create', false);
        }
    });

    // Join directly from an Available Rooms card (delegated click).
    rootElement.querySelector('[data-bp-room-list-items]')?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-bp-join-room]');
        if (!button) {
            return;
        }
        const code = button.getAttribute('data-bp-join-room');
        if (!/^\d{6}$/.test(code || '')) {
            return;
        }
        await joinRoomFromList(code);
    });

    rootElement.querySelector('[data-bp-join-form]')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (view.isBusy('join') || !requireIdentity()) {
            return;
        }
        const code = view.getCodeInputValue();
        if (!/^\d{6}$/.test(code)) {
            view.showError('Enter the 6-digit room code.');
            return;
        }

        view.setBusy('join', true);
        view.clearError();
        try {
            const result = await bombPartyApi.joinRoom(code);
            if (result.ok) {
                view.clearCodeInput();
                enterRoom(code, result.state_version);
            } else {
                view.showError(result.error || 'Could not join the room.');
            }
        } finally {
            view.setBusy('join', false);
        }
    });

    rootElement.querySelector('[data-bp-ready]')?.addEventListener('click', async () => {
        if (view.isBusy('ready') || currentCode === '' || !currentState) {
            return;
        }
        const nextReady = !currentState.you?.ready;
        view.setBusy('ready', true);
        try {
            const result = await bombPartyApi.setReady(currentCode, nextReady);
            if (result.ok) {
                if (currentState.you) {
                    currentState.you.ready = Boolean(result.ready);
                }
                view.renderRoom(currentState);
            } else {
                view.showError(result.error || 'Could not update ready state.');
            }
        } finally {
            view.setBusy('ready', false);
        }
    });

    rootElement.querySelector('[data-bp-start]')?.addEventListener('click', async () => {
        if (view.isBusy('start') || currentCode === '') {
            return;
        }
        view.setBusy('start', true);
        view.clearError();
        try {
            const result = await bombPartyApi.startMatch(currentCode);
            if (result.ok) {
                applyState(result);
            } else {
                view.showError(result.error || 'Could not start the match.');
            }
        } finally {
            view.setBusy('start', false);
        }
    });

    // Arena actions (Phase 4.9c)
    rootElement.querySelector('[data-bp-word-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitWord();
    });

    rootElement.querySelector('[data-bp-arena-leave]')?.addEventListener('click', leaveRoom);
    rootElement.querySelector('[data-bp-result-leave]')?.addEventListener('click', leaveRoom);

    // Rematch actions (Phase 4.9d)
    let rematchBusy = false;

    const requestRematch = async () => {
        if (rematchBusy || currentCode === '') {
            return;
        }
        rematchBusy = true;
        try {
            const result = await bombPartyApi.requestRematch(currentCode);
            if (result.ok) {
                view.clearError();
                applyState(result);
            } else {
                view.showError(result.error || 'Could not request a rematch.');
            }
        } finally {
            rematchBusy = false;
        }
    };

    const declareRematchReady = async () => {
        if (rematchBusy || currentCode === '' || !currentState?.rematch) {
            return;
        }
        const nextReady = !currentState.rematch.you_ready;
        rematchBusy = true;
        try {
            const result = await bombPartyApi.rematchReady(currentCode, nextReady);
            if (result.ok) {
                view.clearError();
                applyState(result);
            } else {
                view.showError(result.error || 'Could not update rematch readiness.');
            }
        } finally {
            rematchBusy = false;
        }
    };

    rootElement.querySelector('[data-bp-rematch-request]')?.addEventListener('click', requestRematch);
    rootElement.querySelector('[data-bp-rematch-ready]')?.addEventListener('click', declareRematchReady);

    // Kick (Phase 4.9d): host-only, lobby-only, delegated from the member lists.
    let kickBusy = false;

    const handleKick = async (event) => {
        const button = event.target.closest('[data-bp-kick]');
        if (!button || kickBusy || currentCode === '') {
            return;
        }
        const targetId = Number(button.getAttribute('data-bp-kick'));
        if (!Number.isInteger(targetId) || targetId <= 0) {
            return;
        }
        const nickname = button.getAttribute('data-bp-kick-name') || 'this player';
        if (!window.confirm(`Kick ${nickname} from the room?`)) {
            return;
        }
        kickBusy = true;
        button.disabled = true;
        try {
            const result = await bombPartyApi.kickPlayer(currentCode, targetId);
            if (result.ok) {
                view.clearError();
                applyState(result);
            } else {
                view.showError(result.error || 'Could not kick the player.');
            }
        } finally {
            kickBusy = false;
        }
    };

    rootElement.querySelector('[data-bp-player-list]')?.addEventListener('click', handleKick);
    rootElement.querySelector('[data-bp-spectator-list]')?.addEventListener('click', handleKick);

    rootElement.querySelector('[data-bp-close]')?.addEventListener('click', async () => {
        if (view.isBusy('close') || currentCode === '') {
            return;
        }
        view.setBusy('close', true);
        try {
            await bombPartyApi.closeRoom(currentCode);
            poller.stop();
            destroyCoordinator();
            currentCode = '';
            currentState = null;
            arenaView.hide();
            view.showEntry();
            window.history.replaceState({}, '', window.location.pathname);
            // Resume Available Rooms polling like the member-side onClosed path.
            startRoomListPolling();
        } finally {
            view.setBusy('close', false);
        }
    });

    rootElement.querySelector('[data-bp-leave]')?.addEventListener('click', leaveRoom);
    rootElement.querySelector('[data-bp-set-nickname]')?.addEventListener('click', () => {
        document.dispatchEvent(new CustomEvent('pg:open-nickname-modal'));
    });

    // ---------------------------------------------------------------
    // Copy helpers
    // ---------------------------------------------------------------
    const copyText = async (text, button) => {
        if (!text) {
            return;
        }
        const original = button.textContent;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const helper = document.createElement('textarea');
                helper.value = text;
                helper.setAttribute('readonly', '');
                helper.style.position = 'absolute';
                helper.style.left = '-9999px';
                document.body.appendChild(helper);
                helper.select();
                document.execCommand('copy');
                document.body.removeChild(helper);
            }
            button.textContent = 'Copied!';
        } catch (_error) {
            button.textContent = 'Copy failed';
        }
        window.setTimeout(() => {
            button.textContent = original;
        }, 1400);
    };

    rootElement.querySelector('[data-bp-copy-code]')?.addEventListener('click', (event) => {
        copyText(currentCode, event.currentTarget);
    });

    rootElement.querySelector('[data-bp-copy-link]')?.addEventListener('click', (event) => {
        const link = `${window.location.origin}${window.location.pathname}?room=${encodeURIComponent(currentCode)}`;
        copyText(link, event.currentTarget);
    });

    // ---------------------------------------------------------------
    // Lifecycle
    // ---------------------------------------------------------------
    // Clearing feedback while the player edits a rejected word keeps the dock
    // tidy without interfering with the pointer/keyboard flow.
    rootElement.querySelector('[data-bp-word-input]')?.addEventListener('input', () => {
        arenaView.clearWordFeedback();
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            poller.resume();
            // Background tabs throttle timers; re-evaluate countdown/fuse
            // phases from the cached state immediately on return.
            arenaView.refreshTiming();
            // If this player's turn is still open, put the cursor back in the
            // answer field without requiring a click.
            arenaView.focusWordInput();
            // Returning from a background tab/app: refresh the public room
            // list immediately instead of waiting for the next poll tick.
            if (currentCode === '') {
                fetchRoomList();
            }
        }
    });
    window.addEventListener('focus', () => {
        if (!document.hidden && currentCode === '') {
            fetchRoomList();
        }
    });
    window.addEventListener('pageshow', (event) => {
        // Mobile browsers may restore the page from the back-forward cache
        // without firing visibilitychange/focus; refresh the list then.
        if (currentCode === '' && (event.persisted || roomListLastStartedAt === 0)) {
            fetchRoomList({ force: true });
        }
    });
    window.addEventListener('online', () => {
        if (currentCode === '') {
            fetchRoomList({ force: true });
        }
    });
    window.addEventListener('pagehide', () => poller.stop());

    document.addEventListener('pg:player-updated', (event) => {
        view.setIdentity(Boolean(event.detail?.player));
        if (event.detail?.player && currentCode === '') {
            fetchRoomList({ force: true });
        }
    });

    view.setIdentity(hasIdentity());

    const initialCode = (rootElement.dataset.initialRoom || '').trim();
    if (initialCode !== '') {
        if (rootElement.dataset.initialMember === '1' && hasIdentity()) {
            enterRoom(initialCode);
        } else {
            view.setCodeInput(initialCode);
        }
    } else {
        // Only poll the public room list when the player is not already in a room.
        startRoomListPolling();
    }
}
