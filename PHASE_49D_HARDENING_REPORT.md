# Phase 4.9d — Bomb Party Hardening, Rematch & Final Multiplayer QA: Completion Report

Date: 2026-12-17
Scope: multi-tab hardening, rematch, kick, hardening audit, browser + mobile QA,
regression of 4.9a/b/c.
Status: **Implementation + automated QA + browser QA complete. Ready for Phase 4.10.**
No commit / push / branch was made (per task constraint). Feature flag stays off.

---

## 1. New and changed files

### New (4.9d)
| File | Purpose |
| --- | --- |
| `database/migrations/2026-12-17_phase-4.9d_bomb_party_rematch.sql` | Additive, idempotent: `bp_rooms.rematch_expires_at DATETIME(3) NULL`. |
| `public/assets/games/bomb-party/bomb-party-tabs.js` | Multi-tab coordinator: leader election (localStorage heartbeat) + BroadcastChannel state sync; fail-safe; injectable deps. |
| `tools/test-bomb-party-hardening.php` | 4.9d automated QA (85 checks): rematch, kick, concurrency, reconnect, idempotency, expiry. |
| `tools/test-bomb-party-tabs.mjs` | Node harness for the tab coordinator (23 checks) with fake storage/channel/clock. |

### Changed (4.9d)
| File | Change |
| --- | --- |
| `app/Models/BombPartyMatchModel.php` | `requestRematch`, `readyForRematch` (auto-start), `startRematchLocked`, `eligiblePlayers`, `rematchPending`, `buildRematchState`; `enrichState` adds a `rematch` block. |
| `app/Models/BombPartyRoomModel.php` | `kickPlayer` (lobby-only); `nextPollMs` slow-polls finished rooms; **removed dead `startGuard()`**. |
| `app/Controllers/Api/BombPartyApiController.php` | New `rematch`, `rematchReady`, `kick` endpoints (CSRF + guest + rate limit + error mapping). |
| `app/Helpers/BombPartyConfig.php` | `poll.result_ms` added to the startup invariant check. |
| `config/bomb_party.php` | `rematch.ttl_seconds` (60), `rematch.ready_per_minute` (10), `poll.result_ms` (8000). |
| `routes/web.php` | `POST …/rematch`, `POST …/rematch/ready`, `POST …/kick`. |
| `views/games/bomb-party.php` | Rematch block in the result panel (status, countdown, request/ready buttons). |
| `public/assets/games/bomb-party/bomb-party-client.js` | `requestRematch`, `rematchReady`, `kickPlayer`; poller `pause()`/`resumeNow()`/`isPaused()` for tab coordination. |
| `public/assets/games/bomb-party/bomb-party-view.js` | `renderRematch` + rematch countdown; host-only lobby kick buttons. |
| `public/assets/games/bomb-party/game.js` | Tab-coordinator integration (leader polls, followers sync); rematch/kick actions; fixed a double-poll on room entry. |
| `public/assets/games/bomb-party/game.css` | `.bp-kick`, `.bp-rematch*` styles; reduced-motion. |
| `database/schema.sql` | `bp_rooms.rematch_expires_at` for fresh installs. |
| `docs/DATABASE.md` | Documented the new column + the per-phase additive migrations. |
| `tools/test-bomb-party-lobby.php` | Removed the obsolete `startGuard()` checks (guard now lives in the match suite). |

---

## 2. Hardening features applied

- **Rate limits (all endpoints):** create 3/min, join 10/min, state 1/s (session guard),
  ready 10/min, start/close/rematch/kick 5/min (host bucket), word 30/min + 1/s cooldown,
  rematch-ready 10/min. Verified via the HTTP suite (429 on spam) and code review.
- **CSRF:** every POST (including the three new endpoints) requires a valid token → 403.
- **Idempotency / replay:** `client_action_id` word retries; timeout resolution guarded by
  `status='active'`; rematch request refresh is idempotent; concurrent-submit and
  concurrent-timeout races proven with two real worker processes (exactly one winner).
- **Reconnect:** `findActiveMembership` + a fresh poll restore the room/match after refresh.
- **Role validation:** host-only (start/close/rematch/kick), player-only (ready/rematch-ready),
  spectator/eliminated cannot submit or rematch; kicked/left players are rejected.
- **Cross-room isolation:** kick and rematch validate membership against the *current* room.
- **No data leak:** state exposes nicknames/public fields only; `hard_deadline_at` and tokens
  are never sent.
- **Room expiry / lazy cleanup / timeout / completion:** unchanged from 4.9c and re-verified.
- **Stats consistency:** `bp_player_stats` accumulates per finished match; abandoned matches
  write no stats; rematch keeps the previous match and its stats untouched.
- **Dead code:** `BombPartyRoomModel::startGuard()` removed.

---

## 3. Rematch and kick implementation

### Rematch (readiness flow, per the task)
1. Match must be **finished** first (`match_not_finished` otherwise).
2. Host opens a rematch window (`requestRematch`): sets `rematch_expires_at = now + 60s`,
   resets every eligible player's `ready`. Re-requesting **refreshes** the window without
   resetting readiness (idempotent).
3. Eligible = room role `player`, status ≠ `left`. Needs ≥ 2 (`invalid_player_count`).
4. Each eligible player declares ready (`rematchReady`). Spectators get `not_player`.
5. When **all** eligible players are ready, the next match is created automatically in the
   same room (`startRematchLocked`): a fresh `bp_matches` + `bp_match_players` + first turn;
   room returns to `playing`; `rematch_expires_at` cleared.
6. **Expiry:** a lazy check treats a past `rematch_expires_at` as "not pending"; the window
   can be reopened afterwards.
7. **Previous match untouched:** the old `bp_matches`/`bp_turns`/`bp_words`/`bp_match_players`
   and its `bp_player_stats` contribution are never modified. The new match adds its own
   stats increment when it finishes.
8. Double-rematch / duplicate requests are rejected once the room is `playing` again.

### Kick (lobby-only, per architecture §6)
- Host-only; the host **cannot kick themselves** (`cannot_kick_host`).
- Lobby (`waiting`) only; during a match it returns `ROOM_NOT_WAITING` (a match player
  leaves via forfeit instead — the agreed rule).
- The kicked player's membership row is deleted: the seat is freed and they can no longer
  act (poll/ready return `not_member`). Row locks make kick vs join/submit races safe.

---

## 4. Automated QA results

| Suite | Result |
| --- | --- |
| `test-bomb-party-foundation.php` (4.9a) | **65 / 65 PASS** |
| `test-bomb-party-lobby.php` (4.9b) | **66 / 66 PASS** |
| `test-bomb-party-lobby-http.php` (4.9b) | **52 / 52 PASS** |
| `test-bomb-party-match.php` (4.9c) | **141 / 141 PASS** |
| `test-bomb-party-hardening.php` (4.9d) | **85 / 85 PASS** |
| `test-bomb-party-tabs.mjs` (4.9d JS) | **23 / 23 PASS** |
| **Total** | **432 / 432 PASS** |

The hardening suite covers: rematch open/refresh/auto-start/expiry/reopen, eligibility and
`invalid_player_count`, spectator/`not_player`, previous-match immutability, separate stats;
kick host-only / no-self / lobby-only / membership-removed / seat-reuse / kick-during-match;
**concurrent submit and concurrent timeout via two real PHP worker processes** (exactly one
winner, one word, one elimination); reconnect; word-retry idempotency; config invariants.

The tabs harness covers: disabled fallback (no BroadcastChannel/localStorage → everyone
polls), single-tab leadership, two-tab leader/follower, follower silent on broadcast, state
broadcast delivery, leader-close takeover, stale-leader takeover, fresh-leader protection,
per-room key isolation, and step-down on a fresher tab.

---

## 5. Real-browser multiplayer QA

Performed against Apache (`http://localhost/playground/...`) with the flag temporarily on.
The in-app browser is a single Chromium whose tabs **share one guest cookie**, so two truly
distinct players cannot run in parallel tabs (the same limitation documented for 4.9b). To
exercise real two-player state, a host browser session was paired with a second player seeded
through the server model (a shadow player), and the browser observed the live server state.

Verified in the browser (all with **0 console errors**):
1. Page loads, lobby renders, create room → 6-digit code.
2. Two players in the lobby; **kick button visible to the host only, never for self**.
3. Host starts the match → arena renders (prompt, server-clock countdown, fuse bar, turn
   indicator, player badges, word history).
4. **Word submission**: typed a valid word → "Accepted" success feedback, input cleared,
   turn advanced to the next player, word added to history.
5. **Timeout / elimination / lazy resolution**: the shadow player's turn burned out and was
   resolved by a poll; the player shows "Out #2".
6. **Last player standing / finish**: "You win!" result with winner placement.
7. **Rematch**: host opened the window (countdown "59s", "0/2 players ready"), toggled
   "I'm Ready" (→ "1/2", "Cancel Ready"), and a second ready triggered **auto-start** of a
   new match in the same room.
8. **Rematch expiry**: a ready after the 60s window returned 409 (correct).
9. **Reconnect / multi-tab**: reload restores the room; the tab coordinator prevents
   double-polling (verified: 1 state request per interval after a fix).
10. **Polling stops when unneeded**: hidden tab pauses; closed/abandoned rooms stop.

A word-submission turn was forced onto the host for the UI test (the random first player was
the shadow player otherwise); the submission logic itself is covered by the automated suite.

---

## 6. Responsive / mobile QA

Tested at a **737px** viewport (the in-app browser width, matching the 4.9b review width):
- **No horizontal overflow** (`scrollWidth - clientWidth = 0`).
- The `(max-width: 760px)` breakpoint is active; the arena form row stacks to `column`.
- Single-column lobby/arena, side panel reorders, room code scales.
- `prefers-reduced-motion` rules present (fuse bar / kick transitions disabled).
- A full-page mobile screenshot was captured showing the result, rematch option, word
  history and player statuses rendering cleanly.

---

## 7. Regression results

- 4.9a foundation, 4.9b lobby (model + HTTP), and 4.9c match suites all pass after the 4.9d
  changes (see table above). The lobby suite dropped 3 obsolete `startGuard()` checks
  (69 → 66); the match and hardening suites had their finished-room polling assertions
  updated for the new `result_ms` behaviour.
- Single-player games, score submission, `play_nonce`, reviews, leaderboard/profile/admin
  were not touched; platform table counts are unchanged in every suite.

---

## 8. Database condition and cleanup

- One additive migration applied locally and verified idempotent (run twice).
- After QA the database is clean: **0** `bp_rooms`, `bp_room_players`, `bp_matches`,
  `bp_turns`, `bp_words`, `bp_match_players`, `bp_player_stats`, and **0** QA players.
- `bp_dictionary` (134,025) and `bp_prompts` (18,252) unchanged; platform tables unchanged.
- The temporary browser seed script and the local flag override were deleted; no stray PHP
  server processes remain.

---

## 9. Feature flag and game row status

- `config/bomb_party.php` → `enabled` stays **`false`**; no `bomb_party.local.php` override.
- `games` row `bomb-party` (id 10) → **`is_active = 0`**.
- Nothing was enabled for production. Real-hosting measurement remains a separate task
  (`docs/BOMB_PARTY_HOSTING_MEASUREMENT.md`); production capacity is **not** claimed proven.

---

## 10. Remaining InfinityFree risks

- **Polling budget change:** a finished room now slow-polls at `poll.result_ms` (8s) instead
  of stopping, so a rematch request is noticed while the result is on screen (architecture
  §8.1 allows polling "unless the user is viewing result/rematch"). This adds hits per player
  while the result is visible; the design budget in the hosting doc must be **re-measured**
  after this change. The interval is config-tunable and polling still stops on tab hide/leave.
- No WebSocket/SSE/cron/Node/VPS/external realtime is used; everything is request-based PHP +
  MySQL + static assets, within the free-tier constraints.
- Entry-process and MySQL-overload behaviour under concurrent rooms still requires the
  separate on-host measurement before enabling.

---

## 11. Phase 4.10 readiness

**Ready.** The match engine, lobby, rematch, kick, multi-tab coordination, hardening and
polling budget are implemented and covered by 432 automated checks plus browser/mobile QA.
Phase 4.10 (Final Integration & QA) can proceed with: full single-player regression,
cross-browser testing, production migration + seed, low-cap flag enablement with hit/entry
monitoring, and the doc updates (PRD/roadmap were intentionally left untouched here per the
4.9d constraint).

Stopped after 4.9d as instructed; 4.10 was not started.