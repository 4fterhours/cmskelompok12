# Project Brief — Edukasi Hukum

> Status: dokumen perencanaan. Nama final platform: **TBD**. Nama kerja: "Edukasi Hukum".

## 1. Visi

Menjadi platform edukasi hukum berbahasa Indonesia yang membuat hukum mudah
dipahami masyarakat awam — melalui bedah kasus nyata, materi belajar praktis,
dan ruang diskusi yang sehat.

## 2. Misi

- Menerjemahkan kasus hukum yang rumit menjadi narasi yang mudah diikuti:
  kronologi → dasar hukum → putusan → analisis → pelajaran.
- Menyediakan materi belajar (artikel, panduan, glosarium) yang berbasis kasus.
- Menghubungkan masyarakat dengan agenda kegiatan hukum dan diskusi publik.
- Membuka kanal pengiriman kasus agar masyarakat bisa berkontribusi.

## 3. Tujuan Terukur (awal, dapat disesuaikan)

| Tujuan | Indikator awal |
|---|---|
| Konten kasus | Minimal 10 bedah kasus lengkap saat peluncuran |
| Konten edukasi | Minimal 15 artikel edukasi + 1 glosarium |
| Interaksi | Fitur komentar & polling aktif di halaman kasus |
| Kanal masuk | Form "Kirim Kasus" berfungsi dan tervalidasi |

## 4. Identitas Platform

| Item | Status |
|---|---|
| Nama final | TBD |
| Tagline | TBD |
| Logo | TBD |
| Domain/branding | TBD (lokal: `http://localhost/cms`) |
| Bahasa konten | Indonesia |

## 5. Target Pengguna

1. **Masyarakat awam** — ingin memahami kasus hukum yang sedang hangat atau
   relevan dengan kehidupannya (pernikahan, waris, kerja, tanah, pidana ringan).
2. **Mahasiswa hukum** — butuh referensi analisis kasus dan materi belajar.
3. **Praktisi/pengajar** — butuh bahan diskusi dan studi kasus terstruktur.
4. **Pemilik kasus** — ingin mengusulkan kasusnya untuk dibedah (anonim/tidak).

## 6. Konsep Website

- **Berbasis kasus:** semua konten edukasi berangkat dari kasus nyata.
- **Struktur bedah konsisten:** setiap kasus punya format sama (lihat
  `docs/CONTENT_MODEL.md` § Kasus Hukum) agar pembaca terbiasa.
- **Dua jalur belajar:** membaca bedah kasus (mendalam) dan belajar dari kasus
  (ringkas, panduan praktis).
- **Partisipatif:** komentar, polling, diskusi, dan kirim kasus.
- **Ringan & cepat:** vanilla JS, tanpa framework berat, optimasi aset.

## 7. Ruang Lingkup

- **In scope:** 7 menu utama (lihat `docs/SITE_BLUEPRINT.md`), CPT & taxonomy
  kustom, form usulan kasus, polling, komentar, agenda.
- **Out of scope (saat ini):** e-commerce, keanggotaan berbayar, aplikasi mobile,
  multi-bahasa, integrasi API eksternal berbayar.

## 8. Risiko & Asumsi

| Item | Catatan |
|---|---|
| Tabel multisite di DB | Ada tabel `wp_blogs`/`wp_sitemeta` padahal `MULTISITE` tidak didefinisikan di wp-config — **keputusan Fase 0: dibiarkan utuh, jangan dihapus** |
| Tema target FigCraft | `edukasi-hukum` (block theme FSE). Brief redesign yang dikonfirmasi mengesampingkan catatan lama Variations sebagai target visual; Variations tidak disentuh. |
| Konten demo | 34 post + 8 halaman demo tersisa — **keputusan Fase 0: dibiarkan**, hati-hati konflik slug saat membuat halaman baru |
| Legalitas konten | Bedah kasus harus anonimisasi data pribadi; disclaimer "bukan nasihat hukum" wajib |
