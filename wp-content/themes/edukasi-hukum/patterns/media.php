<?php
/**
 * Title: Beranda — Media Edukasi
 * Slug: edukasi-hukum/media
 * Categories: edukasi-hukum
 * Keywords: media, video, infografis, beranda
 * Block Types: core/group
 * Description: Satu kartu video contoh berukuran besar dan dua kartu infografis contoh dengan area visual CSS.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/media/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Media Edukasi</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Semua media &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:columns {"className":"eh-media-layout"} -->
<div class="wp-block-columns eh-media-layout"><!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:group {"className":"eh-card eh-card--video","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--video"><!-- wp:group {"className":"eh-media-card eh-media-card--video","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--video"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Video contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Video</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Video: Membaca Kronologi Kasus dalam 3 Menit</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: cara menyusun urutan peristiwa agar analisis hukum lebih mudah diikuti.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Durasi demo 03.00</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --><!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:group {"className":"eh-media-card eh-media-card--chart","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--chart"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Infografis contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Infografis</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Infografis: Empat Tahap Bedah Kasus</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:group {"className":"eh-media-card eh-media-card--chart","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--chart"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Infografis contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Infografis</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Infografis: Istilah Hukum yang Sering Salah Dipahami</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
HTML;