<?php
/**
 * Title: Beranda — Tiga Tulisan Terbaru
 * Slug: edukasi-hukum/belajar
 * Categories: edukasi-hukum
 * Keywords: terbaru, artikel, beranda
 * Block Types: core/group
 * Description: Tiga tulisan terbaru dari WordPress Posts; kartu dan tautan mengikuti konten terbit.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/belajar-dari-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-home-latest","layout":{"type":"constrained","contentSize":"1200px"},"tagName":"section"} -->
<section class="wp-block-group eh-section eh-home-latest"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:group {"className":"eh-section-label","layout":{"type":"flex","flexWrap":"nowrap"}} --><div class="wp-block-group eh-section-label"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Terbaru</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Tiga tulisan terakhir</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Lihat semua tulisan →</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":21,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-article-query eh-home-article-query"} -->
<div class="wp-block-query eh-query eh-article-query eh-home-article-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-article-card","layout":{"type":"default"}} --><div class="wp-block-group eh-card eh-article-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-article-card__image"} /--><!-- wp:post-terms {"term":"category","className":"eh-badge eh-article-card__categories"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":24,"moreText":"Baca Selengkapnya","showMoreOnNewLine":true,"className":"eh-card-excerpt eh-article-card__excerpt"} /--><!-- wp:post-date {"className":"eh-meta","format":"j F Y"} /--></div><!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-edition-empty"} --><p class="eh-edition-empty">Tulisan terbaru akan tampil di sini.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group -->
HTML;