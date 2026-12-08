# PLAYGROUND
## UI/UX Design Specification

**Version:** 2.0  
**Visual Direction:** Modern Gaming  
**Animation Intensity:** High  
**Catalog Layout:** Mixed

## 1. Design Philosophy

Playground harus terasa seperti platform gaming modern, bukan website katalog biasa.

Prinsip desain:
- Modern, colorful, playful, dan clean.
- Artwork game menjadi elemen visual utama.
- Animasi memperkuat interaksi, bukan mengganggu.
- Navigasi sederhana dan mudah dipahami.
- Konsisten pada desktop, tablet, dan mobile.

High animation tidak berarti semua elemen bergerak terus-menerus. Gerakan harus punya tujuan dan tetap menjaga keterbacaan.

## 2. Visual Direction

Gunakan gaya Modern Gaming dengan:
- Warna cerah dan gradient.
- Rounded cards.
- Soft shadows.
- Thumbnail game yang dominan.
- Dekorasi visual seperlunya.
- Kontras teks yang jelas.

## 3. Color System

| Token | Color | Usage |
|---|---|---|
| Primary | `#7657E8` | Primary button, links |
| Secondary | `#FFB547` | Highlight, badges |
| Accent | `#38CFA3` | Success, accent |
| Background | `#F7F7FC` | Main background |
| Surface | `#FFFFFF` | Cards |
| Text | `#202033` | Main text |
| Muted | `#77778B` | Secondary text |
| Border | `#E9E8F0` | Borders |

Gradient yang disarankan:
- Purple to violet.
- Purple to pink.
- Purple to blue.

Gunakan gradient secara terarah, terutama pada hero dan elemen unggulan.

## 4. Typography

Primary font: **Inter**.

Hierarchy:
- Hero heading: 56–72px desktop.
- Section heading: 30–40px.
- Card title: 18–22px.
- Body: 14–16px.
- Caption: 12–13px.

Gunakan font weight 400, 500, 600, dan 700 sesuai kebutuhan. Ukuran harus disesuaikan pada layar kecil.

## 5. Global Layout

### Navbar
Elemen:
- Playground logo.
- Home.
- Games.
- Categories.
- Leaderboard.
- Player nickname.
- CTA Play.

Behavior:
- Sticky navbar.
- Background berubah halus saat scroll.
- Animated hover indicator.
- Mobile navigation dengan menu toggle.

### Page Container
- Maksimum lebar konten sekitar 1280px.
- Horizontal padding responsif.
- Spacing konsisten pada semua halaman.

## 6. Homepage

### Hero Section

Headline: **PLAY. EXPLORE. REPEAT.**

Description:  
"Discover your next favorite game. Play, compete, and challenge yourself."

CTA:
- Explore Games.
- Play Now.

Visual:
- Large typography.
- Animated game artwork.
- Floating decorative objects.
- Gradient background.
- Subtle parallax.

### Featured Games
Gunakan satu atau dua game unggulan dalam showcase besar. Tampilkan thumbnail, judul, deskripsi singkat, kategori, dan CTA.

### Popular Games
Gunakan koleksi game cards yang dapat ditelusuri.

### Categories
Tampilkan kategori dengan icon atau ilustrasi.

### Leaderboard Preview
Tampilkan tiga pemain teratas dan tautan ke halaman leaderboard.

### Footer
Logo, navigasi, informasi platform, dan copyright.

## 7. Game Catalog

Gunakan **Mixed Layout**.

### Featured Showcase
- Satu featured game dengan ukuran besar.
- Thumbnail dominan.
- Deskripsi singkat.
- CTA Play Now.

### Game Grid
- 3 kolom desktop.
- 2 kolom tablet.
- 1 kolom mobile.

Setiap card:
- Thumbnail.
- Game title.
- Category.
- Short description.
- Hover interaction.
- Play indicator.

Tambahkan search, category filter, sorting, dan empty state.

## 8. Game Detail

Elemen:
- Large game thumbnail.
- Title dan description.
- Category.
- Instructions.
- Controls.
- Play button.
- Best score.
- Related games.

## 9. Game Play Interface

Halaman permainan harus fokus pada gameplay.

Elemen:
- Game title.
- Current score.
- Best score.
- Game canvas.
- Pause dan restart.
- Instructions.
- Game-over modal.

Behavior:
- Canvas menyesuaikan viewport.
- Keyboard controls untuk desktop.
- Touch controls untuk mobile jika dibutuhkan.
- Cegah scroll tidak sengaja saat bermain.
- Pause saat tab tidak aktif jika sesuai jenis game.

## 10. Player Nickname

Gunakan modal sederhana.

Headline: **Who are you, Player?**

Input placeholder: `Enter your nickname`

CTA: **Let's Play**

Tidak membutuhkan email atau password. Setelah nickname disimpan, tampilkan nama pada navbar dan halaman pemain.

## 11. Leaderboard

Elemen:
- Leaderboard heading.
- Global ranking.
- Filter per game.
- Top-three podium.
- Ranking list.
- Nickname dan score.

## 12. Player Profile

Elemen:
- Nickname.
- Total games played.
- Total score.
- Best score.
- Recent games.
- Score history.

Hindari fitur profil kompleks pada MVP.

## 13. Admin Dashboard

Gunakan dashboard sederhana:
- Sidebar.
- Top navigation.
- Overview statistics.
- Game management.
- Category management.
- Player management.
- Score management.

Utamakan keterbacaan dan efisiensi.

## 14. Animation System

Animation intensity: **HIGH**.

### Micro Interactions
- Button hover scale.
- Button press feedback.
- Card hover lift.
- Thumbnail zoom.
- Animated navigation indicator.
- Input focus transition.

### Page Animations
- Fade in.
- Slide up.
- Staggered section entrance.
- Modal scale and fade.
- Smooth content reveal.

### Hero Animations
- Floating artwork.
- Moving gradient.
- Decorative object movement.
- Subtle parallax.

### Loading Animations
- Skeleton loading.
- Animated spinner.
- Smooth content reveal.

### Timing Guidelines
- Micro-interaction: sekitar 150–250ms.
- Modal: sekitar 200–350ms.
- Section entrance: sekitar 400–700ms.
- Gunakan easing natural.
- Hindari animasi berlebihan pada teks panjang.
- Hormati `prefers-reduced-motion`.
- Hindari layout shift.

## 15. Animation Technology

- CSS transitions untuk interaksi sederhana.
- GSAP untuk hero timeline, scroll animation, stagger, dan transisi kompleks.
- JavaScript untuk interaction state.
- Phaser untuk animasi di dalam gameplay.

## 16. Responsive Design

### Desktop
- Full navigation.
- Large hero.
- Three-column catalog.
- Rich animation.

### Tablet
- Compact navigation.
- Two-column catalog.
- Kurangi dekorasi yang tidak penting.

### Mobile
- Mobile navigation.
- One-column catalog.
- Touch-friendly controls.
- Optimized image sizes.
- Kurangi animasi berat bila diperlukan.

## 17. Accessibility

- Kontras teks cukup.
- Interactive elements memiliki focus state.
- Tombol memiliki label jelas.
- Form memiliki label.
- Animasi menghormati `prefers-reduced-motion`.
- Kontrol game mudah digunakan.

## 18. Performance Guidelines

- Gunakan WebP bila sesuai.
- Gunakan sprite sheets untuk aset game.
- Lazy load gambar.
- Hindari library yang tidak diperlukan.
- Utamakan `transform` dan `opacity` untuk animasi.
- Hindari animasi layout yang mahal.
- Gameplay harus mendapat prioritas resource.

## 19. Design Consistency

Seluruh halaman menggunakan color tokens, typography, spacing, border radius, button styles, dan animation principles yang konsisten.

Tujuan akhir: Playground terasa sebagai satu produk gaming yang utuh, bukan kumpulan game yang ditempelkan ke website.
