<?php
/**
 * Title: Halaman — Media
 * Slug: edukasi-hukum/halaman-media
 * Categories: edukasi-hukum
 * Description: Arsip media dinamis menggunakan CPT media-edukasi dan taxonomy jenis_media.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-page-header eh-media-page-header","layout":{"type":"default"},"anchor":"pengantar-media"} -->
<div class="wp-block-group eh-page-header eh-media-page-header" id="pengantar-media"><!-- wp:paragraph {"className":"eh-eyebrow"} --><p class="eh-eyebrow">MEDIA</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-page-title"} --><h1 class="wp-block-heading eh-page-title">Belajar lewat tontonan dan penjelasan visual.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-page-lead"} --><p class="eh-page-lead">Video, podcast, dan infografik yang menjelaskan satu gagasan hukum dalam waktu singkat.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-media-archive","layout":{"type":"default"},"anchor":"arsip-media"} -->
<div class="wp-block-group eh-section eh-media-archive" id="arsip-media"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Arsip media</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Jelajahi media yang telah diterbitkan dan dikelompokkan berdasarkan jenisnya.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:tag-cloud {"taxonomy":"jenis_media","number":30,"showTagCounts":false,"smallestFontSize":11,"largestFontSize":11,"className":"eh-filter-tabs"} /--><!-- wp:query {"queryId":51,"query":{"perPage":9,"pages":0,"offset":0,"postType":"media-edukasi","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-media-query","anchor":"daftar-media"} -->
<div class="wp-block-query eh-query eh-media-query" id="daftar-media"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-media-card-entry","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-media-card-entry"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-media-entry-image"} /--><!-- wp:post-terms {"term":"jenis_media","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":24,"showMoreOnNewLine":true,"moreText":"Buka media","className":"eh-card-excerpt"} /--><!-- wp:post-date {"className":"eh-meta"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} -->
<!-- wp:query-pagination-previous {"label":"Media lebih baru"} /-->
<!-- wp:query-pagination-numbers /-->
<!-- wp:query-pagination-next {"label":"Media lebih lama"} /-->
<!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:group {"className":"eh-empty-state","layout":{"type":"default"}} --><div class="wp-block-group eh-empty-state"><!-- wp:paragraph {"className":"eh-eyebrow"} --><p class="eh-eyebrow">ARSIP MEDIA</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Belum ada media yang diterbitkan.</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Materi yang diterbitkan redaksi akan muncul di sini.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
