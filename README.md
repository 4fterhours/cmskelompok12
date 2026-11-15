# Edukasi Hukum — Platform Edukasi & Analisis Kasus Hukum

> Nama kerja proyek. Nama final platform: **TBD** (lihat `docs/PROJECT_BRIEF.md`).

## Gambaran Umum

Platform web berbasis **WordPress** untuk edukasi hukum masyarakat Indonesia:
membedah kasus-kasus hukum nyata, menyajikan materi belajar dari kasus, media
edukasi (video/foto/infografis), ruang diskusi & agenda kegiatan, serta kanal
pengiriman kasus dari pengguna.

Fondasi proyek dan tema FSE kustom `edukasi-hukum` sudah tersedia. Implementasi FigCraft saat ini memperbarui presentasi tema tersebut; status tahap dan uji yang belum dilakukan tercatat di `docs/DEVELOPMENT_ROADMAP.md`.
Status sesi terakhir: `docs/SESSION_HANDOFF.md`.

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
| Tema target | `edukasi-hukum` — block theme FSE, mengikuti FigCraft handoff |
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

## Batasan Penting

- Jangan mengubah core WordPress (`wp-admin`, `wp-includes`, file root, `wp-config.php`).
- Redesign FigCraft dilakukan pada `wp-content/themes/edukasi-hukum/`; Variations tetap tidak disentuh.
- Jangan mengubah plugin/backend yang sudah ada; pengembangan presentasi dilakukan di tema FSE.
- Detail lengkap: lihat `AGENTS.md` bagian 3.
