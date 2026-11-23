# Site Blueprint — 7 Menu Utama

> Rancangan halaman. Semua nama menu/label masih dapat disesuaikan saat implementasi.
> Struktur data yang dirujuk di sini didefinisikan di `docs/CONTENT_MODEL.md`.

## Peta Navigasi Utama

```
Beranda | Bedah Kasus | Belajar dari Kasus | Media | Diskusi & Agenda | Kontak & Kirim Kasus
```

Menu ke-7 (Admin/CMS) tidak tampil di navigasi publik — diakses via `/wp-admin`.

---

## 1. Beranda

**Tujuan:** memperkenalkan platform dalam 5 detik, mengarahkan pengunjung ke
konten kasus terbaru/unggulan, dan menawarkan CTA utama (kirim kasus).

**Subfitur:**
- Hero: judul platform + tagline + 2 CTA ("Jelajahi Bedah Kasus", "Kirim Kasus").
- Kasus unggulan: 1–3 kasus terpilih (featured) dengan kartu ringkas.
- Kasus terbaru: grid 6 kasus terbit terakhir.
- Kategori bidang hukum: chip/link ke arsip per `bidang_hukum`.
- Sorotan edukasi: 3 artikel "Belajar dari Kasus" terbaru.
- Agenda terdekat: 2–3 agenda mendatang.
- Polling aktif: widget polling yang sedang berjalan.
- Strip "Tentang singkat" + link ke Kontak.

**Konten utama:** kartu kasus (judul, bidang hukum, ringkasan 1 kalimat, tanggal,
gambar), kartu artikel, kartu agenda, widget polling.

**Kebutuhan aset:** logo, ilustrasi/hero image, gambar thumbnail kasus & artikel
(dari featured image), ikon kategori.

---

## 2. Bedah Kasus

**Tujuan:** arsip dan halaman detail analisis kasus hukum — inti platform.

**Subfitur:**
- Halaman Bedah Kasus memakai data CPT `kasus` yang berstatus Published,
  dengan hero editorial dua kolom, satu sorotan terbaru, kartu kasus dinamis,
  filter taxonomy `bidang_hukum` dan `status_kasus`, pencarian kata kunci, serta
  pagination. Filter ditingkatkan dengan REST API tanpa reload; form GET tetap
  menjadi fallback bila JavaScript atau REST API tidak tersedia.
- Kartu menampilkan judul, ringkasan, tanggal publikasi, gambar unggulan bila
  tersedia, serta label bidang/status. Kartu pertama pada halaman pertama
  menjadi sorotan terbaru; bukan penanda unggulan editorial manual.
- Tautan bidang hukum dari Beranda, footer, dan halaman Belajar diarahkan ke
  filter Bedah Kasus yang sesuai atau ke bagian panduan membaca kasus.
- Template `single-kasus.html` menyediakan header metadata, gambar unggulan,
  kolom konten utama, sidebar status/alur baca, dan disclaimer edukasi.
- Filter tahun perkara belum diaktifkan: metadata `eh_tahun` belum diregistrasi
  sebagai field publik yang dapat dipakai oleh antarmuka; jangan menyamakan
  tahun perkara dengan tanggal publikasi.
- Halaman detail kasus dengan struktur tetap:
  1. Ringkasan kasus (siapa, apa, di mana)
  2. Kronologi peristiwa
  3. Dasar hukum (pasal/undang-undang yang relevan)
  4. Proses & putusan
  5. Analisis (poin pembelajaran)
  6. Pelajaran praktis untuk pembaca
- Sidebar kasus: metadata (bidang hukum, instansi, tahun, status), kasus
  terkait (satu `bidang_hukum`), CTA kirim kasus.
- Komentar di bawah kasus (dengan moderasi).
- Link polling terkait topik kasus (jika ada).
- Disclaimer: "Konten ini bukan nasihat hukum."

**Konten utama:** konten CPT `kasus` (lihat `docs/CONTENT_MODEL.md`), gambar
kasus, daftar pasal/rujukan.

**Kebutuhan aset:** gambar/ilustrasi per kasus, ikon filter, ikon status.

---

## 3. Belajar dari Kasus

**Tujuan:** materi edukasi ringkas dan panduan praktis yang diturunkan dari kasus.

**Subfitur:**
- Arsip artikel edukasi (CPT `post` bawaan) dengan kategori `topik`.
- Artikel unggulan/terbaru di atas.
- Panduan praktis: artikel berformat langkah ("cara" / checklist).
- Glosarium istilah hukum: halaman/hub daftar istilah A–Z (halaman statis +
  entri terstruktur).
- Setiap artikel menautkan ke kasus sumber (relasi ke CPT `kasus`).

**Konten utama:** artikel edukasi, panduan, entri glosarium, tautan kasus sumber.

**Kebutuhan aset:** gambar artikel, ikon kategori topik, ilustrasi glosarium.

---

## 4. Media

**Tujuan:** kanal konten visual — video, foto dokumentasi, infografis.

**Cakupan demo presentasi:** sesuai prioritas pengguna, galeri demo menonjolkan
Video, Infografis, Podcast, dan PDF. Foto tetap kebutuhan rancangan produksi
di bawah; belum ditampilkan pada galeri demo. Podcast/PDF belum tersedia.

**Subfitur:**
- Galeri media dengan tab/filter: Video, Infografis, Foto.
- Kartu media: thumbnail, judul, jenis media, durasi (video), tanggal.
- Halaman detail media: video embed (YouTube/Vimeo — TBD sumber hosting) atau
  galeri foto lightbox, deskripsi, tautan ke kasus/artikel terkait.
- Playlist/koleksi: pengelompokan media per topik/kampanye.

**Konten utama:** konten CPT `media_edukasi` (lihat `docs/CONTENT_MODEL.md`).

**Kebutuhan aset:** thumbnail video/foto, poster infografis, ikon jenis media.

---

## 5. Diskusi & Agenda

**Tujuan:** ruang partisipasi — diskusi publik, jadwal kegiatan, polling.

**Subfitur:**
- **Diskusi:** forum/daftar topik diskusi. Mekanisme: komentar native vs plugin
  forum — **TBD** (lihat `docs/TECHNICAL_ARCHITECTURE.md` § Integrasi Fitur).
  Aturan minimum: moderasi, tata tertib, tanpa doxxing.
- **Agenda:** daftar kegiatan (seminar, kelas hukum, webinar) dari CPT `agenda`
  — kartu dengan tanggal, lokasi/online, status (akan datang/selesai), CTA
  daftar (link eksternal/form — TBD).
- **Polling:** widget polling aktif + arsip hasil polling. Mekanisme: plugin
  pihak ketiga vs custom — **TBD**.
  Demo saat ini menyimpan pilihan hanya di browser dan tidak menghitung hasil
  global; polling global custom di plugin tetap rencana Fase 6.

**Konten utama:** topik diskusi, kartu agenda, widget polling + hasil.

**Kebutuhan aset:** gambar agenda, ikon status, banner tata tertib diskusi.

---

## 6. Kontak & Kirim Kasus

**Tujuan:** kanal komunikasi resmi dan pintu masuk usulan kasus dari masyarakat.

**Subfitur:**
- Form kontak umum: nama, email, subjek, pesan (kirim via email admin —
  konfigurasi mail localhost: TBD, fallback simpan ke DB/log).
- Form **Kirim Kasus**: nama (opsional/anonim), kontak (opsional), judul kasus,
  kronologi singkat, bidang hukum, lampiran (opsional, batas ukuran TBD).
  - Disimpan sebagai CPT `usulan-kasus` berstatus draft/private — tidak tampil
    publik sampai dikurasi editor.
  - Nonce + honeypot anti-spam; validasi server-side.
- Info kontak: email, alamat (TBD), media sosial (TBD).
- FAQ singkat: "kasus saya akan dipublikasikan?", "bisa anonim?", dst.
- Disclaimer privasi: data pengirim hanya untuk kurasi.

**Konten utama:** dua form, FAQ, info kontak.

**Kebutuhan aset:** ikon form, ilustrasi hero halaman, teks disclaimer.

---

## 7. Admin/CMS

**Tujuan:** backend pengelolaan konten dan kurasi (tidak untuk publik).

**Subfitur:**
- Dashboard wp-admin standar + halaman pengaturan tema/plugin kustom.
- Alur editorial kasus: usulan masuk (draft) → review editor → publikasi.
- Peran pengguna: Administrator, Editor (kurasi), Author (penulis),
  Contributor (pengirim kasus), Subscriber.
- Meta box/panel custom fields untuk CPT (kasus, agenda, media, usulan).
- Moderasi komentar & diskusi; kelola polling; kelola agenda.
- Laporan sederhana: jumlah usulan masuk, komentar menunggu moderasi.

**Konten utama:** semua CPT & taxonomy, pengaturan, daftar moderasi.

**Kebutuhan aset:** ikon admin menu (dashicons bawaan), layout meta box.

---

## Matriks Ringkas

| Menu | Tipe halaman | Sumber data | Interaksi pengguna |
|---|---|---|---|
| Beranda | Front page statis + query | kasus, post, agenda, polling | navigasi |
| Bedah Kasus | Arsip + single CPT | `kasus`, `bidang_hukum` | filter, komentar |
| Belajar dari Kasus | Arsip + single post | `post`, `topik`, glosarium | komentar |
| Media | Arsip + single CPT | `media_edukasi`, `jenis_media` | filter, share |
| Diskusi & Agenda | Arsip + single CPT | `agenda`, diskusi (TBD), polling | daftar, vote, diskusi |
| Kontak & Kirim Kasus | Halaman statis + form | `usulan-kasus` | kirim form |
| Admin/CMS | wp-admin | semua | kelola konten |

## Tambahan terbatas — pertanyaan privat pada Diskusi & Agenda

Formulir menerima pertanyaan untuk moderasi privat dalam plugin ketika plugin
aktif; bukan forum publik dan tidak mengubah rencana komentar native. Agenda
dan topik masih contoh, polling tetap lokal. Uji dan batasnya tercatat pada
`PANDUAN_PERTANYAAN.md`.
