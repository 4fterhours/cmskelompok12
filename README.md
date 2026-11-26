# Edukasi Hukum — Platform Edukasi & Analisis Kasus Hukum

> Nama kerja proyek. Nama final platform: **TBD** (lihat `docs/PROJECT_BRIEF.md`).

## Gambaran Umum

Platform web berbasis **WordPress** untuk edukasi hukum masyarakat Indonesia:
membedah kasus-kasus hukum nyata, menyajikan materi belajar dari kasus, media
edukasi (video/foto/infografis), ruang diskusi & agenda kegiatan, serta kanal
pengiriman kasus dari pengguna.

Saat ini proyek telah menyelesaikan **Fase 0 (persiapan & fondasi)** — backup
terverifikasi, Git terinisialisasi, sistem handoff terpasang. Langkah berikutnya:
Fase 1 (tema kustom & design system) — lihat `docs/DEVELOPMENT_ROADMAP.md`.
Status sesi terakhir: `docs/SESSION_HANDOFF.md`.

Migrasi konten 6 Media Edukasi + 11 Kasus + 16 Post dari situs sumber memakai
alat sekali-pakai di `tools/migration/` (dry-run default, tanpa WP-CLI):
`docs/PANDUAN_MIGRASI_WPRESS.md`.

## Tujuan

1. Menyediakan arsip dan analisis kasus hukum yang mudah dipahami awam.
2. Menjadi sumber belajar hukum praktis (artikel, panduan, glosarium).
3. Memfasilitasi diskusi publik dan agenda kegiatan hukum.
4. Membuka kanal pengiriman kasus dari masyarakat untuk dibedah.

## Teknologi

| Komponen | Nilai (terverifikasi) |
|---|---|
| CMS | WordPress 7.1.4 |
| Server | Apache (XAMPP), Windows |
| PHP | 8.1.25 |
| Database | MariaDB 10.4.32 (XAMPP), DB `cms`, prefix `wp_` |
| Timezone situs | UTC+8 (setara WITA/Asia-Makassar) |
| Tema aktif | Variations (block theme FSE, v4.4.1) — pihak ketiga |
| Plugin aktif | All-in-One WP Migration |
| Plugin nonaktif | Akismet, Hello Dolly |
| Permalink | `/blog/%year%/%monthnum%/%day%/%postname%/` |

## Cara Menjalankan

1. Pastikan **Apache** dan **MySQL** berjalan di XAMPP Control Panel.
2. Buka `http://localhost/cms` di browser.
3. Dashboard admin: `http://localhost/cms/wp-admin` (user: `cms`, peran Administrator).
4. Database dikelola via phpMyAdmin: `http://localhost/phpmyadmin` (DB: `cms`).

## Struktur Dokumentasi

| Dokumen | Isi |
|---|---|
| `AGENTS.md` | Instruksi permanen untuk AI coding agent |
| `docs/PROJECT_BRIEF.md` | Visi, tujuan, target pengguna, konsep |
| `docs/SITE_BLUEPRINT.md` | Blueprint 7 menu utama |
| `docs/DESIGN_SYSTEM.md` | Panduan UI/UX, warna, tipografi, komponen |
| `docs/TECHNICAL_ARCHITECTURE.md` | Arsitektur teknis WordPress |
| `docs/CONTENT_MODEL.md` | Struktur data konten |
| `docs/DEVELOPMENT_ROADMAP.md` | Tahapan pengembangan & checklist |
| `docs/PANDUAN_MIGRASI_WPRESS.md` | Migrasi konten dari situs sumber (alat `tools/migration/`) |

## Batasan Penting

- Jangan mengubah core WordPress (`wp-admin`, `wp-includes`, file root, `wp-config.php`).
- Jangan mengubah tema aktif (Variations) atau plugin yang terpasang.
- Pengembangan dilakukan lewat tema/plugin kustom baru sesuai roadmap.
- Detail lengkap: lihat `AGENTS.md` bagian 3.
