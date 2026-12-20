# Bomb Party Hosting Measurement & Monitoring

**Status:** Bomb Party is **implemented and PUBLIC** (`config/bomb_party.php`:
`enabled => true`, `controlled_test.enabled => false`, no allowlist; row
`bomb-party` in `database/seed.sql`: `is_active = 1`, `is_featured = 1`,
`sort_order = 7`). The bilingual Indonesian/English dictionary and prompt seeds
are part of the deployment package. Production hosting measurement on
InfinityFree has **not** been recorded yet; this document is the monitoring plan
and recording template for the public launch. Fresh-install verification is
deferred to R3.2.
**Hosting:** InfinityFree free tier (only allowed production hosting).
**Feature flag:** `bomb_party.enabled = true` for public mode; the
`controlled_test` block remains closed.

## 1. Why this document exists

Bomb Party is a polling multiplayer game on shared hosting with a hard daily
hit limit. Local XAMPP tests prove correctness, not hosting capacity. This
document defines the hosting baseline to record, what to measure, how to
measure it without SSH or logs, and the guardrails for public operation and
room-cap tuning.

## 2. Known hosting limits

| Limit | Value | Consequence |
|---|---|---|
| Daily hits | 50,000 per day | Every HTML, CSS, JS, image, font, and AJAX request counts; exceeding it takes the account offline for 24 hours |
| Entry processes | Limited per account | Concurrent requests, especially background polling, can fail or suspend the account |
| File size | 1 MB HTML/PHP/JS, 10 MB other, 20 MB PHP upload | Lexicon seed chunks stay under 2 MB |
| Database size | No hard limit documented | Query load is monitored; MySQL overload can suspend the account |
| `max_allowed_packet` | Small (about 3 MB) | Seed uses 500-row batches |
| Runtime | No WebSocket, SSE, cron, SSH, Node.js, or persistent processes | Polling and lazy cleanup only |

References are listed in `docs/BOMB_PARTY_ARCHITECTURE.md` §2.1.

## 3. Baseline

Record before and immediately after the public deployment window:

| Item | Where to read it | Value |
|---|---|---|
| Daily hits used (idle site) | InfinityFree client area → statistics | _to fill on deployment_ |
| Average hits per normal page visit | Client area over 24h, or DevTools network count | _to fill_ |
| Entry process failures | Client area → entry processes | _to fill_ |
| MySQL overload incidents | Client area / hosting notices | _to fill_ |
| Normal site DAU / peak concurrency | Operator knowledge | _to fill_ |

Local baseline is not a hosting baseline: XAMPP has no hit quota. R3.1 did not
connect to, measure, or modify production hosting.

## 4. What to measure

For each Bomb Party session:

1. **Hits per match** - total requests during a full match, including page load.
2. **Hits per hour at cap** - 2 active rooms running continuously (current
   `limits.max_active_rooms = 2`).
3. **Entry process failures** - any failed request or account warning.
4. **Polling stop behavior** - requests stop when the tab is hidden, the
   connection drops, or the match finishes; waiting-room list polling (20 s)
   stops when the player is in a room or the tab is hidden.
5. **Page weight** - assets loaded by the Bomb Party page (bilingual assets in
   `public/assets/games/bomb-party/`).
6. **MySQL load** - slow queries or hosting notices during concurrent matches
   and while language-specific dictionary/prompt queries run.

## 5. How to measure without SSH or logs

1. **InfinityFree client area** - read the daily hits counter and entry process
   graph before and after a session. The delta is the session cost.
2. **Browser DevTools → Network** - with "Preserve log" enabled, count requests
   for one player from lobby join to match end. Filter by `/api/bomb-party/`.
   Group by endpoint and interval.
3. **Multiple players** - run 2, 4, and 8 player sessions in separate
   browsers/incognito windows and count per player, then multiply and compare
   with the client-area delta. Use rooms in both `id` and `en` languages to
   confirm the bilingual flow.
4. **Hidden-tab check** - switch away for 5 minutes and confirm no new
   `/api/bomb-party/rooms/{code}/state` or `/api/bomb-party/rooms/list`
   requests appear.
5. **Lobby backoff check** - idle in lobby for 5 minutes and confirm the
   interval grows to 8 s and then 15 s.
6. **Spectator check** - one external spectator must poll at 12 s, not 2 s.
7. **Two-room stress** - run 2 rooms concurrently for 30 minutes and watch
   entry process failures. Do not run this against production without explicit
   approval; prefer ordinary traffic observation or a maintenance window.
8. **Daily reconciliation** - at end of day compare measured hits with the
   client-area counter; explain any gap (static assets, admin pages, other
   traffic).

## 6. Expected budget (design targets)

From `docs/BOMB_PARTY_ARCHITECTURE.md` §8, to compare against measurement:

| Scenario | Duration | Expected hits |
|---|---:|---:|
| 4 players | 6 min | ~620 |
| 8 players | 6 min | ~1,100 |
| 8 players | 12 min | ~2,005 |
| 4 players + 8 spectators | 6 min | ~1,060 |
| 4-player lobby idle | 30 min | ~650 |

Five full 4-player rooms running continuously would consume roughly the whole
daily reserve in about one hour. The launch cap of 2 active rooms is a safety
limit, not a capacity target. These are design estimates until section 8 has
real rows.

## 7. Guardrails and response thresholds

Bomb Party is already enabled for public use by approved product policy. The
following thresholds are monitoring triggers for tuning or temporary rollback,
not a retroactive pre-launch gate:

- One 4-player match should remain ≤ 800 hits.
- One 8-player match (up to 12 min) should remain ≤ 2,500 hits.
- No entry process failure during a 30-minute 2-room observation window.
- No MySQL overload notice.
- Polling stops when hidden/finished; lobby backoff observed.
- Daily reserve should remain ≥ 20,000 hits after an observation day.

If a threshold is exceeded or hosting warnings appear: lower
`limits.max_active_rooms` to 1, raise poll intervals, reduce spectator slots,
or temporarily set `enabled => false` through a reviewed server-local
configuration override. Do not change production database rows to toggle the
feature, and do not raise `max_active_rooms` to 5 without measurement data.

## 8. Recording template

| Date | Rooms | Players | Duration | Hits (client area delta) | Hits (DevTools sum) | Entry failures | Notes |
|---|---:|---:|---:|---:|---:|---:|---|
| _pending_ | | | | | | | |

## 9. Rules

- Do not run synthetic load tests against production that risk exhausting the
  daily hit quota or entry processes without explicit approval; use ordinary
  traffic observation, DevTools, and client-area statistics first.
- Do not change production database configuration or rows during a measurement
  unless the change is part of an approved deployment/migration procedure.
- Do not assume the design budget is the measured budget until section 8 has
  real rows; report hosting measurement as pending until recorded.
- Re-measure after any change to poll intervals, page assets, room caps, or
  bilingual UI.
- Keep `config/bomb_party.php` (`enabled => true`, `controlled_test.enabled =>
  false`), `database/seed.sql` (`is_active = 1`, `is_featured = 1`,
  `sort_order = 7`), and the documentation synchronized.
