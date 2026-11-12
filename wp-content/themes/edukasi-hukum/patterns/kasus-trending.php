<?php
/**
 * Title: Beranda — Sedang Dibahas
 * Slug: edukasi-hukum/kasus-trending
 * Categories: edukasi-hukum
 * Keywords: trending, sedang dibahas, daftar, beranda
 * Block Types: core/group
 * Description: Daftar empat topik contoh yang sedang dibahas, lengkap dengan nomor urut editorial dan badge bidang hukum.
 *
 * @package Edukasi_Hukum
 */

echo <<<'HTML'
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Sedang Dibahas</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="#">Ikuti diskusi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-trending","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trending"><!-- wp:group {"className":"eh-trend-item","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-item"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">01</p><!-- /wp:paragraph --><!-- wp:group {"className":"eh-trend-main","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-main"><!-- wp:heading {"level":3,"className":"eh-trend-title"} --><h3 class="wp-block-heading eh-trend-title"><a href="#">Contoh: Batas Tanggung Jawab Penjual dalam Sengketa Barang Rusak</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Konsumen</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-trend-comments"} --><p class="eh-trend-comments"><span class="eh-demo">Contoh</span> &middot; 12 komentar demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-trend-item","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-item"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">02</p><!-- /wp:paragraph --><!-- wp:group {"className":"eh-trend-main","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-main"><!-- wp:heading {"level":3,"className":"eh-trend-title"} --><h3 class="wp-block-heading eh-trend-title"><a href="#">Contoh: Kapan Unggahan Bernada Menuduh Bisa Dianggap Pencemaran?</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Pidana</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-trend-comments"} --><p class="eh-trend-comments"><span class="eh-demo">Contoh</span> &middot; 9 komentar demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-trend-item","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-item"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">03</p><!-- /wp:paragraph --><!-- wp:group {"className":"eh-trend-main","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-main"><!-- wp:heading {"level":3,"className":"eh-trend-title"} --><h3 class="wp-block-heading eh-trend-title"><a href="#">Contoh: Pembagian Hak dalam Sengketa Waris Tanpa Surat Wasiat</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Perdata</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-trend-comments"} --><p class="eh-trend-comments"><span class="eh-demo">Contoh</span> &middot; 7 komentar demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-trend-item","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-item"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">04</p><!-- /wp:paragraph --><!-- wp:group {"className":"eh-trend-main","layout":{"type":"default"}} -->
<div class="wp-block-group eh-trend-main"><!-- wp:heading {"level":3,"className":"eh-trend-title"} --><h3 class="wp-block-heading eh-trend-title"><a href="#">Contoh: Konsekuensi Hukum Memutus Kontrak Kerja Secara Sepihak</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Ketenagakerjaan</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-trend-comments"} --><p class="eh-trend-comments"><span class="eh-demo">Contoh</span> &middot; 5 komentar demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;