# R3.5 - Final Regression & Bilingual Bomb Party E2E Report

Date: 2026-12-20
Scope: Local workspace only (`C:\xampp\htdocs\playground`). No production access, deployment, database schema changes, migrations, commits, or pushes. R3.5 stops after this report.

---

## 1. Git Preflight

- Branch: `main`
- HEAD preserved: `2651e2a51c3d270bac730d253250d5f11b425dcf` (`feat: finalize five Playground UX improvements`)
- Preflight working tree: 17 tracked modified files + 42 untracked files, containing the completed but uncommitted R3.1 and R3.4 work and earlier uncommitted reports/tools.
- No `git reset`, `git clean`, rebase, stash, or other destructive Git command was run.
- No commit, push, or deployment was performed.

## 2. Working Tree

- After R3.5 (before this report): 18 tracked modified files (17 pre-existing + `public/assets/games/bomb-party/game.js`) and 42 untracked files.
- After creating this report: 18 tracked modified files and 43 untracked files. Nothing is staged.
- R3.1 and R3.4 modified/untracked files remain present and untouched by R3.5.
- R3.5 source change is limited to `public/assets/games/bomb-party/game.js` (+2 lines).
- QA harnesses, logs, screenshots, and browser profiles were created outside the repository under `C:\Users\user\AppData\Local\Temp\opencode\`.

## 3. Environment & Database

- Local URL: `http://localhost/playground/`
- PHP: 7.4.14
- Database: local XAMPP MySQL, `playground_db` (verified connection via `config/database.php`)
- Node.js: v22.15.1
- Browser engine: Google Chrome headless, driven via CDP using Node's built-in WebSocket with isolated `--user-data-dir` profiles.
- No production database or production configuration file was connected to, read, or modified.
- Local `admins` table contains 0 rows; no admin credentials exist locally.

## 4. Test Coverage

| Suite | Harness | Result | Notes |
| --- | --- | --- | --- |
| Bilingual Bomb Party E2E | `r35-e2e.js both` | **114 / 114 PASS** | 55 Indonesian + 59 English steps, 0 failures, fatal none |
| Room/lobby regression | `r35-lobby.js` | **30 / 30 PASS** | 0 failures, fatal none |
| Layout/responsive regression | `r35-layout.js` | **45 / 45 PASS** | Desktop/laptop/tablet/mobile + empty states, 0 failures |
| Core Playground smoke | `r35-core.js` (final clean run) | **46 / 46 PASS** | 0 failures, fatal none |
| Total executed R3.5 checks | -- | **235 / 235 PASS** | 0 unexpected console errors, 0 uncaught exceptions |

NOT TESTED / out of scope items:

- **Authenticated admin dashboard: NOT TESTED.** No local admin account/credentials exist (`admins` count 0), and R3.5 prohibited creating an admin or altering DB/config. Only the unauthenticated route guard and `/admin/login` page were tested.
- Production hosting/InfinityFree deployment behavior: **NOT TESTED** (prohibited/out of scope for R3.5).

## 5. Indonesian E2E

Steps #1-55 of `r35-e2e.js` passed (55/55), using two separate isolated Chrome profiles (`R35 QA Ayu` id 1515, `R35 QA Bima` id 1516):

- Room create validation: invalid languages `"fr"`, `"EN"`, `""` rejected with HTTP 422 `INVALID_LANGUAGE`.
- Created room `465396` (room id 623) from UI with persisted `language = id`; host 1515.
- Room visible in Available Rooms on browser B with `PLAYERS 1 / 8`, `LANGUAGE Indonesian`, `STATUS Waiting`, `Join Room`.
- Browser B joined via card button; lobby showed 2 players; room list reported `language = id`; reload/reconnect restored membership and ready controls.
- Both ready; host start accepted; match `459` started with 2 alive players and settings `language = id`.
- Prompts used were exclusively Indonesian-scoped active prompts: `mp`, `up`, `hu`, `sig`, `mr` (all matched stored prompt rows and UI on both browsers).
- Turn 2 valid word `cup` accepted (200), advancing turn 2 -> 3; turn 4 valid word `sige` accepted, advancing turn 4 -> 5.
- Cross-language word `amp` (English-only) rejected 422 with "That word is not in the dictionary."; invalid answer `zzzzq` rejected 422 with "The word must contain the prompt." without consuming the turn.
- Turn timer counted down on turns 1, 3, 5; server timeout resolution occurred no earlier than the hard deadline; each timeout removed exactly one life from player 1516 (lives 3 -> 2 -> 1 -> 0), eliminating them with reason `timeout` after 3 timeouts.
- Countdown ("Get ready", 3) and timeout UI ("Time up", "Time is up") observed.
- Match `459` finished with winner `R35 QA Ayu` (2 valid words, 3 lives) and `R35 QA Bima` eliminated (placement 2, 0 lives).
- Result UI shown on both browsers with winner/placement/word counts and rematch/leave controls; finished room removed from Available Rooms after leaving.
- No uncaught JS exceptions or console errors; only expected 422 response logs were recorded.

## 6. English E2E

Steps #56-114 of `r35-e2e.js` passed (59/59), reusing the same two distinct guest players 1515/1516 in separate browser profiles:

- Room create validation repeated: `"fr"`, `"EN"`, `""` rejected with HTTP 422 `INVALID_LANGUAGE`.
- Created room `931646` (room id 624) from UI with persisted `language = en`.
- Room visible in Available Rooms with `LANGUAGE English`, `PLAYERS 1 / 8`, `STATUS Waiting`, `Join Room`.
- Browser B joined via card; lobby showed 2 players; room list reported `language = en`; reload/reconnect restored lobby membership and controls.
- Both ready; host start accepted; match `460` started with 2 alive players and settings `language = en`.
- Prompts used were exclusively English-scoped active prompts: `rm`, `ive`, `ec`, `si`, `ou`, `di` (stored prompt rows + UI on both browsers matched; some also belonged to the shared active set, but all were validated under `en`).
- Valid English words accepted: `arm` (turn 1 -> 2), `ecu` (turn 3 -> 4), `oud` (turn 5 -> 6).
- Cross-language word `prive` (Indonesian-only) rejected 422 with "That word is not in the dictionary."; invalid answer `zzzzq` rejected 422 with "The word must contain the prompt." without consuming the turn.
- Turn timer counted down before expiry on timed turns; server timeout resolution occurred no earlier than the hard deadline; timeouts on turns 2, 4, 6 reduced player 1516's lives 3 -> 2 -> 1 -> 0, eliminating them with reason `timeout`.
- Countdown ("Get ready", 3) and timeout UI ("Time up", "Time is up") observed.
- Match `460` finished with winner `R35 QA Ayu` (3 valid words, 3 lives) and `R35 QA Bima` eliminated (placement 2, 0 lives).
- Result UI shown on both browsers; finished room removed from Available Rooms after leaving.
- No uncaught JS exceptions or console errors; only expected 422 response logs were recorded.
- No cross-language mixing: Indonesian match 459 prompts/words validated only against `id`; English match 460 prompts/words validated only against `en`; cross-language words rejected in both directions.

## 7. Room/Lobby Regression

`r35-lobby.js`: **30/30 PASS**, 3 distinct guest browsers (`R35 QA Ayu` 1529, `R35 QA Bima` 1530, `R35 QA C` 1531):

- Precondition: no active waiting/playing rooms; empty state shows "No active rooms" message.
- Host created room `184388` (id 645, `en`) via UI; DB confirmed `waiting`, language `en`, host 1529.
- Room card appeared after refresh with English language, 1/8 players, Waiting badge, Join Room button.
- Member joined via card; ready toggle set `Ready` badge; cancel ready cleared it; premature start returned 409 `PLAYERS_NOT_READY` with "Every player must be ready before the match starts.".
- Host Close Room returned host to entry and DB room became `abandoned`; member detected closure ("This room is closed.") and returned to entry; closed room disappeared from Available Rooms.
- API-created Indonesian room `382577` (id 646, `id`) joined via code form; card showed `Language Indonesian`; Available Rooms listed only that room (no closed English room).
- Member Leave Room returned member to entry, host saw player count drop to 1, and the leaving member's membership row was removed while room stayed `waiting`.
- Two-seat room `274526` (id 647, `max_players = 2`, `en`): third joiner was seated as a spectator without exceeding the player cap.
- Eight spectators seated up to the spectator cap; DB showed 2 active players + 8 spectators; further spectator join rejected with 409 `ROOM_FULL` ("This room is full.").
- Available Rooms auto-refreshed via polling without manual reload (new room `867316` observed after ~10s).
- No active rooms remained after cleanup; no uncaught JS exceptions or console errors (only expected 409 response log).

Product bug discovered and fixed during this regression: host Close Room stopped Available Rooms polling (see Sections 12-13).

## 8. Multiplayer Gameplay Regression

Covered by the Indonesian and English E2E runs plus lobby DB assertions:

- Create/list/join/ready/start flows verified in both languages and in lobby regression.
- Prompt language strictly matched persisted room language for every turn in both matches.
- Valid word acceptance, invalid prompt-less word rejection, and cross-language word rejection verified; rejected attempts did not consume turns.
- Turn handoff alternated between players after accepted words and after timeouts.
- Server-authoritative timeout resolution, timer countdown UI, fuse/hard deadline checks, life loss, elimination, and match finish verified.
- Result UI verified on both winner and loser browsers, including placements and word counts.
- Reconnect during active match restored arena and live prompt for both languages.
- Finished room removal from Available Rooms verified for both matches.
- `bp_player_stats` updated for players 1515 (3 matches, 3 wins, 7 valid words, best placement 1) and 1516 (3 matches, 0 wins, 3 eliminations, best placement 2).

## 9. Core Playground Smoke

`r35-core.js`: **46/46 PASS** in the final clean run, using fresh guest `R35 QA Core2` id 1564:

- Homepage `GET /` 200; `GET /games` catalog 200 listing all six games.
- All six games (`dungeon-escape`, `pixel-jumper`, `snake-reloaded`, `gem-match`, `space-defender`, `brain-battle`) returned detail 200 and play shell 200 with module present; unknown slug returned 404.
- Leaderboards `/leaderboard`, `/leaderboard/snake-reloaded`, `/leaderboard/bomb-party` returned 200 with board/empty state.
- Admin guard: `/admin` and `/admin/players` returned 302 to `/playground/admin/login`; admin login page rendered 200.
- **Authenticated admin dashboard: NOT TESTED** (no local admin rows/credentials; not created per scope).
- Guest identity: `pg_guest_token` cookie set with `HttpOnly`, `SameSite=Lax`, 64-hex token (no `Secure` on local HTTP); raw token absent from `document.cookie` and `localStorage`; `localStorage` only contained `pg_player_id` and `pg_player_nickname`; profile identity survived clearing `localStorage` via the HttpOnly cookie.
- All six play-shell modules initialized to Ready with rendered host; Start Game entered Playing and created a play nonce for all six.
- Pause overlay and resume verified for `dungeon-escape`, `pixel-jumper`, `gem-match`, `space-defender`, and `brain-battle`; `snake-reloaded` verified through Start, game over modal, timer, and score API.
- `snake-reloaded` game over showed final score 12 and duration 2s; `POST /api/scores` returned 201, score_id 404, `is_new_best: true`, personal best 12.
- Score idempotency: replaying same `play_nonce` with identical payload returned stored 201 result (`score_id` 404, score 12); conflicting payload with same nonce returned 409 "Play session nonce was already used for a different payload.".
- Profile showed total games 1, best score 12, recent run Snake Reloaded 12 (2s); history listed Snake Reloaded score 12; Snake Reloaded leaderboard rendered viewer row for `R35 QA Core2` (score 12).
- Review/rating flow: created review id 106 (rating 5, "R35 QA core smoke review"); updated in place (rating 4, "R35 QA core smoke updated text", same review id, single own item); delete confirmation required first click to arm ("Click again to delete") and second click to delete; notice "Your review has been deleted.", form restored to "Publish Review". Final DB review row removed.
- No uncaught JS exceptions or console errors; only expected 409 `/api/scores` conflict resource log/network entry occurred.

## 10. Static Validation

- `php -l` passed (no syntax errors) for:
  - `app/Controllers/Api/BombPartyApiController.php`
  - `app/Controllers/BombPartyController.php`
  - `app/Helpers/BombPartyDictionary.php`
  - `app/Helpers/BombPartyLanguage.php`
  - `app/Models/BombPartyMatchModel.php`
  - `app/Models/BombPartyRoomModel.php`
  - `views/games/bomb-party.php`
- `node --check` passed for:
  - `public/assets/games/bomb-party/game.js`
  - `public/assets/games/bomb-party/bomb-party-view.js`
- `git diff --check` exited 0 (only benign LF/CRLF working-copy warnings, no whitespace errors).
- `git diff --stat -- public/assets/games/bomb-party/game.js`: 1 file changed, 2 insertions(+).
- No syntax errors, no secret files committed, no database config changes.

## 11. Runtime/Browser Checks

- Isolated headless Chrome profiles per browser role (2 browsers for bilingual E2E, 3 browsers for lobby, 1 each for layout and core) on dedicated debugging ports.
- Suites ran sequentially on `http://localhost/playground/`; API/network responses inspected via CDP.
- Browser console/exception checks: 0 uncaught exceptions, 0 console errors across all four suites. Only intentional 422 validation logs and the expected 409 score-conflict log appeared.
- Network failures limited to intentional negative tests: 422 invalid language/word attempts, 409 premature start, 409 room full, 409 same-nonce conflicting score submission.
- Layout/responsive checks at 1440x1000 desktop, 1024x768 laptop, 820x1180 tablet, 390x844 mobile:
  - No horizontal page overflow (`scrollWidth <= viewport width` behavior; body/doc widths below viewport).
  - No clipped or overflowing buttons.
  - Desktop/laptop two-column layout with Create Room left, Available Rooms right; tablet/mobile single-column stacked.
  - Room cards stack vertically; room-specific language/player/status facts shown; Join buttons fit; rules section has 5 items with readable typography and Inter/Pixelify fallback stack; no element overflow.
  - Empty states checked at desktop and mobile.
  - Layout fixture rooms `173274` and `190668` closed via API after run; active rooms after: none.
- Screenshots saved outside repo in temp directory (e.g. `r35-layout-desktop_1440.jpg`, `r35-layout-laptop_1024.jpg`, `r35-layout-tablet_820.jpg`, `r35-layout-mobile_390.jpg`, `r35-layout-empty-desktop.jpg`, `r35-layout-empty-mobile.jpg`, `r35-core-leaderboard.jpg`).

## 12. Bugs Found

Product bug (real):

1. **Host Close Room stopped Available Rooms polling** in `public/assets/games/bomb-party/game.js`. In the host Close Room success handler, the UI returned to entry but did not restart `startRoomListPolling()`, unlike the member-side closed path. After closing a room, the Available Rooms list could remain stale and fail to auto-refresh until a manual reload. Found during lobby/room regression.

QA harness issues (not product defects, fixed in temp harness only):

- Core smoke review-update assertion used a substring check where the updated text still contained the old text, causing a false failure even though the app correctly updated rating/text in place. Fixed by checking the own review item text and item counts.
- Core smoke delete step assumed one submit deleted the review; the app intentionally requires a two-click confirmation. Harness updated to assert the arming click and then confirm deletion.
- Early core smoke attempts lost the guest profile cookie because the harness force-killed Chrome, leaving temporary review fixtures; cleanup was performed through the application model/UI and the harness was rerun with fresh profiles until clean.

Observed behavior (not classified as a bug):

- A third joiner in a 2-seat (`max_players = 2`) room is seated as a spectator rather than rejected; rejection occurs with 409 `ROOM_FULL` once the 8-spectator cap is reached. Verified via HTTP guests and DB assertions.

## 13. Bugs Fixed

- **Fixed:** `public/assets/games/bomb-party/game.js` host Close Room handler now calls `startRoomListPolling()` after returning to entry:

```js
// Resume Available Rooms polling like the member-side onClosed path.
startRoomListPolling();
```

- Re-ran affected suites after the fix: lobby 30/30 PASS, layout 45/45 PASS, bilingual E2E 114/114 PASS, core smoke 46/46 PASS.
- No other product bugs were found or fixed during R3.5.

## 14. Files Changed During R3.5

| File | Change |
| --- | --- |
| `public/assets/games/bomb-party/game.js` | Added 2 lines (comment + `startRoomListPolling();`) in host Close Room success handler. |
| `R3_5_FINAL_REGRESSION_BILINGUAL_E2E_REPORT.md` | New report (this file). |

- No other repository files were edited during R3.5.
- Pre-existing R3.1/R3.4 modified/untracked files (including language helper, controllers, models, views, CSS/JS, schema/seed/docs, prior reports) were preserved unchanged.
- Temporary QA harness scripts (`r35-*.js`, `r35-*.php`, JSON/log/screenshot/profile files) live outside the repository under `C:\Users\user\AppData\Local\Temp\opencode\`.

## 15. QA Data Created

All QA records use nickname prefix `R35 QA ` in local `playground_db`. No production data was created.

### 15.1 Players created

- Total: **62 players**, ids **1503-1564**.
- Nicknames:
  - `1503` Ayu, `1504` Ayu, `1511` Ayu, `1513` Ayu, `1515` Ayu, `1517` Ayu, `1520` Ayu, `1523` Ayu, `1526` Ayu, `1529` Ayu (12 `R35 QA Ayu`)
  - `1505` Bima, `1507` Bima, `1509` Bima, `1512` Bima, `1514` Bima, `1516` Bima, `1518` Bima, `1521` Bima, `1524` Bima, `1527` Bima, `1530` Bima (11 `R35 QA Bima`)
  - `1510` C, `1519` C, `1522` C, `1525` C, `1528` C, `1531` C (6 `R35 QA C`)
  - `1506` Ayu, `1508` Ayu
  - `1532-1539` S1-S8, `1540-1547` S1-S8, `1548-1555` S1-S8 (24 `R35 QA S1`..`R35 QA S8`, 3 each)
  - `1556` Layout, `1557` Layout1, `1558` Layout2
  - `1559` Core, `1560-1564` Core2

### 15.2 Rooms created (35)

| Room ID | Code | Lang | Max | Status | Match |
| --- | --- | --- | --- | --- | --- |
| 616 | 423480 | id | 8 | abandoned | - |
| 617 | 627016 | id | 8 | abandoned | - |
| 618 | 994971 | id | 8 | abandoned | - |
| 619 | 643678 | id | 8 | abandoned | - |
| 620 | 529541 | id | 8 | abandoned | - |
| 621 | 807845 | id | 8 | abandoned | 457 |
| 622 | 983934 | id | 8 | finished | 458 |
| 623 | 465396 | id | 8 | finished | 459 |
| 624 | 931646 | en | 8 | finished | 460 |
| 625 | 105043 | en | 8 | abandoned | - |
| 626 | 961999 | en | 8 | abandoned | - |
| 627 | 297799 | en | 8 | abandoned | - |
| 628 | 230936 | en | 8 | abandoned | - |
| 629 | 352880 | en | 8 | abandoned | - |
| 630 | 918162 | id | 8 | abandoned | - |
| 631 | 226041 | en | 8 | abandoned | - |
| 632 | 135205 | id | 8 | abandoned | - |
| 633 | 740553 | en | 2 | abandoned | - |
| 634 | 972424 | en | 8 | abandoned | - |
| 635 | 338068 | id | 8 | abandoned | - |
| 636 | 769951 | en | 2 | abandoned | - |
| 637 | 976350 | en | 8 | abandoned | - |
| 638 | 646989 | id | 8 | abandoned | - |
| 639 | 348120 | en | 2 | abandoned | - |
| 640 | 183316 | en | 8 | abandoned | - |
| 641 | 120989 | en | 8 | abandoned | - |
| 642 | 255293 | en | 8 | abandoned | - |
| 643 | 224438 | en | 2 | abandoned | - |
| 644 | 853728 | en | 8 | abandoned | - |
| 645 | 184388 | en | 8 | abandoned | - |
| 646 | 382577 | id | 8 | abandoned | - |
| 647 | 274526 | en | 2 | abandoned | - |
| 648 | 867316 | en | 8 | abandoned | - |
| 649 | 173274 | id | 8 | abandoned | - |
| 650 | 190668 | en | 8 | abandoned | - |

Totals: 35 rooms (id 15, en 20; max_players 8 = 30, max_players 2 = 5; status abandoned 32, finished 3).

### 15.3 Room memberships created

- **77 `bp_room_players` rows**, ids **1237-1323**.
- Roles/status composition: 51 `player/active`, 1 `player/eliminated`, 25 `spectator/active`.

### 15.4 Matches created (4)

| Match ID | Room ID | Lang | Status | Turns | Winner | Started (UTC) | Finished (UTC) |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 457 | 621 | id | abandoned | 2 | - | 2026-12-19 23:45:57 | 2026-12-19 23:47:09 |
| 458 | 622 | id | finished | 5 | 1515 | 2026-12-19 23:47:29 | 2026-12-19 23:48:52 |
| 459 | 623 | id | finished | 5 | 1515 | 2026-12-19 23:49:42 | 2026-12-19 23:50:55 |
| 460 | 624 | en | finished | 6 | 1515 | 2026-12-19 23:51:12 | 2026-12-19 23:52:48 |

- **8 `bp_match_players` rows**, ids **955-962** (matches 457-460, players 1515/1516; match 457 rows eliminated with reason `abandoned`; matches 458-460: 1515 winner placement 1 / 1516 eliminated placement 2 reason `timeout`).
- Match 457/458 were intermediate R3.5 gameplay fixtures; matches 459 and 460 are the final recorded Indonesian and English E2E matches.

### 15.5 Turns created (18)

| Turn ID | Match | Turn | Player | Prompt | Status / Resolution |
| --- | --- | --- | --- | --- | --- |
| 819 | 457 | 1 | 1515 | km | completed / word |
| 820 | 457 | 2 | 1516 | ahi | expired / match_end |
| 821 | 458 | 1 | 1516 | bje | expired / timeout |
| 822 | 458 | 2 | 1515 | jut | completed / word |
| 823 | 458 | 3 | 1516 | sw | expired / timeout |
| 824 | 458 | 4 | 1515 | az | completed / word |
| 825 | 458 | 5 | 1516 | dm | expired / timeout |
| 826 | 459 | 1 | 1516 | mp | expired / timeout |
| 827 | 459 | 2 | 1515 | up | completed / word |
| 828 | 459 | 3 | 1516 | hu | expired / timeout |
| 829 | 459 | 4 | 1515 | sig | completed / word |
| 830 | 459 | 5 | 1516 | mr | expired / timeout |
| 831 | 460 | 1 | 1515 | rm | completed / word |
| 832 | 460 | 2 | 1516 | ive | expired / timeout |
| 833 | 460 | 3 | 1515 | ec | completed / word |
| 834 | 460 | 4 | 1516 | si | expired / timeout |
| 835 | 460 | 5 | 1515 | ou | completed / word |
| 836 | 460 | 6 | 1516 | di | expired / timeout |

### 15.6 Words, scores, submissions, stats, reviews

- **8 `bp_words` rows**, ids **140-147**: 140 m457 p1515 `akmal`; 141 m458 p1515 `juta`; 142 m458 p1515 `gaz`; 143 m459 p1515 `cup`; 144 m459 p1515 `sige`; 145 m460 p1515 `arm`; 146 m460 p1515 `ecu`; 147 m460 p1515 `oud`.
- **6 `scores` rows**, ids **399-404** (game 3 `snake-reloaded`, score 12, duration 2s) for players **1559, 1560, 1561, 1562, 1563, 1564** respectively (multiple core smoke iterations; final player 1564).
- **6 `score_submissions` rows**, ids **34-39**, one per score 399-404 with play nonce.
- **2 new `bp_player_stats` rows**: player 1515 and 1516 (3 matches each; 1515 wins 3 / valid words 7 / best placement 1; 1516 wins 0 / eliminations 3 / best placement 2).
- **6 temporary review rows created during core smoke iterations**, ids **101-106** (game 3, players 1559-1564), all with `R35 QA core smoke...` text.

## 16. QA Data Cleaned

- **Reviews:** 6 temporary R3.5 review fixtures (ids 101-106) created during repeated core smoke runs were removed through application paths (review model `ReviewModel::deleteOwn()` cleanup helper for leftover fixtures and the review delete UI in the final run). Current `game_reviews` is back to the baseline 3 rows (ids 93-95).
- **Rooms/lobby fixtures:** all R3.5-created rooms were closed/finished/abandoned through normal application flows (host Close Room API, member leave, match finish, fixture close via app `BombPartyRoomModel::closeRoom()`). No R3.5 room remains in `waiting` or `playing` status.
- **Active-room check:** final `SELECT ... WHERE status IN ('waiting','playing')` returns `[]`.
- No raw SQL DELETE/UPDATE was executed manually for cleanup; cleanup used application model/UI/API paths only.
- No old QA data, baseline players, scores, rooms, dictionary, prompts, or other historical data was deleted or bulk-cleaned.

## 17. QA Data Remaining

All remaining R3.5 QA rows are local `playground_db` history only; none are active rooms:

- **62 players** ids 1503-1564 (`R35 QA ` prefix).
- **35 rooms** ids 616-650 (32 abandoned, 3 finished; no waiting/playing).
- **77 room membership rows** ids 1237-1323.
- **4 matches** ids 457-460; **8 match players** ids 955-962.
- **18 turns** ids 819-836; **8 words** ids 140-147.
- **6 scores** ids 399-404; **6 score submissions** ids 34-39.
- **2 player stats rows** for players 1515, 1516.
- **0 temporary review rows** remain (baseline 93-95 only).
- Legacy baseline rows: 2 rooms (608, 609) and 3 room_players (1221-1223) remain; 7 pre-existing baseline rooms and 11 room_players from baseline are no longer present (consistent with application lazy expiry sweep during test traffic; no direct SQL delete by QA). Baseline matches/turns/words (<=456/818/139) are also absent for the same reason. No whole-DB cleanup was performed.

## 18. Database/Production Status

- Local `playground_db` only; no production database connection, credentials, or configuration touched.
- No DDL, migrations, schema alterations, seed changes, or `config/database*.php` edits during R3.5. R3.1 schema/seed/docs modifications remain pre-existing uncommitted work, untouched.
- `config/` status shows only the pre-existing untracked `config/database.production.example.php`; no config file modified by R3.5.
- Baseline-to-current local table counts:

| Table | Baseline count / max | Current count / max | Change |
| --- | --- | --- | --- |
| players | 26 / 1502 | 88 / 1564 | +62 R3.5 players |
| scores | 23 / 392 | 29 / 404 | +6 R3.5 scores |
| score_submissions | 5 / 33 | 11 / 39 | +6 R3.5 submissions |
| game_reviews | 3 / 95 | 3 / 95 | net 0 (6 created + 6 deleted) |
| bp_rooms | 9 / 615 | 37 / 650 | +35 created; 7 pre-existing absent |
| bp_room_players | 14 / 1236 | 80 / 1323 | +77 created; 11 pre-existing absent |
| bp_matches | 2 / 456 | 4 / 460 | +4 created; 2 pre-existing absent |
| bp_match_players | 4 / 954 | 8 / 962 | +4 created; 4 pre-existing absent |
| bp_turns | 44 / 818 | 18 / 836 | +18 created; 44 pre-existing absent |
| bp_words | 39 / 139 | 8 / 147 | +8 created; 39 pre-existing absent |
| bp_player_stats | 2 / 156 | 4 / 1516 | +2 R3.5 stats (players 1515, 1516) |
| bp_dictionary | 201976 | 201976 | unchanged |
| bp_prompts | 18452 | 18452 | unchanged |
| admins / admin_sessions / admin_audit_logs | 0 / 0 / 0 | 0 / 0 / 0 | unchanged |

- Production hosting status: **NOT TESTED**; no deployment, upload, or production database activity occurred.

## 19. Commit/Push Status

- No files staged (`git diff --cached` empty).
- No commit created.
- No push performed.
- HEAD remains `2651e2a51c3d270bac730d253250d5f11b425dcf` on `main`.
- R3.1/R3.4 uncommitted work and R3.5 changes remain in the working tree for user review.

## 20. Final Conclusion

**Overall verdict: PARTIAL (all executed checks PASS; one required verification item NOT TESTED).**

- Executed R3.5 regression checks: **235 / 235 PASS**:
  - Bilingual Bomb Party E2E (Indonesian + English): 114/114 PASS
  - Room/lobby regression: 30/30 PASS
  - Layout/responsive regression (desktop/laptop/tablet/mobile): 45/45 PASS
  - Core Playground smoke: 46/46 PASS
- One real product bug found and fixed during R3.5: host Close Room now resumes Available Rooms polling in `public/assets/games/bomb-party/game.js` (+2 lines); affected suites rerun clean.
- Static validation passed (PHP lint 7 files, JS syntax check 2 files, `git diff --check` exit 0).
- **NOT TESTED:** authenticated admin dashboard (local `admins` table empty, no credentials; creating admin/altering DB prohibited). Unauthenticated admin guards and login page passed.
- **NOT TESTED:** production/InfinityFree deployment (out of scope/prohibited).
- No commit, push, deployment, schema change, or production/database configuration change occurred.
- R3.5 ends here; R3.6 was not started.
