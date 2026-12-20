# PHASE 8B-2 — DEPLOYMENT PACKAGE REPORT

**Project:** Playground
**Phase:** 8B-2 — Deployment Package Preparation (documentation only)
**Repository:** `C:\xampp\htdocs\playground`
**Branch:** `main`
**HEAD:** `313fd159916040d728298c9e8a8cb7ab92f14163` (`313fd15`)
**Target hosting:** InfinityFree, document root `htdocs/`
**Database:** `if0_43270392_playground` @ `sql307.infinityfree.com:3306`
**Baseline:** Phase 8B-1 hosting preflight — 24 PASS / 0 FAIL / 2 NOT TESTED, PHP 8.4.28

---

## 1. Ringkasan Eksekutif

Fase ini **hanya melakukan audit, verifikasi, perhitungan, dan dokumentasi**. Tidak ada
upload, import database, migration, commit, push, atau deployment yang dijalankan.

Hasil utama:

- Paket runtime yang harus di-upload: **188 file / 6.409.049 byte (6,11 MiB)**.
- Database fresh install: **18 tabel**, **6 kategori**, **7 game**, **134.025 kata**,
  **18.252 prompt**.
- Base path untuk `htdocs/` root terverifikasi menghasilkan **string kosong `''`**
  (bukan `/tools` seperti artefak preflight).
- `config/database.local.php` terverifikasi **di-gitignore** dan **dilindungi** oleh
  `config/.htaccess` + root rewrite.
- `schema.sql` terverifikasi **sudah mencakup seluruh migration** → fresh install tidak
  memerlukan migration.
- Bomb Party tetap **disabled** pada dua lapis: `config/bomb_party.php` → `enabled=false`
  dan `games.is_active = 0` di seed.
- `.htaccess` production tetap **NOT TESTED** sampai dijalankan di hosting.
- **Koreksi penting:** angka Bomb Party dari checkpoint sebelumnya (134.563 kata /
  18.326 prompt) adalah **salah hitung** — lihat §7.6.

---

## 2. Git Preflight

| Item | Hasil | Status |
|---|---|---|
| Branch | `main` | PASS |
| HEAD | `313fd159916040d728298c9e8a8cb7ab92f14163` | PASS (sesuai `313fd15`) |
| Staged changes | tidak ada | PASS |
| Modified tracked files | tidak ada | PASS |
| Untracked files | 4 file (lihat di bawah) | PASS |
| Ignored files | `.vscode/`, `config/database.local.php` | PASS |
| Riwayat Git diubah | tidak | PASS |

Untracked files yang sudah ada sebelum fase ini:

```text
?? PHASE_8B_1_HOSTING_PREFLIGHT_REPORT.md
?? PHASE_8B_INFINITYFREE_COMPATIBILITY_REPORT.md
?? PHASE_8_PRODUCTION_READINESS_REPORT.md
?? tools/hosting-preflight.php
```

Tidak ada operasi destruktif yang dijalankan (`reset`, `clean`, `checkout` tidak dipakai).
Tidak ada file untracked yang dihapus atau diubah.

**Kesimpulan:** baseline sesuai. Fase boleh dilanjutkan.

---

## 3. Manifest File Upload

Manifest lengkap per-path (checklist verifikasi upload) ada di **`DEPLOYMENT_MANIFEST.md`**.
Bagian ini memuat agregat dan daftar pengecualian.

### 3.1 Runtime set — WAJIB di-upload

**188 file / 6.409.049 byte (6,11 MiB)**

| Direktori tujuan | File | Byte | MiB |
|---|---:|---:|---:|
| `database/` (schema + seed + migrations) | 12 | 3.119.413 | 2,97 |
| `public/` (assets) | 78 | 2.581.745 | 2,46 |
| `app/` | 40 | 400.709 | 0,38 |
| `views/` | 37 | 283.049 | 0,27 |
| `config/` | 7 | 9.858 | 0,01 |
| `routes/` | 2 | 6.087 | 0,01 |
| root (`index.php`, `.htaccess`) | 2 | 5.420 | 0,01 |
| `games/` | 8 | 2.482 | 0,00 |
| `docs/` (hanya `.htaccess`) | 1 | 143 | 0,00 |
| `tools/` (hanya `.htaccess`) | 1 | 143 | 0,00 |
| **Total** | **188** | **6.409.049** | **6,11** |

Catatan penting: `database/` ikut di-upload karena berisi SQL yang akan di-import lewat
phpMyAdmin. Setelah import selesai, folder `database/` boleh dihapus dari server (tidak
dibaca saat runtime), tetapi `.htaccess` deny-all harus tetap ada jika foldernya dipertahankan.

### 3.2 Excluded set — TIDAK BOLEH di-upload

**28 file / 447.252 byte (0,43 MiB)** — belum termasuk 2 dokumen deliverable fase ini.

| Path | Byte | Alasan |
|---|---:|---|
| `.gitignore` | 446 | Aturan ignore VCS; bukan dependency runtime |
| `AGENTS.md` | 7.299 | Instruksi AI agent; bukan dependency runtime |
| `.vscode/settings.json` | 43 | Konfigurasi editor |
| `config/database.local.php` | 437 | **Kredensial DB lokal XAMPP** — dibuat manual di server |
| `PHASE_410_FINAL_INTEGRATION_REPORT.md` | 17.664 | Laporan development |
| `PHASE_49B_MANUAL_BROWSER_REVIEW.md` | 6.345 | Laporan development |
| `PHASE_49C_MATCH_ENGINE_REPORT.md` | 11.674 | Laporan development |
| `PHASE_49D_HARDENING_REPORT.md` | 12.462 | Laporan development |
| `PHASE_52_PLAYER_SYSTEM_REPORT.md` | 11.610 | Laporan development |
| `PHASE_54_ADMIN_DASHBOARD_REPORT.md` | 13.241 | Laporan development |
| `PHASE_55_CODEBASE_CLEANUP_REPORT.md` | 12.939 | Laporan development |
| `PHASE_61_GAMEPLAY_QA_REPORT.md` | 16.131 | Laporan development |
| `PHASE_62_FUNCTIONAL_QA_REPORT.md` | 21.355 | Laporan development |
| `PHASE_64_RESPONSIVE_QA_REPORT.md` | 16.024 | Laporan development |
| `PHASE_66_FINAL_REGRESSION_REPORT.md` | 14.398 | Laporan development |
| `PHASE_7_PERFORMANCE_UX_REPORT.md` | 31.363 | Laporan development |
| `PHASE_8_PRODUCTION_READINESS_REPORT.md` | 25.790 | Laporan development |
| `PHASE_8A_SECURITY_REMEDIATION_REPORT.md` | 12.630 | Laporan development |
| `PHASE_8B_1_HOSTING_PREFLIGHT_REPORT.md` | 6.713 | Laporan development |
| `PHASE_8B_INFINITYFREE_COMPATIBILITY_REPORT.md` | 21.598 | Laporan development |
| `tools/build-bomb-party-lexicon.php` | 33.507 | Tool generator lexicon; sudah selesai dipakai |
| `tools/hosting-preflight.php` | 12.187 | Diagnostic; sudah dihapus dari server |
| `tools/test-bomb-party-foundation.php` | 13.541 | Test harness |
| `tools/test-bomb-party-hardening.php` | 30.391 | Test harness |
| `tools/test-bomb-party-lobby-http.php` | 16.505 | Test harness |
| `tools/test-bomb-party-lobby.php` | 26.166 | Test harness |
| `tools/test-bomb-party-match.php` | 52.198 | Test harness |
| `tools/test-bomb-party-tabs.mjs` | 2.595 | Test harness (Node) |

Dua dokumen deliverable fase ini juga **tidak** di-upload:

| Path | Alasan |
|---|---|
| `PHASE_8B_2_DEPLOYMENT_PACKAGE_REPORT.md` | Deliverable dokumentasi fase |
| `DEPLOYMENT_MANIFEST.md` | Deliverable dokumentasi fase |

Verifikasi tambahan: **tidak ada** file `.env`, `.DS_Store`, `Thumbs.db`, `desktop.ini`,
`.idea/`, `*.log`, `node_modules/`, atau `vendor/` di repository. Tidak ada file yang
dikecualikan hanya berdasarkan namanya tanpa memeriksa perannya.

### 3.3 Decision-needed set — opsional, tidak dibutuhkan runtime

**29 file / 693.700 byte (0,66 MiB)**. Tidak berbahaya, tetapi tidak dibaca aplikasi.

| Path | Byte | Rekomendasi |
|---|---:|---|
| `docs/BOMB_PARTY_ARCHITECTURE.md` | 94.434 | Skip (internal design doc) |
| `docs/BOMB_PARTY_HOSTING_MEASUREMENT.md` | 6.585 | Skip |
| `docs/DATABASE.md` | 16.174 | Skip |
| `docs/DESIGN.md` | 25.556 | Skip |
| `docs/DEVELOPMENT.md` | 20.743 | Skip |
| `docs/GAME_DEVELOPMENT.md` | 21.830 | Skip |
| `docs/PRD.md` | 21.355 | Skip |
| `database/data/bomb-party/hunspell-id/id_ID.dic` | 453.706 | Skip (sudah masuk seed) |
| `database/data/bomb-party/hunspell-id/id_ID.aff` | 23.241 | Skip |
| `database/data/bomb-party/hunspell-id/id_ID.dep5` | 9.293 | Skip |
| `database/data/bomb-party/hunspell-id/CHANGES.md` | 351 | Skip |
| `database/data/bomb-party/hunspell-id/COPYING` | 206 | Skip |
| `database/data/bomb-party/hunspell-id/NOTICE.md` | 166 | Skip |
| `database/data/bomb-party/hunspell-id/debian-copyright.txt` | 60 | Skip |
| `app/Middleware/.gitkeep` | 0 | Skip (placeholder) |
| `app/Models/.gitkeep` | 0 | Skip |
| `games/brain-battle/.gitkeep` | 0 | Skip |
| `games/dungeon-escape/.gitkeep` | 0 | Skip |
| `games/gem-match/.gitkeep` | 0 | Skip |
| `games/pixel-jumper/.gitkeep` | 0 | Skip |
| `games/snake-reloaded/.gitkeep` | 0 | Skip |
| `games/space-defender/.gitkeep` | 0 | Skip |
| `public/assets/audio/.gitkeep` | 0 | Skip |
| `public/assets/fonts/.gitkeep` | 0 | Skip |
| `public/assets/vendor/.gitkeep` | 0 | Skip |
| `views/admin/.gitkeep` | 0 | Skip |
| `views/games/.gitkeep` | 0 | Skip |
| `views/leaderboard/.gitkeep` | 0 | Skip |
| `views/player/.gitkeep` | 0 | Skip |

> `docs/.htaccess` **wajib** di-upload (masuk runtime set) walaupun seluruh `docs/*.md`
> di-skip. Tanpa file itu, folder `docs/` kosong tidak perlu dibuat sama sekali.

### 3.4 File sensitif yang harus dibuat manual di server

| Path | Wajib? | Isi |
|---|---|---|
| `config/database.local.php` | **Ya** | Kredensial DB (§5.3) |
| `config/admin-setup.local.php` | **Ya, sebelum setup admin pertama** | Hash token setup sekali pakai |
| `config/app.local.php` | Tidak | Override `base_path` bila auto-detection gagal |

---

## 4. Jumlah File dan Ukuran Package

### 4.1 Total

| Set | File | Byte | MiB | MB |
|---|---:|---:|---:|---:|
| Repository tanpa `.git/` (saat audit) | 245 | 7.550.001 | 7,20 | 7,55 |
| **Runtime (upload)** | **188** | **6.409.049** | **6,11** | **6,41** |
| Excluded (non-deliverable) | 28 | 447.252 | 0,43 | 0,45 |
| Decision-needed | 29 | 693.700 | 0,66 | 0,69 |
| 2 deliverable fase ini (juga tidak di-upload) | 2 | — | — | — |

`MiB` = 1.048.576 byte, `MB` = 1.000.000 byte. Angka diambil dari filesystem, bukan estimasi.

Angka 245 / 7.550.001 adalah kondisi repository saat audit dijalankan, sebelum dua
deliverable fase ini dibuat. Kedua deliverable tidak di-upload sehingga tidak mengubah
paket runtime.

### 4.2 Rincian per tipe file (runtime set)

| Ekstensi | File | Byte | MiB |
|---|---:|---:|---:|
| `.sql` | 10 | 3.117.785 | 2,97 |
| `.js` | 42 | 2.104.197 | 2,01 |
| `.php` | 90 | 704.892 | 0,67 |
| `.css` | 21 | 302.518 | 0,29 |
| `.woff2` | 8 | 122.136 | 0,12 |
| `.webp` | 6 | 51.774 | 0,05 |
| `.htaccess` | 9 | 3.142 | 0,00 |
| `.json` | 1 | 1.485 | 0,00 |
| `.md` | 1 | 1.120 | 0,00 |
| **Total** | **188** | **6.409.049** | **6,11** |

### 4.3 20 file terbesar (runtime set)

| # | Byte | MiB | Path |
|---:|---:|---:|---|
| 1 | 1.897.281 | 1,81 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_001.sql` |
| 2 | 1.181.917 | 1,13 | `public/assets/vendor/phaser/phaser.min.js` |
| 3 | 934.930 | 0,89 | `database/seeds/bomb-party/dictionary/bomb_party_dictionary_002.sql` |
| 4 | 248.350 | 0,24 | `database/seeds/bomb-party/prompts/bomb_party_prompts_001.sql` |
| 5 | 95.970 | 0,09 | `public/assets/games/dungeon-escape/game.js` |
| 6 | 84.602 | 0,08 | `public/assets/games/brain-battle/questions.js` |
| 7 | 77.851 | 0,07 | `public/assets/games/space-defender/game.js` |
| 8 | 75.106 | 0,07 | `public/assets/games/pixel-jumper/game.js` |
| 9 | 72.214 | 0,07 | `public/assets/vendor/gsap/gsap.min.js` |
| 10 | 70.761 | 0,07 | `public/assets/games/brain-battle/game.js` |
| 11 | 59.061 | 0,06 | `app/Models/BombPartyMatchModel.php` |
| 12 | 58.551 | 0,06 | `public/assets/games/gem-match/game.js` |
| 13 | 52.582 | 0,05 | `public/assets/games/brain-battle/game.css` |
| 14 | 43.380 | 0,04 | `public/assets/vendor/gsap/ScrollTrigger.min.js` |
| 15 | 40.656 | 0,04 | `public/assets/js/core/game-bridge.js` |
| 16 | 33.314 | 0,03 | `app/Controllers/Api/BombPartyApiController.php` |
| 17 | 32.074 | 0,03 | `app/Models/BombPartyRoomModel.php` |
| 18 | 31.660 | 0,03 | `views/games/detail.php` |
| 19 | 30.062 | 0,03 | `public/assets/games/snake-reloaded/game.js` |
| 20 | 27.806 | 0,03 | `app/Helpers/functions.php` |

**File terbesar secara individual:** `bomb_party_dictionary_001.sql` — 1.897.281 byte (1,81 MiB).

### 4.4 Perbandingan dengan batas hosting

| Batas | Nilai | Sumber | Status |
|---|---|---|---|
| `upload_max_filesize` | 20 MB | Preflight 8B-1 (PHP) | Terverifikasi |
| `memory_limit` | 512 MB | Preflight 8B-1 | Terverifikasi |
| File runtime terbesar | 1,81 MiB | Pengukuran repo | Di bawah 20 MB |
| Total paket upload | 6,11 MiB | Pengukuran repo | Di bawah 20 MB |
| Batas upload FTP | **tidak diketahui** | — | NOT TESTED |
| Batas upload phpMyAdmin | **tidak diketahui** | — | NOT TESTED |
| Kapasitas disk total | **tidak diketahui** | — | NOT TESTED |

**Penting:**
- `upload_max_filesize = 20 MB` adalah batas **PHP**, bukan bukti batas FTP atau phpMyAdmin.
- Tidak ada klaim batas phpMyAdmin 50 MB. Batas itu belum diuji dan tidak boleh diasumsikan.
- Kapasitas disk InfinityFree belum diverifikasi; 6,11 MiB jauh di bawah paket gratis
  pada umumnya, tetapi itu bukan bukti terukur.
- Semua file runtime individual ≤ 1,81 MiB, sehingga batas 20 MB PHP tidak menjadi kendala
  untuk upload file tunggal.

### 4.5 Estimasi waktu upload

Angka ini **estimasi**, bukan hasil pengukuran. Diasumsikan throughput upload efektif
**berkelanjutan** sebesar nilai di kolom kiri, untuk payload 6,11 MiB (6.409.049 byte).

| Throughput efektif | Estimasi waktu | Catatan |
|---|---|---|
| 0,5 Mbps | ~1,7 menit | Jaringan sangat lambat |
| 1 Mbps | ~51 detik | |
| 2 Mbps | ~26 detik | |
| 5 Mbps | ~10 detik | |
| 10 Mbps | ~5 detik | |
| 20 Mbps | ~3 detik | |

**Peringatan:** untuk 188 file kecil, waktu nyata biasanya didominasi **latency per file**
dan overhead FTP/File Manager, bukan bandwidth. Upload lewat File Manager (satu per satu
atau per folder) bisa jauh lebih lama daripada angka di atas. Upload via FTP client
(mis. FileZilla, mode transfer binary, beberapa koneksi paralel) lebih realistis.
Estimasi ini **tidak** memperhitungkan waktu import SQL 3,10 MB ke phpMyAdmin.

---

## 5. Konfigurasi Database Production

### 5.1 Parameter server

| Parameter | Nilai |
|---|---|
| Host | `sql307.infinityfree.com` |
| Port | `3306` |
| Database | `if0_43270392_playground` |
| Username | `if0_43270392` |
| Password | Disimpan oleh pengguna — **tidak** ada di laporan ini |
| Charset | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` |

### 5.2 Verifikasi loader (kode aktual)

`config/database.php` → `db_config()`:

1. Nilai awal diambil dari environment variable `PLAYGROUND_DB_*` (fallback:
   `127.0.0.1`, `3306`, database/username/password kosong).
2. Jika `config/database.local.php` ada, isinya di-`array_merge` **di atas** nilai awal.

**Konsekuensi:** `config/database.local.php` **menang** atas environment variable untuk
key yang sama. Jadi file lokal adalah cara utama dan paling dapat diandalkan.

3. `db()` membangun DSN `mysql:host=…;port=…;dbname=…;charset=utf8mb4` dengan opsi:
   - `PDO::ATTR_ERRMODE => ERRMODE_EXCEPTION`
   - `PDO::ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC`
   - `PDO::ATTR_EMULATE_PREPARES => false` (prepared statement asli)
   - `PDO::MYSQL_ATTR_INIT_COMMAND` → `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+00:00'`
4. Jika host/database/username kosong → `RuntimeException` dengan pesan yang menyuruh
   membuat `config/database.local.php`.
5. Kegagalan koneksi di-`error_log` tanpa mencetak kredensial, lalu melempar
   `RuntimeException('Unable to connect to the database.')`.

**Status: PASS** — loader mendukung `database.local.php` sesuai rencana deployment.

### 5.3 Template `config/database.local.php` (tanpa password)

Buat file ini **manual di server** melalui InfinityFree File Manager
(`htdocs/config/database.local.php`). Jangan upload dari repository.

```php
<?php
declare(strict_types=1);

return [
    'host' => 'sql307.infinityfree.com',
    'port' => '3306',
    'database' => 'if0_43270392_playground',
    'username' => 'if0_43270392',
    'password' => 'ISI_PASSWORD_INFINITYFREE_DI_SERVER',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
```

Aturan:
- Jangan menyimpan password di repository, chat, atau laporan.
- Jangan mengubah `config/database.local.php` lokal XAMPP.
- Jangan meng-commit file ini.

### 5.4 Verifikasi `.gitignore`

`git check-ignore -v` mengonfirmasi keempat file lokal sudah di-ignore:

```text
.gitignore:8:config/database.local.php      config/database.local.php
.gitignore:7:config/app.local.php           config/app.local.php
.gitignore:9:config/admin-setup.local.php   config/admin-setup.local.php
.gitignore:10:config/bomb_party.local.php   config/bomb_party.local.php
```

`git ls-files config/` hanya berisi file yang memang boleh ter-track:
`.htaccess`, `admin-setup.example.php`, `app.php`, `bomb_party.php`,
`database.example.php`, `database.php`, `games.php`.

**Status: PASS**

### 5.5 Proteksi direktori `config/`

Dua lapis perlindungan terverifikasi:

1. `config/.htaccess` berisi:
   ```apache
   <IfModule mod_authz_core.c>
       Require all denied
   </IfModule>
   <IfModule !mod_authz_core.c>
       Order allow,deny
       Deny from all
   </IfModule>
   ```
2. Root `.htaccess` juga memblokir seluruh prefix internal:
   ```apache
   RewriteRule ^(app|config|database|docs|routes|views|tools)(/|$) - [F,L,NC]
   ```

**Status: PASS (konfigurasi terverifikasi secara statis) — perilaku runtime NOT TESTED**
sampai diuji di hosting (§8).

---

## 6. Base Path Verification

### 6.1 Target deployment

Aplikasi ditempatkan **langsung di `htdocs/`** (bukan `htdocs/playground/`).

### 6.2 Logika aktual (`config/app.php`)

```php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$detectedBasePath = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\')
    ? ''
    : rtrim($scriptDir, '/');
```

Simulasi dijalankan dengan memuat **file `config/app.php` asli**:

| Skenario | `SCRIPT_NAME` | `dirname` | `base_path` |
|---|---|---|---|
| Root domain `/` | `/index.php` | `/` | `''` |
| Root domain `/index.php` | `/index.php` | `/` | `''` |
| Root domain `/games` | `/index.php` | `/` | `''` |
| Subdirektori | `/playground/index.php` | `/playground` | `/playground` |
| Artefak preflight | `/tools/hosting-preflight.php` | `/tools` | `/tools` |

**Kesimpulan: PASS.** Untuk deployment di root `htdocs/`, base path = **`''`**.
`/tools` dari preflight 8B-1 adalah artefak lokasi script, **bukan** base path aplikasi.

Helper terkait juga diverifikasi dengan `base_path = ''`:

| Ekspresi | Hasil |
|---|---|
| `url('')` | `/` |
| `url('/games')` | `/games` |
| `asset('css/tokens.css')` | `/public/assets/css/tokens.css` |
| `current_path()` untuk `/games` | `/games` |
| `current_path()` untuk `/index.php` | `/` (dinormalisasi) |
| `current_path()` untuk `/nonexistent` | `/nonexistent` |

### 6.3 Fallback manual (opsional, belum dibuat)

Jika auto-detection ternyata salah, buat `config/app.local.php` di server:

```php
<?php
declare(strict_types=1);

return [
    'base_path' => '',
];
```

Terverifikasi: `array_replace_recursive($config, ['base_path' => ''])` menghasilkan
`base_path = ''`. File ini **belum dibuat** dan **tidak diperlukan** berdasarkan simulasi.

### 6.4 Environment variable

`config/app.php` membaca `PLAYGROUND_BASE_PATH`; nilai `/` di-`rtrim` menjadi `''`.
Jadi secara kode **didukung**. Namun cara mengeset environment variable di InfinityFree
**belum diverifikasi**, sehingga:

- **Jangan** mengandalkan `PLAYGROUND_BASE_PATH` untuk deployment ini.
- Gunakan `config/app.local.php` jika override benar-benar diperlukan.

---

## 7. Database Import Procedure

### 7.1 Verifikasi sumber SQL

Semua path berikut **ada** dan sudah diperiksa isinya:

| File | Ada | Byte | MiB |
|---|---|---:|---:|
| `database/schema.sql` | Ya | 18.079 | 0,017 |
| `database/seed.sql` | Ya | 4.370 | 0,004 |
| `database/seeds/bomb-party/dictionary/bomb_party_dictionary_001.sql` | Ya | 1.897.281 | 1,809 |
| `database/seeds/bomb-party/dictionary/bomb_party_dictionary_002.sql` | Ya | 934.930 | 0,892 |
| `database/seeds/bomb-party/prompts/bomb_party_prompts_001.sql` | Ya | 248.350 | 0,237 |
| **Total** | | **3.103.010** | **2,959** |

Total 3.103.010 byte = 2,96 MiB = **3,10 MB**.

### 7.2 Urutan import (fresh database)

Import ke database **baru** `if0_43270392_playground`. **Jangan** menyentuh database
website testing lama.

```text
1. database/schema.sql                                                    (18.079 byte)
2. database/seed.sql                                                       (4.370 byte)
3. database/seeds/bomb-party/dictionary/bomb_party_dictionary_001.sql   (1.897.281 byte)
4. database/seeds/bomb-party/dictionary/bomb_party_dictionary_002.sql     (934.930 byte)
5. database/seeds/bomb-party/prompts/bomb_party_prompts_001.sql           (248.350 byte)
```

Urutan wajib: `schema.sql` sebelum `seed.sql` (seed memakai subquery ke `categories`),
dan kedua dictionary seed sebelum/ sesudah prompt tidak saling bergantung, tetapi
keduanya butuh tabel `bp_dictionary` / `bp_prompts` dari `schema.sql`.

### 7.3 Struktur database aktual

`CREATE TABLE` di `database/schema.sql` dihitung langsung dari file: **18 tabel**.

| # | Tabel | # | Tabel |
|---:|---|---:|---|
| 1 | `players` | 10 | `bp_rooms` |
| 2 | `categories` | 11 | `bp_room_players` |
| 3 | `games` | 12 | `bp_matches` |
| 4 | `admins` | 13 | `bp_turns` |
| 5 | `scores` | 14 | `bp_words` |
| 6 | `score_submissions` | 15 | `bp_match_players` |
| 7 | `game_reviews` | 16 | `bp_player_stats` |
| 8 | `admin_sessions` | 17 | `bp_dictionary` |
| 9 | `admin_audit_logs` | 18 | `bp_prompts` |

Seluruh 18 nama yang diminta **ada**; tidak ada tabel tambahan di luar daftar itu.
`schema.sql` memuat 46 referensi `FOREIGN KEY` / `CONSTRAINT`.

### 7.4 Cakupan migration

Diperiksa: setiap objek di `database/migrations/*.sql` sudah ada di `schema.sql`.

| Migration | Objek | Ada di `schema.sql`? |
|---|---|---|
| `2026-12-11_phase-4.8_game_reviews.sql` | `CREATE TABLE game_reviews` | Ya |
| `2026-12-11_phase-5.1_score_submissions.sql` | `CREATE TABLE score_submissions` | Ya |
| `2026-12-15_phase-4.9a_bomb_party_foundation.sql` | 9 tabel `bp_*` | Ya (semua) |
| `2026-12-15_phase-4.9b_bomb_party_lobby.sql` | `ADD COLUMN bp_room_players.ready` | Ya |
| `2026-12-17_phase-4.9d_bomb_party_rematch.sql` | `ADD COLUMN bp_rooms.rematch_expires_at` | Ya |

**Kesimpulan: PASS** — migration **tidak diperlukan** untuk fresh install.
File migration tetap di-upload sebagai referensi (bagian dari runtime set `database/`,
5 file / 14.775 byte), tetapi **tidak dijalankan**.

### 7.5 Hitung baris seed (hasil verifikasi)

Dihitung dengan tiga metode independen yang saling cocok
(parser depth-aware + hitung baris + pemeriksaan `CHUNK_ROWS = 500` di generator).

| Data | Jumlah | Bukti |
|---|---:|---|
| `categories` | **6** | 6 tuple di `seed.sql` |
| `games` | **7** | 7 tuple di `seed.sql` |
| `bp_dictionary` | **134.025** | 90.000 + 44.025 |
| `bp_prompts` | **18.252** | 18.252 |

Rincian dictionary:

| File | Baris | VALUES block | Ukuran blok |
|---|---:|---:|---|
| `bomb_party_dictionary_001.sql` | 90.000 | 180 | 180 × 500 |
| `bomb_party_dictionary_002.sql` | 44.025 | 89 | 88 × 500 + 25 |
| **Total** | **134.025** | 269 | |

Rincian prompt:

| File | Baris | VALUES block | Ukuran blok |
|---|---:|---:|---|
| `bomb_party_prompts_001.sql` | 18.252 | 37 | 36 × 500 + 252 |

Pemeriksaan tambahan:
- Kata unik di `bp_dictionary`: **134.025** (0 duplikat).
- Overlap antara part 1 dan part 2: **0**.
- Prompt unik: **18.252** (0 duplikat).
- `bp_dictionary.is_common = 1`: **40.503**.
- `bp_prompts.is_active = 1`: **2.749**.

#### ⚠ Koreksi angka dari checkpoint sebelumnya

Checkpoint mencatat **134.563 kata** dan **18.326 prompt**. Angka itu **salah** karena
`VALUES(...)` di klausa `ON DUPLICATE KEY UPDATE` ikut terhitung sebagai tuple:

```text
dictionary: 134.025 + (269 statement × 2 VALUES) = 134.025 + 538 = 134.563  ← over-count
prompts   :  18.252 + ( 37 statement × 2 VALUES) =  18.252 +  74 =  18.326  ← over-count
```

Angka yang benar adalah **134.025** dan **18.252**. Generator memakai
`CHUNK_ROWS = 500`, sehingga 180 × 500 = 90.000 dan 88 × 500 + 25 = 44.025 —
konsisten dengan hitungan baris.

### 7.6 Status Bomb Party di seed

| Lokasi | Nilai | Status |
|---|---|---|
| `config/bomb_party.php` → `'enabled'` | `false` | PASS |
| `seed.sql` → `games.bomb-party.is_active` | `0` | PASS |
| `seed.sql` → `games.bomb-party.is_featured` | `0` | PASS |
| `seed.sql` → `games.bomb-party.sort_order` | `7` | PASS |

6 game lain: `dungeon-escape`, `pixel-jumper`, `snake-reloaded`, `gem-match`,
`space-defender`, `brain-battle` — semuanya `is_active = 1`.

**Bomb Party tidak akan aktif otomatis setelah import seed.**

### 7.7 Query verifikasi setelah import

```sql
-- 1. Jumlah tabel (harus 18)
SHOW TABLES;

-- 2. Bomb Party harus tetap nonaktif
SELECT id, slug, is_active, is_featured
FROM games
WHERE slug = 'bomb-party';
-- Expected: is_active = 0, is_featured = 0

-- 3. Jumlah data seed
SELECT COUNT(*) FROM categories;    -- 6
SELECT COUNT(*) FROM games;         -- 7
SELECT COUNT(*) FROM bp_dictionary; -- 134025
SELECT COUNT(*) FROM bp_prompts;    -- 18252

-- 4. Distribusi flag
SELECT is_common, COUNT(*) FROM bp_dictionary GROUP BY is_common;
-- Expected: 1 -> 40503, 0 -> 93522

SELECT is_active, COUNT(*) FROM bp_prompts GROUP BY is_active;
-- Expected: 1 -> 2749, 0 -> 15503

-- 5. Pastikan belum ada admin (setup masih tersedia)
SELECT COUNT(*) FROM admins;        -- 0
```

### 7.8 Catatan batas phpMyAdmin

- File SQL terbesar 1,81 MiB. Batas import phpMyAdmin InfinityFree **belum diuji**.
- Jika phpMyAdmin menolak file besar, alternatif aman **tanpa menjalankannya sekarang**:
  1. Import per file (sudah terpecah menjadi 001/002/001 — desain generator memang untuk ini).
  2. Jika masih ditolak, pecah file menjadi beberapa bagian pada batas `INSERT` statement
     (setiap statement maksimal 500 baris / ±1,9 MB, jadi pemecahan per-statement aman).
  3. Upload file lewat File Manager lalu gunakan fitur import dari server jika tersedia.
- **Jangan** menaikkan `upload_max_filesize`/`post_max_size` tanpa bukti dukungan hosting.

---

## 8. `.htaccess` Testing Plan

### 8.1 File yang diaudit

Terdapat **9 file `.htaccess`** (terverifikasi ada):

| Path | Byte | Isi utama |
|---|---:|---|
| `.htaccess` (root) | 1.613 | `Options -Indexes`, `DirectoryIndex`, blokir file sensitif, HTTPS redirect, blokir folder internal, hidden files, routing `games`, front controller |
| `games/.htaccess` | 528 | `Options -Indexes`, `DirectorySlash Off`, `FilesMatch` deny untuk `php\|js\|css\|…` |
| `app/.htaccess` | 143 | `Require all denied` (+ fallback) |
| `config/.htaccess` | 143 | `Require all denied` (+ fallback) |
| `database/.htaccess` | 143 | `Require all denied` (+ fallback) |
| `docs/.htaccess` | 143 | `Require all denied` (+ fallback) |
| `routes/.htaccess` | 143 | `Require all denied` (+ fallback) |
| `tools/.htaccess` | 143 | `Require all denied` (+ fallback) |
| `views/.htaccess` | 143 | `Require all denied` (+ fallback) |

### 8.2 Analisis urutan rule root

Urutan rule menentukan hasil, jadi ini dianalisis eksplisit:

1. **HTTPS redirect** — `RewriteCond %{HTTPS} off` + host bukan `localhost`/`127.0.0.1`
   → `301` ke `https://`.
2. **Blokir folder internal** — `^(app|config|database|docs|routes|views|tools)(/|$)` → `403`.
3. **Blokir hidden file** — `(^|/)\.(?!well-known/)` → `403` (`.well-known` dikecualikan).
4. **Route `games`** — jika `REQUEST_FILENAME` **bukan file**, `^games(/.*)?$` → `index.php`.
5. **Blokir file fisik di `games/`** — jika `REQUEST_FILENAME` **adalah file** → `403`.
6. **Front controller** — semua yang bukan file/direktori → `index.php`.

Konsekuensi penting:

- `/games/snake-reloaded` (direktori) → rule 4 (`!-f` benar) → `index.php` → **200**.
- `/games/snake-reloaded/play` (bukan file) → rule 4 → `index.php` → **200**.
- `/games/snake-reloaded/index.php` (**file** ada) → rule 4 dilewati → rule 5 → **403**.
- `/games/snake-reloaded/game.js` (**file tidak ada**) → rule 4 → `index.php` → tidak ada
  route yang cocok (`{slug}` = `[^/]+`, jadi tidak match `snake-reloaded/game.js`)
  → **404** (bukan 403).
- `/games/bomb-party/play` → route eksplisit `BombPartyController::play` →
  `BombPartyConfig::enabled()` = `false` → `notFound()` → **404**.

### 8.3 Tabel tes (dijalankan setelah upload)

Ganti `domain` dengan domain InfinityFree.

| # | Tes | URL | Expected | Catatan |
|---:|---|---|---|---|
| 1 | Homepage | `/` | **200** | |
| 2 | Homepage via front controller | `/index.php` | **200** | Dinormalisasi ke `/` |
| 3 | HTTPS redirect | `http://domain/` | **301** → `https://domain/` | Tidak boleh loop |
| 4 | Katalog game | `/games` | **200** | |
| 5 | Detail game | `/games/snake-reloaded` | **200** | Direktori, bukan file |
| 6 | Game play | `/games/snake-reloaded/play` | **200** | |
| 7 | Leaderboard | `/leaderboard` | **200** | |
| 8 | Kategori | `/categories` | **200** | |
| 9 | Profil | `/profile` | **200** | |
| 10 | Admin tanpa login | `/admin` | **302** → `/admin/login` | `AdminAuth::requireAdmin()` |
| 11 | Admin login | `/admin/login` | **200** | |
| 12 | Admin setup (belum ada admin) | `/admin/setup` | **200** | Form tampil; submit gagal tanpa token |
| 13 | Bomb Party | `/games/bomb-party/play` | **404** | Custom 404, bukan 200 |
| 14 | Route tidak ada | `/nonexistent` | **404** | Custom 404, bukan 200 |
| 15 | Hidden file | `/.env` | **403** | Rule 3 |
| 16 | Config file | `/config/database.local.php` | **403** | Rule 2 + `config/.htaccess` |
| 17 | Config dir | `/config/` | **403** | Rule 2 |
| 18 | Internal app dir | `/app/` | **403** | Rule 2 |
| 19 | File PHP internal | `/app/Controllers/BaseController.php` | **403** | Rule 2 |
| 20 | Raw game entry | `/games/snake-reloaded/index.php` | **403** | Rule 5 |
| 21 | Schema SQL | `/database/schema.sql` | **403** | Rule 2 |
| 22 | Docs | `/docs/PRD.md` | **403** | Rule 2 (jika `docs/` di-upload) |
| 23 | Routes | `/routes/web.php` | **403** | Rule 2 |
| 24 | Views | `/views/layouts/main.php` | **403** | Rule 2 |
| 25 | Tools | `/tools/hosting-preflight.php` | **403** | Rule 2 (jika file ada) |
| 26 | **Aset publik** | `/public/assets/css/tokens.css` | **200** | Harus bisa diakses |
| 27 | **Aset game publik** | `/public/assets/games/snake-reloaded/game.js` | **200** | Harus bisa diakses |
| 28 | API dengan method salah | `GET /api/scores` | **404** | Router: method mismatch → 404 |
| 29 | Security headers | `/` | Header Phase 8A ada | Lihat §8.5 |
| 30 | `.well-known` | `/.well-known/acme-challenge/test` | Bukan **403** | Rule 3 mengecualikan |

Tes 26–27 wajib: jika `.htaccess` terlalu agresif dan ikut memblokir `public/`, seluruh
CSS/JS/game akan gagal dimuat.

### 8.4 Risiko HTTPS reverse proxy

Preflight 8B-1 mendeteksi `HTTPS=on`, port `443`, dan `X-Forwarded-Proto=https`.
Rule redirect hanya memeriksa `%{HTTPS}`:

```apache
RewriteCond %{HTTPS} off
RewriteCond %{HTTP_HOST} !^localhost$ [NC]
RewriteCond %{HTTP_HOST} !^127\.0\.0\.1$
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301,NE]
```

**Risiko:** jika TLS diterminasi di reverse proxy dan Apache melihat `%{HTTPS} = off`,
maka setiap request HTTPS akan di-redirect ke HTTPS → **redirect loop**.

Perhatikan asimetri: helper PHP `is_https()` **sudah** memeriksa
`HTTP_X_FORWARDED_PROTO`, tetapi rule `.htaccess` **belum**.

**Status: NOT TESTED.** Wajib diuji pada langkah 3 tabel §8.3.

Jika terjadi loop, perbaikan yang disetujui (dokumentasi saja, belum diterapkan):

```apache
RewriteCond %{HTTPS} off
RewriteCond %{HTTP:X-Forwarded-Proto} !^https$ [NC]
RewriteCond %{HTTP_HOST} !^localhost$ [NC]
RewriteCond %{HTTP_HOST} !^127\.0\.0\.1$
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301,NE]
```

Jangan mengubah arsitektur routing atau menambah entry point baru.

### 8.5 Troubleshooting

| Gejala | Pemeriksaan |
|---|---|
| Semua URL → 404 | `mod_rewrite` tidak aktif, atau `.htaccess` tidak terbaca. Uji `/index.php` langsung. |
| Semua URL → 403 | Rule 2 terlalu agresif / `Options -Indexes` konflik. Cek error log. |
| Redirect loop | §8.4 — tambahkan kondisi `X-Forwarded-Proto`. |
| File internal bisa diakses | `.htaccess` tidak ter-upload (file dot sering tersembunyi di File Manager). Aktifkan "show hidden files". |
| CSS/JS 404 | `public/assets/` tidak ter-upload lengkap, atau `base_path` salah. Cek `view-source` untuk URL aset. |
| 500 pada semua halaman | `config/database.local.php` salah/absen. Cek `error_log`; pesan generik sengaja tidak membocorkan kredensial. |
| 500 hanya di halaman tertentu | Ekstensi PHP hilang (mis. `mbstring`). Bandingkan dengan preflight 8B-1. |
| Header keamanan tidak muncul | Output dimulai sebelum `header()` (mis. BOM/whitespace di file PHP). |
| `.htaccess` diabaikan total | InfinityFree membatasi directive tertentu. Uji `Options -Indexes` terpisah. |

`mod_rewrite` **belum terverifikasi** (`apache_get_modules()` tidak tersedia di preflight).
Status production tetap **NOT TESTED**.

---

## 9. Deployment Package Structure

Struktur **aktual** setelah upload (bukan contoh):

```text
htdocs/                                  ← document root domain
├── .htaccess                            1.613 B   rewrite + security + HTTPS
├── index.php                            3.807 B   front controller + security headers
│
├── app/                                 40 file   400.709 B
│   ├── .htaccess                                  deny all
│   ├── Controllers/                     17 file
│   │   ├── Admin/                       7 file
│   │   ├── Api/                         2 file
│   │   └── (public controllers)        8 file
│   ├── Helpers/                         8 file
│   └── Models/                          14 file
│
├── config/                              7 file    9.858 B
│   ├── .htaccess                                  deny all
│   ├── admin-setup.example.php
│   ├── app.php
│   ├── bomb_party.php                             enabled = false
│   ├── database.example.php
│   ├── database.php                               loader
│   ├── games.php
│   └── database.local.php               ← DIBUAT MANUAL DI SERVER (tidak di-upload)
│
├── database/                            12 file   3.119.413 B
│   ├── .htaccess                                  deny all
│   ├── schema.sql                       18.079 B  import #1
│   ├── seed.sql                         4.370 B   import #2
│   ├── migrations/                      5 file    referensi saja
│   └── seeds/bomb-party/
│       ├── dictionary/                  2 file    import #3, #4
│       └── prompts/                     1 file    import #5
│
├── docs/                                1 file    143 B
│   └── .htaccess                                  deny all
│
├── games/                               8 file    2.482 B
│   ├── .htaccess                                  deny raw files
│   ├── bomb-party/index.php             401 B     (tidak diakses langsung)
│   ├── brain-battle/index.php
│   ├── dungeon-escape/index.php
│   ├── gem-match/index.php
│   ├── pixel-jumper/index.php
│   ├── snake-reloaded/index.php
│   └── space-defender/index.php
│
├── public/                              78 file   2.581.745 B
│   └── assets/
│       ├── audio/                       (kosong)
│       ├── css/                         14 file   + pages/
│       ├── fonts/                       8 woff2   Inter, Pixelify Sans, Silkscreen
│       ├── games/                       35 file   per-game JS/CSS/audio
│       ├── images/                      6 webp    thumbnail game
│       ├── js/                          12 file   core, components, pages
│       └── vendor/                      5 file    gsap, ScrollTrigger, phaser
│
├── routes/                              2 file    6.087 B
│   ├── .htaccess                                  deny all
│   └── web.php                                   59 route
│
├── tools/                               1 file    143 B
│   └── .htaccess                                  deny all
│
└── views/                               37 file   283.049 B
    ├── .htaccess                                  deny all
    ├── admin/                           12 file
    ├── categories/                      2 file
    ├── components/                      8 file
    ├── errors/                          2 file   404.php, 500.php
    ├── games/                           4 file
    ├── home/                            1 file
    ├── layouts/                         3 file
    ├── leaderboard/                     2 file
    └── player/                          2 file
```

Verifikasi dependency runtime:
- **GSAP** `3.12.5` — `public/assets/vendor/gsap/gsap.min.js` + `ScrollTrigger.min.js` ✅ lokal
- **Phaser** `3.80.1` — `public/assets/vendor/phaser/phaser.min.js` ✅ lokal
- **Font** — 8 file `.woff2` lokal (Inter 400/500/600/700, Pixelify Sans 600/700,
  Silkscreen 400/700) ✅
- **Tidak ada** referensi CDN di `views/` (grep `https?://` = 0 hasil) ✅
- **Tidak ada** `node_modules/`, `vendor/` Composer, atau runtime Node.js ✅

---

## 10. Rollback Procedure

### 10.1 Backup sebelum deployment

Website lama di `less.rf.gd` adalah situs testing yang akan digantikan. Dua pilihan:

**Pilihan A — backup opsional (disarankan jika ingin arsip):**
```text
1. Download seluruh isi htdocs/ lama ke arsip lokal (FTP recursive / File Manager zip).
2. Simpan sebagai arsip ber-tanggal, mis. htdocs-backup-2026-12-18.zip.
```
Ini **arsip**, bukan prasyarat. Tidak wajib jika situs lama memang tidak diperlukan.

**Pilihan B — penggantian langsung:**
Hapus isi `htdocs/` lama, lalu upload paket Playground. **Hanya setelah pengguna
menyetujui deployment.**

Aturan:
- **Jangan** menghapus website lama pada fase ini.
- **Jangan** menghapus `cgi-bin/` jika ada.
- Database Playground (`if0_43270392_playground`) **terpisah** dari database situs lama.
- Database baru masih **kosong**. **Jangan** membuat backup database kosong lalu
  memperlakukannya sebagai "backup data production" — itu menyesatkan.

### 10.2 Rollback file

```text
1. (Opsional) Hentikan akses sementara — lihat §10.4.
2. Pulihkan isi htdocs/ dari arsip backup (Pilihan A).
   Jika tidak ada arsip, upload ulang paket Playground yang diketahui baik.
3. Verifikasi config/database.local.php dan seluruh .htaccess ada.
4. Uji homepage dan routing (tes 1, 4, 5, 6 di §8.3).
5. Pastikan database yang dipakai sesuai versi aplikasi
   (cek skema: SHOW TABLES; harus 18 tabel).
```

### 10.3 Rollback database

Dilakukan **hanya jika** import/migration sudah dijalankan pada fase deployment.

```text
1. Jika ada backup SQL sebelum import: import ulang file backup tersebut.
2. Jika tidak ada backup: database adalah fresh install, sehingga rollback = drop
   seluruh tabel lalu import ulang schema.sql + seed (urutan §7.2).
3. Jangan menghapus database itu sendiri kecuali pengguna memintanya.
```

**Jangan** menjalankan restore sekarang.

### 10.4 Emergency maintenance

**Diperiksa:** `index.php` **tidak** memiliki mekanisme maintenance mode.
Tidak ada pengecekan file `.maintenance`, dan tidak ada flag konfigurasi terkait.

**Jangan** mengasumsikan file `.maintenance` dikenali aplikasi — file itu **tidak**
berpengaruh apa pun.

Alternatif darurat **tanpa mengubah kode**:

| Skenario | Tindakan |
|---|---|
| Halaman error total | Rename `index.php` → `index.php.bak` lewat File Manager. Semua request jadi 404/403. Kembalikan setelah selesai. |
| Ingin tampil halaman statis | Upload `index.html` sementara; `DirectoryIndex index.php` mendahulukan PHP, jadi rename `index.php` dulu. |
| Matikan fitur tertentu | Ubah `config/bomb_party.php` → `'enabled' => false` (sudah false). |
| Kembali ke versi sebelumnya | Rollback file §10.2. |

Catatan: rename `index.php` membuat **seluruh** situs tidak dapat diakses — gunakan
hanya untuk downtime singkat dan terdokumentasi.

---

## 11. Post-Deployment Smoke Test

Dijalankan **berurutan** setelah upload + import. Centang hanya jika hasil sesuai.

### 11.1 Infrastructure

- [ ] Homepage `/` → **200**, tampilan normal
- [ ] HTTPS aktif; `http://` → **301** ke `https://`
- [ ] Redirect HTTP→HTTPS **tidak loop** (cek dengan mode incognito)
- [ ] Security headers ada: `X-Content-Type-Options`, `X-Frame-Options`,
      `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`
- [ ] `X-Powered-By` **tidak** muncul
- [ ] `.htaccess` protection: `/app/`, `/config/`, `/database/`, `/routes/`,
      `/views/`, `/tools/`, `/docs/` → **403**
- [ ] `/config/database.local.php` → **403**
- [ ] `/.env` → **403**
- [ ] `/games/snake-reloaded/index.php` → **403**
- [ ] Aset publik `/public/assets/css/tokens.css` → **200**
- [ ] Aset game `/public/assets/games/snake-reloaded/game.js` → **200**

### 11.2 Core features

- [ ] Katalog game `/games` → 200, 7 kartu game tampil
- [ ] Detail game `/games/snake-reloaded` → 200
- [ ] Game play shell `/games/snake-reloaded/play` → 200, canvas/UI tampil
- [ ] Leaderboard `/leaderboard` → 200
- [ ] Profil `/profile` → 200, modal nickname muncul
- [ ] Kategori `/categories` → 200, 6 kategori
- [ ] Route tidak ada `/nonexistent` → **404** dengan halaman error kustom

### 11.3 Player flow

- [ ] Isi nickname → `POST /player/identity` sukses
- [ ] Cookie `pg_guest_token` dibuat dengan flag `HttpOnly`, `SameSite=Lax`
      (dan `Secure` karena HTTPS)
- [ ] Token mentah **tidak** ada di `localStorage`
- [ ] Main game → `POST /api/play-sessions` membuat `play_nonce`
- [ ] Selesai game → `POST /api/scores` sukses, skor tersimpan
- [ ] Skor muncul di leaderboard
- [ ] Ganti nickname → record `players` **yang sama** ter-update
- [ ] Reload halaman → identitas tetap (cookie masih valid)

### 11.4 Admin

- [ ] `/admin` tanpa login → **302** ke `/admin/login`
- [ ] `/admin/login` → 200
- [ ] Buat `config/admin-setup.local.php` dengan hash token
      (`php -r "echo hash('sha256', 'TOKEN');"`)
- [ ] `/admin/setup` → form tampil; submit dengan token benar → admin pertama dibuat
- [ ] **Hapus** `config/admin-setup.local.php` setelah setup
- [ ] Login admin → sukses, cookie `pg_admin_session` dibuat
- [ ] Dashboard `/admin` → statistik tampil
- [ ] CRUD game: create / edit / toggle-active / toggle-featured / delete
- [ ] CRUD kategori: create / edit / delete
- [ ] Player management: list + detail
- [ ] Score management: list + detail + moderate + delete
- [ ] Review management: list + hide / restore / delete
- [ ] Logout → sesi berakhir

> **Jangan** membuka `/admin/setup` tanpa memastikan mekanisme token production.
> Tanpa token terkonfigurasi, form tetap tampil tetapi submit akan gagal.

### 11.5 Bomb Party (harus tetap disabled)

- [ ] `config/bomb_party.php` → `'enabled' => false`
- [ ] `/games/bomb-party/play` → **404** (halaman 404 kustom, bukan lobby)
- [ ] `SELECT is_active FROM games WHERE slug='bomb-party'` → **0**
- [ ] Bomb Party **tidak** muncul sebagai game yang bisa dimainkan di katalog
- [ ] API `/api/bomb-party/rooms` tidak dapat dipakai untuk membuat room
- [ ] Tidak ada aktivasi otomatis setelah import seed

---

## 12. Blockers dan Rekomendasi

### 12.1 Blocker untuk tahap **upload** (paket)

**Tidak ada.** Paket dokumentasi dan manifest siap dipakai.

### 12.2 Item NOT TESTED yang harus diselesaikan **selama/setelah** upload

| Item | Dampak | Cara menutup |
|---|---|---|
| `mod_rewrite` aktif di hosting | Routing & proteksi bergantung padanya | Tes 1, 4, 5, 6, 16 di §8.3 |
| HTTPS redirect tanpa loop | Risiko redirect loop (§8.4) | Tes 3 di §8.3 |
| Batas upload FTP | Bisa memaksa upload per-folder | Amati saat upload pertama |
| Batas import phpMyAdmin | Bisa menolak file 1,81 MiB | §7.8 |
| Kapasitas disk | 6,11 MiB + DB ~15–25 MiB | Amati panel hosting |
| Perilaku rate limiter | Preflight hanya membuktikan `/home/tmp` writable | Uji submit skor berulang |
| Koneksi DB production | Preflight tidak punya `database.local.php` | Tes setelah §5.3 dibuat |

### 12.3 Rekomendasi

1. Upload lewat **FTP client** (binary mode), bukan File Manager satu-per-satu, karena
   188 file kecil.
2. **Pastikan file dot (`.htaccess`) ikut ter-upload** — ini penyebab paling umum
   proteksi gagal.
3. Import SQL **satu per satu** dengan urutan §7.2; verifikasi hitungan §7.7 setelah
   setiap file besar.
4. Jalankan §8.3 **sebelum** mengumumkan situs live.
5. Simpan `config/admin-setup.local.php` hanya selama setup, lalu hapus.
6. Jangan aktifkan Bomb Party pada fase ini.
7. Setelah import berhasil, folder `database/` boleh dihapus dari server
   (opsional; jangan lupa `.htaccess` ikut terhapus jika foldernya dihapus).

---

## 13. Status Pemeriksaan

| # | Pemeriksaan | Status | Bukti |
|---:|---|---|---|
| 1 | Git preflight (branch, HEAD, tree) | **PASS** | §2 |
| 2 | Inventaris repository (245 file) | **PASS** | §4.1 |
| 3 | Manifest runtime (188 file) | **PASS** | §3.1, `DEPLOYMENT_MANIFEST.md` |
| 4 | Daftar excluded + alasan | **PASS** | §3.2 |
| 5 | Daftar decision-needed | **PASS** | §3.3 |
| 6 | Ukuran & 20 file terbesar | **PASS** | §4.2–4.3 |
| 7 | Estimasi upload (asumsi eksplisit) | **PASS** | §4.5 |
| 8 | Batas FTP/phpMyAdmin/disk | **NOT TESTED** | §4.4 |
| 9 | Loader `database.local.php` | **PASS** | §5.2 |
| 10 | `database.local.php` di `.gitignore` | **PASS** | §5.4 |
| 11 | Proteksi `config/` (statis) | **PASS** | §5.5 |
| 12 | Base path root `htdocs/` = `''` | **PASS** | §6.2 |
| 13 | Override `app.local.php` (tanpa dibuat) | **PASS** | §6.3 |
| 14 | Path & ukuran 5 file SQL | **PASS** | §7.1 |
| 15 | Jumlah tabel = 18 | **PASS** | §7.3 |
| 16 | Cakupan migration di `schema.sql` | **PASS** | §7.4 |
| 17 | Hitung seed (6 / 7 / 134.025 / 18.252) | **PASS** | §7.5 |
| 18 | Bomb Party `enabled=false` | **PASS** | §7.6 |
| 19 | Bomb Party `is_active=0` di seed | **PASS** | §7.6 |
| 20 | 9 file `.htaccess` ada | **PASS** | §8.1 |
| 21 | Analisis urutan rule | **PASS** | §8.2 |
| 22 | `.htaccess` berjalan di hosting | **NOT TESTED** | §8.5 |
| 23 | HTTPS redirect tanpa loop | **NOT TESTED** | §8.4 |
| 24 | Struktur deployment vs repo | **PASS** | §9 |
| 25 | Dependency vendor lokal (GSAP, Phaser, font) | **PASS** | §9 |
| 26 | Tidak ada CDN di views | **PASS** | §9 |
| 27 | Prosedur rollback file/DB | **PASS (dokumentasi)** | §10 |
| 28 | Mekanisme maintenance mode | **TIDAK ADA** (terverifikasi) | §10.4 |
| 29 | Smoke test checklist | **PASS (dokumentasi)** | §11 |
| 30 | Tidak ada password di laporan | **PASS** | §16 |

---

## 14. Verdict

# ✅ GO — untuk tahap upload

Paket dokumentasi dan manifest **siap digunakan** sebagai panduan tahap upload.

**GO bukan izin untuk melakukan upload atau deployment.** Upload tetap memerlukan
persetujuan eksplisit pengguna, dan hasilnya harus diverifikasi dengan §8.3 + §11.

Alasan GO:
- Manifest berasal dari inspeksi repository aktual (188 file, ukuran terukur).
- Konfigurasi DB, base path, dan urutan import terverifikasi terhadap kode nyata.
- `schema.sql` terbukti lengkap untuk fresh install (18 tabel, semua migration tercakup).
- Bomb Party terverifikasi nonaktif pada dua lapis.
- Seluruh item NOT TESTED sudah punya prosedur pengujian eksplisit.

Yang **tidak** boleh disimpulkan dari GO:
- `.htaccess` production **belum** terbukti berjalan.
- HTTPS redirect **belum** terbukti bebas loop.
- Batas FTP/phpMyAdmin/disk **belum** diketahui.
- Koneksi DB production **belum** diuji.

---

## 15. Kepatuhan Scope

| Larangan | Status |
|---|---|
| Upload file ke InfinityFree | Tidak dilakukan |
| Menghapus/menimpa `htdocs/` | Tidak dilakukan |
| Import database | Tidak dilakukan |
| Menjalankan migration | Tidak dilakukan |
| Mengaktifkan Bomb Party | Tidak dilakukan |
| Mengubah gameplay | Tidak dilakukan |
| Mengubah animasi | Tidak dilakukan |
| Mengubah konfigurasi lokal XAMPP | Tidak dilakukan |
| Mengubah kode aplikasi | Tidak dilakukan |
| Menghapus/memindahkan file repository | Tidak dilakukan |
| Commit | Tidak dilakukan |
| Push | Tidak dilakukan |
| Deploy | Tidak dilakukan |

Perubahan hanya berupa **2 file dokumen deliverable**:
`PHASE_8B_2_DEPLOYMENT_PACKAGE_REPORT.md` dan `DEPLOYMENT_MANIFEST.md`.

Audit Phase 8, 8A, dan 8B-1 **tidak diulang** — hasilnya dipakai sebagai baseline.
Laporan terdahulu tidak diubah dan tidak dihapus.

---

## 16. Final Verification

| Verifikasi | Hasil |
|---|---|
| Password/credential di laporan | **Tidak ada** (hanya placeholder `ISI_PASSWORD_INFINITYFREE_DI_SERVER`) |
| File aplikasi berubah | **Tidak ada** (`git diff` kosong, `git diff --cached` kosong) |
| Database import/migration dijalankan | **Tidak ada** |
| Bomb Party disabled | **Ya** — `enabled=false`, `is_active=0` |
| Git status | 4 untracked lama + 2 deliverable baru; 0 staged; 0 modified |
| Commit/push | **Tidak ada** |
| HEAD | `313fd159916040d728298c9e8a8cb7ab92f14163` (tidak berubah) |

File deliverable baru:
- `PHASE_8B_2_DEPLOYMENT_PACKAGE_REPORT.md` (laporan ini)
- `DEPLOYMENT_MANIFEST.md` (checklist upload 188 path)

---

## 17. Langkah Selanjutnya

Fase 8B-2 **berhenti di sini**. Menunggu persetujuan pengguna.

Setelah disetujui, tahap berikutnya (belum dimulai):

1. Persetujuan pengguna untuk upload.
2. Upload 188 file runtime ke `htdocs/` via FTP.
3. Buat `config/database.local.php` manual di server.
4. Import 5 file SQL sesuai §7.2.
5. Jalankan §7.7 (verifikasi DB) dan §8.3 (verifikasi `.htaccess`).
6. Jalankan §11 (smoke test).
7. Siapkan `config/admin-setup.local.php`, buat admin pertama, lalu hapus.

Jangan melanjutkan ke Phase 8B-3 atau fase lain secara otomatis.
