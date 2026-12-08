# PLAYGROUND
## AI Coding Agent Instructions

Dokumen ini menetapkan aturan untuk AI coding agents yang mengerjakan Playground.

## 1. Read Project Documentation

Sebelum mengubah kode, baca:
1. `AGENTS.md`
2. `docs/PRD.md`
3. `docs/DESIGN.md`
4. `docs/DEVELOPMENT.md`
5. `docs/DATABASE.md` jika sudah tersedia

Dokumentasi tersebut adalah sumber utama kebutuhan proyek. Jangan mengubah arah proyek tanpa persetujuan.

## 2. Technology Rules

Stack wajib:
- PHP Native.
- MySQL.
- PDO.
- HTML5 dan CSS3.
- JavaScript ES6+.
- GSAP untuk animasi UI global dan transisi kompleks.
- Phaser.js untuk game 2D yang sesuai (*Dungeon Escape*, *Pixel Jumper*, *Space Defender*).
- Vanilla JavaScript + Canvas (*Snake Reloaded*), Vanilla JavaScript + DOM/CSS (*Gem Match*), dan Vanilla JavaScript + DOM (*Brain Battle*).

Library frontend dan font:
- Gunakan versi library yang dipatok (pinned version).
- Prioritaskan penyimpanan library frontend di `public/assets/vendor/` dan hindari ketergantungan penuh pada CDN.
- Gunakan `Inter` sebagai font utama.

Jangan memperkenalkan Laravel, React, Vue, Next.js, atau Node.js production runtime tanpa persetujuan.

Target hosting adalah InfinityFree. Verifikasi batas hosting sebelum mengandalkan fitur tertentu.

## 3. Development Priorities

Prioritas proyek:
1. Visual quality.
2. User experience.
3. Animations and interactions.
4. Responsive design.
5. Gameplay.
6. Backend functionality.
7. Performance and security.

Backend harus tetap sederhana dan dapat diandalkan.

## 4. Architecture Rules

Gunakan arsitektur modular sederhana dengan pemisahan:
- Controllers.
- Models.
- Views.
- Routes.
- Configuration.
- Public assets.
- Game modules.

Jangan menaruh seluruh logika dalam satu file PHP. Pisahkan kode setiap game dari UI utama website, dan pastikan seluruh game dirender melalui controller PHP di dalam shared layout (bukan akses langsung ke file game mentah).

## 5. Frontend Rules

- Ikuti `docs/DESIGN.md`.
- Gunakan design tokens yang konsisten.
- Gunakan `Inter` sebagai font utama.
- Gunakan versi library frontend yang dipatok dan prioritaskan penyimpanan lokal di `public/assets/vendor/`.
- Hindari ketergantungan penuh pada CDN.
- Hindari duplikasi CSS.
- Buat komponen yang dapat digunakan ulang.
- Gunakan semantic HTML.
- Pastikan layout responsif.
- Jaga animasi tetap halus.
- Dukung `prefers-reduced-motion`.
- Jangan menambahkan library tanpa kebutuhan jelas.
- Hindari layout shift.

## 6. Animation Rules

Intensitas animasi: HIGH.

Gunakan:
- CSS transitions untuk interaksi sederhana.
- GSAP untuk animasi UI global, timeline, dan animasi kompleks.
- Phaser untuk animasi gameplay pada game berbasis Phaser.js.

Jangan membuat semua elemen bergerak terus-menerus. Hindari animasi layout yang mahal. Utamakan `transform` dan `opacity`. Perhatikan performa mobile.

## 7. Player System Rules

Pemain tidak membutuhkan registrasi tradisional.

Alur:
1. Pemain memasukkan nickname.
2. Frontend mengirim nickname ke backend.
3. Backend membuat atau memperbarui player record sesuai kebijakan identitas, lalu menyimpan hash token guest di database.
4. Backend menetapkan cookie token guest `HttpOnly` (`Secure` ketika HTTPS aktif, `SameSite=Lax`) dan mengembalikan `player_id` serta `nickname`.
5. Browser boleh menyimpan `player_id` dan `nickname` di `localStorage` untuk kebutuhan tampilan; token autentikasi mentah tidak boleh disimpan di `localStorage`.
6. Perubahan nickname memperbarui record `players` yang sama berdasarkan cookie token yang diverifikasi server.
7. Saat bermain, backend membuat `play_nonce` sekali pakai dan mencatat waktu mulai di PHP session.
8. Skor dikirim bersama data sesi dan divalidasi backend (`player`, `game`, `skor`, `durasi`, dan `play_nonce`).

Jangan memperlakukan nickname sebagai identitas unik. Dua pemain boleh menggunakan nickname yang sama.

Jangan mempercayai player ID dari browser tanpa validasi cookie token guest di server. Jelaskan keterbatasan pemulihan identitas jika cookie/data browser hilang.

Autentikasi administrator harus terpisah dari sistem pemain.

## 8. Database Rules

- Gunakan PDO prepared statements.
- Gunakan foreign keys jika didukung.
- Tambahkan index yang sesuai.
- Jangan simpan gambar atau audio sebagai BLOB.
- Jangan simpan koordinat karakter setiap frame.
- Simpan skor pada akhir permainan atau checkpoint yang memang dibutuhkan.
- Perbarui `docs/DATABASE.md`, `database/schema.sql`, dan seed file ketika skema berubah.

Jangan menghapus atau mengganti struktur database yang sudah dipakai tanpa memeriksa dependensinya.

## 9. Security Rules

- Validasi input di backend.
- Escape output.
- Lindungi seluruh admin routes.
- Lindungi akses langsung (via `.htaccess` / aturan server) ke `app/`, `config/`, `database/`, `docs/`, dan file game mentah di `games/`; game harus dirender melalui controller PHP.
- Buat akun admin pertama menggunakan mekanisme setup token sekali pakai; jangan pernah memasukkan password admin default ke `seed.sql`.
- Gunakan `password_hash()` dan `password_verify()` untuk password admin.
- Terapkan CSRF protection pada operasi sensitif.
- Validasi guest token dari cookie `HttpOnly` (`Secure` saat HTTPS aktif, `SameSite=Lax`); larang penyimpanan token mentah di `localStorage`.
- Terapkan `play_nonce` sekali pakai bersama waktu mulai di PHP session, lalu validasi `player`, `game`, `skor`, `durasi`, dan `nonce` di backend.
- Terapkan rate limiting untuk pengiriman skor.
- Jangan mengekspos kredensial database.
- Jangan commit secret ke Git.

Skor dari frontend/browser tidak dapat dianggap sebagai data tepercaya. Terapkan validasi kewajaran di backend dan jelaskan bahwa anti-cheat MVP bersifat dasar.

## 10. Coding Workflow

Kerjakan secara bertahap.

Untuk setiap task:
1. Periksa project yang sudah ada.
2. Baca dokumentasi terkait.
3. Identifikasi file yang terdampak.
4. Jelaskan rencana implementasi secara singkat.
5. Implementasikan hanya ruang lingkup task.
6. Jalankan pengujian yang relevan.
7. Laporkan file yang diubah dan masalah yang tersisa.

Jangan membangun ulang fitur yang sudah berfungsi tanpa alasan. Jangan menimpa pekerjaan pengguna tanpa persetujuan.

## 11. Testing Rules

Uji hal-hal yang relevan:
- PHP syntax.
- Database connection.
- Routes.
- Forms.
- JavaScript console errors.
- Responsive layout.
- Game controls.
- Score submission.
- Leaderboard.
- Admin authorization.

Jangan menyatakan fitur selesai jika belum diuji.

## 12. Hosting Compatibility

Production hosting: InfinityFree.

Jangan bergantung pada:
- Node.js runtime.
- WebSocket server.
- SSH deployment.
- Cron jobs.
- Persistent background processes.

Gunakan request PHP biasa dan static frontend assets. Verifikasi batas dan dukungan hosting yang berlaku sebelum deployment.

## 13. Git Rules

Gunakan commit yang jelas, misalnya:
- `feat: add homepage`
- `feat: implement player nickname`
- `feat: add game catalog`
- `fix: resolve score submission`
- `style: improve game cards`
- `refactor: organize game modules`

Jangan commit credentials atau file konfigurasi rahasia.

## 14. Final Rule

Jangan mengorbankan kualitas visual demi kompleksitas yang tidak perlu.

Playground adalah frontend-first gaming platform. Jaga arsitektur tetap sederhana, UI polished, game menyenangkan, dan backend dapat diandalkan.
