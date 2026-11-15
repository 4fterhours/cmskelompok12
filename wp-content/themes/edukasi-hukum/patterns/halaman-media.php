<?php
/**
 * Title: Halaman — Media
 * Slug: edukasi-hukum/halaman-media
 * Categories: edukasi-hukum
 * Description: Galeri media edukasi dinamis dari CPT media-edukasi.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-public-page","layout":{"type":"default"}} -->
<div class="wp-block-group eh-public-page"><!-- wp:group {"className":"eh-section eh-section--hero eh-public-intro","layout":{"type":"default"},"tagName":"header"} -->
<header class="wp-block-group eh-section eh-section--hero eh-public-intro"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Media</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Belajar lewat tontonan dan penjelasan visual.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Video, podcast, dan infografik yang menjelaskan satu gagasan hukum dalam waktu singkat.</p><!-- /wp:paragraph --></header>
<!-- /wp:group --><!-- wp:group {"className":"eh-section eh-public-section eh-media-archive","layout":{"type":"default"},"anchor":"galeri-media","tagName":"section"} -->
<section class="wp-block-group eh-section eh-public-section eh-media-archive" id="galeri-media"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Arsip media</h2><!-- /wp:heading --></div><!-- /wp:group -->
<!-- wp:query {"queryId":41,"query":{"perPage":9,"pages":0,"offset":0,"postType":"media-edukasi","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-media-query"} -->
<div class="wp-block-query eh-query eh-media-query"><!-- wp:post-template {"className":"eh-query-list eh-media-grid","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-media-item","layout":{"type":"default"}} --><div class="wp-block-group eh-card eh-media-item"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-media-item__image"} /--><!-- wp:post-terms {"term":"jenis_media","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-date {"className":"eh-meta","format":"j F Y"} /--><!-- wp:post-excerpt {"excerptLength":24,"className":"eh-card-excerpt"} /--></div><!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} --><!-- wp:query-pagination-previous {"label":"Sebelumnya"} /--><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next {"label":"Berikutnya →"} /--><!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Belum ada materi media yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group --></div>
<!-- /wp:group -->