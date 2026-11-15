# Design System — Edukasi Hukum (FigCraft)

> **Urutan sumber desain:** `docs/design-handoff/Untitled.figcraft` adalah sumber visual dan `docs/design-handoff/DESIGN_HANDOFF.md` adalah spesifikasi tertulis. Dokumen ini diperbarui 2026-11-12 untuk mengganti palet dan tipografi Fase 1 yang lama. Target implementasi adalah block theme FSE `wp-content/themes/edukasi-hukum/`, sesuai konfirmasi pengguna; catatan lama mengenai Variations, navy, Georgia, dan system font tidak berlaku untuk redesign ini.
>
> Status: fondasi FigCraft dan presentasi bersama diterapkan di tema FSE yang sudah ada. Validasi render WordPress/XAMPP dan browser masih menunggu akses ke lingkungan lokal.

## 1. Arah visual

Editorial hitam / Swiss Modernism: minimal, akademis, berpusat pada tipografi. Gunakan ruang kosong yang lega, garis pemisah tegas, dekorasi seminimal mungkin, serta hindari sudut bulat dan bayangan yang tidak diperlukan. Sajikan konten secara dinamis melalui Query WordPress, CPT, dan taksonomi yang sudah ada. Teks contoh di FigCraft adalah referensi tata letak, bukan konten produksi.

## 2. Token warna

| Token CSS / theme.json | Hex | Penggunaan |
|---|---|---|
| `bg` | `#080808` | Latar halaman |
| `bg-secondary` | `#101010` | Latar bagian selang-seling |
| `surface` | `#171717` | Permukaan kartu dan kolom formulir |
| `text` | `#F5F5F5` | Teks utama |
| `text-secondary` | `#A3A3A3` | Teks sekunder |
| `text-muted` | `#737373` | Metadata |
| `border` | `#292929` | Garis dan pemisah |
| `gold` | `#B99555` | Aksen terbatas |
| `error` | `#B4574E` | Pesan galat formulir |
| `success` | `#7D9471` | Konfirmasi formulir |

Warna netral tambahan hanya digunakan bila komponen FigCraft memang memerlukannya. Jangan mengembalikan palet navy/paper yang lama.

## 3. Tipografi

| Gaya | Font | Ketebalan/gaya | Ukuran | Tinggi baris | Jarak huruf |
|---|---|---|---:|---:|---:|
| Display | Newsreader | Regular | 76 px | 78 px | -1.5 px |
| H1 | Newsreader | Regular | 56 px | 62 px | -1 px |
| H2 | Newsreader | Regular | 38 px | 46 px | -0.5 px |
| H3 | Newsreader | Regular | 28 px | 38 px | 0 |
| H4 | Newsreader | Regular | 22 px | 30 px | 0 |
| Lead | Plus Jakarta Sans | Regular | 18 px | 31 px | 0 |
| Body | Plus Jakarta Sans | Regular | 16 px | 28 px | 0 |
| Meta | Plus Jakarta Sans | Medium, huruf kapital | 11 px | 16 px | 1.8 px |
| Kutipan | Newsreader | Italic | 26 px | 38 px | 0 |

Font di-host secara lokal di `assets/fonts/` (sertakan lisensi OFL). Font dimuat dari `assets/css/eh-styles.css` dengan `font-display: swap`; tidak memerlukan layanan eksternal. Font fallback hanya digunakan bila font utama tidak tersedia.

## 4. Spacing dan grid

Skala spacing dalam piksel: `4, 8, 12, 16, 24, 32, 48, 64, 96, 128`.

| Viewport | Margin luar | Kolom | Gutter | Lebar konten |
|---|---:|---:|---:|---:|
| Desktop 1440 | 120 px | 12 | 24 px | 1200 px |
| Laptop 1024 | 64 px | 12 | 24 px | 896 px |
| Tablet 768 | 40 px | 8 | 24 px | 688 px |
| Mobile 390 | 20 px | 4 | 16 px | 350 px |

Radius dan bayangan mendekati nol. Sesuaikan grid dan padding mengikuti frame; hindari tinggi tetap dan wrapper yang hanya ditambahkan untuk dekorasi atau jarak kosmetik.

## 5. Responsivitas dan navigasi

- Di bawah 1024 px, gunakan tombol buka dan menu layar penuh dari blok Navigation WordPress; desktop menampilkan tautan dan CTA.
- Tautan navigasi aktif dibedakan melalui warna teks, bukan latar berisi.
- Daftar artikel tiga kolom berubah menjadi dua kolom di tablet dan satu di ponsel.
- Formulir berubah dari dua kolom menjadi satu; tombol kirim memenuhi lebar layar ponsel.
- Ukuran Display/H1 diturunkan pada ponsel. Teks isi tetap terbaca; area baca panjang dibatasi lebarnya.
- Beranda memiliki frame desktop, tablet, dan ponsel. Detail artikel dan Kontak memiliki frame desktop/ponsel. Halaman lain memakai aturan grid responsif untuk ukuran di antaranya; jangan mengklaim tersedia frame ponsel yang tidak ada.

## 6. Komponen WordPress/FSE

| Bagian | Implementasi |
|---|---|
| Header/footer situs | Template part yang ada dan pattern `header-bar` / `footer-columns` |
| Hero dan bagian halaman | Pattern yang ada, tata letak blok, dan CSS `eh-*` |
| Daftar artikel | `core/query` untuk `post`; tiga terbaru di beranda dan sembilan per halaman arsip |
| Bedah Kasus | Query Loop untuk CPT `kasus` dan taksonomi `bidang_hukum` yang sudah ada |
| Media/agenda | Query Loop untuk CPT `media-edukasi` / `agenda` dan taksonominya |
| Detail artikel/kasus | Blok post dinamis dan isi WordPress yang tersedia; tanpa artikel contoh statis |
| Formulir, pertanyaan, polling | Shortcode tema dan integrasi plugin/JS yang sudah ada; presentasi boleh berubah, backend tidak |
| Aksesibilitas | Skip-link, fokus keyboard, blok semantik, aturan reduced-motion |

Pertahankan awalan class `eh-`. Jangan menambahkan kasus, artikel, agenda, atau pernyataan hukum contoh sebagai teks produksi. Jangan menyamarkan status maupun batas publikasi yang berasal dari WordPress.

## 7. Status QA

Kontrol statis dan test otomatis yang tersedia dijalankan setelah perubahan. PHP CLI, WP-CLI, Composer, dan Chromium tidak tersedia di sandbox; render WordPress/XAMPP, breakpoint nyata, font, dan interaksi perlu diverifikasi di lingkungan lokal. Lihat `docs/design-handoff/DESIGN_HANDOFF.md` dan checklist `docs/PANDUAN_PRESENTASI.md`.
