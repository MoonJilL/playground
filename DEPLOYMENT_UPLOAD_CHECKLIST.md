# DEPLOYMENT UPLOAD CHECKLIST — Playground → InfinityFree

**Phase:** R3.1 checklist baseline, executed for R3.5 production deployment (2026-12-20)
**Repository:** `C:\xampp\htdocs\playground`
**Branch / HEAD:** `main` / `e6c386b4873d5d2df1a7bfa5d8bc61a15df0890f` (`e6c386b`) + deployed R3.5 working-tree
changes (thumbnail, favicons, layout favicon links, `database/seed.sql`)
**Target:** `https://less.rf.gd/` — document root `htdocs/` pada akun `if0_43270392`
**Production DB:** `if0_43270392_playground` @ `sql307.infinityfree.com:3306` — upgraded and verified
in R3.5 (see §9)
**Bomb Party policy:** **PUBLIC**, bilingual Indonesian (`id`) / English (`en`), tanpa allowlist;
`config/bomb_party.php` `enabled => true`, `controlled_test.enabled => false`; row `bomb-party`
`is_active = 1`, `is_featured = 1`, `sort_order = 7`
**Status checklist:** **R3.5 production deployment executed 2026-12-20** — runtime set 200 file
ter-upload, upgrade DB diterapkan, homepage/katalog/detail/play dan aset favicon/thumbnail
terverifikasi, room uji sementara sudah dibersihkan. Lihat ringkasan aktual di §9; isi §1–§8
dipertahankan sebagai checklist prosedur R3.1. Fresh-install verification tetap terpisah.

---

## 0. Ringkasan paket yang akan diunggah

| Set | File | Byte | Aksi |
|---|---:|---:|---|
| Runtime set (upload) | **196** | **8,478,355** | **Upload wajib** — termasuk 9 file `.htaccess` |
| Optional / decision-needed | 30 | 739,157 | Skip (tidak dibutuhkan runtime) |
| Excluded | 69 | — | **Jangan upload** (dokumen/laporan, tools, config lokal/template) |

Referensi daftar lengkap per path: `DEPLOYMENT_MANIFEST.md`.
- **Runtime:** seluruh path pada `DEPLOYMENT_MANIFEST.md` §A (196 file).
- **Excluded:** §B (69 file, termasuk `config/database.local.php` lokal XAMPP,
  `config/database.production.example.php`, seluruh laporan root termasuk laporan R3.1, dan
  `tools/*` selain `tools/.htaccess`).
- **Optional:** §C (`docs/*.md` 7 file, `database/data/bomb-party/**` 8 file, seluruh `.gitkeep`
  15 file).
- File server yang **dibuat manual** (bukan upload): `config/database.local.php`; nanti
  `config/admin-setup.local.php` saat setup admin pertama. `config/bomb_party.local.php`
  tidak diperlukan untuk mode PUBLIC dan bukan bagian paket.

> **Database production:** statusnya **NOT TESTED / tidak diubah pada R3.1**. Sebelum upload
> dan/atau eksekusi SQL, tentukan kondisi database dengan `SHOW TABLES` dan ikuti
> `PRODUCTION_DATABASE_IMPORT_GUIDE.md`:
> - **Fresh install (database kosong)** → `schema.sql` → `seed.sql` (sekali) → 5 file SQL
>   seed Bomb Party (berurutan). Seed Indonesian dapat di-refresh; seed English sekali jalan.
>   Jika gagal di tengah saat DB masih kosong, reset dengan `schema.sql` lalu ulangi.
> - **Upgrade (database sudah berisi data)** → **jangan pernah impor ulang `schema.sql`**;
>   terapkan 9 migration berurutan (`language` sebelum dua migration PK komposit) → impor
>   5 file SQL seed Bomb Party (seed Indonesian upsert; seed English sekali jalan saat data
>   `en` belum ada) → update row `bomb-party` terarah. Jangan impor ulang `seed.sql`. Bila
>   import gagal di tengah pada DB berisi data, berhenti, pulihkan backup, dan review; jangan
>   mengulang import secara buta.
>
> Paket runtime mencakup **9 migration** (`database/migrations/`) dan **6 file paket seed**
> (5 SQL Bomb Party + `manifest.json`) berisi data bilingual: Indonesian 134,025 kata /
> 18,252 prompt / 2,239 aktif; English 67,951 kata / 200 prompt / 200 aktif; total 201,976 /
> 18,452 / 2,439. File SQL di `database/` tetap termasuk runtime dan diproteksi `.htaccess`;
> jangan menghapusnya dari server tanpa instruksi. **Jangan menjalankan SQL hanya karena
> file diunggah** — eksekusi SQL adalah langkah terpisah dengan persetujuan eksplisit.

---

## 1. Kondisi `htdocs` hosting (snapshot terakhir 2026-12-18; verifikasi ulang saat eksekusi)

Data berikut berasal dari inspeksi read-only 2026-12-18 dan **belum diperiksa ulang pada R3.1**:

| Path di `htdocs/` | Ukuran tampilan | Modified | Catatan |
|---|---|---|---|
| `.htaccess` | 2.35 KB | Dec 17 18:28 | Sudah ada; akan tertimpa oleh `.htaccess` runtime (2,404 B) **setelah backup** |
| `index.php` | 3.72 KB | Dec 17 16:58 | Sudah ada; akan tertimpa oleh `index.php` runtime (3,807 B) **setelah backup** |
| `Test.html` | 75 B | Dec 17 18:33 | **Tidak termasuk runtime set.** Jangan hapus/timpa tanpa instruksi eksplisit |

Di root akun (di luar `htdocs`, bukan document root) juga terlihat `.htaccess-ori-off`
(534 B) serta file sistem `.cpanel`, `.softaculous`, `.override`,
`DO NOT UPLOAD FILES HERE`. **Jangan sentuh/hapus.**

### Aturan backup & file yang sudah ada
- [ ] Verifikasi ulang isi `htdocs/` sebelum upload; jika ada file tak terduga, **berhenti dan
      catat** — jangan hapus atau timpa tanpa instruksi.
- [ ] Backup file `htdocs` yang sudah ada **sebelum** upload/overwrite: unduh salinan lokal
      (mis. `htdocs-existing-backup-YYYY-MM-DD.zip`) dan/atau salinan di lokasi backup di
      luar `htdocs/` (mis. `/backup-htdocs-pre-upload-YYYY-MM-DD/`). Pastikan backup tidak
      berada di dalam `htdocs`.
- [ ] Verifikasi file backup dapat dibaca/diunduh; jangan menimpa atau menghapus backup
      sampai deployment dinyatakan stabil.
- [ ] Minta keputusan eksplisit untuk `Test.html`: biarkan, pindahkan ke backup, atau hapus.
      Jangan hapus otomatis.

---

## 2. Preflight sebelum upload

- [ ] Pengguna memberikan persetujuan eksplisit untuk upload (dan persetujuan terpisah
      untuk eksekusi SQL/migration bila diperlukan).
- [ ] Konfirmasi branch `main`, HEAD `2651e2a`, dan paket berasal dari working tree R3.1
      yang disetujui; `DEPLOYMENT_MANIFEST.md` menunjukkan **196 file runtime / 8,478,355 B**.
- [ ] Pastikan tidak ada perubahan tak terduga pada `DEPLOYMENT_MANIFEST.md` dan
      `git status`; **jangan commit/push** kecuali diminta terpisah.
- [ ] Pastikan root `.htaccess` runtime adalah versi 2,404 B dengan SHA-256
      `4127085f0cb34c8d6a771845966c16df8d4bf3c8d6afafa6d1e9e9c9b84d29df`.
- [ ] Pastikan konfigurasi publik Bomb Party sesuai kebijakan: `config/bomb_party.php`
      `'enabled' => true`, `'controlled_test' => ['enabled' => false, ...]`, tanpa allowlist;
      `database/seed.sql` row `bomb-party` `is_active = 1`, `is_featured = 1`,
      `sort_order = 7`.
- [ ] Pastikan database production ditangani sesuai jalur yang benar: **fresh install**
      (kosong) atau **upgrade** (berisi data; jangan impor ulang `schema.sql`). Jika upgrade
      belum disetujui/diterapkan, jangan mengaktifkan kode yang membutuhkan skema/seed baru
      pada DB production.
- [ ] Siapkan password database production dari control panel **hanya di sesi lokal/File
      Manager**; jangan pernah menaruhnya di repository, chat, laporan, atau checklist.

---

## 3. Upload file runtime (196 file)

Metode yang disarankan: **FTP client** mode binary (mis. FileZilla) dengan struktur folder
dipertahankan. File Manager satu-per-satu tidak praktis untuk 196 file kecil.

- [ ] Upload hanya isi **runtime set** (`DEPLOYMENT_MANIFEST.md` §A) ke `htdocs/`:
  - root: `.htaccess`, `index.php` (2 file)
  - `app/` (41 file — `.htaccess`, 17 Controllers, 9 Helpers, 14 Models)
  - `config/` (7 file — `.htaccess`, `admin-setup.example.php`, `app.php`, `bomb_party.php`,
    `database.example.php`, `database.php`, `games.php`; **tanpa** `database.local.php` atau
    `database.production.example.php`)
  - `database/` (18 file — `.htaccess`, `schema.sql`, `seed.sql`, 9 migration, 6 file paket
    seed Bomb Party termasuk `manifest.json`)
  - `docs/` (hanya `.htaccess`)
  - `games/` (8 file — `.htaccess` + 7 `index.php`)
  - `public/` (79 file aset — 14 css, 8 fonts, 35 games, 6 images, 12 js, 4 vendor)
  - `routes/` (2 file)
  - `tools/` (hanya `.htaccess`)
  - `views/` (37 file — `.htaccess` + 36 view PHP)
- [ ] Pastikan **semua 9 `.htaccess`** ikut ter-upload (file dot sering tersembunyi di File
      Manager/FTP):
  - root `.htaccess` (2,404 B), `app/.htaccess`, `config/.htaccess`, `database/.htaccess`,
    `docs/.htaccess`, `games/.htaccess` (528 B), `routes/.htaccess`, `tools/.htaccess`,
    `views/.htaccess`.
- [ ] **Jangan upload**:
  - `.git/`, `.gitignore`, `.vscode/`, `AGENTS.md`
  - `config/database.local.php` milik lokal XAMPP (host `127.0.0.1` / `playground_db`) — jangan
    pernah menimpa server dengan file ini
  - `config/database.production.example.php` (template referensi saja)
  - seluruh laporan `*.md`/`*.txt` di root, `DEPLOYMENT_MANIFEST.md`,
    `DEPLOYMENT_UPLOAD_CHECKLIST.md`, `PRODUCTION_DATABASE_IMPORT_GUIDE.md`,
    `PHASE_*_REPORT.md`, `R3_1_SCHEMA_SEED_DOCUMENTATION_SYNC_REPORT.md`
  - file di `tools/` selain `tools/.htaccess`
  - optional set: `docs/*.md`, `database/data/**`, semua `.gitkeep`
- [ ] Jangan menghapus file hosting yang sudah ada tanpa backup dan instruksi (khususnya
      `Test.html`).

---

## 4. Buat konfigurasi database production secara manual di server

- [ ] Lewat InfinityFree File Manager, buat `htdocs/config/database.local.php` **manual**
      (jangan upload dari repo) dengan isi berdasarkan
      `config/database.production.example.php`:
  - `host` = `sql307.infinityfree.com`
  - `port` = `3306`
  - `database` = `if0_43270392_playground`
  - `username` = `if0_43270392`
  - `password` = password asli dari control panel (ganti placeholder)
  - `charset` = `utf8mb4`
  - `collation` = `utf8mb4_unicode_ci`
- [ ] Jangan menampilkan/menyimpan password di laporan, chat, repository, atau output
      terminal.
- [ ] Pastikan `config/.htaccess` dan root `.htaccess` memblokir akses publik ke config.
- [ ] Verifikasi `https://less.rf.gd/config/database.local.php` → **403** (bukan 200 / bukan
      source code).
- [ ] Verifikasi homepage `https://less.rf.gd/` dapat terhubung ke database (200, bukan error
      koneksi). Jika gagal, jangan tampilkan detail kredensial; periksa pesan log server yang
      aman.

---

## 5. Database production (langkah terpisah; ikuti guide)

**Jangan menjalankan SQL apa pun tanpa persetujuan eksplisit. Jangan impor ulang
`database/schema.sql` ke database yang sudah berisi data.** Detail lengkap dan query ada di
`PRODUCTION_DATABASE_IMPORT_GUIDE.md`.

### 5.1 Tentukan jalur
- [ ] Jalankan `SHOW TABLES;` pada database `if0_43270392_playground` yang benar.
- [ ] Jika **0 tabel (kosong)** → siapkan fresh install sesuai guide §4: `schema.sql` →
      `seed.sql` (sekali) → 5 file SQL seed Bomb Party berurutan.
- [ ] Jika **sudah ada tabel/data** → siapkan backup lalu upgrade sesuai guide §5:
      backup → 9 migration berurutan (`language` sebelum `dictionary-pk` dan `prompts-pk`) →
      5 file SQL seed Bomb Party (seed Indonesian upsert; seed English sekali jalan saat data
      `en` belum ada) → update row `bomb-party` terarah. **Jangan impor ulang `seed.sql`
      atau `schema.sql`.** Bila import gagal di tengah, berhenti, pulihkan backup, dan review;
      jangan mengulang import English secara buta.
- [ ] Jangan mengubah database production hanya karena file runtime sudah diupload.

### 5.2 Verifikasi database setelah langkah yang disetujui
- [ ] 18 tabel, semuanya InnoDB / `utf8mb4_unicode_ci`.
- [ ] 6 kategori; 7 game; `admins = 0`.
- [ ] Row `bomb-party`: `is_active = 1`, `is_featured = 1`, `sort_order = 7`, deskripsi/
      instruksi PUBLIC bilingual.
- [ ] Kamus total **201,976** (`id` 134,025; `en` 67,951).
- [ ] Prompt total **18,452** (`id` 18,252 dengan 2,239 aktif; `en` 200 dengan 200 aktif);
      total aktif **2,439**.
- [ ] PK komposit `bp_dictionary (word, language)` dan `bp_prompts (prompt, language)`;
      kolom `language` di `bp_rooms`/`bp_dictionary`/`bp_prompts`; `bp_room_players.ready`;
      `bp_rooms.rematch_expires_at`; `bp_match_players.lives_remaining` default 3; index
      `idx_bp_dictionary_language_word` dan `idx_bp_prompts_language_active_count`.
- [ ] File seed/schema cocok dengan ukuran dan SHA-256 di manifest/guide (schema 18,506 B,
      seed 4,542 B, 5 seed SQL total 4,997,837 B, manifest 5,384 B).
- [ ] **Fresh-install PASS tidak boleh diklaim dari R3.1**; catat hasil aktual pada R3.2.

---

## 6. Verifikasi pasca-upload

### 6.1 Kelengkapan file
- [ ] Jumlah file runtime di server sesuai: **196 file** (termasuk 9 `.htaccess`), plus
      `config/database.local.php` manual.
- [ ] Tidak ada file excluded (laporan termasuk laporan R3.1, `AGENTS.md`, `tools/*.php`,
      `database/data/**`, `.git`, `config/database.production.example.php`) yang ikut
      ter-upload.
- [ ] `docs/` hanya berisi `.htaccess` (optional docs tidak di-upload). `tools/` hanya berisi
      `.htaccess`.
- [ ] `Test.html` dan file hosting lain ditangani sesuai keputusan pengguna (tidak dihapus
      tanpa instruksi).

### 6.2 Proteksi dan redirect
- [ ] `http://less.rf.gd/` → **301** ke `https://less.rf.gd/`; tidak ada redirect loop (uji
      incognito).
- [ ] `/config/database.local.php`, `/config/`, `/app/`, `/database/`, `/docs/`, `/routes/`,
      `/tools/`, `/views/`, `/.env` → **403**.
- [ ] `/games/bomb-party/index.php` (akses file fisik game) → **403**.
- [ ] `/public/assets/css/tokens.css`, `/public/assets/games/snake-reloaded/game.js`, dan
      aset Bomb Party (mis. `/public/assets/games/bomb-party/bomb-party-sound.js`) → **200**.
- [ ] Route `/games/snake-reloaded/play` melalui front controller → **200** (bukan akses file
      mentah).
- [ ] Security header Phase 8A masih ada dan `X-Powered-By` tidak muncul.

### 6.3 Smoke test aplikasi (ringkas)
- [ ] `/`, `/games`, `/games/snake-reloaded`, `/leaderboard`, `/categories`, `/profile` →
      **200**; route tidak ada → **404** kustom.
- [ ] Identitas pemain: isi nickname → cookie `pg_guest_token` `HttpOnly` + `SameSite=Lax`
      (+ `Secure` di HTTPS); token mentah tidak ada di `localStorage`.
- [ ] Alur skor game single-player: `play_nonce` dibuat, submit skor sukses, muncul di
      leaderboard (gunakan pengujian terkontrol; jangan mengubah data seed secara manual).
- [ ] **Bomb Party PUBLIC bilingual** (hanya setelah skema/seed/config sesuai):
  - `config/bomb_party.php` `enabled => true`, `controlled_test.enabled => false`; tanpa
    allowlist; row game aktif/featured sehingga Bomb Party tampil di katalog/detail.
  - Tamu dengan identitas guest valid dapat membuat room 6 digit dan memilih bahasa
    Indonesian (`id`) atau English (`en`), melihat daftar room waiting publik, dan bergabung.
  - Kata divalidasi terhadap kamus bahasa room; prompt berasal dari prompt aktif bahasa room.
  - Request tanpa identitas guest/CSRF yang valid ditolak; rate limit tetap aktif.
  - Rematch/lives (default 3) berjalan; polling berhenti saat tab hidden/match selesai.
- [ ] Database production diverifikasi sesuai §5.2; **jangan** menjalankan query tulis di luar
      aplikasi atau mengubah data tanpa persetujuan.
- [ ] Catat hasil smoke test; **jangan** menyatakan fresh-install PASS sampai R3.2 benar-benar
      menguji import dari database kosong.

### 6.4 Setup admin (setelah smoke test inti)
- [ ] Buat `config/admin-setup.local.php` manual dengan hash token setup
      (`password_hash`/`hash` sesuai mekanisme aplikasi); jangan disimpan di repo.
- [ ] Buat admin pertama via `/admin/setup`, lalu **hapus** `config/admin-setup.local.php`.
- [ ] Verifikasi `/admin` tanpa login → redirect login; login admin berhasil; logout
      mengakhiri sesi.

---

## 7. Rollback

Jika upload/konfigurasi gagal atau muncul error kritis:

- [ ] Hentikan pengujian; **jangan mengubah database production tanpa instruksi eksplisit**.
- [ ] Pulihkan file `htdocs` dari backup awal (`.htaccess`, `index.php`, `Test.html` dan file
      lain yang tercatat). Jika backup berupa arsip, ekstrak ke lokasi sementara lalu salin
      kembali.
- [ ] Hapus hanya file/direktori yang **dipastikan** berasal dari upload Playground ini
      setelah verifikasi daftar; **jangan** menghapus file hosting yang tidak dikenal.
- [ ] Kembalikan `htdocs/config/database.local.php` ke kondisi yang sesuai (hapus bila
      sebelumnya tidak ada; jangan menyimpan salinan password di laporan).
- [ ] Jika migration/schema sempat dijalankan, hentikan dan ikuti prosedur rollback database
      terpisah yang disetujui; pemulihan dari backup hanya boleh dilakukan dengan persetujuan
      eksplisit. Jangan menjalankan `schema.sql` sebagai rollback DB berisi data.
- [ ] Verifikasi homepage/rute kembali ke kondisi sebelumnya; catat hasil rollback.

---

## 8. Sign-off

| Item | Status |
|---|---|
| Backup `htdocs` dan backup database dibuat serta diverifikasi | [ ] |
| 196 file runtime ter-upload (termasuk 9 `.htaccess`) | [ ] |
| Excluded (69) / optional (30) tidak ter-upload | [ ] |
| `config/database.local.php` dibuat manual, tidak di-commit, tidak terekspos | [ ] |
| Jalur DB ditentukan (fresh install vs upgrade); `schema.sql` tidak diimpor ke DB berisi data | [ ] |
| 9 migration dan/atau seed bilingual sesuai jalur; verifikasi DB §5.2 PASS | [ ] |
| Proteksi `.htaccess` & HTTPS redirect terverifikasi | [ ] |
| Smoke test inti dan Bomb Party PUBLIC bilingual PASS | [ ] |
| Rollback plan tersedia | [ ] |
| Fresh-install test aktual dicatat pada R3.2 | [ ] |

**Jangan mulai upload sebelum semua item preflight §2 tercentang dan pengguna memberi izin
eksplisit. R3.1 berhenti setelah sinkronisasi dan validasi statis; tidak ada upload, import,
migration, commit, atau push yang dilakukan.**

---

## 9. R3.5 production deployment record (2026-12-20)

Ringkasan aktual setelah eksekusi produksi (menggantikan status R3.1 di atas untuk deployment ini):

| Item | Hasil |
|---|---|
| Backup file `htdocs` | `playground-backups/htdocs-backup-20261220.zip` (1,547,568 B, 257 entri, SHA-256 `9363199E...3DDA48A2`) dibuat sebelum mutasi |
| Backup database | `playground-backups/if0_43270392_playground-backup-20261220.sql.zip` (591,169 B; SQL 3,885,974 B, SHA-256 `D9EC3894...B7E45D3`) |
| Runtime upload | 200 file, 8,503,968 B (termasuk 9 `.htaccess`, thumbnail, favicon, `BombPartyLanguage.php`); zip 1,971,398 B SHA-256 `431f64b2848baa96820712c5b26cd8c535a5969bcbd5a0fdc80b13041f3cf695`, diekstrak via File Manager Upload & Unzip ke `/htdocs` |
| File baru | `public/assets/images/games/bomb-party.webp`, `public/favicon.ico`, `public/favicon.svg`, `app/Helpers/BombPartyLanguage.php` |
| File diubah | Layout favicon links (`main.php`, `admin.php`, `admin-auth.php`), `database/seed.sql` (thumbnail row), runtime R3 Bom Party terbaru |
| Database upgrade | 3 migration R3.5 (`language`, `dictionary-pk`, `prompts-pk`) diterapkan; seed prompt Indonesian di-refresh; seed English dictionary + prompts diimpor; row `games` slug `bomb-party` diupdate |
| Data terverifikasi | `bp_dictionary`: `id` 134,025 / `en` 67,951; `bp_prompts`: `id` 18,252 (2,239 aktif) / `en` 200 (200 aktif); PK komposit + kolom `language` + index sesuai; row game `id=7` thumbnail `public/assets/images/games/bomb-party.webp`, aktif, featured, sort 7, kategori Party (6) |
| Data existing dipertahankan | 14 pemain, 1 admin, 17 skor, 5 room existing (1 waiting legacy, 3 abandoned, 1 finished); room uji sementara `id=15` (`365842`) sudah dihapus kembali |
| Verifikasi web | `/`, `/games`, `/games/bomb-party`, `/games/bomb-party/play` HTTP 200, favicon links + `favicon.ico`/`favicon.svg` 200, thumbnail tampil di hero/featured/detail/katalog, console error kosong; play page menampilkan UI publik bilingual `id/en`, available rooms, create/join |
| Smoke test API | Sebagai guest player existing (`id=3`): create room `language=en` -> list -> state -> leave; room uji kemudian dibersihkan. Gameplay manual dua pemain diserahkan ke pengguna |
| Hosting note | File WebP di server tampak direkompresi ulang oleh hosting (ukuran file sedikit berbeda) tetapi visual thumbnail identik dengan sumber lokal (mean pixel diff 0.393/255); file teks/favicon cocok hash |
| Sisa | Pengujian gameplay manual oleh pengguna; fresh-install test terpisah |

**Status:** Selesai untuk lingkup deployment R3.5. Tidak ada perubahan database lain di luar
upgrade/seed/row game yang disetujui dan pembersihan room uji.

---

## 10. Bomb Party audio + streak fuse deployment (2026-12-20)

| Item | Hasil |
|---|---|
| Perubahan | Fuse berikutnya memendek `streak * 1500 ms` (batas bawah 6000 ms) berdasarkan jawaban benar berturut-turut (`streak_step_ms`, `streak_min_fuse_ms`); client memutar tik peringatan tiap detik pada 5 detik terakhir (lebih tajam 2 detik terakhir) dan efek ledakan saat waktu habis, tetap menghormati `prefers-reduced-motion`; chip streak tampil di arena. |
| File production | `app/Helpers/BombPartyConfig.php`, `app/Models/BombPartyMatchModel.php`, `config/bomb_party.php`, `public/assets/games/bomb-party/{bomb-party-sound.js,bomb-party-view.js,game.css,game.js,bomb-party-client.js}`, `views/games/bomb-party.php` |
| Upload | `bp-audio-streak.zip` (58,461 B, SHA-256 `022935ABC59E26A8CD7DC8F9B4AB011B3D4BB6A2B174754077789569EB19F17C`), 9 entri dengan path folder, diekstrak via File Manager Upload & Unzip ke `/htdocs` |
| Verifikasi | Play page production memuat `data-bp-streak`, teks aturan streak, `game.css` chip streak, `bomb-party-view.js` `current_streak`/`fuseTick`, `bomb-party-sound.js` `playExplosion`/`fuseTick`; reload tanpa error console/PHP; tidak ada room atau data pemain yang disentuh. |
| Catatan | Upload pertama sempat mengekstrak 9 file ke root `/htdocs` karena zip kehilangan struktur folder; 9 file root tersebut langsung dihapus lewat File Manager sebelum upload zip berstruktur yang benar. Tidak ada file root lain yang berubah. |

---

## 11. Bomb Party mobile cache-busting + room-list refresh hardening (2026-12-20)

| Item | Hasil |
|---|---|
| Masalah | InfinityFree mengirim `Cache-Control: public, max-age=2592000` untuk file statis; browser mobile tetap memakai `game.js` lama sehingga daftar Available Rooms tidak ikut refresh/berubah. Daftar juga memakai rate-limit bucket IP saja dan panel disembunyikan pada error sesaat. |
| Perubahan | `asset()` menambahkan `?v=<filemtime>`; `game.js` memuat module saudara dengan `?v=<max mtime module Bomb Party>` dari `data-module-version`; room list refresh juga dipicu oleh `pageshow` (bfcache) dan event `online`, mempertahankan daftar terakhir saat error sementara, dan mengambil ulang setelah identitas guest dibuat; rate limit daftar menjadi 60/menit per pemain + hash IP. |
| File production | `app/Helpers/functions.php`, `app/Controllers/BombPartyController.php`, `app/Controllers/Api/BombPartyApiController.php`, `config/bomb_party.php`, `public/assets/games/bomb-party/{game.js,bomb-party-view.js}`, `views/games/bomb-party.php` |
| Upload | `bp-mobile-list-cache.zip` (41,304 B, SHA-256 `38DABF64A05899C3D73FD2C3AEC673F2DBCA6DBEF57B8D9378524C721CADB805`), 7 entri dengan path folder, diekstrak via File Manager Upload & Unzip ke `/htdocs` (`Extraction complete! 7 files extracted.`). |
| Verifikasi | Play page production memuat `game.js?v=1797758003` dan seluruh module (`bomb-party-client.js`, `bomb-party-view.js`, `bomb-party-tabs.js`, `bomb-party-sound.js`) dengan `?v=1797758003` HTTP 200; klik Refresh mengirim request daftar (HTTP 200), tombol disable lalu re-enable, panel tetap tampil, tanpa error console/PHP; data/room pengguna tidak disentuh. |
