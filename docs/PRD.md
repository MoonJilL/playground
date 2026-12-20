# PLAYGROUND
## Product Requirements Document (PRD)

**Project:** Playground
**Version:** 2.0
**Status:** Approved
**Platform:** Web-based 2D Mini Gaming Platform

## 1. Project Overview

Playground adalah platform mini-game 2D berbasis website. Pengunjung dapat menemukan dan memainkan game langsung melalui browser tanpa mengunduh aplikasi.

Prioritas utama proyek adalah kualitas frontend: tampilan modern, animasi menarik, interaksi responsif, dan pengalaman bermain yang nyaman. Backend dibuat sederhana untuk mendukung identitas pemain, penyimpanan skor, leaderboard, dan administrasi.

## 2. Project Goals

1. Membangun website gaming dengan tampilan modern dan menarik.
2. Menyediakan beberapa game 2D yang dimainkan langsung di browser.
3. Menghadirkan animasi dan interaksi yang terasa hidup.
4. Menyediakan identitas pemain sederhana menggunakan nickname.
5. Menyimpan skor dan menampilkan leaderboard.
6. Mendukung desktop, tablet, dan mobile.
7. Menjaga penggunaan database dan resource hosting tetap efisien.

## 3. Target Users

### 3.1 Player
- Mengakses website tanpa registrasi email.
- Memasukkan nickname sebelum bermain.
- Memainkan game yang tersedia.
- Menyimpan dan melihat skor.
- Melihat leaderboard dan statistik permainan.

### 3.2 Administrator
- Login melalui autentikasi admin terpisah.
- Mengelola game dan kategori.
- Melihat serta mengelola data pemain dan skor.

## 4. Core Features

### 4.1 Homepage
- Hero section dengan headline dan CTA.
- Featured games.
- Popular games.
- Game categories.
- Leaderboard preview.
- Background dan elemen visual animatif.

### 4.2 Game Catalog
- Menampilkan game aktif.
- Search game.
- Filter kategori.
- Sorting.
- Mixed layout: featured showcase berukuran besar dan grid game cards.

### 4.3 Player Identity
- Pemain memasukkan nickname.
- Tidak membutuhkan email atau password.
- Backend membuat record pemain dan menetapkan token guest pada cookie `HttpOnly` (`Secure` ketika HTTPS aktif, `SameSite=Lax`).
- `player_id` dan `nickname` boleh disimpan di `localStorage` untuk kebutuhan tampilan.
- Token autentikasi mentah tidak boleh disimpan di `localStorage`.
- Nickname dapat diganti; perubahan nickname memperbarui record `players` yang sama.
- Nickname bukan identitas unik; beberapa pemain boleh memakai nama yang sama.
- Jika cookie identitas di browser dihapus/hilang, identitas guest tidak dapat dipulihkan.

### 4.4 Game System

Game awal beserta engine yang digunakan:
1. Dungeon Escape — top-down adventure (Phaser.js).
2. Pixel Jumper — platformer (Phaser.js).
3. Snake Reloaded — arcade (Vanilla JS + Canvas).
4. Gem Match — match-three puzzle (Vanilla JS + DOM/CSS).
5. Space Defender — space shooter (Phaser.js).
6. Brain Battle — timed quiz (Vanilla JS + DOM).

Setiap game dirender melalui controller PHP di dalam shared layout website, serta memiliki instruksi, kontrol, sistem skor, status pause/restart jika sesuai, dan game-over state. Game harus diimplementasikan sebagai karya orisinal dengan aset sendiri atau aset yang lisensinya mengizinkan penggunaan.

### 4.5 Score System
- Backend membuat `play_nonce` sekali pakai dan mencatat waktu mulai di PHP session ketika permainan dimulai.
- Mengirim skor setelah permainan selesai.
- Menyimpan player ID, game ID, skor, durasi, dan waktu.
- Memvalidasi player, game, skor, durasi, dan `play_nonce` di backend serta menerapkan rate limiting.
- Menampilkan skor terbaik dan riwayat permainan.

### 4.6 Leaderboard
- Global leaderboard.
- Leaderboard per game.
- Ranking, nickname, dan skor.
- Pengurutan berdasarkan skor terbaik.

### 4.7 Player Profile
- Nickname.
- Total permainan.
- Total skor.
- Skor terbaik.
- Riwayat permainan.

Profil tidak memerlukan avatar upload atau fitur sosial kompleks pada MVP.

### 4.8 Admin Dashboard
- Ringkasan statistik.
- CRUD game.
- CRUD kategori.
- Pengelolaan pemain.
- Pengelolaan skor.

### 4.9 Bomb Party Multiplayer (Phase 4.9a–4.9d + Phase 9E-2 + R1/R2 — Implemented, Public, Bilingual)

Bomb Party adalah game multiplayer turn-based publik untuk 2–8 pemain. Ini adalah perluasan post-MVP, bukan bagian dari enam game single-player awal.

- Akses **PUBLIC** tanpa allowlist (`config/bomb_party.php`: `enabled => true`, `controlled_test.enabled => false`); semua tamu dengan identitas guest valid dapat membuat atau bergabung ke room.
- Room memakai kode numerik 6 digit; pemain juga dapat bergabung dari daftar room waiting publik. Kapasitas 2–8 pemain dan maksimal 8 spectator eksternal per room.
- Pemain bergabung menggunakan identitas guest yang sudah ada; tidak ada registrasi baru. Guard CSRF, verifikasi cookie guest, otorisasi host/turn, rate limiting, dan validasi server tetap berlaku.
- Setiap room memilih bahasa permainan: **Indonesian (`id`)** atau **English (`en`)**. Setiap turn menampilkan kombinasi huruf; pemain harus mengirim kata dalam bahasa room yang mengandung kombinasi tersebut. Prompt aktif memenuhi `word_count >= 30` dan minimal 8 kata umum.
- Kamus dan prompt tersedia terpisah per bahasa: Indonesian 134,025 kata / 18,252 prompt / 2,239 aktif; English 67,951 kata / 200 prompt / 200 aktif; total 201,976 kata / 18,452 prompt / 2,439 aktif.
- Pemain pertama dipilih acak oleh server tiap match/rematch; turn pertama diawali countdown/Get Ready 5 detik dengan input terkunci sampai `ready_at`, sedangkan turn 2+ langsung fase menjawab (`handoff_ms = 0`).
- Bomb timer dikendalikan server; seluruh jadwal turn (countdown, fuse, deadline) ditetapkan saat turn dibuat dan tidak berubah karena polling.
- Setiap pemain mulai dengan 3 nyawa. Jika waktu habis, pemain kehilangan 1 nyawa; eliminasi hanya saat nyawa mencapai 0. Pemain tereliminasi tetap di room dan dapat melihat pertandingan.
- Pemain terakhir yang bertahan menjadi pemenang; rematch mereset nyawa ke 3 dan mengundi ulang pemain pertama.
- Hasil dan statistik multiplayer disimpan terpisah dari skor single-player.
- Komunikasi memakai request/response polling ke PHP + MySQL; tidak memakai WebSocket, Node.js, cron, atau proses background.
- Polling dibatasi, dihentikan saat tab hidden/match selesai, dan mengikuti budget hosting InfinityFree.
- Detail arsitektur: `docs/BOMB_PARTY_ARCHITECTURE.md`.

## 5. Functional Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-01 | Homepage modern dan interaktif | High |
| FR-02 | Katalog, pencarian, dan filter game | High |
| FR-03 | Sistem nickname dan player ID | High |
| FR-04 | Enam game dapat dimainkan | High |
| FR-05 | Pengiriman dan penyimpanan skor | High |
| FR-06 | Global leaderboard | High |
| FR-07 | Leaderboard per game | High |
| FR-08 | Statistik pemain | Medium |
| FR-09 | Riwayat permainan | Medium |
| FR-10 | Admin dashboard | Medium |
| FR-11 | Pengelolaan game dan kategori | Medium |
| FR-12 | Pengelolaan pemain dan skor | Medium |
| FR-13 | Responsive interface | High |
| FR-14 | Animasi dan transisi UI | High |
| FR-15 | Bomb Party public room dengan kode 6 digit dan daftar room waiting | High |
| FR-16 | Bomb Party 2–8 pemain dan spectator | High |
| FR-17 | Validasi kata Indonesian/English di server sesuai bahasa room | High |
| FR-18 | Bomb timer dijadwalkan server saat turn dibuat, countdown hanya turn pertama, dan 3 nyawa dengan eliminasi saat nyawa habis | High |
| FR-19 | Pemenang terakhir bertahan dan statistik multiplayer | Medium |
| FR-20 | Polling rendah frekuensi dengan budget hosting | High |

## 6. Non-Functional Requirements

### Performance
- Website harus responsif.
- Optimalkan gambar, audio, dan sprite.
- Gunakan lazy loading untuk media yang belum terlihat.
- Hindari polling database tanpa kebutuhan.
- Jangan mengirim posisi karakter ke database setiap frame.
- Bomb Party memakai polling terbatas (aktif 2 detik, menunggu 4 detik, lobby 4 detik dengan backoff 8/15 detik, spectator 12 detik), berhenti saat tab hidden/match selesai, dan tunduk pada budget hits InfinityFree.
- Bomb Party memakai countdown turn pertama 5 detik, handoff 0 untuk turn 2+, 3 nyawa default, dan network grace 500 ms; jadwal turn tidak boleh bergantung pada poll pemain.
- Jangan menambah polling baru di luar kebutuhan multiplayer yang disetujui.

### Security
- Gunakan PDO prepared statements.
- Validasi input di backend.
- Escape output untuk mencegah XSS.
- Terapkan CSRF protection pada operasi sensitif.
- Simpan token guest pada cookie `HttpOnly` (`Secure` ketika HTTPS aktif, `SameSite=Lax`); jangan menyimpan token autentikasi mentah di `localStorage`.
- Gunakan `play_nonce` sekali pakai dan waktu mulai yang disimpan di PHP session untuk validasi pengiriman skor.
- Validasi player, game, skor, durasi, dan nonce di backend serta jangan menganggap skor dari frontend sebagai data tepercaya.
- Terapkan rate limiting untuk submit skor.
- Bomb Party: verifikasi guest cookie dan CSRF untuk semua mutasi; rate limit create/join/state/submit; validasi room code, turn ownership, dan kata di server.
- Bomb Party: timer, prompt, giliran, eliminasi, dan pemenang ditentukan server; client tidak boleh mengirim deadline, skor, atau placement.
- Bomb Party: kamus tidak dikirim ke client; lookup memakai prepared statement; idempotency key mencegah double-submit.
- Lindungi akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah; game dirender melalui controller PHP.
- Akun admin pertama dibuat menggunakan mekanisme setup token sekali pakai (tanpa password admin default di `seed.sql`).
- Password admin disimpan dan diverifikasi menggunakan `password_hash()` dan `password_verify()`.
- Jangan mempercayai `player_id` yang dikirim browser tanpa verifikasi token guest dari cookie `HttpOnly`.

### Compatibility
- Mendukung browser modern.
- Layout responsif.
- Tidak membutuhkan Node.js runtime pada server produksi.
- Bomb Party memakai request/response polling; tidak membutuhkan WebSocket, SSE, long polling, atau proses background persisten.

## 7. Technology Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Font `Inter` |
| Programming | JavaScript ES6+ |
| UI Animation | CSS Animation, GSAP (animasi UI global) |
| Game Engine (Complex 2D) | Phaser.js (*Dungeon Escape*, *Pixel Jumper*, *Space Defender*) |
| Game Modules (Canvas / DOM) | Vanilla JS + Canvas (*Snake Reloaded*), Vanilla JS + DOM/CSS (*Gem Match*, *Brain Battle*) |
| Multiplayer Game | Bomb Party — Vanilla JS + DOM/CSS, PHP + MySQL polling |
| Frontend Libraries | Versi dipatok di `public/assets/vendor/` (tanpa ketergantungan penuh CDN) |
| Backend | PHP Native |
| Database | MySQL |
| Database Management | phpMyAdmin |
| Local Development | XAMPP |
| Hosting | InfinityFree |
| Version Control | Git, GitHub |
| AI Coding Assistant | OpenCode |

## 8. Database Overview

Tabel inti:
- `players`
- `categories`
- `games`
- `scores`

Tabel admin dapat ditambahkan terpisah, misalnya `admins`.

Bomb Party (Phase 4.9a–4.9d + Phase 9E-2 + R1/R2, diimplementasikan dan **PUBLIC**) menambahkan sembilan tabel: `bp_rooms`, `bp_room_players`, `bp_matches`, `bp_match_players`, `bp_turns`, `bp_words`, `bp_dictionary`, `bp_prompts`, dan `bp_player_stats` (total 18 tabel bersama 9 tabel platform). Detail ada di `docs/DATABASE.md` dan `docs/BOMB_PARTY_ARCHITECTURE.md`. Skema aktual mencakup `language` pada `bp_rooms`/`bp_dictionary`/`bp_prompts`, primary key komposit `bp_dictionary (word, language)` dan `bp_prompts (prompt, language)`, serta sembilan migration additive di `database/migrations/`. Feature flag `bomb_party.enabled = true`, `controlled_test.enabled = false`, dan game row `bomb-party` memiliki `is_active = 1`, `is_featured = 1`, `sort_order = 7`.

Aset game seperti gambar, audio, sprite, CSS, dan JavaScript disimpan sebagai file, bukan BLOB di database.

## 9. MVP Scope

Versi pertama mencakup:
1. Homepage.
2. Game catalog.
3. Game detail.
4. Nickname system.
5. Enam mini-game.
6. Score system.
7. Leaderboard.
8. Statistik dan riwayat pemain sederhana.
9. Admin dashboard.
10. Responsive interface dan animasi UI.

**Post-MVP expansion:** Bomb Party Multiplayer adalah Phase 4.9 dan tidak mengubah definisi enam game single-player pada MVP awal. Bomb Party tidak menulis ke `scores` atau memakai `play_nonce`; hasilnya disimpan pada tabel `bp_*` dan ditampilkan sebagai statistik/leaderboard multiplayer terpisah.

**Status proyek per 2026-12-20 (HEAD `2651e2a`):** R1 (public UX, room list, dan fondasi bilingual) dan R2 (lima perbaikan UX Playground) selesai di lokal. R3.1 menyelaraskan schema, seed, manifest, panduan deployment, dan dokumen dengan HEAD (`bomb-party` publik dan bilingual); verifikasi fresh-install R3.2 belum dijalankan. **Stickman Duel berstatus CANCELLED** — tidak termasuk roadmap dan tidak akan diimplementasikan.

## 10. Development Phases

1. Foundation: project setup, routing, database connection.
2. UI system: design tokens, komponen, animasi.
3. Frontend pages: homepage, katalog, detail, leaderboard, profil.
4. Game development: enam game single-player dibuat bertahap; Phase 4.9 Bomb Party multiplayer; Phase 4.10 Final Integration & QA.
5. Backend integration: player identity, skor, leaderboard, admin.
6. Testing: fungsi, keamanan, responsivitas, performa.
7. Performance, UX & Animation: audit dan optimasi berbasis bukti, animation enhancement, serta penyelesaian backlog UX (selesai; laporan ada di `PHASE_7_PERFORMANCE_UX_REPORT.md`).
8. Deployment: konfigurasi dan pengujian hosting.
9. Launch readiness: R3.1 sinkronisasi schema/seed/dokumen selesai; verifikasi fresh-install R3.2 dan deployment produksi menunggu persetujuan terpisah.

## 11. Project Constraints

- Hosting target: InfinityFree.
- Backend: PHP Native.
- Tidak mengandalkan Node.js runtime pada production.
- Tidak mengandalkan WebSocket, SSE, long polling, atau proses background persisten.
- Multiplayer realtime (WebSocket) tidak termasuk MVP. Bomb Party adalah multiplayer turn-based dengan polling terbatas (Phase 4.9), bukan realtime.
- Gameplay berjalan di browser.
- Database hanya menyimpan data yang diperlukan.

## 12. Success Criteria

MVP dinyatakan berhasil jika:
- Enam game dapat dimainkan.
- Pemain dapat bermain menggunakan nickname tanpa registrasi tradisional.
- Skor tersimpan dan terkait dengan player ID yang valid.
- Leaderboard menampilkan data dengan benar.
- Website responsif.
- Animasi berjalan nyaman.
- Admin dapat mengelola data utama.
- Website berjalan di hosting produksi.

**Post-MVP Bomb Party (Phase 4.9 + remediasi Phase 9E-2 + R1/R2):**
- Dua sampai delapan pemain dapat membuat/join room 6 digit atau bergabung dari daftar room waiting tanpa allowlist; akses bersifat publik dengan guard guest identity, CSRF, dan rate limiting tetap aktif.
- Kata divalidasi di server terhadap kamus sesuai bahasa room (Indonesian atau English); prompt aktif memenuhi ≥30 kata valid dan ≥8 kata umum.
- Turn pertama memakai countdown 5 detik (input terkunci sampai `ready_at`), turn 2+ langsung menjawab; pemain pertama dipilih acak oleh server.
- Timer, pengurangan nyawa (3 nyawa awal), eliminasi saat nyawa 0, spectator, dan pemenang konsisten.
- Polling tidak melampaui budget hosting dan berhenti saat tidak dibutuhkan.
- Tidak ada regresi pada skor, leaderboard, review, profil, dan admin.
