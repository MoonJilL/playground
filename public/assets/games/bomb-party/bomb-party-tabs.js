/**
 * Bomb Party multi-tab coordinator (Phase 4.9d).
 *
 * Several tabs of the same browser share one guest cookie, so they are the
 * same player. The server already serialises every mutation (row locks,
 * `client_action_id` idempotency, the per-session 1s poll guard), so multiple
 * tabs can never corrupt match state. This module is an efficiency and UX
 * layer on top: it elects one "leader" tab per room to poll, while the other
 * tabs stay in sync through a BroadcastChannel and can take over if the
 * leader closes.
 *
 * Fail-safe by design: a tab polls unless it can confirm that another *fresh*
 * tab owns the room. If `BroadcastChannel` or `localStorage` are unavailable,
 * coordination disables itself and every tab polls normally (the pre-4.9d
 * behaviour), so a legitimate player is never blocked from reconnecting.
 *
 * Dependencies (storage, channel, clock, timers) are injectable so the leader
 * election can be unit-tested without a browser.
 */

const DEFAULTS = {
    heartbeatMs: 2000,
    staleMs: 6000,
    checkMs: 3000,
};

function makeTabId() {
    if (globalThis.crypto && typeof globalThis.crypto.getRandomValues === 'function') {
        const bytes = new Uint8Array(8);
        globalThis.crypto.getRandomValues(bytes);
        return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    }
    return `${Date.now().toString(16)}${Math.floor(Math.random() * 0xffffffff).toString(16)}`;
}

function safeLocalStorage() {
    try {
        const ls = globalThis.localStorage;
        if (!ls) {
            return null;
        }
        // Probe write access (Safari private mode can throw on setItem).
        const probe = '__bp_probe__';
        ls.setItem(probe, '1');
        ls.removeItem(probe);
        return ls;
    } catch (_error) {
        return null;
    }
}

function safeBroadcastChannel(roomCode) {
    try {
        if (typeof globalThis.BroadcastChannel !== 'function') {
            return null;
        }
        return new globalThis.BroadcastChannel(`bp_room_${roomCode}`);
    } catch (_error) {
        return null;
    }
}

/**
 * @param {string} roomCode
 * @param {object} [options]
 * @param {object} [options.storage]   localStorage-like (getItem/setItem/removeItem)
 * @param {object} [options.channel]   BroadcastChannel-like (postMessage/addEventListener/removeEventListener/close)
 * @param {function} [options.now]     returns ms epoch
 * @param {function} [options.setInterval]
 * @param {function} [options.clearInterval]
 * @param {function} [options.onState]        follower received a state broadcast
 * @param {function} [options.onLeadershipChange]  (isLeader: boolean)
 * @param {boolean} [options.autoStart]  begin heartbeat/check timers (default true)
 * @returns {object} coordinator handle
 */
export function createTabCoordinator(roomCode, options = {}) {
    const opts = { ...DEFAULTS, ...options };
    const storage = 'storage' in opts ? opts.storage : safeLocalStorage();
    const channel = 'channel' in opts ? opts.channel : safeBroadcastChannel(roomCode);
    const now = opts.now || (() => Date.now());
    const setIntervalFn = opts.setInterval || ((fn, ms) => globalThis.setInterval(fn, ms));
    const clearIntervalFn = opts.clearInterval || ((id) => globalThis.clearInterval(id));
    const onState = opts.onState || (() => {});
    const onLeadershipChange = opts.onLeadershipChange || (() => {});

    const disabled = !storage || !channel;
    if (disabled) {
        return {
            enabled: false,
            isLeader: () => true,
            getTabId: () => '',
            broadcastState: () => {},
            claim: () => {},
            destroy: () => {},
        };
    }

    const tabId = opts.tabId || makeTabId();
    const storageKey = `bp_leader_${roomCode}`;
    let isLeader = false;
    let destroyed = false;
    let heartbeatTimer = null;
    let checkTimer = null;

    const readLeader = () => {
        try {
            const raw = storage.getItem(storageKey);
            if (!raw) {
                return null;
            }
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed.tabId === 'string' && typeof parsed.heartbeat === 'number') {
                return parsed;
            }
            return null;
        } catch (_error) {
            return null;
        }
    };

    const writeLeader = (force) => {
        const current = readLeader();
        const t = now();
        if (!force && current && current.tabId !== tabId && t - current.heartbeat < opts.staleMs) {
            return false;
        }
        try {
            storage.setItem(storageKey, JSON.stringify({ tabId, heartbeat: t }));
            return true;
        } catch (_error) {
            return false;
        }
    };

    const clearLeader = () => {
        try {
            const current = readLeader();
            if (current && current.tabId === tabId) {
                storage.removeItem(storageKey);
            }
        } catch (_error) {
            /* ignore */
        }
    };

    const becomeLeader = () => {
        if (destroyed || isLeader) {
            return;
        }
        isLeader = true;
        onLeadershipChange(true);
        writeLeader(true);
        post({ type: 'i-am-leader' });
    };

    const stepDown = () => {
        if (!isLeader) {
            return;
        }
        isLeader = false;
        if (heartbeatTimer !== null) {
            clearIntervalFn(heartbeatTimer);
            heartbeatTimer = null;
        }
        onLeadershipChange(false);
    };

    const post = (message) => {
        try {
            channel.postMessage({ ...message, tabId });
        } catch (_error) {
            /* channel may be closed */
        }
    };

    const leaderIsFreshOther = () => {
        const leader = readLeader();
        return Boolean(leader) && leader.tabId !== tabId && now() - leader.heartbeat < opts.staleMs;
    };

    /**
     * Decide whether this tab should be the polling leader.
     */
    const evaluate = () => {
        if (destroyed) {
            return;
        }
        if (isLeader) {
            const leader = readLeader();
            if (leader && leader.tabId !== tabId && now() - leader.heartbeat < opts.staleMs) {
                // Another tab took over while we were away.
                stepDown();
            } else if (!leader || leader.tabId === tabId) {
                writeLeader(true);
            }
        } else if (!leaderIsFreshOther()) {
            if (writeLeader(false)) {
                becomeLeader();
            }
        }
    };

    const handleMessage = (event) => {
        const msg = event && event.data;
        if (!msg || msg.tabId === tabId) {
            return;
        }
        if (msg.type === 'state') {
            onState(msg.state);
            return;
        }
        // heartbeat / i-am-leader / leader-released: re-check ownership.
        evaluate();
    };

    try {
        channel.addEventListener('message', handleMessage);
    } catch (_error) {
        /* ignore */
    }

    const start = () => {
        if (destroyed || heartbeatTimer !== null) {
            return;
        }
        evaluate();
        if (opts.autoStart !== false) {
            heartbeatTimer = setIntervalFn(() => {
                if (destroyed) {
                    return;
                }
                if (isLeader) {
                    writeLeader(true);
                    post({ type: 'heartbeat' });
                }
            }, opts.heartbeatMs);
            checkTimer = setIntervalFn(evaluate, opts.checkMs);
        }
    };

    const release = () => {
        if (isLeader) {
            clearLeader();
            post({ type: 'leader-released' });
        }
    };

    const destroy = () => {
        if (destroyed) {
            return;
        }
        release();
        destroyed = true;
        isLeader = false;
        if (heartbeatTimer !== null) {
            clearIntervalFn(heartbeatTimer);
            heartbeatTimer = null;
        }
        if (checkTimer !== null) {
            clearIntervalFn(checkTimer);
            checkTimer = null;
        }
        try {
            channel.removeEventListener('message', handleMessage);
        } catch (_error) {
            /* ignore */
        }
        try {
            channel.close();
        } catch (_error) {
            /* ignore */
        }
    };

    start();

    return {
        enabled: true,
        isLeader: () => isLeader,
        getTabId: () => tabId,
        broadcastState: (state) => {
            if (isLeader && !destroyed) {
                post({ type: 'state', state });
            }
        },
        claim: evaluate,
        release,
        destroy,
    };
}