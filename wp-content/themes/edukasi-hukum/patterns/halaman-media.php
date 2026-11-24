<?php
/**
 * Title: Halaman — Media
 * Slug: edukasi-hukum/halaman-media
 * Categories: edukasi-hukum
 * Description: Halaman Media dengan kategori dan galeri dinamis dari CPT media-edukasi.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-section eh-section--hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-section--hero"><!-- wp:group {"className":"eh-hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Media / belajar dengan cara Anda</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Cerita hukum dalam beragam format.</h1><!-- /wp:heading -->
<!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Jelajahi video, PDF, infografis, artikel, dan podcast yang diterbitkan melalui Dashboard. Kartu di bawah diambil dari Media Edukasi yang sudah terbit dan membuka halaman detail beserta tautan materinya.</p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"eh-chips"} --><p class="eh-chips"><a href="#galeri-media">Jelajahi galeri</a> <a href="#kategori-media">Kategori media</a></p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"kategori-media"} -->
<div class="wp-block-group eh-section eh-public-section" id="kategori-media"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Kategori Media</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Pilih jenis media untuk memfilter galeri. Jumlah pada tautan menunjukkan media yang sudah diterbitkan; kategori kosong tetap bisa dibuka dan akan menampilkan pesan bahwa belum ada media.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->
[eh_media_categories]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"galeri-media"} -->
<div class="wp-block-group eh-section eh-public-section" id="galeri-media"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Galeri multimedia</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Galeri menampilkan hanya media berstatus Published. Konten draft, privat, dan menunggu pemeriksaan tidak ditampilkan kepada pengunjung.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->
[eh_media_gallery per_page="9"]
<!-- /wp:shortcode -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Ingin melihat contoh format infografis? <a href="#alur-infografis">Lihat infografis editorial</a>.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"alur-infografis"} -->
<div class="wp-block-group eh-section eh-public-section" id="alur-infografis"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Infografis: dari cerita ke pelajaran</h2><!-- /wp:heading --></div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">MATERI EDITORIAL · DEMONSTRASI — Empat langkah untuk membaca sebuah persoalan hukum secara runtut. Bagian ini adalah materi edukasi tetap, bukan kartu media dari Dashboard.</p><!-- /wp:paragraph -->
<!-- wp:group {"className":"eh-infographic","layout":{"type":"default"}} -->
<div class="wp-block-group eh-infographic"><!-- wp:group {"className":"eh-infographic-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-infographic-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">01</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Peristiwa</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Susun apa yang terjadi secara berurutan.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-infographic-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-infographic-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">02</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Pertanyaan Hukum</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Tentukan hal yang perlu dijelaskan dari cerita.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-infographic-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-infographic-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">03</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Dasar Hukum</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Cari aturan yang relevan dan periksa sumber resminya.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-infographic-step","layout":{"type":"default"}} -->
<div class="wp-block-group eh-infographic-step"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">04</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Pelajaran Praktis</h3><!-- /wp:heading -->
<!-- wp:paragraph --><p>Rangkum hal yang dapat dipelajari dari analisis.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
