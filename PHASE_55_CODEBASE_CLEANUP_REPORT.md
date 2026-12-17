# Phase 5.5 — Codebase Cleanup: Audit, Safe Cleanup, Targeted QA & Report

Date: 2026-12-17
Scope: audit the codebase for consistency, remove genuinely dead code, align documentation
with the implementation, and run targeted QA. **Cleanup only — no new features, no redesign,
no gameplay/scoring/PlayerIdentity/AdminAuth/Bomb Party-engine changes.**
No commit, push, deploy, or branch was made.

---

## 1. Executive summary

- The codebase was already in strong shape: **no temporary, backup, or debug files** exist,
  migrations are additive and consistent, and the structure is organized.
- **Seven provably-dead symbols were removed** (6 PHP methods + 1 JS export), each verified
  unused by repo-wide word-boundary reference searches before deletion. Removal is
  behavior-preserving; `insertScoreOnce`, the leaderboard summaries, the DOM helpers,
  `BombPartyClock::isBefore`, `RateLimiter::consume`, and `BombPartyDictionary::validateAnswer`
  are all intact.
- **Duplicate code was deliberately NOT consolidated.** The rate limiters, Bomb Party
  transaction/retry helpers, `clientIp()`, and JSON/CSRF extraction are duplicated across
  files, but they live in security-critical, already-verified paths with micro-differences;
  consolidating them is high-risk/low-benefit. They are reported, not changed.
- **Documentation was aligned** with the implementation: stale "match engine pending /
  not implemented / planned after 4.9" status lines were corrected in five docs. Roadmap
  *sequence and phase definitions were not changed* — only status markers.
- **Targeted QA passed:** PHP lint clean on all changed files, `dom.js` syntax OK, Bomb
  Party suites **380/380**, and an application smoke test (home, catalog, game detail/play,
  leaderboard, categories, profile, history, admin login) all **200 clean** with Bomb Party
  still **404** (gated).
- Bomb Party remains gated: `bomb_party.enabled = false`, game row `is_active = 0`, no QA
  data left behind.

**Counts:** ~120 source files examined (structure scan + repo-wide reference searches);
**11 files changed** (6 code + 5 docs); **0 files deleted**; **~10 candidate groups retained**
with documented reasons.

---

## 2. Baseline repository

- Branch `main`, HEAD `e259006` ("G1-G5"), 39 uncommitted paths (the cumulative, never-committed
  4.9a–5.4 work). Nothing was committed or pushed during 5.5.
- Prior phases: 4.10 APPROVED, 5.2 VERIFIED 13/13, 5.4 VERIFIED 15/15 — all concluded with no
  code changes.
- Top-level layout: `app/ config/ database/ docs/ games/ public/ routes/ tools/ views/` plus
  `.gitignore`, `.htaccess`, `AGENTS.md`, `index.php`, and six historical `PHASE_*.md` reports.

---

## 3. Project structure audit results

- **Temporary/backup/debug files:** none. Scans for `*.bak`, `*.old`, `*.orig`, `*.tmp`,
  `*.temp`, `*~`, `*.log`, `*.swp`, `*.save`, `*backup*`, `*.disabled`, `*.deprecated` and
  name patterns `debug|temp|tmp|probe|scratch|draft` returned nothing except the legitimate
  `tools/test-bomb-party-*` suites (test runners — retained).
- **Config:** clean. Only `database.local.php` (gitignored, expected) and
  `admin-setup.example.php` (template) are present beyond the shared configs.
- **Games:** `games/` and `public/assets/games/` each hold the six single-player games plus
  `bomb-party`; `games/.htaccess` blocks direct web access (security — retained).
- **Database/migrations:** five additive migrations (4.8, 5.1, 4.9a, 4.9b, 4.9d); the nine
  `bp_*` tables in `schema.sql` match the live database; no orphan or destructive migration.
- **JS:** `core/` (app, dom, game-bridge, motion), `components/` (navbar, player-identity,
  ui), `pages/` (admin, catalog, game-reviews, home, player) — all referenced.

---

## 4. Files deleted

**None.** No file was removed. The redundant `.gitkeep` placeholders in the six single-player
game directories were also retained (see §7) — deleting them is harmless but pointless churn.

---

## 5. Files changed

### Code (6) — dead-code removal only, behavior-preserving
| File | Change | Verification |
| --- | --- | --- |
| `app/Models/ScoreModel.php` | Removed unused `insertScore()` (pre–Phase 5.1 leftover; `insertScoreOnce()` inlines its own INSERT and is the only used path) | `insertScore\b` (word-boundary) → definition only; `insertScoreOnce` intact |
| `app/Models/LeaderboardModel.php` | Removed unused `countGlobalRankedPlayers()` and `countGameRankedPlayers()` (the `getGlobalSummary`/`getGameSummary` methods compute the same counts inline) | repo-wide search → definitions only |
| `app/Helpers/BombPartyClock.php` | Removed unused `isAfter()` (its mirror `isBefore()` is used) | `->isAfter(` / `BombPartyClock::isAfter` → zero callers |
| `app/Helpers/RateLimiter.php` | Removed unused `release()` (`ScoreApiController` has its own private `releaseRateSlot`; the Bomb Party API uses `consume`/`clearBuckets`) | `RateLimiter::release` / `->release(` → zero callers |
| `app/Helpers/BombPartyDictionary.php` | Removed unused `getActivePrompt()` (`BombPartyMatchModel::selectPrompt` queries `bp_prompts` directly; dependency `getPrompt()` is still used by the foundation test) | repo-wide search → definition only |
| `public/assets/js/core/dom.js` | Removed unused `delegate()` export (no module imports it; only `qs`/`qsa`/`on` are imported anywhere) | all JS importers inspected → none reference `delegate` |

### Documentation (5) — status alignment only
`docs/BOMB_PARTY_ARCHITECTURE.md`, `docs/PRD.md`, `docs/GAME_DEVELOPMENT.md`,
`docs/DEVELOPMENT.md`, `docs/DATABASE.md` (details in §8).

---

## 6. Code consolidated

**None.** Duplicate clusters were identified and intentionally left in place (see §7). No
consolidation was performed in this phase because every cluster sits in a security-critical or
already-verified path where unification carries regression risk disproportionate to the benefit.

---

## 7. Candidates retained (with reasons)

| Candidate | Why retained |
| --- | --- |
| File-based rate limiters (4 implementations: `RateLimiter`, `ScoreApiController`, `ReviewController`, `AdminAuth`) | Security-critical, independently verified, with intentional micro-differences (slot counting vs attempt counting, cooldown ordering). `ReviewController`'s docblock states it mirrors the score limiter "without modifying the verified ScoreApiController". Consolidation risk > benefit. |
| Bomb Party private helpers duplicated between `BombPartyRoomModel` and `BombPartyMatchModel` (`transferHost`, `bumpStateVersion`, `isDuplicateKey`, `isDeadlock`, `transaction`, `lockRoomByCode`) | The transaction/deadlock-retry loop is the core of the verified 4.9c match engine; a shared trait/base class would alter both models' execution paths. |
| `clientIp()` in 4 places; JSON/CSRF extraction in 2 API controllers | Small, deliberate divergences in error handling; touching them risks the verified request paths. |
| Game-entry loader closure duplicated in `GameController::play()` and `BombPartyController::play()` | Minor; extracting a shared helper would touch two verified controllers for little gain. |
| `GameController::play()` multiplayer fallback | Unreachable for current games (Bomb Party uses its exact route) but a harmless, documented defensive branch. Removing it changes a core controller for no functional benefit. |
| JS shell helpers (`getBaseUrl`/`getCsrfToken`) duplicated in `player-identity.js` and `game-bridge.js` | Tiny, stable, and keeping the two bundles independent avoids a shared-module coupling. |
| Nickname validation mirrored client (JS) / server (PHP) | Intentional dual implementation with identical rules; both are required. |
| `.gitkeep` in the six single-player game directories | Redundant (directories are tracked via `index.php`) but harmless and conventional; deleting is pointless churn. |
| Six root `PHASE_*.md` reports | Historical phase records / documentation, not clutter. |
| `config/app.php` `vendor.gsap_version` / `phaser_version` | Informational config values; harmless. |

---

## 8. Documentation updated

Stale implementation-status statements were corrected (roadmap **sequence and phase
definitions were not changed** — only status markers, and the feature-flag-off notes were
preserved everywhere):

- `docs/BOMB_PARTY_ARCHITECTURE.md`: header Status/Phase/Last-updated/Validation-result and the
  §1.2 "no implementation" note now state the design is implemented through 4.9a–4.9d while the
  flag stays `false` pending QA/hosting measurement. The design spec body is unchanged.
- `docs/PRD.md`: §4.9 heading "Match Engine Pending" → "Implemented, Gated"; the §"belum
  diterapkan / akan ditambahkan" paragraph now reflects the implemented schema + migrations.
- `docs/GAME_DEVELOPMENT.md`: both Bomb Party headings "Match Engine Pending" → "Implemented, Gated".
- `docs/DEVELOPMENT.md`: roadmap-status header (4.9a–4.9d implemented, 4.10 approved), the Phase
  4 status table (4.9 row and 4.10 row), the Phase 5 scope note (5.2/5.4 complete), and the
  database-notes paragraph (4.9c/4.9d built).
- `docs/DATABASE.md`: the §9 deployment checklist now lists the 4.9d rematch migration alongside
  4.8/5.1/4.9a/4.9b (it was already correctly listed in §3.10).

A final repo-wide search for the stale phrases ("Match Engine Pending", "No Bomb Party code,
schema", "4.9c dan hardening 4.9d belum", "Direncanakan setelah 4.9", etc.) returns **none**.

---

## 9. Database and migration review

- No schema, migration, index, or data change was made. No destructive migration; `schema.sql`
  was not re-imported.
- The five migrations are additive and idempotent; `schema.sql` matches the live `playground_db`
  (nine `bp_*` tables, `bp_rooms.rematch_expires_at`, `bp_room_players.ready`).
- Live database after QA: **0** `bp_rooms` and no QA rows; pre-existing user data untouched.

---

## 10. Targeted QA results

Strategy: files not changed were not re-tested; changed dependencies were tested.

| Check | Result |
| --- | --- |
| PHP lint — `ScoreModel`, `LeaderboardModel`, `BombPartyClock`, `RateLimiter`, `BombPartyDictionary` | 0 errors |
| JS syntax — `dom.js` (`node --check`) | OK |
| Dangling-reference re-check for the 7 removed symbols | 0 references each; kept symbols intact |
| Bomb Party suites (changed helper dependency) — foundation 65, lobby 66, match 141, hardening 85, tabs 23 | **380 / 380 PASS** |
| App smoke — `/`, `/games`, `/games/dungeon-escape`, `/games/dungeon-escape/play` (loads `game-bridge.js`), `/leaderboard`, `/categories`, `/profile`, `/history`, `/admin/login` | all **200 clean** (no PHP errors) |
| Bomb Party gating — `/games/bomb-party`, `/games/bomb-party/play` | **404** (flag off, row inactive) |

The Lobby HTTP suite was skipped: the API controller and routes were not changed, and the
removed `RateLimiter::release()` was never used by the controller. Full gameplay regression of
the six single-player games was not forced (their modules and dependencies are unchanged); the
shared `dom.js` change only removed an unused export that no module imports.

QA data: none created beyond the test suites' own isolated rows, which self-clean. No user
data was touched.

---

## 11. Regression risk assessment

- **Removed dead code:** zero behavioral risk — each symbol had no callers; lint + the Bomb
  Party suites + the app smoke test confirm integrity.
- **`dom.js`:** zero risk — only an unused export was removed; `qs`/`qsa`/`on` (the only
  imported symbols) are untouched, and the game-play page still loads the Game Bridge.
- **Documentation:** zero runtime impact.
- **Overall regression risk: negligible.** No verified feature was modified; the changes are
  deletions of unreachable code and doc status corrections.

---

## 12. Known limitations

1. **Duplicate code remains** by design (see §7). It is a maintenance observation, not a
   defect; consolidating it is deferred to a future refactor with full re-testing if ever pursued.
2. **`GameController::play()` multiplayer fallback** remains as harmless dead-ish code (see §7).
3. The `POST /player/identity` rate-limit recommendation from Phase 5.2 stays on the backlog
   (explicitly not actioned in 5.5, per the task).
4. Real-hosting (InfinityFree) measurement remains a separate, pending task; production capacity
   is still not proven.

---

## 13. Phase 5.5 readiness status

**COMPLETE.** The audit found a clean, well-organized codebase. Safe cleanup was performed
(7 dead symbols removed, 5 docs aligned), risky/low-benefit candidates were retained with
reasons, targeted QA passed (380/380 Bomb Party + app smoke + lint), no verified feature was
broken, no user data was lost, and Bomb Party remains gated. The repository is ready for
**Phase 6 (Testing and Optimization)**.

Stopped after Phase 5.5 as instructed; Phases 6–9 were not started, and no deployment, commit,
push, or branch was made.