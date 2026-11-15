<?php
/**
 * Title: Halaman — Belajar dari Kasus
 * Slug: edukasi-hukum/halaman-belajar-dari-kasus
 * Categories: edukasi-hukum
 * Description: Arsip edukasi dinamis menggunakan tulisan WordPress terbaru, sembilan per halaman.
 *
 * @package Edukasi_Hukum
 */

$eh_home = esc_url( home_url( '/' ) );
?>
<!-- wp:group {"className":"eh-public-page","layout":{"type":"default"}} -->
<div class="wp-block-group eh-public-page"><!-- wp:group {"className":"eh-section eh-section--hero eh-public-intro","layout":{"type":"default"},"tagName":"header"} -->
<header class="wp-block-group eh-section eh-section--hero eh-public-intro"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Belajar dari kasus</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Pertanyaan kecil yang membuka pemahaman hukum.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Tulisan terbaru lebih dahulu. Sembilan materi per halaman, dengan navigasi arsip WordPress.</p><!-- /wp:paragraph --></header>
<!-- /wp:group --><!-- wp:group {"className":"eh-section eh-public-section eh-article-section","layout":{"type":"default"},"anchor":"artikel-edukasi","tagName":"section"} -->
<section class="wp-block-group eh-section eh-public-section eh-article-section" id="artikel-edukasi"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Tulisan terbaru</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_home}">Beranda →</a></p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:query {"queryId":22,"query":{"perPage":9,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-article-query"} -->
<div class="wp-block-query eh-query eh-article-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-article-card","layout":{"type":"default"}} --><div class="wp-block-group eh-card eh-article-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-article-card__image"} /--><!-- wp:post-terms {"term":"category","className":"eh-badge eh-article-card__categories"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-date {"className":"eh-meta","format":"j F Y"} /--><!-- wp:post-excerpt {"excerptLength":24,"moreText":"Baca tulisan →","showMoreOnNewLine":true,"className":"eh-card-excerpt eh-article-card__excerpt"} /--></div><!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} --><!-- wp:query-pagination-previous {"label":"Tulisan lebih baru"} /--><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next {"label":"Tulisan lebih lama"} /--><!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Belum ada tulisan yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group --></div>
<!-- /wp:group -->
<?php
