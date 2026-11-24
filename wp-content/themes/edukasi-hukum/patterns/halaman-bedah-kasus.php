<?php
/**
 * Title: Halaman — Bedah Kasus
 * Slug: edukasi-hukum/halaman-bedah-kasus
 * Categories: edukasi-hukum
 * Description: Halaman Bedah Kasus dengan arsip dinamis dari CPT kasus dan simulasi editorial.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-bk-page","layout":{"type":"default"}} -->
<div class="wp-block-group eh-bk-page">
<!-- wp:group {"className":"eh-section eh-bk-hero-section","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-bk-hero-section"><!-- wp:group {"className":"eh-bk-hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-bk-hero">
<!-- wp:group {"className":"eh-bk-hero__copy","layout":{"type":"default"}} -->
<div class="wp-block-group eh-bk-hero__copy"><!-- wp:paragraph {"className":"eh-bk-hero__kicker"} -->
<p class="eh-bk-hero__kicker">Ruang belajar hukum / bedah kasus</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"eh-bk-hero__title"} -->
<h1 class="wp-block-heading eh-bk-hero__title">Memahami perkara. Menemukan perspektif.</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"eh-bk-hero__lead"} -->
<p class="eh-bk-hero__lead">Telusuri kronologi, kenali pertanyaan hukum, dan pahami bagaimana aturan diterapkan. Setiap analisis disusun agar persoalan hukum terasa lebih dekat dengan kehidupan sehari-hari.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"eh-bk-hero__actions"} -->
<div class="wp-block-buttons eh-bk-hero__actions">
<!-- wp:button {"className":"eh-btn--gold"} -->
<div class="wp-block-button eh-btn--gold"><a class="wp-block-button__link wp-element-button" href="#daftar-kasus">Jelajahi kasus <span aria-hidden="true">↘</span></a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"eh-btn--outline"} -->
<div class="wp-block-button eh-btn--outline"><a class="wp-block-button__link wp-element-button" href="#bidang-hukum">Pilih bidang hukum</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
<!-- wp:paragraph {"className":"eh-bk-hero__note"} -->
<p class="eh-bk-hero__note">Konten kasus yang ditampilkan berasal dari data terbit di platform.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:html -->
<div class="eh-bk-hero__visual" aria-hidden="true">
<div class="eh-bk-hero__orbit eh-bk-hero__orbit--one"></div>
<div class="eh-bk-hero__orbit eh-bk-hero__orbit--two"></div>
<div class="eh-bk-file eh-bk-file--back"><span class="eh-bk-file__tab">CATATAN ANALISIS</span><span class="eh-bk-file__line"></span><span class="eh-bk-file__line eh-bk-file__line--short"></span><span class="eh-bk-file__line"></span></div>
<div class="eh-bk-file eh-bk-file--front">
<div class="eh-bk-file__top"><span>CASE / STUDY</span><span>EH—01</span></div>
<div class="eh-bk-file__seal">EH</div>
<div class="eh-bk-file__rule"></div>
<span class="eh-bk-file__label">DOKUMEN ANALISIS</span>
<div class="eh-bk-file__line"></div>
<div class="eh-bk-file__line eh-bk-file__line--short"></div>
<div class="eh-bk-file__line eh-bk-file__line--medium"></div>
<div class="eh-bk-file__bottom"><span>FAKTA</span><span>ATURAN</span><span>ANALISIS</span></div>
</div>
<span class="eh-bk-hero__stamp">BERPIKIR<br>KRITIS</span>
</div>
<!-- /wp:html -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"bidang-hukum"} -->
<div class="wp-block-group eh-section eh-public-section" id="bidang-hukum"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Pilih bidang hukum</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Pilih bidang hukum untuk memfilter daftar kasus di bawah. Daftar bidang diambil dari taxonomy yang dikelola di Dashboard.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->
[eh_bidang_hukum_links style="chips"]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"daftar-kasus"} -->
<div class="wp-block-group eh-section eh-public-section" id="daftar-kasus"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Cerita di sekitar kita</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Kasus pada daftar ini dikelola melalui Dashboard dan hanya menampilkan konten berstatus Published. Gunakan filter bidang hukum, status, dan pencarian untuk mempersempit daftar.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->
[eh_kasus_archive per_page="9"]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"simulasi-detail"} -->
<div class="wp-block-group eh-section eh-public-section" id="simulasi-detail"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Simulasi: ikuti alur sebuah kasus</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">SIMULASI · Bagian ini adalah materi edukasi editorial, bukan laporan peristiwa nyata atau putusan pengadilan.</p><!-- /wp:paragraph -->
<!-- wp:group {"className":"eh-card eh-case-detail","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-case-detail"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">SIMULASI · KONSUMEN</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Barang yang datang tidak sesuai: apa yang bisa ditelusuri?</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Seorang pembeli memesan barang berdasarkan deskripsi penjual. Saat barang tiba, spesifikasinya tampak berbeda. Keduanya belum sepakat mengenai penyelesaiannya. Tidak ada pihak atau putusan nyata dalam ilustrasi ini.</p><!-- /wp:paragraph -->
<!-- wp:group {"className":"eh-case-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-case-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">01</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Kronologi</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Pembeli menyimpan deskripsi produk dan bukti pembayaran. Setelah menerima barang, ia mencatat perbedaan dan menghubungi penjual untuk meminta penjelasan.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-case-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-case-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">02</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Dasar Hukum &amp; Pasal</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Mulailah dengan membaca kesepakatan dan aturan perlindungan konsumen yang berlaku. Pasal spesifik yang relevan perlu ditentukan berdasarkan fakta dan diverifikasi pada sumber resmi; belum ditetapkan untuk simulasi ini.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-case-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-case-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">03</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Proses Penyelesaian</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Dalam simulasi ini belum ada proses pengadilan atau putusan. Percakapan dan dokumen perlu ditinjau sebelum menentukan jalur penyelesaian.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-case-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-case-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">04</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Analisis</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Pertanyaan awalnya: apa yang dijanjikan, apa yang diterima, dan bukti apa yang tersedia? Perbedaan pandangan tidak dengan sendirinya membuktikan pelanggaran.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-case-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-case-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">05</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Pelajaran Praktis</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Simpan bukti transaksi dan komunikasi, buat kronologi, lalu cari bantuan yang sesuai bila penyelesaian langsung belum berhasil.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Opini pakar</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Pandangan profesional belum tersedia untuk ilustrasi ini. Bagian ini disiapkan untuk pendapat yang telah diverifikasi.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Perkembangan</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Ilustrasi ini bersifat statis dan tidak memiliki perkembangan perkara.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Kasus serupa atau preseden</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Rujukan kasus serupa atau putusan terverifikasi belum tersedia untuk ilustrasi ini.</p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"eh-notice"} --><p class="eh-notice">Konten ini bukan nasihat hukum. Setiap persoalan memiliki fakta dan konteks yang berbeda.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
