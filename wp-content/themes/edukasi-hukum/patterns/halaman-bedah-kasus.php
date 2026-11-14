<?php
/**
 * Title: Halaman — Bedah Kasus
 * Slug: edukasi-hukum/halaman-bedah-kasus
 * Categories: edukasi-hukum
 * Description: Arsip CPT kasus dengan filter taxonomy native dan pagination.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-page-header eh-case-page-header","layout":{"type":"default"},"anchor":"pengantar-kasus"} -->
<div class="wp-block-group eh-page-header eh-case-page-header" id="pengantar-kasus"><!-- wp:paragraph {"className":"eh-eyebrow"} --><p class="eh-eyebrow">BEDAH KASUS</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-page-title"} --><h1 class="wp-block-heading eh-page-title">Kasus, putusan, dan apa yang bisa dipelajari darinya.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-page-lead"} --><p class="eh-page-lead">Analisis redaksi atas persoalan hukum yang dekat dengan kehidupan sehari-hari — tanpa menggantikan nasihat hukum profesional.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-case-archive","layout":{"type":"default"},"anchor":"daftar-kasus"} -->
<div class="wp-block-group eh-section eh-case-archive" id="daftar-kasus"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Analisis redaksi</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Pilih bidang hukum untuk menjelajahi kasus yang telah diterbitkan.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:tag-cloud {"taxonomy":"bidang_hukum","number":30,"showTagCounts":false,"smallestFontSize":11,"largestFontSize":11,"className":"eh-filter-tabs"} /--><!-- wp:query {"queryId":31,"query":{"perPage":9,"pages":0,"offset":0,"postType":"kasus","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-case-query eh-case-archive-query","anchor":"hasil-kasus"} -->
<div class="wp-block-query eh-query eh-case-query eh-case-archive-query" id="hasil-kasus"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-case-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-case-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-case-card__image"} /--><!-- wp:post-terms {"term":"bidang_hukum","className":"eh-badge"} /--><!-- wp:post-title {"level":2,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":30,"showMoreOnNewLine":true,"moreText":"Baca analisis","className":"eh-card-excerpt"} /--><!-- wp:post-date {"className":"eh-meta"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} -->
<!-- wp:query-pagination-previous {"label":"Kasus lebih baru"} /-->
<!-- wp:query-pagination-numbers /-->
<!-- wp:query-pagination-next {"label":"Kasus lebih lama"} /-->
<!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:group {"className":"eh-empty-state","layout":{"type":"default"}} --><div class="wp-block-group eh-empty-state"><!-- wp:paragraph {"className":"eh-eyebrow"} --><p class="eh-eyebrow">ARSIP KASUS</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Belum ada analisis yang diterbitkan.</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Kasus yang telah dikurasi redaksi akan muncul di sini.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- /wp:query-no-results --></div>
<!-- /wp:query --><!-- wp:paragraph {"className":"eh-page-disclaimer"} --><p class="eh-page-disclaimer">Materi ini bersifat edukatif dan bukan pengganti nasihat hukum profesional.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
