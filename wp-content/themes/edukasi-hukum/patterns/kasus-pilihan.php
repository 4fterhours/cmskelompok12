<?php
/**
 * Title: Beranda — Analisis Kasus Terbaru
 * Slug: edukasi-hukum/kasus-pilihan
 * Categories: edukasi-hukum
 * Keywords: kasus, pilihan, terbaru
 * Block Types: core/group
 * Description: Tiga analisis terbaru dari CPT kasus, sepenuhnya diambil dari WordPress.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--secondary eh-case-query","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-section--secondary eh-case-query"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Analisis Kasus Terbaru</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Semua kasus</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":71,"query":{"perPage":3,"pages":0,"offset":0,"postType":"kasus","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-case-query"} -->
<div class="wp-block-query eh-query eh-case-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-case-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-case-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-case-card__image"} /--><!-- wp:post-terms {"term":"bidang_hukum","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":24,"moreText":"Baca analisis","showMoreOnNewLine":true,"className":"eh-card-excerpt"} /--><!-- wp:post-date {"className":"eh-meta"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada analisis yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;
