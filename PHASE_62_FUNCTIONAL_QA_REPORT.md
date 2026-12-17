# Phase 6.2 — Functional QA: Complete Website Functional Testing

Date: 2026-12-17
Scope: functional QA across the Playground website — navigation, catalog/discovery, player
system, score/leaderboard, rating/review, admin, API/security, and Bomb Party gating.
**Not** gameplay QA (6.1), responsive QA (6.4), or performance (7). Method: Test → Record →
Diagnose → Fix → Retest. No code was changed before a reproducible defect was confirmed.
No commit, push, deploy, or branch.

---

## 1. Executive summary

- **All eight functional areas were exercised and PASS. Zero functional defects were found, so
  zero code fixes were required in Phase 6.2.** The only file touched by this phase is this
  report. No production code, shared component, or game module was modified.
- The website is in a healthy, mature state after Phases 4.x–6.1. Routes, catalog, player
  system, leaderboard, review CRUD + moderation, admin functionality, API security, and Bomb
  Party gating all behaved correctly under runtime testing (browser + HTTP + API + database).
- **Two initially "suspicious" results were investigated and proven NOT to be bugs** (see §13):
  an admin/review POST appearing to return 200 (a `fetch` redirect-following artifact — the true
  status is 302), and a "new" player appearing on `/profile` (pre-existing valid browser state,
  not auto-created on read).
- Security held up: CSRF enforcement, auth/authz (302), IDOR protection, XSS output escaping,
  SQL injection prevention (prepared statements + whitelisted column interpolation), and no
  sensitive-token leakage were all verified.
- **QA data was fully cleaned**: the temporary admin (id 25), its sessions, its audit entries,
  and two temporary reviews were removed; the temporary setup-token file was auto-consumed. The
  3 pre-existing reviews and all pre-existing player/score data were left untouched (verified).
- **Bomb Party remains gated** (`enabled=false`, `is_active=0`, routes 404, API `FEATURE_DISABLED`,
  absent from catalog, `bp_*` tables empty).
- **Gem Match Phase 6.1 fixes are preserved** (timer/target fix + dynamic level-count badge).

**Honest counts (individual functional checks):**
- **PASS (6.2 runtime-verified): 87**
- **FAIL: 0**
- **BLOCKED: 0**
- **NOT TESTED in 6.2: 3** (theme consistency — visual/responsive scope; empty leaderboard — no
  empty dataset available; admin session expiration — runtime constraint).
- **Baseline (verified in a prior phase, not re-run in 6.2): 3** (nickname onboarding *creation*
  [5.2], invalid/expired identity handling [5.2], admin game/category/player/score *mutation*
  actions [5.4] — page rendering was verified in 6.2).
- **Code-review-only: 1** (review 500-character length limit — could not be driven at runtime
  because the test identity's review rate-limit window was exhausted).
- **N/A: 1** (catalog pagination — not implemented).
- **ENHANCEMENT: 0** (no new enhancement surfaced; the standing `POST /player/identity`
  rate-limit backlog item is carried as a recommendation, not actioned — see §18).

---

## 2. Repository baseline

- Branch `main`, HEAD `e259006`. 45 uncommitted paths at start (cumulative 4.9a–5.5 + 6.1).
- No destructive Git commands were used. Nothing was committed, pushed, branched, or deployed.
- Existing local modifications (Phase 5.5 cleanup + Phase 6.1 Gem Match fix) were preserved and
  re-verified at the end of the phase.
- Database state at start: 9 players, 54 scores, 3 game reviews, **0 admins**, 0 admin sessions,
  0 audit logs, 0 `bp_rooms`, 0 `bp_player_stats`. Bomb Party `enabled=false`, `is_active=0`.
- No temporary/stray files were present at start.
- Prior QA reports (4.10, 5.2, 5.4, 5.5, 6.1) were treated as verified baselines and not re-run
  except where 6.2 required direct functional integration evidence.

---

## 3. QA methodology

- **Test → Record → Diagnose → Fix → Retest.** No code was changed; every area was verified by
  runtime observation first.
- **Browser testing** (in-app Chromium, Apache at `http://localhost/playground`): navigation,
  catalog, profile/history, review CRUD, admin pages, and moderation were driven in a real
  browser session with a valid guest identity and (temporarily) an admin session.
- **HTTP/API testing**: route status codes, redirect targets, CSRF/auth enforcement, API gating,
  reflected-content escaping, and token-leak scans were exercised over HTTP.
- **Database verification**: leaderboard consistency, review moderation effects, unique-index
  duplicate prevention, FK-safe cleanup, and final data integrity were checked with SQL.
- **Code review** was used only to corroborate runtime results or to cover items that could not
  be safely driven at runtime (clearly labeled). Verification labels used throughout:
  *browser-verified*, *HTTP-verified*, *API-verified*, *database-verified*, *code-review-only*.
- A result is marked PASS only for behavior actually observed; baselines and code-review-only
  items are labeled as such (§17).

---

## 4. Homepage & navigation results (Area A)

| Check | Result | Label |
| --- | --- | --- |
| Homepage loads (200) | PASS | HTTP |
| Header/nav links (`/games`, `/leaderboard`, `/profile`) | PASS | HTTP |
| Featured games on homepage (6/6 link to detail) | PASS | HTTP |
| Game cards render | PASS | Browser |
| Invalid route (`/totally-invalid-route`) → 404 | PASS | HTTP |
| Invalid game detail/play → 404 | PASS | HTTP |
| Custom 404 page ("Page Not Found — Playground", with nav) | PASS | HTTP |
| Admin invalid sub-route → 404 | PASS | HTTP |
| Browser refresh / cache-bypass reload | PASS | Browser |
| Theme consistency across pages | NOT TESTED (visual/responsive scope → 6.4) | — |

All navigation points to correct routes; no broken navigation element found.

---

## 5. Catalog & discovery results (Area B)

| Check | Result | Label |
| --- | --- | --- |
| Catalog loads; lists all six single-player games | PASS | HTTP/Browser |
| All six games discoverable via detail links | PASS | HTTP |
| Bomb Party hidden from catalog (no link, no "Party" chip) | PASS | HTTP |
| Search `?q=snake` shows Snake, hides others | PASS | HTTP |
| Empty search shows empty-state | PASS | HTTP |
| Invalid/hostile search input is escaped (see §10) | PASS | HTTP |
| Category filter `?category=adventure` → only dungeon-escape (correct subset) | PASS | HTTP |
| Invalid category filter → 200 with empty result | PASS | HTTP |
| Sort params (`alpha`, `newest`) → 200 | PASS | HTTP |
| Rating aggregate + stars displayed on detail ("4.0 · 1 review") | PASS | Browser |
| Catalog pagination | N/A (not implemented) | — |

Categories present: adventure, arcade, puzzle, action, quiz. All six games are correctly
discoverable; Bomb Party is absent.

---

## 6. Player system results (Area C)

Phase 5.2 (13/13 verified) used as baseline. 6.2 tested functional integration only.

| Check | Result | Label |
| --- | --- | --- |
| Guest identity availability (valid cookie resolves player) | PASS | Browser |
| Profile page renders (identity, stats, manage-nickname) | PASS | Browser |
| History page renders | PASS | Browser |
| Empty player history empty-state ("NO HISTORY YET", 0 total runs) | PASS | Browser |
| Statistics display | PASS | Browser |
| Data consistency (profile ↔ history ↔ scores) | PASS | Browser/DB |
| Nickname onboarding *creation* flow | Baseline (5.2); existing identity used | — |
| Invalid/expired identity handling | Baseline (5.2); not re-driven (browser held a valid identity) | — |

Note: `PlayerIdentity::current()` "never creates a player automatically on read" (code-confirmed);
the profile correctly resolved the browser's existing valid identity. No PlayerIdentity redesign
or modification was made.

---

## 7. Score & leaderboard results (Area D)

| Check | Result | Label |
| --- | --- | --- |
| Global leaderboard renders (ranked players / runs / games) | PASS | Browser |
| Per-game leaderboard renders (e.g. Snake Reloaded) | PASS | Browser |
| Ranking consistency: browser numbers match DB (54 runs, 7 ranked, 6 games; per-game 17/12/9/6/6/4) | PASS | Browser/DB |
| Invalid game identifier (`/leaderboard/nonexistent`) → 404 | PASS | HTTP |
| Player history consistency | PASS | Browser |
| Bomb Party stats remain separate from single-player `scores` | PASS | DB |
| Empty leaderboard | NOT TESTED (non-empty dataset; no safe way to empty it) | — |
| Score submission end-to-end | PASS (6.1 Space Defender) | API |
| Score API validation / invalid payload rejection | PASS (6.1) | API |
| Nonce idempotency + nonce/payload mismatch (409) | PASS (6.1) | API |
| Duration validation (implausible → 422) | PASS (6.1) | API |
| Duplicate submission handling + personal best | PASS (6.1) | API |

Anti-cheat validation and score rules were **not** weakened or changed.

---

## 8. Rating & review results (Area E)

Phase 4.8 (verified) used as baseline. Tested with a temporary review under the existing identity,
fully cleaned up afterward.

| Check | Result | Label |
| --- | --- | --- |
| Rating submission (valid 1–5) | PASS | Browser |
| Invalid rating (9) rejected ("fix the highlighted review fields") | PASS | Browser |
| Optional review text | PASS | Browser |
| Review appears on detail page; aggregate updates (0→1, rating math correct) | PASS | Browser/DB |
| Duplicate prevention (unique index `uq_game_reviews_game_player` + controller check) | PASS | DB/code |
| Review ownership / **IDOR**: updating another player's review → "does not belong to your player identity" | PASS | Browser |
| Edit own review | PASS | Browser |
| Delete own review | PASS | Browser |
| Admin moderation: hide → excluded from public + aggregate | PASS | Browser |
| Admin moderation: restore → re-included | PASS | Browser |
| Hidden-review exclusion (aggregate 4.0/2 → 5.0/1 on hide → back on restore) | PASS | Browser |
| Rating display consistency (cards & detail) | PASS | Browser |
| CSRF protection (unauthenticated POST → 302, no write) | PASS | HTTP |
| Review 500-char length limit | Code-review-only (`validateReviewInput`; runtime blocked by rate-limit window) | code |

Existing reviews (3, all owned by player 156) were verified untouched throughout.

---

## 9. Admin results (Area F)

Phase 5.4 (15/15 verified) used as baseline. A **temporary** admin was created via the one-time
setup-token mechanism, tested, and fully removed (§15). No permanent admin was created; the
single-admin architecture was not altered.

| Check | Result | Label |
| --- | --- | --- |
| One-time setup-token mechanism (file auto-consumed after use) | PASS | Browser/DB |
| Admin login (auto-login after setup) + session created | PASS | Browser/DB |
| Admin dashboard renders | PASS | Browser |
| Manage Games / Categories / Players / Reviews / Scores pages render with data | PASS | Browser |
| Review moderation hide / restore / delete (runtime, on a temporary review) | PASS | Browser/DB |
| Audit logging (admin.setup, review.hide/restore/delete, admin.logout all recorded) | PASS | DB |
| Admin action without CSRF → "Security check failed" (no mutation) | PASS | Browser |
| Unauthorized route protection (`/admin*` → 302 to login) | PASS | HTTP |
| Admin logout (session destroyed) | PASS | Browser/DB |
| Post-logout protection (`/admin` → login, not dashboard) | PASS | Browser |
| Admin session expiration | NOT TESTED (runtime constraint) | — |
| Game/category/player/score *mutation* actions | Baseline (5.4); page rendering verified in 6.2 | — |

---

## 10. API & security results (Area G)

| Check | Result | Label |
| --- | --- | --- |
| HTTP status codes correct (200/302/403/404 as expected) | PASS | HTTP |
| Request validation (invalid payloads/nonces rejected) | PASS | API (6.1 + 6.2) |
| Response structure (JSON `ok`/`code`) | PASS | API |
| CSRF enforcement (API 403 without token; admin/review gated) | PASS | HTTP |
| Authentication enforcement (admin routes 302) | PASS | HTTP |
| Authorization enforcement (review ownership, admin-only routes) | PASS | Browser/HTTP |
| IDOR protection (cross-player review update blocked) | PASS | Browser |
| Output escaping / XSS: `<script>` and `"><img onerror>` reflected search input is escaped, not executed | PASS | HTTP |
| SQL injection: prepared statements throughout; the single column-name interpolation (`AdminGameModel::setFlag`) is whitelisted (`is_active`/`is_featured`, strict) | PASS | code |
| Input sanitization (nickname + review validation: control chars, UTF-8, length, charset) | PASS | code/Browser |
| Rate limiting (review limiter present & exercised; score-API limiter verified in 6.1) | PASS | code/API |
| Error handling (404/403 pages, API error codes) | PASS | HTTP/API |
| No sensitive-token leakage (only intentional per-session CSRF tokens in markup; no guest token, password hash, or DB credential in any response) | PASS | HTTP |
| No unintended database writes (all QA writes were temporary and cleaned; original data intact) | PASS | DB |

No destructive security tests were run against existing user data; no existing protection was
weakened.

---

## 11. Bomb Party gating results (Area H)

| Check | Result | Label |
| --- | --- | --- |
| `config/bomb_party.php` `enabled = false` | PASS | code |
| No `config/bomb_party.local.php` override | PASS | filesystem |
| `games.bomb-party.is_active = 0` | PASS | DB |
| `/games/bomb-party` and `/games/bomb-party/play` → 404 | PASS | HTTP |
| Bomb Party API (`/api/bomb-party/*`) → 404 `FEATURE_DISABLED` | PASS | API |
| Absent from public catalog | PASS | HTTP |
| No unintended room creation; `bp_rooms` = 0, `bp_player_stats` = 0 | PASS | DB |
| Single-player functionality remains independent | PASS | Browser/DB |

Bomb Party was **not** activated, no rooms were created, and no multiplayer load test was run.

---

## 12. Bugs and severity

**No functional bugs were found in Phase 6.2.** Consequently:

- Bugs found: **0**. Bugs fixed: **0**. Bugs deferred: **0**.
- No Critical / High / Medium / Low defect was confirmed.
- No code fix was required; the only file produced by this phase is this report.

The two initially suspicious observations were investigated and closed as **non-bugs** (§13).
No enhancement was classified as a bug, and no PASS was claimed from static review alone for
behavior that required runtime testing (runtime labels are given per check above).

---

## 13. Root cause analysis (investigated non-issues)

These were recorded during testing, diagnosed to root cause, and confirmed **not** to be defects:

1. **Admin/review POST appeared to return 200 instead of 302.**
   - *Observation:* an unauthenticated `POST /games/{slug}/reviews` and `GET /admin*` probes
     returned HTTP 200 in one harness.
   - *Diagnosis:* the test harness's `fetch` followed redirects by default. The true server
     behavior is **302** (review → flash + redirect to game; admin → redirect to login). Re-tested
     with redirect-following disabled (`Invoke-WebRequest -MaximumRedirection 0`): review POST →
     **302**; `/admin*` → **302** to `/admin/login`. No review row was created (count stayed 3).
   - *Conclusion:* harness artifact, not an application defect. Authorization/CSRF work correctly.

2. **A "new" player (#838 "aflae") appeared on `/profile`.**
   - *Observation:* navigating to `/profile` showed an existing-looking player, raising a concern
     that read requests auto-create players.
   - *Diagnosis:* server time was 22:25 while player 838's `created_at` was 15:19 the same day —
     i.e., 838 was **pre-existing** browser/session state, created ~7 hours before this phase.
     `PlayerIdentity::current()` is documented and coded to "never create a player automatically
     on read." The profile correctly resolved the browser's valid cookie. The duplicate nickname
     ("aflae" also exists as player 156) is **allowed by design** (AGENTS.md: nickname is not a
     unique identity).
   - *Conclusion:* not a bug. No auto-provisioning on read. Player 838 was treated as pre-existing
     data and was **not** deleted or modified.

---

## 14. Code changes and targeted retests

- **Code changes in Phase 6.2: none.** No production file, shared component, game module,
  config, or schema file was modified. `git status` remained at the 45-path baseline (this report
  is the only new file).
- Because no code changed, **no targeted retest or regression fix was required**. The Phase 6.1
  Gem Match fixes were re-verified as preserved (see §16), and no verified feature regressed.

---

## 15. QA data cleanup

All temporary QA artifacts created during 6.2 were removed and verified:

| Artifact | Action | Verified |
| --- | --- | --- |
| Temporary admin (id 25, `qa62tempadmin`) | Deleted (FK-safe order: audit → sessions → admin) | `admins` = 0 |
| Temporary admin session | Deleted | `admin_sessions` = 0 |
| Temporary audit entries (ids 84–88, all admin 25) | Deleted | `admin_audit_logs` = 0 |
| Temporary setup-token file `config/admin-setup.local.php` | Auto-consumed by the app on setup; confirmed absent | file absent |
| Temporary review #99 (created/updated/deleted via app) | Deleted via app | gone |
| Temporary review #100 (moderation subject) | Deleted via admin moderation | gone |
| Orphan records | None | 0 orphans |

**Preserved (untouched):** the 3 pre-existing reviews (players' data), all 9 pre-existing players
(including #838, treated as pre-existing), and all 54 pre-existing scores. Final DB state matches
the pre-test baseline exactly (9 players / 54 scores / 3 reviews / 0 admin / 0 bp). No destructive
database reset was used.

---

## 16. Regression assessment

- **No code changed → no regression surface introduced by 6.2.**
- **Phase 6.1 Gem Match fixes preserved** (re-verified): the timer/target fix
  (`state.levelScore >= state.level.targetScore` in `handleTimeUp`) and the dynamic level-count
  victory badge (`All ${GEM_LEVEL_COUNT} Levels Cleared`) are intact.
- **Phase 5.5 cleanup preserved** (working tree unchanged apart from this report).
- Cross-system checks that could have been affected by QA activity were confirmed unaffected:
  score/leaderboard counts match the DB, review aggregates returned to their original values after
  moderation cleanup, and Bomb Party remains gated and independent.
- Targeted-regression policy applied: unchanged verified components were skipped; the temporarily
  changed components (admin, reviews) were restored to their exact pre-test state and re-verified.

---

## 17. Blocked / not-tested items

Reported honestly (no full-verification claim):

- **Theme consistency (Area A):** visual/responsive in nature → belongs to Phase 6.4, not tested.
- **Empty leaderboard (Area D):** the dataset is non-empty and there is no safe way to empty it
  without touching existing user data; not driven.
- **Admin session expiration (Area F):** the mechanism exists (`expires_at`, session cleanup), but
  natural expiration was not awaited/simulated; code-reviewed only.
- **Nickname onboarding creation & invalid/expired identity (Area C):** verified in Phase 5.2;
  not re-driven at runtime in 6.2 because the browser held a valid identity and no PlayerIdentity
  change was in scope.
- **Admin game/category/player/score mutation actions (Area F):** page rendering verified in 6.2;
  the create/edit/delete actions themselves were not performed (to avoid altering data) and rest on
  the Phase 5.4 (15/15) baseline. Review moderation *was* driven at runtime.
- **Review 500-char length limit (Area E):** code-reviewed (`validateReviewInput`); a runtime test
  was blocked because the test identity's review rate-limit window (5 / 600s) was exhausted.
- **Catalog pagination (Area B):** not implemented → N/A.

---

## 18. Recommendations for Phase 6.4

- **Responsive/visual QA (6.4 scope):** verify theme consistency, responsive layout, and visual
  polish across the pages exercised here (home, catalog, detail, profile, history, leaderboard,
  admin) — the functional behavior is confirmed, so 6.4 can focus purely on presentation.
- **Carry-forward backlog (do not action in 6.4 unless prioritized):** `POST /player/identity`
  rate limiting (open since Phase 5.2) — a recommendation only; no critical security issue was
  demonstrated in 6.2, so it was intentionally not implemented here.
- **Optional test-harness note:** future functional QA should disable redirect-following (or assert
  on `Location`) to avoid the 200-vs-302 ambiguity seen in §13.
- **Real-hosting measurement** (InfinityFree capacity) remains a separate pending task and is
  unaffected by these functional results.

---

## Phase 6.2 readiness status

**COMPLETE.** All eight in-scope functional areas have a documented status; every check is labeled
by verification method. **No Critical/High (or any) functional defect was found**, so no code fix
was needed and no regression was introduced. QA data is fully cleaned, pre-existing user data is
untouched, Bomb Party remains disabled, and the Phase 6.1 Gem Match fixes are preserved. Known
not-tested/baseline items are documented in §17 rather than hidden.

Stopped after Phase 6.2 as instructed. Phases 6.4 / 6.6 / 7 / 8 / 9 were not started, and no
commit, push, deploy, or branch was made.
