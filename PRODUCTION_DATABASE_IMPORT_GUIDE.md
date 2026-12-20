# PRODUCTION DATABASE IMPORT GUIDE — PLAYGROUND

**Target:** InfinityFree — `less.rf.gd`
**Database:** `if0_43270392_playground` @ `sql307.infinityfree.com:3306`
**Repository baseline:** branch `main`, HEAD `2651e2a51c3d270bac730d253250d5f11b425dcf` (`2651e2a`)
plus working-tree R3.1 schema/seed/manifest/documentation sync (uncommitted during R3.1).
**Fase dokumen:** R3.1 — Schema, Seed, Manifest, Deployment Docs Sync (2026-12-20).
**Sifat dokumen:** panduan operasional. **R3.1 tidak melakukan koneksi, import, migration,
fresh-install test, atau perubahan apa pun pada database lokal maupun production.** Verifikasi
fresh-install aktual adalah lingkup R3.2 dan belum dijalankan.

> **PENTING:** Dokumen ini tidak memuat password database. Placeholder
> `<INFINITYFREE_DB_PASSWORD>` hanya diganti di file `config/database.local.php`
> yang dibuat langsung di server. Jangan pernah menaruh password asli di dokumen,
> Git, laporan, screenshot, tiket, atau chat.

---

## 1. Ringkasan Target Produksi

| Pengaturan | Nilai |
|---|---|
| Host | `sql307.infinityfree.com` |
| Port | `3306` |
| Database | `if0_43270392_playground` |
| Username | `if0_43270392` |
| Password | `<INFINITYFREE_DB_PASSWORD>` (hanya di server, tidak di repo) |
| Charset | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` |
| Engine | InnoDB |

Database ini **harus tetap terpisah** dari database hosting lama/testing site.
Jangan pernah memilih database lama di phpMyAdmin.

Kebijakan fitur saat ini: **Bomb Party PUBLIC**, bilingual Indonesian (`id`) dan English (`en`),
tanpa allowlist. `config/bomb_party.php`: `enabled => true`,
`controlled_test.enabled => false`. Row `games` slug `bomb-party`: `is_active = 1`,
`is_featured = 1`, `sort_order = 7`.

---

## 2. Prasyarat dan Pilihan Jalur

1. Akses ke InfinityFree Client Area / Control Panel untuk akun hosting `less.rf.gd`.
2. Database `if0_43270392_playground` sudah ada dan dapat dibuka melalui phpMyAdmin.
3. **Tentukan jalur terlebih dahulu** dengan query read-only di tab SQL:

   ```sql
   SHOW TABLES;
   ```

   - **0 tabel (database kosong)** → gunakan **§4 Fresh Install (Database Kosong)**.
   - **Sudah ada tabel/data** → gunakan **§5 Upgrade (Database Existing)**. **Jangan pernah**
     menjalankan `database/schema.sql` pada database ini karena file tersebut menghapus
     18 tabel (`DROP TABLE IF EXISTS`).
4. **Backup penuh database production** sebelum menjalankan SQL apa pun, dan verifikasi
   backup dapat dibaca. Jangan menyimpan file backup SQL di dalam `htdocs/`.
5. User database `if0_43270392` memiliki hak penuh pada database tersebut (standar database
   InfinityFree; verifikasi di control panel).
6. File SQL dari repository tersedia utuh; ukuran dan SHA-256 dapat dicek di §3.

Status production DB **tidak diverifikasi ulang dan tidak diubah pada R3.1**. Jangan
menganggap data production sudah sesuai target sebelum menjalankan verifikasi §6 pada
database yang benar dan dengan persetujuan eksplisit.

---

## 3. Daftar File, Hash, dan Urutan

### 3.1 Schema dan seed platform

| File | Ukuran | SHA-256 | Isi | Aturan |
|---|---:|---|---|---|
| `database/schema.sql` | 18,506 B | `2ed64e712eacb45041ecc3f0093d09f5895ee7faa850831e6e0006e37c7141bd` | 18 `DROP TABLE IF EXISTS` + 18 `CREATE TABLE`; sudah memuat kolom `language`, PK komposit, index bilingual | **Reset penuh — hanya untuk database kosong/fresh install atau reset yang disetujui.** Jangan dijalankan pada DB berisi data |
| `database/seed.sql` | 4,542 B | `a565847ba53c9c80eb1253b9aaa67f2015c891443c2f6d743eff516a9376ed02` | 6 kategori + 7 game; `bomb-party` `is_active = 1`, `is_featured = 1`, `sort_order = 7`; deskripsi/instruksi PUBLIC bilingual | **Sekali jalan pada database kosong setelah schema.** Memakai `INSERT` biasa tanpa `ON DUPLICATE KEY UPDATE` — jangan diimpor ulang bila `slug` sudah ada |

Catatan schema:

- Total **18 tabel**: 9 tabel platform (`players`, `categories`, `games`, `admins`,
  `scores`, `score_submissions`, `game_reviews`, `admin_sessions`, `admin_audit_logs`) dan
  9 tabel Bomb Party (`bp_rooms`, `bp_room_players`, `bp_matches`, `bp_match_players`,
  `bp_turns`, `bp_words`, `bp_player_stats`, `bp_dictionary`, `bp_prompts`).
- `bp_dictionary` memiliki **PRIMARY KEY komposit `(word, language)`**; `bp_prompts` memiliki
  **PRIMARY KEY komposit `(prompt, language)`**. `bp_rooms`, `bp_dictionary`, dan
  `bp_prompts` memiliki kolom `language` (`id`/`en`).
- `database/schema.sql` tidak membuat akun admin default.

### 3.2 Migration additif — 9 file, urutan wajib untuk upgrade

Total **9 file, 24.267 byte**. Semua migration bersifat additive dan idempotent
(guard `information_schema`), tetapi urutan diterapkan berurutan seperti tabel ini:

| # | File | Bytes | SHA-256 | Perubahan |
|---:|---|---:|---|---|
| 1 | `database/migrations/2026-12-11_phase-4.8_game_reviews.sql` | 1,443 | `fab63aaa3751b60863911c436b20355b0947fd1cb4d95359a6ba4788dd26afa6` | Tabel `game_reviews` |
| 2 | `database/migrations/2026-12-11_phase-5.1_score_submissions.sql` | 1,300 | `dbecb172c53275449bbd43ae7eeca1a3681c058d55a59feb0e9cd56e280bfd52` | Tabel `score_submissions` |
| 3 | `database/migrations/2026-12-15_phase-4.9a_bomb_party_foundation.sql` | 9,832 | `668b9da8e85b6712118f2a907d08e32510fe9f66dcd8254a2aef3440fccf7351` | 9 tabel `bp_*` |
| 4 | `database/migrations/2026-12-15_phase-4.9b_bomb_party_lobby.sql` | 926 | `fbf92ba068af063381e79242d231b7248656a4dbc5453f265f13d8ecaf9bb591` | Kolom `bp_room_players.ready` |
| 5 | `database/migrations/2026-12-17_phase-4.9d_bomb_party_rematch.sql` | 1,274 | `1ee491e0c3a3c7c44fab61d4f736f4807be3782dee7de5a9e2a9e390d8751a05` | Kolom `bp_rooms.rematch_expires_at` |
| 6 | `database/migrations/2026-12-19_phase-9e-2_bomb_party_lives.sql` | 1,220 | `5a7a84e92629f7b9551edcba5e7d8947d41cbd36f1281a0b14f5329c83e2c5a3` | Kolom `bp_match_players.lives_remaining` default 3 |
| 7 | `database/migrations/2026-12-20_phase-bomb-party-language.sql` | 3,762 | `2b14ed85f49092f9423fcef34a634824150b4b5110994440d73c3a90aa22f4e5` | Kolom `language` pada `bp_rooms`, `bp_dictionary`, `bp_prompts` + index |
| 8 | `database/migrations/2026-12-20_phase-bomb-party-dictionary-pk.sql` | 2,312 | `e4cdbd5c5948d00559479cab83bbd6f5566af2648d47313f795d07f3a66712b6` | PK `bp_dictionary` menjadi `(word, language)` |
| 9 | `database/migrations/2026-12-20_phase-bomb-party-prompts-pk.sql` | 2,198 | `af786629220bb3b6f1120ec698f2819e07e8c55bb9ad670ed4612848e17cbca9` | PK `bp_prompts` menjadi `(prompt, language)` |

**Urutan kritis:** migration #7 (`language`) wajib dijalankan **sebelum** #8 dan #9 karena
kedua migration PK komposit memasukkan kolom `language` ke primary key. Database baru yang
memakai `database/schema.sql` sudah memiliki seluruh kolom, PK komposit, dan index ini.

### 3.3 Paket seed Bomb Party — 5 file SQL + manifest = 6 file (5.003.221 byte)

| # | File | Bytes | SHA-256 | Data | Idempotensi |
|---:|---|---:|---|---|---|
| 1 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_001.sql` | 1,897,281 | `3348f9def2babed11d956c1073a8ede211c296f3f743d0aa1cfab1891f47befb` | 90,000 kata `id` | `ON DUPLICATE KEY UPDATE` |
| 2 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_002.sql` | 934,930 | `62b1f6b16f90c70f0ef654bab652c0d3a1766b7a01cc7f5b9ffb34be63bb68e8` | 44,025 kata `id` | `ON DUPLICATE KEY UPDATE` |
| 3 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_en_001.sql` | 1,911,973 | `810a8a54af36e7d19087b594c4ee1bf648c1324746acf897eb27d91a2a960e8a` | 67,951 kata `en` | `INSERT INTO` biasa; sekali jalan saat data `en` belum ada |
| 4 | `database/seeds/bomb-party/prompts/bomb_party_prompts_001.sql` | 248,350 | `45f9e819ef752d1439a9a3f21d2b1b41fc67aa24463b5cbf9d6d0064363ebc17` | 18,252 prompt `id` (2,239 aktif) | `ON DUPLICATE KEY UPDATE` |
| 5 | `database/seeds/bomb-party/prompts/bomb_party_prompts_en_001.sql` | 5,303 | `249592156595cbd3e2daa4fec62d70bf40a5912c4a27f94cb6c36b7ced701196` | 200 prompt `en` (200 aktif) | `INSERT INTO` biasa; sekali jalan saat data `en` belum ada |
| 6 | `database/seeds/bomb-party/manifest.json` | 5,384 | `39abe192bd57c879685f4c5f3d90d36bde3c255d9d9ea403c972d3af0cdb705c` | Inventaris metadata dua bahasa | Bukan SQL; validasi JSON |

**Total data target:**

| Bahasa | Kata | Prompt | Prompt aktif |
|---|---:|---:|---:|
| Indonesian (`id`) | 134,025 | 18,252 | 2,239 |
| English (`en`) | 67,951 | 200 | 200 |
| **Total** | **201,976** | **18,452** | **2,439** |

Catatan:

- Total 5 file SQL seed = **4,997,837 byte**; termasuk `manifest.json` = **5,003,221 byte**
  (6 file paket seed). File terbesar: `bomb_party_dictionary_en_001.sql` (1,911,973 B ≈ 1.82 MiB).
- Seed Indonesian (`dictionary_001`, `dictionary_002`, `prompts_001`) memakai
  `ON DUPLICATE KEY UPDATE` sehingga aman diimpor ulang/di-refresh **dengan skema/PK yang
  sudah benar**. Seed English (`dictionary_en_001`, `prompts_en_001`) memakai `INSERT INTO`
  biasa tanpa upsert, jadi hanya sekali jalan saat data `en` belum ada; mengulangnya akan
  gagal pada primary key. Prompt `is_active = 1` hanya untuk prompt yang memenuhi
  `word_count >= 30` dan minimal 8 kata umum (`is_common = 1`) pada bahasa yang sama.
- Tidak ada file SQL yang memuat `USE`, `CREATE DATABASE`, `DROP DATABASE`, `DELIMITER`,
  `DEFINER`, `GRANT`, atau `CREATE USER`. Database target harus dipilih di phpMyAdmin
  sebelum import.
- Jangan mengubah isi file SQL. Jangan menjalankan `database/seed.sql` ulang pada database
  yang sudah berisi `slug` game; lihat jalur upgrade §5 untuk pembaruan row `bomb-party`.

---

## 4. Fresh Install — HANYA Database Kosong

Jalankan **hanya** bila `SHOW TABLES` menghasilkan 0 baris. Backup tetap disarankan bila ada
keraguan.

### Langkah 0 — Buka phpMyAdmin dan pilih database yang benar

1. Login ke InfinityFree Client Area / Control Panel.
2. Buka phpMyAdmin untuk database `if0_43270392_playground`.
3. Di panel kiri, **pilih database `if0_43270392_playground`** dan pastikan nama database
   tampil di breadcrumb/header.
4. Jangan membuka atau memilih database milik site testing lama.
5. Jalankan `SHOW TABLES;` dan pastikan hasilnya kosong. Jika sudah ada tabel, **STOP** dan
   gunakan §5 Upgrade.

### Langkah 1 — Import `database/schema.sql`

1. Buka tab **Import**, pilih `database/schema.sql`.
2. Format **SQL**, character set **utf8mb4**, lalu klik **Go / Import**.
3. Tunggu sampai sukses. Hasil: **18 tabel** terbentuk dengan InnoDB / `utf8mb4_unicode_ci`.
4. Jika import gagal di tengah, database kosong boleh di-reset dengan menjalankan ulang
   `database/schema.sql` (18 DROP + 18 CREATE, termasuk `score_submissions`). **Aturan retry
   ini hanya untuk fresh install/kosong**; jangan dilakukan pada DB berisi data.

### Langkah 2 — Import `database/seed.sql` (sekali jalan)

1. Masih di database yang sama, buka tab **Import**.
2. Pilih `database/seed.sql`; format SQL; karakter `utf8mb4`; klik **Go**.
3. Jangan menjalankan import ini dua kali. `seed.sql` memakai `INSERT` biasa tanpa
   `ON DUPLICATE KEY UPDATE`; import ulang akan gagal pada unique key `slug`.
4. Hasil: 6 kategori + 7 game; row `bomb-party` aktif (`is_active = 1`, `is_featured = 1`,
   `sort_order = 7`) dengan deskripsi/instruksi PUBLIC bilingual.

### Langkah 3 — Import kamus dan prompt Bomb Party (berurutan)

Import 5 file SQL berikut dari `database/seeds/bomb-party/`:

1. `dictionary/bomb_party_dictionary_001.sql` — 90,000 kata `id`
2. `dictionary/bomb_party_dictionary_002.sql` — 44,025 kata `id`
3. `dictionary/bomb_party_dictionary_en_001.sql` — 67,951 kata `en`
4. `prompts/bomb_party_prompts_001.sql` — 18,252 prompt `id` (2,239 aktif)
5. `prompts/bomb_party_prompts_en_001.sql` — 200 prompt `en` (200 aktif)

Seed Indonesian (`dictionary_001`, `dictionary_002`, `prompts_001`) memakai
`ON DUPLICATE KEY UPDATE` sehingga aman di-refresh/diimpor ulang selama PK komposit sudah
benar. Seed English (`dictionary_en_001`, `prompts_en_001`) memakai `INSERT INTO` biasa dan
hanya sekali jalan saat data `en` belum ada; jangan mengulangnya tanpa rekonsiliasi. Jika
import gagal di tengah saat database masih kosong, reset lewat `schema.sql` lalu ulangi; jangan
melakukan reset itu pada database berisi data (berhenti, pulihkan backup, dan review). Pastikan
`bp_dictionary` dan `bp_prompts` sudah memiliki PK komposit dari `schema.sql` sebelum import.

### Catatan batas upload phpMyAdmin

- File terbesar seed adalah `bomb_party_dictionary_en_001.sql` **1,911,973 byte (~1.82 MiB)**;
  file migration terbesar 9,832 B; schema 18,506 B; seed platform 4,542 B.
- Batas upload/import phpMyAdmin dan batas eksekusi InfinityFree **belum diuji** pada R3.1.
- Jika phpMyAdmin menolak file karena ukuran/waktu: **jangan mengubah file SQL**. Catat pesan
  error dan gunakan metode import resmi yang disediakan hosting atau laporkan untuk
  penyesuaian. Pada database kosong, reset lewat `schema.sql` sebelum mencoba lagi; pada
  database berisi data, berhenti, pulihkan backup, dan review. Jangan mengulang import file
  English secara buta bila record sebagian sudah masuk.

---

## 5. Upgrade — Database Existing yang Sudah Berisi Data

**Jangan pernah mengimpor ulang `database/schema.sql` ke database yang sudah berisi data.**
`schema.sql` menghapus 18 tabel terlebih dahulu. Jalur ini memakai migration additive dan
seed Bomb Party (seed Indonesian upsert; seed English sekali jalan saat data `en` belum ada).

### Langkah 1 — Backup dan inventaris read-only

1. Backup penuh database `if0_43270392_playground` melalui phpMyAdmin/control panel, unduh
   salinan, dan verifikasi dapat dibaca. Jangan menaruh backup di `htdocs/`.
2. Pilih database yang benar di phpMyAdmin.
3. Catat kondisi awal secara read-only:

   ```sql
   SHOW TABLES;
   SELECT COUNT(*) AS table_count
   FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = DATABASE();
   ```

   Jika database sudah memiliki data penting, lanjutkan hanya setelah backup terverifikasi.
   Jangan menjalankan `seed.sql` pada database ini.

### Langkah 2 — Terapkan 9 migration secara berurutan

Import/eksekusi setiap file migration §3.2 **persis sesuai urutan #1 sampai #9** melalui tab
Import atau tab SQL. Semua migration kecil (maksimum 9,832 B) dan idempotent; jika satu
migration gagal, hentikan, catat pesan error, jangan melompati migration berikutnya.

Urutan wajib:

1. `2026-12-11_phase-4.8_game_reviews.sql`
2. `2026-12-11_phase-5.1_score_submissions.sql`
3. `2026-12-15_phase-4.9a_bomb_party_foundation.sql`
4. `2026-12-15_phase-4.9b_bomb_party_lobby.sql`
5. `2026-12-17_phase-4.9d_bomb_party_rematch.sql`
6. `2026-12-19_phase-9e-2_bomb_party_lives.sql`
7. `2026-12-20_phase-bomb-party-language.sql`
8. `2026-12-20_phase-bomb-party-dictionary-pk.sql`
9. `2026-12-20_phase-bomb-party-prompts-pk.sql`

Catatan:

- Migration #7 menambahkan kolom `language` dengan default `id` pada `bp_rooms`,
  `bp_dictionary`, dan `bp_prompts`, serta index `(language, word)` dan
  `(language, is_active, word_count)`. Data lama tetap ada dan dianggap `id`.
- Migration #8 dan #9 menampilkan hasil `SELECT` key `PRIMARY`; pastikan urutan kolom
  `word, language` untuk `bp_dictionary` dan `prompt, language` untuk `bp_prompts`.
- Tidak ada migration yang mengubah atau menghapus data tabel platform existing.

### Langkah 3 - Import seed Bomb Party (seed Indonesian upsert; seed English sekali jalan)

Setelah migration #9 berhasil, impor 5 file SQL seed Bomb Party §3.3 secara berurutan
(wajib mencakup dua file English yang baru):

1. `dictionary/bomb_party_dictionary_001.sql`
2. `dictionary/bomb_party_dictionary_002.sql`
3. `dictionary/bomb_party_dictionary_en_001.sql`
4. `prompts/bomb_party_prompts_001.sql`
5. `prompts/bomb_party_prompts_en_001.sql`

File Indonesian memakai `ON DUPLICATE KEY UPDATE` sehingga dapat di-refresh/diulang sesuai PK
komposit `(word/prompt, language)`. File English memakai `INSERT INTO` biasa sehingga hanya
boleh dijalankan sekali saat data `en` belum ada; bila terputus atau gagal, berhenti, pulihkan
backup, dan review sebelum melanjutkan (jangan mengulang import English secara buta). Jangan
menjalankan `database/seed.sql` pada database ini karena `slug` sudah ada dan akan melanggar
unique key.

### Langkah 4 — Aktifkan/menyesuaikan row game `bomb-party`

`database/seed.sql` tidak boleh diimpor ulang pada DB existing. Untuk database yang sudah
memiliki row `bomb-party` dan kategori `Party`, perbarui **hanya row tersebut** setelah
backup, dengan nilai yang sama seperti `database/seed.sql`:

```sql
UPDATE `games`
SET `description` = 'Public multiplayer word game: build Indonesian or English words before the bomb goes off.',
    `instructions` = 'Create or join a 6-digit room with 2-8 players and choose Indonesian or English. You can also join a waiting room from the available rooms list. On your turn, type one word in the room language containing the prompt letters before the bomb timer runs out. Invalid words do not stop the timer. Each player starts with 3 lives; the last player standing wins.',
    `controls` = 'Desktop: Type a word and press Enter. Mobile: Tap the input and use the on-screen keyboard.',
    `thumbnail_url` = NULL,
    `game_path` = 'games/bomb-party/index.php',
    `is_active` = 1,
    `is_featured` = 1,
    `sort_order` = 7
WHERE `slug` = 'bomb-party';
```

Verifikasi dengan `SELECT ROW_COUNT();` dan query §6. Bila row tidak ditemukan atau kategori
`Party` belum ada, **jangan** menjalankan `seed.sql` secara buta; selesaikan secara manual
setelah review. Aplikasi juga harus memakai `config/bomb_party.php` dengan
`enabled => true`, `controlled_test.enabled => false` (tanpa allowlist) pada paket runtime.

---

## 6. Verifikasi Setelah Import/Upgrade

Jalankan di tab **SQL** phpMyAdmin (semua read-only, tidak mengubah data):

```sql
-- Harus 18
SELECT COUNT(*) AS table_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE();

-- Harus 6
SELECT COUNT(*) AS categories_count FROM categories;

-- Harus 7
SELECT COUNT(*) AS games_count FROM games;

-- Bomb Party harus is_active = 1, is_featured = 1, sort_order = 7
SELECT slug, is_active, is_featured, sort_order
FROM games
ORDER BY sort_order;

-- Harus 0 (tidak ada akun admin default)
SELECT COUNT(*) AS admins_count FROM admins;

-- Kamus: total 201,976; id 134,025; en 67,951
SELECT COUNT(*) AS dictionary_count FROM bp_dictionary;
SELECT language, COUNT(*) AS words
FROM bp_dictionary
GROUP BY language
ORDER BY language;

-- Prompt: total 18,452; id 18,252; en 200
SELECT COUNT(*) AS prompts_count FROM bp_prompts;
SELECT language, COUNT(*) AS prompts,
       SUM(is_active = 1) AS active_prompts
FROM bp_prompts
GROUP BY language
ORDER BY language;

-- Prompt aktif total harus 2,439 (id 2,239 + en 200)
SELECT COUNT(*) AS active_prompts_count
FROM bp_prompts
WHERE is_active = 1;

-- PK komposit harus urut word,language dan prompt,language
SELECT TABLE_NAME, COLUMN_NAME, SEQ_IN_INDEX
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND INDEX_NAME = 'PRIMARY'
  AND TABLE_NAME IN ('bp_dictionary', 'bp_prompts')
ORDER BY TABLE_NAME, SEQ_IN_INDEX;

-- Kolom hasil migration harus ada
SHOW COLUMNS FROM bp_rooms LIKE 'language';
SHOW COLUMNS FROM bp_dictionary LIKE 'language';
SHOW COLUMNS FROM bp_prompts LIKE 'language';
SHOW COLUMNS FROM bp_room_players LIKE 'ready';
SHOW COLUMNS FROM bp_rooms LIKE 'rematch_expires_at';
SHOW COLUMNS FROM bp_match_players LIKE 'lives_remaining'; -- default 3

-- Index bilingual harus ada
SHOW INDEX FROM bp_dictionary WHERE Key_name = 'idx_bp_dictionary_language_word';
SHOW INDEX FROM bp_prompts WHERE Key_name = 'idx_bp_prompts_language_active_count';

-- Semua harus InnoDB / utf8mb4_unicode_ci / 18
SELECT ENGINE, TABLE_COLLATION, COUNT(*) AS tables_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
GROUP BY ENGINE, TABLE_COLLATION;
```

Kriteria lulus:

- Jumlah tabel **18**, semuanya **InnoDB**, collation **`utf8mb4_unicode_ci`**.
- `categories` = **6**, `games` = **7**; row `bomb-party` `is_active = 1`,
  `is_featured = 1`, `sort_order = 7`.
- `admins` = **0** (akun admin pertama dibuat terpisah dengan setup token).
- `bp_dictionary` = **201,976** (`id` 134,025, `en` 67,951).
- `bp_prompts` = **18,452** (`id` 18,252 dengan 2,239 aktif; `en` 200 dengan 200 aktif);
  total `is_active = 1` = **2,439**.
- PK komposit `bp_dictionary (word, language)` dan `bp_prompts (prompt, language)` aktif.
- Kolom `language` (pada `bp_rooms`, `bp_dictionary`, `bp_prompts`), `bp_room_players.ready`,
  `bp_rooms.rematch_expires_at`, dan `bp_match_players.lives_remaining` (default 3) ada.
- Index bilingual `idx_bp_dictionary_language_word` dan
  `idx_bp_prompts_language_active_count` ada.
- Tidak ada pesan error SQL.
- File SQL yang diunggah cocok dengan ukuran/SHA-256 §3, dan
  `database/seeds/bomb-party/manifest.json` valid JSON dengan total 201,976 kata /
  18,452 prompt / 2,439 aktif.
- Paket runtime cocok dengan `DEPLOYMENT_MANIFEST.md` (196 file, 8,478,355 byte, 9
  `.htaccess`), serta `config/bomb_party.php` memakai `enabled => true` dan
  `controlled_test.enabled => false`.
- **Fresh-install PASS belum boleh diklaim dari inspeksi statis/R3.1**; pencatatan hasil
  import aktual dan smoke test publik bilingual adalah lingkup R3.2.

---

## 7. Konfigurasi Koneksi Produksi

### 7.1 File yang dibuat di server (BUKAN di repo)

Buat file **langsung di server** melalui File Manager atau FTP:

```text
htdocs/config/database.local.php
```

Isi file (ganti hanya placeholder password):

```php
<?php

declare(strict_types=1);

return [
    'host' => 'sql307.infinityfree.com',
    'port' => '3306',
    'database' => 'if0_43270392_playground',
    'username' => 'if0_43270392',
    'password' => '<INFINITYFREE_DB_PASSWORD>',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
```

Aturan:

- Jangan commit file ini ke Git. File sudah masuk `.gitignore`.
- Jangan menaruh file ini di `public/` atau folder yang dapat diakses langsung.
- Jangan memakai ulang password lokal XAMPP; gunakan password database produksi dari
  InfinityFree.
- Jika password mengandung karakter tanda kutip tunggal, escape dengan `\'` di dalam string
  PHP berkutip tunggal.
- Jangan upload `config/database.local.php` lokal XAMPP; file production dibuat manual.

### 7.2 Cara aplikasi memuat konfigurasi

`config/database.php` → `db_config()`:

1. Membaca nilai awal dari environment variable `PLAYGROUND_DB_HOST`,
   `PLAYGROUND_DB_PORT`, `PLAYGROUND_DB_NAME`, `PLAYGROUND_DB_USER`,
   `PLAYGROUND_DB_PASS` (bila ada).
2. Menggabungkan `config/database.local.php` di atas nilai awal tersebut.
   **File lokal menang / override environment.**
3. Default charset `utf8mb4`, collation `utf8mb4_unicode_ci`.

`db()`:

- Membuat koneksi PDO `mysql:host=...;port=...;dbname=...;charset=utf8mb4`.
- Opsi: `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false` (boolean).
- Menetapkan `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+00:00'`
  melalui `PDO::MYSQL_ATTR_INIT_COMMAND` (fallback `exec` bila konstanta tidak ada).
- Tidak ada perubahan yang diperlukan pada `config/app.php`.

### 7.3 Verifikasi proteksi

`config/.htaccess` berisi `Require all denied`, dan root `.htaccess` memblokir akses ke
folder `config/`. Setelah file produksi dibuat, akses langsung ke
`https://less.rf.gd/config/database.local.php` harus mengembalikan **403**. Jika halaman
pernah menampilkan isi file PHP, hentikan dan perbaiki proteksi sebelum melanjutkan.
Verifikasi hosting ini dilakukan pada fase upload/verifikasi berikutnya (**NOT TESTED**
pada R3.1).

---

## 8. Keamanan Kredensial

- Password hanya ada di `htdocs/config/database.local.php` di server dan manajemen password
  InfinityFree.
- Repository hanya memuat placeholder kosong di `config/database.example.php`; template
  `config/database.production.example.php` juga berisi placeholder dan tidak diupload.
- Jangan menaruh backup database (`*.sql`, `*.sql.zip`, `*.sql.gz`) di dalam `htdocs/`.
- Jangan mengirim password melalui chat, commit, laporan, atau screenshot.
- Jika password sempat terekspos, segera ganti di control panel InfinityFree lalu perbarui
  `config/database.local.php`.
- Setelah verifikasi hosting selesai, hapus file diagnostik sementara (mis.
  `tools/hosting-preflight.php` jika diunggah) sesuai prosedur fase upload.

---

## 9. Catatan Schema dan Riwayat Perbaikan

### 9.1 Riwayat Phase 8C-2 (tetap berlaku)

`database/schema.sql` memiliki 18 `DROP TABLE IF EXISTS` untuk 18 tabel, termasuk
`score_submissions` (DROP sebelum `games`/`players`, CREATE di antara tabel platform).
Retry import schema pada database kosong tidak gagal karena "table already exists", tetapi
schema tetap **destruktif** dan hanya untuk DB kosong/reset.

### 9.2 Sinkronisasi R3.1

- Schema sekarang **18,506 B**, SHA-256
  `2ed64e712eacb45041ecc3f0093d09f5895ee7faa850831e6e0006e37c7141bd`, dengan PK komposit
  `bp_dictionary (word, language)` dan `bp_prompts (prompt, language)`.
- `database/seed.sql` sekarang **4,542 B**, SHA-256
  `a565847ba53c9c80eb1253b9aaa67f2015c891443c2f6d743eff516a9376ed02`, dengan row
  `bomb-party` PUBLIC (`is_active = 1`, `is_featured = 1`, `sort_order = 7`).
- Migration lengkap **9 file** (4 migration bilingual/PK baru pada 2026-12-20).
- Seed Bomb Party lengkap **6 file paket** (5 SQL + manifest), mencakup English dictionary
  dan prompts.
- Aturan pemakaian: `schema.sql` hanya fresh install/kosong; database existing memakai
  **9 migration** §3.2 + seed Bomb Party §3.3 (seed Indonesian upsert; seed English sekali
  jalan saat data `en` belum ada) + update row game terarah §5; jangan pernah mengimpor ulang
  schema pada database berisi data.

---

## 10. Kebutuhan PHP, MySQL, dan Hosting

| Item | Status |
|---|---|
| Baseline lokal historis | PHP 7.4.14; R3.1 tidak mengubah kode PHP aplikasi dan tidak menjalankan full lint/regression |
| Kolom/policy Bomb Party | `enabled => true`, `controlled_test.enabled => false`, tanpa allowlist, bilingual `id`/`en` |
| Ekstensi wajib | `PDO`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `session` |
| Ekstensi lokal | Semua tersedia |
| Ekstensi hosting | **NOT TESTED** — verifikasi melalui control panel/script preflight saat upload |
| Versi PHP/MySQL hosting | **NOT TESTED** — skema memakai InnoDB, `utf8mb4`, `DATETIME(3)`; migration memakai `PREPARE`/`information_schema` |
| Batas upload phpMyAdmin | **NOT TESTED** |
| Hosting measurement Bomb Party | **NOT TESTED / pending** — lihat `docs/BOMB_PARTY_HOSTING_MEASUREMENT.md` |

Catatan PHP 8.x:

- Tidak diperlukan fitur khusus PHP 8.x; perilaku runtime PHP 8.x di hosting belum diuji.
- Jika hosting menyediakan pilihan PHP, pilih versi 8.x yang tersedia di control panel dan
  verifikasi ulang setelah upload.

---

## 11. Checklist Sebelum R3.2 / Upload

- [ ] Database yang dipilih benar: `if0_43270392_playground` (bukan DB lama).
- [ ] Backup production dibuat dan diverifikasi; tidak disimpan di `htdocs/`.
- [ ] Jalur ditentukan dari `SHOW TABLES`: kosong → §4 fresh install; berisi data → §5
      upgrade. **Jangan impor ulang `schema.sql` pada DB berisi data.**
- [ ] Fresh install (bila kosong): `schema.sql` → `seed.sql` (sekali) → 5 file SQL seed
      Bomb Party; total 18 tabel, 6 kategori, 7 game.
- [ ] Upgrade (bila berisi data): 9 migration berurutan (language sebelum dua PK komposit) →
      5 seed SQL Bomb Party (seed Indonesian upsert; seed English sekali jalan saat data `en`
      belum ada) → update row `bomb-party` terarah; tidak menjalankan `seed.sql` ulang; tidak
      mengulang import English secara buta bila terputus (pulihkan backup dan review).
- [ ] Verifikasi §6 lulus: 18 tabel InnoDB/`utf8mb4_unicode_ci`, 6 kategori, 7 game,
      `bomb-party` active/featured/sort 7, `admins = 0`, kamus 201,976 (`id` 134,025 / `en`
      67,951), prompt 18,452 (2,439 aktif: `id` 2,239 / `en` 200), PK komposit, kolom
      migration/index.
- [ ] `config/database.local.php` produksi dibuat manual di server dengan password asli;
      tidak masuk Git/laporan.
- [ ] Akses HTTP ke `/config/database.local.php` mengembalikan 403.
- [ ] Paket runtime `DEPLOYMENT_MANIFEST.md` (196 file, 8,478,355 B) dan konfigurasi
      `config/bomb_party.php` PUBLIC sesuai sebelum upload/smoke test.
- [ ] Versi PHP dan ekstensi hosting diverifikasi; tidak ada secret di file yang di-commit
      atau diunggah.
- [ ] Fresh-install dan smoke test publik bilingual dicatat pada R3.2; jangan menyatakan PASS
      sebelum diuji.
