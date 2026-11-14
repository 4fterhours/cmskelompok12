<?php
/**
 * Title: Beranda — Media Terbaru
 * Slug: edukasi-hukum/media
 * Categories: edukasi-hukum
 * Keywords: media, video, infografis, beranda
 * Block Types: core/group
 * Description: Tiga media publik terbaru dari CPT media-edukasi.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/media/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--secondary eh-home-media","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-section--secondary eh-home-media"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Media Edukasi</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Semua media</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":72,"query":{"perPage":3,"pages":0,"offset":0,"postType":"media-edukasi","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-media-query"} -->
<div class="wp-block-query eh-query eh-media-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-media-card-entry","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-media-card-entry"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-media-entry-image"} /--><!-- wp:post-terms {"term":"jenis_media","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":20,"moreText":"Buka media","showMoreOnNewLine":true,"className":"eh-card-excerpt"} /--><!-- wp:post-date {"className":"eh-meta"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada media yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;
