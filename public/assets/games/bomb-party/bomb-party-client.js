/**
 * Bomb Party API client and lobby poller.
 *
 * Only talks to same-origin `/api/bomb-party/*` endpoints. The CSRF token
 * comes from the layout meta tag; the guest identity travels in the HttpOnly
 * cookie and is never read by JavaScript.
 */

function getBaseUrl() {
    return document.body?.dataset?.baseUrl || '';
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
}

function nowMs() {
    if (typeof performance !== 'undefined' && typeof performance.now === 'function') {
        return performance.now();
    }
    return Date.now();
}

async function request(path, { method = 'GET', body = null, timeoutMs = 10000 } = {}) {
    const controller = typeof AbortController === 'function' ? new AbortController() : null;
    let timeoutId = null;
    const options = {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
    };

    if (controller) {
        options.signal = controller.signal;
        if (timeoutMs > 0) {
            timeoutId = setTimeout(() => controller.abort(), timeoutMs);
        }
    }

    if (body !== null) {
        const token = getCsrfToken();
        options.headers['Content-Type'] = 'application/json';
        options.headers['X-CSRF-Token'] = token;
        options.body = JSON.stringify({ ...body, _token: token });
    }

    const startedAt = nowMs();
    try {
        const response = await fetch(`${getBaseUrl()}/api/bomb-party${path}`, options);

        let data = null;
        try {
            data = await response.json();
        } catch (_error) {
            data = null;
        }

        if (!data || typeof data !== 'object') {
            data = { ok: false, code: 'BAD_RESPONSE', error: 'Unexpected server response.' };
        }

        data.status = response.status;
        data.rtt_ms = Math.max(0, Math.round(nowMs() - startedAt));
        data.client_received_at = Date.now();
        return data;
    } catch (error) {
        const timedOut = Boolean(error && error.name === 'AbortError');
        return {
            ok: false,
            code: timedOut ? 'TIMEOUT' : 'NETWORK_ERROR',
            error: timedOut ? 'Request timed out. Please try again.' : 'Network error. Check your connection.',
            status: 0,
            rtt_ms: Math.round(nowMs() - startedAt),
            client_received_at: Date.now(),
        };
    } finally {
        if (timeoutId !== null) {
            clearTimeout(timeoutId);
        }
    }
}

export const bombPartyApi = {
    createRoom(maxPlayers = 8, language = 'id') {
        return request('/rooms', { method: 'POST', body: { max_players: maxPlayers, language } });
    },
    joinRoom(code) {
        return request('/rooms/join', { method: 'POST', body: { code } });
    },
    listRooms(limit = 20) {
        const query = `?limit=${Math.max(1, Math.min(50, Number(limit) || 20))}`;
        return request('/rooms/list' + query);
    },
    getState(code, sinceVersion = null) {
        const query = Number.isInteger(sinceVersion) ? `?since_version=${sinceVersion}` : '';
        return request(`/rooms/${encodeURIComponent(code)}/state${query}`);
    },
    setReady(code, ready) {
        return request(`/rooms/${encodeURIComponent(code)}/ready`, { method: 'POST', body: { ready } });
    },
    leaveRoom(code) {
        return request(`/rooms/${encodeURIComponent(code)}/leave`, { method: 'POST', body: {} });
    },
    closeRoom(code) {
        return request(`/rooms/${encodeURIComponent(code)}/close`, { method: 'POST', body: {} });
    },
    startMatch(code) {
        return request(`/rooms/${encodeURIComponent(code)}/start`, { method: 'POST', body: {} });
    },
    submitWord(code, turnId, word, clientActionId) {
        return request(`/rooms/${encodeURIComponent(code)}/word`, {
            method: 'POST',
            body: { turn_id: turnId, word, client_action_id: clientActionId },
        });
    },
    requestRematch(code) {
        return request(`/rooms/${encodeURIComponent(code)}/rematch`, { method: 'POST', body: {} });
    },
    rematchReady(code, ready) {
        return request(`/rooms/${encodeURIComponent(code)}/rematch/ready`, {
            method: 'POST',
            body: { ready },
        });
    },
    kickPlayer(code, playerId) {
        return request(`/rooms/${encodeURIComponent(code)}/kick`, {
            method: 'POST',
            body: { player_id: playerId },
        });
    },
};

/**
 * 32 lowercase hex characters, unique per submission attempt.
 *
 * Used as `client_action_id` so a retried submit is idempotent on the server.
 */
export function newActionId() {
    const cryptoObj = globalThis.crypto;
    if (cryptoObj && typeof cryptoObj.getRandomValues === 'function') {
        const bytes = new Uint8Array(16);
        cryptoObj.getRandomValues(bytes);
        return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    }

    let out = '';
    for (let i = 0; i < 32; i += 1) {
        out += Math.floor(Math.random() * 16).toString(16);
    }
    return out;
}

/**
 * Polling loop driven by `next_poll_ms` from the server.
 *
 * Stops while the tab is hidden, on room closed, and when the server returns
 * `next_poll_ms = 0`. Network errors use exponential backoff up to 15 s.
 */
export function createLobbyPoller({ fetchState, onState, onUnchanged, onClosed, onError }) {
    let timer = null;
    let active = false;
    let paused = false;
    let code = '';
    let sinceVersion = null;
    let delay = 4000;

    const clamp = (ms) => Math.max(1000, Math.min(Number(ms) || 4000, 15000));

    const clear = () => {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    };

    const schedule = (ms) => {
        clear();
        if (!active || paused) {
            return;
        }
        timer = setTimeout(tick, clamp(ms));
    };

    const tick = async () => {
        timer = null;
        if (!active || paused || !code) {
            return;
        }
        if (document.hidden) {
            return; // resumed by the visibilitychange handler
        }

        const result = await fetchState(code, sinceVersion);
        if (!active) {
            return;
        }

        if (result.ok) {
            if (result.unchanged) {
                if (onUnchanged) {
                    onUnchanged(result);
                }
            } else {
                sinceVersion = Number.isInteger(result.state_version) ? result.state_version : sinceVersion;
                if (onState) {
                    onState(result);
                }
            }

            delay = clamp(result.next_poll_ms ?? delay);
            if ((result.next_poll_ms ?? 1) === 0) {
                stop();
                return;
            }

            schedule(delay);
            return;
        }

        if (['ROOM_CLOSED', 'NOT_A_MEMBER', 'ROOM_NOT_FOUND'].includes(result.code)) {
            stop();
            if (onClosed) {
                onClosed(result);
            }
            return;
        }

        // A disabled or expired server gate is terminal. Stop immediately so
        // an open test tab cannot keep consuming hosting hits after shutdown.
        if (result.code === 'FEATURE_DISABLED') {
            stop();
            if (onClosed) {
                onClosed(result);
            }
            return;
        }

        if (result.code === 'RATE_LIMITED') {
            schedule((Number(result.retry_after) || 1) * 1000);
            return;
        }

        if (onError) {
            onError(result);
        }
        delay = clamp(delay * 2);
        schedule(delay);
    };

    const stop = () => {
        active = false;
        paused = false;
        clear();
    };

    return {
        start(roomCode, version = null) {
            code = roomCode;
            sinceVersion = Number.isInteger(version) ? version : null;
            active = true;
            paused = false;
            clear();
            tick();
        },
        stop,
        // Multi-tab coordination (Phase 4.9d): a follower tab pauses polling
        // while the leader tab keeps polling and broadcasts state.
        pause() {
            paused = true;
            clear();
        },
        resumeNow() {
            if (active) {
                paused = false;
                clear();
                tick();
            }
        },
        resume() {
            if (active && !paused && timer === null && !document.hidden) {
                tick();
            }
        },
        isActive() {
            return active;
        },
        isPaused() {
            return paused;
        },
        getCode() {
            return code;
        },
        getDelay() {
            return delay;
        },
    };
}
