# Design System — Edukasi Hukum

> Panduan UI/UX untuk tema kustom `edukasi-hukum` (block theme FSE).
> **Status Fase 1: tokens & komponen inti TERIMPLEMENTASI** di
> `wp-content/themes/edukasi-hukum/theme.json` + `assets/css/eh-styles.css`.
> Sumber desain aktual: theme.json (palet/font/spacing) & CSS (komponen).

## 1. Prinsip Desain

1. **Tenang & terpercaya:** nuansa formal-hangat; hukum terasa dekat, bukan menakutkan.
2. **Keterbacaan di atas segalanya:** teks panjang (bedah kasus) harus nyaman dibaca lama.
3. **Struktur konsisten:** setiap kasus punya pola visual sama (kronologi → dasar
   hukum → putusan → analisis → pelajaran).
4. **Ringan:** tanpa animasi berat; transisi halus ≤ 200ms; vanilla JS.

## 2. Palet Warna (TERKUNCI — Fase 1, terimplementasi di theme.json)

| Token (slug theme.json) | Peran | Hex |
|---|---|---|
| `navy-primary` | Warna utama (header, tombol, panel hero, footer) | `#142B4C` |
| `navy-light` | Hover/gradasi navy | `#2A4A7B` |
| `gold` | Aksen (garis section, angka, tombol sekunder) | `#C8963E` |
| `gold-light` | Tint badge/label demo | `#F5EAD3` |
| `paper` | Latar halaman (warm off-white) | `#FAF8F4` |
| `surface` | Latar kartu/panel | `#FFFFFF` |
| `ink` | Teks utama | `#1E2A38` |
| `ink-muted` | Teks sekunder | `#5D6873` |
| `line` | Border/batas kartu | `#E5E1D8` |
| `success` / `warning` / `danger` | Status | `#2F7D4F` / `#C77E1E` / `#B3261E` |

Aturan: kontras teks minimal WCAG AA (4.5:1 untuk teks normal). Maksimal 1 warna
aksen per komponen. Tidak ada `!important` kecuali override pihak ketiga terdokumentasi.

## 3. Tipografi (TERKUNCI — Fase 1, tanpa dependensi eksternal)

| Item | Implementasi |
|---|---|
| Font heading | Serif editorial: `Georgia, Cambria, 'Times New Roman', serif` |
| Font body | System stack: `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif` |
| Keputusan | Google Fonts **dibatalkan** demi zero-dependency (karakter editorial tetap tercapai via serif) |
| Skala ukuran | 14 / 16 / 18 / 20 / 24 / 32 / 40 / 48 px (rem-based di theme.json) |
| Line-height | Body 1.7; heading 1.25 |
| Panjang baris | Maks ~70–75 karakter untuk artikel/kasus (contentSize 720px) |

## 4. Spacing & Layout

- **Spacing scale:** 4 / 8 / 12 / 16 / 24 / 32 / 48 / 64 / 96 px (kelipatan 4).
- **Container:** wideSize 1200px; konten baca (artikel/kasus) contentSize 720px.
- **Grid kartu:** 3 kolom desktop, 2 kolom ≤1024px, 1 kolom ≤640px.
- **Radius:** kartu 8px, tombol 6px, badge pill.
- **Shadow:** satu level lembut untuk kartu (`0 2px 8px rgba(0,0,0,.08)`).

## 5. Breakpoints Responsif

| Breakpoint | Lebar | Perilaku |
|---|---|---|
| Mobile | ≤ 640px | 1 kolom, nav wrap ke beberapa baris, kartu stack |
| Tablet | 641–1024px | 2 kolom kartu, sidebar turun ke bawah, nav 1 baris scrollable |
| Desktop | > 1024px | 3 kolom, nav penuh + CTA, container 1200px |

Wajib diuji di 375px, 768px, 1280px (lihat `AGENTS.md` § 5).

## 6. Komponen Inti (TERIMPLEMENTASI — prefix `eh-` di eh-styles.css)

| Class | Komponen | Status |
|---|---|---|
| `.eh-header` / `.eh-nav` / `.eh-header-cta` | Header sticky + navigasi + CTA (link via `home_url()`) | ✅ |
| `.eh-footer*` | Footer navy 4 kolom + disclaimer | ✅ |
| `.eh-card` (+ `--post`, `--media`) | Kartu kasus/artikel/media (hover lift) | ✅ |
| `.eh-badge` | Pill bidang hukum / label "Contoh" (gold-light) | ✅ |
| `.eh-storyline` | Baris "Kronologi → Dasar Hukum → Putusan → Pelajaran" | ✅ |
| `.eh-num` | Angka urut besar serif gold (ranking/section) | ✅ |
| `.eh-grid` | Grid kartu 3→2→1 responsif | ✅ |
| `.eh-hero` (+ panel) | Panel navy gradient + garis gold + CTA | ✅ |
| `.eh-media-card` | Thumbnail 16:9 CSS-only (play/dokumen/chart) | ✅ |
| `.eh-section` | Spacing vertikal section konsisten | ✅ |
| Skip-link + `:focus-visible` | Aksesibilitas (gold 3px, `prefers-reduced-motion` dihormati) | ✅ |
| Tombol primary/outline | navy / outline gold (fallback CSS agar konsisten) | ✅ |
| `.eh-query-list` | Query loop daftar post (index/archive) | ✅ |
| `.eh-demo-fields*` | Formulir contoh nonaktif dengan field dan label berjarak; bukan form produksi | 🔄 demo |
| `.eh-case-hero*` | Hero Bedah Kasus dua kolom dengan visual berkas perkara CSS-only | ✅ |
| `.eh-case-explorer*` | Filter bidang/status, pencarian, sorotan, kartu dinamis, pagination | ✅ |
| `.eh-case-guide*` | Panduan editorial lima tahap membaca kasus | ✅ |
| `.eh-poll-options` / `.eh-poll-option` / `.eh-poll-submit` | Radio dan tombol polling demonstrasi, status inline; pilihan hanya tersimpan di browser | 🔄 demo lokal |
| `.eh-infographic*` | Alur empat langkah berbasis blok native, responsif 4→2→1 pada 1024/640 | 🔄 demo |
| Pagination, breadcrumb, form produksi, widget polling aktif, kartu agenda dinamis | Fase 3+ | ☐ |

## 7. Navigasi

- **Utama:** 6 menu publik (lihat `docs/SITE_BLUEPRINT.md`), urutan tetap.
- **Mobile:** hamburger → drawer slide; tutup dengan tombol X, klik luar, Esc.
- **Aksesibilitas:** skip-link ke konten, focus visible jelas, urutan tab logis,
  `aria-expanded` pada toggle, alt text semua gambar.

## 8. Motion & Feedback

- Transisi warna/opacity 150–200ms ease-out; tanpa parallax/scroll-jacking.
- Feedback form: loading state tombol, pesan sukses/gagal inline (bukan alert).
- Skeleton/placeholder saat loading daftar (jika ada lazy load).

### Modul Bedah Kasus V2

- Sumber data: CPT `kasus` berstatus `publish`; taxonomy `bidang_hukum` dan
  `status_kasus` dipakai langsung dari WordPress.
- Penjelajah kasus dirender server-side agar tetap memiliki konten awal dan
  fallback GET. JavaScript meningkatkan filter/pencarian melalui REST API.
- Kasus terbaru pada halaman pertama dipromosikan sebagai “Sorotan terbaru”;
  ini bukan flag editorial/manual. Featured image memakai gambar unggulan post;
  jika tidak ada, tampil visual berkas CSS-only.
- Filter tahun perkara ditunda sampai metadata `eh_tahun` tersedia secara
  konsisten. Tanggal publikasi tidak dipakai sebagai pengganti tahun perkara.
- CSS khusus penjelajah dan detail kasus berada di `assets/css/eh-bedah-kasus.css`;
  stylesheet dimuat pada halaman Bedah Kasus dan single CPT `kasus`. JavaScript
  `assets/js/eh-bedah-kasus.js` hanya dimuat pada halaman penjelajah.
- Filter bidang memakai tautan dengan `aria-current`; status memakai select
  native. Pencarian dan filter REST mempertahankan fallback GET server-side.

## 9. Status Desain

- [x] Prinsip, struktur, komponen inti — dirancang
- [x] Hex warna final — TERKUNCI (theme.json, Fase 1)
- [x] Font final + sumber — system + serif stack, zero-dependency (Fase 1)
- [ ] Logo & aset brand — TBD (saat ini logo berupa wordmark teks)
- [ ] Mockup halaman kunci lain (detail kasus, arsip) — TBD (Fase 3)
