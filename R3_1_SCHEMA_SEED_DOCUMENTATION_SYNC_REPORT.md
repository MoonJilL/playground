# R3.1 Schema, Seed, Manifest, and Documentation Sync Report

**Date:** 2026-12-20

**Branch:** `main`

**HEAD:** `2651e2a51c3d270bac730d253250d5f11b425dcf` (`2651e2a`)

**Scope:** R3.1 schema/seed/manifest/documentation synchronization only. No production changes, no database mutations, no fresh-install execution, no deployment, no commit, and no push were performed.

## 1. Executive Summary

R3.1 synchronized `database/schema.sql`, `database/seed.sql`, `database/seeds/bomb-party/manifest.json`, deployment guidance, and technical documentation with HEAD under the approved **Bomb Party PUBLIC** policy.

Key outcomes:

- Schema now matches the bilingual composite primary keys: `bp_dictionary (word, language)` and `bp_prompts (prompt, language)`.
- `database/seed.sql` now activates and features `bomb-party` (`is_active = 1`, `is_featured = 1`, `sort_order = 7`) with PUBLIC bilingual copy; other games were left unchanged.
- Bomb Party manifest now describes both active languages (`id` and `en`) with verified counts, filenames, byte sizes, and active-prompt counts.
- Deployment manifest, production import guide, upload checklist, and technical docs now separate fresh install from upgrade, describe 9 migrations and 6 seed package files, and never instruct re-importing `schema.sql` into a populated database.
- False "all seeds are idempotent" wording was corrected: Indonesian seed SQL files use `ON DUPLICATE KEY UPDATE`; the two English seed SQL files use plain `INSERT INTO` and are one-time imports while `en` data is absent.
- Two code-level consistency gaps related to language filtering and stale UI copy were identified and documented, but intentionally not modified in R3.1.

Status summary:

| Area | Status |
|---|---|
| Schema/seed/manifest static synchronization | Verified PASS |
| Documentation synchronization | Verified PASS |
| Public Bomb Party configuration in files/docs | Verified PASS |
| Fresh-install/migration/seed execution | Not Tested (R3.2) |
| Production DB state and hosting limits | Not Tested |

## 2. Git Preflight

| Item | Result | Status |
|---|---|---|
| Branch | `main` | Verified PASS |
| HEAD | `2651e2a51c3d270bac730d253250d5f11b425dcf` | Verified PASS |
| Pre-existing untracked files preserved | 39 files preserved | Verified PASS |
| Tracked files modified | 9 files | Verified PASS |
| Untracked deployment docs updated in place | 3 files (`DEPLOYMENT_MANIFEST.md`, `PRODUCTION_DATABASE_IMPORT_GUIDE.md`, `DEPLOYMENT_UPLOAD_CHECKLIST.md`) | Verified PASS |
| New file created in R3.1 | This report only (`R3_1_SCHEMA_SEED_DOCUMENTATION_SYNC_REPORT.md`) | Verified PASS |
| `git diff --check` | Exit 0; only LF/CRLF informational warnings | Verified PASS |
| Commit / push | Not performed (stopped for approval) | Verified PASS |
| Destructive Git commands | None used | Verified PASS |

## 3. Files Inspected

- `AGENTS.md`, `docs/PRD.md`, `docs/DESIGN.md`, `docs/DEVELOPMENT.md`, `docs/DATABASE.md`, `docs/GAME_DEVELOPMENT.md`, `docs/BOMB_PARTY_ARCHITECTURE.md`, `docs/BOMB_PARTY_HOSTING_MEASUREMENT.md`
- `database/schema.sql`, `database/seed.sql`, `database/seeds/bomb-party/manifest.json`
- All 9 files in `database/migrations/`
- All 5 seed SQL files in `database/seeds/bomb-party/` (dictionary and prompts, Indonesian and English)
- `config/bomb_party.php` (HEAD comparison, read-only), `config/database.production.example.php` (read-only reference)
- `DEPLOYMENT_MANIFEST.md`, `PRODUCTION_DATABASE_IMPORT_GUIDE.md`, `DEPLOYMENT_UPLOAD_CHECKLIST.md`
- Read-only code-gap inspection: `app/Helpers/BombPartyDictionary.php`, `views/games/bomb-party.php`

No changes were made to raw dictionary/prompt source data, gameplay/API code, JavaScript/PHP runtime code, local/secret configuration, or production.

## 4. Files Changed

### Tracked files modified (9)

1. `database/schema.sql`
2. `database/seed.sql`
3. `database/seeds/bomb-party/manifest.json`
4. `docs/BOMB_PARTY_ARCHITECTURE.md`
5. `docs/BOMB_PARTY_HOSTING_MEASUREMENT.md`
6. `docs/DATABASE.md`
7. `docs/DEVELOPMENT.md`
8. `docs/GAME_DEVELOPMENT.md`
9. `docs/PRD.md`

### Untracked deployment documents updated in place (3)

1. `DEPLOYMENT_MANIFEST.md`
2. `PRODUCTION_DATABASE_IMPORT_GUIDE.md`
3. `DEPLOYMENT_UPLOAD_CHECKLIST.md`

### Newly created (1, excluded from upload)

1. `R3_1_SCHEMA_SEED_DOCUMENTATION_SYNC_REPORT.md`

No PHP, JavaScript, CSS, configuration, `.htaccess`, or raw data files were changed. PHP lint was therefore not required in R3.1.

## 5. Database Schema Changes

`database/schema.sql` was synchronized as follows:

| Item | Result | Status |
|---|---|---|
| File size / SHA-256 | 18,506 B / `2ed64e712eacb45041ecc3f0093d09f5895ee7faa850831e6e0006e37c7141bd` | Verified PASS |
| Table count | 18 tables (9 platform + 9 `bp_*`) | Verified PASS |
| Destructive statements | 18 `DROP TABLE IF EXISTS`, matching 18 `CREATE TABLE` | Verified PASS |
| `bp_dictionary` PK | `PRIMARY KEY (word, language)` | Verified PASS |
| `bp_dictionary` index | `idx_bp_dictionary_language_word (language, word)` | Verified PASS |
| `bp_prompts` PK | `PRIMARY KEY (prompt, language)` | Verified PASS |
| `bp_prompts` index | `idx_bp_prompts_language_active_count (language, is_active, word_count)` | Verified PASS |
| `language` columns | Present on `bp_rooms`, `bp_dictionary`, `bp_prompts` with default `id` | Verified PASS |
| `score_submissions` | Present in schema | Verified PASS |
| Default admin | No admin `INSERT` in schema or seed | Verified PASS |
| Database execution | Not run; local/production DB untouched | Not Tested |

## 6. Migration Inventory

Total: **9 migrations, 24,267 bytes**, required order:

| # | File | Bytes | SHA-256 | Change |
|---:|---|---:|---|---|
| 1 | `2026-12-11_phase-4.8_game_reviews.sql` | 1,443 | `fab63aaa3751b60863911c436b20355b0947fd1cb4d95359a6ba4788dd26afa6` | `game_reviews` table via `CREATE TABLE IF NOT EXISTS` |
| 2 | `2026-12-11_phase-5.1_score_submissions.sql` | 1,300 | `dbecb172c53275449bbd43ae7eeca1a3681c058d55a59feb0e9cd56e280bfd52` | `score_submissions` table via `CREATE TABLE IF NOT EXISTS` |
| 3 | `2026-12-15_phase-4.9a_bomb_party_foundation.sql` | 9,832 | `668b9da8e85b6712118f2a907d08e32510fe9f66dcd8254a2aef3440fccf7351` | 9 `bp_*` tables via `CREATE TABLE IF NOT EXISTS` |
| 4 | `2026-12-15_phase-4.9b_bomb_party_lobby.sql` | 926 | `fbf92ba068af063381e79242d231b7248656a4dbc5453f265f13d8ecaf9bb591` | `bp_room_players.ready`; `information_schema`/`PREPARE` guard |
| 5 | `2026-12-17_phase-4.9d_bomb_party_rematch.sql` | 1,274 | `1ee491e0c3a3c7c44fab61d4f736f4807be3782dee7de5a9e2a9e390d8751a05` | `bp_rooms.rematch_expires_at`; guarded |
| 6 | `2026-12-19_phase-9e-2_bomb_party_lives.sql` | 1,220 | `5a7a84e92629f7b9551edcba5e7d8947d41cbd36f1281a0b14f5329c83e2c5a3` | `bp_match_players.lives_remaining` default 3; guarded |
| 7 | `2026-12-20_phase-bomb-party-language.sql` | 3,762 | `2b14ed85f49092f9423fcef34a634824150b4b5110994440d73c3a90aa22f4e5` | `language` columns/indexes; guarded |
| 8 | `2026-12-20_phase-bomb-party-dictionary-pk.sql` | 2,312 | `e4cdbd5c5948d00559479cab83bbd6f5566af2648d47313f795d07f3a66712b6` | `bp_dictionary` composite PK; guarded |
| 9 | `2026-12-20_phase-bomb-party-prompts-pk.sql` | 2,198 | `af786629220bb3b6f1120ec698f2819e07e8c55bb9ad670ed4612848e17cbca9` | `bp_prompts` composite PK; guarded |

Verification:

- All 9 files are additive; no `DROP TABLE`, `DROP COLUMN`, `TRUNCATE`, `DELETE FROM`, or `REPLACE INTO` statements found.
- Migration #7 (`language`) must execute before #8 (`dictionary-pk`) and #9 (`prompts-pk`).
- Manifest section A migration listing order was corrected to match the required execution order (#7 language, #8 dictionary-pk, #9 prompts-pk), matching the guide and manifest section E.2.
- Actual migration execution on a database: **Not Tested**.

## 7. Seed Inventory

### Platform seed

`database/seed.sql`: 4,542 B, SHA-256 `a565847ba53c9c80eb1253b9aaa67f2015c891443c2f6d743eff516a9376ed02`.

- 6 categories, 7 games.
- `bomb-party`: `is_active = 1`, `is_featured = 1`, `sort_order = 7`, PUBLIC bilingual description/instructions, `game_path = 'games/bomb-party/index.php'`.
- Other 6 games unchanged in behavior/values.
- Plain `INSERT INTO` without `ON DUPLICATE KEY UPDATE`: one-time fresh-install seed only.

### Bomb Party seed package (5 SQL files + manifest = 6 files, 5,003,221 B)

| # | File | Bytes | SHA-256 | Rows | Idempotency |
|---:|---|---:|---|---:|---|
| 1 | `dictionary/bomb_party_dictionary_001.sql` | 1,897,281 | `3348f9def2babed11d956c1073a8ede211c296f3f743d0aa1cfab1891f47befb` | 90,000 `id` words | `ON DUPLICATE KEY UPDATE` (180/180 INSERTs) |
| 2 | `dictionary/bomb_party_dictionary_002.sql` | 934,930 | `62b1f6b16f90c70f0ef654bab652c0d3a1766b7a01cc7f5b9ffb34be63bb68e8` | 44,025 `id` words | `ON DUPLICATE KEY UPDATE` (89/89) |
| 3 | `dictionary/bomb_party_dictionary_en_001.sql` | 1,911,973 | `810a8a54af36e7d19087b594c4ee1bf648c1324746acf897eb27d91a2a960e8a` | 67,951 `en` words | Plain `INSERT INTO` (136 INSERTs, 0 upserts) |
| 4 | `prompts/bomb_party_prompts_001.sql` | 248,350 | `45f9e819ef752d1439a9a3f21d2b1b41fc67aa24463b5cbf9d6d0064363ebc17` | 18,252 `id` prompts, 2,239 active | `ON DUPLICATE KEY UPDATE` (37/37) |
| 5 | `prompts/bomb_party_prompts_en_001.sql` | 5,303 | `249592156595cbd3e2daa4fec62d70bf40a5912c4a27f94cb6c36b7ced701196` | 200 `en` prompts, 200 active | Plain `INSERT INTO` (1 INSERT, 0 upserts) |

Totals verified against SQL rows and documentation:

| Language | Words | Prompts | Active prompts |
|---|---:|---:|---:|
| Indonesian (`id`) | 134,025 | 18,252 | 2,239 |
| English (`en`) | 67,951 | 200 | 200 |
| **Total** | **201,976** | **18,452** | **2,439** |

Documentation correction: all affected docs now state that only Indonesian seed files can be refreshed safely; English seed files are one-time imports while `en` data is absent. Recovery guidance now says: on an empty fresh-install database, reset via `schema.sql` and retry; on a populated database, stop, restore backup, and review before continuing, never blindly re-import.

Seed SQL execution/import: **Not Tested**.

## 8. Manifest Synchronization

`database/seeds/bomb-party/manifest.json`: 5,384 B, SHA-256 `39abe192bd57c879685f4c5f3d90d36bde3c255d9d9ea403c972d3af0cdb705c`.

Validated:

- Valid JSON (`json_decode` succeeded).
- `languages.id` and `languages.en` both have `status: "active"`.
- Counts, active counts, filenames, paths, and byte sizes match actual files and SQL rows.
- `seed_sql_files = 5`, `seed_package_files_including_manifest = 6`.
- Totals: languages 2, words 201,976, prompts 18,452, active prompts 2,439.
- Composite-PK baseline documented in `schema_baseline`.
- Prompt criteria recorded: `word_count >= 30`, minimum 8 common words, prompt lengths and mix.

Deployment inventory manifest:

- Runtime set: **196 files / 8,478,355 bytes**, verified against manifest section A table rows.
- Excluded set: **69 files**, including this report.
- Optional set: **30 files / 739,157 bytes** (7 `docs/*.md` = 244,938 B; 8 raw data/license files = 494,219 B; 15 `.gitkeep` = 0 B).
- Production import guide and upload checklist contain the same HEAD, counts, hashes, 9 migrations, 6 seed package files, and bilingual PUBLIC Bomb Party policy.

Status: **Verified PASS** (static consistency).

## 9. Documentation Changes

Updated technical docs:

- `docs/PRD.md`: Bomb Party implemented, PUBLIC, bilingual status; counts; 9 migrations; composite PKs; game row flags.
- `docs/DEVELOPMENT.md`: Phase 8 fresh-vs-upgrade instructions, 9 migrations and 6 seed package files, PUBLIC bilingual status, Indonesian upsert vs English once-only distinction.
- `docs/DATABASE.md`: schema/table descriptions for `bp_dictionary`/`bp_prompts` composite PKs, `language` columns/indexes, full 9-migration list, seed procedure and corrected idempotency notes.
- `docs/BOMB_PARTY_ARCHITECTURE.md`: status updated to PUBLIC bilingual with R3.1 sync note; composite PKs and migration order reflected; seed idempotency corrected; Stickman Duel marked CANCELLED.
- `docs/BOMB_PARTY_HOSTING_MEASUREMENT.md`: rewritten/updated for PUBLIC bilingual monitoring and capacity assumptions.
- `docs/GAME_DEVELOPMENT.md`: current PUBLIC bilingual status and checklist details; stale "Gated" heading corrected.
- `DEPLOYMENT_MANIFEST.md`, `PRODUCTION_DATABASE_IMPORT_GUIDE.md`, `DEPLOYMENT_UPLOAD_CHECKLIST.md`: synchronized HEAD, hashes, file counts, fresh install vs upgrade paths, 9 migrations with `language` before composite PKs, 6 seed package files, bilingual totals, PUBLIC policy, and seed idempotency corrections.

Validation:

- UTF-8 validity and trailing-whitespace checks clean for all modified docs/guides/schema/seed/manifest.
- Stale-reference searches found no old baseline hashes/counts, obsolete migration/seed filenames, old private/gated policy claims, or old `is_active = 0` claims (historical comparison notes and mitigation advice are intentional).

Status: **Verified PASS**.

## 10. Bomb Party Public Configuration Verification

`config/bomb_party.php` is unchanged at HEAD: 3,633 B, SHA-256 `9e4bc40219a3b5dae9f178712b0f7b589adb3c15ff5c6d9af68e1fddd119111a`.

Verified from file and documentation alignment:

- `enabled => true` (PUBLIC mode, no allowlist).
- `controlled_test.enabled => false` (QA block remains closed).
- Caps preserved: 2 active rooms, 8 players, 8 spectators; countdown 5,000 ms; handoff 0 ms; 3 lives; fuse 15,000-28,000 ms; grace 500 ms; poll/rate-limit values unchanged.
- `database/seed.sql` row `bomb-party`: `is_active = 1`, `is_featured = 1`, `sort_order = 7`.
- Bilingual dictionaries/prompts active for `id` and `en`.
- Identity, CSRF, authorization, rate-limit, and other security guards remain active in unchanged code/docs.

Status: **Verified PASS** for static file/document alignment; runtime HTTP behavior and production configuration were **Not Tested** in R3.1.

## 11. Static QA Results

| Check | Result | Status |
|---|---|---|
| PHP static validator script (schema, seed, manifest, migration, docs, optional sizes) | `ALL_CHECKS_PASS` | Verified PASS |
| Manifest JSON parse | Valid JSON | Verified PASS |
| Schema checks | 18 tables, composite PKs, `language` columns/indexes present | Verified PASS |
| Seed SQL checks | 6 categories, 7 games, PUBLIC Bomb Party row, no default admin | Verified PASS |
| Seed row counts | 134,025 / 18,252 / 2,239 and 67,951 / 200 / 200 | Verified PASS |
| Seed package bytes | SQL 4,997,837 B; package 5,003,221 B | Verified PASS |
| Migration inventory | 9 files, 24,267 B, hashes/order verified, additive only | Verified PASS |
| Deployment manifest runtime table | 196 files / 8,478,355 B | Verified PASS |
| Deployment manifest optional table | 15 listed doc/data rows + 15 .gitkeep = 30 files / 739,157 B | Verified PASS |
| Fresh/upgrade separation guidance | Present; no schema re-import on populated DB | Verified PASS |
| English seed one-time wording | Corrected across all affected docs | Verified PASS |
| Stale-reference searches | No unintended stale claims found | Verified PASS |
| UTF-8 / trailing whitespace | Clean on modified files | Verified PASS |
| `git diff --check` | Clean (exit 0; LF/CRLF warnings only) | Verified PASS |
| PHP lint | Not run (no PHP files changed) | Not Tested (N/A) |
| DB import, migration execution, fresh install | Not performed | Not Tested |

## 12. Remaining Issues

1. **English seed SQL files are not idempotent.** They use plain `INSERT INTO` without `ON DUPLICATE KEY UPDATE`. Documentation now warns they are one-time imports while `en` data is absent and never to blindly re-import them. Status: **Needs Verification** before any retry after partial import on a populated database; **Verified PASS** for documentation accuracy.
2. **Code gap: prompt helpers lack language filtering.**
   - `app/Helpers/BombPartyDictionary.php::getPrompt()` selects `WHERE prompt = ?` without `language`.
   - `app/Helpers/BombPartyDictionary.php::countActivePrompts()` counts all `is_active = 1` prompts without `language`.
   - With composite PKs and bilingual prompt data, same-text prompts across languages can be ambiguous. Not modified in R3.1. Status: **Needs Verification** (code change outside R3.1 scope).
3. **Code gap: stale Bomb Party UI copy.** `views/games/bomb-party.php` still says "Private rooms", "Create a private room", "Indonesian words", and "A real Indonesian word" in several places (around lines 57-58, 74, 263, 317, 355), despite PUBLIC bilingual UI and language selector. Not modified in R3.1. Status: **Needs Verification** (UI/code change outside R3.1 scope).
4. **Fresh-install and upgrade execution unverified.** R3.1 performed static checks only; no SQL was executed and no database was mutated. Status: **Not Tested** (R3.2).
5. **Production DB state not re-inspected or changed.** Status: **Not Tested**; historical production claims not re-verified in R3.1.
6. **Hosting limits not tested.** phpMyAdmin upload/import limits and InfinityFree execution limits remain untested for the 1.82 MiB English dictionary seed. Status: **Not Tested**.
7. **Local QA residue untouched.** Existing local QA rooms/matches/turns/words were not cleaned, per scope. Status: **Not Tested** for cleanup.

## 13. R3.2 Readiness Assessment

R3.1 static synchronization is complete and ready for user review/approval.

- R3.1 static status: **Verified PASS**.
- R3.2 fresh-install/upgrade database verification: **Not Tested** and requires separate explicit approval before any DB-writing action.
- R3.2 should verify on a disposable/fresh database: apply `schema.sql` + `seed.sql` once + 5 seed SQL files; confirm 18 tables, 6 categories, 7 games, PUBLIC `bomb-party` row, bilingual counts (201,976 words / 18,452 prompts / 2,439 active), composite PKs, and language indexes. An upgrade test should run on a copy with backup/restore procedure.
- Before considering Bomb Party bilingual runtime fully verified, resolve or explicitly accept the two code gaps above (language-filtered prompt helpers and stale Indonesian/private UI copy).
- Production remains untouched; no commit/push has been done. Stop here for approval.
