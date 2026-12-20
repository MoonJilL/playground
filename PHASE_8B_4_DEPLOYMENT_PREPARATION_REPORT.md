# PHASE 8B-4 — APPLICATION DEPLOYMENT PREPARATION REPORT

**Project:** Playground
**Phase:** 8B-4 — Application Deployment Preparation (InfinityFree)
**Repository:** `C:\xampp\htdocs\playground`
**Branch:** `main`
**HEAD:** `8e034939dc151f101331da0162afda95d71b2c19` (`8e03493`)
**Tanggal:** 2026-12-18
**Target hosting:** `https://less.rf.gd/` — document root `htdocs/` (akun `if0_43270392`)
**Production database:** `if0_43270392_playground` @ `sql307.infinityfree.com:3306`
**Baseline:** Phase 8B-3 (HTTPS remediation, commit `8e03493`) dan Phase 8C-3 (production DB import & verification, PASS, MariaDB 11.8.10)

---

# ✅ GO — SIAP UPLOAD (SETELAH BACKUP + PERSETUJUAN EKSPLISIT)

Paket upload final **siap** digunakan. Tidak ada blocker persiapan. **Belum ada file yang diunggah**, database tidak disentuh, dan Bomb Party tetap nonaktif. Upload hanya boleh dimulai setelah pengguna memberi persetujuan eksplisit dan backup `htdocs` saat ini dibuat.

---

## 1. Ringkasan Eksekutif

| # | Tugas | Hasil |
|---:|---|---|
| 1 | Git preflight & inventaris tracked/untracked | **PASS** — `main` @ `8e03493`, staged kosong, `database/schema.sql` tetap +1 baris dari 8C-2, tidak ada perubahan tak terduga |
| 2 | Periksa `DEPLOYMENT_MANIFEST.md` vs repo terkini | **PASS** — manifest lama (8B-2) diperbarui ke kondisi aktual |
| 3 | Daftar runtime, exclusions, optional akurat | **PASS** — 188 runtime / 38 excluded / 29 optional = 255 file repo |
| 4 | Audit mekanisme konfigurasi database produksi | **PASS** — loader `config/database.local.php` + template produksi placeholder diverifikasi |
| 5 | Siapkan konfigurasi produksi dengan placeholder | **PASS** — `config/database.production.example.php` dibuat; **tanpa password asli** |
| 6 | Pastikan konfigurasi lokal DB tidak ikut diunggah | **PASS** — `config/database.local.php` gitignored + masuk excluded set |
| 7 | Verifikasi `.htaccess` terbaru sesuai commit `8e03493` | **PASS** — worktree identik dengan HEAD; 2,404 byte; SHA-256 root dicatat |
| 8 | Checklist upload mempertimbangkan isi `htdocs` saat ini | **PASS** — inventaris read-only 3 file & langkah backup tercatat di checklist |
| 9 | File backup hosting tidak tertimpa/terhapus tanpa instruksi | **PASS** — tidak ada perubahan pada hosting; aturan backup & file lama eksplisit |
| 10 | Urutan upload dan rollback terdokumentasi | **PASS** — `DEPLOYMENT_UPLOAD_CHECKLIST.md` |

**Deliverable fase ini:**
1. `PHASE_8B_4_DEPLOYMENT_PREPARATION_REPORT.md` (laporan ini)
2. `DEPLOYMENT_MANIFEST.md` (diperbarui, self-contained runtime + excluded + optional + manual files)
3. `DEPLOYMENT_UPLOAD_CHECKLIST.md` (checklist upload manual + backup + rollback)
4. `config/database.production.example.php` (template konfigurasi produksi, placeholder, tidak diupload)

---

## 2. Git Preflight & Kepatuhan Batasan

| Item | Nilai | Status |
|---|---|---|
| Branch | `main` | PASS |
| HEAD | `8e034939dc151f101331da0162afda95d71b2c19` | PASS (`8e03493`) |
| Staged | kosong | PASS |
| Modified tracked | `database/schema.sql` (+1 baris, perubahan Phase 8C-2 yang belum di-commit) | PASS (dibiarkan, tidak diubah) |
| Ignored | `.vscode/`, `config/database.local.php` | PASS (tidak disentuh) |
| Commit / push | tidak ada | PASS |
| Perintah Git destruktif | tidak ada | PASS |
| File untracked lama | dipertahankan semua | PASS |

**Sebelum Phase 8B-4 (10 untracked):** `DEPLOYMENT_MANIFEST.md`, `PHASE_8B_1_HOSTING_PREFLIGHT_REPORT.md`, `PHASE_8B_2_DEPLOYMENT_PACKAGE_REPORT.md`, `PHASE_8B_INFINITYFREE_COMPATIBILITY_REPORT.md`, `PHASE_8C_1_PRODUCTION_DATABASE_PREPARATION_REPORT.md`, `PHASE_8C_2_SCHEMA_IMPORT_SAFETY_FIX_REPORT.md`, `PHASE_8C_3_PRODUCTION_DATABASE_IMPORT_REPORT.md`, `PHASE_8_PRODUCTION_READINESS_REPORT.md`, `PRODUCTION_DATABASE_IMPORT_GUIDE.md`, `tools/hosting-preflight.php`.

**Deliverable baru/updated Phase 8B-4 (3 file baru/updated + laporan):**
- `DEPLOYMENT_MANIFEST.md` (updated, tetap untracked)
- `DEPLOYMENT_UPLOAD_CHECKLIST.md` (baru, untracked)
- `config/database.production.example.php` (baru, untracked)
- `PHASE_8B_4_DEPLOYMENT_PREPARATION_REPORT.md` (baru, untracked)

**Kepatuhan batasan fase:**

| Batasan | Kepatuhan |
|---|---|
| Tidak upload file | **PASS** — tidak ada upload; File Manager hosting hanya dibuka read-only untuk inspeksi |
| Tidak mengubah database produksi/lokal | **PASS** — tidak ada query DB, koneksi DB, atau import di fase ini |
| Tidak mengaktifkan Bomb Party | **PASS** — `config/bomb_party.php` `'enabled' => false` tetap; DB production `is_active = 0` tetap (baseline 8C-3) |
| Tidak memasukkan password ke repo/laporan | **PASS** — hanya placeholder; password lokal tidak ditampilkan/dicatat; template berisi placeholder |
| Tidak commit/push | **PASS** |
| Tidak menghapus file untracked | **PASS** — semua file lama dipertahankan |
| Tidak menjalankan Git destruktif | **PASS** |
| Tidak mengubah gameplay/desain/animasi | **PASS** — tidak ada file aplikasi/game/CSS/JS diubah |
| Tidak mengulang audit PASS tanpa alasan | **PASS** — audit 8A/8B-1/8B-2/8B-3/8C-3 dijadikan baseline; fokus audit 8B-4 pada manifest, config DB, `.htaccess`, dan isi hosting |

---

## 3. Update `DEPLOYMENT_MANIFEST.md`

Manifest 8B-2 dibuat pada HEAD `313fd15`, sebelum commit HTTPS 8B-3 dan import DB 8C. Perbedaan yang ditemukan dan diperbaiki:

| Item | Manifest lama (8B-2) | Manifest terbaru (8B-4) |
|---|---|---|
| Source HEAD | `313fd15` | `8e03493` (working tree + `database/schema.sql` 8C-2) |
| Root `.htaccess` | 1,613 B | **2,404 B** (+791 B, Phase 8B-3) |
| Runtime set | 188 file / 6,409,091 B | **188 file / 6,409,882 B** (6.11 MiB) |
| Excluded set | 30 file (daftar di laporan 8B-2) | **38 file** (daftar lengkap di manifest §B) |
| Optional set | 29 file / 693,700 B (daftar di laporan 8B-2) | **29 file / 693,700 B** (daftar lengkap di manifest §C) |
| Jumlah file repo (tanpa `.git/`) | 247 | **255** (repo akhir + 3 deliverable 8B-4) |
| Top-level root | 2 file / 5,420 B | **2 file / 6,211 B** |

**Verifikasi manifest aktual (dihitung dari filesystem):**

- Seluruh **188 path runtime** ada di repo dan ukuran byte-nya cocok dengan manifest; total **6,409,882 byte**.
- Total optional **29 file / 693,700 byte** cocok.
- Total excluded **38 file**; partisi bersih: `188 + 38 + 29 = 255` file.
- Tidak ada file runtime yang ditambah/dihapus dibanding 8B-2; hanya ukuran `.htaccess` berubah.

**Rincian runtime set per direktori (hasil ukur aktual):**

| Direktori tujuan | File | Byte |
|---|---:|---:|
| root (`index.php`, `.htaccess`) | 2 | 6,211 |
| `app/` | 40 | 400,709 |
| `config/` | 7 | 9,858 |
| `database/` (`.htaccess`, schema, seed, 5 migration, 4 seed) | 12 | 3,119,455 |
| `docs/` (hanya `.htaccess`) | 1 | 143 |
| `games/` | 8 | 2,482 |
| `public/` | 78 | 2,581,745 |
| `routes/` | 2 | 6,087 |
| `tools/` (hanya `.htaccess`) | 1 | 143 |
| `views/` | 37 | 283,049 |
| **Total** | **188** | **6,409,882** |

**Rincian per ekstensi runtime:** `.php` 90 file (704,892 B), `.js` 42 (2,104,197 B), `.css` 21 (302,518 B), `.sql` 10 (3,117,827 B), `.htaccess` 9 (3,933 B), `.woff2` 8 (122,136 B), `.webp` 6 (51,774 B), `.json` 1 (1,485 B), `.md` 1 (1,120 B).

**Catatan penting:**
- `database/schema.sql` di working tree berukuran **18,121 B** dan sudah mencakup `DROP TABLE IF EXISTS score_submissions` (perubahan 8C-2 yang belum di-commit). Manifest mengukur working tree aktual, bukan blob HEAD 18,078 B.
- File SQL `database/` tetap termasuk runtime set (188 file) dan diproteksi `.htaccess`. **Database production sudah diimpor dan diverifikasi pada Phase 8C-3** — upload aplikasi tidak boleh menjalankan import/migration ulang.
- `config/database.production.example.php` sengaja **tidak** masuk runtime set (excluded) karena hanya template referensi manual.
- `tools/` runtime hanya `.htaccess`; seluruh `tools/*.php`/`.mjs` excluded.
- `docs/` runtime hanya `.htaccess`; seluruh `docs/*.md` optional/skip.

---

## 4. Audit Konfigurasi Database Production

### 4.1 Mekanisme loader (`config/database.php`)

| Tahap | Perilaku terverifikasi | Status |
|---|---|---|
| Sumber nilai | Environment `PLAYGROUND_DB_HOST/PORT/NAME/USER/PASS` (fallback `127.0.0.1`, `3306`, kosong) lalu `config/database.local.php` di-`array_merge` **di atas** defaults | PASS |
| Prioritas | `config/database.local.php` **menang** atas environment variable | PASS |
| Validasi wajib | `host`, `database`, `username` tidak boleh kosong; jika kosong → `RuntimeException` dengan panduan membuat `database.local.php` | PASS |
| DSN | `mysql:host=…;port=…;dbname=…;charset=utf8mb4` | PASS |
| Opsi PDO | `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false` | PASS |
| Init command | `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+00:00'` (fallback `SET time_zone` bila konstanta tidak ada) | PASS |
| Error handling | Kegagalan koneksi dicatat ke `error_log` lalu melempar `RuntimeException('Unable to connect to the database.')`; tidak mengembalikan kredensial ke browser | PASS |
| Ekstensi | PDO MySQL tersedia di hosting (preflight 8B-1 PASS; PHP default hosting 8.4) | PASS (baseline) |

**Kesimpulan:** `config/database.local.php` adalah satu-satunya mekanisme konfigurasi produksi yang andal di InfinityFree (environment variable tidak disediakan shared hosting).

### 4.2 Konfigurasi lokal & proteksi dari upload

- `config/database.local.php` lokal (XAMPP) ada (437 B), berisi host `127.0.0.1` / database `playground_db`; password **tidak ditampilkan** di audit ini.
- `git check-ignore -v config/database.local.php` → `.gitignore:8` — terkonfirmasi **tidak ditrack**.
- `git status --ignored --short` → `!! config/database.local.php`; file ini masuk **excluded set** manifest dan **tidak boleh diunggah**.
- `.gitignore` juga mengabaikan `config/local.php`, `config/app.local.php`, `config/admin-setup.local.php`, `config/bomb_party.local.php`.
- `config/.htaccess` (143 B) berisi `Require all denied` / fallback `Deny from all`; root `.htaccess` juga memblokir prefix `config` dengan `[F,L]`.
- File tracked di `config/`: `.htaccess`, `admin-setup.example.php`, `app.php`, `bomb_party.php`, `database.example.php`, `database.php`, `games.php` (7 file runtime). `database.production.example.php` adalah file baru excluded.

### 4.3 Template konfigurasi produksi (placeholder, tanpa password asli)

File baru: **`config/database.production.example.php`** (syntax `php -l` PASS). Nilainya:

| Key | Nilai di template |
|---|---|
| `host` | `sql307.infinityfree.com` |
| `port` | `3306` |
| `database` | `if0_43270392_playground` |
| `username` | `if0_43270392` |
| `password` | `ISI_PASSWORD_DATABASE_DARI_CONTROL_PANEL` (**placeholder**, bukan password asli) |
| `charset` | `utf8mb4` |
| `collation` | `utf8mb4_unicode_ci` |

Template **tidak dibaca otomatis** oleh aplikasi dan **tidak diupload**. Pembacaan hanya dari `config/database.local.php`.

### 4.4 Prosedur creation manual di server

1. Setelah file runtime diupload, buka InfinityFree File Manager → `htdocs/config/`.
2. Buat `database.local.php` baru (manual, **bukan** upload file lokal).
3. Salin array dari `config/database.production.example.php`; ganti placeholder `password` dengan password database asli dari control panel InfinityFree.
4. Jangan pernah mencetak/menyalin password ke chat, laporan, checklist, repository, atau commit.
5. Verifikasi akses publik `https://less.rf.gd/config/database.local.php` → **403**, dan homepage dapat terhubung ke database tanpa error koneksi.
6. File tetap gitignored di lokal; salinan server tidak pernah masuk repo.

**Status:** template siap, mekanisme terverifikasi statis/lint; koneksi runtime production **NOT TESTED** sampai upload dan file server dibuat.

---

## 5. Verifikasi `.htaccess` Terbaru (Commit `8e03493`)

| Pemeriksaan | Hasil |
|---|---|
| `git diff -- .htaccess` | **kosong** — worktree identik dengan HEAD `8e03493` |
| Git blob hash worktree vs `HEAD:.htaccess` | `709b08772fb4548ba6369ce658e2ac84a0246316` = **sama** |
| Ukuran file | **2,404 byte** (58 baris) |
| SHA-256 file worktree | `4127085f0cb34c8d6a771845966c16df8d4bf3c8d6afafa6d1e9e9c9b84d29df` |
| Jumlah `.htaccess` di repo | **9 file** / 3,933 B — semua tracked dan tidak berubah vs HEAD |

Isi penting root `.htaccess` yang terverifikasi:
- `Options -Indexes`, `DirectoryIndex index.php`.
- `<FilesMatch>` menolak `.htaccess`, `.gitignore`, `.env`, `composer.json/lock`, `package(-lock).json`.
- Redirect HTTP → HTTPS **Phase 8B-3**: `RewriteCond %{HTTPS} off`, `SERVER_PORT !^443$`, `X-Forwarded-Proto !^https$` (anti-loop reverse proxy), kecualikan `localhost`/`127.0.0.1`, `R=301,NE`.
- Blok akses langsung folder internal: `^(app|config|database|docs|routes|views|tools)(/|$)` → `[F,L,NC]`.
- Blok file/folder tersembunyi kecuali `.well-known`.
- Routing `/games` / `/games/{slug}` lewat `index.php`; blokir file fisik di `games/`; front controller untuk request non-file/non-directory.
- `.htaccess` subfolder: `app`, `config`, `database`, `docs`, `routes`, `tools`, `views` masing-masing 143 B (deny all); `games/.htaccess` 528 B (proteksi file mentah game).

**Status:** kecocokan dengan commit `8e03493` **PASS**. Perilaku aktual di hosting setelah upload tetap **NOT TESTED** (masuk checklist pasca-upload).

---

## 6. Kondisi `htdocs` Hosting Saat Ini (Inspeksi Read-Only)

Dibuka via browser terautentikasi → InfinityFree dashboard → File Manager (`filemanager.ai`) → `/htdocs`. **Tidak ada upload, edit, hapus, atau modifikasi apa pun.**

| Path di `htdocs/` | Ukuran tampilan | Modified | Tindakan yang direncanakan |
|---|---:|---|---|
| `.htaccess` | 2.35 KB | Dec 17 18:28 | Backup dulu, lalu ditimpa `.htaccess` runtime (2,404 B) atas persetujuan pengguna |
| `index.php` | 3.72 KB | Dec 17 16:58 | Backup dulu, lalu ditimpa `index.php` runtime (3,807 B) atas persetujuan pengguna |
| `Test.html` | 75 B | Dec 17 18:33 | **Bukan runtime set**; jangan hapus/timpa tanpa instruksi eksplisit (biarkan / pindah ke backup / hapus sesuai keputusan pengguna) |

Di root akun (di luar `htdocs/`) terlihat `.htaccess-ori-off` (534 B), `.override` (0 B), `DO NOT UPLOAD FILES HERE` (0 B), `.cpanel`, `.softaculous`. Semua **tidak disentuh** dan berada di luar target upload `htdocs/`, sehingga tidak akan tertimpa oleh upload paket.

**Aturan backup yang diterapkan di checklist:**
- Backup ketiga file `htdocs` sebelum overwrite: unduh arsip lokal dan/atau salin ke folder backup di luar `htdocs` (mis. `/backup-htdocs-pre-upload-2026-12-18/`).
- Backup tidak boleh berada di dalam `htdocs/` dan tidak boleh ditimpa/dihapus sampai deployment stabil.
- Jika saat eksekusi ditemukan file lain tak terduga di `htdocs`, **berhenti** dan catat; jangan hapus/timpa tanpa instruksi.
- `.htaccess-ori-off` di root akun dan semua file sistem hosting dibiarkan.

---

## 7. Urutan Upload & Rollback (Ringkasan; Detail di Checklist)

Checklist lengkap: **`DEPLOYMENT_UPLOAD_CHECKLIST.md`**.

### 7.1 Urutan upload
1. **Preflight & persetujuan eksplisit** pengguna; cek branch/HEAD/status dan konfirmasi paket 188 file / 6,409,882 B.
2. **Backup** `.htaccess`, `index.php`, `Test.html` (dan file lain bila ada) dari `htdocs` ke arsip lokal + lokasi backup di luar `htdocs`; verifikasi backup.
3. **Upload 188 file runtime** (FTP binary disarankan; struktur folder dipertahankan), pastikan semua **9 `.htaccess`** ikut; jangan upload excluded/optional (`config/database.local.php`, laporan, `tools/*` non-`.htaccess`, `docs/*.md`, data Hunspell, `.gitkeep`, `.git`).
4. **Buat manual** `htdocs/config/database.local.php` dari template dengan password asli di File Manager (tidak pernah lewat repo/chat/laporan); verifikasi URL → 403.
5. **Verifikasi pasca-upload**: jumlah 188 file + manual config; cek proteksi 403 seluruh folder internal; redirect HTTP→HTTPS 301 tanpa loop; security headers; aset publik 200; smoke test home/katalog/game/leaderboard/player flow; Bomb Party tetap disabled.
6. **Setup admin** setelah smoke test inti: buat manual `config/admin-setup.local.php` (hash token), setup admin pertama, lalu hapus file tersebut.
7. **Jangan jalankan import/migration DB** — production DB sudah PASS di Phase 8C-3.

### 7.2 Rollback
- Bila upload gagal: pulihkan file `htdocs` dari backup awal; hapus hanya file/direktori yang dipastikan berasal dari upload ini; jangan hapus file hosting tak dikenal dan jangan sentuh backup.
- Rollback database **tidak dilakukan otomatis** dan tidak diperlukan untuk upload aplikasi; DB berisi data production terverifikasi. Perubahan/restore DB memerlukan persetujuan dan prosedur terpisah.
- `Test.html` dan file lama lain dipulihkan sesuai kondisi backup.

---

## 8. Status Bomb Party

| Lapis | Nilai | Status |
|---|---|---|
| Kode aplikasi (`config/bomb_party.php`) | `'enabled' => false` (tidak diubah) | PASS |
| Database production (`games.bomb-party`) | `is_active = 0`, `is_featured = 0` (terverifikasi Phase 8C-3) | PASS (baseline) |
| Tindakan fase ini | Tidak ada aktivasi/perubahan | PASS |

Tidak ada perubahan pada konfigurasi Bomb Party maupun data DB.

---

## 9. Status Verifikasi

| # | Pemeriksaan | Status | Bukti |
|---:|---|---|---|
| 1 | Git preflight branch/HEAD/staged | **PASS** | §2 |
| 2 | Inventaris perubahan tracked/untracked | **PASS** | §2 |
| 3 | Update manifest sesuai repo terkini | **PASS** | §3 |
| 4 | Akurasi runtime set 188 file / 6,409,882 B | **PASS** | §3 |
| 5 | Akurasi excluded 38 file | **PASS** | §3 |
| 6 | Akurasi optional 29 file / 693,700 B | **PASS** | §3 |
| 7 | Audit loader `config/database.php` | **PASS** | §4.1 |
| 8 | `config/database.local.php` gitignored & excluded | **PASS** | §4.2 |
| 9 | Template produksi placeholder tanpa password asli | **PASS** | §4.3 |
| 10 | `.htaccess` identik commit `8e03493` | **PASS** | §5 |
| 11 | Inspeksi read-only isi `htdocs` saat ini | **PASS** | §6 |
| 12 | Aturan backup file hosting lama | **PASS** | §6, checklist |
| 13 | Urutan upload + rollback terdokumentasi | **PASS** | §7, checklist |
| 14 | Bomb Party tetap nonaktif | **PASS** | §8 |
| 15 | Tidak ada upload/database/commit/push | **PASS** | §2 |
| 16 | Eksekusi upload & backup di hosting | **NOT TESTED** | fase berikutnya setelah GO pengguna |
| 17 | Koneksi PHP production ke DB & smoke test runtime | **NOT TESTED** | setelah upload + `database.local.php` manual |
| 18 | Perilaku `.htaccess`/HTTPS di production setelah upload | **NOT TESTED** | checklist §5 |
| 19 | Jumlah file di server pasca-upload | **NOT TESTED** | checklist §5.1 |

---

## 10. Verdict

# ✅ GO — untuk upload aplikasi (setelah backup & persetujuan eksplisit)

Alasan GO:
- Manifest final akurat dan lengkap: 188 runtime file / 6,409,882 B, 38 excluded, 29 optional.
- Konfigurasi DB production siap dalam bentuk template placeholder; mekanisme loader terverifikasi; file lokal excluded & gitignored.
- `.htaccess` terbaru terverifikasi identik commit `8e03493`.
- Isi `htdocs` saat ini sudah diinventarisasi dan ada prosedur backup eksplisit sebelum overwrite.
- Rollback file dan urutan upload terdokumentasi; Bomb Party tetap nonaktif di kode & DB.

**Yang tidak boleh disimpulkan dari GO:**
- GO bukan izin untuk langsung upload tanpa persetujuan eksplisit pengguna.
- Koneksi aplikasi production, perilaku `.htaccess`/redirect setelah upload, dan smoke test runtime tetap **NOT TESTED** sampai fase eksekusi.
- Jangan pernah upload `config/database.local.php` lokal atau menulis password asli ke repo/laporan/chat.

**Prasyarat wajib sebelum upload dieksekusi:** (1) persetujuan pengguna; (2) backup ketiga file `htdocs` saat ini dan verifikasi; (3) password DB production tersedia aman untuk dimasukkan manual ke `config/database.local.php` di server.

---

## 11. File & Kondisi Git Akhir

| File | Status |
|---|---|
| `PHASE_8B_4_DEPLOYMENT_PREPARATION_REPORT.md` | Baru, untracked (deliverable) |
| `DEPLOYMENT_MANIFEST.md` | Diperbarui, untracked (deliverable) |
| `DEPLOYMENT_UPLOAD_CHECKLIST.md` | Baru, untracked (deliverable) |
| `config/database.production.example.php` | Baru, untracked (template placeholder; excluded dari upload) |
| File aplikasi/game/CSS/JS/PHP runtime | **Tidak ada perubahan** |
| `database/schema.sql` | Tetap `M` (+1 baris dari Phase 8C-2; tidak diubah fase ini) |
| `config/bomb_party.php` | Tidak berubah (`enabled => false`) |
| `.htaccess` | Tidak berubah; identik HEAD `8e03493` |
| Database production/lokal | Tidak disentuh |
| Staged / commit / push | Kosong / tidak ada / tidak ada |
| File untracked lama | Semua dipertahankan |

**Phase 8B-4 berhenti di sini.** Menunggu persetujuan eksplisit pengguna sebelum menjalankan upload sesuai `DEPLOYMENT_UPLOAD_CHECKLIST.md`.
