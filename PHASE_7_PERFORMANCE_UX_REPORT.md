# Phase 7 — Performance, UX & Animation Report

**Repo:** `C:\xampp\htdocs\playground`  
**Branch:** `main`  
**Baseline:** `4651737` — `feat: complete Playground through Phase 6.4`  
**Status akhir:** semua perubahan Phase 7 masih **lokal dan belum di-commit/push/deploy**; tidak ada pekerjaan Phase 8/9 yang dimulai.

## 1. Executive summary

Phase 7 menyelesaikan audit performa/UX, optimasi berbasis bukti, animation enhancement terarah, dan tiga backlog UX tanpa mengubah skema database, kontrak skor, gameplay, atau fitur yang sudah `VERIFIED`.

| Area | Status | Ringkasan |
|---|---|---|
| Optimasi query backend | **PASS** | Query per request turun pada 6 route terukur (mis. `/` 13 → 9, `/leaderboard` 9 → 7); nilai hasil identik; `php -l` bersih. |
| Animation & motion enhancement | **PASS** | Alert entrance dan admin detail reveal ditambahkan; `prefers-reduced-motion` terverifikasi di headless Chrome. Eksperimen CSS View Transitions **dibatalkan** karena memunculkan console error. |
| Dungeon Escape joystick | **PASS** | Implementasi joystick sudah lengkap di baseline `4651737`; Phase 7 memverifikasi perilakunya dan menambahkan optimasi cache rect + reset saat resize. Tidak ada perubahan combat/AI/level/balance. |
| Admin Reviews mobile fix | **PASS** | Clipping hanya terjadi di 320px dan diperbaiki dengan media query `max-width: 360px`; 0 clipped control/overflow di 320/360/390/430/1366px. |
| Player Identity rate limiting | **PASS (lokal)** | Rate limit file-based via `RateLimiter` existing: 10 request/60s per session + backstop 120 request/60s per IP; diuji end-to-end lokal termasuk 429 JSON dan flash redirect. Perilaku hosting belum diuji. |
| Optimasi enam game | **PARTIAL** | Audit statis 6 game selesai (0 Critical, 0 High, 7 Medium, 10 Low). Optimasi low-risk diterapkan di Gem Match, Snake Reloaded, Dungeon Escape, Space Defender; Pixel Jumper dan Brain Battle belum diubah karena item tersisa berisiko/butuh parity visual. |
| Performance profiling (FPS/CPU/memory) & hosting | **NOT TESTED** | Tidak ada profiling FPS/CPU/memory perangkat mobile, tidak ada benchmark hosting InfinityFree, dan tidak ada pengukuran latency setelah perubahan. Bukti utama adalah jumlah query deterministik, pengukuran DOM/viewport, dan pengujian perilaku. |

Tidak ada perubahan skema/index database. Database lokal dikembalikan ke baseline (9 players, 54 scores, 3 reviews, 0 admin/session/audit log). Bomb Party tetap gated.

## 2. Git baseline

- Branch: `main`; HEAD baseline: `4651737` (`feat: complete Playground through Phase 6.4`).
- Working tree bersih sebelum Phase 7 dimulai.
- Seluruh perubahan Phase 7 saat ini uncommitted: 18 file termodifikasi + laporan baru `PHASE_7_PERFORMANCE_UX_REPORT.md` (untracked).
- Tidak ada commit, push, branch, deployment, atau perubahan pada `database/schema.sql`/seed.
- `.gitignore` ditambah `config/app.local.php` dan `config/admin-setup.local.php` untuk mencegah file konfigurasi lokal/rahasia ikut ter-commit.

## 3. Performance baseline

Lingkungan lokal: PHP 7.4.14, MariaDB 10.4.17, Apache 2.4.46, Windows; Chrome headless dan Node v22.15.1 tersedia untuk pengecekan sintaks/QA.

Baseline lokal sebelum perubahan (satu sampel lokal, **bukan benchmark**; tidak ada repeated run/statistical comparison):

| Route | TTFB | FCP | Catatan |
|---|---:|---:|---|
| `/` | 131 ms | 332 ms | 27 request; 0 console error |
| `/games` | 61 ms | 248 ms | — |
| `/leaderboard` | 74 ms | 264 ms | — |
| `/games/snake-reloaded` | 44 ms | 256 ms | — |

- Semua enam halaman game (`snake-reloaded`, `dungeon-escape`, `pixel-jumper`, `gem-match`, `space-defender`, `brain-battle`) merespons `200` dengan 0 console error pada smoke baseline.
- Baseline query count per request diukur menggunakan general log MySQL (lalu dimatikan kembali): `/` 13, `/games` 10, `/leaderboard` 9, game detail 12, play 6, `/categories` 7.
- Tidak ada profiling FPS, CPU, memory, atau paint/layout trace pada perangkat mobile; klaim performa frontend di laporan ini dibatasi pada bukti struktur kode dan pengukuran DOM/behavior.

## 4. Temuan bottleneck

### Backend

1. **Homepage `GameModel::getPlatformStats()`** menjalankan 4 query `COUNT(*)` terpisah untuk setiap request.
2. **Game detail (`GameController`)** memanggil `ReviewModel::countVisibleReviewsForGame()` setelah `getSummaryForGame()`; keduanya menghitung review dengan `WHERE` yang sama (query count duplikat).
3. **Leaderboard `LeaderboardModel::getGlobalSummary()`** menjalankan query agregat lalu query terpisah untuk `active_games` (2 query).
4. **Koneksi database (`config/database.php`)** menjalankan `SET time_zone = '+00:00'` tambahan pada setiap koneksi padahal `PDO::MYSQL_ATTR_INIT_COMMAND` sudah menyetel timezone.
5. `EXPLAIN`/`SHOW INDEX` menunjukkan index yang ada sudah memadai; tidak ada bukti yang membenarkan perubahan skema/index.

### Frontend & enam game (audit read-only)

Audit statis bridge, komponen, dan enam modul game menemukan **0 Critical, 0 High, 7 Medium, 10 Low**; tidak ditemukan leak memory/DOM tak terbatas yang terkonfirmasi. Temuan utama yang relevan:

- **Medium:** loop render tetap aktif pada fase ready/game-over (lintas game); minimap Dungeon Escape menggambar ulang seluruh grid setiap ~120ms; AI Dungeon memanggil LOS/BFS pada hot path; Pixel Jumper membuat puluhan tween infinite pickup; Snake menggambar ulang canvas penuh dan membuat gradient tiap frame; timeout game-over Snake tidak tersimpan; Gem Match menulis HUD DOM tiap frame clock (~60×/detik).
- **Low:** `will-change: transform` permanen pada sel Gem Match; hint pulse infinite; `getBoundingClientRect()` joystick dipanggil pada setiap `pointermove` (Dungeon & Space); Pixel Jumper menyimpan 5 texture langit full-resolution; double refresh listener `initPageMotion`; catalog filter menulis `history.replaceState` tiap keystroke; navbar scroll handler tanpa throttle; pointer tilt homepage membuat tween/rect read per event; ScrollTrigger ikut eager-load di halaman game; potensi CLS dari aspect ratio yang belum direserve.
- **UX backlog:** form `/admin/reviews` memiliki `min-width: 210px` yang overflow pada viewport 320px; endpoint identitas pemain belum memiliki rate limit; dokumentasi joystick Dungeon Escape tidak akurat (implementasi sudah ada di baseline).

## 5. Optimasi yang dilakukan

### Backend / konfigurasi

- `app/Models/GameModel.php`: `getPlatformStats()` menggabungkan 4 `COUNT` menjadi 1 query dengan scalar subquery (4 → 1 query).
- `app/Controllers/GameController.php`: `reviewsTotal` diambil dari `$ratingSummary['rating_count']` yang sudah dihitung `getSummaryForGame()`, menghapus query `COUNT` duplikat.
- `app/Models/ReviewModel.php`: menghapus `countVisibleReviewsForGame()` yang tidak lagi dipakai.
- `app/Models/LeaderboardModel.php`: `getGlobalSummary()` menggabungkan `ranked_players`, `total_runs`, dan `active_games` ke 1 query (2 → 1 query).
- `config/database.php`: `SET time_zone` tambahan hanya dijalankan sebagai fallback bila `PDO::MYSQL_ATTR_INIT_COMMAND` tidak tersedia; jalur normal tidak lagi melakukan round-trip ganda.
- Tidak ada perubahan schema, migration, seed, atau index.

### Frontend / game

- `public/assets/css/components.css`: animasi entrance `.alert` (`pg-alert-enter`).
- `public/assets/css/pages/admin.css`: reveal admin detail + perbaikan media query form mobile Reviews.
- `public/assets/games/gem-match/game.js`: cache/diff nilai HUD di `syncHud()` (`hudCache`) agar text/class/style/ARIA hanya ditulis saat nilai berubah.
- `public/assets/games/gem-match/game.css`: menghapus `will-change: transform` permanen dari `.pg-gem__cell`.
- `public/assets/games/snake-reloaded/game.js`: cache radial gradient background per ukuran canvas; simpan dan bersihkan `gameOverTimer` pada reset/crash/destroy.
- `public/assets/games/dungeon-escape/game.js`: cache peta statis minimap ke offscreen canvas (`minimapBase` + `paintMinimapBase()`, marker tetap digambar live); cache `joystickRect` saat pointerdown dan reset saat release/blur/visibility/resize/pause/restart/destroy.
- `public/assets/games/space-defender/game.js`: cache `joystickRect` saat pointerdown dan reset saat release/blur/visibility/resize.
- Dokumentasi: `docs/DEVELOPMENT.md`, `docs/PRD.md`, `docs/GAME_DEVELOPMENT.md`, `docs/DESIGN.md` diperbarui (penomoran Phase 7/8/9, joystick, animation system).

## 6. Animation dan motion enhancement

**Status: PASS untuk enhancement yang dikirim; eksperimen View Transitions dibatalkan.**

- **Alert entrance** (`components.css`): `@keyframes pg-alert-enter` dari `opacity: 0; translateY(-6px)` ke `opacity: 1; translateY(0)`, durasi `220ms ease-out both`. Hanya `transform`/`opacity`, tanpa layout shift. Probe browser: computed `animationName: pg-alert-enter`, `animationDuration: 0.22s`.
- **Admin detail reveal** (`admin.css`): `@keyframes pg-admin-detail-reveal` (`translateY(-4px)` → `0`, opacity 0 → 1) pada `.admin-action-details[open] > .admin-inline-form`, durasi `160ms` dengan `var(--ease-standard)` (`cubic-bezier(0.22, 1, 0.36, 1)`). Probe: computed `pg-admin-detail-reveal`, 0.16s; setelah 350ms opacity `1`, transform `none`; 0 console error.
- **Reduced motion**: aturan global `base.css` sudah ada (`animation-duration: 0.01ms !important`, `animation-iteration-count: 1`, `transition-duration: 0.01ms !important`, `scroll-behavior: auto`). Diuji headless Chrome dengan `--force-prefers-reduced-motion`: `matchMedia('(prefers-reduced-motion: reduce)')` true; alert, form reveal, dan button transition terbaca `1e-05s`; scroll behavior `auto`. Mode normal: `reduced: false`, alert 0.22s, form 0.16s, button transition 0.16s, scroll `smooth`.
- **CSS View Transitions API — dibatalkan:** `@view-transition { navigation: auto; }` sempat ditambahkan ke `base.css` untuk cross-document fade. Pengujian navigasi di Chrome memunculkan console error `AbortError: Transition was skipped` pada halaman tujuan (bahkan setelah aturan dihapus saat runtime, error hilang tanpa transisi). Karena merusak syarat console bersih, aturan dihapus sepenuhnya dan `base.css` dikembalikan identik dengan baseline. Tidak ada page transition yang diklaim.
- Tidak ada library animasi baru; FIRE/WATER/EARTH/AIR/LIGHT theme dan animasi gameplay tidak diubah.

## 7. Dungeon Escape joystick

**Status: PASS (lokal).** Tidak ada defect D-pad yang ditemukan; implementasi virtual joystick sudah lengkap di baseline `4651737`. Phase 7 memverifikasi perilakunya dan menambahkan optimasi low-risk.

Perilaku terverifikasi (harness 390×844, `?dungeon_debug=1`):

- Joystick tampil pada perangkat sentuh, area kontrol 108×108px, `touch-action: none`, mendukung drag 360° dan diagonal dengan normalisasi (`JOYSTICK_DEAD_ZONE = 0.16`, `JOYSTICK_TRAVEL_RATIO = 0.26`).
- Pointer capture dan multi-touch guard per `pointerId`: pointer kedua diabaikan dan `pointerup`-nya tidak mereset pointer pertama.
- Gerak kanan menghasilkan knob `translate3d(28.08px, 0, 0)`; diagonal menghasilkan `translate3d(19.8556px, -19.8556px, 0)` dengan velocity komponen ±107.5 (magnitudo diagonal setara cardinal 152); cardinal velocity ±152.
- Release menghentikan velocity dan mereset knob ke `translate3d(0, 0, 0)`; `blur` mem-pause bridge dan mereset joystick/velocity; `visibilitychange` hidden mereset; resize mereset; keyboard tetap berfungsi aditif (velocity 152).
- Minimap: peta statis digambar sekali ke offscreen canvas; marker key/exit/player tetap digambar live. Verifikasi piksel marker (putih/teal/kuning) berhasil.
- 0 console error.

Optimasi yang ditambahkan di `public/assets/games/dungeon-escape/game.js`: `joystickRect` di-cache sekali pada `pointerdown` (bukan `getBoundingClientRect()` setiap `pointermove`), di-invalidasi pada reset/blur/visibility/resize/pause/restart/destroy, dan listener `window resize` ditambahkan untuk mereset input. Space Defender mendapat optimasi rect cache + reset resize yang sama; smoke joystick 112×112 berhasil (knob `translate3d(21.3829px, -21.3829px, 0)`, reset saat release, 0 error).

Tidak ada perubahan combat, AI, level design, atau balance. Dokumentasi joystick dikoreksi di `docs/GAME_DEVELOPMENT.md`.

## 8. Admin Reviews mobile fix

**Status: PASS.**

- Penyebab: `.admin-inline-form` memiliki `min-width: 210px`; pada viewport 320px kontrol overflow/clipping di dalam cell aksi. Viewport 360/390/430/1366px sudah tidak clipping sebelum perbaikan.
- Perbaikan di `public/assets/css/pages/admin.css` dalam `@media (max-width: 360px)`:
  - `.admin-inline-form { min-width: 0; width: 100%; }`
  - `.admin-action-details { max-width: 100%; }`
- Hasil pengukuran ulang `/admin/reviews` (semua 6 form disclosure dibuka, form diukur setelah render):

| Viewport | Form width (bounding) | Clipped control/visible | Form overflow | Horizontal document overflow | Console error |
|---|---:|---:|---:|---:|---:|
| 320×568 | 149.7px | 0 | 0 | tidak | 0 |
| 360×800 | 189.7px | 0 | 0 | tidak | 0 |
| 390×844 | — | 0 | 0 | tidak | 0 |
| 430×932 | — | 0 | 0 | tidak | 0 |
| 1366×768 | — | 0 | 0 | tidak | 0 |

- Desktop/layout lebih besar tidak diubah karena aturan dibatasi `max-width: 360px`; input/button tetap terlihat dan usable; tidak ada perubahan moderation, otorisasi, atau CSRF.

## 9. Player Identity rate limiting

**Status: PASS (lokal); perilaku hosting belum diuji (NOT TESTED).**

- Implementasi di `app/Controllers/PlayerController.php` memakai `App\Helpers\RateLimiter` yang sudah ada (file-based sliding window, tanpa query/tabel baru, kompatibel InfinityFree).
- Batas:
  - Per session: **10 request / 60 detik**, bucket `pg_identity_rl_s_<sha1(session_id)>`.
  - Backstop per IP: **120 request / 60 detik**, bucket `pg_identity_rl_ip_<sha1(REMOTE_ADDR)>`.
- Rasional: onboarding, ganti nickname, dan recovery Game Bridge masing-masing normalnya 1 POST; 10/menit per session jauh di atas pemakaian normal and hanya menangkap loop/script. Backstop IP sengaja tinggi agar IP bersama/proxy hosting tidak memblokir pengunjung sah.
- `clientIp()` hanya memakai `REMOTE_ADDR` (tidak mempercayai header proxy yang dapat dipalsukan).
- Urutan eksekusi: CSRF diverifikasi → nickname divalidasi → rate limit dikonsumsi → baru DB write. Request invalid (CSRF/nickname) tidak membuat pemain dan tidak membakar slot bucket normal.
- Respons saat limit tercapai:
  - JSON (`Accept: application/json`): HTTP **429** dengan `{ "ok": false, "error": "...", "retry_after": 60 }`.
  - Non-JSON: redirect ke halaman asal (`/playground/profile` untuk form) dengan flash `player_identity` bertipe error (`Too many nickname updates...`).
- Bukti pengujian lokal:
  - Nickname invalid + CSRF valid → `422`, bucket tidak dikonsumsi, DB tidak berubah.
  - CSRF hilang → `403`, bucket tidak dikonsumsi, DB tidak berubah.
  - Bucket session dipenuhi lebih dulu → `429` JSON, `retry_after: 60`, tidak ada player baru.
  - Request form-encoded yang kena limit → `302` ke `/playground/profile`, flash error tampil.
  - Bucket dibersihkan: onboarding normal → `201` membuat player id `842`; update nickname → `200` (`Phase7QA2`); kedua bucket terpakai 1 slot.
  - Player test `842` dan seluruh bucket/session test sudah dihapus/dibersihkan; tidak ada identitas test tertinggal di DB.
- Kontrak `PlayerIdentity`, validasi nickname, CSRF, dan alur Game Bridge tidak diubah.

## 10. Optimasi enam game

**Status: PARTIAL.** Audit read-only mencakup shared bridge/motion, komponen, dan enam game; optimasi low-risk diterapkan selektif. Tidak ada perubahan gameplay, scoring, progression, difficulty, atau collision.

| Game | Optimasi yang diterapkan | Verifikasi | Sisa temuan |
|---|---|---|---|
| **Gem Match** | `syncHud()` cache/diff nilai HUD; hapus `will-change: transform` permanen | MutationObserver 390×844: idle 1300ms hanya **1 mutasi** (tick clock); swap hint: time `1:30 → 1:27`, moves `45 → 44`, goal `0/700 → 490/700` (mid `220/700`, progress 70%), 35 sel, hint hilang, 0 console error | Hint pulse infinite (Low); HUD `syncHud` tetap dipanggil dari rAF |
| **Snake Reloaded** | Cache radial background gradient per ukuran canvas; simpan/batalkan `gameOverTimer` | Canvas render/resize `472×378 → 412×330`, 4 tombol dpad, 0 console error; `node --check` lolos | Skip render saat idle/dirty-frame belum diterapkan (Medium); draw full canvas tetap per frame |
| **Dungeon Escape** | Cache peta statis minimap ke offscreen canvas; cache rect joystick + reset resize | Minimap base+marker terverifikasi; joystick 390×844 lolos semua skenario (lihat §7); 0 console error | AI LOS/BFS hot path (Medium); idle render loop (Medium) |
| **Space Defender** | Cache rect joystick + reset resize | Joystick 112×112 lolos; load/start 0 console error | Shared idle Phaser loop saat ready/game over (Medium) |
| **Pixel Jumper** | Tidak ada perubahan kode (audit saja) | Load/start 0 console error; syntax baseline tidak diubah | ~74 infinite pickup tweens (Medium); 5 texture langit full-res (Low) — butuh parity visual |
| **Brain Battle** | Tidak ada perubahan kode (audit saja) | Load/start 0 console error; syntax baseline tidak diubah | Shared rAF tetap aktif di fase non-playing (Medium); question bank eager-load di module graph (Low) |

Tidak ada `leak` tak terbatas yang terkonfirmasi. Semua library vendor tetap lokal; tidak ada dependency baru.

## 11. Before/after measurement

### Query count per request (deterministik, MySQL general log)

| Route | Sebelum | Sesudah | Selisih | Hasil data |
|---|---:|---:|---:|---|
| `/` | 13 | 9 | -4 | Identik |
| `/games` | 10 | 9 | -1 | Identik |
| `/leaderboard` | 9 | 7 | -2 | Identik |
| Game detail | 12 | 10 | -2 | Identik |
| Play route | 6 | 5 | -1 | Identik |
| `/categories` | 7 | 6 | -1 | Identik |

Rincian sumber penghematan:

- `GameModel::getPlatformStats()`: 4 query → 1 query (hemat 3 di `/`).
- `GameController` review total: 1 query `COUNT` duplikat dihapus (hemat 1 di game detail).
- `LeaderboardModel::getGlobalSummary()`: 2 query → 1 query (hemat 1 di `/leaderboard`).
- `config/database.php`: `SET time_zone` ganda dihapus pada jalur normal (hemat 1 query per request di semua route yang membuka DB); fallback dipertahankan bila `PDO::MYSQL_ATTR_INIT_COMMAND` tidak tersedia.
- Semua nilai respons dibandingkan dan identik; tidak ada perubahan pada isi leaderboard, statistik, review total, atau hasil query.

### Pengukuran UX / animasi / game

- **Admin Reviews:** sebelum perbaikan 320px ter-clipping (form `min-width: 210px`); sesudah 0 clipped/overflow di 320/360/390/430/1366px. 360/390/430/1366 sudah 0 clipping sebelum dan sesudah.
- **Reduced motion:** normal `reduced:false` (alert 0.22s, form 0.16s, transition 0.16s, scroll smooth) → reduced `reduced:true` (alert/form/transition `1e-05s`, scroll `auto`).
- **Admin detail reveal:** computed `pg-admin-detail-reveal`, `0.16s`, timing `cubic-bezier(0.22, 1, 0.36, 1)`, awal `opacity: 0; translateY(-4px)`, akhir `opacity: 1; transform: none`.
- **Gem Match HUD:** sesudah optimasi, 1300ms idle hanya 1 mutasi HUD (clock); sebelum kode menulis HUD setiap frame clock (~60×/detik) — ini bukti kode + observasi DOM, bukan FPS trace.
- **Joystick:** joystick bekerja pada semua skenario yang diuji; pengukuran adalah nilai transform/velocity dan reset behavior, bukan pengukuran latency input.
- **Tidak diuji/diukur:** FPS, frame time, CPU/GPU usage, memory, Lighthouse, CLS metric, TTFB/FCP setelah perubahan (tidak ada klaim perbaikan latency), dan performa di hosting InfinityFree nyata.

## 12. QA results

**Status keseluruhan: PASS untuk cakupan yang diuji; beberapa area secara eksplisit NOT TESTED.**

| Item QA | Status | Bukti |
|---|---|---|
| Lint PHP file yang diubah | **PASS** | `php -l` tanpa error untuk `GameController.php`, `PlayerController.php`, `GameModel.php`, `LeaderboardModel.php`, `ReviewModel.php`, `config/database.php`. |
| Syntax JS file yang diubah | **PASS** | `node --check` lolos untuk `dungeon-escape/game.js`, `gem-match/game.js`, `snake-reloaded/game.js`, `space-defender/game.js`. |
| Admin mobile form `/admin/reviews` 320/360/390/430/1366 | **PASS** | 0 clipped control, 0 form overflow, 0 horizontal overflow, 0 console error (6 disclosure form dibuka). |
| Admin routes smoke | **PASS** | `/admin`, `/admin/games`, `/admin/games/create`, `/admin/categories`, `/admin/players`, `/admin/scores`, `/admin/reviews` dimuat di browser dengan sesi admin sementara: 0 console error, tanpa overflow. Setelah cleanup, admin tanpa sesi diarahkan `302` ke `/admin/login`. |
| Reduced-motion probe | **PASS** | Normal vs `--force-prefers-reduced-motion` sesuai §6. |
| Alert + admin detail animation | **PASS** | Computed animation name/duration/transform terverifikasi, 0 console error. |
| Gem Match HUD + swap | **PASS** | MutationObserver & swap pada 390×844 sesuai §10; 0 console error. |
| Snake Reloaded smoke | **PASS** | Canvas render/resize, 4 dpad, 0 console error. |
| Dungeon Escape smoke + minimap | **PASS** | Debug smoke 390×844, marker minimap terverifikasi, 0 console error. |
| Space Defender smoke + joystick | **PASS** | Load/start/joystick, 0 console error; satu score QA (`id=398`, 0 poin, 8s) sempat dibuat dan sudah dihapus untuk restore baseline. |
| Pixel Jumper & Brain Battle smoke | **PASS** | Load/start tanpa console error (tidak ada perubahan kode). |
| Public route smoke | **PASS** | `/`, `/games`, `/categories`, `/leaderboard`, `/profile`, `/history` merespons `200`; pengecekan browser tidak menemukan horizontal overflow; navigasi `/` → `/games/` setelah revert View Transitions 0 console error. |
| Player Identity rate limit end-to-end | **PASS (lokal)** | Lihat §9. |
| Admin moderation POST (hide/delete review) | **NOT TESTED** | Perubahan hanya CSS layout; skema/PHP moderasi dan CSRF tidak diubah. Form submit sungguhan tidak dijalankan ulang di Phase 7. |
| Full Phase 6.1 regression suite | **NOT TESTED** | Sesuai lingkup, hanya targeted regression; bukan pengulangan QA penuh. |
| FPS/memory/hosting budget | **NOT TESTED** | Tidak ada profiling FPS/CPU/memory atau pengukuran InfinityFree. |

## 13. Regression results

- **Public routes:** `/`, `/games`, `/categories`, `/leaderboard`, `/profile`, `/history` → `200`; tidak ada horizontal overflow pada pengecekan browser; setelah `base.css` dikembalikan, navigasi antar halaman bersih dari console error.
- **Enam game play route:** semua `200` (`snake-reloaded`, `dungeon-escape`, `pixel-jumper`, `gem-match`, `space-defender`, `brain-battle`).
- **Bomb Party:** `/games/bomb-party/play` → `404`; katalog `/games` tidak memuat Bomb Party; flag/config tetap nonaktif (detail §14–§15).
- **Admin auth:** `/admin/reviews` tanpa sesi → `302` ke `http://localhost/playground/admin/login` setelah akun QA dihapus; sesi admin sementara sebelumnya tidak meninggalkan akses.
- **Backend contract:** hasil query sebelum/sesudah identik; rate limiting hanya menambah guard pada `POST /player/identity` setelah CSRF dan validasi, tanpa mengubah kontrak JSON/redirect normal.
- **Gameplay:** Gem Match hint/swap/clock, Snake resize, Dungeon Escape joystick/minimap/keyboard, Space Defender joystick; 0 console error di semua smoke yang dijalankan.
- **Database:** dikembalikan persis ke baseline setelah QA; tidak ada schema/migration yang diterapkan.
- **Git:** `git status --short` hanya memuat file yang memang diubah Phase 7 + laporan baru; tidak ada file QA temporary (`public/qa/` sudah dihapus), log MySQL sementara sudah dihapus, dan `general_log = OFF`.

## 14. Database state

- **Schema:** tidak ada perubahan. Tidak ada migration/seed baru; `database/schema.sql` tidak berubah.
- **Data baseline setelah cleanup:**
  - `players`: **9**
  - `scores`: **54**
  - `game_reviews`: **3**
  - `admins`: **0**
  - `admin_sessions`: **0**
  - `admin_audit_logs`: **0**
  - Tabel runtime Bomb Party (`bp_rooms`, `bp_room_players`, `bp_matches`, `bp_match_players`, `bp_turns`, `bp_words`, `bp_player_stats`): **0** baris.
  - Seed kamus/prompt: `bp_dictionary` **134.025** baris, `bp_prompts` **18.252** baris (data seed, bukan session test).
  - `games` untuk `bomb-party`: `is_active = 0`.
- **Cleanup QA yang dilakukan:**
  - Player test `842` (`Phase7QA2`) dan bucket/session test dihapus/dibersihkan.
  - Admin QA `pg7qa_admin` (id 27), `admin_sessions` (id 33), `admin_audit_logs` (id 90) dihapus.
  - Score QA `scores.id = 398` (player 838, space-defender, score 0, durasi 8s, 2026-12-17 19:32:03) dihapus; jumlah scores kembali 54.
  - `public/qa/` dihapus; file temp `%TEMP%\opencode\pg7_*` dihapus; `C:\xampp\mysql\data\LAPTOP-QQGMOCBT.log` dihapus setelah `general_log = OFF`.
  - `config/admin-setup.local.php` sudah tidak ada; hanya `config/database.local.php` (gitignored) yang tersisa sebagai konfigurasi lokal.
- **Kredensial/secret:** tidak ada kredensial atau token yang di-commit/ditulis ke repo; `.gitignore` diperkuat untuk `config/app.local.php` dan `config/admin-setup.local.php`.

## 15. Bomb Party gating

**Status: PASS (tetap gated; tidak ada perubahan).**

- `config/bomb_party.php`: `'enabled' => false`.
- Database: `games.slug = 'bomb-party'` memiliki `is_active = 0`.
- Route `/games/bomb-party/play` mengembalikan `404`; katalog `/games` tidak menampilkan teks/link Bomb Party.
- Tabel `bp_*` runtime kosong; data seed kamus/prompt tetap ada sesuai baseline.
- Tidak ada perubahan pada flag, polling, route API, atau arsitektur Bomb Party di Phase 7.

## 16. Deferred findings

| Severity | Temuan | Alasan ditunda / risiko |
|---|---|---|
| Medium | Loop/render tetap aktif pada fase ready/game-over (Snake rAF, Dungeon traps/minimap, Pixel idle effects, Space Phaser scene, Brain rAF); usul hook `suspend()/resume()` | Menyentuh lifecycle bersama/game; risiko sedang, perlu regression test keenam game dan perbaikan bridge. |
| Medium | Dungeon Escape AI LOS/BFS pada hot path (pathfinding array allocation, BFS burst) | Mengubah perilaku AI/deteksi berisiko; butuh cache per enemy + pengujian AI terpisah. |
| Medium | Pixel Jumper: puluhan tween infinite pickup (~74 pada stage akhir) | Perlu parity visual/animasi dan timing unlock; belum ada profiling untuk membuktikan dampak di perangkat target. |
| Medium | Snake Reloaded: dirty flag/skip render saat idle belum ditambahkan (baru gradient cache) | Perlu memastikan semua animasi particle/pulse tetap ter-render dan tidak ada frame yang terlewat. |
| Low | Gem Match: hint pulse infinite; hint belum dihentikan otomatis | Perlu keputusan UX/visual; dampak kecil dan bounded. |
| Low | Pixel Jumper: lima texture langit full-resolution (~9.9 MiB estimasi backing store) | Perlu memory snapshot/verifikasi visual sebelum konsolidasi texture. |
| Low | Shared: `initPageMotion()` dipanggil dua kali di home (refresh listener ganda), catalog filter menulis URL per keystroke, navbar scroll tanpa throttle, home pointer tilt rect/tween per event, ScrollTrigger eager-load di halaman game | Optimasi mikro/low-risk yang belum diukur dampaknya; perlu trace sebelum menyentuh. |
| Low | Shared: `aspect_ratio` dari server belum dipakai untuk reservasi stage; potensi CLS belum diukur | Jangan diterapkan tanpa pengukuran CLS dan reservasi dimensi yang tepat. |
| Low | Brain Battle: question bank eager-load dalam module graph | Perlu trace module/network sebelum memecah bank. |
| Info | Eksperimen CSS View Transitions API dihapus | Menghasilkan `AbortError: Transition was skipped` di console saat navigasi; demi console bersih, `base.css` dikembalikan ke baseline. |
| Info | Admin moderation POST belum diregresi ulang | Phase 7 hanya mengubah CSS layout; tetap disarankan smoke manual sebelum deployment. |
| Info | Profiling FPS/CPU/memory perangkat mobile dan batas hosting InfinityFree belum diukur | Di luar lingkup lokal Phase 7; diperlukan sebelum klaim performa produksi dan sebelum menaikkan batas Bomb Party. |

## 17. File changes

**18 file termodifikasi + 1 laporan baru (semua uncommitted):**

| File | Perubahan |
|---|---|
| `.gitignore` | Tambah `config/app.local.php`, `config/admin-setup.local.php`. |
| `app/Controllers/GameController.php` | `reviewsTotal` dari `ratingSummary['rating_count']`; hapus query hitung duplikat. |
| `app/Controllers/PlayerController.php` | Rate limiting identitas: 10/60s per session + 120/60s per IP, response 429 JSON/flash, konsumsi setelah CSRF+validasi. |
| `app/Models/GameModel.php` | `getPlatformStats()` 4 query → 1. |
| `app/Models/LeaderboardModel.php` | `getGlobalSummary()` 2 query → 1. |
| `app/Models/ReviewModel.php` | Hapus `countVisibleReviewsForGame()` yang tidak terpakai. |
| `config/database.php` | Hapus `SET time_zone` ganda pada jalur normal; fallback dipertahankan. |
| `public/assets/css/components.css` | Animasi entrance `.alert` (`pg-alert-enter` 220ms). |
| `public/assets/css/pages/admin.css` | Fix mobile `max-width: 360px` + animasi reveal admin detail (`pg-admin-detail-reveal` 160ms). |
| `public/assets/games/dungeon-escape/game.js` | Cache offscreen minimap; cache `joystickRect` + reset resize/blur/visibility. |
| `public/assets/games/gem-match/game.css` | Hapus `will-change: transform` dari `.pg-gem__cell`. |
| `public/assets/games/gem-match/game.js` | Cache/diff HUD di `syncHud()`. |
| `public/assets/games/snake-reloaded/game.js` | Cache gradient background; kelola/clear `gameOverTimer`. |
| `public/assets/games/space-defender/game.js` | Cache `joystickRect` + reset resize/blur/visibility. |
| `docs/DESIGN.md` | Dokumentasi alert entrance, admin detail reveal, reduced motion. |
| `docs/DEVELOPMENT.md` | Phase 7 Performance/UX/Animation (completed), Phase 8 Deployment, Phase 9 Launch Readiness (planned). |
| `docs/GAME_DEVELOPMENT.md` | Dokumentasi akurat virtual joystick Dungeon Escape/Space Defender dan mobile control. |
| `docs/PRD.md` | Penomoran fase 7–9 diperbarui. |
| `PHASE_7_PERFORMANCE_UX_REPORT.md` | Laporan ini (baru). |

Tidak ada file terhapus dari Git, tidak ada perubahan schema/seed, dan tidak ada file sementara QA tertinggal di repo.

## 18. Rekomendasi kelanjutan

1. **Review diff dan commit Phase 7** dengan commit terpisah/terjelas setelah pemilik repo menyetujui; jangan commit kredensial lokal (`config/database.local.php` tetap gitignored).
2. **Phase 8 (Deployment):** siapkan hosting InfinityFree, import schema/seed tanpa password admin default, buat admin pertama via setup token sekali pakai, verifikasi proteksi direktori dan routing, serta ukur batas hosting nyata sebelum mempertimbangkan aktivasi Bomb Party.
3. **Sebelum/saat Phase 8–9:** lakukan profiling FPS/CPU/memory di perangkat mobile target dan ukur TTFB/FCP/CLS produksi; gunakan hasilnya untuk memprioritaskan temuan Medium yang ditunda (terutama idle render loop `suspend()/resume()`, AI LOS/BFS Dungeon, pickup tweens/sky textures Pixel Jumper).
4. **Smoke manual admin:** ulangi submit hide/delete review pada sesi admin sementara (lalu hapus akun/sesi/audit log) sebelum deployment untuk menutup item NOT TESTED pada fase ini.
5. **Pertahankan gating Bomb Party** sampai pengukuran hosting dan QA multiplayer selesai; jangan aktifkan flag di produksi berdasarkan data lokal saja.
6. **Hindari perubahan lain di luar ruang lingkup:** jangan mengubah skor, leaderboard contract, gameplay, atau skema tanpa bukti tambahan; pertahankan `prefers-reduced-motion` dan konsol bersih pada setiap enhancement animasi berikutnya.
