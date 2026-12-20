# R3.4 — Bomb Party Language Hardening & Lobby UI Polish Report

Date: 2026-12-20
Scope: Local workspace only (`C:\xampp\htdocs\playground`). No production, deployment, database, migration, commit, or push changes.

---

## 1. Git Preflight

- Branch: `main`
- HEAD preserved: `2651e2a51c3d270bac730d253250d5f11b425dcf`
- Starting working tree contained the completed but uncommitted R3.1 changes (9 tracked modified files + 40 untracked files, including `R3_1_SCHEMA_SEED_DOCUMENTATION_SYNC_REPORT.md`).
- No `git reset`, `git clean`, or other destructive commands were run.
- No commits or pushes were made.
- Post-work working tree: 17 tracked modified files (9 R3.1 + 8 R3.4) and 41 untracked files (40 pre-existing + `app/Helpers/BombPartyLanguage.php`), plus this report (untracked).

## 2. Initial Findings

- Room language was accepted with soft/suffix coercion in the API (`(string) $payload['language']` style handling), so invalid values could silently become `id`.
- `BombPartyDictionary::getPrompt()` did not validate or scope by language.
- `BombPartyDictionary::countActivePrompts()` counted active prompts across languages rather than the requested language.
- `BombPartyDictionary::exists()` and `validateAnswer()` did not consistently scope word checks by language.
- Match flows relied on caller-supplied/browser preferences in places instead of deriving language from the persisted `bp_rooms` row inside locked transactions.
- Lobby copy in `views/games/bomb-party.php`, the controller meta description, and the room-list JS assumed private rooms and/or Indonesian-only gameplay.
- Lobby layout used a single narrow column for Create Room with Available Rooms as a separate card/stack, underusing desktop width; rules typography was plain and lacked Bomb Party hierarchy.
- Available Rooms was not rendered as a structured vertical list with code/host, player count, language, status, and explicit Join Room button with a good empty state.

## 3. Files Inspected

- `AGENTS.md`, `docs/PRD.md`, `docs/DESIGN.md`, `docs/DEVELOPMENT.md`
- `config/bomb_party.php`, `config/database.php`
- `app/Helpers/BombPartyLanguage.php` (new), `app/Helpers/BombPartyDictionary.php`, `app/Helpers/BombPartyConfig.php`, `app/Helpers/BombPartyAccess.php`
- `app/Controllers/Api/BombPartyApiController.php`, `app/Controllers/BombPartyController.php`, `app/Controllers/BaseController.php`
- `app/Models/BombPartyRoomModel.php`, `app/Models/BombPartyMatchModel.php`
- `views/games/bomb-party.php`, `views/layouts/main.php`
- `public/assets/games/bomb-party/game.js`, `bomb-party-client.js`, `bomb-party-view.js`, `game.css`
- `public/assets/css/fonts.css`, `tokens.css`, `base.css`, `layout.css`, `components.css`, `pixel.css`, `pages/game-play.css`
- `tools/test-bomb-party-foundation.php`, `tools/test-bomb-party-hardening.php`
- `database/schema.sql`, `database/seed.sql`, `database/seeds/bomb-party/manifest.json` (read-only verification of R3.1 preservation)

## 4. Files Changed

R3.4 files (all local, uncommitted):

| File | Change |
| --- | --- |
| `app/Helpers/BombPartyLanguage.php` | New centralized strict language helper. |
| `app/Helpers/BombPartyDictionary.php` | Language validation + language-scoped `exists()`, `validateAnswer()`, `getPrompt()`, `countActivePrompts()`. |
| `app/Controllers/Api/BombPartyApiController.php` | Strict create-room language validation (422 `INVALID_LANGUAGE`); validated language in `roomSummary()`. |
| `app/Models/BombPartyRoomModel.php` | Strict validation in `createRoom()`; validated language output in `listWaitingRooms()`/`buildState()`. |
| `app/Models/BombPartyMatchModel.php` | Locked room-language derivation in `submitWord()`; language validation in settings/start/rematch/turn/prompt paths. |
| `app/Controllers/BombPartyController.php` | Public bilingual meta description. |
| `views/games/bomb-party.php` | Public bilingual lobby copy, language labels, room-language hints, rules styling markup. |
| `public/assets/games/bomb-party/bomb-party-view.js` | Structured room cards, language/status labels, Join Room button. |
| `public/assets/games/bomb-party/game.css` | Wider two-column lobby, vertical Available Rooms list, rules typography, responsive rules. |

No other files were modified for R3.4. R3.1 tracked changes remain intact.

## 5. Room-Language Validation

- Central helper `App\Helpers\BombPartyLanguage`:
  - `DEFAULT = 'id'`
  - `SUPPORTED = ['id', 'en']`
  - `isValid($language)` requires `is_string($language) && in_array($language, ['id', 'en'], true)` (strict, case-sensitive, trims nothing).
  - `assertValid($language)` throws `InvalidArgumentException('Bomb Party language must be "id" or "en".')`.
  - `labels()` returns `['id' => 'Indonesian', 'en' => 'English']`; `label()` maps a validated language.
- API `createRoom()`:
  - Missing `language` key defaults to `id` (backward compatibility).
  - Present but invalid/non-string (e.g. `fr`, `EN`, `ID`, `""`, numeric, array) returns HTTP 422 with code `INVALID_LANGUAGE` and message `language must be "id" (Indonesian) or "en" (English).`
  - Validation occurs before rate limiting and model creation.
  - Old suffix-coercion logic removed.
- `BombPartyRoomModel::createRoom()` validates language before opening the transaction; inserts the validated value into `bp_rooms.language`.
- Join never accepts or updates language; reconnect/list/state read stored room language through `BombPartyLanguage::assertValid(... ?? DEFAULT)` instead of silently coercing invalid stored data.
- Verified by targeted tests: invalid values rejected with exception; API/room summary reject invalid stored values; create passes validated language onward.

## 6. `getPrompt()` Fix

- Signature preserved: `getPrompt(string $prompt, string $language = BombPartyLanguage::DEFAULT)`.
- `BombPartyLanguage::assertValid($language)` runs at the top of the method before any `PDO::prepare()`.
- SQL now filters both `prompt = ? AND language = ?`, so a prompt from another language cannot be returned.
- Missing prompt still returns `null`; returned row shape unchanged (callers unaffected).
- Caller audit: the only repository caller is `tools/test-bomb-party-foundation.php:261` (`getPrompt('an')`), which relies on the preserved `'id'` default and still works.
- Tests passed: default (`id`) returns the `id` row; explicit `en` returns the `en` row even for same prompt text; missing returns `null`; invalid (`fr`, `ID`) throws before query.

## 7. `countActivePrompts()` Fix

- Signature preserved: `countActivePrompts(string $language = BombPartyLanguage::DEFAULT)`.
- Validates language with `BombPartyLanguage::assertValid()` and filters `WHERE is_active = 1 AND word_count >= ? AND language = ?`, so it counts only eligible active prompts for the requested language.
- Never returns a combined bilingual total.
- Caller audit: the only repository caller is `tools/test-bomb-party-foundation.php:266` (`countActivePrompts()`), preserving the `'id'` default behavior.
- Tests passed with an isolated SQLite fixture: eligible `id` = 3 (excludes low word-count and inactive), eligible `en` = 3, default = `id` count, invalid (`de`) throws.

## 8. Language-Flow Audit

- **Create Room**: client sends `{ max_players, language }`; API strictly validates; model stores validated language. Verified browser request body `{"_token":"qa-token","language":"en","max_players":8}` when English selected.
- **Available Rooms**: `listWaitingRooms()` reads persisted room language and validates it; each room summary carries `language`.
- **Join Room**: client posts only `{ code }`; API/model ignore language input entirely. Joined room state returns stored room language.
- **Match initialization**: `startMatch()`/`settingsSnapshot()` validate and use the room's stored language.
- **Prompt selection**: `selectPrompt()` filters `bp_prompts` by active, word count, and the room language; fallback also filters by room language. Tests confirm no cross-language fallback/selection even when all prompts in language are used.
- **Dictionary/answer validation**: `submitWord()` derives language from the locked `bp_rooms` row inside the transaction (browser preference cannot override); `validateAnswer()`/`exists()` scope checks by that language.
- **Rematch/next turn**: `startRematchLocked()`, `createNextTurnLocked()`, `createTurn()` validate/pass room language.
- **Reconnect/refresh**: `buildState()` returns the stored validated language; `roomSummary()` validates it for the API response.
- Room language is immutable after creation: room model has no `UPDATE bp_rooms ... language`; join does not write language; tests assert join API source contains no `language` handling and room model has no language update statement.

## 9. UI Copy Fixes

- `views/games/bomb-party.php`:
  - Added `use App\Helpers\BombPartyLanguage;` and language labels from `BombPartyLanguage::labels()`.
  - Hero/lead copy is public and bilingual (Indonesian or English), no longer implies private rooms or Indonesian-only words.
  - Create Room panel explains public rooms, room list, and joining by code.
  - Language label is "Room language" with hint; options show Indonesian (default) and English.
  - Empty room state copy: "No public rooms are waiting right now. Create a new room and share its code!" and heading "No active rooms".
  - Arena prompt hint: "A word in the room language"; answer hint: "A real word in the room language".
  - Rules copy mentions typing a word in the room's language (Indonesian or English).
  - Rules header/note use the default selected language label from `BombPartyLanguage::DEFAULT` rather than hard-coded assumptions.
- `app/Controllers/BombPartyController.php`: meta description now "Public bilingual multiplayer word game: build Indonesian or English words before the bomb explodes."
- `public/assets/games/bomb-party/bomb-party-view.js`: room card language labels handle `en`/`id` with an `Unknown` fallback (no silent mislabel), status label "Waiting".
- Checks: no `private` wording in Bomb Party UI view, no stale "Indonesian word(s)" phrasing, no Indonesian-only assumption found in remaining Bomb Party UI/controller files.

## 10. Lobby Font/Typography Changes

- No new fonts, CDNs, external imports, or dependencies introduced. Reused existing local fonts already loaded by the layout: `Inter` (body), `Pixelify Sans` (display titles), `Silkscreen` (pixel/eyebrow labels).
- Existing font loading verified in browser: `Inter`, `Pixelify Sans`, `Silkscreen` loaded.
- Bomb Party-specific styles only (`.bp-*` classes), no global selector changes, no inline styles in view markup.
- Rules typography improved for readability: eyebrow using pixel font, title using Pixelify Sans, body list using Inter 16px/26.4px line-height, consistent spacing/hierarchy, numbered markers.
- Existing animations/keyframes and `prefers-reduced-motion` blocks preserved; no animation removed or disabled.

## 11. Game-Explanation Styling Changes

- Restructured the rules/explanation section markup with `.bp-rules__eyebrow`, `.bp-rules__title`, `.bp-rules__list`, `.bp-rules__note` classes.
- Styled as a cohesive Bomb Party card: themed eyebrow, display title, readable Inter body with comfortable line-height/spacing, consistent numbered markers, note callout, constrained readable max-width (1080px centered on desktop).
- Verified in browser at 1600px: rules width 1080px with 200px side gaps, Inter body font, Pixelify Sans title, Silkscreen eyebrow, 16px/26.4px body metrics.

## 12. Create Room / Available Rooms Layout Changes

- `.bp-lobby.container` widened to `max-width: 1480px` with responsive horizontal padding, reducing excessive side whitespace without merely enlarging everything.
- `.bp-grid` on desktop now uses two balanced columns: `minmax(0, 0.95fr) minmax(0, 1.05fr)`.
  - Left: Create Room panel (`[data-bp-entry]`), full width within its column (old narrow max-width removed), existing fields and functionality preserved.
  - Right: Available Rooms panel with vertical structured room list.
- Room/arena panels span full grid (`grid-column: 1 / -1`) so entering a room transitions cleanly.
- Available Rooms list `.bp-room-list__items` is a vertical flex stack with internal scroll on desktop (`max-height: min(58vh, 560px)`, `overflow-y: auto`).
- Each room item shows room code identity, host, player count, language, status, and an explicit full-width "Join Room" button with safe minimum height.
- Attractive empty state with themed icon/label, title, and guidance copy.
- Join button uses delegated click handling (`[data-bp-join-room]`) and posts only the room code.
- No API behavior, polling intervals, timer behavior, room data structure, or PASS features were altered for layout.

## 13. Responsive UI QA

Browser QA was performed with Chromium via the in-app browser against a temporary local PHP static fixture server (`127.0.0.1:8765`) that rendered the real Bomb Party view markup, real local CSS/JS assets, and a mock `fetch` (no project database, no production, no DB mutation). Fixtures and server were removed after QA. No console errors were recorded in any run.

Measured viewports (fixture rendered inside iframes at exact widths, real CSS + JS):

| Width | Layout | Lobby width | Overflow | Join clipped | Notes |
| --- | --- | --- | --- | --- | --- |
| 1600 | Two columns (650 / 718) | 1480 | No | No | Internal room-list scroll active (max 560px), 6 cards |
| 1440 | Two columns (629 / 695) | 1425 | No | No | Internal scroll active |
| 1280 | Two columns (558 / 617) | 1265 | No | No | Internal scroll active |
| 1024 | Two columns (445 / 492) | 1009 | No | No | Internal scroll active |
| 901 | Two columns (390 / 431) | 886 | No | No | Just above stack breakpoint |
| 900 | Stacked single column | 885 | No | No | Internal scroll removed (`overflow-y: visible`) |
| 820 | Stacked single column | 805 | No | No | Tablet portrait |
| 768 | Stacked single column | 753 | No | No | Tablet portrait |
| 600 | Stacked single column | 585 | No | No | |
| 430 | Stacked single column | 415 | No | No | |
| 390 | Stacked single column | 375 | No | No | Mobile |
| 360 | Stacked single column | 345 | No | No | Mobile |
| 320 | Stacked single column | 305 | No | No | Small mobile, no overflow |

Additional checks:
- Empty room state at 1440px: visible 635×220, two-column preserved, no overflow.
- Empty room state at 390px: visible 307×222, stacked, no overflow.
- Browser default 1000px viewport: two-column, empty state visible (436×220), no overflow, no console errors.
- Card-level overflow check: no card content overflowed its container at any tested width; Join Room buttons never clipped.
- Fonts loaded across viewports: Inter, Pixelify Sans, Silkscreen.
- Desktop/tablet/mobile visual screenshots captured; no visual breakage or new JS/CSS errors observed.
- Functional browser checks on the fixture:
  - Create Room with English selected: dispatched POST `/api/bomb-party/rooms` with `{"_token":"qa-token","language":"en","max_players":8}`, entered room `888777`, switched to room view, hid lobby panels, no errors.
  - Join Room from Available Rooms list: clicked Join on `482913`, dispatched POST `/api/bomb-party/rooms/join` with `{"_token":"qa-token","code":"482913"}`, switched to room view showing room `482913`, hid Available Rooms/entry panels, no errors.
  - Empty rooms response renders the styled empty state.

## 14. Targeted Testing

Temporary test script (outside repo, in `%TEMP%\opencode\r34-test.php`) executed against local PHP with an isolated in-memory SQLite database; **no project/local/production DB connection was made**.

Result: **116 passed, 0 failed**.

Coverage:
- Language helper: valid `id`/`en`; rejects `ID`, `EN`, `fr`, `''`, whitespace variants, `id;`, `english`, `null`, `1`, array; defaults; labels; `assertValid` exception message.
- Dictionary: language-scoped `getPrompt` (default, `id`, `en`, missing, invalid throws before query), `countActivePrompts` (default/`id`/`en` eligibility counts, invalid throws), `exists` per language, `validateAnswer` per language including cross-language rejection, prompt mismatch, format errors, already-used handling, invalid language throws.
- Match model: `settingsSnapshot` preserves `en`/`id` and rejects invalid; `selectPrompt` fallback stays in room language (both `id` and `en` scenarios) and avoids used prompts, rejects invalid language.
- Room model: `createRoom` rejects invalid/uppercase/empty language before transaction; no language update statement in source; join path does not write language.
- API: `roomSummary` preserves `en`/`id` and rejects invalid; create validation uses helper and returns 422 `INVALID_LANGUAGE`; old coercion removed; joinRoom source ignores language input.
- View render: two-column `.bp-grid`, entry panel before room list, `<ul class="bp-room-list__items">`, Indonesian default + English options, public rooms copy, "Room language", bilingual hints, styled rules markers, no `private`/stale Indonesian-word wording, no inline `style=` attribute.
- Controller: public bilingual meta description, no "Private multiplayer".
- CSS: balanced braces, 1480px lobby, two-column grid, entry max-width removed, full-span room/arena, vertical flex room list with internal scroll, Join button full-width/min-height, 900px stack breakpoint, mobile scroll removal, rules styling, reduced-motion preserved, no `@import` or external URLs.
- JS: room card code/host identity, players/language/status facts, id/en/Unknown language labels, explicit Join Room button with `data-bp-join-room`, create passes language, join posts only code, delegated join click wiring.

Static checks:
- `php -l` clean for `BombPartyLanguage.php`, `BombPartyDictionary.php`, `BombPartyApiController.php`, `BombPartyController.php`, `BombPartyRoomModel.php`, `BombPartyMatchModel.php`, `views/games/bomb-party.php`.
- `node --check` clean for `game.js`, `bomb-party-view.js`, `bomb-party-client.js`, and all other Bomb Party JS files.
- `git diff --check` clean (only CRLF normalization warnings from Git).

## 15. Regressions Run

- Existing callers of `getPrompt('an')` and `countActivePrompts()` in `tools/test-bomb-party-foundation.php` audited; defaults preserve prior behavior (`id`-scoped, now correctly language-filtered).
- R3.1 schema/seed/manifest/docs diffs remain intact and unmodified by R3.4.
- `config/bomb_party.php` unchanged: public enabled, controlled test disabled, caps 2 rooms / 8 players / 8 spectators, countdown 5000ms, handoff 0ms, 3 lives, fuse 15000–28000ms.
- Full E2E multiplayer was intentionally not run (would require/mutate the main database); browser checks used mocked responses only.
- Existing Bomb Party lobby animations and `prefers-reduced-motion` blocks preserved.
- No new JS/CSS console errors in QA runs.

## 16. Database Changes

None.

- No schema, migration, seed, manifest, or data changes were made for R3.4.
- R3.1 database files remain as-is in the working tree, untouched by this task.
- No database connections were made to local or production databases for R3.4 testing; tests used an isolated in-memory SQLite fixture only.

## 17. Production Status

Untouched.

- No production files, configs, credentials, database, or hosting dashboards were modified.
- No deployment, upload, or remote command was executed.
- Production target remains unchanged (Bomb Party PUBLIC, no allowlist).

## 18. Commit / Push Status

- No commit created.
- No push performed.
- Branch remains `main` at HEAD `2651e2a51c3d270bac730d253250d5f11b425dcf`.
- R3.1 and R3.4 changes remain uncommitted in the working tree as requested.

## 19. Conclusion

**PASS**

All R3.4 objectives were implemented and verified locally: strict language validation and helper, language-scoped prompt lookup/count/validation, immutable room-language flow through match logic, corrected public/bilingual UI copy, and a polished responsive two-column lobby with structured vertical Available Rooms list and styled rules explanation. No database, production, commit, or push changes were made. Browser QA at desktop/tablet/mobile widths showed no overflow, clipped Join buttons, or console errors, and targeted tests passed 116/116.
