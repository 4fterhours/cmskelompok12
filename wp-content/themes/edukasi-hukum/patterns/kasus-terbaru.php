<?php
/**
 * Title: Beranda — Bedah Kasus Terbaru
 * Slug: edukasi-hukum/kasus-terbaru
 * Categories: edukasi-hukum
 * Keywords: kasus terbaru, kartu, beranda, bedah kasus
 * Block Types: core/group
 * Description: Grid tiga kartu contoh bedah kasus terbaru dengan badge bidang hukum dan alur cerita.
 *
 * @package Edukasi_Hukum
 */

$eh_home = esc_url( home_url( '/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Bedah Kasus Terbaru</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_home}">Lihat semua &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-grid","layout":{"type":"default"}} -->
<div class="wp-block-group eh-grid"><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:group {"className":"eh-media-card eh-media-card--document","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--document"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Ilustrasi contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Perdata</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Bedah: Sengketa Kontrak Sewa Kios antara Pengusaha dan Pemilik Ruko</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: perbedaan tafsir isi perjanjian membuat kedua pihak berselisih soal batas tanggung jawab.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-storyline"} --><p class="eh-storyline">Kronologi &rarr; Dasar Hukum &rarr; Putusan &rarr; Pelajaran</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:group {"className":"eh-media-card eh-media-card--document","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--document"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Ilustrasi contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">ITE</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Bedah: Perselisihan Unggahan Data Pribadi di Media Sosial</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: batas antara kritik publik, pelanggaran data pribadi, dan pencemaran nama baik.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-storyline"} --><p class="eh-storyline">Kronologi &rarr; Dasar Hukum &rarr; Putusan &rarr; Pelajaran</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:group {"className":"eh-media-card eh-media-card--document","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--document"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Ilustrasi contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Ketenagakerjaan</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Bedah: Perbedaan Pemahaman Klausul Kontrak Kerja Waktu Tertentu</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: bagaimana rumusan pasal dalam perjanjian kerja memengaruhi hak dan kewajiban kedua pihak.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-storyline"} --><p class="eh-storyline">Kronologi &rarr; Dasar Hukum &rarr; Putusan &rarr; Pelajaran</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;