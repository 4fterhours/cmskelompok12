---
description: Buat/perbarui laporan handoff sesi di docs/SESSION_HANDOFF.md
---

Kamu diminta membuat atau memperbarui laporan Session Handoff di
`docs/SESSION_HANDOFF.md` untuk menjaga kesinambungan pengembangan antar sesi.

## Langkah wajib

1. **Baca konteks:** `AGENTS.md`, `docs/DEVELOPMENT_ROADMAP.md`, dan laporan
   `docs/SESSION_HANDOFF.md` yang ada (jika sudah ada).
2. **Periksa kondisi aktual proyek — jangan mengandalkan ingatan:**
   - `git status` dan `git diff` (serta `git log --oneline -10`)
   - Daftar file yang berubah pada sesi ini (yang benar-benar kamu edit/buat)
   - Kondisi WordPress: `http://localhost/cms` merespons? (HTTP check)
3. **Kumpulkan data laporan** dengan struktur berikut (perbarui file yang ada,
   jangan menimpa riwayat — tambahkan entri baru di bagian atas "Riwayat Sesi"):
   - **Fase aktif** menurut `docs/DEVELOPMENT_ROADMAP.md`
   - **Pekerjaan selesai** pada sesi ini (hanya yang TERVERIFIKASI)
   - **Pekerjaan berjalan / belum selesai** (dengan status persisnya)
   - **Keputusan teknis** yang dibuat/diubah beserta alasannya
   - **File yang berubah** (path + ringkasan perubahan)
   - **Hasil pengujian** (perintah yang dijalankan + hasil aktual)
   - **Masalah/blokir** yang terbuka
   - **Langkah berikutnya** untuk sesi berikutnya

## Aturan keras

- **Tidak boleh mengklaim pekerjaan selesai tanpa verifikasi aktual** — jika
  belum diuji, tulis statusnya apa adanya (mis. "ditulis, belum diuji").
- **Tidak boleh mencantumkan password, API key, token, salt, atau informasi
  rahasia** — termasuk isi `wp-config.php`.
- Laporan harus bisa dibaca oleh agent baru yang belum tahu apa pun tentang
  sesi ini; tulis seolah pembaca baru mulai dari nol.
- Jangan mengubah file lain selain `docs/SESSION_HANDOFF.md` kecuali kamu
  menemukan inkonsistensi dokumentasi — laporkan, jangan ubah diam-diam.
- Handoff ini **manual** (dipanggil via `/handoff`); tidak ada sistem otomatis
  yang memanggilnya. Jangan pernah mengklaim handoff berjalan otomatis.

## Format entri riwayat

```markdown
## Sesi YYYY-MM-DD HH:MM — <judul singkat>
- **Fase aktif:** <fase & status>
- **Selesai (terverifikasi):** <daftar>
- **Belum selesai / berjalan:** <daftar + status>
- **Keputusan teknis:** <daftar + alasan>
- **File berubah:** <path + ringkasan>
- **Pengujian:** <perintah + hasil>
- **Masalah terbuka:** <daftar>
- **Langkah berikutnya:** <daftar prioritas>
```

Setelah selesai menulis laporan, tampilkan ringkasan 5–10 baris ke pengguna dan
saratkan menjalankan `/resume-project` pada sesi berikutnya.
