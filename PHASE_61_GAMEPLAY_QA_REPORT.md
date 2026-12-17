# Phase 6.1 — Gameplay QA: Six Games Comprehensive Testing & Bug Remediation

Date: 2026-12-17
Scope: gameplay QA of the six single-player games (Dungeon Escape, Pixel Jumper, Snake
Reloaded, Gem Match, Space Defender, Brain Battle), cross-game integration checks, bug
diagnosis + remediation, targeted retest, and regression. **No new features, no redesign,
no balancing changes.** No commit, push, deploy, or branch.

---

## 1. Executive summary

- **All six games load, start, create a play session, accept input, and run with zero console
  errors** (browser-verified via the in-app Chromium against Apache).
- **Score submission was verified end-to-end on Space Defender**: a real game-over submitted the
  score (`POST /api/scores` → 201, "new personal best"), it persisted to the player's history,
  restart worked, and a second run produced a second distinct score — confirming per-nonce
  idempotency. Score idempotency, nonce/payload binding, and the duration anti-cheat were also
  verified directly against the API.
- A focused code review of all six game modules (plus the Game Bridge contract) found **2 real
  bugs, both in Gem Match** (1 Medium gameplay-logic, 1 Low cosmetic). **Both were fixed** with
  minimal, safe changes and retested. The other five games are clean.
- **No Critical or High bugs** were found. No gameplay balancing was changed; all previous
  gameplay decisions (Snake wrap-around, Pixel Jumper 3 hearts / no stage bonus / rare hearts,
  Space Defender auto-fire / no fire button / larger player / slower enemies, Gem Match timer /
  non-rectangular levels / move-exhaustion-after-target, Brain Battle content) were preserved.
- QA data was cleaned (the temporary QA player and its scores/submissions removed; zero orphans).
  Bomb Party remains gated (flag `false`, game row inactive, no rooms/stats).

**Counts (honest, only what was actually run):**
- Bugs found: **2** (Gem Match). Bugs fixed: **2**. Bugs deferred: **0**.
- Files changed: **1** (`public/assets/games/gem-match/game.js`).
- Browser-verified PASS: game init/load (6/6), start + play-session (6/6), zero-console-error (6/6),
  Space Defender game-over→score→history→restart→2nd-run (end-to-end), Gem Match match-and-score +
  both bug fixes, score API idempotency/nonce-binding/anti-cheat.
- Test FAIL: **0**. BLOCKED: **0**.
- Not automated (code-reviewed instead): per-game deep mechanics, the game-over→score path for the
  five games whose game-over was not reached in the browser, network-failure retry, and
  module-load-failure handling. See §11.

---

## 2. Repository baseline

- Branch `main`, HEAD `e259006` ("G1-G5"); 43 uncommitted paths at start (the cumulative, never-
  committed 4.9a–5.5 work). Working tree was inspected before testing and was not assumed from
  old reports.
- Six single-player games active (`is_active = 1`); Bomb Party inactive (`is_active = 0`).
- Game modules under `games/<slug>/index.php` (config) + `public/assets/games/<slug>/*.js`
  (logic); per-game score-plausibility rules in `config/games.php`; shared integration in
  `public/assets/js/core/game-bridge.js`.
- Prior QA (4.10, 5.2, 5.4, 5.5) was not re-run; only the games and the shared score path in
  scope for 6.1 were exercised.

---

## 3. QA methodology

- **Test → Record → Diagnose → Fix → Retest.** Nothing was changed before its root cause was
  understood and confirmed in the actual code.
- **Browser testing** (in-app Chromium, Apache at `http://localhost/playground`): each game was
  loaded, started (with a temporary QA guest identity), given input, and observed for state
  transitions, HUD/score changes, console errors, and network calls. Space Defender was played to
  a natural game-over to verify the full score-submission path.
- **API testing**: play-session creation, score submission, same-nonce replay, different-payload
  conflict, and implausible-duration rejection were exercised directly.
- **Code review**: a thorough review of all six game modules against the Game Bridge contract
  (integration bugs, gameplay-logic bugs, runtime errors), explicitly separating real bugs from
  design preferences, balancing, and enhancements.
- A game may be marked PASS only for behavior actually observed; code-review-only findings are
  labeled as such (see §11).

---

## 4. Results per game

Legend: **PASS** = observed in the browser; **CR** = confirmed by code review (not driven to that
state in the browser); **NT** = not tested in this phase.

### A. Dungeon Escape (Phaser)
- Init/asset load, start, play-session, keyboard input (no crash), 0 console errors: **PASS**.
- Movement/collision/enemy-AI/combat/health/door-key-exit/stage-progression: **CR** (reviewed —
  BFS pathing guarded, rooms connected, `die()`/`finishVictory()` emit `gameplayEnded` before a
  delayed `gameOver` with `gameOverEmitted` guards; restart during death/victory animation is safe
  via `removeAllEvents()`). Game-over→score not driven in-browser: **CR**.
- Mobile D-pad present (intentional, not a joystick): preserved.

### B. Pixel Jumper (Phaser)
- Init/load, start, play-session, input (move/jump), 0 console errors: **PASS**.
- Gravity/platform/fall-death, 3 hearts, stage progression, `gameplayEnded`→delayed `gameOver`
  with guards, full restart reset, listener/timer cleanup: **CR** (clean). 3-hearts / no-stage-bonus
  / rare-heart design preserved.

### C. Snake Reloaded (Canvas)
- Init/load, start, play-session, directional input (no crash), wrap-around rendering, 0 console
  errors: **PASS**.
- Wrap-around math (`% GRID`), self-collision ignoring a vacating tail, scoring + speed ramp,
  `gameplayEnded`→delayed `gameOver`, full `destroy()` cleanup: **CR** (solid). Self-collision
  game-over not driven in-browser (slow): **CR**.

### D. Gem Match (DOM)
- Init/load, board render (level 1 non-rectangular, 35 cells), start, play-session, a valid swap
  scoring points (HUD 0 → 60), 0 console errors: **PASS**.
- Both bugs found here were fixed and retested (§8–§9). Match detection, gravity/refill, specials,
  moves, target, timer, level progression, deadlock auto-shuffle: **CR** + partial browser.
- Victory modal badge verified in-DOM after the fix: **"All 8 Levels Cleared"** (**PASS**).

### E. Space Defender (Phaser)
- Init/load (Phaser canvas), start, play-session, auto-fire scoring observed, 0 console errors:
  **PASS**.
- **Full end-to-end (PASS):** natural game-over → `POST /api/scores` 201 → "Score saved! You set a
  new personal best." → score persisted to history → Play Again restart (new nonce, score reset,
  game-over modal closed) → a second run produced a second distinct score. Auto-fire / no-fire-button
  / larger-player / slower-enemies / base-scale hit-flash preserved.

### F. Brain Battle (DOM)
- Init/load, quiz board render, start, play-session, 0 console errors: **PASS**.
- Question shuffle preserving `isCorrect`, answer validation, timer, `gameplayEnded`→`gameOver`
  once, pause freezing the loop without time jumps, full `destroy()` cleanup, deck never starves:
  **CR** (clean). Question content/difficulty preserved.

---

## 5. Cross-game integration results

| Check | Result |
| --- | --- |
| Dynamic module loading (`import(moduleUrl)`) | **PASS** (all six modules loaded) |
| Mount lifecycle (`gameReady` → ready → start → playing) | **PASS** |
| Game Bridge state machine | **PASS** |
| Player identity availability (guest cookie → body dataset) | **PASS** |
| Play session creation (`POST /api/play-sessions` → 201 + nonce) | **PASS** |
| `gameplayEnded` before `gameOver` | **CR** (all six emit in order) |
| Score submission end-to-end | **PASS** (Space Defender) |
| Idempotent submission + `play_nonce` binding | **PASS** (API: same nonce+payload → replay same scoreId; different payload → 409) |
| Duration/score anti-cheat | **PASS** (implausible duration → 422) |
| Game-over state + restart (no duplicate listeners/timers) | **PASS** (Space Defender) + **CR** (all six clean up in `destroy()`) |
| Score → profile/history persistence | **PASS** (Space Defender score in history) |
| Network-failure retry handling | **CR** (bridge retry button) — not driven in-browser |
| Module-load-failure handling (`failModule`) | **CR** — not simulated in-browser |

The Game Bridge contract was not modified; no game-specific bridge change was needed.

---

## 6. Bug list and severity

| # | Game | Severity | Category | Status |
| --- | --- | --- | --- | --- |
| 1 | Gem Match | **Medium** | gameplay-logic (wrong run outcome) | **Fixed** |
| 2 | Gem Match | **Low** | cosmetic/copy (factual text) | **Fixed** |

No Critical or High bugs. Pixel Jumper, Snake Reloaded, Brain Battle, Dungeon Escape, and Space
Defender: **no real bugs** (integration, gameplay logic, and runtime errors all reviewed clean).

Distinguished from non-bugs:
- Dungeon Escape mobile D-pad → virtual joystick: **enhancement**, deferred to Phase 7 (current
  D-pad has no functional defect).
- Brain Battle `durationSeconds` includes theme-selection/countdown time: **by design** (valid
  non-negative number; follows from the bridge timer starting at `start()`), not a bug.

---

## 7. Root cause analysis

**Bug 1 (Gem Match, Medium).** In `resolveBoardLoop`, the expired-clock check
(`if (state.timeLeftMs <= 0 && !state.timeUpHandled) handleTimeUp(...)`) runs **before** the block
that sets `state.targetReached = true` when `state.levelScore >= state.level.targetScore`. The
level clock keeps decrementing while `mode === 'resolving'` but defers `handleTimeUp` to the end of
the cascade. `targetReached` is only ever assigned after the cascade loop settles. So if the clock
reaches 0:00 during the pop/drop animation of the very match that first crosses the target,
`handleTimeUp` observes `targetReached === false` and takes the `finishFailedLevel("Time's Up!")`
path — failing a level whose goal was actually met, and ending the run. This contradicts the
function's own intent ("Timer ran out with the target already reached: level cleared"). Narrow
timing window, but a wrong, unrecoverable run outcome when it hits.

**Bug 2 (Gem Match, Low).** The victory overlay markup hardcoded `All 5 Levels Cleared`, a leftover
from when the game had five levels. Victory correctly triggers after level 8 (`GEM_LEVEL_COUNT = 8`,
and the on-screen banner already used `All ${GEM_LEVEL_COUNT} Levels Cleared!`), so the modal badge
was simply stale copy. Cosmetic only — no effect on scoring or progression.

---

## 8. Fixes applied

Both fixes are in `public/assets/games/gem-match/game.js` (the only file changed in 6.1):

1. **Bug 1 — `handleTimeUp` now treats the live score as authoritative:**
   `if (state.targetReached || state.levelScore >= state.level.targetScore) { handleLevelCleared(...) }`.
   This is a strict superset of the previous condition: the only behavior change is the buggy case
   (clock expires on the target-crossing cascade), which now clears the level instead of failing it.
   A comment documents why the live score is checked. No reordering of existing logic, no balancing
   change.
2. **Bug 2 — victory badge rendered from the constant:**
   `All ${GEM_LEVEL_COUNT} Levels Cleared` (and the stale "Stage 5" comment corrected). The constant
   was already imported and used elsewhere in the same template.

No other files were touched. No shared component (Game Bridge, score API, PlayerIdentity) changed.

---

## 9. Targeted retest results

- **Syntax:** `node --check` on the edited `gem-match/game.js` → OK.
- **Regression (Gem Match, browser, cache-bypassed reload):** loads, board renders, start →
  playing, a valid swap scores (HUD 0 → 60), debug bridge active, **0 console errors**. The normal
  match/score/level flow is intact.
- **Bug 2 fix verified in-DOM:** the victory modal badge reads **"All 8 Levels Cleared"** (level tag
  confirms "Level 1 / 8").
- **Bug 1 fix verified by:** code review (the condition is a safe superset that only changes the
  buggy case), syntax, and the Gem Match regression above. The exact triggering timing (clock hits
  0:00 during the target-crossing cascade) was **not** reproduced in the browser — the level clock
  is a real-time 90 s countdown and the localhost debug bridge exposes no time setter, so driving
  that precise race was impractical. The fix's correctness rests on the deterministic code analysis
  above plus the regression.
- **Score submission unaffected:** the fix does not touch `finalizeRun`/`gameOver`; Space Defender's
  end-to-end submission and the API idempotency results stand.

---

## 10. Regression results

- Only `gem-match/game.js` changed. The shared Game Bridge, score API, `PlayerIdentity`, and the
  other five game modules were not modified, so their behavior is unchanged.
- Gem Match regression passed (§9). The six-game smoke baseline (init/start/play-session/0 console
  errors) was established earlier in this phase and is unaffected by a Gem Match-local change.
- Profile/history score integration is unchanged (the fix does not alter score submission); the
  Space Defender history persistence remains valid.
- Bomb Party was not touched and remains gated.

---

## 11. Browser / automation limitations

Reported honestly per the task rules:
- **Single shared cookie:** the in-app browser is one Chromium; two truly distinct players could not
  run in parallel. This did not block single-player gameplay QA (each game was played solo), but
  multi-profile scenarios were out of scope for 6.1.
- **Game-over reachability:** only Space Defender was driven to a natural game-over in the browser.
  The other five games' game-over→score paths were confirmed by code review (each emits
  `gameplayEnded` then `gameOver` with a valid score/duration and a `gameOverEmitted` guard) rather
  than by playing each to completion, because their game-over conditions are slow or input-dependent
  to reach reliably via automation.
- **Deep mechanics** (collision accuracy, enemy AI quality, combat feel, match-3 edge cases) were
  reviewed in code, not exhaustively driven frame-by-frame in the browser.
- **Network-failure retry** and **module-load-failure** handling were code-reviewed (the bridge has
  a retry button and a `failModule` terminal state) but not simulated in-browser.
- No manual-browser claims are made beyond what was actually driven above.

---

## 12. Deferred enhancements for Phase 7

- **Dungeon Escape mobile D-pad → virtual analog/joystick** (explicitly noted as a planned UX
  enhancement; the current D-pad has no functional defect, so it was not changed in 6.1).
- Optional: consider surfacing a Gem Match "time remaining" hint during long cascades (UX polish;
  not a defect).

---

## 13. Known issues

- **Bug 1's exact race was not reproduced in-browser** (see §9); the fix is verified by code
  analysis + regression rather than by triggering the precise timing. Residual risk is low because
  the change is a minimal superset that only alters the defective branch.
- **Brain Battle `durationSeconds`** includes theme-selection and countdown time (by design; valid
  non-negative value). Documented, not a defect.
- Real-hosting (InfinityFree) performance/behavior remains a separate, pending measurement task.

---

## 14. Phase 6.1 readiness status

**COMPLETE.** All six games were examined: core flows are browser-verified (init, start,
play-session, input, zero console errors), Space Defender's score submission was verified
end-to-end, score idempotency/anti-cheat were verified against the API, and a full code review
found only two Gem Match bugs — both fixed and retested. No Critical/High bugs remain, no verified
feature regressed, score submission is correct, QA data is clean, and Bomb Party stays gated.

Known limitations (deep-mechanic and per-game game-over automation coverage) are documented in §11
rather than hidden. Phase 6.1 is ready for **Phase 6.2 (Functional QA)**.

Stopped after Phase 6.1 as instructed; Phases 6.2/6.4/6.6/7 were not started, and no deployment,
commit, push, or branch was made.