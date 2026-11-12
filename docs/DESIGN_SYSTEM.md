# Design System — Edukasi Hukum

> Panduan UI/UX untuk tema kustom yang akan dibangun. Nilai final (font, warna
> persis) ditandai **TBD** dan wajib dikunci sebelum Fase 2 (lihat roadmap).

## 1. Prinsip Desain

1. **Tenang & terpercaya:** nuansa formal-hangat; hukum terasa dekat, bukan menakutkan.
2. **Keterbacaan di atas segalanya:** teks panjang (bedah kasus) harus nyaman dibaca lama.
3. **Struktur konsisten:** setiap kasus punya pola visual sama (kronologi → dasar
   hukum → putusan → analisis → pelajaran).
4. **Ringan:** tanpa animasi berat; transisi halus ≤ 200ms; vanilla JS.

## 2. Palet Warna

| Token | Peran | Nilai | Status |
|---|---|---|---|
| `--eh-primary` | Warna utama (header, CTA, link) | Biru tua/navy | TBD (hex final) |
| `--eh-secondary` | Aksen (highlight, badge) | Emas/amber | TBD (hex final) |
| `--eh-bg` | Latar halaman | Putih/abu sangat muda | TBD |
| `--eh-surface` | Latar kartu/panel | Putih | TBD |
| `--eh-text` | Teks utama | Abu gelap/near-black | TBD |
| `--eh-text-muted` | Teks sekunder | Abu sedang | TBD |
| `--eh-success` / `--eh-warning` / `--eh-danger` | Status (terbit/draft/ditolak) | Hijau/kuning/merah | TBD |

Aturan: kontras teks minimal WCAG AA (4.5:1 untuk teks normal). Maksimal 1 warna
aksen per komponen. Tidak ada `!important` kecuali override pihak ketiga terdokumentasi.

## 3. Tipografi

| Item | Rencana | Status |
|---|---|---|
| Font heading | Sans-serif modern (kandidat: Inter/Plus Jakarta Sans) | TBD |
| Font body | Sans-serif sama dengan heading (1 keluarga font) | TBD |
| Skala ukuran | 12 / 14 / 16 / 18 / 20 / 24 / 32 / 40 / 48 px (rem-based) | usulan |
| Line-height | Body 1.7; heading 1.25 | usulan |
| Panjang baris | Maks ~70–75 karakter untuk artikel/kasus | usulan |

## 4. Spacing & Layout

- **Spacing scale:** 4 / 8 / 12 / 16 / 24 / 32 / 48 / 64 / 96 px (kelipatan 4).
- **Container:** max-width 1200px; konten baca (artikel/kasus) max-width ~720px.
- **Grid kartu:** 3 kolom desktop, 2 tablet, 1 mobile.
- **Radius:** kartu 8px, tombol 6px, badge pill.
- **Shadow:** satu level lembut untuk kartu (`0 2px 8px rgba(0,0,0,.08)`).

## 5. Breakpoints Responsif

| Breakpoint | Lebar | Perilaku |
|---|---|---|
| Mobile | < 768px | 1 kolom, menu hamburger, kartu stack |
| Tablet | 768–1279px | 2 kolom kartu, sidebar turun ke bawah |
| Desktop | ≥ 1280px | 3 kolom, sidebar kanan, navigasi penuh |

Wajib diuji di 375px, 768px, 1280px (lihat `AGENTS.md` § 5).

## 6. Komponen Inti

| Komponen | Catatan |
|---|---|
| Header + navigasi | Sticky, logo kiri, menu kanan, CTA "Kirim Kasus" |
| Kartu kasus/artikel | Thumbnail 16:9, badge bidang hukum, judul, ringkasan, meta tanggal |
| Tombol | Primary (solid), Secondary (outline), Ghost (teks); state hover/focus/disabled |
| Badge/chip | Bidang hukum, status kasus, jenis media |
| Form field | Label di atas, pesan error inline merah, state valid |
| Timeline kronologi | Vertikal, titik + garis, dipakai di halaman kasus |
| Blockquote dasar hukum | Panel berlatar lembut + sumber pasal |
| Widget polling | Opsi radio + tombol vote + hasil bar horizontal |
| Kartu agenda | Tanggal besar, judul, lokasi, status |
| Pagination | Angka + prev/next |
| Breadcrumb | Beranda › Bedah Kasus › [Judul] |
| Footer | 3–4 kolom: tentang, menu, kontak, disclaimer |

Semua komponen memakai prefix class `eh-` (mis. `eh-card`, `eh-btn--primary`).

## 7. Navigasi

- **Utama:** 6 menu publik (lihat `docs/SITE_BLUEPRINT.md`), urutan tetap.
- **Mobile:** hamburger → drawer slide; tutup dengan tombol X, klik luar, Esc.
- **Aksesibilitas:** skip-link ke konten, focus visible jelas, urutan tab logis,
  `aria-expanded` pada toggle, alt text semua gambar.

## 8. Motion & Feedback

- Transisi warna/opacity 150–200ms ease-out; tanpa parallax/scroll-jacking.
- Feedback form: loading state tombol, pesan sukses/gagal inline (bukan alert).
- Skeleton/placeholder saat loading daftar (jika ada lazy load).

## 9. Status Desain

- [x] Prinsip, struktur, komponen — dirancang
- [ ] Hex warna final — TBD
- [ ] Font final + sumber (Google Fonts lokal vs CDN) — TBD
- [ ] Logo & aset brand — TBD
- [ ] Mockup halaman kunci (Beranda, detail kasus) — TBD
