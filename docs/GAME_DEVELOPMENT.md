# PLAYGROUND
## Game Development Architecture & Integration Guide

**Version:** 1.0
**Phase:** Phase 4 — Game Development Standard
**Stack:** PHP 7.4+ Native, MySQL (PDO), HTML5/CSS3, JS ES6+, GSAP 3.12.5, Phaser 3.80.1
**Target Hosting:** InfinityFree (Apache + PHP + MySQL)

---

## 1. Tujuan & Cakupan

Dokumen ini menetapkan standar arsitektur, kontrak integrasi, lifecycle, keamanan, performa, dan pengujian untuk seluruh mini-game di Playground sebelum implementasi game pertama dimulai.

Seluruh game wajib mematuhi spesifikasi produk dan UI pada:
- `AGENTS.md`
- `docs/PRD.md`
- `docs/DESIGN.md`
- `docs/DEVELOPMENT.md`
- `docs/DATABASE.md`

### Daftar Game & Urutan Pengembangan yang Disarankan

| Urutan | Judul | Slug | Engine Wajib | Kategori |
|---|---|---|---|---|
| 1 | Snake Reloaded | `snake-reloaded` | Vanilla JS + HTML5 Canvas | Arcade |
| 2 | Dungeon Escape | `dungeon-escape` | Phaser.js 3.80.1 | Adventure |
| 3 | Pixel Jumper | `pixel-jumper` | Phaser.js 3.80.1 | Arcade |
| 4 | Gem Match | `gem-match` | Vanilla JS + DOM/CSS | Puzzle |
| 5 | Space Defender | `space-defender` | Phaser.js 3.80.1 | Action |
| 6 | Brain Battle | `brain-battle` | Vanilla JS + DOM/CSS | Quiz |

**Status implementasi:** Snake Reloaded (Phase 4.1), Dungeon Escape (Phase 4.2), Pixel Jumper (Phase 4.3), Gem Match (Phase 4.4), Space Defender (Phase 4.5), dan Brain Battle (Phase 4.6) sudah playable.

### Bomb Party Multiplayer (Phase 4.9a–4.9d + Phase 9E-2 Remediation + R1/R2 — Implemented, Public, Bilingual)

Bomb Party bukan game single-player ketujuh dan **tidak** memakai Play Shell/Game Bridge score flow. Bomb Party adalah modul multiplayer turn-based dengan:

- Room 6 digit yang dapat dibuat atau di-join tamu dengan identitas guest valid (tanpa allowlist), termasuk dari daftar room waiting publik; 2–8 pemain per room dan pilihan bahasa room Indonesian (`id`) atau English (`en`); pemain dengan nyawa 0 tereliminasi dan tetap di room sebagai penonton.
- Setiap pemain mulai dengan 3 nyawa; timeout mengurangi 1 nyawa dan eliminasi baru terjadi saat nyawa mencapai 0. Rematch mereset nyawa ke 3.
- Pemain pertama dipilih acak oleh server (`random_int`) tiap match/rematch dan disimpan di turn 1 (`first_player_id`).
- State turn/timer/nyawa/kata di MySQL; validasi kata di server terhadap kamus bahasa room. Prompt aktif memenuhi `word_count >= 30` dan minimal 8 kata umum (`bp_dictionary.is_common = 1`) per bahasa; kamus Indonesian 134,025 kata / 18,252 prompt (2,239 aktif), English 67,951 kata / 200 prompt (200 aktif).
- Dedicated view `views/games/bomb-party.php` dan API `/api/bomb-party/*`.
- Polling rendah frekuensi (bukan WebSocket/SSE/long polling) dengan budget hosting: aktif 2 detik, menunggu 4 detik, lobby 4 detik (backoff 8/15 detik), spectator 12 detik.
- Turn 1 diawali countdown 5 detik (`ready_at = created_at + countdown_ms`, input terkunci dan aktif otomatis setelah `ready_at`); turn 2+ memakai `handoff_ms = 0` sehingga `ready_at = created_at` dan langsung fase menjawab; fuse 15–28 detik, grace 500 ms. Polling tidak boleh memulai atau memperpanjang bom.
- Tidak menulis ke `scores` atau memakai `play_nonce` pada Phase 4.9a.

Arsitektur lengkap, schema, API, aturan turn, dan checklist ada di `docs/BOMB_PARTY_ARCHITECTURE.md`. Desain telah divalidasi dan implementasi 4.9a–4.9d, remediasi 9E-2, serta R1/R2 sudah berjalan; status publik mengikuti `config/bomb_party.php` (`enabled => true`, `controlled_test.enabled => false`) dan row `bomb-party` `is_active = 1`, `is_featured = 1`, `sort_order = 7`.

### Catatan Integrasi Phaser & DOM Game pada Play Shell (Phase 4.2–4.6)

- `game-bridge.js` memanggil `event.preventDefault()` untuk `Arrow*` dan `Space` saat game berstatus `playing` agar halaman tidak menggulir. Phaser `KeyboardManager` mengabaikan event yang sudah `defaultPrevented`, sehingga game Phaser **tidak boleh** hanya mengandalkan `this.input.keyboard.addKeys()` untuk tombol tersebut.
- Solusi yang dipakai Dungeon Escape dan Pixel Jumper: modul memasang listener `window` `keydown`/`keyup` sendiri untuk pergerakan (`Arrow`/`WASD`) dan aksi/lompat (`Space`/`J`), lalu membersihkan state tombol saat pause, blur, restart, dan shutdown.
- Dungeon Escape juga menyediakan virtual joystick sentuh (tampil hanya pada perangkat sentuh) dengan pointer capture, dead zone, normalisasi diagonal, dan reset otomatis pada release, blur, visibility hidden, pause, restart, shutdown, serta resize. Keyboard tetap berfungsi sebagai input aditif.
- Input Phaser tetap aman dipakai untuk tombol yang tidak di-prevent oleh bridge. Jika pola ini dibutuhkan game Phaser berikutnya, ekstrak helper bersama daripada menduplikasi logika.
- Pixel Jumper memakai stage aspect `16 / 10` (`960×600`) via `aspect_ratio` dan `use_phaser => true` di `games/pixel-jumper/index.php`, serta aset prosedural + Web Audio lokal di `public/assets/games/pixel-jumper/`.
- Gem Match (Phase 4.4) menggunakan `engine => 'dom'`, `use_phaser => false`, dan `aspect_ratio => '1 / 1'` di `games/gem-match/index.php` dengan board 8×8 Vanilla JS + DOM/SVG + CSS GPU-composited (`translate3d`), Pointer Events terpadu untuk klik/drag/tap/swipe, keyboard navigasi grid, 5 level progresif, Web Audio lokal, serta kalibrasi batas skor `config/games.php` (`max_score=250000`, `max_score_per_second=1000`).
- Space Defender (Phase 4.5) memakai Phaser 3.80.1 dengan view `960×720` (`aspect_ratio => '4 / 3'`), input keyboard `WASD`/`Arrow`, auto-fire, dan `P`/`Esc` pause; virtual joystick multi-touch untuk pergerakan. Overlap grup-vs-sprite Phaser memberi argumen sprite lebih dulu, sehingga callback collision membaca objek dari argumen kedua. Aset prosedural, Web Audio, wave/power-up terpusat di `public/assets/games/space-defender/`, dan batas skor ada di `config/games.php` (`max_score=500000`, `max_score_per_second=600`).

### Brain Battle (Phase 4.6)

- **Runtime:** `games/brain-battle/index.php` + `public/assets/games/brain-battle/` (`game.js`, `brain-view.js`, `questions.js`, `skills.js`, `brain-audio.js`, `game.css`); `engine => 'dom'`, `use_phaser => false`, `aspect_ratio => '4 / 3'`, shared `mountGame(host, bridge, context)` + Play Shell + Game Bridge. Tidak menambah API, schema, identitas, anti-cheat, atau scoring baru.
- **Gameplay:** endless multi-choice; 4 pilihan diacak; kategori All Themes, Science, Technology, Gaming, General Knowledge, History, Geography; 3 hearts; 10s per pertanyaan; countdown 3s hanya sebelum pertanyaan pertama; correct answers advance immediately; streak & multiplier x1.0/x1.1/x1.25/x1.5; jawaban terkunci setelah pick pertama diterima; pause/blur/visibility; reduced motion.
- **Bank soal:** **359 pertanyaan validated offline**, unique ID, kategori/difficulty/answer/explanation. Distribusi: Science 56, Technology 60, Gaming 60, General Knowledge 60, History 58, Geography 65. Deck shuffle per session; tidak ada repeat per sesi sebelum pool habis; filter per kategori; deterministic fallback setelah exhaustion; localStorage hanya menyimpan recent-question IDs `pg_brain_recent_questions_v1`, bukan identitas/skor. Penambahan soal memakai validator `validateQuestionBank()`.
- **Scoring:** correct `remainingSeconds = min(10, max(0, floor(remainingMs/1000)))`; `base = 100 + 10 × remainingSeconds`; `total = Math.round(base × streakMultiplier × doubleMultiplier)`. Wrong/timeout = 0 point; tanpa proteksi satu heart hilang (Heart Guard dapat membloknya); score naik pada correct, Revive replay correct, dan Lucky Bonus instant. Bridge `scoreUpdated`, `gameOver`, duration, `play_nonce`, anti-replay/anti-cheat existing; `config/games.php` `brain-battle` max_score 50,000 + max_score_per_second 2,000.
- **Skills (reward chest setiap 5-streak, max availability/no unlimited stacking):**
  1. **Double Points** — kali 2 untuk correct selama 5 question; re-award refresh.
  2. **Streak Guard** — lindungi reset streak satu kali; heart tetap hilang.
  3. **Heart Guard** — blok satu heart loss wrong/timeout; streak tetap reset kecuali Streak Guard.
  4. **Revive** — pada fatal heart loss restore 1 heart; pilih hingga 3 previously answered question; replay correct +500; wrong/timeout akhiri run; Revive dikonsumsi; revive replay tidak dilindungi guard.
  5. **Time Freeze** — next question freeze timer 3s; re-award refresh; actual freeze countdown + pause-aware.
  6. **Lucky Bonus** — instant +250, tidak di-multiplier.
  7. **Second Chance** — next question satu wrong pick boleh diubah; timer tetap; no extension; expire setelah resolve/wrong/fatal.
- **Audio/UI:** bright pixel arena; pixel icons; theme cards; score/hearts/streak/skill chips; correct/incorrect/timeout/life-loss/streak/milestone/chest/skill/revive/game-over effects; Web Audio gesture unlock; shared mute persisted `pg_audio_muted` (+ `pg_brain_battle_muted`); responsive 320/390/820/1440; touch target minimal; keyboard `1`–`4`, `A`–`D`, arrows/Home/End, Enter/Space, Escape/pause + shared controls; mouse/tap.

---

## 2. Hasil Audit Infrastruktur Saat Ini (Pra-Phase 4)

Pemeriksaan terhadap codebase setelah selesainya Phase 3.1–3.7 menghasilkan temuan berikut:

1. **Struktur `games/` & Proteksi `.htaccess` (Sudah Aktif)**
   - Enam direktori game sudah tersedia di `games/<slug>/`; `games/snake-reloaded/`, `games/dungeon-escape/`, `games/pixel-jumper/`, `games/gem-match/`, `games/space-defender/`, dan `games/brain-battle/` kini berisi entry `index.php`.
   - Root `.htaccess` meneruskan URL non-file `/games/{slug}` dan `/games/{slug}/play` ke front controller `index.php`, serta memblokir akses langsung ke file fisik di dalam `games/` dengan status `403`.
   - `games/.htaccess` mematikan `Options -Indexes`, mengaktifkan `DirectorySlash Off` (mencegah redirect 301 otomatis pada `/games/{slug}`), dan menolak akses HTTP langsung (`403`) ke seluruh ekstensi file (`.php`, `.js`, `.css`, `.json`, gambar, audio).
   - **Konsekuensi arsitektural:** Browser **tidak boleh** memuat file JS/CSS/gambar/audio langsung dari URL `/games/<slug>/...`. Seluruh aset statis game yang harus diunduh browser wajib ditempatkan di `public/assets/games/<slug>/`, sedangkan kode entry PHP server-side berada di `games/<slug>/index.php`.

2. **Router & Controller Play (Sudah Diimplementasikan — Phase 4.1)**
   - Tautan **Play Now** di Homepage, Game Card, Game Detail, dan Game Leaderboard mengarah ke `/games/{slug}/play`.
   - `GET /games/{slug}/play` ditangani `GameController::play()` melalui `routes/web.php`. Slug tidak valid atau game tidak aktif → `404`; game aktif tanpa modul playable → fallback *Unavailable* di Play Shell.
   - Modul game dimuat server-side melalui `resolve_game_entry()` dan dirender di dalam shared layout.

3. **Player Identity (Sudah Aktif & Terverifikasi)**
   - `App\Helpers\PlayerIdentity` memvalidasi cookie `HttpOnly` `pg_guest_token` (`SameSite=Lax`, `Secure` saat HTTPS) menggunakan hash SHA-256 terhadap `players.guest_token_hash`.
   - `views/layouts/main.php` menyuntikkan `<meta name="csrf-token">`, `data-base-url`, `data-current-player-id`, dan `data-current-player-nickname` pada `<body>`.
   - `public/assets/js/components/player-identity.js` menangani pembuatan & perubahan nickname melalui `POST /player/identity` dengan proteksi CSRF.
   - **Onboarding play:** `game-bridge.js` memicu `pg:open-nickname-modal` sebelum run pertama jika cookie guest belum ada, lalu menunggu modal tertutup sebelum memulai gameplay.

4. **Play Nonce & Score Submission API (Sudah Diimplementasikan — Phase 4.1)**
   - `POST /api/play-sessions` menerbitkan `play_nonce` sekali pakai (32 hex, TTL 2 jam, maks 10 nonce per PHP session) dan menyimpan `started_at`.
   - `POST /api/scores` memvalidasi cookie guest, CSRF, rate limit, `play_nonce`, durasi server-side, dan kewajaran skor sebelum menulis ke tabel `scores`.

5. **Vendor Library Frontend**
   - `public/assets/vendor/gsap/gsap.min.js` dan `ScrollTrigger.min.js` (`3.12.5`) sudah tersedia lokal.
   - `public/assets/vendor/phaser/phaser.min.js` (`3.80.1`) sudah tersedia lokal dan dimuat kondisional (`defer`) hanya ketika game mengaktifkan `use_phaser`. Library ini diverifikasi dari npm tarball resmi (SHA-1 `d387d7e04042218f74b9d22e261f437e54464440`) dan tidak bergantung pada CDN.
   - `public/assets/audio/` masih kosong (hanya `.gitkeep`); audio game disintesis via Web Audio di modul game.

---

## 3. Arsitektur Game Runtime

### 3.1 Alur Request Halaman Bermain (`GET /games/{slug}/play`)

```text
Browser
  │  GET /games/{slug}/play
  ▼
index.php (start_app_session + Router)
  │
  ▼
GameController::play($params)
  ├─ 1. Validasi format slug & cari game aktif (`is_active = 1`)
  ├─ 2. Validasi keamanan `game_path` (di dalam `games/`, tanpa `..`, file ada)
  ├─ 3. Resolve `PlayerIdentity::current()` & personal best dari `scores` (jika ada)
  ├─ 4. Render `views/games/play.php` di dalam `views/layouts/main.php`
  │       └─ Meng-include `games/{slug}/index.php` secara server-side (ob_start/require)
  ▼
Shared Layout + Game Play Shell + Game Module Assets (`public/assets/games/{slug}/`)
```

### 3.2 Pemisahan Tanggung Jawab

| Komponen | Lokasi | Tugas |
|---|---|---|
| **Platform Shell & HUD** | `views/games/play.php`, `public/assets/css/pages/game-play.css` | Header game, HUD skor & best score, kontrol Pause/Restart/Mute, panel instruksi/kontrol, dan Game-Over Modal |
| **Game Bridge (JS)** | `public/assets/js/core/game-bridge.js` | Menjembatani modul game dengan UI shell, mengelola lifecycle, memanggil `POST /api/play-sessions` & `POST /api/scores`, menangani fallback nickname modal |
| **Server-Side Game Entry** | `games/<slug>/index.php` | Konfigurasi & markup stage game yang hanya dieksekusi oleh `GameController::play()` (diblokir akses HTTP langsung) |
| **Public Game Runtime** | `public/assets/games/<slug>/` | File JS ES6+, CSS khusus game, sprite, dan audio yang dimuat browser melalui `asset('games/<slug>/...')` |
| **Play Session & Score API** | `app/Controllers/Api/ScoreApiController.php` | Mengelola `POST /api/play-sessions` dan `POST /api/scores` |

### 3.3 Aturan Wajib Shared Layout

- Game **tidak boleh** memiliki HTML shell `<!DOCTYPE html>` sendiri.
- Seluruh game dirender di dalam `#game-stage` pada `views/games/play.php` yang dibungkus `views/layouts/main.php`.
- `GameController::play()` wajib memverifikasi `game_path` dengan `realpath()` agar selalu berada di bawah direktori `app_config('paths.games')` dan berakhiran `.php`.

---

## 4. Standar Struktur Setiap Game

### 4.1 Direktori Server-Side (Terproteksi `.htaccess`)

```text
games/<slug>/
└── index.php          # Mengembalikan config array atau merender mount container spesifik game
```

Kontrak `games/<slug>/index.php`:
- Tidak boleh mengakses `$_POST`/`$_GET` secara langsung untuk mutasi database.
- Tidak boleh menerima parameter `player_id` atau melakukan query skor sendiri.
- Berfungsi mendefinisikan metadata runtime game (`engine`, `module_script`, `module_style`, `aspect_ratio`, `use_gsap`, `use_phaser`, serta opsional `stage_markup`) untuk di-render di `#game-stage`.

### 4.2 Direktori Aset Publik Game

```text
public/assets/games/<slug>/
├── game.js            # Entry point ES6 module (`mountGame(host, bridge, context)`)
├── game.css           # Opsional, khusus DOM/Canvas game (scoped dengan prefix `.pg-<slug>-*`)
├── scenes/            # Opsional (untuk game Phaser multi-scene)
├── entities/          # Opsional (player, enemy, item, obstacle)
└── assets/            # Opsional (sprite sheets .webp/.png, audio .ogg/.mp3 khusus game)
```

### 4.3 Kontrak Modul JavaScript Game

Setiap `public/assets/games/<slug>/game.js` wajib mengekspor interface standar agar `game-bridge.js` dapat berinteraksi seragam dengan Phaser, Canvas, maupun DOM game:

```javascript
/**
 * @param {HTMLElement} host - Elemen container di dalam #game-stage
 * @param {object} bridge - Instance PlaygroundGameBridge
 * @param {object} context - { slug, title, bestScore, muted, reducedMotion }
 * @returns {{ start: Function, pause?: Function, resume?: Function, restart?: Function, setMuted?: Function, destroy?: Function }}
 */
export function mountGame(host, bridge, context) {
    // ...
}
```

Aturan kontrak:
- Modul game **tidak boleh** memanggil `fetch('/api/scores')` secara langsung; semua pengiriman skor harus melalui `bridge.emit('gameOver', { score, durationSeconds, meta })`.
- Modul game **tidak boleh** menyentuh cookie atau membaca `localStorage` untuk identitas pemain.
- `destroy()` wajib membersihkan `requestAnimationFrame`, `setInterval`, event listener global (`window`/`document`), dan instance `Phaser.Game.destroy(true)` agar tidak terjadi memory leak.

---

## 5. Game Lifecycle & Kontrak Event

Setiap game harus mengikuti mesin status (state machine) berikut:

```text
  [loading] ──(assets siap)──▶ [ready] ──(user klik Start + play_nonce siap)──▶ [playing]
                                  ▲                                               │   ▲
                                  │                                   (pause)     ▼   │ (resume)
                             (restart:                                         [paused]
                           play_nonce baru)                                       │
                                  │                                      (kalah/selesai)
                                  └─────────── [scoreSubmission] ◀── [gameOver] ◀─┘
```

### 5.1 Definisi State

1. **`loading`**: Memuat modul game, vendor (Phaser jika perlu), sprite/audio, dan menampilkan skeleton/progress indicator tanpa layout shift.
2. **`ready`**: Aset siap, overlay *Start Screen* ditampilkan beserta ringkasan kontrol desktop/mobile. Timer permainan **belum berjalan**.
3. **`playing`**: Pemain menekan *Start / Play*; `bridge` memastikan identitas guest & `play_nonce` dari server aktif, lalu gameplay dan timer berjalan.
4. **`paused`**: Gameplay dan timer durasi berhenti total; overlay *Paused* tampil dengan opsi *Resume* dan *Restart*.
   - **Auto-pause wajib**: Saat `document.visibilityState === 'hidden'` atau `window` kehilangan fokus (`blur`) pada game aksi/arcade (*Dungeon Escape*, *Pixel Jumper*, *Snake Reloaded*, *Space Defender*), game harus otomatis masuk state `paused` (kecuali bila sudah `gameOver`).
5. **`gameOver`**: Gameplay berhenti, skor final terkunci (`immutable`), durasi gameplay dibekukan, dan ringkasan run ditampilkan pada Game-Over Modal.
6. **`scoreSubmission`**: `bridge` mengirim skor + `play_nonce` ke `POST /api/scores` dengan indikator *Saving score...*, lalu menampilkan hasil (*Saved*, *New Personal Best!*, atau pesan error aman beserta opsi retry bila kegagalan bersifat jaringan/5xx/429).
7. **`moduleFailed`**: State kegagalan terminal apabila modul game gagal dimuat atau tidak mengembalikan instance playable (`mountGame()` / `start()`), menonaktifkan Start/Restart/Play Again dan menampilkan pesan error aman.

### 5.2 Event Konseptual Wajib (`PlaygroundGameBridge`)

| Event | Pengirim | Payload Minimal | Efek pada Platform Shell |
|---|---|---|---|
| `gameReady` | Game module | `{ engine? }` | Menyembunyikan loader, beralih dari `loading` ke `ready` |
| `gameStarted` | Bridge / Game | `{}` | Mengunci HUD mode bermain, memulai timer UI |
| `scoreUpdated` | Game module | `{ score }` | Memperbarui tampilan *Current Score* di HUD secara halus |
| `gamePaused` | Game / Shell | `{}` | Membekukan timer sementara, menampilkan overlay Pause & tombol Resume |
| `gameResumed` | Game / Shell | `{}` | Menutup overlay Pause & melanjutkan timer gameplay |
| `gameplayEnded` | Game module | `{}` | Membekukan elapsed gameplay timer tepat saat gameplay berakhir sebelum animasi game-over selesai |
| `gameOver` | Game module | `{ score, durationSeconds?, meta? }` | Membuka Game-Over Modal dengan durasi final & memicu `POST /api/scores` |

---

## 6. Integrasi Player Identity

1. **Verifikasi Server-Side Sebagai Sumber Kebenaran**
   - Identitas pemain hanya dianggap valid jika cookie `HttpOnly` `pg_guest_token` terverifikasi terhadap `players.guest_token_hash` di server (`PlayerIdentity::current()`).
   - `localStorage` (`pg_player_id`, `pg_player_nickname`) hanya digunakan untuk sinkronisasi tampilan UI. Token mentah tidak pernah disimpan di `localStorage`.

2. **Alur Saat Pemain Belum Memiliki Identitas**
   - Pengunjung tanpa cookie tetap boleh membuka `/games/{slug}/play` dan melihat stage serta instruksi game (*state `ready`*).
   - Ketika pengunjung menekan **Start** (atau sebelum sesi bermain dimulai / sebelum skor dikirim):
     - Jika belum ada identitas guest pada DOM (`getActivePlayer() === null`), platform membuka modal `"Who are you, Player?"` (`components/nickname-modal.php`).
     - Jika cookie guest hilang atau tidak valid saat halaman sudah terbuka (server mengembalikan HTTP `401` pada `POST /api/play-sessions` atau `POST /api/scores`), `game-bridge.js` membersihkan stale identity state (`pg:clear-player-identity`) tanpa membuat identitas guest baru secara diam-diam, lalu membuka kembali nickname modal untuk pemulihan.
     - Setelah pemain mengirim nickname yang valid ke `POST /player/identity`, server menetapkan cookie `HttpOnly` `pg_guest_token`, merespons `{ ok: true, mode, message, player: { id, nickname, created_at } }`, lalu `bridge` melanjutkan pemanggilan `POST /api/play-sessions` dan memulai permainan (atau memungkinkan Play Again pada game-over).
   - Mode alternatif tanpa menyimpan skor (*Practice Mode*) tidak direkomendasikan sebagai default agar seluruh run di halaman play tercatat konsisten, namun jika diperlukan dapat dibedakan eksplisit.

3. **Sinkronisasi Nickname Global**
   - Mengubah nickname lewat navbar atau modal tetap mempertahankan `players.id` yang sama dan langsung memperbarui nama pemain di HUD permainan.

---

## 7. Integrasi Score Submission & Validasi Backend

### 7.1 Inisialisasi Sesi Bermain (`POST /api/play-sessions`)

Dipanggil setiap kali pemain memulai run baru (awal main maupun **Play Again / Restart**).

**Request:**
- Method: `POST /api/play-sessions`
- Cookie: `pg_guest_token` (`HttpOnly`) + `pg_session`
- Headers: `Content-Type: application/json`, `Accept: application/json`, `X-CSRF-Token: <csrf>`
- Body: `{ "game_slug": "snake-reloaded", "_token": "<csrf>" }`

**Backend Process:**
1. Verifikasi CSRF token (`verify_csrf_token`).
2. Verifikasi pemain dari cookie `HttpOnly` (`PlayerIdentity::current()`). Jika null → `401 Unauthorized`.
3. Validasi `game_slug` dan pastikan game aktif (`games.is_active = 1`). Jika tidak → `404 Not Found`.
4. Rate limit pembuatan sesi bermain (mis. maks 30 sesi/menit per player/IP) untuk mencegah spam.
5. Buat `play_nonce = bin2hex(random_bytes(16))`.
6. Simpan ke `$_SESSION['pg_play_sessions'][$play_nonce]`:
   ```php
   [
       'player_id' => (int) $player['id'],
       'game_id' => (int) $game['id'],
       'slug' => (string) $game['slug'],
       'started_at' => time(),
       'expires_at' => time() + 7200, // 2 jam
   ]
   ```
   *(Batasi ukuran antrean sesi aktif di PHP session, mis. maks 10 entri terbaru per user agar session tetap ringan.)*
7. Response `201 Created`:
   ```json
   {
     "ok": true,
     "play_nonce": "a1b2c3...",
     "started_at": 1796600000
   }
   ```

### 7.2 Pengiriman Skor (`POST /api/scores`)

Dipanggil oleh `PlaygroundGameBridge` tepat satu kali saat event `gameOver`.

**Request:**
- Method: `POST /api/scores`
- Cookie: `pg_guest_token` (`HttpOnly`) + `pg_session`
- Headers: `Content-Type: application/json`, `Accept: application/json`, `X-CSRF-Token: <csrf>`
- Body:
  ```json
  {
    "game_slug": "snake-reloaded",
    "score": 1240,
    "duration_seconds": 86,
    "play_nonce": "a1b2c3...",
    "_token": "<csrf>"
  }
  ```

**Urutan Validasi Backend (Wajib Ketat):**
1. **Format & CSRF**: Validasi JSON valid dan `verify_csrf_token()`. Gagal → `403`.
2. **Autentikasi Guest**: Resolve `PlayerIdentity::current()` dari cookie `HttpOnly`. Tolak `player_id` apa pun yang dikirim lewat JSON. Gagal → `401`.
3. **Rate Limiting**: Batasi pengiriman skor per `player_id` & IP (implementasi: cooldown 1 detik antar skor & maks 20 submit/10 menit). Terlampaui → `429`.
4. **Validasi & Konsumsi Idempoten `play_nonce`**:
   - Periksa format nonce (`^[a-f0-9]{32}$`).
   - Cek `ScoreModel::findScoreSubmission($nonce)` terlebih dahulu; jika sudah pernah committed (mis. retry karena respons jaringan hilang), kembalikan hasil tersimpan yang sama secara idempoten (`201`, atau `409`/`403` jika payload/player berbeda) lalu bersihkan session nonce.
   - Cari di `$_SESSION['pg_play_sessions'][$nonce]`. Tidak ada → `409 Conflict`.
   - Pertahankan state session sampai transaksi DB `ScoreModel::insertScoreOnce(...)` berhasil commit (atau ditolak permanen `403`/`409`), lalu `unset($_SESSION['pg_play_sessions'][$nonce])` agar retry jaringan tetap aman sekaligus mencegah replay.
   - Pastikan `expires_at >= time()`, `session['player_id'] === $player['id']`, `session['slug'] === $gameSlug`, dan `session['game_id'] === $gameId`.
5. **Validasi Game Aktif**: Pastikan game masih ada dan `is_active = 1`.
6. **Validasi Durasi Server-Side**:
   - Hitung `$elapsed = max(0, time() - $session['started_at'])`.
   - `duration_seconds` wajib integer `>= 1` dan `<= $elapsed + 5` (toleransi jitter 5 detik). Jika `duration_seconds` jauh lebih besar dari waktu riil sesi di server → tolak `422`.
7. **Validasi Kewajaran Skor (Basic MVP Anti-Cheat)**:
   - `score` wajib integer `>= 0` (tolak float, string non-numerik, negatif, atau melebihi batas atas per game).
   - Terapkan batas kewajaran per game (`max_score` & `max_score_per_second` untuk skor `> 0` pada game berbasis waktu/aksi).
   - *Catatan transparansi:* Karena gameplay berjalan di sisi klien (browser), skor dari frontend tidak pernah dianggap data tepercaya mutlak. Validasi ini merupakan lapisan anti-cheat MVP dasar untuk mencegah manipulasi payload mentah yang jelas tidak masuk akal.
8. **Penyimpanan Database**:
   - Insert ke tabel `scores` (`player_id`, `game_id`, `score`, `duration_seconds`, `created_at = gmdate('Y-m-d H:i:s')`) menggunakan PDO prepared statement.
   - Panggil `PlayerModel::touchLastSeen($playerId)`.
   - Hitung apakah skor baru mengalahkan `best_score` sebelumnya untuk game ini.
9. **Response `201 Created`**:
   ```json
   {
     "ok": true,
     "score_id": 42,
     "score": 1240,
     "duration_seconds": 86,
     "is_new_best": true,
     "personal_best": 1240
   }
   ```

### 7.3 Matriks Batas Kewajaran MVP Awal (Disetel di Backend Config)

| Game Slug | Min Durasi | Max Skor per Run | Max Laju Skor/Detik (ketika durasi >= 1) |
|---|---|---|---|
| `snake-reloaded` | 1s | 100,000 | 150 |
| `brain-battle` | 1s | 50,000 | 2,000 |
| `pixel-jumper` | 1s | 250,000 | 300 |
| `space-defender` | 1s | 500,000 | 600 |
| `gem-match` | 1s | 250,000 | 1,000 |
| `dungeon-escape` | 1s | 200,000 | 400 |

*(Angka batas atas wajib disinkronkan dan dikalibrasi ulang saat masing-masing game selesai di-balancing pada implementasinya.)*

---

## 8. Standar Asset, Audio, Animasi, dan Responsive Design

### 8.1 Asset & Vendor

- **Tanpa CDN produksi**: Seluruh library (`gsap 3.12.5`, `phaser 3.80.1`) disimpan di `public/assets/vendor/` dan dimuat secara lokal.
- **Gambar**: Format `.webp` atau `.png` (sprite sheet), tanpa menyimpan asset biner ke database sebagai BLOB.
- **Ukuran**: Optimalkan ukuran sprite/tile agar total payload aset per game tetap ringan (< 1.5 MB) untuk kompatibilitas koneksi mobile dan batas upload InfinityFree.

### 8.2 Audio

- Sediakan tombol **Sound On / Mute** di header Play Shell; preferensi mute disimpan di `localStorage` (`pg_audio_muted`).
- Gunakan Web Audio API (sintesis efek suara retro ringan) atau berkas `.ogg`/`.mp3` kecil di `public/assets/audio/` atau `public/assets/games/<slug>/assets/`.
- Jangan memutar audio sebelum interaksi pengguna pertama (*user gesture*) untuk mematuhi kebijakan autoplay browser modern.

### 8.3 Animasi & Visual Polish

- **Di dalam gameplay**:
  - Game Phaser menggunakan tween, particle emitter, camera shake terukur, dan animasi sprite Phaser.
  - Game Canvas menggunakan `requestAnimationFrame` delta-time smoothing dan efek visual ringan (hit flash, pop text, trail).
  - Game DOM menggunakan CSS `transform` dan `opacity` (hindari animasi `width`/`height`/`top`/`left`).
- **Di UI Platform (HUD & Game-Over Modal)**: Gunakan CSS transitions (150–250ms) dan GSAP (`3.12.5`) bila sesuai.
- Wajib menghormati `prefers-reduced-motion: reduce` (matikan camera shake berlebih, partikel dekoratif berat, dan transisi panjang).

### 8.4 Responsive Design & Kontrol

- **Desktop**: Keyboard (`Arrow` / `WASD`, `Space`, `P`/`Esc` untuk pause, `1–4` untuk *Brain Battle*) + mouse bila relevan (*Gem Match*, *Brain Battle*). *Dungeon Escape* menambahkan `J` sebagai alternatif serangan.
- **Pencegahan Scroll Tidak Disengaja**: Selama state `playing`, cegah `event.preventDefault()` pada tombol navigasi game (`ArrowUp`, `ArrowDown`, `ArrowLeft`, `ArrowRight`, `Space`) ketika fokus berada di stage game, dan terapkan `touch-action: none` pada area canvas/kontrol sentuh. Untuk game Phaser, tangani tombol yang di-prevent ini dengan listener `window` kustom (lihat catatan integrasi Phaser di Bagian 1).
- **Mobile & Tablet**:
  - Sediakan kontrol sentuh on-screen yang responsif (D-pad / tombol Aksi / Swipe / Tap langsung) dengan ukuran target sentuh minimal `44×44px`.
  - Dungeon Escape dan Space Defender memakai virtual joystick multi-touch (tampil hanya pada perangkat sentuh, drag untuk bergerak, lepas untuk berhenti, diagonal dinormalisasi, reset saat blur/visibility/pause/resize, `touch-action: none`). Gem Match memakai tap/drag/swipe pada board; Brain Battle memakai tap pilihan jawaban.
  - Stage game memakai ukuran responsif berbasis container (`aspect-ratio` + CSS/Phaser `Scale.FIT`), menjaga jarak aman agar seluruh stage dan kontrol mobile muat tanpa horizontal overflow (`scrollWidth <= innerWidth`).

---

## 9. Standar Performa & Keamanan

### 9.1 Performa & Kompatibilitas Hosting (InfinityFree)

- Tidak bergantung pada Node.js runtime, WebSocket server, cron job, maupun background daemon.
- Tidak mengirim posisi karakter atau state frame-by-frame ke server/database; seluruh simulasi gameplay berjalan 100% di browser.
- Hanya 2 request API per run (`POST /api/play-sessions` saat mulai dan `POST /api/scores` saat game over).
- Game loop wajib menggunakan delta-time (`dt` di-clamp maks e.g. `0.05s`) agar kecepatan permainan konsisten di layar 60Hz, 120Hz, maupun tab yang baru dibuka kembali.
- **Pengecualian Bomb Party:** modul multiplayer memakai polling state (2s aktif / 4s menunggu / 4s lobby dengan backoff 8s/15s / 12s spectator), berhenti saat hidden/finished, dan tidak memakai `play_nonce`/`POST /api/scores`. Jadwal turn ditetapkan server saat turn dibuat (countdown turn 1 5s, handoff 0 untuk turn 2+, fuse 15–28s, grace 500ms, 3 nyawa default); polling tidak boleh memulai atau memperpanjang bom. Lihat `docs/BOMB_PARTY_ARCHITECTURE.md`; jangan menambahkan polling serupa ke game single-player.

### 9.2 Keamanan

- Seluruh route akses game melewati `GameController::play()` (blokir akses langsung ke `games/` via `.htaccess`).
- Validasi ketat `game_path` agar tidak ada path traversal (`..`).
- Escaping seluruh output PHP menggunakan `e()`.
- Prepared statements PDO (`PDO::ATTR_EMULATE_PREPARES => false`) untuk seluruh query `scores` dan `games`.
- CSRF protection + `HttpOnly` guest cookie verification + single-use `play_nonce` + server-side elapsed duration check + rate limiting pada setiap submit skor.

---

## 10. Testing Checklist (Wajib Per Game Sebelum Lanjut ke Game Berikutnya)

Setiap implementasi game di Phase 4 wajib lulus seluruh poin berikut:

### A. PHP, Routing, & Infrastruktur
- [ ] `php -l` bebas error pada seluruh file PHP baru/diubah.
- [ ] `GET /games/{slug}/play` mengembalikan HTTP `200` untuk game aktif, dan `404` untuk slug tidak valid / game nonaktif (`is_active = 0`).
- [ ] Akses langsung ke file di dalam `games/{slug}/` tetap diblokir HTTP `403`.
- [ ] Tidak ada error pada PHP error log.

### B. Gameplay & Kontrol
- [ ] State lifecycle berjalan penuh: `loading` → `ready` → `playing` ↔ `paused` → `gameOver` → `scoreSubmission`.
- [ ] Kontrol desktop (keyboard/mouse) responsif; tombol Arrow/Space tidak menggulir halaman saat bermain.
- [ ] Kontrol mobile (touch/on-screen buttons/swipe) nyaman dan responsif pada viewport `390×844`.
- [ ] Auto-pause aktif saat tab/window kehilangan fokus pada game real-time.
- [ ] Mute/Unmute audio berfungsi dan tidak error di console saat audio context belum unlock.
- [ ] Restart / Play Again mereset skor, timer, entitas game bersih, dan menerbitkan `play_nonce` baru.

### C. Identitas & Score Submission
- [ ] Bermain tanpa identitas guest memicu alur nickname (`POST /player/identity`) dan mempertahankan `player_id` saat rename.
- [ ] `POST /api/scores` menyimpan skor nyata ke tabel `scores` beserta `duration_seconds` akurat.
- [ ] Replay `play_nonce` yang sama ditolak (`409`/`422`).
- [ ] Submit tanpa cookie `pg_guest_token` ditolak (`401`), tanpa CSRF ditolak (`403`), skor negatif/tampered ditolak (`422`), spam ditolak (`429`).
- [ ] Skor tersimpan langsung tampil konsisten di `/profile`, `/history`, `/games/{slug}`, `/leaderboard`, dan `/leaderboard/{slug}`.

### D. Browser, UI, & Regresi
- [ ] Headless Chrome / DevTools pada Desktop (`1440px`), Tablet (`820px`), dan Mobile (`390px`):
  - `0` console error, `0` console warning kritis, `0` failed network request.
  - `0` horizontal overflow (`scrollWidth <= innerWidth`).
- [ ] `prefers-reduced-motion` terdukung tanpa merusak gameplay.
- [ ] Regresi halaman Phase 3 (`/`, `/games`, `/games/{slug}`, `/categories`, `/leaderboard`, `/profile`, `/history`, `/admin`) tetap normal.
- [ ] Database dibersihkan kembali dari data uji QA setelah pengujian selesai.

### E. Bomb Party (Phase 4.9a-4.9d + Phase 9E-2 + R1/R2 - Implemented, Public, Bilingual)
- [ ] Create/join room 6 digit; 2–8 pemain; room penuh menjadi spectator eksternal; pemain tereliminasi tidak memakai slot spectator.
- [ ] Host start; turn pertama memakai `ready_at = created_at + countdown_ms` (countdown 5 detik, submit sebelum `ready_at` ditolak `TURN_NOT_STARTED`); turn 2+ memakai `handoff_ms = 0` sehingga `ready_at = created_at`; tidak ada aktivasi turn oleh poll.
- [ ] Pemain pertama dipilih acak oleh server tiap match/rematch dan tersimpan di turn 1.
- [ ] Setiap pemain mulai dengan 3 nyawa; timeout mengurangi 1 nyawa tanpa eliminasi; eliminasi hanya saat nyawa 0; rematch mereset nyawa ke 3.
- [ ] Kata valid/invalid, prompt containment, kamus sesuai bahasa room, duplikat, dan idempotency.
- [ ] Timeout mengurangi nyawa tepat sekali (tanpa pengurangan ganda); `eliminated_at = bomb_deadline_at` saat nyawa 0; turn berikutnya dimulai pada `now`, bukan retroaktif; winner benar.
- [ ] Pemain yang berhenti poll/menutup tab kehilangan 1 nyawa saat peserta lain poll setelah `hard_deadline_at` dan tereliminasi saat nyawanya habis.
- [ ] Dua submit bersamaan hanya menghasilkan satu kata; leave saat giliran tidak membuat match macet.
- [ ] Match melewati `expires_at` menjadi `abandoned` tanpa winner/stat dan tidak menyisakan turn `active`.
- [ ] Rate limit, CSRF, guest identity, dan host-only actions.
- [ ] Polling berhenti saat hidden/finished; budget hits sesuai (4 pemain 6 menit ≈ 620 hits; lobby idle 30 menit ≈ 650).
- [ ] Kamus bilingual: acceptance list kata turunan Indonesian lulus; `NOTICE.md`/`CHANGES.md`/`COPYING` Hunspell dan `COPYING` ESDB ada; chunk seed ≤ 2 MB; seed Indonesian 134,025 kata / 18,252 prompt (2,239 aktif) dan English 67,951 kata / 200 prompt (200 aktif); prompt aktif memenuhi `word_count >= 30` dan minimal 8 kata umum per bahasa (evaluator read-only `tools/evaluate-bomb-party-prompts.php --strict --sample=6`); validasi kata mengikuti `language` room.
- [ ] Regresi `docs/BOMB_PARTY_ARCHITECTURE.md` Bagian 13 lulus.
