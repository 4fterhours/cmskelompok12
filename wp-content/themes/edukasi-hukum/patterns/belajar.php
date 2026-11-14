<?php
/**
 * Title: Beranda — Artikel Terbaru
 * Slug: edukasi-hukum/belajar
 * Categories: edukasi-hukum
 * Keywords: belajar, artikel terbaru, beranda, posts
 * Block Types: core/group
 * Description: Tiga WordPress Posts terbaru, dibaca dari sumber konten yang sudah ada.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/belajar-dari-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--secondary eh-home-articles","layout":{"type":"default"},"anchor":"terbaru"} -->
<div class="wp-block-group eh-section eh-section--secondary eh-home-articles" id="terbaru"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><div class="eh-section-heading"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">TERBARU</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Tiga tulisan terakhir</h2><!-- /wp:heading --></div><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Lihat semua tulisan <span aria-hidden="true">→</span></a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":21,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-article-query"} -->
<div class="wp-block-query eh-query eh-article-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-article-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-article-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-article-card__image"} /--><!-- wp:post-terms {"term":"topik","className":"eh-badge eh-article-card__categories"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":24,"showMoreOnNewLine":true,"moreText":"Baca analisis","className":"eh-card-excerpt eh-article-card__excerpt"} /--><!-- wp:post-date {"className":"eh-meta"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada tulisan yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;
