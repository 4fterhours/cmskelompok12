# Format Paket Data Sumber (untuk ChatGPT)

Dokumen ini adalah **spesifikasi paket data** yang harus disiapkan di sisi sumber
(pemeriksaan `.wpress` di ChatGPT). Alat migrasi di `tools/migration/` menerima
paket ini sebagai satu file JSON. Tidak ada file `.wpress` yang perlu diunggah ke
Agent Mode.

> Ringkas: **satu file `manifest.json`** berisi array `items`. Setiap item adalah
> satu konten sumber (`media-edukasi`, `kasus`, atau `post`) dengan isi Gutenberg
> apa adanya (tanpa rewrite), taxonomy sumber, tanggal asli, dan `source_id`.

## 1. Struktur tingkat atas

```json
{
  "version": 1,
  "source": {
    "name": "WPress lokal edukasihukum",
    "wordpress": "7.1.5",
    "exported_at": "2026-11-26T00:00:00Z",
    "exporter": "ChatGPT"
  },
  "items": []
}
```

| Field | Wajib | Keterangan |
|---|---|---|
| `version` | ya | Harus `1`. |
| `source` | tidak | Metadata sumber (nama, versi WP, waktu ekspor). Disimpan di manifest hasil untuk jejak audit. |
| `items` | ya | Array item. Harus berisi **6 media-edukasi + 11 kasus + 16 post = 33 item**. Agenda dan komentar **tidak** dimasukkan. |

`source` tidak boleh memuat kredensial, path backup, SQL dump, atau data
pengguna. Jangan sertakan hash password, API key, atau email komentar.

## 2. Field per item

| Field | Wajib | Tipe | Aturan |
|---|---|---|---|
| `source_id` | ya | integer/string | ID post asli di sumber (`wp_posts.ID`). Dipakai sebagai identitas idempotensi. **Jangan diubah/dipakai ulang.** |
| `source_type` | ya | string | `media-edukasi`, `kasus`, atau `post`. **Jangan** mengubah post menjadi media-edukasi. Tipe lain (`agenda`, `page`, `attachment`, `eh_pertanyaan`) akan dilewati alat. |
| `title` | ya | string | `post_title` asli, apa adanya (post meta `_wp_page_template` tidak dipakai). Jangan mengarang judul baru. |
| `slug` | ya | string | `post_name` asli. Huruf kecil, `-` sebagai pemisah. Jika dua konten berjudul sama (dua "Hukum Pidana"), slug harus tetap berbeda — keduanya **bukan** duplikat. |
| `content` | ya | string | `post_content` asli, **termasuk komentar blok Gutenberg** (`<!-- wp:paragraph -->` dst.). Jangan mengubah isi, jangan memindahkan URL ke luar, jangan menambahkan teks baru. |
| `excerpt` | tidak | string | `post_excerpt` asli (boleh kosong). |
| `date` | ya | string | `post_date` asli, format **`YYYY-MM-DD HH:MM:SS`**. Tanggal tidak boleh diubah/dinormalkan ke hari ini. |
| `terms` | tidak | objek | Lihat bagian 3. |
| `meta` | tidak | objek | Lihat bagian 4. Hanya key yang diizinkan. |
| `comments` | **jangan** | — | Komentar tidak diimpor. Jika tetap dikirim, isinya diabaikan dan tidak ditulis ke manifest hasil. |

Aturan tambahan: satu item = satu konten. Jangan menggabungkan konten, jangan
memecah satu konten menjadi beberapa item, jangan menambahkan item rekaan untuk
memenuhi jumlah.

## 3. `terms` — taxonomy sumber

Gunakan **slug** term (bukan nama tampilan), lowercase.

| Key | Untuk tipe | Aturan |
|---|---|---|
| `jenis_media` | `media-edukasi` | **Tepat satu** slug. Nilai kanonis: `video`, `pdf`, `infografis`, `artikel`, `podcast`, `foto`. Ikuti taxonomy sumber; jangan menebak. |
| `bidang_hukum` | `kasus`, `post` | Boleh lebih dari satu. Kanonis: `pidana`, `perdata`, `ite`, `konsumen`, `ketenagakerjaan`. Contoh: kasus penyadapan kepala negara = `["pidana", "ite"]`. |
| `status_kasus` | `kasus` | **Kosongkan.** Sumber tidak menyediakan `status_kasus`; alat tidak mengisinya otomatis. Jangan menebak putusan/banding/kasasi. |
| `category` | `post` | Kategori bawaan (`wp_terms` di taxonomy `category`), mis. `["artikel"]`. Kategori bernama "artikel" **tidak** mengubah tipe konten. |
| `post_tag` | `post` | Tag bawaan, apa adanya. |
| `topik` | `post` | Pemetaan tag relevan ke taxonomy `topik` (hierarkis). Isi hanya bila tag jelas relevan sebagai topik; jangan mengisi semua tag. Bila ragu, kosongkan. |

## 4. `meta` — field kustom

| Key | Untuk tipe | Aturan |
|---|---|---|
| `eh_link_materi` | `media-edukasi` | URL materi publik (YouTube/Vimeo/Spotify/SoundCloud/file). **Hanya `http`/`https` absolut dengan host valid.** `http://localhost/...`, `127.0.0.1`, atau path relatif akan ditolak alat. Untuk Video/Podcast, boleh dikosongkan: alat mengekstrak URL YouTube dari blok embed di `content`. |
| `eh_instansi` | `kasus` | Hanya bila benar-benar ada di sumber. **Jangan mengarang.** |
| `eh_tahun` | `kasus` | Sama: hanya bila ada. Format `YYYY`. |
| `eh_nomor_perkara` | `kasus` | Sama: hanya bila ada. |

Key lain diabaikan alat (tidak ditulis ke database).

## 5. Aturan khusus Media Edukasi

1. **Jenis mengikuti taxonomy sumber.** Alat menolak item tanpa `jenis_media`
   atau dengan lebih dari satu term.
2. **Video & Podcast YouTube.** Cukup sertakan `content` asli. Alat mencari URL
   YouTube di blok embed (`<!-- wp:embed {"url":"..."} -->`), iframe, atau tautan
   `youtube.com`/`youtu.be`, lalu menyimpannya sebagai URL kanonis
   `https://www.youtube.com/watch?v=<ID>` di `eh_link_materi`. Bila URL publik
   sudah diketahui, isi `meta.eh_link_materi` secara eksplisit — nilai eksplisit
   menang.
3. **Podcast YouTube** akan ditandai `expected_cta: "Tonton Podcast"` pada
   manifest hasil. Ini **hanya penanda untuk reviewer**: renderer PR #15 belum
   menghasilkan embed/CTA "Tonton Podcast" untuk URL YouTube (hanya Spotify &
   SoundCloud yang dikenali provider audio; URL YouTube jatuh ke tautan teks
   "Dengarkan"). Perbaikan tampilan = pekerjaan tema terpisah, bukan alasan
   menolak item.
4. **PDF.** Tiga PDF sumber memakai URL `http://localhost/...` lama. Aturan:
   - Jangan mengubahnya menjadi URL publik palsu.
   - Jangan menyertakan file PDF di paket (tidak ada sideload ke Media Library).
   - Kosongkan `eh_link_materi` bila tidak ada URL eksternal yang benar-benar
     valid. Alat akan menandai item sebagai `blocked: true` dan tetap
     mengimpor sebagai **Draft** agar isi tidak hilang.
   - Jika nanti tersedia URL publik yang sah, isi `eh_link_materi` pada putaran
     manifest berikutnya; karena impor tidak menimpa existing, perbaikan
     dilakukan manual di wp-admin.
5. **Jangan** mengubah isi `content` untuk "membersihkan" URL localhost. Alat
   mencatat peringatan agar ditinjau manual; konten tetap Draft.
6. Konten yang memuat URL lokal akan ditandai `needs_url_mapping: true` beserta
   `url_mapping: [{from, suggested_path}]` di manifest hasil. Ini **hanya
   laporan**: alat tidak menulis ulang konten dan tidak menerbitkan URL lokal
   sebagai URL publik. Pemetaan final dikerjakan manual setelah review.

## 6. Aturan khusus Kasus

- Semua **11** kasus harus ada, lengkap dengan `bidang_hukum` sumber.
- Dua konten berjudul "Hukum Pidana" dengan slug dan isi berbeda: kirim
  keduanya sebagai dua item terpisah. Jangan menandai salah satunya sebagai
  duplikat, jangan menggabungkan isinya.
- Kasus penyadapan komunikasi kepala negara: `bidang_hukum: ["pidana", "ite"]`.
- `status_kasus` tidak diisi. Bila sumber tidak punya instansi/tahun/nomor
  perkara, jangan mengarang — biarkan `meta` kosong.

## 7. Aturan khusus Post

- Semua **16** post tetap `source_type: "post"`.
- Pertahankan `category` dan `post_tag` bawaan.
- Petakan tag yang relevan ke `topik`; jangan mengubah tipe hanya karena
  kategori bernama `artikel`.
- Isi Gutenberg dipertahankan (blok core tetap valid). Jangan mengubah ke HTML
  mentah atau memindahkan konten ke shortcode.
- Lima tulisan **HUKUM PIDANA**, **HUKUM PERDATA**,
  **HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)**,
  **HUKUM PERLINDUNGAN KONSUMEN**, dan **HUKUM KETENAGAKERJAAN** adalah target
  **replace eksplisit**: judulnya dicocokkan dengan lima Post pengujian di situs
  target (ID 47/49/51/53/55, lihat `docs/PANDUAN_MIGRASI_WPRESS.md` §5.1).
  Gunakan judul **persis** seperti di atas — singkatan (mis. `HUKUM ITE`) tidak
  dicocokkan.
  - Jangan memakai salah satu judul itu untuk item lain — satu judul = satu item.
  - `slug` tetap wajib dan valid di manifest, tetapi hasil akhirnya memakai slug
    yang ditetapkan alat: `hukum-pidana`, `hukum-perdata-pengantar`,
    `hukum-ite-pengantar`, `hukum-konsumen-pengantar`,
    `hukum-ketenagakerjaan-pengantar`.
  - Hasil replace tetap Draft; ID target dipertahankan; featured image tidak
    diganti.

## 8. Yang tidak boleh ada di paket

- Agenda (termasuk `wr4`) — dikecualikan.
- Komentar (`wp_comments`), data komentator, email.
- File media/PDF (hanya URL), lampiran, gambar base64.
- Data pengguna, hash password, opsi situs, tabel `wp_options`.
- Konten halaman (`page`), `attachment`, `usulan-kasus`, `eh_pertanyaan`.
- URL `localhost`/`127.0.0.1` sebagai Link Materi publik (boleh tetap muncul di
  `content` sebagai jejak sumber, akan diberi peringatan).

## 9. Checklist sebelum menyerahkan paket

- [ ] `version` = 1 dan `items` berisi tepat 33 item: 6 media-edukasi, 11 kasus, 16 post.
- [ ] Tidak ada item `agenda` (khususnya `wr4`).
- [ ] Setiap `source_id` unik; setiap kombinasi (`source_type`, `slug`) unik.
- [ ] Setiap `media-edukasi` punya tepat satu `jenis_media` kanonis.
- [ ] Setiap `kasus` punya minimal satu `bidang_hukum`; `status_kasus` kosong.
- [ ] Tidak ada `meta.eh_link_materi` berisi `localhost`/`127.0.0.1`.
- [ ] Dua "Hukum Pidana" tetap dua item dengan slug berbeda.
- [ ] Kasus penyadapan punya `pidana` **dan** `ite`.
- [ ] Semua `date` berformat `YYYY-MM-DD HH:MM:SS` dan sama dengan sumber.
- [ ] `content` masih mengandung blok Gutenberg asli.
- [ ] Tidak ada data sensitif (password, email komentar, token, path backup).

## 10. Verifikasi lokal

Setelah paket diterima, alat memvalidasi ulang semuanya. Contoh keluaran
dry-run untuk paket yang benar:

```
Mode: dry-run | Item: 33
  would-import: 33
```

Item dengan `blocked: true` (PDF tanpa URL eksternal) tetap `would-import`
dengan status **Draft**; itu bukan kegagalan.
