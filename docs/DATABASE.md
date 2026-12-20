# PLAYGROUND
## Database Design Documentation

**Database name:** `playground_db`
**DBMS:** MySQL / MariaDB
**Character set:** `utf8mb4`
**Engine:** InnoDB

## 1. Purpose

Dokumen ini menjelaskan struktur database Playground, hubungan antar tabel, aturan penyimpanan data, dan query dasar yang akan digunakan aplikasi.

Database dirancang untuk mendukung:
- Identitas pemain guest menggunakan nickname.
- Katalog game dan kategori.
- Penyimpanan skor dan durasi permainan.
- Global leaderboard dan leaderboard per game.
- Rating dan ulasan pemain untuk setiap game.
- Autentikasi administrator dan sesi admin.

## 2. Database Tables

Database terdiri dari sembilan tabel platform dan sembilan tabel Bomb Party (`bp_*`, Phase 4.9a):

| Table | Purpose |
|---|---|
| `players` | Menyimpan identitas pemain guest |
| `categories` | Menyimpan kategori game |
| `games` | Menyimpan metadata game |
| `scores` | Menyimpan hasil permainan |
| `score_submissions` | Menyimpan hasil submission yang committed untuk idempotensi retry |
| `game_reviews` | Menyimpan rating dan ulasan pemain |
| `admins` | Menyimpan akun administrator |
| `admin_sessions` | Menyimpan sesi autentikasi admin |
| `admin_audit_logs` | Mencatat log audit operasi sensitif admin |
| `bp_rooms` | Room multiplayer Bomb Party (kode 6 digit, bahasa room `language`) |
| `bp_room_players` | Membership room: pemain/spectator dan status |
| `bp_matches` | Satu pertandingan Bomb Party per room |
| `bp_match_players` | Status, placement, dan statistik per pemain per match |
| `bp_turns` | Riwayat dan turn aktif dengan jadwal bom server-side |
| `bp_words` | Kata valid yang sudah dipakai dalam match |
| `bp_dictionary` | Kamus Indonesian/English ternormalisasi per `language` (read-only saat runtime) |
| `bp_prompts` | Prompt 2–3 huruf per `language` dan jumlah jawaban valid |
| `bp_player_stats` | Agregat all-time pemain Bomb Party |

## 3. Table Specifications

### 3.1 `players`

Menyimpan identitas pemain tanpa registrasi email/password.

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `nickname` | VARCHAR(24) | Nama tampilan pemain |
| `guest_token_hash` | CHAR(64) | SHA-256 hash token guest, unique |
| `created_at` | DATETIME | Waktu dibuat |
| `updated_at` | DATETIME | Waktu diperbarui |
| `last_seen_at` | DATETIME NULL | Aktivitas terakhir |

Rules:
- Nickname bukan identitas unik.
- Dua pemain boleh menggunakan nickname yang sama.
- Validasi nickname dilakukan di backend.
- Perubahan nickname memperbarui record `players` yang sama berdasarkan cookie token guest yang diverifikasi server.
- Token guest dibuat menggunakan cryptographically secure random generator.
- Token guest disimpan di browser menggunakan cookie `HttpOnly` (`Secure` ketika HTTPS aktif, `SameSite=Lax`); database hanya menyimpan hash token (`guest_token_hash`).
- `player_id` dan `nickname` boleh disimpan di `localStorage` untuk kebutuhan tampilan UI, sedangkan token autentikasi mentah tidak boleh disimpan di `localStorage`, database, maupun log.
- Player ID tidak boleh dianggap sebagai satu-satunya bukti kepemilikan identitas.

Rekomendasi validasi nickname: 2–24 karakter setelah trim, menolak string kosong, dan membatasi karakter kontrol. Kebijakan karakter dapat disesuaikan pada validasi backend.

### 3.2 `categories`

Menyimpan kategori permainan.

| Column | Type | Description |
|---|---|---|
| `id` | INT UNSIGNED | Primary key |
| `name` | VARCHAR(80) | Nama kategori |
| `slug` | VARCHAR(100) | URL identifier, unique |
| `description` | VARCHAR(255) NULL | Deskripsi |
| `created_at` | DATETIME | Waktu dibuat |
| `updated_at` | DATETIME | Waktu diperbarui |

Slug harus unik dan digunakan untuk URL kategori.

### 3.3 `games`

Menyimpan metadata game.

| Column | Type | Description |
|---|---|---|
| `id` | INT UNSIGNED | Primary key |
| `category_id` | INT UNSIGNED NULL | Relasi kategori |
| `title` | VARCHAR(120) | Nama game |
| `slug` | VARCHAR(140) | URL identifier, unique |
| `description` | TEXT | Deskripsi game |
| `instructions` | TEXT | Panduan cara bermain game |
| `controls` | TEXT | Panduan kontrol desktop dan mobile |
| `thumbnail` | VARCHAR(255) NULL | Path thumbnail relatif di `public/assets/` |
| `game_path` | VARCHAR(255) | Path entry point modul game untuk controller PHP |
| `is_active` | TINYINT(1) | Status tampil/aktif |
| `is_featured` | TINYINT(1) | Status featured |
| `sort_order` | INT UNSIGNED | Urutan tampilan |
| `created_at` | DATETIME | Waktu dibuat |
| `updated_at` | DATETIME | Waktu diperbarui |

Rules:
- Game nonaktif tidak ditampilkan pada katalog publik maupun leaderboard publik.
- Game yang sudah memiliki skor sebaiknya dinonaktifkan, bukan dihapus.
- `thumbnail` dan `game_path` menyimpan path file, bukan isi file.
- Aset publik seperti thumbnail ditempatkan di bawah `public/assets/` (misalnya `public/assets/images/games/<slug>.webp`).
- `game_path` diakses dan dirender melalui controller PHP di dalam shared layout website, bukan sebagai akses URL langsung yang melewati layout dan lapisan integrasi platform.
- Validasi path dan keberadaan file dilakukan oleh aplikasi.

### 3.4 `scores`

Menyimpan hasil permainan.

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `player_id` | BIGINT UNSIGNED | Pemain pemilik skor |
| `game_id` | INT UNSIGNED | Game yang dimainkan |
| `score` | BIGINT UNSIGNED | Nilai skor |
| `duration_seconds` | INT UNSIGNED | Durasi permainan dalam detik |
| `created_at` | DATETIME | Waktu skor diterima |

Rules:
- Skor disimpan setelah permainan selesai.
- Backend harus memvalidasi player token, game, skor, dan durasi.
- Jangan menerima player ID dari browser sebagai bukti identitas tanpa memverifikasi token.
- Jangan mengirim posisi karakter ke database setiap frame.
- Skor browser tetap dapat dimanipulasi; validasi MVP hanya mengurangi penyalahgunaan sederhana.
- Gunakan pagination untuk riwayat dan leaderboard saat data bertambah.

### 3.5 `admins`

Menyimpan akun administrator.

| Column | Type | Description |
|---|---|---|
| `id` | INT UNSIGNED | Primary key |
| `username` | VARCHAR(60) | Username, unique |
| `password_hash` | VARCHAR(255) | Hasil `password_hash()` |
| `display_name` | VARCHAR(100) | Nama tampilan admin |
| `is_active` | TINYINT(1) | Status akun |
| `created_at` | DATETIME | Waktu dibuat |
| `updated_at` | DATETIME | Waktu diperbarui |
| `last_login_at` | DATETIME NULL | Login terakhir |

Rules:
- Jangan menyimpan password plaintext.
- Gunakan PHP `password_hash()` dan `password_verify()`.
- Admin authentication terpisah dari identitas pemain.
- Jangan membuat akun admin default dengan password yang mudah ditebak.

### 3.6 `admin_sessions`

Menyimpan sesi login admin di sisi server.

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `admin_id` | INT UNSIGNED | Pemilik sesi |
| `session_token_hash` | CHAR(64) | Hash token sesi, unique |
| `expires_at` | DATETIME | Waktu kedaluwarsa |
| `created_at` | DATETIME | Waktu dibuat |
| `last_used_at` | DATETIME NULL | Aktivitas terakhir |

Rules:
- Token sesi dibuat dengan cryptographically secure random generator.
- Simpan hash token di database.
- Cookie sesi harus menggunakan pengaturan `HttpOnly`, `Secure` pada HTTPS, dan `SameSite` yang sesuai.
- Hapus atau invalidasi sesi saat logout.
- Periksa masa berlaku sesi pada setiap request admin yang dilindungi.

### 3.7 `admin_audit_logs`

Mencatat log audit operasi administratif (seperti moderasi/penghapusan skor, CRUD game, CRUD kategori, dan setup admin).

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `admin_id` | INT UNSIGNED | Admin pelaku aksi (`admins.id`) |
| `action` | VARCHAR(64) | Nama aksi (mis. `score.moderate`, `score.delete`, `game.create`) |
| `entity_type` | VARCHAR(40) | Tipe entitas (`score`, `game`, `category`, `admin`) |
| `entity_id` | BIGINT UNSIGNED NULL | ID entitas terdampak |
| `description` | VARCHAR(255) | Ringkasan aksi yang dapat dibaca manusia |
| `metadata_json` | TEXT NULL | Snapshot metadata perubahan (sebelum/sesudah) dalam JSON |
| `created_at` | DATETIME | Waktu aksi dicatat (UTC) |

Rules:
- Setiap moderasi atau penghapusan skor wajib mencatat baris audit log di dalam transaksi yang sama.
- Data log bersifat append-only untuk keperluan jejak audit admin.

### 3.8 `game_reviews`

Menyimpan rating dan ulasan pemain untuk game. Satu pemain hanya boleh memiliki satu review per game.

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `game_id` | INT UNSIGNED | Game yang dinilai (`games.id`) |
| `player_id` | BIGINT UNSIGNED | Pemain penulis review (`players.id`) |
| `rating` | TINYINT UNSIGNED | Rating bintang 1–5, wajib diisi |
| `review_text` | VARCHAR(500) NULL | Teks ulasan opsional, maksimal 500 karakter |
| `is_visible` | TINYINT(1) | Status tampil publik; `0` berarti disembunyikan moderator |
| `created_at` | DATETIME | Waktu review dibuat (UTC) |
| `updated_at` | DATETIME | Waktu review terakhir diubah (UTC) |

Rules:
- Rating wajib berupa bilangan bulat 1–5; teks ulasan opsional dan tidak boleh melebihi 500 karakter.
- Kombinasi `(game_id, player_id)` unik sehingga satu pemain hanya memiliki satu review per game.
- Review yang baru dipublikasikan langsung berstatus visible (`is_visible = 1`); moderasi dilakukan setelah publikasi.
- Review dengan `is_visible = 0` tidak boleh tampil di halaman publik dan tidak dihitung dalam agregat rating.
- Pemilik review boleh mengubah rating/teks dan menghapus review miliknya, tetapi tidak boleh mengubah `is_visible`; hanya admin yang dapat hide/restore.
- Moderasi admin (hide/restore/delete) wajib mencatat baris `admin_audit_logs` dalam transaksi yang sama.
- Hide/restore tidak boleh mengubah `updated_at` agar tidak tampil sebagai edit konten.
- Agregat rating (`AVG(rating)` dan `COUNT(*)`) dihitung live dari review visible; tidak ada kolom cache agregat pada tabel `games`.
- Identitas penulis diambil dari cookie token guest yang diverifikasi server; `player_id` dari browser tidak dipercaya.

### 3.9 `score_submissions`

Menyimpan hasil submission yang sudah committed untuk membuat submission `POST /api/scores` idempoten. Tidak menyimpan payload skor mentah lengkap; `payload_hash` mengikat nonce terhadap payload asli.

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `play_nonce` | CHAR(32) | Nonce sesi yang digunakan, unique |
| `payload_hash` | CHAR(64) | SHA-256 canonical payload; mencegah reuse nonce dengan payload berbeda |
| `player_id` | BIGINT UNSIGNED | Pemain pemilik session/skor (`players.id`) |
| `game_id` | INT UNSIGNED | Game session/skor (`games.id`) |
| `score_id` | BIGINT UNSIGNED | ID skor yang dihasilkan (`scores.id`); sengaja bukan FK agar tombstone idempotensi tidak hilang ketika skor dimoderasi |
| `response_json` | TEXT | Response JSON submission pertama yang committed, dikembalikan untuk retry |
| `created_at` | DATETIME | Waktu transaksi submission committed (UTC) |

Payload hash mencakup `player_id`, `game_id`, `game_slug`, `score`, dan `duration_seconds`.

Rules:
- Insert `scores` dan `score_submissions` terjadi dalam satu transaksi InnoDB.
- Jika insert gagal atau transaksi rollback sebelum commit, tidak ada reservasi `score_submissions`; retry dapat diproses.
- Retry nonce yang sama dengan payload identik mengembalikan `response_json` dari submission pertama tanpa insert skor baru, termasuk ketika response pertama hilang.
- Retry nonce yang sama dengan payload berbeda ditolak; nonce tidak dapat dipakai membuat skor lain.
- Unique key `uq_score_submissions_nonce` menjadi concurrency guard. Request bersamaan dengan nonce sama hanya boleh commit satu skor; request duplikat memeriksa hasil committed setelah rollback.
- Nonce `pg_play_sessions` di PHP session tidak dihapus sebelum commit. Nonce session dihapus setelah commit/replay; kondisi sukses tetap one-time.
- Autentikasi guest, `player_id`, game/session ownership, CSRF, duration/score validation, anti-replay, dan rate limiting tetap berlaku. Retry nonce yang sudah committed dapat replay hasil tanpa meminta rate slot baru.
- Tidak ada perubahan atau penghapusan data existing.

### 3.10 Bomb Party tables (`bp_*`)

Implementasi multiplayer Phase 4.9a–4.9d + remediasi Phase 9E-2 + R1/R2 (PUBLIC, bilingual). Detail kolom, aturan, dan query ada di `docs/BOMB_PARTY_ARCHITECTURE.md` §5. Semua tabel InnoDB/utf8mb4, waktu `DATETIME(3)` UTC, dan additive terhadap tabel platform.

| Table | Key columns | Notes |
|---|---|---|
| `bp_rooms` | `code` CHAR(6) unique, `host_player_id` FK, `status`, `language` (default `id`), `rematch_expires_at`, `state_version`, `expires_at` | Room 6 digit; `active_match_id` adalah referensi logis tanpa FK; `language` menyimpan `id`/`en`; `rematch_expires_at` (Phase 4.9d) NULL tanpa permintaan rematch |
| `bp_room_players` | unique `(room_id, player_id)`, unique `(room_id, seat_no)`, `role`, `status`, `ready` | Seat 0–7; spectator `seat_no = NULL`; `ready` untuk lobby |
| `bp_matches` | `room_id` FK, `status`, `current_turn_id` (logis), `current_player_id`, `winner_player_id`, `settings_json`, `expires_at` | Batas absolut match 60 menit; cap menyelesaikan match dengan winner dari ranking pemain hidup |
| `bp_match_players` | unique `(match_id, player_id)`, unique `(match_id, seat_no)`, `placement`, `eliminated_reason`, `lives_remaining` | Sumber hasil/placement dan sisa nyawa (default 3; timeout -1; eliminasi saat 0) |
| `bp_turns` | unique `(match_id, turn_no)`, `status`, `created_at`, `ready_at`, `fuse_ms`, `bomb_deadline_at`, `hard_deadline_at`, `resolution` | Jadwal diisi saat INSERT; tidak pernah di-update |
| `bp_words` | unique `(match_id, word)`, unique `(turn_id, player_id)`, unique `(player_id, client_action_id)` | Satu kata valid per turn/pemain; idempotensi retry |
| `bp_dictionary` | PK `(word, language)`, `word_len`, `is_common`, `language` | Hanya `^[a-z]{3,32}$`; Indonesian 134,025 kata (`id`), English 67,951 kata (`en`); diisi seed, read-only runtime |
| `bp_prompts` | PK `(prompt, language)`, `word_count`, `is_active`, `language` | Aktif jika `word_count >= 30` dan minimal 8 kata umum (`bp_dictionary.is_common = 1`); Indonesian 18,252 prompt (2,239 aktif), English 200 prompt (200 aktif); dievaluasi oleh `tools/evaluate-bomb-party-prompts.php` |
| `bp_player_stats` | `player_id` PK FK, `matches_played`, `wins`, `eliminations`, `words_valid`, `best_placement` | Tidak ikut dihapus saat room dibersihkan |

Rules:
- Tabel `bp_*` tidak mengubah `players`, `games`, `scores`, atau `score_submissions`; Bomb Party tidak memakai `play_nonce`.
- Inventaris lengkap migration additive (9 file): `2026-12-11_phase-4.8_game_reviews.sql` (tabel `game_reviews`), `2026-12-11_phase-5.1_score_submissions.sql` (tabel `score_submissions`), `2026-12-15_phase-4.9a_bomb_party_foundation.sql` (9 tabel `bp_*`), `2026-12-15_phase-4.9b_bomb_party_lobby.sql` (`bp_room_players.ready`), `2026-12-17_phase-4.9d_bomb_party_rematch.sql` (`bp_rooms.rematch_expires_at`), `2026-12-19_phase-9e-2_bomb_party_lives.sql` (`bp_match_players.lives_remaining` TINYINT UNSIGNED NOT NULL DEFAULT 3), `2026-12-20_phase-bomb-party-language.sql` (`language` pada `bp_rooms`, `bp_dictionary`, `bp_prompts` + index), `2026-12-20_phase-bomb-party-dictionary-pk.sql` (PK komposit `(word, language)`), `2026-12-20_phase-bomb-party-prompts-pk.sql` (PK komposit `(prompt, language)`). Semuanya idempotent dan tidak mengubah tabel platform.
- Urutan wajib pada database existing: `language` harus dijalankan **sebelum** `dictionary-pk` dan `prompts-pk` karena kedua migration PK menambahkan kolom `language` ke primary key. `schema.sql` fresh-install sudah memuat semua kolom, PK komposit, dan index tersebut.
- `bp_rooms.active_match_id`, `bp_matches.current_turn_id`, dan `bp_matches.current_player_id` sengaja tidak memakai FK melingkar (kecuali `current_player_id` ke `players`).
- Data room/turn bersifat ephemeral dan dibersihkan lazy tanpa cron; `bp_player_stats` dipertahankan.
- Kamus dan prompt diisi dari `database/seeds/bomb-party/` (5 file SQL + `manifest.json`), bukan dari `seed.sql`. `seed.sql` hanya mengaktifkan/menampilkan row game `bomb-party` (`is_active = 1`, `is_featured = 1`, `sort_order = 7`).

## 4. Entity Relationships

```text
categories
    1
    |
    |------< games
                 1
                 |
                 |------< scores >------ 1 players
                 |
                 |------< game_reviews >------ 1 players

score_submissions >------ 1 players
score_submissions >------ 1 games
score_submissions ------> 1 scores  (logical reference; score_id has no FK)

admins
    1
    |
    |------< admin_sessions
    |
    |------< admin_audit_logs

-- Bomb Party
players 1 ---< bp_room_players >--- 1 bp_rooms
players 1 ---< bp_match_players >--- 1 bp_matches
players 1 ---< bp_player_stats
bp_rooms 1 ---< bp_matches
bp_matches 1 ---< bp_turns 1 ---< bp_words
bp_matches 1 ---< bp_match_players
bp_turns >--- 1 players
bp_rooms.active_match_id ···> bp_matches.id  (logical, no FK)
bp_matches.current_turn_id ···> bp_turns.id   (logical, no FK)
```

Relationship:
- `categories.id` → `games.category_id`
- `games.id` → `scores.game_id`
- `players.id` → `scores.player_id`
- `games.id` → `score_submissions.game_id`
- `players.id` → `score_submissions.player_id`
- `scores.id` → `score_submissions.score_id` (logical reference only; no FK)
- `games.id` → `game_reviews.game_id`
- `players.id` → `game_reviews.player_id`
- `admins.id` → `admin_sessions.admin_id`
- `admins.id` → `admin_audit_logs.admin_id`
- `players.id` → `bp_rooms.host_player_id`, `bp_room_players.player_id`, `bp_matches.current_player_id` / `winner_player_id`, `bp_turns.player_id`, `bp_words.player_id`, `bp_match_players.player_id`, `bp_player_stats.player_id`
- `bp_rooms.id` → `bp_room_players.room_id`, `bp_matches.room_id`
- `bp_matches.id` → `bp_turns.match_id`, `bp_words.match_id`, `bp_match_players.match_id`
- `bp_turns.id` → `bp_words.turn_id`

Foreign key menggunakan InnoDB. Penghapusan kategori mengatur `games.category_id` menjadi NULL. Penghapusan pemain/admin akan menghapus data turunannya sesuai aturan foreign key. Penghapusan game akan menghapus review terkait (`ON DELETE CASCADE`), sedangkan game yang sudah mempunyai skor sebaiknya dinonaktifkan alih-alih dihapus.

## 5. Index Strategy

Index disiapkan sesuai `database/schema.sql` untuk query yang sering dipakai:
- `players`:
  - Unique index `uq_players_guest_token_hash` pada `guest_token_hash`.
  - Index `idx_players_nickname` pada `nickname`.
  - Index `idx_players_last_seen_at` pada `last_seen_at`.
- `categories`:
  - Unique index `uq_categories_slug` pada `slug`.
  - Index `idx_categories_name` pada `name`.
- `games`:
  - Unique index `uq_games_slug` pada `slug`.
  - Index `idx_games_category_id` pada `category_id`.
  - Composite index `idx_games_active_sort` pada `(is_active, sort_order)`.
  - Composite index `idx_games_featured_active` pada `(is_featured, is_active)`.
- `admins`:
  - Unique index `uq_admins_username` pada `username`.
  - Index `idx_admins_active` pada `is_active`.
- `scores`:
  - Composite index `idx_scores_player_created` pada `(player_id, created_at)`.
  - Composite index `idx_scores_player_game_score` pada `(player_id, game_id, score)`.
  - Composite index `idx_scores_game_score_created` pada `(game_id, score, created_at)`.
  - Index `idx_scores_created_at` pada `created_at`.
- `score_submissions`:
  - Unique index `uq_score_submissions_nonce` pada `play_nonce`.
  - Composite index `idx_score_submissions_player_created` pada `(player_id, created_at)`.
  - Composite index `idx_score_submissions_game_created` pada `(game_id, created_at)`.
- `admin_sessions`:
  - Unique index `uq_admin_sessions_token_hash` pada `session_token_hash`.
  - Composite index `idx_admin_sessions_admin_expires` pada `(admin_id, expires_at)`.
  - Index `idx_admin_sessions_expires_at` pada `expires_at` untuk pembersihan sesi kedaluwarsa.
- `admin_audit_logs`:
  - Composite index `idx_admin_audit_admin_created` pada `(admin_id, created_at)`.
  - Composite index `idx_admin_audit_entity` pada `(entity_type, entity_id)`.
  - Index `idx_admin_audit_created_at` pada `created_at`.
- `game_reviews`:
  - Unique index `uq_game_reviews_game_player` pada `(game_id, player_id)` untuk menegakkan satu review per pemain per game.
  - Composite index `idx_game_reviews_game_visible_created` pada `(game_id, is_visible, created_at)` untuk daftar review publik dan agregat per game.
  - Composite index `idx_game_reviews_player_created` pada `(player_id, created_at)`.
  - Composite index `idx_game_reviews_visible_created` pada `(is_visible, created_at)` untuk tampilan moderasi admin.
- Bomb Party (`bp_*`):
  - `bp_rooms`: unique `code`; composite `(status, expires_at)` untuk cleanup; `host_player_id`.
  - `bp_room_players`: unique `(room_id, player_id)` dan `(room_id, seat_no)`; `(player_id, status)`; `(room_id, role, status)`.
  - `bp_matches`: `(room_id, id)`; `(status, updated_at)`.
  - `bp_turns`: unique `(match_id, turn_no)`; `(match_id, status)`; `(status, hard_deadline_at)` untuk lookup timeout; `(player_id, created_at)`.
  - `bp_words`: unique `(match_id, word)`, `(turn_id, player_id)`, `(player_id, client_action_id)`; `(match_id, created_at)`.
  - `bp_match_players`: unique `(match_id, player_id)` dan `(match_id, seat_no)`; `(match_id, placement)`; `(player_id, match_id)`.
  - `bp_player_stats`: PK `player_id`; `(wins, words_valid)` untuk leaderboard.
  - `bp_dictionary`: PK `(word, language)`; `word_len`; `(language, word)` untuk lookup per bahasa.
  - `bp_prompts`: PK `(prompt, language)`; `(is_active, word_count)`; `(language, is_active, word_count)`. Index `(language, word)`/`(language, is_active, word_count)` ditambahkan migrasi `2026-12-20_phase-bomb-party-language.sql`.

Jangan menambahkan index tanpa kebutuhan query yang jelas. Index mempercepat pencarian tertentu, tetapi menambah biaya saat insert/update.

## 6. Leaderboard Rules

### Per-game leaderboard

Ranking menampilkan skor tertinggi masing-masing pemain pada satu game aktif (`games.is_active = 1`).

### Global leaderboard

Global leaderboard menghitung jumlah skor terbaik pemain pada setiap game aktif (`games.is_active = 1`).

Aturan MVP yang digunakan secara konsisten:
- Hanya game aktif (`games.is_active = 1`) yang dihitung pada per-game leaderboard dan global leaderboard.
- Per-game leaderboard: satu baris per pemain berisi skor tertinggi (`MAX(score)`) pada game tersebut.
- Global leaderboard: satu baris per pemain berisi jumlah skor terbaik (`SUM(best_score)`) dari setiap game aktif yang pernah dimainkan.
- Tampilkan nickname dan nilai ranking.
- **Aturan tie-breaker seragam:** jika dua pemain memiliki skor terbaik yang sama, prioritaskan pemain yang mencapai skor tersebut lebih dahulu (`achieved_at ASC` untuk per-game, dan `reached_at ASC` yaitu waktu pencapaian skor terbaik terakhir untuk global), lalu `player_id ASC` sebagai penentu akhir yang deterministik.

**Keterbatasan MVP Global Leaderboard:**
Penjumlahan langsung skor terbaik antar game bersifat sederhana untuk menjaga kompleksitas backend tetap rendah. Karena setiap game memiliki mekanik dan skala skor yang berbeda, game dengan rentang nilai poin yang lebih besar dapat memberi bobot lebih tinggi pada total skor global. Normalisasi skor atau sistem poin berbobot belum diterapkan pada MVP.

## 7. Basic Query Examples

### Get active games

```sql
SELECT id, title, slug, description, instructions, controls, thumbnail, game_path
FROM games
WHERE is_active = 1
ORDER BY sort_order ASC, title ASC;
```

### Get game by slug

```sql
SELECT g.*, c.name AS category_name
FROM games AS g
LEFT JOIN categories AS c ON c.id = g.category_id
WHERE g.slug = ?
  AND g.is_active = 1
LIMIT 1;
```

### Get recent player scores

```sql
SELECT s.id, g.title, s.score, s.duration_seconds, s.created_at
FROM scores AS s
INNER JOIN games AS g ON g.id = s.game_id
WHERE s.player_id = ?
ORDER BY s.created_at DESC
LIMIT 20;
```

### Get best score per player for an active game

```sql
SELECT
    p.id AS player_id,
    p.nickname,
    pb.best_score,
    MIN(s.created_at) AS achieved_at
FROM (
    SELECT s1.player_id, MAX(s1.score) AS best_score
    FROM scores AS s1
    INNER JOIN games AS g ON g.id = s1.game_id
    WHERE s1.game_id = ?
      AND g.is_active = 1
    GROUP BY s1.player_id
) AS pb
INNER JOIN scores AS s
    ON s.player_id = pb.player_id
    AND s.game_id = ?
    AND s.score = pb.best_score
INNER JOIN players AS p
    ON p.id = pb.player_id
GROUP BY p.id, p.nickname, pb.best_score
ORDER BY pb.best_score DESC, achieved_at ASC, p.id ASC
LIMIT 100;
```

### Get global leaderboard (active games only)

```sql
SELECT
    p.id AS player_id,
    p.nickname,
    SUM(pb_time.best_score) AS total_best_score,
    MAX(pb_time.achieved_at) AS reached_at
FROM (
    SELECT
        pb.player_id,
        pb.game_id,
        pb.best_score,
        MIN(s.created_at) AS achieved_at
    FROM (
        SELECT s1.player_id, s1.game_id, MAX(s1.score) AS best_score
        FROM scores AS s1
        INNER JOIN games AS g ON g.id = s1.game_id
        WHERE g.is_active = 1
        GROUP BY s1.player_id, s1.game_id
    ) AS pb
    INNER JOIN scores AS s
        ON s.player_id = pb.player_id
        AND s.game_id = pb.game_id
        AND s.score = pb.best_score
    GROUP BY pb.player_id, pb.game_id, pb.best_score
) AS pb_time
INNER JOIN players AS p
    ON p.id = pb_time.player_id
GROUP BY p.id, p.nickname
ORDER BY total_best_score DESC, reached_at ASC, p.id ASC
LIMIT 100;
```

## 8. Score Submission Flow

1. Ketika pemain memulai permainan, backend membuat `play_nonce` sekali pakai dan menyimpan `nonce` beserta waktu mulai di PHP session.
2. Game selesai di browser.
3. Frontend mengirim `play_nonce`, game identifier, skor, dan durasi ke endpoint PHP (sementara cookie token guest `HttpOnly` terkirim otomatis oleh browser).
4. Backend memvalidasi format request, CSRF policy, autentikasi guest, `player_id`, `game_slug`, `score`, dan `duration_seconds`.
5. Backend membaca token guest dari cookie `HttpOnly`, melakukan hash token, dan mencari pemain berdasarkan `guest_token_hash` (memverifikasi kecocokan `player`).
6. Backend mencari `score_submissions.play_nonce`. Jika submission committed:
   - payload hash identik mengembalikan `response_json` submission pertama;
   - payload berbeda ditolak;
   - tidak ada insert skor baru.
7. Untuk nonce baru, backend memvalidasi `play_nonce`, game/session ownership, waktu mulai, anti-replay, kewajaran skor/durasi sesuai aturan game, dan rate limiting. Skor frontend tidak dianggap data tepercaya.
8. Backend memastikan game tersedia dan aktif.
9. Dalam satu transaksi InnoDB, backend menyimpan `scores` dan `score_submissions` (`payload_hash`, `player_id`, `game_id`, `score_id`, `response_json`, `created_at`, dan `play_nonce`).
10. Jika insert gagal atau transaksi rollback sebelum commit, tidak ada reservasi `score_submissions`; retry dapat diproses. Jika commit berhasil tetapi response hilang, retry nonce + payload identik mengembalikan hasil sebelumnya.
11. Nonce di `pg_play_sessions` tidak dihapus sebelum commit; dihapus setelah commit/replay. Request bersamaan dengan nonce sama dilindungi unique key `uq_score_submissions_nonce`.
12. Backend mengembalikan respons berhasil atau error yang aman.

Jangan menerima `player_id` sebagai satu-satunya bukti identitas. Gunakan token guest dari cookie `HttpOnly` dan `play_nonce` sekali pakai yang diverifikasi server.

## 9. Database Setup

1. Jalankan Apache dan MySQL melalui XAMPP.
2. Buka phpMyAdmin.
3. Buat database bernama `playground_db` dengan charset `utf8mb4`.
4. Pilih database tersebut.
5. **Fresh install (database kosong):** import `database/schema.sql` (18 tabel, sudah termasuk PK komposit dan kolom `language`), lalu `database/seed.sql` (6 kategori + 7 game; `bomb-party` `is_active = 1`, `is_featured = 1`, `sort_order = 7`), lalu impor 5 file SQL Bomb Party dari `database/seeds/bomb-party/`:
   - `dictionary/bomb_party_dictionary_001.sql` (90,000 kata `id`)
   - `dictionary/bomb_party_dictionary_002.sql` (44,025 kata `id`)
   - `dictionary/bomb_party_dictionary_en_001.sql` (67,951 kata `en`)
   - `prompts/bomb_party_prompts_001.sql` (18,252 prompt `id`; 2,239 aktif)
   - `prompts/bomb_party_prompts_en_001.sql` (200 prompt `en`; 200 aktif)
   `manifest.json` adalah inventaris 6 file paket seed (bukan file SQL). File seed Indonesian memakai `ON DUPLICATE KEY UPDATE` (aman di-refresh); file seed English memakai `INSERT INTO` biasa sehingga hanya diimpor sekali saat data `en` belum ada.
6. **Database existing (sudah berisi data):** jangan pernah mengimpor ulang `schema.sql` karena bersifat destruktif. Backup dulu, lalu terapkan 9 migration di `database/migrations/` secara berurutan:
   1. `2026-12-11_phase-4.8_game_reviews.sql`
   2. `2026-12-11_phase-5.1_score_submissions.sql`
   3. `2026-12-15_phase-4.9a_bomb_party_foundation.sql`
   4. `2026-12-15_phase-4.9b_bomb_party_lobby.sql`
   5. `2026-12-17_phase-4.9d_bomb_party_rematch.sql`
   6. `2026-12-19_phase-9e-2_bomb_party_lives.sql`
   7. `2026-12-20_phase-bomb-party-language.sql`
   8. `2026-12-20_phase-bomb-party-dictionary-pk.sql`
   9. `2026-12-20_phase-bomb-party-prompts-pk.sql`

   Migration `language` wajib dijalankan sebelum dua migration PK komposit. Setelah migration, impor 5 file SQL seed Bomb Party; file Indonesian (`dictionary_001`, `dictionary_002`, `prompts_001`) memakai `ON DUPLICATE KEY UPDATE` sehingga dapat diulang/di-refresh, sedangkan file English (`dictionary_en_001`, `prompts_en_001`) memakai `INSERT INTO` biasa sehingga hanya diimpor satu kali saat data `en` belum ada. Jangan menjalankan `seed.sql` pada database yang sudah berisi `slug` yang sama.
7. Verifikasi hasil: 18 tabel, 6 kategori, 7 game (`bomb-party` aktif/featured/sort 7), `admins = 0`, `bp_dictionary` = 201,976 (134,025 `id` + 67,951 `en`), `bp_prompts` = 18,452 (2,239 aktif `id` + 200 aktif `en`), PK komposit dan kolom `language`/`ready`/`rematch_expires_at`/`lives_remaining` ada.
8. Bomb Party dipublikasikan lewat `config/bomb_party.php` (`enabled => true`, `controlled_test.enabled => false`); tidak ada allowlist. Data pack dan lisensi: `database/data/bomb-party/hunspell-id/` (LGPL-3.0-only) dan `database/data/bomb-party/en/esdb/COPYING` (ESDB/MIT-like). Builder `tools/build-bomb-party-lexicon.php`, `tools/build-english-dictionary.php`, dan `tools/build-english-prompts.php` hanya untuk regenerasi seed, bukan runtime.

Jangan memasukkan password admin default ke `seed.sql`. Akun admin pertama dibuat menggunakan mekanisme setup token sekali pakai dengan `password_hash()` dan diverifikasi menggunakan `password_verify()`.

## 10. Future Considerations

Fitur berikut belum wajib untuk MVP:
- Achievement dan badges.
- Daily challenges.
- Game sessions dan anti-cheat event logs.
- Avatar pemain.
- Recovery identity guest.
- Multiplayer real-time berbasis push (WebSocket/SSE); Bomb Party memakai polling terbatas.
- Analytics event detail.

Tambahkan tabel baru hanya jika fitur tersebut benar-benar masuk scope.

## 11. Important Implementation Notes

- Gunakan PDO prepared statements.
- Gunakan transaksi database jika satu proses mengubah beberapa tabel.
- Simpan waktu menggunakan timezone **UTC** secara konsisten di database, lalu konversi ke timezone tampilan di layer aplikasi jika diperlukan.
- Konfigurasikan PHP (`date_default_timezone_set('UTC')`) dan koneksi PDO MySQL (`SET time_zone = '+00:00'` melalui `PDO::MYSQL_ATTR_INIT_COMMAND` atau dieksekusi langsung setelah inisialisasi PDO) agar `DATETIME`, `CURRENT_TIMESTAMP`, dan `NOW()` selalu konsisten di XAMPP maupun InfinityFree.
- Jangan menyimpan file gambar/audio sebagai BLOB.
- Jangan menyimpan token mentah.
- Jangan menghapus game yang memiliki riwayat skor; nonaktifkan saja.
- Perbarui dokumen ini setiap kali struktur database berubah.
