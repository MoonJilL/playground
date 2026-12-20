# PLAYGROUND
## Bomb Party Multiplayer - Architecture and Design Validation

**Status:** Design validation complete and **implemented** through Phase 4.9a-4.9d, Phase 9E-2, R1/R2, dan sinkronisasi R3.1 (fresh-install R3.2 belum dijalankan). Bomb Party kini **PUBLIC** dan bilingual: `bomb_party.enabled = true`, `controlled_test.enabled = false`, tanpa allowlist; row `bomb-party` `is_active = 1`, `is_featured = 1`, `sort_order = 7`. Kamus Indonesian 134,025 kata / 18,252 prompt / 2,239 aktif; English 67,951 kata / 200 prompt / 200 aktif.
**Phase:** 4.9 — Bomb Party Multiplayer (implemented; PUBLIC; bilingual)
**Target hosting:** InfinityFree (Apache + PHP Native + MySQL/MariaDB)
**Last updated:** 2026-12-20
**Validation result:** Timer is server-scheduled and polling-independent; dictionary is conditionally approved with mandatory license artifacts; hosting budget has been recalculated. This document remains the authoritative architecture spec; implementation status is tracked in the `PHASE_*_REPORT.md` reports.

---

## 1. Scope and Non-Goals

### 1.1 In scope

Bomb Party adalah game multiplayer turn-based publik untuk 2–8 pemain dalam room berkode 6 digit:

- Akses publik tanpa allowlist; room dibuat oleh host dan dibagikan lewat kode 6 digit atau daftar room waiting publik.
- Pemain bergabung dengan nickname guest yang sudah ada; tidak ada registrasi baru. Guard cookie guest `HttpOnly`, CSRF, otorisasi host/turn, dan rate limiting tetap aktif.
- Setiap room memilih bahasa permainan: Indonesian (`id`) atau English (`en`). Setiap turn menampilkan kombinasi huruf (prompt); pemain yang mendapat giliran harus mengirim satu kata dalam bahasa room yang mengandung prompt tersebut.
- Kamus dan prompt disimpan per bahasa dengan PK komposit: `bp_dictionary (word, language)` dan `bp_prompts (prompt, language)`.
- Pemain pertama dipilih acak oleh server saat match/rematch dimulai (bukan urutan join, host, atau ID) dan disimpan pada turn 1; urutan giliran setelahnya mengikuti kursi pemain hidup.
- Turn pertama diawali countdown/Get Ready 5 detik dan input baru aktif setelah `ready_at`; turn kedua dan seterusnya langsung masuk fase menjawab tanpa countdown (`handoff_ms = 0`).
- Setiap pemain mulai dengan 3 nyawa. Bomb memiliki timer yang dikendalikan server; timeout mengurangi 1 nyawa dan pemain baru tereliminasi saat nyawa mencapai 0. Fuse berikutnya untuk pemain yang sama memendek mengikuti streak jawaban benar berturut-turut.
- Client memutar efek suara Web Audio (tanpa file eksternal): tik peringatan pada 5 detik terakhir fuse (lebih tajam pada 2 detik terakhir) dan ledakan saat waktu habis. Audio di-unlock pada gesture pertama (pointer/key/touch) agar timer tetap bisa berbunyi di desktop dan mobile; `prefers-reduced-motion` hanya mengurangi animasi visual, tidak mematikan suara.
- Pemain tereliminasi tetap dapat melihat pertandingan sebagai spectator.
- Pemain terakhir yang masih hidup menjadi pemenang; rematch mereset nyawa ke 3 dan mengundi ulang pemain pertama.
- Seluruh state pertandingan disimpan di MySQL dan diakses melalui request/response PHP biasa.
- Frontend menggunakan Vanilla JavaScript + DOM/CSS; tidak memerlukan Phaser atau build step Node.js.

### 1.2 Non-goals

- **Stickman Duel: CANCELLED.** Tidak termasuk roadmap dan tidak akan diimplementasikan. Tidak ada versi real-time, versi turn-based, server multiplayer khusus, implementasi game, atau migrasi untuk Stickman Duel.
- Tidak ada WebSocket, Server-Sent Events, long polling, Node.js runtime, cron, SSH, daemon, atau proses background persisten.
- Tidak ada layanan real-time eksternal (Pusher, Firebase, Ably, layanan signaling WebRTC, dan sejenisnya).
- Tidak ada public matchmaking/ranked mode, tournament, chat/voice, spectator chat, atau mobile app pada phase ini. Daftar room waiting publik bersifat informatif dan tetap memerlukan aksi join eksplisit.
- Tidak ada perubahan pada sistem skor single-player, `play_nonce`, `scores`, atau `score_submissions` pada Phase 4.9a. Integrasi leaderboard Bomb Party dibahas sebagai keputusan terbuka di Bagian 14.
- Dokumen ini adalah hasil investigasi arsitektur dan menjadi dasar persetujuan sebelum coding. Implementasi Phase 4.9a–4.9d dan remediasi gameplay/UX Phase 9E-2 telah mengikuti spec ini; status implementasi dilacak di laporan fase, bukan di dokumen desain ini.

### 1.3 Required user flow

1. Pemain membuka halaman Bomb Party, memilih bahasa room, lalu memilih **Create Room**, memasukkan **6-digit room code**, atau menekan **Join Room** pada daftar room waiting publik.
2. Backend membuat atau menemukan room, lalu mengembalikan state room.
3. Host menekan **Start** setelah minimal 2 pemain bergabung.
4. Server memilih pemain pertama secara acak, memilih prompt sesuai bahasa room, dan membuat turn 1 dengan countdown 5 detik.
5. Pemain yang mendapat giliran melihat countdown (turn 1) atau langsung melihat bom menyala (turn 2+), lalu mengirim kata.
6. Kata divalidasi di server: format, terkandung prompt, ada di kamus bahasa room, dan belum dipakai di match tersebut.
7. Kata valid diterima; giliran berpindah ke pemain hidup berikutnya dan turn baru langsung masuk fase menjawab dengan jadwal bom baru.
8. Jika timer habis, pemain kehilangan 1 nyawa dan giliran berpindah; pemain baru tereliminasi saat nyawanya 0 dan tetap di room sebagai penonton.
9. Pemain terakhir yang masih hidup menang; hasil dan statistik disimpan.
10. Host dapat memulai rematch (nyawa direset ke 3, pemain pertama diundi ulang) atau semua pemain kembali ke lobby.

---

## 2. Hosting Constraints and Feasibility

### 2.1 InfinityFree limits that affect the design

Berdasarkan dokumentasi resmi InfinityFree:

- **50.000 hits per hari.** Hit adalah setiap request ke file di website, termasuk HTML, PHP, CSS, JavaScript, gambar, dan AJAX. Jika limit tercapai, akun offline selama 24 jam.
- **Entry process limit.** Setiap request membuat satu entry process. Request yang terus-menerus di background (polling/chat) dapat menyebabkan entry process failure dan suspension.
- **Batas ukuran file.** HTML/PHP/JS maksimum 1 MB; `.htaccess` maksimum 10 kB; file lain maksimum 10 MB. File yang melebihi batas dihapus otomatis. Upload melalui PHP maksimum 20 MB.
- **Ukuran database tidak dibatasi secara keras**, tetapi beban query dimonitor dan dapat memicu suspension "MySQL overload". `max_connections` per akun dilaporkan sekitar 10 dan `max_allowed_packet` kecil (sekitar 3 MB), jadi batch INSERT harus kecil dan transaksi harus singkat.
- Tidak ada WebSocket, cron, SSH, Node.js/Python/Ruby/Java/Go runtime, atau proses background persisten.
- Target hosting menyediakan PHP 8.x, MySQL/MariaDB, dan `.htaccess`; dukungan InnoDB dan transaksi harus diverifikasi ulang saat deployment (skema existing memang memakai InnoDB).

Referensi:
- <https://forum.infinityfree.com/t/what-does-the-hits-limit-mean/49330>
- <https://forum.infinityfree.com/t/what-is-an-entry-process-and-what-does-the-limit-mean/49329>
- <https://forum.infinityfree.com/t/file-size-and-upload-limits/49308>
- <https://forum.infinityfree.com/t/what-does-mysql-overloading-mean/49333>

### 2.2 Architectural consequences

1. **MySQL adalah satu-satunya shared state.** Tidak ada state di memori proses atau file lokal yang bisa diandalkan antar-request.
2. **Semua aksi harus request/response.** Tidak ada push dari server ke client.
3. **Polling harus rendah frekuensi, adaptif, dan berhenti saat tidak dibutuhkan.** Tidak boleh ada polling terus-menerus ketika tab hidden, match selesai, atau koneksi error.
4. **Timer tidak boleh bergantung pada client.** Seluruh jadwal turn ditulis ke database saat turn dibuat; tidak ada request yang boleh memulai atau memperpanjang deadline.
5. **Cleanup tidak boleh bergantung pada cron.** Room kedaluwarsa dibersihkan secara lazy pada request tertentu.
6. **Concurrency harus dijaga dengan transaksi dan row lock.** Dua pemain bisa submit kata pada saat yang hampir sama; hanya satu yang boleh menang.
7. **Fitur harus punya batas operasional.** Jumlah room aktif, durasi match, dan frekuensi polling dibatasi agar tidak menghabiskan kuota hosting.

### 2.3 Feasibility verdict

Bomb Party **layak secara teknis** untuk skala kecil (portfolio / komunitas kecil) dengan desain polling yang disiplin. Bomb Party **tidak layak** untuk trafik multiplayer besar di InfinityFree free tier karena 50.000 hits/hari dapat habis oleh polling beberapa room.

Rekomendasi awal:

- Feature flag `bomb_party.enabled` kini `true` dengan kebijakan **PUBLIC** tanpa allowlist; `controlled_test.enabled` tetap `false`.
- Maksimum **2 room aktif** secara bersamaan pada peluncuran; ceiling operasional 5 room hanya setelah pengukuran hosting. Dua room 4 pemain yang dipakai terus-menerus sudah dapat menghasilkan ~12.000 hits/jam, jadi cap ini adalah pengaman kuota, bukan target kapasitas.
- Maksimum **8 pemain** dan **8 spectator eksternal** per room. Pemain yang tereliminasi tetap anggota room (bukan spectator eksternal) dan tidak memakai slot ini.
- Polling: pemain aktif 2 detik, pemain menunggu 4 detik, lobby 4 detik, spectator 12 detik. Lobby melakukan backoff ke 8 detik setelah 60 detik tanpa perubahan dan 15 detik setelah 3 menit.
- Countdown 5 detik hanya untuk turn pertama; `handoff_ms = 0` sehingga turn 2+ langsung fase menjawab (`ready_at = created_at`). Fuse dasar 15-28 detik dan network grace 500 ms; semuanya bagian dari jadwal server, bukan aktivasi berbasis poll. Untuk pemain dengan streak jawaban benar berturut-turut, fuse dikurangi `streak * 1500 ms` dengan batas bawah 6000 ms.
- Maksimum durasi match 60 menit (`match.max_match_seconds = 3600`); bila cap tercapai, pemain yang masih hidup diperingkat berdasarkan nyawa tersisa lalu kata valid, dan match selesai dengan winner. Room `waiting` kedaluwarsa setelah 30 menit.
- Monitor hits, entry process failure, dan MySQL overload setelah deploy; naikkan batas hanya jika hosting terbukti aman.

---

## 3. Architecture Overview

### 3.1 High-level diagram

```text
Browser A ─┐
Browser B ─┼── HTTP request/response ──▶ Apache + PHP front controller
Browser C ─┘                                  │
                                              ├── BombPartyController (page)
                                              ├── BombPartyApiController (JSON)
                                              ├── BombPartyRoomModel
                                              ├── BombPartyMatchModel
                                              └── BombPartyDictionary
                                                      │
                                                      ▼
                                              MySQL (InnoDB)
                                      bp_rooms, bp_room_players,
                                      bp_matches, bp_match_players,
                                      bp_turns, bp_words,
                                      bp_dictionary, bp_prompts,
                                      bp_player_stats
```

Tidak ada koneksi persisten. Setiap request membuka koneksi PDO, membaca/menulis state, dan selesai.

### 3.2 Component responsibilities

| Component | Location (proposed) | Responsibility |
|---|---|---|
| Page controller | `app/Controllers/BombPartyController.php` | Render halaman lobby/arena di shared layout; validasi akses game aktif. |
| API controller | `app/Controllers/Api/BombPartyApiController.php` | Parsing JSON, CSRF, guest identity, rate limit, HTTP status, response shape. |
| Room model | `app/Models/BombPartyRoomModel.php` | Create/join/leave/close room, membership, room code, cleanup, state read. |
| Match model | `app/Models/BombPartyMatchModel.php` | Start match, turn scheduling, word submission transaction, timeout, elimination, finish, stats. |
| Dictionary helper | `app/Helpers/BombPartyDictionary.php` | Normalisasi kata, validasi format, lookup kamus, prompt selection. |
| Page view | `views/games/bomb-party.php` | Lobby, room, arena, result modal; semantic HTML + shared layout. |
| Client JS | `public/assets/games/bomb-party/` | API client, polling manager, DOM view, bomb animation, audio. |
| Migration | `database/migrations/` (9 file additive) | Tabel `bp_*` + kolom lobby/rematch/nyawa/bahasa + PK komposit; tidak mengubah tabel platform |
| Dictionary seed | `database/seeds/bomb-party/dictionary/*.sql` | Kamus Indonesian (`id`, 134,025 kata) dan English (`en`, 67,951 kata) yang sudah dinormalisasi |
| Prompt seed | `database/seeds/bomb-party/prompts/*.sql` | Prompt Indonesian (18,252; 2,239 aktif) dan English (200; 200 aktif) beserta `word_count` |
| Seed manifest | `database/seeds/bomb-party/manifest.json` | Inventaris 6 file paket seed, provenance/lisensi, jumlah kata/prompt/aktif per bahasa |

### 3.3 Why this architecture

| Alternative | Why not |
|---|---|
| WebSocket server | Tidak didukung InfinityFree; butuh proses persisten dan server terpisah. |
| Node.js + Socket.IO | Runtime Node.js tidak diizinkan dan tidak tersedia di hosting. |
| Cron-based turn resolution | Cron tidak tersedia; timer harus diselesaikan saat request masuk. |
| PHP session sebagai state room | Session bersifat per-user, tidak shared, dan tidak cocok untuk 2–8 pemain. |
| File JSON sebagai state room | Tidak ada locking/transaksi yang aman; bisa korup saat concurrent write. |
| External realtime service | Bertentangan dengan constraint tidak memakai layanan eksternal; menambah biaya dan dependency. |
| Long polling / SSE | Menahan entry process terlalu lama dan berisiko suspension. |
| WebRTC peer-to-peer | Signaling tetap butuh server; NAT/STUN eksternal; kompleks dan tidak dapat diandalkan. |
| MySQL polling | Dipilih: sederhana, transaksional, cocok dengan PHP native dan hosting. |

### 3.4 Page integration

Bomb Party tidak cocok memakai Play Shell single-player dan Game Bridge karena:

- HUD single-player menampilkan skor, best score, dan durasi run.
- Game Bridge mengirim `play_nonce` dan skor ke `POST /api/scores` saat game over.
- Bomb Party memiliki lobby, room code, daftar pemain, giliran, spectator, dan hasil multiplayer.

Rekomendasi: tetap memakai route `GET /games/bomb-party/play`, tetapi `GameController::play()` diperluas secara generik dengan key runtime `view`:

```php
// games/bomb-party/index.php (proposed)
return [
    'view' => 'games/bomb-party',
    'engine' => 'multiplayer',
    'module_script' => 'games/bomb-party/game.js',
    'module_style' => 'games/bomb-party/game.css',
    'aspect_ratio' => 'auto',
    'use_gsap' => true,
    'use_phaser' => false,
];
```

`GameController::play()` perlu penyesuaian generik berikut (bukan special-case slug):

- Render view dari `$gameRuntime['view'] ?? 'games/play'`.
- Jangan memuat `js/core/game-bridge.js` jika `$gameRuntime['engine'] === 'multiplayer'`; script Bomb Party sudah termasuk di `gameRuntime['module_script']`.
- Lewati query `personalBest` untuk engine `multiplayer` (HUD single-player tidak dipakai).
- Tetap di dalam `views/layouts/main.php` dengan navbar, identity modal, CSRF meta, dan design tokens yang sama.
- Route halaman sudah ada (`GET /games/{slug}/play`); API `/api/bomb-party/*` didaftarkan di `routes/web.php` sebelum not-found handler.
- Game row `bomb-party` dengan `game_path = 'games/bomb-party/index.php'` perlu di-seed agar katalog, detail page, dan `resolve_game_entry()` bekerja. `config/games.php` tidak perlu entri skor karena Bomb Party tidak memakai `POST /api/scores`.

---

## 4. Game Rules and State Machine

### 4.1 Room rules

- Room code: 6 digit numerik, `100000`–`999999`, unik di antara room yang tersimpan. Generate dengan `random_int()`, retry jika bentrok.
- Kapasitas: 2–8 pemain aktif. Pemain ke-9 dan seterusnya dapat menjadi spectator eksternal (maksimum 8) atau ditolak. Pemain yang tereliminasi tetap anggota room dengan `role = 'player'` dan `status = 'eliminated'`, sehingga tidak memakai slot spectator eksternal.
- Satu pemain hanya boleh berada di satu room aktif. Jika sudah di room lain, minta leave terlebih dahulu.
- Room publik: daftar room `waiting` dapat dilihat tamu dengan guest identity (polling daftar tiap 8 detik, refresh manual, dan refresh saat tab kembali aktif/focus/pageshow), tetapi tidak ada matchmaking otomatis/ranked; pemain tetap harus join eksplisit. Rate limit daftar 60 request/menit per pemain (bucket player + hash IP) agar pengguna mobile di belakang NAT operator tidak saling memblokir.
- Host adalah pemain pertama yang membuat room. Host dapat start, close, dan (opsional) kick pemain di lobby.
- Jika host keluar saat lobby, host berpindah ke pemain aktif yang paling awal bergabung. Jika tidak ada pemain, room menjadi `abandoned`.
- Pemain yang keluar saat match berlangsung dianggap forfeit dan tereliminasi. Menutup tab tidak otomatis forfeit; pemain kehilangan 1 nyawa setiap kali gilirannya timeout dan tereliminasi saat nyawanya habis.
- Pemain yang tereliminasi tetap berada di room dengan `role = 'player'`, `status = 'eliminated'`, dan dapat melihat state sampai match selesai. UI menampilkan mereka dengan tampilan spectator, tetapi mereka bukan spectator eksternal dan tidak memakai slot spectator.
- Room selesai tetap dapat dilihat untuk hasil selama masa retensi, tetapi tidak menerima pemain baru.

### 4.2 Match rules

- Match dimulai oleh host dengan minimal 2 pemain aktif.
- Urutan kursi (`seat_no`) adalah urutan join. **Pemain pertama dipilih acak oleh server** saat match dimulai menggunakan `random_int()` atas seluruh peserta (bukan host, urutan join, atau player ID). Jika RNG gagal, fallback deterministik ke kursi pertama dengan catatan `error_log`. Pemain pertama disimpan sebagai `player_id` turn 1 (stabil saat refresh/reconnect) dan diundi ulang pada rematch.
- Setelah turn 1, giliran berputar ke pemain hidup berikutnya sesuai urutan kursi.
- Setiap pemain mulai dengan `lives.default = 3` nyawa (snapshot `starting_lives` di `settings_json` match). Timeout mengurangi 1 nyawa; pemain tetap hidup dan giliran lanjut sampai nyawa 0. Forfeit/abandon langsung mengosongkan nyawa.
- Setiap turn memiliki prompt baru (2–3 huruf) dan jadwal bom baru yang ditentukan server saat turn dibuat.
- Prompt aktif adalah prompt terkurasi yang memenuhi `total >= 30` kata valid **dan** `common >= 8` kata umum (`is_common = 1`) saat build; kamus tidak diubah saat runtime.
- Turn 1 memakai countdown 5 detik (`ready_at = created_at + countdown_ms`); turn 2+ memakai `handoff_ms = 0` sehingga `ready_at = created_at` dan langsung fase menjawab.
- Jadwal bom tidak berubah setelah turn dibuat: `ready_at`, `bomb_deadline_at`, dan `hard_deadline_at` dihitung dari timestamp server, bukan dari request atau poll pemain.
- Pemain harus mengirim satu kata yang:
  - merupakan satu token;
  - hanya berisi huruf `a`–`z` (setelah lowercase);
  - panjang 3–32 karakter;
  - mengandung prompt sebagai substring;
  - ada di kamus bahasa room (`id` atau `en`);
  - belum pernah diterima di match tersebut (case-insensitive).
- Kata yang tidak valid tidak menghabiskan giliran; pemain dapat mencoba lagi sampai bomb meledak. Percobaan invalid tetap kena rate limit.
- Kata yang valid langsung menyelesaikan turn. Giliran berpindah ke pemain hidup berikutnya; prompt baru dipilih; jadwal bom berikutnya dibuat segera oleh server dalam transaksi yang sama.
- Jika timer habis, pemain saat ini kehilangan 1 nyawa. Jika nyawa masih > 0, pemain tetap `alive` dan turn baru dibuat untuk pemain hidup berikutnya. Jika nyawa mencapai 0, pemain tereliminasi; bila masih ada ≥2 pemain hidup turn baru dibuat, bila hanya 1 pemain hidup match selesai dan pemain tersebut menang.
- Placement diberikan saat eliminasi (timeout nyawa 0 atau forfeit) berdasarkan `alive_count` sebelum decrement; pemain yang hanya kehilangan sebagian nyawa belum punya placement. Pemenang mendapat peringkat 1.
- Rematch membuat baris `bp_match_players` baru dengan `lives_remaining = starting_lives` (3), status `alive`, serta mengundi ulang pemain pertama dan memulai countdown turn 1 baru. Match lama tidak berubah.
- Match juga dapat berakhir `abandoned` jika host menutup room saat match berjalan, semua pemain keluar, atau room kedaluwarsa. Match abandoned tidak menghasilkan winner dan tidak menambah statistik kemenangan. Batas absolut (`max_match_seconds`) tidak lagi meng-abandon match: pemain yang masih hidup diperingkat (lives tersisa, lalu kata valid, lalu seat) dan match selesai dengan winner.

### 4.3 State machine

```text
ROOM
waiting -> (host start, 2-8 players) -> playing
waiting -> (host close / all leave) -> abandoned
playing -> (1 alive / winner) -> finished
playing -> (host close) -> abandoned; (batas absolut) -> finished with ranked winner
finished -> (retention expired) -> expired

MATCH
playing -> (1 alive) -> finished
playing -> (host close) -> abandoned; (batas absolut) -> finished (ranking)
playing ──(timeout: nyawa > 0)────────▶ playing (nyawa - 1, giliran lanjut)
playing ──(timeout: nyawa 0, >1 alive)▶ playing (eliminasi, giliran lanjut)
playing ──(dormant, no requests)──────▶ tetap playing sampai request berikutnya

TURN (dibuat server, bukan dipicu poll)
active ──(dibuat: created_at/ready_at/bomb_deadline_at)──▶ active
active ──(valid word ≤ hard_deadline_at)─────────────────▶ completed
active ──(request > hard_deadline_at)────────────────────▶ expired
active ──(player leaves)─────────────────────────────────▶ skipped
```

Tidak ada status `pending` dan tidak ada transisi aktivasi. Turn langsung `active` saat dibuat; `ready_at` hanya menentukan kapan fuse mulai terlihat menyala.

### 4.4 Timer semantics (server-authoritative, polling-independent)

Timer adalah bagian paling kritis. Aturan inti:

> **Jadwal setiap turn ditentukan penuh saat turn dibuat. Tidak ada request client yang boleh memulai, memperpanjang, atau memperpendek bom.**

#### 4.4.1 Timestamps

Semua timestamp ditulis dari satu nilai `$now` yang diambil di awal request (`$_SERVER['REQUEST_TIME_FLOAT']`), bukan `NOW(3)`, agar satu request memakai satu sumber waktu dan urutan penulisan konsisten.

| Field | Rumus | Catatan |
|---|---|---|
| `created_at` | `max($now, previous_turn.created_at + 1ms)` | Waktu server saat turn dibuat; monotonic terhadap turn sebelumnya. Turn yang selesai lebih awal tidak menunggu deadline lama. |
| `ready_at` | `created_at + (turn_no = 1 ? countdown_ms : handoff_ms)` | Turn 1: countdown/Get Ready sebelum fuse menyala. Turn 2+: `handoff_ms = 0` sehingga `ready_at = created_at` dan langsung fase menjawab. |
| `fuse_ms` | `max(streak_min_fuse_ms, random_int(fuse_min_ms, fuse_max_ms) - streak * streak_step_ms)` | Dipilih server saat pembuatan turn, disimpan di row turn. `streak` = jumlah turn selesai berturut-turut milik pemain tersebut di match ini dengan `resolution = 'word'` sebelum turn baru; timeout (`resolution = 'timeout'`) mereset streak. |
| `bomb_deadline_at` | `ready_at + fuse_ms` | Deadline yang dihitung client di UI. |
| `hard_deadline_at` | `bomb_deadline_at + network_grace_ms` | Batas server menerima kata dan batas deklarasi timeout. |

Nilai awal: `handoff_ms = 0`, `countdown_ms = 5000` (turn pertama), `fuse_min_ms = 15000`, `fuse_max_ms = 28000`, `streak_step_ms = 1500`, `streak_min_fuse_ms = 6000`, `network_grace_ms = 500`, `lives.default = 3`. Invariant startup: `handoff_ms` wajib tepat `0` (turn 2+ tidak boleh punya countdown), `countdown_ms >= 0`, `fuse_min_ms > 0`, `fuse_max_ms >= fuse_min_ms`, `streak_step_ms >= 0`, `0 < streak_min_fuse_ms <= fuse_min_ms`, `network_grace_ms >= 0`, dan `lives.default` 1-10. Turn berikutnya selalu memakai `handoff_ms = 0` di engine, sehingga hanya turn pertama yang memiliki fase countdown.

#### 4.4.2 Kenapa model ini menggantikan aktivasi berbasis poll

Desain sebelumnya mengaktifkan bom ketika pemain yang mendapat giliran melakukan poll. Itu tidak dapat dipakai karena:

1. **Timer bergantung pada client.** Pemain yang menunda poll pertama mendapat waktu berpikir lebih panjang. Itu exploit, bukan kompensasi.
2. **Match terlihat macet.** Pemain lain melihat "menunggu Bima memulai bom" tanpa batas yang jelas.
3. **Handoff timeout dan fuse bercampur.** Eliminasi bisa terjadi karena "tidak merespons" padahal pemain sedang menunggu bom menyala.
4. **Audit sulit.** Tidak ada timestamp yang menjelaskan kapan bom seharusnya meledak.

Model baru tidak memiliki status `pending`, tidak memiliki transisi aktivasi, dan tidak pernah menulis deadline berdasarkan request pemain.

#### 4.4.3 Aturan penerimaan kata

- Kata diterima jika `ready_at <= request_time <= hard_deadline_at` (dan `turn.status = active`, pemain = pemilik turn).
- Submit sebelum `ready_at` ditolak dengan `409 TURN_NOT_STARTED` beserta `ready_at`/state terbaru. Tidak ada kata tersimpan, nyawa tidak berkurang, dan jadwal tidak berubah. Ini hanya mungkin pada turn 1 karena turn 2+ memiliki `ready_at = created_at`.
- Turn 1: input dikunci selama countdown 5 detik dan aktif otomatis setelah `ready_at`; deadline tetap absolut.
- Turn 2+: `ready_at = created_at`, sehingga submit langsung diterima tanpa countdown/handoff apa pun.
- Kata valid menyelesaikan turn dan langsung membuat turn berikutnya dalam transaksi yang sama. Kata invalid tidak mengubah deadline dan tidak mengurangi nyawa.
- Setelah `hard_deadline_at`, submit diselesaikan sebagai timeout lalu ditolak dengan `409 TURN_EXPIRED` beserta state terbaru.
- `request_time` adalah `REQUEST_TIME_FLOAT`, yaitu saat server menerima request, bukan saat commit. Ini melindungi submit yang sudah in-flight ketika deadline lewat.
- `network_grace_ms = 500` memberi ruang untuk latensi commit dan request yang berbarengan. Grace tidak terlihat di UI dan tidak dapat dipakai untuk memperpanjang giliran secara sengaja: batasnya tetap absolut.

#### 4.4.4 Timeout dan polling

- Bom meledak pada `bomb_deadline_at` secara logis, bukan saat ada request.
- Resolusi timeout bersifat **lazy**: request berikutnya dari peserta mana pun (state poll, submit, leave, start) yang melihat `now > hard_deadline_at` akan menyelesaikannya. Tidak ada cron.
- Setiap timeout mengurangi tepat 1 nyawa pemain yang sedang mendapat giliran. Selama nyawa > 0 pemain tetap `alive`, tidak mendapat `placement`, dan turn berikutnya dibuat untuk pemain hidup berikutnya. Eliminasi hanya terjadi saat nyawa mencapai 0; `eliminated_at` dicatat sebagai `bomb_deadline_at`, bukan waktu request yang menyelesaikan.
- Guard `status = 'active'` pada turn dan row lock `bp_rooms` memastikan dua request bersamaan tidak pernah mengurangi nyawa dua kali. Pemain yang sudah `eliminated` tidak bisa kehilangan nyawa lagi.
- Jika tidak ada seorang pun yang poll, tidak ada yang perlu diberi tahu; match tetap punya deadline dan akan diselesaikan saat peserta kembali, atau diakhiri oleh `max_match_seconds` dengan ranking pemain yang masih hidup.
- Pemain yang menutup tab, kehilangan koneksi, atau menghentikan polling **tetap kehilangan 1 nyawa** pada deadline dan tereliminasi saat nyawanya habis. Menutup tab tidak memperpanjang waktu dan tidak menghentikan bom.
- Hanya satu turn overdue yang diselesaikan per transaksi. Turn berikutnya selalu dimulai pada `$now`, bukan retroaktif, sehingga pemain yang kembali setelah lama pergi tidak kehilangan banyak nyawa berantai.

#### 4.4.5 Sinkronisasi client

- Server mengirim `server_time`, `ready_at`, dan `bomb_deadline_at` pada response state penuh **dan** response `unchanged`, sehingga client dapat menghitung ulang offset jam server meski state tidak berubah.
- Client mengukur RTT per request (`client_received_at` lokal) lalu menghitung offset: `offset = server_time - (client_send + rtt / 2)`, dan `remaining = bomb_deadline_at - (performance.now() + offset)`.
- Fase client: `countdown` hanya jika `match.is_first_turn === true` dan waktu tersinkron < `ready_at`; setelah `ready_at` (atau langsung pada turn 2+) fase menjadi `answering` dan input aktif otomatis tanpa poll tambahan.
- Submit sebelum `ready_at` dicegah di client (tombol/Enter terkunci dengan pesan yang jelas) dan tetap ditolak server (`TURN_NOT_STARTED`) bila lolos karena selisih jam; client menerapkan state terbaru dari response error untuk resync.
- Saat countdown/fuse mencapai 0, client menampilkan bom "mendesis", memutar efek ledakan saat transisi ke fase `expired`, dan tidak mengklaim eliminasi sendiri. Efek/eliminasi baru ditampilkan setelah response server berikutnya mengonfirmasi (termasuk pengurangan nyawa). Selama 5 detik terakhir fase `answering`, client memutar tik peringatan tiap detik (nada lebih tajam pada 2 detik terakhir).
- Saat tab kembali visible (`visibilitychange`), client melakukan immediate poll (`resume`) dan `refreshTiming()`. Jika giliran sedang berjalan, timer tetap mengikuti deadline server, bukan waktu tab disembunyikan.
- Server adalah sumber kebenaran; error submit membawa state/`ready_at` terbaru agar dua tab/client tetap konsisten.

#### 4.4.6 Batas absolut

- `max_match_seconds = 3600` dihitung dari `match.started_at`. Jika terlampaui, turn aktif dihentikan (`match_end`), pemain `alive` diperingkat berdasarkan `lives_remaining DESC, words_valid DESC, seat_no ASC`; peringkat 1 menjadi `winner` (`placement = 1`) dan sisanya `eliminated` dengan `placement = 2..N`, `eliminated_reason = 'timeout'`, `lives_remaining = 0`, lalu match/room menjadi `finished` dan statistik ditulis. Fallback `abandoned` hanya jika tidak ada pemain `alive`.
- `bp_rooms.expires_at` untuk `playing` memakai `match.started_at + max_match_seconds`; keduanya harus konsisten.
- Room `waiting` kedaluwarsa setelah 30 menit tanpa mulai, untuk membatasi biaya polling lobby.

### 4.5 Turn flow

```text
1. Server membuat turn 1 untuk pemain P (hasil undian acak), prompt X, dan
   menetapkan created_at, ready_at = created_at + countdown_ms, fuse_ms,
   bomb_deadline_at, hard_deadline_at.
2. Semua client poll. Pada turn 1, P melihat "get ready" sampai ready_at lalu
   fuse menyala dan input aktif. Pada turn 2+, ready_at = created_at sehingga P
   langsung berada di fase menjawab. Tidak ada request yang mengubah jadwal.
3. P mengetik kata dan submit (hanya diterima saat ready_at <= request_time <=
   hard_deadline_at).
4. Server lock room, re-check deadline dengan request_time, validasi, insert word,
   selesaikan turn.
5. Server membuat turn berikutnya untuk pemain hidup berikutnya pada $now
   (guard monotonic terhadap created_at sebelumnya, handoff 0 → langsung
   answering), dengan prompt dan jadwal baru. Jika tersisa 1 pemain hidup,
   match selesai dan pemain itu menang.
6. Jika tidak ada submit sampai hard_deadline_at, request peserta mana pun
   menyelesaikan timeout: P kehilangan 1 nyawa. Jika nyawa > 0, P tetap hidup
   dan giliran lanjut; jika nyawa 0, P tereliminasi (dan match selesai bila
   tersisa 1 pemain hidup).
7. Ulangi sampai satu pemain tersisa.
```

### 4.6 Elimination and winner

- Timeout (nyawa masih > 0): `bp_match_players.lives_remaining = lives_remaining - 1`; status tetap `alive`, `placement` tetap NULL, tidak ada eliminasi dan statistik belum disentuh. Turn berikutnya dibuat untuk pemain hidup berikutnya.
- Timeout (nyawa mencapai 0): `bp_match_players.status = 'eliminated'`, `lives_remaining = 0`, `placement = alive_count` sebelum decrement, `eliminated_reason = 'timeout'`, `eliminated_at = turn.bomb_deadline_at` (bukan waktu request yang menyelesaikan). `bp_room_players.status` menjadi `'eliminated'`; pemain tetap di room dan dapat melihat match.
- Forfeit: nyawa langsung di-set `0`; `status = 'eliminated'`, `placement = alive_count` sebelum decrement, `eliminated_reason = 'left'`, `eliminated_at = $now`; `bp_room_players.status = 'left'` karena pemain benar-benar keluar.
- Winner: `status = 'winner'`, `placement = 1`, `bp_matches.winner_player_id` diisi.
- Batas absolut (match time cap): turn aktif dihentikan dengan `resolution = 'match_end'`; semua pemain `alive` diperingkat (`lives_remaining DESC, words_valid DESC, seat_no ASC`); peringkat 1 menjadi `winner` dengan `placement = 1`, sisanya `eliminated` dengan `lives_remaining = 0`, `placement = 2..N`, `eliminated_reason = 'timeout'`, `eliminated_at = $now`. Fallback `abandoned` (tanpa winner, tanpa statistik) hanya jika tidak ada pemain `alive`.
- Saat match finished, update `bp_player_stats` untuk peserta yang memiliki `placement` (match abandoned tidak menulis stat):
  - pemenang: `matches_played += 1`, `wins += 1`, `eliminations += 0`;
  - pemain yang benar-benar tereliminasi/forfeit saat finish: `matches_played += 1`, `eliminations += 1`;
  - pemain yang hanya kehilangan nyawa tetapi tidak tereliminasi (mis. lawan forfeit/timeout di akhir) tidak dihitung `eliminations`.
- Statistik yang disimpan: `matches_played`, `wins`, `eliminations`, `words_valid`, `best_placement`, `updated_at`.
- Match abandoned tidak menambah `matches_played` atau `wins`.

---

## 5. Data Model

### 5.1 Design principles

- Semua tabel memakai InnoDB, `utf8mb4`, dan UTC.
- Waktu memakai `DATETIME(3)` agar timeout dapat ditentukan dalam milidetik.
- Foreign key memakai `ON UPDATE CASCADE`; `ON DELETE CASCADE` untuk data room yang ephemeral.
- Tidak ada BLOB; kamus dan prompt berupa baris teks.
- Tidak ada koordinat frame-by-frame; hanya state turn dan kata yang sudah diterima.
- Nama tabel memakai prefix `bp_` agar terisolasi dari tabel platform.
- Skema additive; tidak mengubah tabel `players`, `games`, `scores`, atau `score_submissions`.

### 5.2 `bp_rooms`

Menyimpan room dan state level atas.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `code` | CHAR(6) ASCII | 6 digit, unique |
| `host_player_id` | BIGINT UNSIGNED | FK `players.id` |
| `status` | ENUM | `waiting`, `playing`, `finished`, `abandoned`, `expired` |
| `max_players` | TINYINT UNSIGNED | 2–8, default 8 |
| `language` | VARCHAR(10) | Bahasa room: `id` (default) atau `en` |
| `active_match_id` | BIGINT UNSIGNED NULL | Logical reference ke `bp_matches.id`; tanpa FK untuk menghindari circular FK |
| `rematch_expires_at` | DATETIME(3) NULL | Batas window rematch; NULL jika tidak ada permintaan rematch |
| `state_version` | INT UNSIGNED | Dinaikkan setiap perubahan state yang terlihat client |
| `last_activity_at` | DATETIME(3) | Update maksimal tiap 30 detik saat polling |
| `expires_at` | DATETIME(3) | Batas absolut room |
| `created_at` | DATETIME(3) | |
| `updated_at` | DATETIME(3) | |

Index:
- `UNIQUE KEY uq_bp_rooms_code (code)`
- `KEY idx_bp_rooms_status_expires (status, expires_at)`
- `KEY idx_bp_rooms_host (host_player_id)`

Aturan:
- `code` tidak pernah dipakai ulang selama row room masih ada.
- `expires_at` untuk `waiting` = created + 30 menit; untuk `playing` = `match.expires_at`; untuk `finished` = finished + 60 menit.
- `last_activity_at` tidak di-update pada setiap poll; gunakan kondisi `last_activity_at < NOW(3) - INTERVAL 30 SECOND` agar tidak menulis terus-menerus.

### 5.3 `bp_room_players`

Menyimpan membership room.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `room_id` | BIGINT UNSIGNED | FK `bp_rooms.id` CASCADE |
| `player_id` | BIGINT UNSIGNED | FK `players.id` CASCADE |
| `role` | ENUM | `player`, `spectator` |
| `status` | ENUM | `active`, `eliminated`, `left` |
| `ready` | TINYINT(1) | Ready di lobby; default 0 |
| `seat_no` | TINYINT UNSIGNED NULL | 0–7 untuk player; NULL untuk spectator |
| `joined_at` | DATETIME(3) | |
| `last_seen_at` | DATETIME(3) | Update maksimal tiap 30 detik |

Index:
- `UNIQUE KEY uq_bp_room_players_room_player (room_id, player_id)`
- `UNIQUE KEY uq_bp_room_players_room_seat (room_id, seat_no)`
- `KEY idx_bp_room_players_player (player_id, status)`
- `KEY idx_bp_room_players_room_role (room_id, role, status)`

Aturan:
- Player yang keluar saat `waiting` dihapus dari tabel agar kursi bisa dipakai.
- Player yang tereliminasi saat `playing` tetap disimpan dengan `status = 'eliminated'` dan dapat terus poll untuk melihat match; kursi tidak dipakai ulang.
- Player yang benar-benar keluar/forfeit saat `playing` disimpan dengan `status = 'left'`; kursi juga tidak dipakai ulang selama match.
- Spectator memiliki `seat_no = NULL`; MySQL mengizinkan banyak NULL pada unique index.

### 5.4 `bp_matches`

Menyimpan satu pertandingan.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `room_id` | BIGINT UNSIGNED | FK `bp_rooms.id` CASCADE |
| `status` | ENUM | `playing`, `finished`, `abandoned` |
| `current_turn_id` | BIGINT UNSIGNED NULL | Logical reference ke `bp_turns.id`; tanpa FK |
| `current_player_id` | BIGINT UNSIGNED NULL | FK `players.id` SET NULL |
| `alive_count` | TINYINT UNSIGNED | Jumlah pemain hidup |
| `turn_count` | INT UNSIGNED | Total turn yang sudah dibuat |
| `winner_player_id` | BIGINT UNSIGNED NULL | FK `players.id` SET NULL |
| `settings_json` | TEXT | Snapshot aturan match (fuse, countdown, handoff, grace, starting_lives, max seconds) |
| `started_at` | DATETIME(3) | |
| `expires_at` | DATETIME(3) | Batas absolut: `started_at + max_match_seconds` |
| `finished_at` | DATETIME(3) NULL | |
| `created_at` | DATETIME(3) | |
| `updated_at` | DATETIME(3) | |

Index:
- `KEY idx_bp_matches_room (room_id, id)`
- `KEY idx_bp_matches_status_updated (status, updated_at)`

Aturan:
- `current_turn_id` sengaja tanpa FK karena `bp_turns.match_id` sudah menjadi FK ke `bp_matches`; circular FK dihindari.
- `settings_json` menyimpan snapshot agar perubahan config tidak mengubah match yang sedang berjalan.

### 5.5 `bp_turns`

Menyimpan riwayat dan turn aktif. Seluruh jadwal bom diisi saat INSERT; tidak ada UPDATE untuk mengaktifkan turn.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `match_id` | BIGINT UNSIGNED | FK `bp_matches.id` CASCADE |
| `turn_no` | INT UNSIGNED | Mulai dari 1 |
| `player_id` | BIGINT UNSIGNED | FK `players.id` |
| `prompt` | VARCHAR(3) ASCII | 2–3 huruf lowercase |
| `status` | ENUM | `active`, `completed`, `expired`, `skipped` |
| `created_at` | DATETIME(3) | Waktu turn dibuat (server) |
| `ready_at` | DATETIME(3) | Fuse mulai terbakar |
| `fuse_ms` | INT UNSIGNED | Nilai timer yang dipilih server |
| `bomb_deadline_at` | DATETIME(3) | `ready_at + fuse_ms`; deadline yang ditampilkan |
| `hard_deadline_at` | DATETIME(3) | `bomb_deadline_at + network_grace_ms`; batas server |
| `resolved_at` | DATETIME(3) NULL | Waktu server menyelesaikan turn |
| `resolution` | ENUM NULL | `word`, `timeout`, `left`, `match_end` |

Index:
- `UNIQUE KEY uq_bp_turns_match_turn (match_id, turn_no)`
- `KEY idx_bp_turns_match_status (match_id, status)`
- `KEY idx_bp_turns_due (status, hard_deadline_at)`
- `KEY idx_bp_turns_player (player_id, created_at)`

Aturan:
- Hanya boleh ada satu turn `active` per match. Invariant dijaga oleh `SELECT ... FOR UPDATE` pada row `bp_rooms` (serialization point per room), bukan partial unique index yang tidak didukung MySQL/MariaDB.
- `created_at = max($now, previous_turn.created_at + 1ms)` agar urutan turn monoton dan tidak ada jadwal yang mundur. Turn berikutnya tidak menunggu `hard_deadline_at` turn sebelumnya jika turn itu selesai lebih awal karena kata valid.
- `bomb_deadline_at` dan `hard_deadline_at` tidak pernah di-update setelah INSERT. Jika config berubah di tengah match, turn yang sudah ada tetap memakai nilai tersimpan; turn berikutnya memakai snapshot `settings_json`.
- `fuse_ms` disimpan untuk audit dan debugging.
- `status = 'expired'` adalah idempotency guard: `UPDATE ... WHERE id = ? AND status = 'active'` harus menghasilkan tepat 1 affected row.

### 5.6 `bp_words`

Menyimpan kata yang sudah diterima.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `match_id` | BIGINT UNSIGNED | FK `bp_matches.id` CASCADE |
| `turn_id` | BIGINT UNSIGNED | FK `bp_turns.id` CASCADE |
| `player_id` | BIGINT UNSIGNED | FK `players.id` |
| `word` | VARCHAR(32) ASCII | Lowercase, normalized |
| `client_action_id` | CHAR(32) ASCII | Idempotency key dari client |
| `created_at` | DATETIME(3) | |

Index:
- `UNIQUE KEY uq_bp_words_match_word (match_id, word)` — kata tidak boleh dipakai dua kali.
- `UNIQUE KEY uq_bp_words_turn_player (turn_id, player_id)` — satu kata diterima per turn.
- `UNIQUE KEY uq_bp_words_player_action (player_id, client_action_id)` — retry aman.
- `KEY idx_bp_words_match_created (match_id, created_at)`

Aturan:
- Hanya kata valid yang disimpan; percobaan invalid tidak disimpan.
- Retry dengan `client_action_id` yang sama dan kata yang sama mengembalikan state saat ini tanpa insert baru.
- `client_action_id` berbeda dengan payload berbeda menghasilkan `409 Conflict`.

### 5.7 `bp_dictionary`

Kamus Indonesian dan English yang sudah dinormalisasi, dipisahkan oleh `language`.

| Column | Type | Notes |
|---|---|---|
| `word` | VARCHAR(32) ASCII | PK komposit bersama `language`, lowercase |
| `word_len` | TINYINT UNSIGNED | Panjang kata |
| `is_common` | TINYINT(1) | Untuk pemilihan prompt/validasi tambahan |
| `language` | VARCHAR(10) | Bagian PK; `id` (default) atau `en` |

Index:
- `PRIMARY KEY (word, language)`
- `KEY idx_bp_dictionary_len (word_len)`
- `KEY idx_bp_dictionary_language_word (language, word)`

Aturan:
- Hanya `^[a-z]{3,32}$`.
- Tidak ada spasi, tanda hubung, apostrof, angka, nama diri, atau singkatan.
- Lookup memakai prepared statement `SELECT 1 FROM bp_dictionary WHERE word = ? AND language = ? LIMIT 1`.
- Tabel ini read-only saat runtime; diisi oleh seed. Jumlah: Indonesian 134,025 kata; English 67,951 kata.

### 5.8 `bp_prompts`

Kombinasi huruf yang valid dan jumlah kata yang tersedia per bahasa.

| Column | Type | Notes |
|---|---|---|
| `prompt` | VARCHAR(3) ASCII | PK komposit bersama `language`, lowercase |
| `word_count` | INT UNSIGNED | Jumlah kata dalam kamus bahasa tersebut yang mengandung prompt |
| `is_active` | TINYINT(1) | Default 1 |
| `language` | VARCHAR(10) | Bagian PK; `id` (default) atau `en` |
| `updated_at` | DATETIME(3) | |

Index:
- `PRIMARY KEY (prompt, language)`
- `KEY idx_bp_prompts_active_count (is_active, word_count)`
- `KEY idx_bp_prompts_language_active_count (language, is_active, word_count)`

Aturan:
- Kriteria prompt aktif (Phase 9E-2): `word_count >= 30` **dan** minimal 8 kata umum (`bp_dictionary.is_common = 1`) yang mengandung prompt pada bahasa yang sama. Builder menandai `is_active = 1` hanya untuk prompt terkurasi yang memenuhi kedua syarat; prompt lain tetap tersimpan dengan `is_active = 0`.
- Jumlah prompt: Indonesian 18,252 (2,239 aktif); English 200 (200 aktif); total 18,452 prompt dan 2,439 aktif.
- Prompt aktif hanya 2–3 huruf; engine memilih 70% prompt 2 huruf dan 30% prompt 3 huruf memakai `random_int()`, lalu memilih prompt dengan `ORDER BY RAND()`.
- Prompt **tidak boleh sudah muncul di `bp_turns` untuk match yang sama**. Jika kombinasi panjang yang diminta habis, engine mencoba semua prompt aktif yang belum terpakai; jika seluruh prompt aktif sudah terpakai, pilih prompt aktif dengan `word_count` terbesar (`ORDER BY word_count DESC, prompt ASC`) dan izinkan reuse.
- `word_count` dihitung ulang saat kamus di-seed/diubah. `word_count` adalah total kata valid; jumlah kata umum dihitung saat build/evaluasi.
- Evaluator lokal read-only `tools/evaluate-bomb-party-prompts.php --strict --sample=6` memverifikasi kriteria aktif, stored count, mismatch, distribusi, dan tidak mengubah kamus/prompt/lisensi/provenance.

### 5.9 `bp_match_players`

Menyimpan status dan hasil setiap pemain dalam satu match.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `match_id` | BIGINT UNSIGNED | FK `bp_matches.id` CASCADE |
| `player_id` | BIGINT UNSIGNED | FK `players.id` CASCADE |
| `seat_no` | TINYINT UNSIGNED | 0–7 |
| `status` | ENUM | `alive`, `eliminated`, `winner` |
| `placement` | TINYINT UNSIGNED NULL | 1 = winner; diisi saat eliminasi/finish (bukan saat sekadar kehilangan nyawa) |
| `eliminated_reason` | ENUM NULL | `timeout`, `left`, `abandoned` |
| `words_valid` | INT UNSIGNED | Jumlah kata valid pemain ini |
| `lives_remaining` | TINYINT UNSIGNED NOT NULL DEFAULT 3 | Sisa nyawa; mulai 3, berkurang 1 per timeout, 0 saat eliminasi/forfeit/abandoned |
| `eliminated_at` | DATETIME(3) NULL | |
| `created_at` | DATETIME(3) | |

Index:
- `UNIQUE KEY uq_bp_match_players_match_player (match_id, player_id)`
- `UNIQUE KEY uq_bp_match_players_match_seat (match_id, seat_no)`
- `KEY idx_bp_match_players_match_placement (match_id, placement)`
- `KEY idx_bp_match_players_player (player_id, match_id)`

Aturan:
- Satu baris per pemain dibuat saat match start dengan `status = 'alive'` dan `lives_remaining = starting_lives` (default 3).
- Timeout mengurangi `lives_remaining` sebesar 1. Selama sisa nyawa > 0, baris tetap `alive` dengan `placement = NULL`. Saat nyawa mencapai 0, isi `status = 'eliminated'`, `placement`, `eliminated_reason = 'timeout'`, `eliminated_at`.
- Forfeit menyetel `lives_remaining = 0`, `eliminated_reason = 'left'`, `placement = alive_count`, `eliminated_at = $now`.
- Rematch membuat baris baru untuk match baru dengan nyawa kembali ke `starting_lives`; baris match lama tidak diubah.
- `abandoned` hanya dipakai saat match di-abandon (mis. host menutup room atau room kedaluwarsa); `lives_remaining = 0`, `placement` dibiarkan NULL dan statistik tidak diubah. Batas absolut waktu memakai finish berperingkat (lihat 4.4.6), bukan `abandoned`.
- Pemenang di-set `status = 'winner'`, `placement = 1`.
- Statistik `words_valid` di-increment setiap kata valid diterima.
- Baris ini juga menjadi sumber hasil/placement, ikon nyawa, dan status spectator di result modal/arena.

### 5.10 `bp_player_stats`

Agregat all-time untuk leaderboard dan profil, agar data tetap ada setelah room lama dibersihkan.

| Column | Type | Notes |
|---|---|---|
| `player_id` | BIGINT UNSIGNED | PK, FK `players.id` CASCADE |
| `matches_played` | INT UNSIGNED | Match finished yang diikuti |
| `wins` | INT UNSIGNED | Juara 1 |
| `eliminations` | INT UNSIGNED | Jumlah kali tereliminasi |
| `words_valid` | INT UNSIGNED | Total kata valid |
| `best_placement` | TINYINT UNSIGNED NULL | Peringkat terbaik (1 = menang) |
| `updated_at` | DATETIME(3) | |

Index:
- `PRIMARY KEY (player_id)`
- `KEY idx_bp_player_stats_leaderboard (wins, words_valid)`

Aturan:
- Di-update dalam transaksi yang sama saat match finished.
- Tidak di-update untuk match abandoned.
- Jika player dihapus, statistik ikut terhapus (CASCADE).

### 5.11 Entity relationships

```text
players 1 ───< bp_room_players >─── 1 bp_rooms
players 1 ───< bp_match_players >── 1 bp_matches
players 1 ───< bp_player_stats
bp_rooms 1 ───< bp_matches
bp_matches 1 ───< bp_match_players
bp_matches 1 ───< bp_turns 1 ───< bp_words
bp_matches 1 ───< bp_turns >─── 1 players
bp_rooms.active_match_id ···> bp_matches.id (logical, no FK)
bp_matches.current_turn_id ···> bp_turns.id (logical, no FK)
```

### 5.12 Data retention and cleanup (without cron)

- `waiting` room: expire setelah 30 menit.
- `playing` match: cap absolut 60 menit dari `started_at` (`bp_matches.expires_at`); saat cap tercapai match selesai dengan winner berdasarkan ranking pemain `alive`. Tidak ada expiry berbasis "tanpa aktivitas" karena timer sudah absolut dan pemain AFK tereliminasi oleh deadline turn; batas absolut hanya untuk match yang benar-benar ditinggalkan semua orang.
- `finished`/`abandoned` room: pertahankan 60 menit untuk hasil, lalu boleh dihapus.
- Detail room/match/turn/word: hapus setelah 7 hari; `bp_player_stats` tetap.
- Cleanup dijalankan secara lazy dan probabilistik (contoh 1 dari 20 request create/join/start), bukan pada setiap poll:
  - untuk room `playing` yang melewati `match.expires_at`, jalankan `expire_match` (match selesai dengan winner dari ranking `alive`, turn aktif dihentikan) sebelum menandai room;
  - tandai room `expired` jika melewati batas;
  - hapus maksimum 20 room lama per sweep dengan cascade;
  - jangan hapus `bp_player_stats`.
- Cleanup harus dibungkus transaksi singkat dan tidak boleh memperlambat response secara signifikan.

---

## 6. API Design

### 6.1 Conventions

- Base path: `/api/bomb-party`.
- Semua response memakai JSON (`Content-Type: application/json; charset=utf-8`).
- Semua response state memakai `Cache-Control: no-store`.
- InfinityFree menambahkan `Cache-Control: public, max-age=2592000` pada file statis. Helper `asset()` menambahkan `?v=<filemtime>`, dan `game.js` memuat module saudara dengan `?v=<max mtime module Bomb Party>` supaya update langsung sampai ke browser mobile yang menyimpan cache lama.
- Mutasi memakai `POST` + CSRF (`X-CSRF-Token` header atau `_token` di body).
- `GET` hanya untuk state read-only.
- Identitas pemain selalu diambil dari cookie `pg_guest_token` yang diverifikasi `PlayerIdentity::current()`. `player_id` dari body tidak dipercaya.
- Validasi input backend; jangan pernah mengandalkan validasi client.
- Error response memakai shape yang konsisten:

```json
{
  "ok": false,
  "code": "WORD_NOT_IN_DICTIONARY",
  "error": "Kata tidak ditemukan di kamus.",
  "retry_after": 0
}
```

- Kode HTTP: `200` sukses read/action, `201` create, `400` JSON invalid, `401` belum punya guest identity, `403` CSRF/ bukan host/ bukan giliran, `404` room tidak ditemukan, `409` konflik state/replay/`TURN_EXPIRED`/`MATCH_EXPIRED`, `422` validasi kata/input, `429` rate limit, `500` error server.

### 6.2 Endpoints

| Method | Path | Purpose | Auth |
|---|---|---|---|
| `GET` | `/api/bomb-party/rooms/list` | Daftar room `waiting` publik yang masih menerima pemain | Guest |
| `POST` | `/api/bomb-party/rooms` | Buat room baru (termasuk `language` `id`/`en`) | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/join` | Join berdasarkan `code` (kode atau daftar room) | Guest + CSRF |
| `GET` | `/api/bomb-party/rooms/{code}/state` | Poll state room | Guest |
| `POST` | `/api/bomb-party/rooms/{code}/ready` | Set ready/unready di lobby | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/start` | Mulai match (host) | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/word` | Submit kata | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/leave` | Keluar / forfeit | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/close` | Tutup room (host) | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/rematch` | Buka window rematch di room yang sama | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/rematch/ready` | Ready untuk rematch | Guest + CSRF |
| `POST` | `/api/bomb-party/rooms/{code}/kick` | Keluarkan pemain di lobby (host) | Guest + CSRF |

Catatan:
- `rematch`/`rematch/ready` dan `kick` sudah diimplementasikan pada Phase 4.9d.
- Tidak ada endpoint chat, reaction, atau voice.
- Daftar room publik hanya mengembalikan room `waiting` yang masih menerima pemain; detail room `playing`/`finished` tidak diekspos oleh daftar.

### 6.3 Create room

Request:

```json
{
  "max_players": 8,
  "language": "id",
  "_token": "<csrf>"
}
```

Response `201`:

```json
{
  "ok": true,
  "room": {
    "code": "482913",
    "status": "waiting",
    "host_player_id": 12,
    "max_players": 8,
    "language": "id"
  },
  "you": {
    "player_id": 12,
    "nickname": "Ayu",
    "role": "player",
    "seat_no": 0
  },
  "next_poll_ms": 4000
}
```

Aturan:
- `max_players` default 8; valid 2-8.
- `language` default `id`; nilai yang diterima hanya `id` atau `en` dan menentukan kamus/prompt room.
- Buat kode 6 digit, retry maksimum 10 kali jika bentrok.
- Batas 3 create per menit per player+IP.
- Satu pemain tidak boleh membuat room baru jika masih aktif di room lain.

### 6.4 Join room

Request:

```json
{
  "code": "482913",
  "_token": "<csrf>"
}
```

Aturan:
- Kode harus `^\d{6}$`.
- Jika room `waiting` dan masih ada kursi: join sebagai `player`.
- Jika room `waiting` penuh atau `playing`: join sebagai spectator eksternal (maksimum 8).
- Jika room `finished`/`abandoned`/`expired`: `404`/`410`.
- Jika pemain sudah menjadi anggota room yang sama: idempotent, kembalikan state.
- Rate limit 10 join per menit per IP.

### 6.5 State poll

Request:

```http
GET /api/bomb-party/rooms/482913/state?since_version=42
Cookie: pg_guest_token=...
Accept: application/json
```

Response penuh (disederhanakan):

```json
{
  "ok": true,
  "unchanged": false,
  "state_version": 43,
  "server_time": "2026-12-14T12:34:56.789Z",
  "next_poll_ms": 2000,
  "room": {
    "code": "482913",
    "status": "playing",
    "host_player_id": 12,
    "max_players": 8
  },
  "you": {
    "player_id": 18,
    "nickname": "Bima",
    "role": "player",
    "status": "alive",
    "seat_no": 2,
    "lives_remaining": 3,
    "words_valid": 2
  },
  "players": [
    {
      "player_id": 12,
      "nickname": "Ayu",
      "seat_no": 0,
      "role": "player",
      "status": "alive",
      "words_valid": 3,
      "lives_remaining": 2,
      "is_current": false
    }
  ],
  "match": {
    "id": 7,
    "status": "playing",
    "turn_no": 12,
    "turn_id": 41,
    "is_first_turn": false,
    "first_player_id": 18,
    "current_player_id": 18,
    "prompt": "ng",
    "turn_status": "active",
    "ready_at": "2026-12-14T12:34:56.789Z",
    "bomb_deadline_at": "2026-12-14T12:35:18.789Z",
    "fuse_ms": 22000,
    "starting_lives": 3,
    "alive_count": 4,
    "match_expires_at": "2026-12-14T12:47:00.000Z",
    "winner_player_id": null
  },
  "words": [
    {
      "word": "bangun",
      "player_id": 18,
      "nickname": "Bima",
      "created_at": "2026-12-14T12:34:55.000Z"
    }
  ],
  "result": null
}
```

Response minimal jika `since_version` sama dan tidak ada timeout/perubahan state:

```json
{
  "ok": true,
  "unchanged": true,
  "state_version": 43,
  "server_time": "2026-12-14T12:34:58.000Z",
  "next_poll_ms": 2000
}
```

Aturan:
- `since_version` opsional; jika tidak dikirim, selalu response penuh.
- Server tetap memeriksa `hard_deadline_at` dan batas absolut match sebelum mengembalikan `unchanged`.
- `next_poll_ms` ditentukan server berdasarkan role/status:
  - current player (fase countdown turn 1 atau answering): 2000;
  - player alive, waiting: 4000;
  - lobby `waiting`: 4000, dengan backoff 8000 setelah 60 detik tanpa perubahan dan 15000 setelah 3 menit;
  - spectator/eliminated: 12000;
  - finished: 0 (berhenti), atau poll hasil/rematch sesuai aturan room selesai.
- Response `unchanged` tetap membawa `server_time`, sehingga timer tetap tersinkron ke jam server meski tidak ada perubahan state.
- Client tidak boleh poll lebih cepat dari 1000 ms; server dapat mengembalikan `429` jika terlalu sering.
- Response tidak boleh membocorkan token, hash, atau data pemain lain di luar yang diperlukan.
- `ready_at` dan `bomb_deadline_at` dikirim agar client dapat menghitung countdown tanpa poll tambahan; server tidak pernah mengirim `hard_deadline_at`. Pada turn 1 dengan `is_first_turn = true`, client menampilkan fase countdown sampai `ready_at`; pada turn 2+ `ready_at = created_at` sehingga langsung fase menjawab.

### 6.6 Submit word

Request:

```json
{
  "turn_id": 41,
  "word": "bangun",
  "client_action_id": "9f2c1c0a5b7e4d8f9a0b1c2d3e4f5a6b",
  "_token": "<csrf>"
}
```

Response sukses `200`:

```json
{
  "ok": true,
  "accepted": true,
  "word": "bangun",
  "state": { "...": "state penuh" },
  "next_poll_ms": 2000
}
```

Response invalid `422`:

```json
{
  "ok": false,
  "code": "WORD_MISSING_PROMPT",
  "error": "Kata harus mengandung kombinasi \"ng\".",
  "remaining_ms": 12400
}
```

Aturan:
- Hanya pemain yang sedang mendapat giliran yang boleh submit.
- Turn langsung `active` saat dibuat. Client tidak perlu menunggu aktivasi dan tidak boleh mengubah jadwal.
- Kata diterima selama `turn.ready_at <= request_time <= turn.hard_deadline_at`. Turn 1 memiliki `ready_at = created_at + countdown_ms`; turn 2+ memiliki `ready_at = created_at` sehingga langsung dapat dijawab.
- Jika `request_time < turn.ready_at`, server menolak dengan `409 TURN_NOT_STARTED` (kode error `TURN_NOT_STARTED`, membawa `ready_at` dan state terbaru) tanpa menyimpan kata, mengurangi nyawa, atau mengubah deadline.
- Jika `request_time` sudah melewati `hard_deadline_at`, server menyelesaikan timeout (mengurangi 1 nyawa, atau eliminasi bila nyawa habis) lalu mengembalikan `409 TURN_EXPIRED` beserta state terbaru.
- Jika `client_action_id` sudah pernah dipakai:
  - payload sama → kembalikan state saat ini dengan `accepted: true, duplicate: true`;
  - payload berbeda → `409 ACTION_CONFLICT`.
- Rate limit: 1 submit per detik, maksimum 30 per menit; percobaan invalid dihitung.
- Body maksimum 4 KB.

### 6.7 Leave, close, start, rematch

- `leave`: pemain keluar. Jika lobby, hapus membership. Jika match, forfeit: `bp_room_players.status = 'left'`, `bp_match_players.lives_remaining = 0`, `status = 'eliminated'` dengan `eliminated_reason = 'left'`, `placement = alive_count` sebelum decrement, dan `eliminated_at = $now`. Jika pemain yang keluar adalah pemain giliran, turn ditandai `skipped` dengan `resolution = 'left'`. Setelah itu, jika `alive_count == 1` match selesai; jika tidak, server membuat turn berikutnya pada `$now` dengan jadwal baru. Host transfer jika perlu.
- `close`: host menutup room. Room `abandoned`; match aktif `abandoned`; semua poll berikutnya mendapat `410 ROOM_CLOSED`.
- `start`: host memulai match. Validasi 2–8 pemain aktif; pilih pemain pertama acak (`random_int`), buat match + baris peserta dengan `lives_remaining = 3`, dan buat turn pertama untuk pemain terpilih dengan `ready_at = now + countdown_ms`; `next_poll_ms` 2000 untuk current player dan 4000 untuk pemain menunggu. Turn berikutnya memakai `handoff = 0`.
- `rematch`: host membuat match baru di room yang sama; reset `bp_room_players.status = 'active'` untuk anggota yang masih di room (bukan `left`), buat baris `bp_match_players` baru dengan `lives_remaining = starting_lives` (3) dan status `alive`, pilih ulang pemain pertama secara acak, buat turn 1 dengan countdown baru, dan pertahankan room code serta spectator. Match lama tidak diubah. Opsional.

### 6.8 Idempotency and concurrency

- **Read path tidak memakai lock.** State poll membaca room/match/turn dengan query biasa. Hanya jika `now > hard_deadline_at` atau `now > match.expires_at` request masuk ke jalur resolusi bertransaksi.
- **Lock order tetap:** `bp_rooms` → `bp_matches` → `bp_turns` → `bp_match_players` → `bp_words`. Row `bp_rooms` adalah serialization point per room; semua mutasi (start, submit, leave, close, timeout, finish) mengunci row itu lebih dulu.
- **Submit kata:**
  - baca room/match/turn tanpa lock untuk fast-fail;
  - buka transaksi, `SELECT ... FOR UPDATE` pada room, lalu match dan turn;
  - re-check status, `turn.id`, ownership, `request_time >= ready_at`, dan `request_time <= hard_deadline_at`;
  - validasi kata di dalam lock;
  - insert `bp_words` dengan unique constraint;
  - update `bp_turns` (`completed`), buat turn berikutnya, update `bp_matches`/`bp_rooms.state_version`;
  - commit.
- **Timeout resolution** memakai `UPDATE bp_turns SET status = 'expired' ... WHERE id = ? AND status = 'active'`. Jika affected rows = 0, request lain sudah menyelesaikan turn; rollback/kembalikan state terbaru tanpa pengurangan nyawa ganda. Jika affected 1, kurangi nyawa pemain giliran tepat 1; eliminasi hanya bila nyawa mencapai 0.
- Jika unique constraint `(match_id, word)` atau `(turn_id, player_id)` gagal, map ke `409` yang aman atau state duplikat yang idempotent.
- Retry deadlock MySQL (`SQLSTATE 40001` / error 1213) maksimum 2 kali dengan backoff acak 50–150 ms. Jangan retry timeout resolution secara buta; cukup kembalikan state terbaru.
- Jangan menahan transaksi saat memanggil fungsi lambat. Dictionary lookup boleh dilakukan sebelum lock, tetapi keputusan akhir tetap di dalam lock.
- `state_version` dinaikkan hanya pada perubahan yang terlihat client, bukan setiap poll. Perubahan tersebut mencakup: create/join/leave, start, **turn dibuat**, word diterima, timeout/eliminasi, finish, serta close/expire room.

---

## 7. Turn Engine and Word Validation

### 7.1 Word normalization

```php
$normalized = strtolower(trim($rawWord));
if (preg_match('/^[a-z]{3,32}$/', $normalized) !== 1) {
    // reject
}
```

- Tolak karakter non-ASCII, spasi internal, tanda hubung, apostrof, angka, dan karakter kontrol.
- Jangan memakai `mb_strtolower` untuk kata ASCII; `strtolower` cukup dan lebih cepat.
- Simpan bentuk normalized; tampilkan apa adanya (sudah lowercase).

### 7.2 Validation order

1. Auth guest + CSRF + rate limit.
2. Parse JSON; validasi `turn_id`, `word`, `client_action_id`, room code.
3. Baca room/match tanpa lock untuk fast-fail (room tidak `playing`).
4. Buka transaction; lock room, lalu match; validasi membership dan status `playing`.
5. Pastikan `request_time < match.expires_at`; jika lewat, jalankan `expire_match` dan kembalikan `409 MATCH_EXPIRED`; kata tidak boleh diterima.
6. Cek `client_action_id` (idempotency): payload sama → duplicate state, payload berbeda → `409 ACTION_CONFLICT`.
7. Lock turn; pastikan `turn.id` milik match, `turn.status = active`, dan `turn.player_id` = pemain.
8. Jika `request_time < turn.created_at` atau `request_time < turn.ready_at`, kembalikan `409 TURN_NOT_STARTED` beserta `ready_at`/state; tidak ada kata/nyawa yang berubah.
9. Bandingkan `request_time` dengan `hard_deadline_at`: jika sudah lewat, selesaikan timeout (kurangi 1 nyawa; eliminasi hanya bila nyawa 0) di transaksi yang sama, lalu kembalikan `409 TURN_EXPIRED`.
10. Validasi format kata.
11. Cek prompt: `str_contains($word, $prompt)`.
12. Cek kamus bahasa room: `SELECT 1 FROM bp_dictionary WHERE word = ? AND language = ?`.
13. Cek belum dipakai: unique `(match_id, word)` (atau query).
14. Insert word; selesaikan turn; buat turn berikutnya dengan jadwal baru; update match/room; jika tersisa 1 pemain hidup, finish match dan update stats.
15. Commit; return state.

Jika langkah 10–13 gagal, rollback dan kembalikan error; deadline tidak diperpanjang. Kata invalid tidak boleh memperpanjang `bomb_deadline_at` dalam bentuk apa pun dan tidak mengurangi nyawa.

### 7.3 Dictionary lookup

- Server-side only. Kamus tidak dikirim ke browser.
- Prepared statement per kata dengan parameter `language` room; index `(language, word)` dan PK `(word, language)`.
- Untuk mencegah brute force kamus, rate limit submit dan invalid attempts.
- Jangan memakai `LIKE '%kata%'` untuk lookup; exact match.
- Untuk menghitung `word_count` prompt, lakukan saat build/seed, bukan saat runtime.

### 7.4 Prompt selection

- Prompt disimpan di `bp_prompts` per bahasa; hanya prompt dengan `language` room dan `is_active = 1` (yang saat build/evaluasi memenuhi `word_count >= 30` dan `common >= 8` pada bahasa tersebut) yang boleh dipilih.
- Engine memilih panjang 2 atau 3 huruf dengan bobot config 70/30 memakai `random_int()`, lalu memilih prompt aktif yang belum terpakai dengan `ORDER BY RAND() LIMIT 1`.
- Prompt tidak boleh sudah muncul di match yang sama (lihat §5.8 dan §11.6). Jika kombinasi panjang habis, coba semua prompt aktif belum terpakai; jika seluruhnya terpakai, fallback ke prompt aktif dengan `word_count` terbesar.
- Prompt lowercase 2–3 huruf; tampilkan uppercase di UI.
- Jika tidak ada prompt valid sama sekali, fallback terakhir engine adalah `'an'` (harus ada di kamus).

### 7.5 Timeout resolution

`resolveDueTurn($roomId, $now)` dipanggil pada setiap state poll dan aksi. `$now` adalah `REQUEST_TIME_FLOAT` yang sama untuk seluruh request.

```text
# fast path, read-only, no transaction
room = read room by code
if room.status != 'playing': return
match = read match by room.active_match_id
if !match or match.status != 'playing': return
if now >= match.expires_at: goto expire_match
turn = read current turn by match.current_turn_id
if !turn or turn.status != 'active': return
if now <= turn.hard_deadline_at: return

# slow path, serialized
begin
  room  = SELECT * FROM bp_rooms   WHERE id = ?  FOR UPDATE
  if room.status != 'playing': rollback; return
  match = SELECT * FROM bp_matches WHERE id = ?  FOR UPDATE
  if match.status != 'playing': rollback; return
  if now >= match.expires_at: goto expire_match
  turn  = SELECT * FROM bp_turns   WHERE id = match.current_turn_id FOR UPDATE
  if turn.status != 'active': rollback; return          # request lain sudah menyelesaikan
  if now <= turn.hard_deadline_at: rollback; return     # belum benar-benar due

  UPDATE bp_turns
     SET status = 'expired', resolution = 'timeout', resolved_at = :now
   WHERE id = :turn_id AND status = 'active'
  if affected_rows != 1: rollback; return               # idempotency guard

  participant = lock bp_match_players(match_id, turn.player_id)
  if participant.status != 'alive':                     # defensive: sudah tereliminasi
      createNextTurnLocked(...)                         # tanpa mengurangi nyawa
      bump state_version; commit; return

  new_lives = max(0, participant.lives_remaining - 1)
  if new_lives > 0:
      UPDATE bp_match_players SET lives_remaining = new_lives
        WHERE match_id = ? AND player_id = ? AND status = 'alive'
      createNextTurnLocked(next_alive_player,
        created_at = max(now, turn.created_at + 1ms), handoff = 0)  # jadwal baru
  else:
      UPDATE bp_match_players
         SET lives_remaining = 0, status = 'eliminated',
             placement = alive_count, eliminated_reason = 'timeout',
             eliminated_at = turn.bomb_deadline_at
       WHERE match_id = ? AND player_id = ? AND status = 'alive'
      UPDATE bp_room_players SET status = 'eliminated' ...
      UPDATE bp_matches SET alive_count = alive_count - 1
      if alive_count - 1 == 1:
          finishMatchLocked(last_alive_player)          # winner, placement 1, stats
      else:
          createNextTurnLocked(next_alive_player,
            created_at = max(now, turn.created_at + 1ms), handoff = 0)

  bump state_version
  commit
  return

expire_match:
  begin; lock room + match + current turn;
  if match.status == 'playing':
      if current turn still 'active':
          mark turn 'expired', resolution = 'match_end', resolved_at = now
      if alive players exist:
          rank alive by lives_remaining DESC, words_valid DESC, seat_no ASC
          rank 1 -> 'winner', placement = 1
          others -> 'eliminated', lives_remaining = 0, placement = 2..N, reason = 'timeout'
          mark match 'finished', winner_player_id = rank 1, finished_at = now
          update stats; mark room 'finished', expires_at = now + retention
      else:
          mark match/room 'abandoned' (fallback)
      bump state_version
  commit
```

Aturan:
- **Idempotent.** Setelah turn `expired`, request berikutnya tidak boleh mengurangi nyawa atau mengeliminasi pemain lagi. Guard `status = 'active'` pada UPDATE adalah sumber kebenaran, bukan pengecekan di PHP saja.
- **Satu timeout per transaksi, satu nyawa per timeout.** Turn berikutnya selalu dimulai pada `$now`, bukan `previous_deadline`. Ini mencegah pengurangan nyawa berantai ketika tab semua pemain ditutup dan baru dibuka 10 menit kemudian.
- **Tidak ada perpanjangan.** Poll, submit invalid, reconnect, atau refresh tidak mengubah `ready_at`, `bomb_deadline_at`, atau `hard_deadline_at`.
- **Tidak ada cron.** Jika tidak ada request sama sekali, tidak ada yang perlu diberi tahu. Match akan diselesaikan saat peserta kembali atau dibatalkan oleh `expires_at`.
- Jika dua request menyelesaikan timeout bersamaan, row lock pada `bp_rooms` dan guard `status` memastikan hanya satu yang menang dan nyawa hanya berkurang 1.
- Jika match sudah `finished` atau `abandoned`, jangan buat turn baru dan jangan ubah placement.
- Saat match kedaluwarsa, turn aktif dihentikan dengan `resolution = 'match_end'` agar tidak ada turn `active` yang menggantung tanpa match.
- Forfeit tidak melalui timeout: `lives_remaining` langsung 0, `status = 'eliminated'`, `eliminated_reason = 'left'`, dan `eliminated_at = $now`.

### 7.6 Finish match transaction

Dalam satu transaksi:
1. Set `bp_matches.status = 'finished'`, `winner_player_id`, `finished_at`.
2. Set pemenang `bp_match_players.status = 'winner'`, `placement = 1`.
3. Saat finish normal hanya ada 1 pemain `alive` (pemenang); tidak ada pemain `alive` lain yang perlu diubah. Jika finish dipicu keadaan darurat, pemain `alive` tersisa (jika ada) dipindahkan ke `eliminated` dengan placement berurutan sebelum pemenang ditetapkan, atau match ditandai `abandoned` tanpa winner jika aturan tidak dapat dipenuhi.
4. Update `bp_player_stats` untuk peserta finished yang memiliki `placement` (match abandoned dilewati):
   - `matches_played += 1`;
   - `wins += 1` untuk pemenang, `eliminations += 0`;
   - `eliminations += 1` hanya untuk peserta yang benar-benar tereliminasi/forfeit (bukan sekadar sempat kehilangan sebagian nyawa);
   - `words_valid +=` jumlah kata;
   - `best_placement = LEAST(COALESCE(best_placement, 255), :placement)`.
5. Set room `status = 'finished'`, `expires_at = now + 60 menit`.
6. Increment `state_version`.
7. Commit.

---

## 8. Polling Plan and Hosting Budget

### 8.1 Polling cadence

| State | Interval | Notes |
|---|---|---|
| Lobby `waiting` | 4000 ms | Backoff ke 8000 ms setelah 60 detik tanpa perubahan, 15000 ms setelah 3 menit. |
| Turn 1 countdown / Get Ready | mengikuti peran | Hanya saat `match.is_first_turn = true` dan waktu tersinkron < `ready_at`: UI mengunci input dan menghitung mundur; setelah `ready_at` otomatis fase menjawab tanpa poll tambahan. Server menolak submit sebelum `ready_at` dengan `409 TURN_NOT_STARTED`. |
| Current player | 2000 ms | Sinkronisasi deadline dan hasil submit/timeout; juga membawa `server_time` untuk resync. |
| Alive player waiting | 4000 ms | Turn 2+ langsung `answering` saat giliran tiba (`ready_at = created_at`); poll tetap membawa `server_time` untuk koreksi offset. |
| Spectator / eliminated | 12000 ms | Tidak perlu cepat; pemain tereliminasi tetap anggota room. |
| Finished | Stop | Kecuali user membuka result/rematch. |
| Tab hidden | Stop | Resume dengan immediate poll saat visible. |
| Error/offline | Backoff 5s → 10s → 30s | Stop setelah room 404/410. |

Server mengirim `next_poll_ms`; client memakai nilai itu dengan clamp minimum 1000 ms dan maksimum 30000 ms. Perubahan tuning bisa dilakukan di server tanpa deploy JS.

### 8.2 Client polling rules

- Gunakan satu timer (`setTimeout`), bukan `setInterval`, agar request tidak menumpuk.
- Gunakan `AbortController` untuk membatalkan request saat leave/unmount.
- Jangan poll jika `document.visibilityState === 'hidden'`.
- Jangan poll jika `navigator.onLine === false`.
- Saat visible/online, lakukan immediate poll lalu jadwalkan berikutnya.
- Jika response `unchanged`, tetap update `server_time` dan jadwalkan poll berikutnya.
- Jika `429`, hormati `retry_after` (minimal 1 detik).
- Jika `401`, buka nickname modal dan hentikan polling sampai identity tersedia.
- Jika `404`/`410`, hentikan polling dan tampilkan pesan room berakhir.
- Jangan poll dari result modal yang sudah final; cukup satu poll untuk memastikan hasil.

### 8.3 Budget calculation

Rumus perkiraan poll per match (`D` = durasi detik, `N` = pemain, `S` = spectator eksternal):

```text
poll_current    = D / 2
poll_waiting    = (N - 1) × D / 4
poll_spectator  = S × D / 12
poll_actions    = jumlah_turn × 2.3        # submit + retry invalid + state
poll_page       = (N + S) × 20 + (N + S) × 5  # load pertama (uncached) + re-entry
total           ≈ poll_current + poll_waiting + poll_spectator + poll_actions + poll_page
```

| Skenario | Durasi | Current | Waiting | Spectator | Aksi | Page | Total | Match per 30k hits/hari |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| 4 pemain | 6 menit | 180 | 270 | 0 | 70 | 100 | ~620 | ~48 |
| 8 pemain | 6 menit | 180 | 630 | 0 | 90 | 200 | ~1.100 | ~27 |
| 8 pemain | 12 menit | 360 | 1.260 | 0 | 185 | 200 | ~2.005 | ~15 |
| 4 pemain + 8 spectator | 6 menit | 180 | 270 | 240 | 70 | 300 | ~1.060 | ~28 |
| Lobby 4 pemain idle (30 menit, dengan backoff) | 30 menit | — | — | — | — | 100 | ~650 | — |

Catatan:
- 30.000 hits/hari adalah 50.000 hits dikurangi reserve 40% untuk halaman lain, aset, dan traffic non-Bomb Party.
- Lobby tanpa backoff akan memakan ~1.800 poll per 30 menit untuk 4 pemain; backoff memotong poll menjadi ~550 (ditambah ~100 page load menjadi ~650). Karena itu backoff lobby wajib.
- Aset statis (HTML, CSS, JS, font, gambar) dihitung sebagai hits saat pertama dimuat. Browser caching mengurangi load berikutnya, tetapi revalidasi 304 tetap dihitung. `poll_page` mengasumsikan ~20 hit load pertama dan ~5 hit re-entry per pemain/spectator.
- Angka match adalah batas atas konservatif; match nyata sering lebih pendek.
- **Kuota vs concurrency:** 5 room 4 pemain yang penuh terus-menerus menghasilkan ~31.000 hits/jam (5 × 10 match/jam × ~620 hits), yaitu seluruh reserve harian dalam satu jam. Dua room 8 pemain bahkan menghasilkan ~22.000 hits/jam. Karena itu cap peluncuran adalah **2 room**, dan kenaikan ke 5 hanya setelah pengukuran menunjukkan traffic nyata jauh di bawah kapasitas. Cap concurrency bukan izin untuk pemakaian terus-menerus; jika dua room 8 pemain terisi terus-menerus, operator harus menutup room baru atau mematikan flag sebelum reserve habis.
- **Entry process:** room 8 pemain tanpa spectator ≈ `0,5 + 7/4 = 2,25 request/detik`. Dua room serentak ≈ 4,5 request/detik; lima room (setelah cap dinaikkan) ≈ 11 request/detik. Dengan request 30–100 ms, concurrency sekitar 0,2–1,1 entry process; aman untuk batas hosting, tetapi tetap dipantau.
- **Koneksi MySQL:** 11 request/detik × durasi koneksi ~50 ms ≈ 0,6 koneksi serentak, jauh di bawah `max_connections` (~10). Hindari query lambat dan jangan menahan transaksi saat parsing/validasi mahal.
- **Yang menjadi batas utama adalah volume hits harian**, bukan concurrency. `max_active_rooms` membatasi risiko entry process, bukan kuota harian.

### 8.4 Operational caps (config aktual — PUBLIC)

```php
// config/bomb_party.php (ringkas; nilai aktual lihat file)
return [
    'enabled' => true,
    'controlled_test' => [
        'enabled' => false,
        'player_ids' => [],
        'expires_at' => null,
        'max_active_rooms' => 1,
        'max_players_per_room' => 2,
    ],
    'limits' => [
        'max_active_rooms' => 2,
        'max_players_per_room' => 8,
        'min_players_to_start' => 2,
        'max_spectators_per_room' => 8,
    ],
    'lives' => ['default' => 3],
    // poll: current 2000, waiting 4000, lobby 4000,
    // lobby_backoff_ms [8000, 15000], spectator 12000, result 8000
    // timer: handoff_ms 0, countdown_ms 5000, fuse 15000–28000, grace 500
    // lexicon: min_prompt_word_count 30, min_prompt_common_words 8,
    //          prompt_lengths [2, 3], prompt_mix_percent [70, 30]
];
```

- `enabled = true` berarti mode **PUBLIC** tanpa allowlist; `controlled_test.enabled = false` menjaga blok QA tetap tertutup. Page controller dan API controller tetap memeriksa akses, cookie guest, CSRF, otorisasi, dan rate limit.
- `max_active_rooms` dihitung dari `bp_rooms.status IN ('waiting','playing')`; create ditolak `503` jika penuh. Nilai peluncuran 2; jangan naikkan ke 5 tanpa pengukuran hits dan entry process.
- `max_match_seconds` (default 3600 / 60 menit) adalah batas absolut untuk mencegah match menggantung dan menghabiskan hits; saat tercapai, pemain `alive` diperingkat dan match selesai dengan winner (bukan `abandoned`).
- `lexicon_max_words` adalah guard build-time, bukan runtime; nilainya tidak memengaruhi query.
- `handoff_ms` wajib `0`: turn setelah turn pertama langsung masuk fase menjawab. Countdown hanya diberikan pada turn 1 (`ready_at = created_at + countdown_ms`).
- Invariant yang harus divalidasi saat startup: `handoff_ms === 0`, `countdown_ms >= 0`, `fuse_min_ms > 0`, `fuse_max_ms >= fuse_min_ms`, `network_grace_ms >= 0`, `lives.default` 1–10, `2 <= min_players_to_start <= max_players_per_room <= 8`, dan threshold prompt non-negatif. Jika dilanggar, fail fast di environment non-production.
- Semua nilai dapat diubah tanpa migrasi, tetapi perubahan hanya berlaku untuk turn/match baru karena jadwal yang sudah ada memakai snapshot tersimpan.

### 8.4.1 Controlled production test access (nonaktif; retained for QA)

Bomb Party sekarang **PUBLIC**: tracked `config/bomb_party.php` memakai
`enabled => true`, `controlled_test.enabled => false`, dan row game
`games.is_active = 1` (`is_featured = 1`, `sort_order = 7`). Tidak ada
allowlist yang membatasi akses publik.

Blok `controlled_test` tetap tersedia di kode untuk QA terbatas, tetapi
nonaktif. Dalam mode publik saat ini (`enabled => true`), halaman
`GET /games/bomb-party/play` dapat diakses semua tamu dengan cookie guest valid
dan row game `bomb-party` aktif/featured sehingga tampil di katalog/detail.
Jika suatu saat server memakai `config/bomb_party.local.php` untuk pengujian
terkontrol (dan menonaktifkan public `enabled` secara bersamaan), kontraknya:

- `controlled_test.enabled = true`; public `enabled` harus `false`;
- tepat dua `player_id` unik dan positif;
- `expires_at` wajib dengan format UTC `YYYY-MM-DDTHH:MM:SSZ`;
- `max_active_rooms = 1` dan `max_players_per_room = 2`;
- `controlled_test` tidak boleh aktif bersamaan dengan public `enabled = true`.

Dalam mode terkontrol itu, halaman dan API tetap memerlukan cookie guest
`HttpOnly` yang valid dan hasil resolusi `PlayerIdentity::current()`, dan akses
dibatasi pada allowlist sampai expiry. Nickname, query parameter, dan body
request tidak pernah menjadi sumber otorisasi.

Runtime `max_active_rooms` di-enforce di dalam transaksi pembuatan room.
Count dan insert diserialisasi dengan lock pada row game Bomb Party agar dua
request bersamaan tidak sama-sama melewati batas. Respons cap adalah HTTP 503
`ROOM_CAP_REACHED`.

Shutdown pengujian terkontrol dilakukan dengan menghapus override,
menonaktifkan controlled block, atau menunggu expiry. Mode publik tetap
berjalan lewat `enabled => true`. Override controlled_test adalah alat QA
sementara, bukan mekanisme aktivasi publik.

### 8.5 What happens when hosting limits are near

Tidak ada API resmi untuk membaca sisa hits. Strategi:

1. Pantau statistik hosting dan error log setelah deploy.
2. Turunkan `max_active_rooms` atau naikkan interval polling jika hits tinggi.
3. Matikan feature flag sementara jika entry process failure muncul.
4. Jangan menambah mekanisme polling baru di luar Bomb Party.
5. Jika multiplayer ingin skala lebih besar, rekomendasikan upgrade hosting atau arsitektur realtime terpisah (di luar constraint InfinityFree free tier).

---

## 9. Security and Abuse Prevention

### 9.1 Identity and authorization

- Guest identity diverifikasi dari cookie `HttpOnly` `pg_guest_token`; jangan menerima `player_id` dari body.
- Hanya host yang boleh `start`, `close`, `rematch`, dan `kick`.
- Hanya pemain yang sedang mendapat giliran yang boleh submit kata.
- Spectator dan pemain tereliminasi tidak boleh submit.
- Pemain hanya boleh berada di satu room aktif; enforce di backend, bukan hanya UI.
- Jika cookie hilang, identitas guest tidak dapat dipulihkan. Pemain dapat masuk sebagai spectator atau pemain baru di lobby; jelaskan keterbatasan ini di UI.

### 9.2 CSRF and request validation

- Semua `POST` wajib CSRF token yang valid.
- `GET state` tidak mengubah state (kecuali lazy timeout/expiry; ini tetap server-side dan tidak dapat dipicu lintas-origin karena cookie `SameSite=Lax` dan tidak ada CORS).
- Validasi `Content-Type: application/json`, body maksimum 4 KB, dan JSON shape.
- Validasi `code` `^\d{6}$`, `turn_id` integer positif, `client_action_id` `^[a-f0-9]{32}$`, `word` `^[a-z]{3,32}$`.
- Jangan pernah memasukkan input mentah ke SQL; gunakan prepared statements.
- Jangan pernah menampilkan error SQL/stack trace ke client.
- Semua output nickname/kata di-escape atau memakai `textContent`.

### 9.3 Rate limits

| Action | Limit | Scope |
|---|---|---|
| Create room | 3 / menit | player + IP |
| Join room | 10 / menit | IP |
| State poll | 1 / detik | player + room |
| Submit word | 1 / detik, 30 / menit | player + room |
| Start/close/rematch | 5 / menit | player + room |
| Invalid word attempts | Ikut submit; bisa ditambah lockout 10 berturut-turut | player + room |

Implementasi:
- Untuk action yang jarang, reuse pola file-based sliding window yang sudah ada di `ScoreApiController`.
- Untuk state poll, gunakan guard ringan di PHP session (`last_state_poll_at`) atau file limiter; jangan menulis ke database setiap poll.
- Rate limit tidak boleh menghalangi retry jaringan yang sah; gunakan `retry_after` yang jelas.
- Rate limit submit juga berfungsi mencegah brute-force kamus.

### 9.4 Room code and enumeration

- 6 digit numerik memiliki 900.000 kemungkinan; room aktif hanya sedikit.
- Join rate limit 10/menit per IP membuat enumerasi tidak praktis.
- Kode bukan rahasia kriptografis; jangan gunakan sebagai autentikasi. Pemain tetap harus punya guest identity.
- Daftar room `waiting` publik memang tersedia untuk tamu dengan guest identity; jangan membocorkan detail room `playing`/`finished` atau status internal di luar field ringkas daftar (kode, bahasa, jumlah pemain, status). Response `404` tetap generik untuk kode tidak ditemukan.

### 9.5 Gameplay integrity

- Timer, prompt, giliran, dan hasil ditentukan server.
- Client tidak boleh mengirim skor, placement, alive count, atau deadline.
- Kata divalidasi di server; kamus tidak dikirim ke client.
- Kata yang sudah dipakai dicek dengan unique constraint, bukan hanya query.
- Timeout diselesaikan di server; client hanya menampilkan.
- Idempotency key mencegah double-submit saat retry jaringan.
- Rate limit dan batas durasi match mengurangi spam dan penyalahgunaan.

### 9.6 XSS, SQL injection, and output

- Nickname sudah divalidasi `PlayerIdentity::validateNickname()`; tetap escape saat render.
- Kata hanya `[a-z]`; tetap gunakan `textContent`/`e()`.
- Semua query memakai PDO prepared statements dengan `ATTR_EMULATE_PREPARES => false`.
- Jangan menyimpan HTML di database.
- Jangan menampilkan token, hash, IP, atau user-agent di response publik.

### 9.7 Logging and privacy

- Log error server-side dengan room code, player id, turn id; jangan log token/cookie.
- Jangan log kamus penuh atau payload besar.
- Room code dan nickname adalah data yang terlihat oleh peserta room; jangan tampilkan di halaman publik.
- Halaman play/room diberi `noindex` dan tidak masuk sitemap.

### 9.8 Optional admin moderation

Jika diperlukan setelah MVP:
- Admin dapat melihat room aktif (code, status, jumlah pemain, last activity).
- Admin dapat force-close room dengan alasan.
- Setiap force-close dicatat di `admin_audit_logs`.
- Jangan menambahkan fitur ini jika belum ada kebutuhan operasional.

---

## 10. UI/UX Plan

### 10.1 Routes and views

- `GET /games/bomb-party` — game detail (existing catalog flow, tambah row game).
- `GET /games/bomb-party/play` — halaman multiplayer; opsional `?room=482913`.
- `views/games/bomb-party.php` — view utama.
- Partial opsional:
  - `views/games/bomb-party/lobby.php`
  - `views/games/bomb-party/room.php`
  - `views/games/bomb-party/result.php`
- `public/assets/games/bomb-party/game.js` — entry point.
- `public/assets/games/bomb-party/bomb-party-client.js` — API + polling.
- `public/assets/games/bomb-party/bomb-party-view.js` — render DOM.
- `public/assets/games/bomb-party/bomb-audio.js` — Web Audio.
- `public/assets/games/bomb-party/game.css` — scoped styles.

### 10.2 Lobby

- Hero singkat: "Bomb Party — susun kata, jangan sampai bom meledak."
- Pilihan bahasa room (`Indonesian`/`English`) untuk create room.
- Dua aksi utama:
  - **Create Room** (jika belum di room).
  - **Join Room** dengan input 6 digit dan tombol Join.
- Daftar room `waiting` publik yang dapat di-join (polling 20 detik; berhenti saat tab hidden atau pemain sudah di room).
- Setelah create/join:
  - tampilkan kode besar + tombol Copy Code / Copy Link;
  - daftar pemain dengan host badge, seat color, status;
  - tombol Start (host, disabled jika <2 pemain);
  - tombol Leave;
  - status "Waiting for players...";
  - polling 4 detik.
- Jika room penuh/berjalan, tampilkan "You are spectating" dan daftar pemain.
- Tampilkan pesan jelas jika room code tidak ditemukan, room penuh, atau room sudah selesai.

### 10.3 Arena

- Header: room code, status, alive count, mute, leave.
- Bomb visual: fuse, spark, pulse; timer text; prompt besar.
- Prompt display: uppercase, letter-spacing, high contrast.
- Input kata:
  - hanya aktif saat giliran pemain;
  - placeholder "Your turn — type a word containing NG";
  - Enter submit; tombol Submit;
  - disable saat request in-flight;
  - error inline di bawah input, tidak menutup arena.
- Players panel:
  - nickname, seat color, status alive/eliminated/spectator, words count;
  - highlight current player;
  - eliminated players desaturated + "Spectator".
- Word history: 10–20 kata terakhir, nickname, animasi pop saat masuk.
- Status messages:
  - "Bima's turn starts in 5..." (countdown turn 1 dari `ready_at`; turn 2+ langsung fase menjawab, tidak ada aktivasi oleh poll)
  - "Your turn! The bomb is ticking."
  - "Bima is thinking..."
  - "Bima was eliminated. You are now spectating."
- Result modal:
  - winner, placements, words count, duration;
  - host: Rematch / Close Room;
  - others: Leave / Back to Lobby;
  - focus trap; Escape closes only if allowed.

### 10.4 Responsive and mobile

- Layout satu kolom di mobile; dua kolom di desktop (arena + players).
- Bomb dan prompt tetap terlihat tanpa scroll berlebihan.
- Input kata berada di atas keyboard mobile; gunakan `scrollIntoView` saat fokus.
- Touch target minimal 44×44 px.
- Tidak ada horizontal overflow pada 320/390/820/1440 px.
- Gunakan `dvh`/`svh` dengan fallback; hindari layout shift.
- Jangan memaksa fullscreen; opsional seperti game lain.

### 10.5 Animation and audio

- GSAP untuk timeline transisi lobby → arena, bomb intro, elimination, winner.
- CSS transitions untuk hover/focus, word pop, status change.
- Bomb pulse menggunakan `transform`/`opacity`, bukan animasi layout.
- Reduced motion:
  - matikan shake, confetti, pulse berlebihan;
  - timer tetap berjalan dan tetap terbaca.
- Audio:
  - ticking, explosion, word accepted, elimination, victory;
  - Web Audio disintesis lokal; tidak perlu file audio besar;
  - unlock setelah gesture pertama;
  - mute persisted (`pg_audio_muted`), tombol Sound On/Off;
  - jangan memutar audio saat tab hidden.

### 10.6 Accessibility

- Semantic HTML: `<main>`, `<section>`, `<form>`, `<label>`, `<button>`.
- `aria-live="polite"` untuk perubahan giliran dan prompt.
- Timer: teks yang dapat dibaca; jangan announce setiap detik. Announce di 10s/5s/3s/2s/1s atau saat bomb meledak.
- Fokus otomatis ke input hanya saat giliran pemain; jangan mencuri fokus saat spectator.
- Status alive/eliminated jangan hanya warna; gunakan ikon + teks.
- Kontras teks minimal WCAG AA.
- Keyboard: Enter submit, Tab navigasi, Escape menutup modal.
- `prefers-reduced-motion` dihormati.

### 10.7 Empty/error states

- Belum ada room: tampilkan create/join.
- Room code invalid: inline error.
- Room penuh: offer spectator.
- Koneksi terputus: "Reconnecting..." + retry backoff.
- Identity hilang: nickname modal, lalu retry.
- Room ditutup/expired: pesan jelas + tombol Back to Lobby.
- Match abandoned: result "Match ended without a winner."
- Server error: pesan aman, tombol Retry; jangan tampilkan stack trace.

---

## 11. Bilingual Dictionary and Prompt Strategy (Indonesian and English)

### 11.1 Requirements

- Kata yang umum dan dapat diketik pemain, terpisah per bahasa (`id`, `en`).
- Bahasa room menentukan kamus dan prompt yang dipakai; tidak ada fallback diam-diam antar bahasa.
- Tidak membocorkan kamus ke client.
- Ukuran cukup besar untuk prompt 2–3 huruf, tetapi tidak membebani database/import.
- Lisensi jelas dan aman untuk dipublikasikan di repository.
- Tidak mengandung nama diri, singkatan, kata dengan spasi/tanda hubung, atau karakter non-ASCII.
- Bisa diperbarui tanpa mengubah kode engine.
- Jumlah saat ini: Indonesian 134,025 kata / 18,252 prompt / 2,239 aktif; English 67,951 kata / 200 prompt / 200 aktif.

### 11.2 Verified source: Hunspell `id_ID`

**Provenance**

| Item | Finding |
|---|---|
| Proyek kanonik | `https://kilabit.info/project/hunspell-id/` (M. Shulhan). Halaman resmi tidak dapat diakses saat verifikasi; verifikasi memakai mirror GitHub dan metadata distributor. |
| Code/issue home | `https://github.com/shuLhan/hunspell-id` |
| Distributor | LibreOffice `dictionaries/id` (`id_ID.dic`, `id_ID.aff`, `LICENSE-dict`), Debian `hunspell-id` (main), Arch AUR, Solus. |
| Header `.aff` | `SPDX-FileCopyrightText: 2022 hunspell-id Authors` + `SPDX-License-Identifier: LGPL-3.0-only`. |
| Komentar `.aff` | Menyebut rilis GPL 30 Januari 2004 dan 30 Juni 2014 oleh Benitius Brevoort, dengan tautan GPL. |
| Header `.dic` | **Tidak ada header lisensi sama sekali**; baris pertama hanya jumlah entri (`46905`). |
| Metadata repo | `.reuse/dep5`: `id_ID.dic` → `LGPL-3.0-only`; thesaurus `th_id_ID_v2.dat` → `LGPL-2.1-only` (terpisah, tidak dipakai). |
| LibreOffice | `id/LICENSE-dict` = LGPL-3.0; `Dictionary_id.mk` mendistribusikan `.dic`, `.aff`, dan license. |
| Debian | Wordlist mengikuti LGPL asli; `.dic` diperbarui terhadap KBBI edisi ke-3; menyertakan klausul BSD myspell/Geoff Kuenning. |

**Isi file (diukur saat verifikasi)**

- 46.905 entri; 43.294 lolos filter dasar (42.906 unik setelah dedupe).
- **Root-only.** Bentuk turunan umum tidak ada: `makanan`, `bermain`, `permainan`, `membaca`, `pekerjaan`, `kebersihan`, `pembaca`, `penulis`, `kendaraan` semuanya absen; hanya `makan`, `main`, `baca`, `kerja`, `bersih` yang ada.
- 9.738 entri memakai flag afiks; 3.021 diawali huruf kapital; 830 mengandung spasi; 10.618 mengandung tanda baca.
- `.aff`: 161 grup afiks (86 prefix, 75 suffix), 376 baris aturan, semua cross-product, `FLAG long`, `CIRCUMFIX A1`, `NEEDAFFIX A2`.
- `.aff` mendeklarasikan `SET ISO8859-1`, sementara berkas berisi UTF-8. Hanya satu baris non-ASCII (singkatan `UUD` dengan tanda kutip dan angka), sehingga tidak material setelah filter. Builder harus membaca berkas sebagai UTF-8 dan tidak mengikuti deklarasi `SET` yang salah.

**Assessment**

- Distribusi ulang **diizinkan** baik di bawah LGPL-3.0-only maupun GPL-2.0-or-later: cukup sertakan teks lisensi, copyright notice, sumber, dan catatan perubahan. Tindakan membundel bukan risiko utama.
- Ambiguitas yang tersisa: (a) komentar `.aff` menyebut GPL sementara header SPDX menyebut LGPL-3.0-only; (b) provenance `.dic` dari KBBI edisi ke-3 tidak memiliki izin redistribusi eksplisit. Daftar kata telanjang umumnya tidak dilindungi hak cipta, tetapi hal ini tidak dapat dibuktikan dari repository.
- Tidak ada preseden penarikan dari Debian atau LibreOffice. Risiko praktis rendah, tetapi ini bukan izin hukum.

### 11.3 Decision: conditional approval

**Hunspell `id_ID` disetujui untuk 4.9a dengan kewajiban berikut. 4.9a tidak boleh dianggap selesai tanpa semua artefak ini.**

1. Simpan `.dic` dan `.aff` **tanpa modifikasi** di `database/data/bomb-party/hunspell-id/` (di dalam area yang sudah diblokir dari web oleh `database/.htaccess`; jangan menyalinnya ke `public/`).
2. Sertakan di folder yang sama:
   - `COPYING` (LGPL-3.0);
   - `NOTICE.md`: URL upstream, commit SHA, tanggal pengambilan, SHA-256 `id_ID.dic`/`id_ID.aff`, copyright holder, lisensi yang dideklarasikan (`LGPL-3.0-only`), kutipan komentar GPL 2004/2014, dan catatan provenance KBBI;
   - `CHANGES.md`: daftar transformasi (strip flag, ekspansi afiks, lowercase, filter regex, buang kapital/spasi/tanda baca, dedupe, sort) dan tanggal.
3. Seed turunan `bomb_party_dictionary_001.sql` + `bomb_party_dictionary_002.sql` (dan prompt `bomb_party_prompts_001.sql`) adalah **versi modifikasi** dari `.dic`, sehingga didistribusikan sebagai **LGPL-3.0-only** dengan notice dan change statement yang sama. Ini file data terpisah dari kode aplikasi (mere aggregation); kode engine hanya membaca data, tidak menyalin isi kamus.
4. Jangan menyertakan definisi, contoh kalimat, atau prosa KBBI. Hanya headword satu kata yang lolos filter.
5. Importer harus **source-agnostic**: `tools/build-bomb-party-lexicon.php` menerima salah satu input: (a) pasangan Hunspell `.aff`/`.dic` untuk diekspansi, atau (b) file kata-per-baris yang sudah final. Mengganti sumber berarti mengganti input, bukan kode atau skema.
6. Status publik: `bomb_party.enabled = true` (PUBLIC tanpa allowlist), `controlled_test.enabled = false`. Jika ada keberatan hak, hapus data pack dan re-seed dari sumber lain tanpa menyentuh engine.
7. Cantumkan kredit di `NOTICE.md` dan di credits halaman Bomb Party: "Kamus: hunspell-id (LGPL-3.0)".

**Fallback:** jika approval ini tidak diterima, 4.9a tetap dapat berjalan dengan **root-only lexicon** (42.906 kata) plus daftar tambahan kecil kata turunan umum yang ditulis proyek. Game tetap playable, tetapi lebih banyak jawaban wajar ditolak.

### 11.4 Affix expansion (required for gameplay quality)

Karena `.dic` root-only, tanpa ekspansi pemain akan ditolak saat mengetik `makanan` atau `bermain`. Itu adalah hal paling wajar yang diketik pemain, sehingga ekspansi adalah bagian wajib 4.9a, bukan enhancement opsional.

**English (`en`) source:** English Speller Database (ESDB, formerly SCOWLv2), <https://github.com/en-wl/wordlist>, copyright 2000–2026 Kevin Atkinson, MIT-like permission notice di `database/data/bomb-party/en/esdb/COPYING`; sebagian besar sumber berasal dari Public Domain (12dicts, ENABLE2K). Builder `tools/build-english-dictionary.php` menghasilkan 67,951 kata (`bomb_party_dictionary_en_001.sql`) dan `tools/build-english-prompts.php` menghasilkan 200 prompt (140 dua huruf, 60 tiga huruf; `bomb_party_prompts_en_001.sql`). Filter sama: 3–32 huruf lowercase, tanpa singkatan/nama diri/karakter non-ASCII.

`tools/build-bomb-party-lexicon.php` harus:

1. Baca `.dic`/`.aff` sebagai UTF-8, abaikan `SET ISO8859-1` yang tidak cocok, lalu parse `.aff` minimal: `FLAG long`, `CIRCUMFIX`, `NEEDAFFIX`, `PFX`/`SFX` (header `cross_product`, aturan `strip`, `add`, `condition`, continuation flags).
2. Terapkan aturan ke setiap root yang memiliki flag terkait; dukung satu prefix + satu suffix (cross-product) dan rantai kontinuasi maksimum 2 langkah.
3. Hormati `CIRCUMFIX` (prefix dan suffix harus berpasangan), `NEEDAFFIX` (root tanpa afiks bukan kata), serta buang entri `ONLYINCOMPOUND` dan `FORBIDDENWORD`.
4. Filter hasil: lowercase, `^[a-z]{3,32}$`, buang bentuk dengan spasi, tanda baca, atau digit.
5. Batasi output dengan `lexicon_max_words` (default 400.000) dan laporkan jumlah per aturan. Jika melebihi, kurangi kedalaman ekspansi sebelum menaikkan cap.
6. Hasilkan SQL seed dalam batch ≤ 500 baris dan file chunk ≤ 2 MB (batas `max_allowed_packet` dan batas file 10 MB). Jangan membuat satu file SQL besar.
7. Hitung `word_count` prompt dalam PHP saat build (bukan `LIKE '%xx%'` di SQL), lalu emit chunk `prompts/bomb_party_prompts_001.sql` (`id`) dan `prompts/bomb_party_prompts_en_001.sql` (`en`).

**Acceptance test wajib.** Daftar kata turunan umum berikut harus diterima setelah build:

`makanan`, `minuman`, `mainan`, `bacaan`, `tulisan`, `penulis`, `pembaca`, `pelajaran`, `pekerjaan`, `kebersihan`, `kebaikan`, `kendaraan`, `permainan`, `bermain`, `membaca`, `menulis`, `berjalan`, `terbuka`, `dimakan`, `pemain`.

**Feasibility check (di luar repo, bukan kode produksi):** parser aturan yang sama menghasilkan semua 20 kata, misalnya `makan` + `a0`, `baik` + `Ka` + `K1`, `lajar` (NEEDAFFIX) + `Pa` + `P1`, dan `main` + `Ra` + `R1`. Kandidat `^[a-z]{3,32}$` sekitar 192.000 sebelum dedupe, di bawah cap 400.000. Builder produksi wajib mereproduksi hasil ini dan melaporkan jumlah final setelah dedupe.

Jika expander tidak dapat memenuhi daftar ini secara konsisten, jangan rilis kamus hasil ekspansi; gunakan fallback root-only + daftar tambahan.

### 11.5 Rejected alternatives

| Source | License | Why rejected |
|---|---|---|
| Sastrawi / Kateglo `kata-dasar` | MIT code; **CC-BY-NC-SA 3.0** data | Non-commercial + share-alike; tidak cocok untuk repository publik. |
| KBBI scrape / SQL dump | Tidak ada lisensi | Tidak dapat didistribusikan. |
| wordfreq `id` | Apache code; data **CC-BY-SA 4.0** | Lisensi jelas, tetapi vocabulary didominasi subtitle/media sosial: slang, nama, kata asing. Perlu filter berat dan tetap share-alike. |
| Daftar manual proyek | Milik proyek | Terlalu kecil untuk cakupan prompt dan mahal dirawat. |

### 11.6 Prompt generation

- Prompt 2 huruf lebih mudah; 3 huruf lebih menantang.
- Gunakan campuran 70% prompt 2 huruf, 30% prompt 3 huruf.
- Minimal 30 kata valid tersedia per prompt **dan** minimal 8 di antaranya kata umum (`is_common = 1`); idealnya 50+.
- Contoh prompt: `an`, `er`, `in`, `ng`, `ka`, `me`, `pe`, `se`, `ti`, `or`, `ma`, `la`, `ri`, `ta`, `un`, `kan`, `per`, `ber`.
- Jangan memakai prompt yang hanya punya kata langka.
- Jangan memakai prompt yang sudah muncul di match yang sama; query prompt dari `bp_turns` (maksimum ~30 baris) dan exclude saat memilih.
- Simpan prompt lowercase; tampilkan uppercase.
- Validasi `str_contains($word, $prompt)`; prompt harus contiguous substring, bukan subsequence.
- `word_count` dihitung saat build lexicon, bukan saat runtime.

### 11.7 Word uniqueness

- Kata unik per match, bukan per turn.
- Jika prompt yang sama muncul lagi, kata yang sudah dipakai tetap ditolak.
- Normalisasi lowercase sebelum unique check.
- Tampilkan pesan "Kata ini sudah dipakai di match ini."

### 11.8 Profanity/blocklist

- Kata yang diterima akan ditampilkan di history dan bisa dilihat semua pemain.
- Rekomendasi: blokir daftar kecil kata kasar/slur yang jelas, bukan seluruh kategori.
- Blocklist disimpan sebagai config/seed, bukan hardcode di JS.
- Jika blocklist diterapkan saat build, hitung ulang `word_count` setelah pemblokiran; jika diterapkan saat runtime, pastikan setiap prompt tetap memiliki minimal 30 kata valid dan 8 kata umum yang tidak diblokir.
- Jangan menampilkan alasan "kata kasar" secara detail jika tidak perlu; gunakan "Kata tidak tersedia."
- Keputusan ini perlu persetujuan produk.

---

## 12. Implementation Plan (Phase 4.9a–4.9d)

### 4.9a — Foundation: schema, dictionary, prompts, feature flag

Deliverables:
- Migration additive `bp_*` tables.
- Data pack `database/data/bomb-party/hunspell-id/` berisi `.dic`, `.aff`, `COPYING`, `NOTICE.md`, `CHANGES.md`.
- `tools/build-bomb-party-lexicon.php`: importer source-agnostic + ekspansi afiks + filter + emit SQL per chunk.
- `bp_dictionary` seed hasil build (root + bentuk turunan) dengan license notice; Indonesian 134,025 kata dan English 67,951 kata tersimpan per `language`.
- `bp_prompts` seed Indonesian 18,252 prompt (2,239 aktif) dan English 200 prompt (200 aktif) dengan `word_count` per bahasa.
- `BombPartyDictionary` helper (normalize, validate, lookup dengan parameter `language`).
- Config `bomb_party` dengan feature flag, caps, dan invariant check.
- Unit checks untuk normalisasi, prompt containment, lookup per bahasa, prompt count, dan daftar acceptance kata turunan.
- Step historis 4.9a dimulai dengan flag `false`; status terkini PUBLIC (`enabled => true`, `controlled_test.enabled => false`).

Exit criteria:
- Migration berhasil di local dan rollback aman (drop tabel baru) pada database uji.
- Build lexicon melaporkan jumlah kata akhir dan jumlah per aturan; output ≤ `lexicon_max_words`.
- Acceptance test §11.4 lulus; tidak ada karakter invalid.
- Prompt aktif memiliki minimal 30 kata valid dan 8 kata umum (`bp_prompts.is_active = 1` hanya untuk yang memenuhi kriteria ini).
- Seed terpecah menjadi chunk ≤ 2 MB. Seed Indonesian (`dictionary_001`, `dictionary_002`, `prompts_001`) memakai `ON DUPLICATE KEY UPDATE` sehingga dapat di-refresh/diimpor ulang; seed English (`dictionary_en_001`, `prompts_en_001`) memakai `INSERT INTO` biasa sehingga diimpor satu kali saat data `en` belum ada dan tidak boleh diimpor ulang tanpa rekonsiliasi.
- `NOTICE.md` dan `CHANGES.md` ada dan menyebut lisensi LGPL-3.0-only.
- Tidak ada perubahan pada tabel existing.

### 4.9b — Room lifecycle and lobby

Deliverables:
- `BombPartyController::play()` + view lobby.
- Perubahan generik `GameController::play()` untuk key `view` dan pengecualian `engine = multiplayer`.
- Seed game row `bomb-party` (kategori `Party`; status terkini `is_active = 1`, `is_featured = 1`, `sort_order = 7`) + `games/bomb-party/index.php`.
- Route API `/api/bomb-party/*` di `routes/web.php`.
- `BombPartyApiController` endpoints create/join/state/leave.
- `BombPartyRoomModel` + room code generation + cleanup.
- Guest identity + CSRF + rate limit.
- Lobby polling dengan visibility/backoff.
- Tests: create, join, duplicate join, full room, spectator, leave, host transfer, expired code.

Exit criteria:
- 2–8 pemain dapat create/join/leave dari dua browser/incognito.
- Room code 6 digit unik; join invalid code 404; full room spectator.
- Poll berhenti saat tab hidden dan match selesai.
- Tidak ada error PHP/JS di console.

### 4.9c — Match engine and arena

Deliverables:
- `start`, `word`, `timeout`, `finish`, `stats` transaction.
- Penjadwalan turn saat dibuat (`created_at`, `ready_at`, `fuse_ms`, `bomb_deadline_at`, `hard_deadline_at`); tidak ada aktivasi berbasis poll.
- Lazy timeout resolution oleh request peserta mana pun, idempotent, satu eliminasi per transaksi.
- Word validation (format, prompt, dictionary, uniqueness, idempotency) dengan `request_time` dari `REQUEST_TIME_FLOAT`.
- Arena view: bomb, prompt, input, players, word history, spectator state, countdown dari `server_time`.
- Result modal + basic rematch/close.
- Tests: valid/invalid word, duplicate word, wrong turn, timeout, elimination, winner, placement, stats, no-poll timeout, concurrent timeout.

Exit criteria:
- 2–8 pemain dapat menyelesaikan match sampai satu pemenang.
- Jadwal turn tidak berubah oleh poll, submit invalid, refresh, atau reconnect.
- Pemain yang menutup tab tetap tereliminasi pada `bomb_deadline_at`.
- Timeout mengeliminasi pemain tepat sekali; state konsisten.
- Kata invalid tidak mengurangi timer; kata valid memindahkan giliran.
- Pemain tereliminasi tetap di room, tidak bisa submit, dan tampil dengan mode spectator (tanpa memakai slot spectator eksternal).
- Statistik pemenang/eliminasi benar.

### 4.9d — Hardening, responsive, accessibility, hosting QA

Deliverables:
- Rate limit lengkap; abuse tests.
- Retry/deadlock handling; concurrent submit test.
- Responsive 320/390/820/1440; mobile keyboard; no horizontal overflow.
- Reduced motion, screen reader labels, focus management.
- Audio mute/unlock; no console errors.
- Polling budget measurement; active room cap; cleanup test.
- Browser QA with 2, 4, and 8 players (tabs/incognito).
- Docs update: roadmap, PRD, DATABASE, GAME_DEVELOPMENT.

Exit criteria:
- 0 console error, 0 failed request pada happy path.
- Rate limit 429 untuk spam; CSRF 403; unauth 401; wrong turn 409/403.
- Dua submit bersamaan hanya menghasilkan satu kata.
- Polling berhenti saat hidden/finished; tidak ada request loop.
- Hosting test menunjukkan hits per match sesuai budget dan tidak ada entry process failure.

### 4.9e — Phase 9E-2 gameplay & UX remediation (implemented locally)

Deliverables:
- Timer/input: countdown 5 detik hanya turn 1; `handoff_ms = 0` untuk turn 2+ (`ready_at = created_at`); input terkunci saat countdown lalu aktif otomatis pada `ready_at`; server menolak submit sebelum `ready_at` dengan `409 TURN_NOT_STARTED`.
- Nyawa: default 3 nyawa/pemain (`bp_match_players.lives_remaining`, migration additive), timeout mengurangi 1 nyawa, eliminasi hanya saat 0, tampilan nyawa real-time, reset nyawa saat rematch, tanpa pengurangan ganda; statistik/eliminasi hanya saat benar-benar tereliminasi.
- Random first player oleh server (`random_int`) tiap match/rematch, tersimpan di turn 1 (`first_player_id`), stabil saat refresh.
- Prompt aktif: `word_count >= 30` dan minimal 8 kata umum; evaluator lokal read-only `tools/evaluate-bomb-party-prompts.php --strict --sample=6`.
- Redesign visual "Pixel-Arcade Party" (lokal, tanpa aset eksternal), responsif 320/390/1366 px, dukungan `prefers-reduced-motion`, perbaikan UX mobile keyboard.

Exit criteria:
- Test terarah Phase 9E-2 (`tools/test-bomb-party-phase9e2.php`) lulus.
- Test terkait (foundation, match, hardening, lobby, tabs, room cap, HTTP) lulus setelah perubahan aturan nyawa/timer.
- QA browser/responsive dicatat jujur pada laporan fase.

### 4.10 — Final Integration and QA

- Regression seluruh game single-player (Phase 4.1–4.8).
- Regression score submission, `play_nonce`, `score_submissions`, leaderboard, profile, reviews, admin.
- Cross-browser test (Chrome/Edge/Firefox/Safari jika tersedia).
- Production migration dan seed dictionary/prompts.
- Feature flag publik (`enabled => true`) dengan caps rendah; monitor hits/entry process dan turunkan cap/nonaktifkan sementara bila threshold hosting terlampaui.
- Update `docs/DEVELOPMENT.md`, `docs/DATABASE.md`, `docs/GAME_DEVELOPMENT.md`, `docs/PRD.md`.
- Tidak ada perubahan pada data lama; tidak ada Stickman Duel.

---

## 13. Testing Checklist

### A. PHP, database, migration

- [ ] `php -l` bersih untuk semua file PHP baru/diubah.
- [ ] Migration additive berhasil di database kosong dan database existing.
- [ ] Tidak ada tabel existing yang di-drop/diubah.
- [ ] Foreign key dan cascade bekerja; stats tetap setelah cleanup.
- [ ] Tidak ada error PHP log.

### B. Room lifecycle

- [ ] Create room menghasilkan 6 digit unik.
- [ ] Join valid/invalid code; full room menjadi spectator eksternal.
- [ ] Satu pemain tidak bisa berada di dua room aktif.
- [ ] Host transfer saat host leave di lobby.
- [ ] Leave saat match = forfeit/eliminasi.
- [ ] Room expired/closed menghasilkan 404/410 yang jelas.
- [ ] Cleanup tidak menghapus room aktif.

### C. Turn engine

- [ ] Turn pertama memakai `ready_at = created_at + countdown_ms` (5.000 ms); turn kedua dan seterusnya memakai `handoff_ms = 0` sehingga `ready_at = created_at`.
- [ ] Setiap turn memiliki `created_at`, `ready_at`, `fuse_ms`, `bomb_deadline_at`, `hard_deadline_at` yang terisi saat INSERT.
- [ ] State poll tidak mengubah jadwal turn; tidak ada transisi `pending` → `active`.
- [ ] Poll pemain lain tidak mengubah giliran atau deadline.
- [ ] Submit kata valid memindahkan giliran dan membuat jadwal bom baru untuk pemain berikutnya; turn berikutnya langsung fase menjawab tanpa countdown.
- [ ] Submit kata invalid tidak memindahkan giliran dan tidak mengubah deadline.
- [ ] Submit sebelum `ready_at` (turn 1) ditolak `409 TURN_NOT_STARTED` tanpa menyimpan kata, mengurangi nyawa, atau mengubah deadline.
- [ ] Submit pada turn 2+ langsung diterima tanpa menunggu handoff.
- [ ] Kata tanpa prompt, di luar kamus, format salah, dan duplikat ditolak.
- [ ] Prompt tidak berulang dalam satu match; prompt aktif memenuhi `word_count >= 30` dan minimal 8 kata umum.
- [ ] Submit dari pemain bukan giliran ditolak.
- [ ] Pemain pertama dipilih acak oleh server tiap match/rematch (bukan selalu host/urutan join/ID) dan tersimpan di turn 1.
- [ ] Setiap pemain mulai dengan 3 nyawa; timeout mengurangi 1 nyawa dan pemain tetap `alive` selama nyawa > 0.
- [ ] Eliminasi hanya terjadi saat nyawa mencapai 0; pemain yang kehilangan sebagian nyawa tidak punya `placement` dan tidak dihitung `eliminations` di statistik.
- [ ] `eliminated_at` tercatat sama dengan `bomb_deadline_at`, bukan waktu request.
- [ ] Timeout hanya mengurangi nyawa sekali; dua request timeout bersamaan hanya satu yang menang (tanpa pengurangan ganda).
- [ ] Pemain yang berhenti poll / menutup tab kehilangan 1 nyawa pada deadline dan tereliminasi saat nyawanya habis.
- [ ] Turn berikutnya setelah timeout dimulai pada `now`, bukan retroaktif (tidak ada pengurangan nyawa berantai).
- [ ] Rematch mereset nyawa ke 3, mengundi ulang pemain pertama, dan memulai countdown turn 1 baru.
- [ ] `created_at` turn berikutnya memakai `$now` dengan guard monotonic, bukan `hard_deadline_at` turn sebelumnya; kata valid tidak membuat pemain berikutnya menunggu deadline lama.
- [ ] Leave saat match = forfeit (`lives_remaining = 0`, alasan `left`); jika pemain giliran, turn `skipped` dan tidak membuat match macet.
- [ ] Match yang melewati `expires_at` menghentikan turn aktif dengan `resolution = 'match_end'` dan tidak menghasilkan winner/stat.
- [ ] Dua submit bersamaan hanya satu yang diterima.
- [ ] Retry `client_action_id` tidak menghasilkan kata ganda.
- [ ] Submit yang tiba sebelum `hard_deadline_at` tetapi commit setelahnya tetap diterima dalam grace.
- [ ] Match selesai saat satu pemain tersisa; placement benar.
- [ ] Match melewati `expires_at` menjadi `abandoned` tanpa winner/stat.
- [ ] Match abandoned tidak menghasilkan winner/stat.

### D. Security and abuse

- [ ] Tanpa cookie guest → 401.
- [ ] Tanpa CSRF → 403.
- [ ] Spam create/join/word → 429.
- [ ] Brute-force kata invalid dibatasi.
- [ ] Host-only actions ditolak untuk non-host.
- [ ] XSS nickname/kata tidak mengeksekusi script.
- [ ] SQL injection payload ditolak/aman.
- [ ] Room code enumeration tidak praktis.
- [ ] Tidak ada token/hash di response/log.

### E. UI/UX and accessibility

- [ ] Lobby create/join/copy code/leave bekerja.
- [ ] Arena menampilkan prompt, timer, pemain, history, dan ikon nyawa (3 nyawa awal).
- [ ] Turn 1 menampilkan countdown/Get Ready 5 detik dan input baru aktif otomatis setelah `ready_at`; turn 2+ langsung fase menjawab.
- [ ] Input fokus saat giliran; disabled saat bukan giliran, saat countdown, dan saat request in-flight.
- [ ] Pemain yang kehilangan 1 nyawa tetap bermain dan ikon nyawa berkurang; eliminasi menampilkan spectator banner.
- [ ] Result modal menampilkan winner/placement dan rematch mereset nyawa ke 3.
- [ ] Mobile 320/390 nyaman; keyboard tidak menutupi input; desktop 1366 rapi.
- [ ] 320/390/820/1366 tidak overflow.
- [ ] Reduced motion tidak merusak timer.
- [ ] Screen reader announcement giliran/prompt/nyawa jelas.
- [ ] Mute/unmute bekerja; audio tidak autoplay sebelum gesture.
- [ ] Tab hidden menghentikan polling; visible resume dan resync timer.

### F. Hosting and performance

- [ ] Satu match 4 pemain 6 menit ≈ 620 hits total (termasuk page load).
- [ ] Satu match 8 pemain 12 menit ≤ ~2.100 hits total.
- [ ] Lobby 4 pemain idle 30 menit ≈ 650 hits termasuk page load (backoff bekerja); tanpa backoff tidak dipakai.
- [ ] Tidak ada polling saat result final.
- [ ] Response state < 500 ms di local; wajar di hosting.
- [ ] Tidak ada WebSocket/cron/Node/background process.
- [ ] Entry process tidak failure pada uji 2 room (cap peluncuran), lalu 5 room hanya setelah cap dinaikkan.
- [ ] Tidak ada MySQL overload pada uji 5 room × 8 pemain (stress test setelah kenaikan cap, bukan default produksi).
- [ ] File JS/PHP baru < 1 MB; chunk seed < 2 MB.
- [ ] Aset statis di-cache; tidak ada request aset berulang.

### G. Regression

- [ ] Enam game single-player tetap playable.
- [ ] `POST /api/play-sessions` dan `POST /api/scores` tetap bekerja.
- [ ] Phase 4.8 reviews tetap bekerja.
- [ ] Phase 5.1 idempotency tetap bekerja.
- [ ] Leaderboard/profile/admin tidak berubah.
- [ ] Tidak ada referensi Stickman Duel.

### H. Dictionary and licensing

- [ ] `database/data/bomb-party/hunspell-id/` berisi `.dic`, `.aff`, `COPYING`, `NOTICE.md`, `CHANGES.md`.
- [ ] `.dic`/`.aff` identik dengan upstream (hash cocok).
- [ ] `NOTICE.md` mencantumkan upstream URL, commit SHA, tanggal, copyright holder, lisensi LGPL-3.0-only, komentar GPL historis, dan provenance KBBI.
- [ ] Seed kamus mencantumkan lisensi LGPL-3.0-only dan change statement.
- [ ] Tidak ada definisi/prosa KBBI di seed.
- [ ] Acceptance test §11.4 lulus.
- [ ] Lisensi English ESDB `database/data/bomb-party/en/esdb/COPYING` dan notice seed English tersedia.
- [ ] Seed bilingual: Indonesian 134,025 kata / 18,252 prompt (2,239 aktif); English 67,951 kata / 200 prompt (200 aktif); total 201,976 / 18,452 / 2,439.
- [ ] `bp_dictionary` tidak dapat diakses via web (`database/.htaccess`).
- [ ] Kredit kamus tampil di halaman Bomb Party / `NOTICE.md`.

---

## 14. Open Decisions

| # | Decision | Status | Resolution / note |
|---|---|---|---|
| 1 | **Sumber kamus & lisensi** | **Resolved** | Conditional approval §11.3: Hunspell `id_ID`, data pack terisolasi, LGPL-3.0 notice, importer source-agnostic. Bukan blocker lagi. |
| 2 | **Bomb timer terlihat atau hidden** | **Resolved** | Countdown server-authoritative ditampilkan; client tidak pernah menyatakan eliminasi sendiri. |
| 3 | **Integrasi skor/leaderboard** | Open | Pisahkan `bp_player_stats`; jangan tulis ke `scores` di 4.9a. Integrasi global leaderboard setelah core stabil. |
| 4 | **Polling profile & caps** | **Resolved** | 2s aktif / 4s menunggu / 4s lobby (backoff 8s/15s) / 12s spectator; cap peluncuran 2 room (ceiling 5 setelah pengukuran); 8 spectator eksternal. |
| 5 | **Aturan kata** | Open | Mengandung prompt, 3–32 huruf, a–z, unik per match, kamus. Perlu keputusan kata serapan/dialek. |
| 6 | **Kategori game** | Open | `Party` (kategori baru) atau `Puzzle` (existing). Rekomendasi `Party`. |
| 7 | **Profanity filter** | Open | Blocklist kecil kata kasar/slur. Keputusan produk. |
| 8 | **Rematch** | Open | Sertakan simple rematch jika scope memungkinkan; jika tidak, buat room baru. |
| 9 | **Fuse range, countdown, handoff, grace, nyawa** | **Resolved (Phase 9E-2)** | Fuse 15–28s; countdown 5s hanya turn 1 (`countdown_ms`); handoff 0 untuk turn 2+ (`handoff_ms = 0`, `ready_at = created_at`); 500ms network grace; 3 nyawa default (`lives.default`). Dapat di-tune via config dengan invariant startup. |
| 10 | **Multi-tab** | Open | Abaikan atau gunakan BroadcastChannel untuk tab duplikat. Hardening 4.9d, bukan blocker. |
| 11 | **Arsitektur timer** | **Resolved** | Jadwal lengkap saat turn dibuat; tanpa `pending`/aktivasi; lazy timeout idempotent (§4.4, §7.5). |
| 12 | **Ekspansi afiks kamus** | **Resolved (teknis)** | Wajib di 4.9a dengan acceptance list §11.4; fallback root-only jika expander gagal. |

### 14.1 Recommended approval order

1. Terima §11.3 (kamus) dan §4.4/§7.5 (timer). Keduanya sudah diselesaikan di dokumen ini dan bukan blocker lagi.
2. Setujui aturan kata (kata serapan/dialek) dan blocklist profaniti sebelum seed kamus difinalkan; migrasi, helper, dan importer boleh dimulai lebih dulu.
3. Setujui kategori game dan apakah rematch masuk 4.9 untuk 4.9b.
4. Mulai 4.9a sesuai deliverables di §12.

Setelah persetujuan ini, implementasi dapat dimulai dari 4.9a tanpa mengubah tabel existing. Jika approver tidak menerima kondisi lisensi §11.3, gunakan fallback root-only dan lanjutkan 4.9a tanpa data pack.

---

## 15. Explicitly CANCELLED: Stickman Duel

Stickman Duel **CANCELLED** — tidak ada di roadmap dan tidak akan dibuat:

- Tidak ada versi real-time.
- Tidak ada versi turn-based.
- Tidak ada multiplayer server khusus.
- Tidak ada implementasi game, route, view, asset, schema, migration, atau seed.
- Tidak ada pekerjaan migrasi dari versi lama karena tidak ada versi lama di repository.

Jika di masa depan ada referensi Stickman Duel yang masuk (issue, branch, dokumen, atau aset), referensi tersebut harus dihapus dan tidak dijadikan scope.

---

## 16. References

- InfinityFree hits limit: <https://forum.infinityfree.com/t/what-does-the-hits-limit-mean/49330>
- InfinityFree entry process: <https://forum.infinityfree.com/t/what-is-an-entry-process-and-what-does-the-limit-mean/49329>
- InfinityFree file size and upload limits: <https://forum.infinityfree.com/t/file-size-and-upload-limits/49308>
- InfinityFree MySQL overload: <https://forum.infinityfree.com/t/what-does-mysql-overloading-mean/49333>
- Hunspell Indonesian dictionary: <https://github.com/shuLhan/hunspell-id>
- Hunspell id license metadata (`.reuse/dep5`): <https://github.com/shuLhan/hunspell-id/blob/main/.reuse/dep5>
- LibreOffice Indonesian dictionary + `LICENSE-dict`: <https://github.com/LibreOffice/dictionaries/tree/master/id>
- Debian `hunspell-id` package: <https://packages.debian.org/bookworm/hunspell-id>
- Sastrawi (MIT code, CC-BY-NC-SA root dictionary): <https://github.com/sastrawi/sastrawi>
- Wordfreq licensing notes: <https://github.com/rspeer/wordfreq/blob/master/NOTICE.md>
- Existing architecture docs: `docs/PRD.md`, `docs/DEVELOPMENT.md`, `docs/GAME_DEVELOPMENT.md`, `docs/DATABASE.md`
- Existing patterns: `app/Controllers/Api/ScoreApiController.php`, `app/Helpers/PlayerIdentity.php`, `database/schema.sql`, `routes/web.php`

---

**Status akhir dokumen:** Validasi desain selesai. Timer sekarang dijadwalkan penuh oleh server saat turn dibuat dan tidak bergantung pada polling; budget hosting sudah dihitung ulang dengan cap peluncuran 2 room; kamus Hunspell `id_ID` disetujui bersyarat dengan artefak lisensi wajib dan feasibility check 20/20 kata acceptance, dan kamus English ESDB (67,951 kata/200 prompt) aktif. Aturan timer/input (countdown hanya turn 1, `handoff_ms = 0`), nyawa (default 3), pemain pertama acak, kriteria prompt (`word_count >= 30` dan minimal 8 kata umum), serta `language` room telah diterapkan. Implementasi 4.9a-4.9d, remediasi 9E-2, R1/R2, dan sinkronisasi R3.1 ada di repo lokal (working tree); Bomb Party **PUBLIC** (`enabled => true`, `controlled_test.enabled => false`) dan row game `is_active = 1`. Verifikasi fresh-install R3.2 belum dijalankan.

