---
description: Muat konteks proyek dan ringkas kondisi sebelum melanjutkan pekerjaan
---

Kamu diminta menyiapkan lanjutan pekerjaan dari sesi sebelumnya.
**Jangan melakukan perubahan file apa pun** pada tahap ini — hanya membaca,
memeriksa, dan merangkum.

## Langkah wajib (urut)

1. **Baca `AGENTS.md`** — patuhi semua hard rules di sana (batasan file, standar
   kode, prosedur pengujian).
2. **Baca dokumentasi proyek** sesuai konteks:
   - `docs/PROJECT_BRIEF.md` (visi & target)
   - `docs/DEVELOPMENT_ROADMAP.md` (fase aktif & checklist)
   - Dokumen lain (`docs/SITE_BLUEPRINT.md`, `docs/DESIGN_SYSTEM.md`,
     `docs/TECHNICAL_ARCHITECTURE.md`, `docs/CONTENT_MODEL.md`) sesuai tugas
     yang akan dilanjutkan
3. **Baca `docs/SESSION_HANDOFF.md`** — fokus pada entri riwayat TERBARU:
   pekerjaan terakhir, keputusan teknis, masalah terbuka, langkah berikutnya.
4. **Verifikasi kondisi aktual repository — jangan percaya laporan buta:**
   - `git status`, `git diff`, `git log --oneline -10`
   - Cocokkan: apakah file yang diklaim "selesai" benar-benar ada dan berisi
     perubahan yang diklaim?
   - Cek kelayakan lingkungan: Apache/MySQL aktif, `http://localhost/cms`
     merespons.
5. **Identifikasi:**
   - Pekerjaan terakhir yang benar-benar terverifikasi
   - Tugas yang belum selesai (dari handoff + checklist roadmap)
   - Apakah ada perubahan file yang belum di-commit atau tidak terduga
6. **Tampilkan ringkasan kepada pengguna** sebelum melanjutkan pekerjaan apa
   pun:
   - Fase aktif & posisi dalam roadmap
   - Status pekerjaan terakhir (terverifikasi/belum)
   - Langkah berikutnya yang disarankan (urutan)
   - Keputusan yang masih menunggu persetujuan pengguna
7. **Tunggu instruksi pengguna** — jangan mulai implementasi atau mengubah
   file secara otomatis hanya karena laporan menyebut rencana berikutnya.

## Aturan keras

- Tidak ada penulisan/edit file pada fase resume ini.
- Jika kondisi aktual BERTENTANGAN dengan `SESSION_HANDOFF.md` atau roadmap
  (file hilang, konten berbeda, git berantakan), **hentikan dan laporkan
  perbedaannya** terlebih dahulu — jangan menimpa atau "membenahi" diam-diam.
- Jangan mencantumkan password, API key, token, salt, atau rahasia lain.
- Handoff ini **manual** (dipanggil via `/resume-project`); tidak ada sistem
  otomatis. Jangan pernah mengklaim proses ini berjalan otomatis.
