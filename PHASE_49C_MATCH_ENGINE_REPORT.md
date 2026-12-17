# Phase 4.9c — Bomb Party Match Engine & Arena: Completion Report

Date: 2026-12-17
Scope: Match initialization, server-authoritative turn engine, word submission,
timers/elimination, match completion, arena UI, polling reuse.
Status: **Implementation + automated QA complete. Ready for Phase 4.9d.**
No commit / push / branch was made (per task constraint).

---

## 1. New and changed files

### New (4.9c)
| File | Purpose |
| --- | --- |
| `app/Helpers/BombPartyClock.php` | UTC `DATETIME(3)` time helper: `now()`, `addMilliseconds()`, `addSeconds()`, `toIso()`, `isBefore()`, `isAfter()`, `secondsBetween()`, `millisecondsBetween()`, `monotonicAfter()`. Single clock format so timestamps compare as strings. |
| `app/Models/BombPartyMatchModel.php` | Match engine: start, turn scheduling, word submission, lazy timeout, elimination/placement, finish/abandon, stats, forfeit/close during match, state enrichment, poll intervals. |
| `tools/test-bomb-party-match.php` | Dedicated 4.9c automated QA suite (141 checks). |

### Changed (4.9c)
| File | Change |
| --- | --- |
| `app/Models/BombPartyRoomModel.php` | Poll lazily resolves overdue turns / match expiry; state enriched with `match`/`words`/`result`; `expireRoom()` and `closeRoom()` delegate to the match engine while playing; role-based poll intervals; time helpers delegated to `BombPartyClock`. |
| `app/Controllers/Api/BombPartyApiController.php` | `start` is now real (creates the match); new `word` endpoint; `leave`/`close` handle an in-progress match; full error-code mapping; expired-turn/match errors carry the latest state. |
| `routes/web.php` | Added `POST /api/bomb-party/rooms/{code}/word`. |
| `config/bomb_party.php` | Added `rate_limits.word_per_minute` (30) and `rate_limits.word_cooldown_seconds` (1). |
| `views/games/bomb-party.php` | Arena markup (prompt, countdown, fuse bar, turn indicator, word form, word history, player list, result block). |
| `public/assets/games/bomb-party/bomb-party-client.js` | `submitWord()` API method + `newActionId()` (32-hex `client_action_id`). |
| `public/assets/games/bomb-party/bomb-party-view.js` | `createArenaView()` (server-clock countdown, handoff/fuse phases, spectator/eliminated/result states); `hideRoom()`; lobby start hint updated. |
| `public/assets/games/bomb-party/game.js` | Arena wiring: lobby↔arena switching, word submit handler, start applies returned state, arena/result leave buttons. |
| `public/assets/games/bomb-party/game.css` | Arena styles (scoped `.bp-*`), responsive, `prefers-reduced-motion`. |
| `tools/test-bomb-party-lobby-http.php` | Updated the obsolete `MATCH_ENGINE_PENDING` start assertion to the 4.9c `PLAYERS_NOT_READY` behavior. |

---

## 2. New and changed endpoints

| Method | Path | Change |
| --- | --- | --- |
| POST | `/api/bomb-party/rooms/{code}/word` | **New.** Submit a word for the active turn. |
| POST | `/api/bomb-party/rooms/{code}/start` | Now starts a real match (host-only, 2–8 ready players). Was a guard returning `MATCH_ENGINE_PENDING`. |
| POST | `/api/bomb-party/rooms/{code}/leave` | While a match runs, this is a forfeit (elimination + next turn or finish). |
| POST | `/api/bomb-party/rooms/{code}/close` | While a match runs, the host abandons it (no winner, no stats). |
| GET | `/api/bomb-party/rooms/{code}/state` | Lazily resolves an overdue turn / expired match; adds `match`, `words`, `result`; role-based `next_poll_ms` (2000 current / 4000 waiting / 12000 spectator / 0 finished). |

### `word` request / response
Request body: `{ turn_id, word, client_action_id, _token }`.
Success `200`: `{ ok, accepted, duplicate, word, …full state… }`.
Validation failure `422`: `{ ok:false, code, error, remaining_ms }` with codes
`WORD_INVALID_FORMAT`, `WORD_MISSING_PROMPT`, `WORD_NOT_IN_DICTIONARY`, `WORD_ALREADY_USED`.
Other codes: `TURN_EXPIRED`, `MATCH_EXPIRED`, `NOT_YOUR_TURN`, `TURN_NOT_FOUND`,
`TURN_NOT_STARTED`, `ACTION_CONFLICT`, `MATCH_NOT_PLAYING`, `NOT_A_MEMBER`,
`ROOM_NOT_FOUND`, `ROOM_CLOSED`, `RATE_LIMITED`.

---

## 3. Database structure and migration

**No new migration.** Phase 4.9c uses the tables created by the 4.9a foundation
as-is: `bp_matches`, `bp_turns`, `bp_match_players`, `bp_words`, `bp_player_stats`.
`database/schema.sql` is unchanged in this phase. All writes use PDO prepared
statements and rely on the existing unique constraints
(`uq_bp_words_match_word`, `uq_bp_words_turn_player`, `uq_bp_words_player_action`,
`uq_bp_turns_match_turn`, `uq_bp_match_players_match_player`).

---

## 4. Gameplay rules applied

- **Match init:** host-only; 2–8 active ready players; atomic match + participants
  + first turn in one transaction; `bp_rooms` row is the serialization point;
  double-start rejected (`room_not_waiting`); lobby expiry checked before start.
- **Turn schedule written once at creation:** `ready_at = created_at + handoff_ms`
  (first turn uses `countdown_ms`), `bomb_deadline_at = ready_at + fuse_ms`
  (fuse `random_int(15000, 28000)`), `hard_deadline_at = bomb_deadline_at + grace`.
  `created_at` is monotonic (`max(now, prev + 1ms)`). Never re-armed by a client.
- **First player random;** later turns follow seat order, wrapping, skipping the
  eliminated.
- **Word validation (server-side, in order):** format `^[a-z]{3,32}$` → contiguous
  prompt substring → dictionary membership → per-match uniqueness. The dictionary
  is never sent to the browser.
- **Submission window:** accepted while `created_at ≤ request_time ≤ hard_deadline_at`
  (handoff submissions allowed, no extra time). After the hard deadline the server
  resolves the timeout and returns `TURN_EXPIRED`.
- **Timeout:** lazy + idempotent; `UPDATE bp_turns … WHERE id = ? AND status='active'`
  must affect exactly 1 row; only one overdue turn settled per transaction;
  `eliminated_at = turn.bomb_deadline_at`; placement = alive_count before decrement.
- **Elimination → spectator:** `bp_match_players.status='eliminated'`, room
  membership marked eliminated, eliminated players poll at spectator cadence.
- **Completion:** last player standing wins (placement 1, status `winner`);
  `bp_player_stats` updated in the same transaction (`matches_played`, `wins`,
  `eliminations`, `words_valid`, `best_placement = LEAST(COALESCE(…,255), …)`);
  room `finished` with 60-minute retention. Abandoned match (close/expiry) has no
  winner and writes no stats.
- **Forfeit:** leaving while playing eliminates the player (`reason=left`), skips
  their active turn, decrements alive count, finishes if one remains, else creates
  the next turn; host transfer when needed. An already-eliminated player leaving
  does not touch the match again.
- **`state_version`** bumps only on client-visible changes (start, turn created,
  word accepted, timeout/elimination, finish, close/expire, leave).

---

## 5. QA results per suite

| Suite | Result | Notes |
| --- | --- | --- |
| `tools/test-bomb-party-match.php` (4.9c, new) | **141 / 141 PASS** | Init guards, turn schedule, valid/invalid words, missing prompt, not-in-dictionary, duplicate word, out-of-turn, submit-without-match, true idempotency + action conflict, late submit → timeout + finish + stats, timeout idempotency, forfeit (2- and 3-player), eliminated-leave no-op, host close → abandon, match expiry, poll intervals + enriched state + no `hard_deadline_at` leak, lazy reconnect resolution, config invariants, flag. |
| `tools/test-bomb-party-lobby.php` (4.9b regression) | **69 / 69 PASS** | Confirms no regression after `BombPartyRoomModel` changes. |
| `tools/test-bomb-party-lobby-http.php` (4.9b regression) | **52 / 52 PASS** | HTTP/CSRF/guest/rate-limit/page-render flows still green; start assertion updated for 4.9c. |
| `tools/test-bomb-party-foundation.php` (4.9a) | Not re-run | Dictionary/prompts/lexicon untouched this phase; the match suite exercises `BombPartyDictionary` and asserts dictionary/prompt counts unchanged. |

Time was simulated by passing explicit `$now` values past a turn's hard deadline
(no real waiting). QA data was cleaned and verified: 0 QA players, 0 `bp_rooms`,
0 `bp_matches`, 0 `bp_match_players`, 0 orphan `bp_player_stats`; dictionary
(134,025) and prompts (18,252) unchanged; platform table counts unchanged.

---

## 6. Security and race handling

- Identity comes only from the HttpOnly guest cookie (`PlayerIdentity`); the
  browser `player_id` is never trusted. `PlayerIdentity` was not modified.
- CSRF required on every POST (`word`, `start`, `leave`, `close`).
- All gameplay decisions are server-validated; `turn_id` from the client is
  checked to belong to the active match, be active, and belong to the submitter.
- Prepared statements everywhere; no token/hash/IP/internal data is emitted
  (state exposes nicknames and public fields only; `hard_deadline_at` is never sent).
- **Lock order** `bp_rooms → bp_matches → bp_turns → bp_match_players → bp_words`;
  the `bp_rooms` row serializes every mutation.
- **Submit vs timeout race:** the deadline is re-checked under row locks; the late
  submit resolves the turn itself and returns `TURN_EXPIRED` even when the
  elimination ends the match. The fast-path pre-read is read-only (a writing
  pre-pass was removed so a finishing elimination cannot masquerade as
  `ROOM_CLOSED`).
- **Idempotency:** `client_action_id` makes retried submits return `duplicate`
  (same payload) or `ACTION_CONFLICT` (different payload); timeout resolution is
  guarded by `status='active'` so it can never double-eliminate.
- **Rate limits:** word submit 1/second (cooldown bucket) and 30/minute; start/close
  5/minute; existing lobby limits unchanged.
- Bounded deadlock retry (≤3 attempts, 50–150 ms jitter); best-effort lazy sweep
  never breaks a request.

---

## 7. Changes to 4.9a / 4.9b behavior

- **4.9a:** none. Dictionary, prompts, lexicon, and foundation tables are untouched.
- **4.9b lobby:** behavior preserved. `start` changed from a guard to a real match
  start; `leave`/`close` gained in-match handling; `state` gained match/words/result
  and lazy timeout resolution; poll intervals became role-aware during a match.
  `BombPartyRoomModel::startGuard()` is now unused by the controller (kept only for
  the 4.9b regression suite) — a cleanup candidate for 4.9d.

---

## 8. Feature flag and game row status

- `config/bomb_party.php` → `enabled` stays **`false`**.
- No `config/bomb_party.local.php` override remains (the HTTP suite removes it).
- `games` row `bomb-party` (id 10) → **`is_active = 0`**.
- No stray PHP server processes; QA data fully removed.

---

## 9. Remaining issues / blockers

- **None blocking 4.9d.**
- `startGuard()` is dead production code (regression-suite only) — remove or repurpose in 4.9d.
- Multi-player arena **browser** review was not performed: the in-app browser shares
  one guest cookie per browser, so distinct players cannot be exercised in parallel
  tabs (same limitation documented for 4.9b). Arena engine behavior is covered by
  the automated suite; a two-browser manual pass is recommended alongside 4.9d.
- Open product decisions from architecture §14 remain unresolved (loanword/dialect
  rules, profanity blocklist, category, rematch confirmation). Rematch is explicitly
  deferred to 4.9d.

---

## 10. Phase 4.9d readiness

**Ready.** The match engine, turn schedule, word validation, elimination,
completion, stats, arena UI, and polling budget are implemented and automated-tested.
4.9d can build on this for rematch, kick, multi-tab hardening, and the optional
leaderboard/global-stats integration, without reworking the core.

Stopped after 4.9c as instructed; 4.9d was not started.