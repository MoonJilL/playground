# Bomb Party Hosting Measurement Preparation

**Status:** Prepared for Phase 4.9a. No production measurement has been taken yet.
**Hosting:** InfinityFree free tier (only allowed production hosting).
**Feature flag:** `bomb_party.enabled = false` until measurement passes.

## 1. Why this document exists

Bomb Party is a polling multiplayer game on shared hosting with a hard daily
hit limit. Local XAMPP tests prove correctness, not hosting capacity. This
document records the baseline, what to measure, how to measure it without SSH
or logs, and the thresholds for enabling the feature.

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

Record before enabling Bomb Party anywhere:

| Item | Where to read it | Value |
|---|---|---|
| Daily hits used (idle site) | InfinityFree client area → statistics | _to fill on deployment_ |
| Average hits per normal page visit | Client area over 24h, or DevTools network count | _to fill_ |
| Entry process failures | Client area → entry processes | _to fill_ |
| MySQL overload incidents | Client area / hosting notices | _to fill_ |
| Normal site DAU / peak concurrency | Operator knowledge | _to fill_ |

Local baseline is not a hosting baseline: XAMPP has no hit quota.

## 4. What to measure

For each Bomb Party session:

1. **Hits per match** - total requests during a full match, including page load.
2. **Hits per hour at cap** - 2 active rooms running continuously.
3. **Entry process failures** - any failed request or account warning.
4. **Polling stop behavior** - requests stop when the tab is hidden, the
   connection drops, or the match finishes.
5. **Page weight** - assets loaded by the Bomb Party page.
6. **MySQL load** - slow queries or hosting notices during concurrent matches.

## 5. How to measure without SSH or logs

1. **InfinityFree client area** - read the daily hits counter and entry process
   graph before and after a controlled session. The delta is the session cost.
2. **Browser DevTools → Network** - with "Preserve log" enabled, count requests
   for one player from lobby join to match end. Filter by `/api/bomb-party/`.
   Group by endpoint and interval.
3. **Multiple players** - run 2, 4, and 8 player sessions in separate
   browsers/incognito windows and count per player, then multiply and compare
   with the client-area delta.
4. **Hidden-tab check** - switch away for 5 minutes and confirm no new
   `/api/bomb-party/state` requests appear.
5. **Lobby backoff check** - idle in lobby for 5 minutes and confirm the
   interval grows to 8 s and then 15 s.
6. **Spectator check** - one external spectator must poll at 12 s, not 2 s.
7. **Two-room stress** - run 2 rooms concurrently for 30 minutes and watch
   entry process failures.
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
limit, not a capacity target.

## 7. Thresholds for enabling

Enabling requires all of the following on real hosting:

- One 4-player match ≤ 800 hits.
- One 8-player match (up to 12 min) ≤ 2,500 hits.
- No entry process failure during a 30-minute 2-room stress run.
- No MySQL overload notice.
- Polling stops when hidden/finished; lobby backoff observed.
- Daily reserve remains ≥ 20,000 hits after the test day.

If a threshold fails: lower `limits.max_active_rooms` to 1, raise poll
intervals, reduce spectator slots, or keep the feature disabled.

## 8. Recording template

| Date | Rooms | Players | Duration | Hits (client area delta) | Hits (DevTools sum) | Entry failures | Notes |
|---|---:|---:|---:|---:|---:|---:|---|
| _pending_ | | | | | | | |

## 9. Rules

- Do not enable the feature publicly to take a measurement; use a test account
  or a maintenance window.
- Do not assume the design budget is the measured budget until section 8 has
  real rows.
- Re-measure after any change to poll intervals, page assets, or room caps.
