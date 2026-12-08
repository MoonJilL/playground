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

## 6. Non-Functional Requirements

### Performance
- Website harus responsif.
- Optimalkan gambar, audio, dan sprite.
- Gunakan lazy loading untuk media yang belum terlihat.
- Hindari polling database tanpa kebutuhan.
- Jangan mengirim posisi karakter ke database setiap frame.

### Security
- Gunakan PDO prepared statements.
- Validasi input di backend.
- Escape output untuk mencegah XSS.
- Terapkan CSRF protection pada operasi sensitif.
- Simpan token guest pada cookie `HttpOnly` (`Secure` ketika HTTPS aktif, `SameSite=Lax`); jangan menyimpan token autentikasi mentah di `localStorage`.
- Gunakan `play_nonce` sekali pakai dan waktu mulai yang disimpan di PHP session untuk validasi pengiriman skor.
- Validasi player, game, skor, durasi, dan nonce di backend serta jangan menganggap skor dari frontend sebagai data tepercaya.
- Terapkan rate limiting untuk submit skor.
- Lindungi akses langsung ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah; game dirender melalui controller PHP.
- Akun admin pertama dibuat menggunakan mekanisme setup token sekali pakai (tanpa password admin default di `seed.sql`).
- Password admin disimpan dan diverifikasi menggunakan `password_hash()` dan `password_verify()`.
- Jangan mempercayai `player_id` yang dikirim browser tanpa verifikasi token guest dari cookie `HttpOnly`.

### Compatibility
- Mendukung browser modern.
- Layout responsif.
- Tidak membutuhkan Node.js runtime pada server produksi.

## 7. Technology Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Font `Inter` |
| Programming | JavaScript ES6+ |
| UI Animation | CSS Animation, GSAP (animasi UI global) |
| Game Engine (Complex 2D) | Phaser.js (*Dungeon Escape*, *Pixel Jumper*, *Space Defender*) |
| Game Modules (Canvas / DOM) | Vanilla JS + Canvas (*Snake Reloaded*), Vanilla JS + DOM/CSS (*Gem Match*, *Brain Battle*) |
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

## 10. Development Phases

1. Foundation: project setup, routing, database connection.
2. UI system: design tokens, komponen, animasi.
3. Frontend pages: homepage, katalog, detail, leaderboard, profil.
4. Game development: enam game dibuat bertahap.
5. Backend integration: player identity, skor, leaderboard, admin.
6. Testing: fungsi, keamanan, responsivitas, performa.
7. Deployment: konfigurasi dan pengujian hosting.

## 11. Project Constraints

- Hosting target: InfinityFree.
- Backend: PHP Native.
- Tidak mengandalkan Node.js runtime pada production.
- Tidak mengandalkan WebSocket atau proses background persisten.
- Multiplayer realtime tidak termasuk MVP.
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
