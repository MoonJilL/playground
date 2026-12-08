# PLAYGROUND
## Development Roadmap and Setup Guide

**Version:** 1.0  
**Development approach:** Incremental, frontend-first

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
│   └── DATABASE.md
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
│       └── audio/
└── database/
    ├── schema.sql
    └── seed.sql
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
Urutan yang disarankan beserta engine masing-masing:
1. Snake Reloaded — Vanilla JS + Canvas.
2. Brain Battle — Vanilla JS + DOM.
3. Pixel Jumper — Phaser.js.
4. Space Defender — Phaser.js.
5. Gem Match — Vanilla JS + DOM/CSS.
6. Dungeon Escape — Phaser.js.

Setiap game dirender melalui controller PHP di dalam shared layout serta memiliki entry point, game logic, styles, assets, controls, score system, dan game-over state.

### Phase 5: Backend Integration
- Buat player identity endpoint dengan cookie token guest `HttpOnly` (`Secure` saat HTTPS aktif, `SameSite=Lax`) dan update nickname pada record `players` yang sama.
- Implementasikan nickname flow (`localStorage` hanya menyimpan `player_id` dan `nickname` untuk tampilan).
- Buat endpoint metadata game dan inisialisasi play session (`play_nonce` sekali pakai + waktu mulai di PHP session).
- Buat score submission endpoint dengan validasi `player`, `game`, `skor`, `durasi`, `play_nonce`, serta rate limiting.
- Implementasikan leaderboard queries.
- Implementasikan statistik dan riwayat pemain.
- Implementasikan mekanisme setup token sekali pakai untuk admin pertama serta admin authentication (`password_hash()` dan `password_verify()`).
- Implementasikan admin CRUD.

### Phase 6: Testing and Optimization
- Uji semua routes.
- Uji nickname flow.
- Uji score submission.
- Uji leaderboard.
- Uji kontrol game.
- Uji tampilan mobile.
- Optimalkan gambar dan animasi.
- Periksa browser console dan PHP error log.
- Periksa perlindungan SQL injection, XSS, CSRF, otorisasi, serta blokir akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah.

### Phase 7: Deployment
- Siapkan hosting InfinityFree.
- Buat database production.
- Import schema dan seed data (tanpa password admin default di `seed.sql`).
- Konfigurasikan database credentials.
- Buat akun admin pertama menggunakan setup token sekali pakai.
- Upload file project (termasuk library frontend versi dipatok di `public/assets/vendor/`).
- Lindungi akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah di `games/`.
- Verifikasi routing, rendering game melalui controller PHP, koneksi database, gameplay, dan score submission.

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

## 8. Deployment Constraints

Production tidak boleh bergantung pada Node.js runtime. Gunakan library frontend dengan versi yang dipatok dan prioritaskan penyimpanan lokal di `public/assets/vendor/` (hindari ketergantungan penuh pada CDN), dengan `Inter` sebagai font utama. PHP menangani operasi server-side, game dirender melalui controller PHP, dan gameplay berjalan di browser.

Pastikan akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah di `games/` dilindungi oleh konfigurasi server (`.htaccess`), serta akun admin pertama dibuat menggunakan mekanisme setup token sekali pakai (tanpa password admin default di `seed.sql`).

Sebelum deployment, verifikasi batas upload, versi PHP/MySQL, aturan file, dan fitur yang didukung oleh hosting.

## 9. Definition of Done

Task dinyatakan selesai jika:
- Fitur bekerja sesuai requirement.
- UI mengikuti DESIGN.md.
- Desktop dan mobile sudah diperiksa.
- Tidak ada error kritis di console atau PHP.
- Operasi database terkait sudah diuji.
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
