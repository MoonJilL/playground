# PLAYGROUND
## UI/UX Design Specification

**Version:** 3.1 — Revision Phase 1 (Five-Theme Update)

**Visual Direction:** Five-Element Pixel-Arcade

**Animation Intensity:** High (controlled)

**Catalog Layout:** Mixed Editorial Grid

## 1. Design Philosophy

Playground adalah platform mini-game browser dengan identitas pixel-art yang modern, berani, dan mudah dinavigasi. Redesign tidak mengubah arsitektur, gameplay, atau data — hanya bahasa visual dan pengalaman antarmuka.

Prinsip desain:
- Satu identitas Playground yang dikenali, dengan lima elemental theme yang jelas berbeda.
- Pixel-art digunakan secara terarah: border, ikon, dekorasi, tipografi display, dan animasi.
- Layout editorial asimetris, bukan dashboard generik atau kumpulan card seragam.
- Game artwork tetap menjadi fokus utama.
- Kontras teks tinggi, hierarki kuat, dan spacing konsisten.
- Animasi memperkuat interaksi, tidak mengganggu gameplay atau keterbacaan.

High animation tidak berarti semua elemen bergerak terus-menerus. Gerakan harus memiliki tujuan, menghormati `prefers-reduced-motion`, dan tidak menyebabkan layout shift.

## 2. Visual Direction

Bahasa visual:
- Pixel-art / 8-bit retro gaming.
- Editorial modern dengan tipografi besar dan komposisi asimetris.
- Palet elemental yang kaya tetapi terkontrol.
- Pixel border, stepped divider, scanline halus, dan sprite dekoratif.
- Glitch typography hanya pada headline hero, tidak pada teks panjang.
- Surface gelap dengan aksen neon untuk seluruh halaman publik.

Yang dihindari:
- Card rounded berlebihan dan layout dashboard generik.
- Gradient acak di semua elemen.
- Glassmorphism dan shadow berlebihan.
- Dekorasi yang menutupi konten atau CTA.
- Teks kontras rendah.
- Animasi terus-menerus pada banyak elemen.

## 3. Five Element Themes

Theme diterapkan melalui class pada `<body>`: `.pg-public.theme-fire`, `.theme-water`, `.theme-earth`, `.theme-air`, atau `.theme-light`. Setiap theme meng-override token warna, gradient, shadow, dan button surface tanpa menduplikasi komponen.

| Theme | Halaman | Primary | Secondary | Accent | Kepribadian |
|---|---|---|---|---|---|
| **FIRE** | Homepage / Landing | `#FF6B35` | `#E83F36` | `#FFC857` | Energik, kompetitif, hangat |
| **WATER** | Catalog, Game Detail, Play Shell | `#2878F0` | `#20D9E8` | `#A5F3FC` | Eksploratif, segar, dinamis |
| **EARTH** | Leaderboard, Championship / Ranking | `#279B63` | `#A3E635` | `#FACC15` | Grounded, achievement-oriented |
| **AIR** | Categories, Category Detail | `#7657E8` | `#C084FC` | `#E9D5FF` | Ringan, futuristik, aerial |
| **LIGHT** | Profile, History, Statistics | `#F4B942` | `#F59E0B` | `#FFF0B3` | Personal, achievements, positif |

Elemen dekoratif per theme:
- **FIRE:** pixel flame, burst, spark, controller crest, warm radial glow.
- **WATER:** pixel droplet, bubbles, wave strip, subtle aquatic particles.
- **EARTH:** pixel tree, gem, terrain strip, trophy/medal podium crest.
- **AIR:** pixel cloud, star, wind trail, floating particles.
- **LIGHT:** pixel sun, spark, light beam, warm golden halo.

AIR memindahkan identitas ungu/lavender dari Player Profile ke Categories. LIGHT menjadi identitas baru untuk area pemain: emas, kuning, dan cahaya hangat yang menyimbolkan identitas personal, pencapaian, progres, serta energi positif.

Dekorasi memakai layer `aria-hidden`, `pointer-events: none`, dan otomatis dikurangi atau disembunyikan pada tablet/mobile agar tidak menutupi konten.

## 4. Design Token Architecture

File utama: `public/assets/css/tokens.css`.

- `:root` menyimpan palette netral, typography, spacing, radius, shadow, transition, dan z-index. Nilai ini menjadi fallback aman untuk admin.
- `.pg-public` menetapkan geometri pixel: radius kecil, border tegas, dan shadow offset.
- `.theme-fire`, `.theme-water`, `.theme-earth`, `.theme-air`, `.theme-light` meng-override:
  - `--el-primary`, `--el-secondary`, `--el-accent`, `--el-ink`
  - `--el-shadow-color`, `--el-glow`, `--el-grid-line`
  - `--el-btn-primary-bg`, `--el-btn-primary-hover`
  - `--color-*` untuk background, surface, text, muted, border
  - `--gradient-hero-surface` dan shadow pixel
- Gameplay module tetap mendapatkan token yang kompatibel. Play Shell membungkus stage dengan `.play-stage__host` yang menetapkan ulang token terang agar canvas/DOM game tetap terbaca.

Aturan:
- Komponen shared tidak boleh menulis warna theme secara hardcoded.
- Halaman tidak menduplikasi style tombol, card, badge, atau form.
- Page CSS hanya mengatur komposisi, dekorasi, dan pola layout khusus halaman.

## 5. Typography

Semua font disimpan lokal di `public/assets/fonts/` (tanpa CDN).

| Font | Peran |
|---|---|
| **Inter** 400/500/600/700 | Body copy, deskripsi, form, tabel, admin, konten panjang |
| **Pixelify Sans** 600/700 | Hero heading, section heading, judul card, angka statis besar |
| **Silkscreen** 400/700 | Label UI, badge, tombol, score, HUD, metadata, angka tabel |

Hierarchy:
- Hero heading: `clamp(2.5rem, 5vw, 4.5rem)`.
- Section heading: `clamp(1.75rem, 2.8vw, 2.5rem)`.
- Card title: `clamp(1.125rem, 1.4vw, 1.35rem)`.
- Body: 16px; small body 14px; caption 13px; micro label 12px.
- Pixel font tidak digunakan untuk paragraf panjang atau isi form.
- Angka dinamis pada HUD/score memakai `font-variant-numeric: tabular-nums` untuk mencegah pergeseran layout.

## 6. Pixel Primitives

File: `public/assets/css/pixel.css`.

- `.px-svg` — crisp rendering untuk seluruh ikon/sprite SVG.
- `.px-frame` — bracket sudut pixel pada card, stage, dan showcase.
- `.px-scanlines` — scanline sangat halus pada artwork, tidak menutupi teks.
- `.px-glitch` — glitch headline terbatas pada hero, nonaktif saat reduced motion.
- `.px-divider` — stepped wave/terrain separator antar section.
- `.el-decor-layer`, `.el-sprite`, `.px-particle` — layer dekorasi elemental.
- `.el-badge` — pill label realm dengan dot dan pixel border.
- `.px-thumb-frame` — frame artwork dengan border dan offset shadow.

## 7. Shared Components

Semua komponen berada di `public/assets/css/components.css`, `layout.css`, dan `base.css`, serta mendukung kelima theme lewat token.

### Buttons
- `btn--primary`: elemental gradient, accent border, offset pixel shadow.
- `btn--secondary`: surface theme dengan border kuat.
- `btn--ghost`, `btn--accent`, `btn--danger`.
- Ukuran `btn--sm`, default 44px, `btn--lg`, `btn--block`, `btn--icon`.
- Hover: translate pixel + shadow; active: press down.
- Focus-visible: outline 3px memakai `--color-primary-ring`.

### Navigation
- Sticky navbar, background transparan saat atas dan solid saat scroll.
- Logo mark pixel controller.
- Link aktif dengan border/aksen elemental.
- Player pill membuka menu profil/history/change nickname, atau modal nickname untuk guest.
- Mobile panel dengan toggle 44px dan touch target memadai.

### Cards & Surfaces
- `surface-card`, `card`, `game-card`, `featured-card`, `stat-card`.
- Border 2px, radius kecil, offset shadow, hover lift.
- Game card: artwork, category badge, title, description, play count, Play action.
- Featured showcase: komposisi asimetris dengan artwork dominan.

### Badges, Chips, Tables
- Badge kategori, featured, neutral, accent, danger.
- Chip filter/sort dengan state aktif elemental.
- Tabel leaderboard/history mendukung versi desktop dan stacked mobile.
- Peringkat 1/2/3 memakai aksen gold/silver/bronze dan crest Earth.

### Forms & Modal
- Input, select, textarea, search bar dengan border pixel dan focus ring.
- Modal nickname dan game-over memakai backdrop, pixel frame, focus trap, Escape untuk menutup.
- Empty state dan loading state tetap menggunakan token theme.

## 8. Page Compositions

### Homepage — FIRE
- Hero asimetris: headline glitch “PLAY. EXPLORE. REPEAT.”, supporting copy, CTA Explore Games / Play Now.
- Controller crest, floating featured/leaderboard badges, flame/burst sprites, spark particles.
- Featured showcase, popular game grid, category grid, platform highlights, closing CTA.
- GSAP hero entrance, pointer tilt pada crest, scroll reveal, staggered cards.

### Game Catalog — WATER
- Hero dengan droplet/bubbles dan wave divider.
- Stat cards, search, sort, category chips.
- Featured game showcase dan grid game.
- Filter dan pencarian tetap berfungsi; jumlah game dan empty state real-time.

### Game Detail — WATER
- Artwork dominan dengan scanline dan pixel frame.
- Judul, kategori, deskripsi, CTA Play Now, Back to Catalog.
- Statistik pemain, How to Play, controls, high score, related games.

### Play Shell — WATER
- Breadcrumb, badge status, judul game, sound/pause/restart controls.
- HUD score/best/duration/player.
- Game viewport dan controls tidak diubah; token game di-scope agar tetap terbaca.
- Overlay ready, pause, game-over, dan modal submission tetap berfungsi.

### Categories — AIR
- Overview dan detail kategori dengan icon pixel, stat, cloud/star/wind decorations.
- Wind divider, grid kategori, dan game list dengan search/sort.
- Palet ungu/lavender yang ringan dan aerial, konsisten dengan identitas kategori.

### Leaderboard — EARTH
- Hero dengan terrain/tree/gem decorations dan terrain divider.
- Stat ringkasan, global/per-game switcher.
- Podium top-three dengan trophy/medal, lalu tabel ranking yang mudah dibaca.
- Baris viewer di-highlight; peringkat 1/2/3 dibedakan tanpa mengorbankan kontras.

### Profile, History, Statistics — LIGHT
- Personal identity dashboard: avatar, nickname, player ID, join date.
- Tab Profile Overview / Game History.
- Stat cards, recent runs table, full history table.
- Sun/spark/beam decorations, warm golden gradient, dan achievement accent.
- Guest onboarding memakai LIGHT theme.

### 404 dan Auth
- 404 memakai surface, badge, kode besar, dan CTA kembali.
- Admin login/setup tetap bersih dan fungsional; hanya logo pixel dan aksen tipografi halus.

## 9. Admin Visual Treatment

Admin tidak menggunakan elemental theme publik.

- Layout admin memakai `views/layouts/admin.php` dan palette netral terang dari `:root`.
- Struktur sidebar, topbar, tabel, form, dan modal tetap dipertahankan.
- Hanya logo mark pixel dan aksen label tipografi yang diperbarui agar konsisten dengan Playground.
- Kontras, keterbacaan, dan efisiensi operasional menjadi prioritas.

## 10. Animation System

### CSS
- Hover/press pada button, chip, card, dan link.
- Pixel frame, scanline, floating sprite, twinkle, drift, dan particle rise.
- Input focus transition dan modal fade/scale.
- Alert entrance halus (`pg-alert-enter`, fade + translateY 220ms) agar feedback penting terbaca tanpa layout shift.
- Admin detail reveal saat `<details>` dibuka (`pg-admin-detail-reveal`, transform/opacity 160ms dengan `--ease-standard`).
- Semua animasi dekoratif dan entrance dimatikan/dipersingkat pada `prefers-reduced-motion` (durasi efektif 0.01ms, scroll otomatis).

### GSAP
- Hero entrance bertahap: badge, headline, copy, CTA, meta, visual.
- Scroll reveal untuk section header dan CTA banner.
- Staggered entrance untuk featured cards, popular cards, category cards, stat cards, dan podium.
- Pointer tilt halus pada controller crest (desktop, hover-capable).
- `ScrollTrigger.refresh()` setelah load untuk akurasi posisi.
- Elemen diberi guard `data-pg-motion-bound` agar tidak dianimasikan ganda saat `initPageMotion()` dipanggil dari app dan page script.

### Prinsip
- Utamakan `transform` dan `opacity`.
- Tidak ada animasi layout yang mahal.
- Tidak ada loop tak terbatas pada elemen konten utama.
- Tidak mengubah animasi gameplay di dalam game module.
- Saat reduced motion aktif, konten langsung tampil tanpa opacity/transform awal.

## 11. Responsive Design

Breakpoint utama mengikuti token dan media query yang ada.

| Viewport | Fokus |
|---|---|
| 1440×1000 | Desktop penuh, hero asimetris, grid 3–4 kolom |
| 1366×768 | Laptop, spacing dan tinggi hero disesuaikan |
| 820×1180 | Tablet, dekorasi dikurangi, grid 2 kolom, mobile nav |
| 390×844 | Mobile, satu kolom, touch target ≥44px |
| 320×568 | Small mobile, tipografi dan chip membungkus tanpa overflow |

Aturan:
- `scrollWidth` tidak boleh melebihi `innerWidth`.
- Dekorasi absolute tidak boleh menutupi konten atau menyebabkan overflow.
- Gambar memiliki dimensi eksplisit dan `loading="lazy"` bila sesuai.
- Tabel leaderboard/history berubah menjadi layout stacked pada mobile.
- Navbar mobile dapat dibuka/ditutup dengan keyboard dan tombol 44px.

## 12. Accessibility

- Kontras teks body minimal mengikuti WCAG AA pada surface theme.
- Skip link tersedia dan terlihat saat fokus.
- `:focus-visible` outline 3px pada semua elemen interaktif.
- Tombol memiliki label teks atau `aria-label`.
- Modal memakai `role="dialog"`, `aria-modal`, focus management, dan Escape.
- Status aktif navigasi memakai `aria-current="page"`.
- Dekorasi memakai `aria-hidden="true"` dan tidak dapat difokuskan.
- `prefers-reduced-motion` menonaktifkan glitch, float, twinkle, drift, particle, dan durasi transisi.
- Bahasa dan konten tetap terbaca tanpa JavaScript/animasi.

## 13. Performance Guidelines

- Font dan library dipatok secara lokal; tanpa CDN.
- Gambar game memakai WebP yang sudah ada.
- Animasi dekoratif memakai transform/opacity dan jumlah sprite dibatasi.
- Sprite dekorasi berat disembunyikan pada mobile.
- Tidak ada library baru untuk redesign.
- Gameplay tetap mendapat prioritas resource; animasi UI berhenti atau tidak berjalan di dalam canvas game.

## 14. Design Consistency

Seluruh halaman publik berbagi:
- Satu navbar dan footer.
- Satu sistem token dan komponen.
- Satu bahasa tipografi pixel + Inter.
- Satu pola animasi dan aksesibilitas.
- Lima theme yang berbeda secara warna, dekorasi, dan kepribadian, tetapi tetap dikenali sebagai Playground.

Tujuan akhir: Playground terasa sebagai satu platform pixel-arcade premium dengan lima realm yang jelas, bukan kumpulan halaman dengan style terpisah.
