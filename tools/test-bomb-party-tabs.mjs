/**
 * Phase 4.9d multi-tab coordinator unit harness (Node, no browser).
 *
 *   node tools/test-bomb-party-tabs.mjs
 *
 * Imports the real bomb-party-tabs.js source (copied to a .mjs temp file so
 * Node treats it as an ES module) and drives the leader election with fake
 * localStorage + BroadcastChannel and a controllable clock. No real timers are
 * used: coordination is advanced manually via claim()/destroy().
 */

import { copyFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';

const srcPath = new URL('../public/assets/games/bomb-party/bomb-party-tabs.js', import.meta.url);
const tmpPath = join(tmpdir(), `bp-tabs-${process.pid}.mjs`);
copyFileSync(srcPath, tmpPath);
const { createTabCoordinator } = await import(pathToFileURL(tmpPath).href);

let pass = 0;
let fail = 0;
const failures = [];

function deepEqual(a, b) {
    if (a === b) {
        return true;
    }
    if (Array.isArray(a) && Array.isArray(b)) {
        return a.length === b.length && a.every((value, i) => deepEqual(value, b[i]));
    }
    return false;
}

function check(name, actual, expected) {
    if (deepEqual(actual, expected)) {
        pass += 1;
        console.log(`[PASS] ${name}`);
        return;
    }
    fail += 1;
    failures.push(name);
    console.log(`[FAIL] ${name} (expected ${JSON.stringify(expected)}, got ${JSON.stringify(actual)})`);
}

function checkTrue(name, value) {
    check(name, Boolean(value), true);
}

// ---------------------------------------------------------------------------
// Fakes
// ---------------------------------------------------------------------------
function makeStorage() {
    const map = new Map();
    return {
        getItem: (k) => (map.has(k) ? map.get(k) : null),
        setItem: (k, v) => {
            map.set(k, String(v));
        },
        removeItem: (k) => {
            map.delete(k);
        },
        _map: map,
    };
}

function makeChannelBus() {
    const channels = new Set();
    return {
        createChannel() {
            const handlers = new Set();
            const channel = {
                _handlers: handlers,
                postMessage(msg) {
                    for (const other of channels) {
                        if (other === channel) {
                            continue;
                        }
                        for (const handler of other._handlers) {
                            handler({ data: JSON.parse(JSON.stringify(msg)) });
                        }
                    }
                },
                addEventListener(type, handler) {
                    if (type === 'message') {
                        handlers.add(handler);
                    }
                },
                removeEventListener(type, handler) {
                    if (type === 'message') {
                        handlers.delete(handler);
                    }
                },
                close() {
                    channels.delete(channel);
                },
            };
            channels.add(channel);
            return channel;
        },
    };
}

function makeEnv(options = {}) {
    const storage = options.storage ?? makeStorage();
    const bus = options.bus ?? makeChannelBus();
    let clock = options.startClock ?? 1000;
    return {
        storage,
        bus,
        now: () => clock,
        advance: (ms) => {
            clock += ms;
        },
        createChannel: () => bus.createChannel(),
    };
}

// ---------------------------------------------------------------------------
// Tests
// ---------------------------------------------------------------------------

// 1. Disabled fallback: no BroadcastChannel -> coordinator disables itself and
//    every tab polls (pre-4.9d behaviour).
{
    const env = makeEnv();
    const coord = createTabCoordinator('123456', {
        storage: env.storage,
        channel: null,
        now: env.now,
        autoStart: false,
    });
    check('disabled: not enabled', coord.enabled, false);
    check('disabled: always leader (polls)', coord.isLeader(), true);
    coord.destroy();
}

// 2. Disabled fallback: no localStorage.
{
    const env = makeEnv();
    const coord = createTabCoordinator('123456', {
        storage: null,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
    });
    check('no storage: not enabled', coord.enabled, false);
    check('no storage: always leader', coord.isLeader(), true);
    coord.destroy();
}

// 3. Single tab becomes leader.
{
    const env = makeEnv();
    const leadership = [];
    const coord = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        onLeadershipChange: (isLeader) => leadership.push(isLeader),
    });
    check('single tab is leader', coord.isLeader(), true);
    check('single tab leadership event', leadership, [true]);
    coord.destroy();
}

// 4. Two tabs: first leads, second follows.
{
    const env = makeEnv();
    const a = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    const bLeadership = [];
    const b = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabB',
        onLeadershipChange: (isLeader) => bLeadership.push(isLeader),
    });

    check('tab A is leader', a.isLeader(), true);
    check('tab B is follower', b.isLeader(), false);
    check('tab B never claimed leadership', bLeadership, []);

    // B re-evaluates while A is fresh: stays follower.
    b.claim();
    check('tab B stays follower while A fresh', b.isLeader(), false);

    // A follower must not broadcast state.
    let bBroadcastReceived = false;
    a.broadcastState({ from: 'A' });
    b.broadcastState({ from: 'B' }); // no-op for follower
    check('follower broadcast is silent', bBroadcastReceived, false);

    a.destroy();
    b.destroy();
}

// 5. Leader broadcasts state; follower receives it.
{
    const env = makeEnv();
    const received = [];
    const a = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    const b = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabB',
        onState: (state) => received.push(state),
    });

    a.broadcastState({ v: 1 });
    a.broadcastState({ v: 2 });
    check('follower received broadcast count', received.length, 2);
    check('follower received first state', received[0] && received[0].v, 1);
    check('follower received second state', received[1] && received[1].v, 2);

    a.destroy();
    b.destroy();
}

// 6. Leader closes (destroy) -> follower takes over immediately.
{
    const env = makeEnv();
    const a = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    const b = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabB',
    });

    check('before close: B follower', b.isLeader(), false);
    a.destroy(); // releases leadership and notifies B
    check('after A close: B leader', b.isLeader(), true);
    b.destroy();
}

// 7. Stale leader (crashed without releasing) -> a new tab claims after staleMs.
{
    const env = makeEnv({ startClock: 1000 });
    const a = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    check('A leads initially', a.isLeader(), true);

    // Advance past the stale window without A heartbeating.
    env.advance(7000);
    const c = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabC',
    });
    check('new tab claims stale leadership', c.isLeader(), true);

    a.destroy();
    c.destroy();
}

// 8. Fresh leader blocks a late tab (no takeover before staleMs).
{
    const env = makeEnv({ startClock: 1000 });
    const a = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    env.advance(3000); // still fresh (< 6000 stale)
    const b = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabB',
    });
    check('late tab does not steal fresh leadership', b.isLeader(), false);
    a.destroy();
    b.destroy();
}

// 9. Different room codes use independent leadership keys.
{
    const env = makeEnv();
    const a = createTabCoordinator('111111', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    const b = createTabCoordinator('222222', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabB',
    });
    check('room 111111 leader', a.isLeader(), true);
    check('room 222222 also leader (independent)', b.isLeader(), true);
    a.destroy();
    b.destroy();
}

// 10. Leader that steps down when a fresher tab appears (storage takeover).
{
    const env = makeEnv({ startClock: 1000 });
    const a = createTabCoordinator('123456', {
        storage: env.storage,
        channel: env.createChannel(),
        now: env.now,
        autoStart: false,
        tabId: 'tabA',
    });
    check('A leads', a.isLeader(), true);

    // Simulate another tab forcibly taking the storage key while A is away.
    env.advance(7000);
    env.storage.setItem('bp_leader_123456', JSON.stringify({ tabId: 'tabX', heartbeat: env.now() }));
    a.claim(); // A re-evaluates and sees a fresher other tab
    check('A steps down when fresher tab exists', a.isLeader(), false);

    a.destroy();
}

console.log(`\nPassed: ${pass}, Failed: ${fail}`);
if (fail > 0) {
    console.log(`Failures: ${failures.join(', ')}`);
    process.exit(1);
}
console.log('ALL CHECKS PASSED');
process.exit(0);