# PLAYGROUND
## Development Roadmap and Setup Guide

**Version:** 1.0
**Development approach:** Incremental, frontend-first

**Roadmap status (2026-12-20, HEAD `2651e2a`):**
- Phase 4.1–4.7 selesai.
- Phase 4.8 Rating & Review terverifikasi dan tidak diubah.
- Phase 5.1 Score Submission Idempotency terverifikasi (G1/G2).
- Phase 4.9 Bomb Party Multiplayer: 4.9a (fondasi DB, kamus, prompt, helper, config), 4.9b (room, lobby, API, UI lobby), 4.9c (match engine, arena), dan 4.9d (hardening, rematch, kick) telah diimplementasikan di lokal. Bomb Party kini **PUBLIC**: `bomb_party.enabled = true`, `controlled_test.enabled = false`, tanpa allowlist; semua tamu dengan identitas guest valid dapat membuat/bergabung ke room.
- Phase 4.10 Final Integration & QA: selesai (approved).
- Phase 9E-1 controlled production test: blok `controlled_test` tetap tersedia untuk QA terbatas namun nonaktif (`enabled = false`); mode publik tidak memakai allowlist.
- Phase 9E-2 Bomb Party gameplay & UX remediation (2026-12-19): timer/input turn pertama (countdown 5 detik, turn 2+ langsung menjawab), sistem 3 nyawa, pemain pertama acak oleh server, balancing prompt (≥30 kata valid & ≥8 kata umum), dan redesign visual Pixel-Arcade Party telah diterapkan di lokal; perubahan belum di-deploy ke production.
- R1 (public UX, daftar room waiting, fondasi bilingual) dan R2 (lima perbaikan UX Playground) selesai di lokal; HEAD `2651e2a`.
- R3.1 (2026-12-20): sinkronisasi schema, seed, manifest, panduan deployment, dan dokumen untuk Bomb Party publik bilingual serta inventaris 9 migration / 6 seed file. R3.2 verifikasi fresh-install belum dijalankan.
- Urutan kronologis: 4.8 → 5.1 → 4.9 → 4.10 → 9E-1 → 9E-2 → R1 → R2 → R3.1. Penomoran lama dipertahankan agar histori dan hasil verifikasi tetap valid.
- **Stickman Duel: CANCELLED.** Tidak ada versi real-time, turn-based, server multiplayer, implementasi, atau migrasi untuk game tersebut.

## 1. Development Environment

Required:
- XAMPP.
- PHP yang kompatibel dengan hosting target.
- MySQL atau MariaDB.
- phpMyAdmin.
- Visual Studio Code atau Antigravity.
- Git.
- GitHub.
- OpenCode.
- GSAP (versi dipatok, disimpan di `public/assets/vendor/`).
- Phaser.js (versi dipatok, disimpan di `public/assets/vendor/`).

Optional:
- Browser developer tools.

## 2. Local Project Setup

Buat project di:

`C:\xampp\htdocs\playground`

Jalankan Apache dan MySQL melalui XAMPP.

Akses:

`http://localhost/playground`

Buat database:

`playground_db`

Gunakan charset/collation berbasis `utf8mb4`.

## 3. Project Folder Structure

```text
playground/
├── index.php
├── .htaccess
├── AGENTS.md
├── docs/
│   ├── PRD.md
│   ├── DESIGN.md
│   ├── DEVELOPMENT.md
│   ├── DATABASE.md
│   ├── GAME_DEVELOPMENT.md
│   └── BOMB_PARTY_ARCHITECTURE.md
├── config/
│   ├── app.php
│   └── database.php
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Middleware/
│   └── Helpers/
├── routes/
│   └── web.php
├── views/
│   ├── layouts/
│   ├── components/
│   ├── home/
│   ├── games/
│   ├── player/
│   ├── leaderboard/
│   └── admin/
├── games/
│   ├── dungeon-escape/
│   ├── pixel-jumper/
│   ├── snake-reloaded/
│   ├── gem-match/
│   ├── space-defender/
│   └── brain-battle/
├── public/
│   └── assets/
│       ├── css/
│       ├── js/
│       ├── vendor/
│       ├── images/
│       ├── fonts/
│       ├── audio/
│       └── games/
└── database/
    ├── schema.sql
    ├── seed.sql
    ├── migrations/
    ├── seeds/
    └── data/
```

Struktur dapat disesuaikan untuk deployment InfinityFree. Direktori `htdocs` adalah document root publik, sehingga konfigurasi sensitif dan source internal harus dilindungi dari akses langsung. Jangan menganggap folder bernama `public` otomatis menjadi document root.

Aset statis publik (CSS, JS, library pihak ketiga dengan versi dipatok di `public/assets/vendor/`, gambar/thumbnail, font `Inter`, audio) ditempatkan di bawah `public/assets/`. Akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah di `games/` harus diblokir (melalui `.htaccess` / aturan server). Modul game (`games/<slug>/index.php`) dimuat dan dirender melalui controller PHP di dalam shared layout website, bukan untuk diakses langsung oleh browser.

## 4. Development Phases

### Phase 1: Project Foundation
- Buat GitHub repository.
- Buat project di XAMPP.
- Buat struktur folder.
- Konfigurasi koneksi database.
- Implementasikan PHP front controller.
- Implementasikan routing.
- Buat shared layout.
- Atur error handling.

**Expected result:** homepage dapat diakses, PHP terhubung ke MySQL, routes dapat merender views.

### Phase 2: Design System
- Definisikan CSS variables.
- Tambahkan typography (font utama `Inter` secara lokal).
- Buat button, card, badge, input, dan navigation.
- Siapkan GSAP versi dipatok di `public/assets/vendor/` untuk animasi UI global.
- Buat reusable animation utilities.

**Expected result:** komponen konsisten dan sistem animasi dasar tersedia.

### Phase 3: Frontend Development
Urutan:
1. Navbar.
2. Homepage hero.
3. Featured game showcase.
4. Popular games.
5. Categories.
6. Leaderboard preview.
7. Game catalog.
8. Game detail.
9. Player nickname modal.
10. Leaderboard page.
11. Player profile.
12. Responsive layouts.

**Expected result:** website dapat dinavigasi dan memiliki tampilan polished sebelum integrasi backend penuh.

### Phase 4: Game Development

Enam game single-player dan status roadmap:

| Phase | Scope | Status |
|---|---|---|
| 4.1 | Snake Reloaded — Vanilla JS + Canvas | Selesai |
| 4.2 | Dungeon Escape — Phaser.js | Selesai |
| 4.3 | Pixel Jumper — Phaser.js | Selesai |
| 4.4 | Gem Match — Vanilla JS + DOM/CSS | Selesai |
| 4.5 | Space Defender — Phaser.js | Selesai |
| 4.6 | Brain Battle — Vanilla JS + DOM | Selesai |
| 4.7 | Cross-game Fullscreen | Selesai |
| 4.8 | Rating & Review | Selesai dan terverifikasi |
| 4.9 | Bomb Party Multiplayer | 4.9a–4.9d dan remediasi Phase 9E-2 diterapkan di lokal; R1/R2 selesai; PUBLIC (`enabled = true`, bilingual) |
| 4.10 | Final Integration & QA | Selesai (approved) |

Setiap game single-player dirender melalui controller PHP di dalam shared layout serta memiliki entry point, game logic, styles, assets, controls, score system, dan game-over state.

**Bomb Party (Phase 4.9, diremediasi Phase 9E-2, dilanjutkan R1/R2)** adalah game multiplayer turn-based publik, bukan game single-player ketujuh. Aturannya:
- Room dengan kode numerik 6 digit; pemain dapat membuat room atau bergabung lewat kode maupun daftar room waiting publik. Tidak ada allowlist publik.
- 2–8 pemain; pemain dengan nyawa 0 tereliminasi dan tetap di room sebagai penonton.
- Setiap room memilih bahasa Indonesian (`id`) atau English (`en`); kamus, prompt, dan validasi kata mengikuti bahasa room.
- Setiap pemain mulai dengan 3 nyawa; timeout mengurangi 1 nyawa dan eliminasi baru terjadi saat nyawa mencapai 0. Rematch mereset nyawa ke 3.
- Pemain pertama dipilih acak oleh server tiap match/rematch, tersimpan di turn 1 (`first_player_id`), dan stabil saat refresh/reconnect.
- Turn pertama diawali countdown/Get Ready 5 detik; input terkunci sampai `ready_at`. Turn 2+ langsung fase menjawab (`handoff_ms = 0`, `ready_at = created_at`).
- Kombinasi huruf, validasi kata sesuai bahasa room, dan jadwal bom server-authoritative yang ditetapkan saat turn dibuat (bukan saat pemain poll). Prompt aktif memenuhi `word_count >= 30` dan minimal 8 kata umum.
- Menutup tab atau berhenti polling tidak menghentikan bom; pemain kehilangan 1 nyawa pada deadline dan tereliminasi saat nyawanya habis.
- Memakai request/response polling ke MySQL, bukan WebSocket/Node.js/cron.
- Memakai dedicated view dan API, bukan Play Shell/Game Bridge single-player.
- Arsitektur lengkap: `docs/BOMB_PARTY_ARCHITECTURE.md`.

**Stickman Duel: CANCELLED.** Tidak ada versi real-time, versi turn-based, server multiplayer khusus, implementasi game, atau migrasi untuk game tersebut. Jangan menambahkan game ini ke katalog, route, schema, asset, atau dokumen roadmap.

### Phase 5: Backend Integration

Phase 5.1 (Score Submission Idempotency) selesai dan terverifikasi (G1/G2). Penomoran 5.1 dipertahankan agar histori tetap valid; pekerjaan backend lanjutan setelah 4.10 — Phase 5.2 (Player System) dan Phase 5.4 (Admin Dashboard) — telah selesai dan terverifikasi tanpa perubahan kode. Item berikut adalah lingkup backend yang dipertahankan:

- Player identity endpoint dengan cookie token guest `HttpOnly` (`Secure` saat HTTPS aktif, `SameSite=Lax`) dan update nickname pada record `players` yang sama.
- Nickname flow (`localStorage` hanya menyimpan `player_id` dan `nickname` untuk tampilan).
- Endpoint metadata game dan inisialisasi play session (`play_nonce` sekali pakai + waktu mulai di PHP session).
- Score submission endpoint dengan validasi `player`, `game`, `skor`, `durasi`, `play_nonce`, serta rate limiting.
- Leaderboard queries.
- Statistik dan riwayat pemain.
- Mekanisme setup token sekali pakai untuk admin pertama serta admin authentication (`password_hash()` dan `password_verify()`).
- Admin CRUD.

### Phase 6: Testing and Optimization
- Uji semua routes.
- Uji nickname flow.
- Uji score submission dan idempotency Phase 5.1.
- Uji review/rating Phase 4.8.
- Uji leaderboard.
- Uji kontrol game.
- Uji tampilan mobile.
- Uji Bomb Party: create/join room, 2–8 pemain, validasi kata, timeout mengurangi nyawa, eliminasi saat nyawa 0, spectator, winner, dan polling.
- Uji timer Bomb Party: turn 1 countdown 5 detik dan menolak submit sebelum `ready_at`; turn 2+ tanpa countdown; jadwal turn tidak berubah oleh poll/submit invalid; pemain yang berhenti poll kehilangan 1 nyawa pada `bomb_deadline_at`.
- Uji nyawa & pemain pertama Bomb Party: 3 nyawa awal, timeout mengurangi 1 tanpa eliminasi ganda, statistik/eliminasi hanya saat benar-benar tereliminasi, reset nyawa dan pengundian ulang pemain pertama saat rematch.
- Uji kamus Bomb Party bilingual: acceptance list kata turunan Indonesian, lisensi Hunspell `NOTICE.md` + ESDB `COPYING`, ukuran chunk seed, jumlah prompt valid per bahasa (`word_count >= 30` dan minimal 8 kata umum), dan validasi kata sesuai `language` room.
- Uji concurrency Bomb Party: dua submit bersamaan hanya menghasilkan satu kata; timeout tidak terjadi dua kali.
- Uji rate limit, CSRF, guest identity, dan akses room.
- Uji budget hosting Bomb Party: hits per match, entry process, MySQL overload, dan perilaku saat tab hidden.
- Optimalkan gambar, audio, dan animasi.
- Periksa browser console dan PHP error log.
- Periksa perlindungan SQL injection, XSS, CSRF, otorisasi, serta blokir akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah.

### Phase 7: Performance, UX & Animation (Completed)
- Audit dan optimasi performa berbasis bukti pada query backend, lifecycle game, dan render hot path tanpa mengubah skema database, skor, atau gameplay.
- Animation enhancement yang terarah (alert entrance dan admin detail reveal) dengan tetap menghormati `prefers-reduced-motion`.
- Penyelesaian backlog UX: verifikasi dan optimasi virtual joystick sentuh Dungeon Escape, perbaikan form mobile `/admin/reviews`, serta rate limiting endpoint identitas pemain.
- Audit dan optimasi terarah enam game single-player; temuan lanjutan didokumentasikan untuk fase berikutnya.
- Laporan hasil: `PHASE_7_PERFORMANCE_UX_REPORT.md`.

### Phase 8: Deployment
- Siapkan hosting InfinityFree.
- Buat database production.
- **Fresh install (database kosong):** import `database/schema.sql`, `database/seed.sql`, lalu 5 file SQL Bomb Party (`dictionary_001`, `dictionary_002`, `dictionary_en_001`, `prompts_001`, `prompts_en_001`) dari `database/seeds/bomb-party/`; `manifest.json` adalah inventaris (bukan SQL). Total paket seed = 6 file termasuk `manifest.json`. Seed Indonesian memakai upsert dan dapat diulang; seed English memakai `INSERT` biasa sehingga hanya sekali jalan saat data `en` belum ada.
- **Upgrade database berisi data:** jangan pernah mengimpor ulang `schema.sql` (destruktif). Terapkan 9 migration additive di `database/migrations/` sesuai urutan (lihat `docs/DATABASE.md` §9; migration `2026-12-20_phase-bomb-party-language.sql` wajib sebelum migration PK komposit `dictionary-pk` dan `prompts-pk`), lalu impor 5 file SQL seed Bomb Party (seed Indonesian memakai upsert; seed English sekali jalan saat data `en` belum ada).
- Seed tidak memuat password admin default; akun admin pertama dibuat dengan setup token sekali pakai.
- Verifikasi `NOTICE.md`/`COPYING` kamus Indonesian dan `COPYING` ESDB English, jumlah kata/prompt, serta acceptance list kata turunan.
- Konfigurasikan database credentials.
- Upload file project (termasuk library frontend versi dipatok di `public/assets/vendor/`).
- Lindungi akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah di `games/`.
- Verifikasi routing, rendering game melalui controller PHP, koneksi database, gameplay, score submission, dan Bomb Party publik bilingual.
- Bomb Party sudah PUBLIC di kode (`enabled => true`, `controlled_test.enabled => false`); setelah migration/seed target diterapkan, verifikasi akses publik dan monitor hits, entry process, serta MySQL overload terhadap cap `max_active_rooms` 2. Turunkan cap atau nonaktifkan sementara jika threshold hosting terlampaui.

### Phase 9: Launch Readiness (In Progress)
- R3.1 (2026-12-20): sinkronisasi schema/seed/manifest/panduan/dokumen selesai; belum ada perubahan production.
- R3.2: verifikasi fresh-install database kosong belum dijalankan dan harus disetujui terpisah.
- Deployment produksi dan pemantauan awal hosting menunggu persetujuan eksplisit; jangan menyatakan fresh-install PASS sebelum R3.2.

## 5. Game Integration Contract

Setiap game harus menyediakan integrasi yang konsisten dengan website dan dirender melalui controller PHP dalam shared layout.

Event konseptual:
- `gameReady`
- `gameStarted`
- `scoreUpdated`
- `gamePaused`
- `gameResumed`
- `gameOver`

Website tidak perlu memahami detail internal gameplay. Saat permainan dimulai, backend membuat `play_nonce` sekali pakai dan menyimpan `nonce` beserta waktu mulai di PHP session. Saat `gameOver`, integration layer mengirim hasil permainan ke PHP untuk divalidasi (`player`, `game`, `skor`, `durasi`, dan `play_nonce` satu kali pakai) dengan perlindungan rate limiting.

**Pengecualian Bomb Party (Phase 4.9):** Bomb Party tidak memakai kontrak `play_nonce`/`gameOver`/`POST /api/scores` karena hasilnya adalah state multiplayer, bukan skor run single-player. Bomb Party memakai dedicated view, API `/api/bomb-party/*`, state MySQL, dan polling rendah frekuensi. Kontrak lengkap ada di `docs/BOMB_PARTY_ARCHITECTURE.md`. Jangan memaksa Bomb Party masuk ke Game Bridge atau Play Shell single-player.

## 6. Player Flow

1. Pengunjung membuka Playground.
2. Pengunjung memilih game (dirender melalui controller PHP).
3. Jika belum memiliki identitas guest, tampilkan nickname modal.
4. Pengunjung memasukkan nickname.
5. Backend membuat record player, menyimpan hash token di database, menetapkan cookie token guest `HttpOnly` (`Secure` ketika HTTPS aktif, `SameSite=Lax`), dan mengembalikan `player_id` serta `nickname`.
6. Browser menyimpan `player_id` dan `nickname` di `localStorage` hanya untuk kebutuhan tampilan; token autentikasi mentah tidak boleh disimpan di `localStorage`. Jika pemain mengganti nickname, backend memperbarui record `players` yang sama.
7. Saat pemain memulai game, backend membuat `play_nonce` dan mencatat waktu mulai di PHP session.
8. Game mencatat skor dan durasi lalu mengirimkannya bersama `play_nonce` ke backend.
9. Backend memverifikasi cookie `HttpOnly` token guest, validasi `player`, `game`, `skor`, `durasi`, `play_nonce` (sekali pakai), dan rate limiting sebelum menyimpan hasil; skor dari frontend tidak dianggap tepercaya.
10. Website menampilkan skor dan leaderboard terbaru.

Jika cookie identitas browser dihapus, identitas guest dapat hilang. Tidak ada pemulihan akun tanpa mekanisme akun atau recovery tambahan.

**Alur Bomb Party (Phase 4.9, diremediasi Phase 9E-2, dilanjutkan R1/R2):** pemain memakai identitas guest yang sama, membuat room atau bergabung lewat kode 6 digit/daftar room waiting publik, memilih bahasa Indonesian atau English, lalu bermain turn-based. Tidak ada `play_nonce`, tidak ada `POST /api/scores`; state turn, timer, nyawa, eliminasi, dan hasil disimpan di tabel `bp_*` dan diakses melalui polling yang dihentikan saat tab hidden atau match selesai. Jika cookie hilang, pemain tidak dapat melanjutkan sebagai pemain yang sama dan dapat masuk sebagai spectator/pemain baru jika room masih lobby.

## 7. Database Development

Tabel inti:
- `players`
- `categories`
- `games`
- `scores`

Index awal yang dipertimbangkan:
- `games.slug`
- `scores.player_id`
- `scores.game_id`
- kombinasi `game_id` dan `score` untuk query leaderboard.

Index nickname ditentukan sesuai kebijakan pencarian, bukan sebagai unique identity.

Gunakan pagination untuk riwayat skor dan leaderboard jika jumlah data meningkat.

**Bomb Party (Phase 4.9a–4.9d + remediasi Phase 9E-2 + R1/R2):** tabel additive `bp_rooms`, `bp_room_players`, `bp_matches`, `bp_match_players`, `bp_turns`, `bp_words`, `bp_dictionary`, `bp_prompts`, dan `bp_player_stats` sudah ada di `database/schema.sql` dan `playground_db` lokal. Kesembilan migration additive di `database/migrations/` mencakup `2026-12-11_phase-4.8_game_reviews.sql`, `2026-12-11_phase-5.1_score_submissions.sql`, `2026-12-15_phase-4.9a_bomb_party_foundation.sql`, `2026-12-15_phase-4.9b_bomb_party_lobby.sql` (`bp_room_players.ready`), `2026-12-17_phase-4.9d_bomb_party_rematch.sql` (`bp_rooms.rematch_expires_at`), `2026-12-19_phase-9e-2_bomb_party_lives.sql` (`bp_match_players.lives_remaining` default 3), `2026-12-20_phase-bomb-party-language.sql` (kolom `language` pada `bp_rooms`/`bp_dictionary`/`bp_prompts`), `2026-12-20_phase-bomb-party-dictionary-pk.sql` (PK komposit `bp_dictionary (word, language)`), dan `2026-12-20_phase-bomb-party-prompts-pk.sql` (PK komposit `bp_prompts (prompt, language)`). `language` harus diterapkan sebelum kedua migration PK komposit. Kamus/prompt bilingual: Indonesian 134,025 kata / 18,252 prompt / 2,239 aktif; English 67,951 kata / 200 prompt / 200 aktif. `bomb_party.enabled = true`, `controlled_test.enabled = false`, dan row `bomb-party` `is_active = 1`, `is_featured = 1`, `sort_order = 7`. Detail kolom, index, foreign key, dan retensi ada di `docs/BOMB_PARTY_ARCHITECTURE.md` dan `docs/DATABASE.md`. Jangan mengubah tabel platform existing untuk Bomb Party; skema tetap additive.

## 8. Deployment Constraints

Production tidak boleh bergantung pada Node.js runtime. Gunakan library frontend dengan versi yang dipatok dan prioritaskan penyimpanan lokal di `public/assets/vendor/` (hindari ketergantungan penuh pada CDN), dengan `Inter` sebagai font utama. PHP menangani operasi server-side, game dirender melalui controller PHP, dan gameplay berjalan di browser.

Pastikan akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah di `games/` dilindungi oleh konfigurasi server (`.htaccess`), serta akun admin pertama dibuat menggunakan mekanisme setup token sekali pakai (tanpa password admin default di `seed.sql`).

Bomb Party adalah fitur **PUBLIC** tanpa allowlist dan menambah risiko kuota hosting karena polling. Sebelum dan setelah deployment production:

- Pastikan tidak ada WebSocket, cron, Node.js, atau proses background.
- `config/bomb_party.php` memakai `enabled => true` dan `controlled_test.enabled => false`; jaga cap `max_active_rooms` (awal: 2; ceiling 5 hanya setelah pengukuran) dan `max_players_per_room` 8.
- Semua guard keamanan tetap aktif: verifikasi cookie guest `HttpOnly`, CSRF, otorisasi host/turn, rate limiting, dan validasi kata di server sesuai bahasa room.
- Gunakan polling 2 detik untuk pemain aktif, 4 detik untuk pemain menunggu, 4 detik untuk lobby (backoff 8/15 detik), dan 12 detik untuk spectator; daftar room publik polling 20 detik dan berhenti saat tab hidden atau pemain berada di room.
- Gunakan countdown 5 detik hanya untuk turn pertama (`ready_at = created_at + countdown_ms`), `handoff_ms = 0` untuk turn 2+ (`ready_at = created_at`), fuse 15–28 detik, 3 nyawa default, dan network grace 500 ms; jadwal turn ditetapkan server saat turn dibuat, bukan saat pemain poll.
- Hentikan polling saat tab hidden, koneksi offline, match selesai, atau room ditutup.
- Ukur hits per match dan entry process failure; turunkan cap atau naikkan interval jika perlu. Ingat bahwa 5 room 4 pemain yang penuh terus-menerus dapat menghabiskan reserve harian dalam ~1 jam.
- Ingat bahwa 50.000 hits/hari mencakup HTML, CSS, JS, gambar, dan AJAX. Jika limit tercapai, akun offline 24 jam.

Sebelum deployment, verifikasi batas upload, versi PHP/MySQL, aturan file, dan fitur yang didukung oleh hosting.

## 9. Definition of Done

Task dinyatakan selesai jika:
- Fitur bekerja sesuai requirement.
- UI mengikuti DESIGN.md.
- Desktop dan mobile sudah diperiksa.
- Tidak ada error kritis di console atau PHP.
- Operasi database terkait sudah diuji.
- Untuk fitur multiplayer: concurrency, timeout, eliminasi, rate limit, dan polling budget sudah diuji.
- Fitur lama tetap bekerja.
- Dokumentasi diperbarui jika arsitektur berubah.

## 10. First Development Milestone

Milestone pertama bukan membuat keenam game. Fokusnya adalah fondasi frontend yang polished.

Deliverables:
1. Project structure.
2. PHP routing.
3. Shared layout.
4. Design tokens.
5. Navbar.
6. Animated homepage hero.
7. Featured game showcase.
8. Responsive game card.
9. Basic page transitions.

Setelah komponen ini stabil, lanjutkan ke katalog dan pengembangan game.
