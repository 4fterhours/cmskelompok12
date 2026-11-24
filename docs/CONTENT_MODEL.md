# Content Model — Edukasi Hukum

> Struktur data semua tipe konten. Meta key memakai prefix `eh_`.
> Registrasi dilakukan plugin kustom (lihat `docs/TECHNICAL_ARCHITECTURE.md` § 3/5).

## 1. Kasus Hukum — CPT `kasus`

| Field | Tipe | Meta key / lokasi | Wajib |
|---|---|---|---|
| Judul kasus | post title | — | ✔ |
| Ringkasan kasus | textarea | post excerpt | ✔ |
| Kronologi peristiwa | rich text (blok) | post content § 1 | ✔ |
| Dasar hukum | rich text + daftar pasal | post content § 2 | ✔ |
| Proses & putusan | rich text | post content § 3 | ✔ |
| Analisis | rich text | post content § 4 | ✔ |
| Pelajaran praktis | rich text/list | post content § 5 | ✔ |
| Bidang hukum | taxonomy `bidang_hukum` | — | ✔ |
| Status kasus | taxonomy `status_kasus` (mis. Putusan, Banding, Kasasi) | — | ✔ |
| Instansi/tingkat | text | `eh_instansi` | ✔ |
| Tahun perkara | number | `eh_tahun` | ✔ |
| Nomor perkara | text | `eh_nomor_perkara` | opsional |
| Gambar kasus | featured image | — | disarankan |
| Kasus terkait | post ID list | `eh_kasus_terkait` | opsional |

Struktur konten § 1–5 dipisah dengan blok heading agar bisa di-query per bagian
jika perlu; alternatif: field terpisah — keputusan final saat implementasi.

## 2. Artikel Edukasi — `post` (bawaan)

| Field | Tipe | Catatan |
|---|---|---|
| Judul, konten, excerpt | standar WP | — |
| Topik | taxonomy `topik` (hierarkis) | mis. Keluarga, Ketenagakerjaan |
| Bidang hukum | taxonomy `bidang_hukum` (shared) | relasi lintas konten |
| Kasus sumber | meta `eh_kasus_sumber` (post ID `kasus`) | opsional, link balik |
| Jenis artikel | meta `eh_jenis_artikel`: `artikel` / `panduan` / `checklist` | ✔ |
| Featured image | standar | ✔ |

**Glosarium:** halaman statis + entri istilah. Opsi struktur: (a) satu halaman
panjang ber-anchor, (b) CPT kecil `istilah` — **TBD** saat implementasi.

## 3. Media Edukasi — CPT `media-edukasi`

| Field | Tipe | Meta key | Wajib |
|---|---|---|---|
| Judul media | post title | — | ✔ |
| Jenis media | taxonomy `jenis_media`: `video` / `pdf` / `infografis` / `artikel` / `podcast`; term lama `foto` dipertahankan untuk konten lama. **Satu term per konten**: dipilih lewat panel radio di editor blok (`includes/media-jenis-media.php`, `assets/js/media-jenis-media.js`), ditegakkan di server pada `set_object_terms` | — | ✔ |
| Link Materi | URL absolut http/https — **satu field utama**, meta box "Link Materi" di editor | `eh_link_materi` | ✔ Video, PDF, Podcast; opsional Infografis & Artikel |
| Gambar unggulan | featured image bawaan WordPress | — | ✔ Infografis; disarankan semua kartu |
| Deskripsi / isi | editor blok (post content) | — | ✔ Artikel (dibaca di halaman detail); ringkasan untuk jenis lain |
| Sumber lama (fallback, hanya konten lama) | URL | `eh_video_url`, `eh_pdf_url`, `eh_file_url`, `eh_audio_url` | tidak diisi lagi; tetap dibaca bila `eh_link_materi` kosong |
| Durasi | text | `eh_durasi` | opsional |
| Koleksi/playlist | meta `eh_koleksi` (text/slug) | opsional |
| Media terkait kasus | meta `eh_kasus_terkait` (post ID) | opsional |

Website **bukan** tempat penyimpanan file: tidak ada sistem upload/download.
Admin mengisi judul, jenis media, gambar unggulan, dan Link Materi (tautan
sumber); pengunjung membuka materi melalui tautan tersebut dari halaman detail.
`eh_link_materi` teregistrasi via `register_post_meta` (`type string`,
`show_in_rest`, `sanitize_callback` `eh_core_sanitize_link_materi`): nilai yang
bukan URL http/https absolut ditolak (dikosongkan) baik dari form editor maupun
dari REST, sehingga skema `javascript:`/`data:`/`ftp:` tidak pernah tersimpan.

### 3.1 Aturan tampil (front-end)

- Galeri Multimedia hanya menampilkan `media-edukasi` berstatus **Published**
  (`post_status = publish`); Draft, Pending, Private, dan Trash tidak pernah
  di-query, termasuk melalui filter `?jenis=`.
- Filter `?jenis=<slug>` divalidasi terhadap taxonomy `jenis_media`. Slug yang
  tidak terdaftar menghasilkan pemberitahuan "Filter tidak dikenal" + empty state
  dan tautan reset — **bukan** galeri lengkap, agar pengunjung tidak mengira
  sedang melihat hasil terfilter.
- Kategori dengan 0 item tetap tampil di daftar filter (dengan angka 0) dan
  menampilkan empty state "Belum ada media pada kategori X".
- Tautan materi di halaman detail mengikuti prioritas: `eh_link_materi` → meta
  lama per jenis (`eh_video_url`, `eh_pdf_url`, `eh_audio_url`, `eh_file_url`) →
  attachment anak dengan MIME cocok → tautan PDF di konten. Hanya URL absolut
  http/https yang dipakai; skema lain diabaikan.
- Render per jenis — tidak pernah menampilkan player kosong:
  - **Video**: YouTube/Vimeo (host di-whitelist, URL embed dibangun ulang dari
    ID) → iframe https `loading="lazy"`; file `.mp4`/`.webm`/… https langsung →
    pemutar video bawaan; URL lain → tombol **Tonton Video**.
  - **PDF**: tombol **Buka Materi** (tab baru); tanpa viewer/unduhan khusus.
  - **Infografis**: gambar unggulan dapat diklik menuju Link Materi atau file
    ukuran penuh; tanpa gambar unggulan → tombol **Lihat Infografis** bila ada
    Link Materi.
  - **Artikel**: isi dibaca dari editor; Link Materi opsional → "Baca sumber
    asli"; tanpa notice sumber kosong.
  - **Podcast**: Spotify/SoundCloud (whitelist) → iframe; file audio https
    langsung → pemutar audio bawaan; URL lain → tombol **Dengarkan**.
- Semua tautan eksternal memakai `target="_blank" rel="noopener noreferrer"`.
  Iframe hanya dari host whitelist (`www.youtube.com`, `player.vimeo.com`,
  `open.spotify.com`, `w.soundcloud.com`) dengan skema https.
- Kartu katalog menampilkan CTA **Buka Materi** bila Link Materi tersedia.
- Gambar unggulan memakai Media Library/attachment; jika tidak ada, kartu
  katalog menampilkan placeholder berlabel (tidak menyamar sebagai foto kasus),
  sedangkan halaman detail `media-edukasi` (`[eh_media_featured_image]`) tidak
  menampilkan placeholder agar materi utama langsung menjadi fokus.

### 3.2 Istilah taxonomy bawaan

Plugin `edukasi-hukum-core` menyemai istilah bawaan saat aktivasi melalui
`includes/default-terms.php` (guard option `eh_core_terms_version`). Istilah
yang disemai hanya **mengisi taxonomy yang sudah ada**:

- `jenis_media`: Video, Infografis, Podcast, PDF, Foto, Artikel (Foto dipertahankan untuk konten lama)
- `bidang_hukum`, `status_kasus`, `topik`: istilah awal sesuai blueprint

Menyemai istilah tidak membuat CPT/taxonomy baru. Konten lama yang belum
memiliki istilah tetap tampil, tetapi tidak ikut difilter sampai istilah
diberikan dari Dashboard (konten → panel taxonomy).

## 4. Agenda — CPT `agenda`

| Field | Tipe | Meta key | Wajib |
|---|---|---|---|
| Judul kegiatan | post title | — | ✔ |
| Deskripsi | editor | post content | ✔ |
| Tanggal & waktu mulai | datetime | `eh_mulai` | ✔ |
| Tanggal selesai | datetime | `eh_selesai` | opsional |
| Lokasi | text | `eh_lokasi` | ✔ |
| Mode | meta `eh_mode`: `offline` / `online` / `hybrid` | ✔ |
| Link pendaftaran | URL | `eh_link_daftar` | opsional (TBD mekanisme) |
| Status tampil | computed: mendatang/selesai (dari `eh_mulai`) | — |
| Gambar | featured image | — | disarankan |

## 5. Polling

Mekanisme **diputuskan (Fase 0): custom di plugin kustom**, bukan plugin pihak
ketiga. Demonstrasi sementara di tema menyimpan satu pilihan lokal per browser;
itu bukan data polling global dan tidak mengubah model produksi berikut.
Struktur data:

| Data | Catatan |
|---|---|
| Pertanyaan polling | judul + opsi (2–5 pilihan) |
| Periode aktif | mulai–selesai |
| Suara | per opsi; identitas voter: cookie/user ID (anti double-vote) |
| Hasil | jumlah + persentase per opsi; arsip polling lama |

Jika custom: tabel `wp_eh_polls`, `wp_eh_poll_options`, `wp_eh_poll_votes`
(via `dbDelta` di activation hook). Detail final saat Fase 6.

## 6. Komentar & Diskusi

- **Komentar** (native WP) pada: `kasus`, `post`, `media-edukasi`.
  - Moderasi: komentar menunggu persetujuan (default WP).
  - Field tambahan: tidak perlu meta kustom di awal.
  - **Sedang Dibahas** (Beranda + Diskusi & Agenda) dihitung dari komentar
    berstatus `approved` pada konten `publish`: hanya konten dengan jumlah
    komentar disetujui > 0, diurutkan dari jumlah komentar terbanyak. Tidak ada
    angka/judul demo; bila belum ada komentar disetujui, tampil empty state
    "Belum ada pembahasan."
- **Forum diskusi** (menu Diskusi & Agenda): mekanisme **TBD**
  (komentar native per topik vs plugin forum). Data minimum: topik, isi,
  penulis, waktu, status moderasi, tata tertib.

## 7. Usulan Kasus — CPT `usulan-kasus` (private)

| Field | Tipe | Meta key | Wajib |
|---|---|---|---|
| Judul usulan | post title | — | ✔ |
| Kronologi singkat | textarea | post content | ✔ |
| Bidang hukum | taxonomy `bidang_hukum` | — | ✔ |
| Nama pengirim | text | `eh_pengirim_nama` | opsional (boleh anonim) |
| Kontak pengirim | email/text | `eh_pengirim_kontak` | opsional |
| Persetujuan pemrosesan informasi | checkbox | `eh_setuju_pengolahan` | ✔ |
| Status moderasi | meta `eh_status_moderasi`: `menunggu` / `revisi` / `ditolak` / `disetujui` | ✔ |
| Catatan internal | textarea | `eh_catatan_internal` | opsional |

Lampiran tidak didukung pada versi pertama. IP tidak disimpan bersama
usulan; waktu kirim mengikuti tanggal post. Status post tetap non-publik
(`pending`); "Disetujui untuk Penyuntingan" adalah status moderasi, bukan
publikasi. Publikasi sebagai `kasus` memerlukan kurasi terpisah.

Persetujuan checkbox adalah persetujuan pemrosesan informasi untuk
peninjauan, moderasi, dan komunikasi terkait usulan; bukan persetujuan/izin
publikasi. Jika publikasi kelak dipertimbangkan, diperlukan proses persetujuan
publikasi terpisah. Tidak ada izin publikasi otomatis dari pengiriman.

**Aturan:** CPT `public=false`, `publicly_queryable = false`,
`exclude_from_search = true`, `show_in_rest = false`, `query_var = false`.
Kapabilitas khusus `eh_manage_case_submissions` hanya untuk
Administrator/Editor; publish/future dicegah. Tidak pernah tampil publik.

## 8. Peran & Kapabilitas

| Peran | Kewenangan |
|---|---|
| Administrator | semua |
| Editor | kelola & publikasi semua konten, kurasi usulan, moderasi |
| Author | tulis artikel/kasus miliknya, tidak publikasi mandiri (opsi) |
| Contributor | kirim usulan kasus via form |
| Subscriber | komentar, voting |

## 9. Relasi Antar Konten

```
kasus ←(eh_kasus_sumber)— post (artikel)
kasus ←(eh_kasus_terkait)— media-edukasi
kasus ←(eh_kasus_terkait)— kasus lain
bidang_hukum — kasus, post, usulan-kasus
usulan-kasus →(kurasi)→ kasus baru
```

## Implementasi terbatas — pertanyaan Diskusi & Agenda

CPT `eh_pertanyaan` terpisah dari `usulan-kasus`: isi berupa teks yang
disanitasi, judul generik, author 0 dan status awal pending; komentar dan ping
ditutup. Tidak publik, tidak queryable, tidak di REST/pencarian; kapabilitas
khusus dibatasi peran Admin/Editor. Publish/future dicegah; moderasi hanya di
dashboard, bukan alur publikasi. Lihat `PANDUAN_PERTANYAAN.md` untuk privasi,
batas dan pengujian yang masih diperlukan. Tidak menggantikan rancangan forum.
