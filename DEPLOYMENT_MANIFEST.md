# DEPLOYMENT_MANIFEST — Playground → InfinityFree

> **Snapshot R3.1 schema/seed/documentation sync (2026-12-20), updated for R3.5 production deployment (2026-12-20).**
> Branch `main`, HEAD `e6c386b4873d5d2df1a7bfa5d8bc61a15df0890f` (`e6c386b`) plus deployed R3.5 working-tree
> changes: Bomb Party WebP thumbnail, `public/favicon.ico`, `public/favicon.svg`, favicon links in the
> three layouts, and `database/seed.sql` Bomb Party thumbnail row.
> Target: document root `htdocs/` on InfinityFree (`less.rf.gd`, account `if0_43270392`).
> Target DB: `if0_43270392_playground` at `sql307.infinityfree.com:3306` (never the old testing DB).
> **R3.5 production deployment executed 2026-12-20:** 200-file runtime zip extracted into `htdocs/`
> (file backup taken first), upgrade path applied (3 schema migrations + Indonesian seed refresh +
> English dictionary/prompts seeds + targeted `games` row update), then homepage/catalog/detail/play,
> favicon/thumbnail assets, and public Bomb Party room create/list/leave were verified. A temporary
> room created during verification was deleted afterwards. Fresh-install testing remains separate.
> Bomb Party production policy: **PUBLIC**, bilingual Indonesian/English, no allowlist; guests can
> create/join rooms, and guest identity, CSRF, rate-limit, and authorization guards remain active.

This file is the **authoritative file list** for the upload stage and for database package checks.
Every path in set A must be present at the same relative path under `htdocs/`; no path in set B or
set C should be uploaded.

## Totals

| Set | Files | Bytes | MiB | Notes |
|---|---:|---:|---:|---|
| Repository (excluding `.git/`, R3.5 runtime snapshot) | — | — | — | 200 runtime + 69 excluded + 30 optional (R3.1 baseline list); includes this manifest, guide, checklist, and reports |
| **A. Runtime set (upload)** | **200** | **8,503,968** | **8.11** | Exact measured total from current working tree; includes 9 `.htaccess` files |
| B. Excluded set — MUST NOT upload | 69 | — | — | Full path list in §B (R3.1 baseline) |
| C. Optional / decision-needed set | 30 | 739,157 | 0.70 | Full path list in §C; recommended skip |

> **Perubahan R3.5 vs R3.1:** runtime set naik dari 196 file / 8,478,355 B menjadi
> **200 file / 8,503,968 B**. Penambahan runtime: `app/Helpers/BombPartyLanguage.php` (+1),
> `public/assets/images/games/bomb-party.webp` (+1), `public/favicon.ico` (+1), dan
> `public/favicon.svg` (+1). Ukuran berubah pada file R3/R3.5 lain, termasuk `database/seed.sql`,
> controller/model/helper Bomb Party, layout/view, aset game Bomb Party, dan migration.
>
> **Perubahan R3.1 vs Phase 8B-4:** runtime set naik dari 188 file / 6,409,882 B menjadi
> **196 file / 8,478,355 B**. Penambahan runtime: `app/Helpers/BombPartyAccess.php` (+1),
> 4 migration bilingual/PK (+4, total 9 migration), dan 2 seed English (+2, total 6 file paket seed
> termasuk `manifest.json`). Ukuran berubah pada `database/schema.sql`, `database/seed.sql`,
> `database/seeds/bomb-party/manifest.json`, `config/bomb_party.php`, `routes/web.php`, aset/view
> Bomb Party R2 (termasuk `bomb_party-sound.js`), beberapa model/controller/helper/view platform.
> `database/data/bomb-party/` bertambah `en/esdb/COPYING` (8 file, optional). Dokumen internal `docs/*.md`
> tetap optional. Laporan/root development dan tools tetap excluded.

## A. Runtime set — MUST be uploaded (200 files, 8,503,968 bytes)

### `htdocs/ (root)` — 2 files, 6,211 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `.htaccess` | 2,404 |
| 2 | `index.php` | 3,807 |

### `htdocs/app/` — 1 files, 143 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `app/.htaccess` | 143 |

### `htdocs/app/Controllers/` — 17 files, 160,783 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `app/Controllers/Admin/AuthController.php` | 8,614 |
| 2 | `app/Controllers/Admin/CategoryController.php` | 9,598 |
| 3 | `app/Controllers/Admin/DashboardController.php` | 926 |
| 4 | `app/Controllers/Admin/GameController.php` | 19,584 |
| 5 | `app/Controllers/Admin/PlayerController.php` | 2,347 |
| 6 | `app/Controllers/Admin/ReviewController.php` | 5,792 |
| 7 | `app/Controllers/Admin/ScoreController.php` | 6,308 |
| 8 | `app/Controllers/Api/BombPartyApiController.php` | 36,516 |
| 9 | `app/Controllers/Api/ScoreApiController.php` | 18,964 |
| 10 | `app/Controllers/BaseController.php` | 779 |
| 11 | `app/Controllers/BombPartyController.php` | 3,385 |
| 12 | `app/Controllers/CategoryController.php` | 3,338 |
| 13 | `app/Controllers/GameController.php` | 11,872 |
| 14 | `app/Controllers/HomeController.php` | 2,000 |
| 15 | `app/Controllers/LeaderboardController.php` | 4,436 |
| 16 | `app/Controllers/PlayerController.php` | 12,266 |
| 17 | `app/Controllers/ReviewController.php` | 14,058 |

### `htdocs/app/Helpers/` — 10 files, 73,669 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `app/Helpers/AdminAuth.php` | 10,386 |
| 2 | `app/Helpers/BombPartyAccess.php` | 2,781 |
| 3 | `app/Helpers/BombPartyClock.php` | 3,622 |
| 4 | `app/Helpers/BombPartyConfig.php` | 10,505 |
| 5 | `app/Helpers/BombPartyDictionary.php` | 5,331 |
| 6 | `app/Helpers/BombPartyLanguage.php` | 1,791 |
| 7 | `app/Helpers/PlayerIdentity.php` | 4,504 |
| 8 | `app/Helpers/RateLimiter.php` | 2,699 |
| 9 | `app/Helpers/Router.php` | 4,244 |
| 10 | `app/Helpers/functions.php` | 27,806 |

### `htdocs/app/Models/` — 14 files, 197,575 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `app/Models/AdminCategoryModel.php` | 4,343 |
| 2 | `app/Models/AdminGameModel.php` | 8,427 |
| 3 | `app/Models/AdminModel.php` | 10,156 |
| 4 | `app/Models/AdminPlayerModel.php` | 5,398 |
| 5 | `app/Models/AdminReviewModel.php` | 9,183 |
| 6 | `app/Models/AdminScoreModel.php` | 7,797 |
| 7 | `app/Models/BombPartyMatchModel.php` | 66,870 |
| 8 | `app/Models/BombPartyRoomModel.php` | 36,858 |
| 9 | `app/Models/CategoryModel.php` | 1,743 |
| 10 | `app/Models/GameModel.php` | 12,990 |
| 11 | `app/Models/LeaderboardModel.php` | 8,427 |
| 12 | `app/Models/PlayerModel.php` | 8,240 |
| 13 | `app/Models/ReviewModel.php` | 10,190 |
| 14 | `app/Models/ScoreModel.php` | 6,953 |

### `htdocs/config/` — 7 files, 10,787 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `config/.htaccess` | 143 |
| 2 | `config/admin-setup.example.php` | 574 |
| 3 | `config/app.php` | 1,737 |
| 4 | `config/bomb_party.php` | 3,633 |
| 5 | `config/database.example.php` | 433 |
| 6 | `config/database.php` | 3,237 |
| 7 | `config/games.php` | 1,030 |

### `htdocs/database/` — 3 files, 23,231 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `database/.htaccess` | 143 |
| 2 | `database/schema.sql` | 18,506 |
| 3 | `database/seed.sql` | 4,582 |

### `htdocs/database/migrations/` — 9 files, 24,267 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `database/migrations/2026-12-11_phase-4.8_game_reviews.sql` | 1,443 |
| 2 | `database/migrations/2026-12-11_phase-5.1_score_submissions.sql` | 1,300 |
| 3 | `database/migrations/2026-12-15_phase-4.9a_bomb_party_foundation.sql` | 9,832 |
| 4 | `database/migrations/2026-12-15_phase-4.9b_bomb_party_lobby.sql` | 926 |
| 5 | `database/migrations/2026-12-17_phase-4.9d_bomb_party_rematch.sql` | 1,274 |
| 6 | `database/migrations/2026-12-19_phase-9e-2_bomb_party_lives.sql` | 1,220 |
| 7 | `database/migrations/2026-12-20_phase-bomb-party-language.sql` | 3,762 |
| 8 | `database/migrations/2026-12-20_phase-bomb-party-dictionary-pk.sql` | 2,312 |
| 9 | `database/migrations/2026-12-20_phase-bomb-party-prompts-pk.sql` | 2,198 |

### `htdocs/database/seeds/bomb-party/` — 6 files, 5,003,221 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_001.sql` | 1,897,281 |
| 2 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_002.sql` | 934,930 |
| 3 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_en_001.sql` | 1,911,973 |
| 4 | `database/seeds/bomb-party/manifest.json` | 5,384 |
| 5 | `database/seeds/bomb-party/prompts/bomb_party_prompts_001.sql` | 248,350 |
| 6 | `database/seeds/bomb-party/prompts/bomb_party_prompts_en_001.sql` | 5,303 |

### `htdocs/docs/` — 1 files, 143 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `docs/.htaccess` | 143 |

### `htdocs/games/` — 1 files, 528 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/.htaccess` | 528 |

### `htdocs/games/bomb-party/` — 1 files, 401 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/bomb-party/index.php` | 401 |

### `htdocs/games/brain-battle/` — 1 files, 256 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/brain-battle/index.php` | 256 |

### `htdocs/games/dungeon-escape/` — 1 files, 262 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/dungeon-escape/index.php` | 262 |

### `htdocs/games/gem-match/` — 1 files, 250 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/gem-match/index.php` | 250 |

### `htdocs/games/pixel-jumper/` — 1 files, 260 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/pixel-jumper/index.php` | 260 |

### `htdocs/games/snake-reloaded/` — 1 files, 263 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/snake-reloaded/index.php` | 263 |

### `htdocs/games/space-defender/` — 1 files, 262 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `games/space-defender/index.php` | 262 |

### `htdocs/public/` — 2 files, 2,387 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/favicon.ico` | 1,272 |
| 2 | `public/favicon.svg` | 1,115 |

### `htdocs/public/assets/css/` — 14 files, 167,352 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/assets/css/base.css` | 4,903 |
| 2 | `public/assets/css/components.css` | 21,192 |
| 3 | `public/assets/css/fonts.css` | 2,036 |
| 4 | `public/assets/css/layout.css` | 11,308 |
| 5 | `public/assets/css/pages/admin.css` | 20,240 |
| 6 | `public/assets/css/pages/catalog.css` | 5,544 |
| 7 | `public/assets/css/pages/categories.css` | 6,106 |
| 8 | `public/assets/css/pages/game-detail.css` | 14,098 |
| 9 | `public/assets/css/pages/game-play.css` | 13,224 |
| 10 | `public/assets/css/pages/home.css` | 14,830 |
| 11 | `public/assets/css/pages/leaderboard.css` | 15,885 |
| 12 | `public/assets/css/pages/player.css` | 12,813 |
| 13 | `public/assets/css/pixel.css` | 5,962 |
| 14 | `public/assets/css/tokens.css` | 19,211 |

### `htdocs/public/assets/fonts/` — 8 files, 122,136 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/assets/fonts/inter/inter-latin-400-normal.woff2` | 21,564 |
| 2 | `public/assets/fonts/inter/inter-latin-500-normal.woff2` | 22,760 |
| 3 | `public/assets/fonts/inter/inter-latin-600-normal.woff2` | 22,820 |
| 4 | `public/assets/fonts/inter/inter-latin-700-normal.woff2` | 22,904 |
| 5 | `public/assets/fonts/pixelify-sans/pixelify-sans-latin-600-normal.woff2` | 8,216 |
| 6 | `public/assets/fonts/pixelify-sans/pixelify-sans-latin-700-normal.woff2` | 7,980 |
| 7 | `public/assets/fonts/silkscreen/silkscreen-latin-400-normal.woff2` | 8,364 |
| 8 | `public/assets/fonts/silkscreen/silkscreen-latin-700-normal.woff2` | 7,528 |

### `htdocs/public/assets/games/` — 35 files, 972,330 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/assets/games/bomb-party/bomb-party-client.js` | 8,309 |
| 2 | `public/assets/games/bomb-party/bomb-party-sound.js` | 3,356 |
| 3 | `public/assets/games/bomb-party/bomb-party-tabs.js` | 8,780 |
| 4 | `public/assets/games/bomb-party/bomb-party-view.js` | 66,991 |
| 5 | `public/assets/games/bomb-party/game.css` | 65,290 |
| 6 | `public/assets/games/bomb-party/game.js` | 21,291 |
| 7 | `public/assets/games/brain-battle/brain-audio.js` | 7,989 |
| 8 | `public/assets/games/brain-battle/brain-view.js` | 27,519 |
| 9 | `public/assets/games/brain-battle/game.css` | 52,582 |
| 10 | `public/assets/games/brain-battle/game.js` | 70,761 |
| 11 | `public/assets/games/brain-battle/questions.js` | 84,602 |
| 12 | `public/assets/games/brain-battle/skills.js` | 8,874 |
| 13 | `public/assets/games/dungeon-escape/dungeon-audio.js` | 5,409 |
| 14 | `public/assets/games/dungeon-escape/dungeon-map.js` | 9,077 |
| 15 | `public/assets/games/dungeon-escape/dungeon-textures.js` | 16,255 |
| 16 | `public/assets/games/dungeon-escape/game.css` | 18,209 |
| 17 | `public/assets/games/dungeon-escape/game.js` | 95,970 |
| 18 | `public/assets/games/gem-match/game.css` | 17,033 |
| 19 | `public/assets/games/gem-match/game.js` | 58,551 |
| 20 | `public/assets/games/gem-match/gem-audio.js` | 4,198 |
| 21 | `public/assets/games/gem-match/gem-board.js` | 18,831 |
| 22 | `public/assets/games/gem-match/gem-effects.js` | 8,508 |
| 23 | `public/assets/games/gem-match/gem-levels.js` | 4,939 |
| 24 | `public/assets/games/pixel-jumper/game.css` | 14,638 |
| 25 | `public/assets/games/pixel-jumper/game.js` | 75,106 |
| 26 | `public/assets/games/pixel-jumper/pixel-audio.js` | 5,785 |
| 27 | `public/assets/games/pixel-jumper/pixel-levels.js` | 12,832 |
| 28 | `public/assets/games/pixel-jumper/pixel-textures.js` | 22,316 |
| 29 | `public/assets/games/snake-reloaded/game.css` | 3,786 |
| 30 | `public/assets/games/snake-reloaded/game.js` | 30,062 |
| 31 | `public/assets/games/space-defender/game.css` | 18,288 |
| 32 | `public/assets/games/space-defender/game.js` | 77,851 |
| 33 | `public/assets/games/space-defender/space-audio.js` | 7,017 |
| 34 | `public/assets/games/space-defender/space-textures.js` | 17,460 |
| 35 | `public/assets/games/space-defender/space-waves.js` | 3,865 |

### `htdocs/public/assets/images/` — 7 files, 63,900 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/assets/images/games/bomb-party.webp` | 12,126 |
| 2 | `public/assets/images/games/brain-battle.webp` | 4,888 |
| 3 | `public/assets/images/games/dungeon-escape.webp` | 10,044 |
| 4 | `public/assets/images/games/gem-match.webp` | 13,840 |
| 5 | `public/assets/images/games/pixel-jumper.webp` | 8,250 |
| 6 | `public/assets/images/games/snake-reloaded.webp` | 6,762 |
| 7 | `public/assets/images/games/space-defender.webp` | 7,990 |

### `htdocs/public/assets/js/` — 12 files, 75,772 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/assets/js/components/navbar.js` | 1,207 |
| 2 | `public/assets/js/components/player-identity.js` | 13,675 |
| 3 | `public/assets/js/components/ui.js` | 1,626 |
| 4 | `public/assets/js/core/app.js` | 712 |
| 5 | `public/assets/js/core/dom.js` | 442 |
| 6 | `public/assets/js/core/game-bridge.js` | 40,656 |
| 7 | `public/assets/js/core/motion.js` | 4,020 |
| 8 | `public/assets/js/pages/admin.js` | 4,535 |
| 9 | `public/assets/js/pages/catalog.js` | 5,582 |
| 10 | `public/assets/js/pages/game-reviews.js` | 1,927 |
| 11 | `public/assets/js/pages/home.js` | 1,184 |
| 12 | `public/assets/js/pages/player.js` | 206 |

### `htdocs/public/assets/vendor/` — 4 files, 1,298,631 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `public/assets/vendor/gsap/ScrollTrigger.min.js` | 43,380 |
| 2 | `public/assets/vendor/gsap/gsap.min.js` | 72,214 |
| 3 | `public/assets/vendor/phaser/LICENSE.md` | 1,120 |
| 4 | `public/assets/vendor/phaser/phaser.min.js` | 1,181,917 |

### `htdocs/routes/` — 2 files, 6,177 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `routes/.htaccess` | 143 |
| 2 | `routes/web.php` | 6,034 |

### `htdocs/tools/` — 1 files, 143 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `tools/.htaccess` | 143 |

### `htdocs/views/` — 1 files, 143 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/.htaccess` | 143 |

### `htdocs/views/admin/` — 12 files, 78,415 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/admin/auth/login.php` | 3,317 |
| 2 | `views/admin/auth/setup.php` | 4,268 |
| 3 | `views/admin/categories/form.php` | 2,394 |
| 4 | `views/admin/categories/index.php` | 3,817 |
| 5 | `views/admin/dashboard/index.php` | 9,593 |
| 6 | `views/admin/games/form.php` | 6,043 |
| 7 | `views/admin/games/index.php` | 7,866 |
| 8 | `views/admin/players/index.php` | 5,682 |
| 9 | `views/admin/players/show.php` | 4,484 |
| 10 | `views/admin/reviews/index.php` | 14,763 |
| 11 | `views/admin/scores/index.php` | 9,239 |
| 12 | `views/admin/scores/show.php` | 6,949 |

### `htdocs/views/categories/` — 2 files, 17,921 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/categories/index.php` | 5,579 |
| 2 | `views/categories/show.php` | 12,342 |

### `htdocs/views/components/` — 8 files, 30,633 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/components/footer.php` | 1,912 |
| 2 | `views/components/game-card.php` | 3,457 |
| 3 | `views/components/leaderboard-podium.php` | 5,484 |
| 4 | `views/components/leaderboard-switcher.php` | 1,251 |
| 5 | `views/components/navbar.php` | 7,028 |
| 6 | `views/components/nickname-modal.php` | 3,675 |
| 7 | `views/components/player-onboarding.php` | 6,062 |
| 8 | `views/components/rating-stars.php` | 1,764 |

### `htdocs/views/errors/` — 2 files, 1,415 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/errors/404.php` | 637 |
| 2 | `views/errors/500.php` | 778 |

### `htdocs/views/games/` — 4 files, 81,462 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/games/bomb-party.php` | 21,471 |
| 2 | `views/games/catalog.php` | 14,047 |
| 3 | `views/games/detail.php` | 31,660 |
| 4 | `views/games/play.php` | 14,284 |

### `htdocs/views/home/` — 1 files, 17,906 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/home/index.php` | 17,906 |

### `htdocs/views/layouts/` — 3 files, 11,981 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/layouts/admin-auth.php` | 1,131 |
| 2 | `views/layouts/admin.php` | 7,669 |
| 3 | `views/layouts/main.php` | 3,181 |

### `htdocs/views/leaderboard/` — 2 files, 26,737 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/leaderboard/game.php` | 12,994 |
| 2 | `views/leaderboard/index.php` | 13,743 |

### `htdocs/views/player/` — 2 files, 26,015 bytes

| # | Path | Bytes |
|---:|---|---:|
| 1 | `views/player/history.php` | 10,548 |
| 2 | `views/player/profile.php` | 15,467 |

## B. Excluded set — MUST NOT be uploaded (69 files)

Tidak ada file di bawah ini yang boleh berada di `htdocs/` sebagai hasil upload paket.
`config/database.local.php` dibuat manual di server (bukan upload dari repo) dan tidak boleh
disamakan dengan file lokal XAMPP.

### B.1 VCS, editor, agent, template, dan konfigurasi lokal (5 file)

| Path | Alasan |
|---|---|
| `.gitignore` | Aturan VCS |
| `.vscode/settings.json` | Konfigurasi editor |
| `AGENTS.md` | Instruksi AI agent |
| `config/database.local.php` | **Kredensial DB lokal XAMPP** (`127.0.0.1`, `playground_db`) — jangan upload; buat versi server manual |
| `config/database.production.example.php` | Template referensi produksi (placeholder, tanpa password asli) — jangan upload |

### B.2 Laporan, manifest, panduan, dan dokumentasi pengembangan di root (45 file)

Semua file berikut adalah dokumentasi/laporan/helper build, bukan runtime:

```text
DEPLOYMENT_MANIFEST.md
DEPLOYMENT_UPLOAD_CHECKLIST.md
LOCAL_BROWSER_E2E_FINAL_REPORT.md
PHASE_410_FINAL_INTEGRATION_REPORT.md
PHASE_49B_MANUAL_BROWSER_REVIEW.md
PHASE_49C_MATCH_ENGINE_REPORT.md
PHASE_49D_HARDENING_REPORT.md
PHASE_52_PLAYER_SYSTEM_REPORT.md
PHASE_54_ADMIN_DASHBOARD_REPORT.md
PHASE_55_CODEBASE_CLEANUP_REPORT.md
PHASE_61_GAMEPLAY_QA_REPORT.md
PHASE_62_FUNCTIONAL_QA_REPORT.md
PHASE_64_RESPONSIVE_QA_REPORT.md
PHASE_66_FINAL_REGRESSION_REPORT.md
PHASE_7_PERFORMANCE_UX_REPORT.md
PHASE_8A_SECURITY_REMEDIATION_REPORT.md
PHASE_8B_1_HOSTING_PREFLIGHT_REPORT.md
PHASE_8B_2_DEPLOYMENT_PACKAGE_REPORT.md
PHASE_8B_3_HTTPS_REMEDIATION_REPORT.md
PHASE_8B_4_DEPLOYMENT_PREPARATION_REPORT.md
PHASE_8B_INFINITYFREE_COMPATIBILITY_REPORT.md
PHASE_8C_1_PRODUCTION_DATABASE_PREPARATION_REPORT.md
PHASE_8C_2_SCHEMA_IMPORT_SAFETY_FIX_REPORT.md
PHASE_8C_3_PRODUCTION_DATABASE_IMPORT_REPORT.md
PHASE_8G_PRODUCTION_VALIDATION_REPORT.md
PHASE_8_PRODUCTION_READINESS_REPORT.md
PHASE_9A_PRODUCTION_GAMEPLAY_REPORT.md
PHASE_9D_1_RESOURCE_MEASUREMENT_COMPLETION_REPORT.md
PHASE_9D_INFINITYFREE_RESOURCE_REPORT.md
PHASE_9E_1_MANUAL_TEST_REPORT.md
PHASE_9E_2_BOMB_PARTY_REMEDIATION_REPORT.md
PHASE_9E_3B_BROWSER_GAMEPLAY_REPORT.md
PHASE_9E_3_TWO_PLAYER_VALIDATION_REPORT.md
PHASE_9E_4_PRODUCTION_READINESS_REPORT.md
PHASE_9E_5_HOSTING_CAPACITY_REPORT.md
PHASE_9E_5_HOSTING_MEASUREMENT_STAGE_2_REPORT.md
PHASE_9E_5_PRODUCTION_FILE_DEPLOYMENT_REPORT.md
PHASE_9E_BOMB_PARTY_PRODUCTION_READINESS_REPORT.md
PHASE_BOMB_PARTY_PUBLIC_UX_LANGUAGE_REPORT.md
PHASE_R1_FINAL_PRE_DEPLOYMENT_AUDIT.md
PHASE_R1_GIT_CHECKPOINT_DEPLOYMENT_PREPARATION.md
PRODUCTION_DATABASE_IMPORT_GUIDE.md
R3_1_SCHEMA_SEED_DOCUMENTATION_SYNC_REPORT.md
dictionary_build_report.txt
prompt_build_report.txt
```

### B.3 Tool development (19 file di `tools/`)

`tools/.htaccess` **tetap runtime** (§A); file lain di `tools/` tidak diupload:

| Path | Alasan |
|---|---|
| `tools/build-bomb-party-lexicon.php` | Test/QA harness development |
| `tools/build-english-dictionary.php` | Test/QA harness development |
| `tools/build-english-prompts.php` | Test/QA harness development |
| `tools/e2e-qa-robust.php` | Test/QA harness development |
| `tools/e2e-qa.php` | Test/QA harness development |
| `tools/evaluate-bomb-party-prompts.php` | Test/QA harness development |
| `tools/hosting-preflight.php` | Diagnostik hosting sementara |
| `tools/simple-test.php` | Test/QA harness development |
| `tools/test-bomb-party-controlled-access-http.php` | Test/QA harness development |
| `tools/test-bomb-party-foundation.php` | Test/QA harness development |
| `tools/test-bomb-party-hardening.php` | Test/QA harness development |
| `tools/test-bomb-party-load-2rooms.php` | Test/QA harness development |
| `tools/test-bomb-party-load-baseline.php` | Test/QA harness development |
| `tools/test-bomb-party-lobby-http.php` | Test/QA harness development |
| `tools/test-bomb-party-lobby.php` | Test/QA harness development |
| `tools/test-bomb-party-match.php` | Test/QA harness development |
| `tools/test-bomb-party-phase9e2.php` | Test/QA harness development |
| `tools/test-bomb-party-room-cap.php` | Test/QA harness development |
| `tools/test-bomb-party-tabs.mjs` | Test/QA harness development |

---

## C. Optional / decision-needed set - skip (30 files, 739,157 bytes)

Tidak berbahaya, tetapi tidak dibaca aplikasi. Rekomendasi: **jangan upload**.

### C.1 Dokumentasi internal `docs/` (7 file, 244,938 bytes)

`docs/.htaccess` tetap runtime (§A). Seluruh `docs/*.md` tidak diupload:

| Path | Bytes |
|---|---:|
| `docs/BOMB_PARTY_ARCHITECTURE.md` | 116,529 |
| `docs/BOMB_PARTY_HOSTING_MEASUREMENT.md` | 7,371 |
| `docs/DATABASE.md` | 32,620 |
| `docs/DESIGN.md` | 13,862 |
| `docs/DEVELOPMENT.md` | 22,445 |
| `docs/GAME_DEVELOPMENT.md` | 36,628 |
| `docs/PRD.md` | 15,483 |

### C.2 Data sumber kamus (8 file, 494,219 bytes)

Sudah masuk ke seed SQL; sumber mentah dan lisensi tidak dibutuhkan runtime:

| Path | Bytes |
|---|---:|
| `database/data/bomb-party/en/esdb/COPYING` | 7,196 |
| `database/data/bomb-party/hunspell-id/CHANGES.md` | 1,810 |
| `database/data/bomb-party/hunspell-id/COPYING` | 7,652 |
| `database/data/bomb-party/hunspell-id/NOTICE.md` | 4,699 |
| `database/data/bomb-party/hunspell-id/debian-copyright.txt` | 2,684 |
| `database/data/bomb-party/hunspell-id/id_ID.aff` | 15,274 |
| `database/data/bomb-party/hunspell-id/id_ID.dep5` | 1,198 |
| `database/data/bomb-party/hunspell-id/id_ID.dic` | 453,706 |

### C.3 Placeholder `.gitkeep` (15 file, 0 bytes)

`app/Middleware/.gitkeep`, `app/Models/.gitkeep`, `games/brain-battle/.gitkeep`, `games/dungeon-escape/.gitkeep`, `games/gem-match/.gitkeep`, `games/pixel-jumper/.gitkeep`, `games/snake-reloaded/.gitkeep`, `games/space-defender/.gitkeep`, `public/assets/audio/.gitkeep`, `public/assets/fonts/.gitkeep`, `public/assets/vendor/.gitkeep`, `views/admin/.gitkeep`, `views/games/.gitkeep`, `views/leaderboard/.gitkeep`, `views/player/.gitkeep`.

---

## D. Files to create manually on the server

| Path | Required? | Purpose |
|---|---|---|
| `config/database.local.php` | **Yes** | Kredensial database production. Buat manual via InfinityFree File Manager; gunakan nilai pada `config/database.production.example.php` dan ganti placeholder password dengan password asli dari control panel. Jangan upload salinan lokal, jangan commit, jangan tampilkan password. |
| `config/admin-setup.local.php` | **Yes, sebelum setup admin pertama** | Hash token setup sekali pakai. Buat manual setelah smoke test inti, lalu hapus setelah admin pertama dibuat. |
| `config/app.local.php` | No | Override `base_path` opsional; tidak diperlukan karena base path root `htdocs/` terdeteksi `''`. |
| `config/bomb_party.local.php` | No | Override server lokal opsional untuk QA/rollback sementara. Tidak boleh mengaktifkan `controlled_test` bersamaan dengan public `enabled => true`. File ini tidak ada di paket. |

Template produksi yang disiapkan (placeholder saja, **bukan** untuk upload):
`config/database.production.example.php`.

## E. Database package (runtime) dan kebijakan deployment

Semua file database di §A harus ikut runtime dan diproteksi `database/.htaccess`; tetapi
**menjalankan SQL adalah langkah terpisah** dengan persetujuan eksplisit. Lihat
`PRODUCTION_DATABASE_IMPORT_GUIDE.md` untuk jalur **fresh install** (database kosong) dan
**upgrade** (database existing/berisi data).

- **Jangan pernah mengimpor ulang `database/schema.sql` ke database yang sudah berisi data** —
  file berisi 18 `DROP TABLE IF EXISTS` dan mereset seluruh 18 tabel.
- `database/seed.sql` sekali jalan untuk fresh install (INSERT biasa tanpa `ON DUPLICATE KEY`).
- Migration existing: **9 file** berurutan; `2026-12-20_phase-bomb-party-language.sql` wajib
  sebelum dua migration PK komposit (`dictionary-pk`, `prompts-pk`).
- Seed Bomb Party: **5 file SQL + `manifest.json` = 6 file paket**. Seed Indonesian
  (`dictionary_001`, `dictionary_002`, `prompts_001`) memakai `ON DUPLICATE KEY UPDATE` sehingga
  aman di-refresh/diimpor ulang; seed English (`dictionary_en_001`, `prompts_en_001`) memakai
  `INSERT INTO` biasa tanpa upsert, jadi **hanya sekali jalan saat data `en` belum ada**.
  Jangan mengulang import English tanpa rekonsiliasi; bila gagal di tengah pada DB berisi data,
  berhenti, pulihkan backup, dan review sebelum melanjutkan.
- Kebijakan Bomb Party: **PUBLIC** (`config/bomb_party.php` `enabled => true`, `controlled_test.enabled => false`);
  row `bomb-party` `is_active = 1`, `is_featured = 1`, `sort_order = 7`; tanpa allowlist.
- Data saat ini: Indonesian 134,025 kata / 18,252 prompt / 2,239 aktif; English 67,951 kata /
  200 prompt / 200 aktif; total 201,976 kata / 18,452 prompt / 2,439 aktif.
- R3.1 tidak menjalankan import, migration, atau verifikasi fresh-install. Fresh-install PASS
  menunggu R3.2. Production DB tidak diubah pada R3.1.

### E.1 Release-critical hashes

| Path | Bytes | SHA-256 |
|---|---:|---|
| `database/schema.sql` | 18,506 | `2ed64e712eacb45041ecc3f0093d09f5895ee7faa850831e6e0006e37c7141bd` |
| `database/seed.sql` | 4,582 | `6edd98ef161a56032d2f7231a3469ac0842992f0259f151fdb72268275af8008` |
| `database/seeds/bomb-party/manifest.json` | 5,384 | `39abe192bd57c879685f4c5f3d90d36bde3c255d9d9ea403c972d3af0cdb705c` |
| `database/seeds/bomb-party/dictionary/bomb_party_dictionary_001.sql` | 1,897,281 | `3348f9def2babed11d956c1073a8ede211c296f3f743d0aa1cfab1891f47befb` |
| `database/seeds/bomb-party/dictionary/bomb_party_dictionary_002.sql` | 934,930 | `62b1f6b16f90c70f0ef654bab652c0d3a1766b7a01cc7f5b9ffb34be63bb68e8` |
| `database/seeds/bomb-party/dictionary/bomb_party_dictionary_en_001.sql` | 1,911,973 | `810a8a54af36e7d19087b594c4ee1bf648c1324746acf897eb27d91a2a960e8a` |
| `database/seeds/bomb-party/prompts/bomb_party_prompts_001.sql` | 248,350 | `45f9e819ef752d1439a9a3f21d2b1b41fc67aa24463b5cbf9d6d0064363ebc17` |
| `database/seeds/bomb-party/prompts/bomb_party_prompts_en_001.sql` | 5,303 | `249592156595cbd3e2daa4fec62d70bf40a5912c4a27f94cb6c36b7ced701196` |
| `.htaccess` | 2,404 | `4127085f0cb34c8d6a771845966c16df8d4bf3c8d6afafa6d1e9e9c9b84d29df` |
| `config/bomb_party.php` | 3,633 | `9e4bc40219a3b5dae9f178712b0f7b589adb3c15ff5c6d9af68e1fddd119111a` |
| `public/assets/images/games/bomb-party.webp` | 12,126 | `3c724c11261857a84430b50582b2f29d2f51b8ea0cb3bb931b51a81bda14bcc5` |
| `public/favicon.ico` | 1,272 | `4dbe382574f0dc14c5b93074ec86221e70c0c5ac5d74d442f978f894f79f8812` |
| `public/favicon.svg` | 1,115 | `37368619b6ad14547bf24556c3b8656ee4f099663b88e4e0bd148521a50c2c96` |

### E.2 Migration additif (9 file, urutan wajib)

| # | Path | Bytes | SHA-256 |
|---:|---|---:|---|
| 1 | `database/migrations/2026-12-11_phase-4.8_game_reviews.sql` | 1,443 | `fab63aaa3751b60863911c436b20355b0947fd1cb4d95359a6ba4788dd26afa6` |
| 2 | `database/migrations/2026-12-11_phase-5.1_score_submissions.sql` | 1,300 | `dbecb172c53275449bbd43ae7eeca1a3681c058d55a59feb0e9cd56e280bfd52` |
| 3 | `database/migrations/2026-12-15_phase-4.9a_bomb_party_foundation.sql` | 9,832 | `668b9da8e85b6712118f2a907d08e32510fe9f66dcd8254a2aef3440fccf7351` |
| 4 | `database/migrations/2026-12-15_phase-4.9b_bomb_party_lobby.sql` | 926 | `fbf92ba068af063381e79242d231b7248656a4dbc5453f265f13d8ecaf9bb591` |
| 5 | `database/migrations/2026-12-17_phase-4.9d_bomb_party_rematch.sql` | 1,274 | `1ee491e0c3a3c7c44fab61d4f736f4807be3782dee7de5a9e2a9e390d8751a05` |
| 6 | `database/migrations/2026-12-19_phase-9e-2_bomb_party_lives.sql` | 1,220 | `5a7a84e92629f7b9551edcba5e7d8947d41cbd36f1281a0b14f5329c83e2c5a3` |
| 7 | `database/migrations/2026-12-20_phase-bomb-party-language.sql` | 3,762 | `2b14ed85f49092f9423fcef34a634824150b4b5110994440d73c3a90aa22f4e5` |
| 8 | `database/migrations/2026-12-20_phase-bomb-party-dictionary-pk.sql` | 2,312 | `e4cdbd5c5948d00559479cab83bbd6f5566af2648d47313f795d07f3a66712b6` |
| 9 | `database/migrations/2026-12-20_phase-bomb-party-prompts-pk.sql` | 2,198 | `af786629220bb3b6f1120ec698f2819e07e8c55bb9ad670ed4612848e17cbca9` |

## F. Post-upload verification

```text
Runtime set:  200 files, 8,503,968 bytes
Excluded:     69 files (must not be present as uploaded package files)
Optional:     30 files (recommended skip)
```

- Checklist upload/verifikasi/rollback: **`DEPLOYMENT_UPLOAD_CHECKLIST.md`**.
- Panduan database fresh-install vs upgrade: **`PRODUCTION_DATABASE_IMPORT_GUIDE.md`**.
- Jumlah file runtime di server saat ini **200** dan seluruh **9 `.htaccess`** harus ada.
  `config/database.local.php` tambahan di server adalah file manual (bukan bagian dari 200 file upload).
- File excluded/optional tidak boleh ikut ter-upload. File hosting yang sudah ada harus dibackup
  dan tidak ditimpa/dihapus tanpa persetujuan eksplisit; snapshot htdocs lama harus diverifikasi ulang
  saat eksekusi upload.
- Jangan jalankan `schema.sql` pada DB production yang sudah berisi data; ikuti jalur upgrade
  di guide dan jangan mengubah data production tanpa persetujuan.
