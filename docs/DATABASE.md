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
- Autentikasi administrator dan sesi admin.

## 2. Database Tables

Database terdiri dari tujuh tabel utama:

| Table | Purpose |
|---|---|
| `players` | Menyimpan identitas pemain guest |
| `categories` | Menyimpan kategori game |
| `games` | Menyimpan metadata game |
| `scores` | Menyimpan hasil permainan |
| `admins` | Menyimpan akun administrator |
| `admin_sessions` | Menyimpan sesi autentikasi admin |
| `admin_audit_logs` | Mencatat log audit operasi sensitif admin |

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

## 4. Entity Relationships

```text
categories
    1
    |
    |------< games
                 1
                 |
                 |------< scores >------ 1 players

admins
    1
    |
    |------< admin_sessions
    |
    |------< admin_audit_logs
```

Relationship:
- `categories.id` → `games.category_id`
- `games.id` → `scores.game_id`
- `players.id` → `scores.player_id`
- `admins.id` → `admin_sessions.admin_id`
- `admins.id` → `admin_audit_logs.admin_id`

Foreign key menggunakan InnoDB. Penghapusan kategori mengatur `games.category_id` menjadi NULL. Penghapusan pemain/admin akan menghapus data turunannya sesuai aturan foreign key. Untuk game yang sudah mempunyai skor, gunakan status nonaktif alih-alih menghapus game.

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
- `admin_sessions`:
  - Unique index `uq_admin_sessions_token_hash` pada `session_token_hash`.
  - Composite index `idx_admin_sessions_admin_expires` pada `(admin_id, expires_at)`.
  - Index `idx_admin_sessions_expires_at` pada `expires_at` untuk pembersihan sesi kedaluwarsa.
- `admin_audit_logs`:
  - Composite index `idx_admin_audit_admin_created` pada `(admin_id, created_at)`.
  - Composite index `idx_admin_audit_entity` pada `(entity_type, entity_id)`.
  - Index `idx_admin_audit_created_at` pada `created_at`.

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
4. Backend memvalidasi format request, CSRF policy, dan rate limiting untuk submit skor.
5. Backend membaca token guest dari cookie `HttpOnly`, melakukan hash token, dan mencari pemain berdasarkan `guest_token_hash` (memverifikasi kecocokan `player`).
6. Backend memvalidasi `play_nonce` dan waktu mulai dari PHP session lalu langsung menginvalidasi `nonce` agar hanya dapat digunakan satu kali.
7. Backend memastikan game tersedia dan aktif.
8. Backend memvalidasi kewajaran skor dan durasi sesuai aturan game (skor dari frontend tidak dianggap data tepercaya).
9. Backend menyimpan hasil ke tabel `scores`.
10. Backend mengembalikan respons berhasil atau error yang aman.

Jangan menerima `player_id` sebagai satu-satunya bukti identitas. Gunakan token guest dari cookie `HttpOnly` dan `play_nonce` sekali pakai yang diverifikasi server.

## 9. Database Setup

1. Jalankan Apache dan MySQL melalui XAMPP.
2. Buka phpMyAdmin.
3. Buat database bernama `playground_db` dengan charset `utf8mb4`.
4. Pilih database tersebut.
5. Import `database/schema.sql`.
6. Import `database/seed.sql` untuk data kategori dan game awal.
7. Periksa apakah keenam tabel sudah terbentuk.

Jangan memasukkan password admin default ke `seed.sql`. Akun admin pertama dibuat menggunakan mekanisme setup token sekali pakai dengan `password_hash()` dan diverifikasi menggunakan `password_verify()`.

## 10. Future Considerations

Fitur berikut belum wajib untuk MVP:
- Achievement dan badges.
- Daily challenges.
- Game sessions dan anti-cheat event logs.
- Avatar pemain.
- Recovery identity guest.
- Multiplayer.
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
