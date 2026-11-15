<?php
/**
 * Title: Beranda — Bedah Kasus
 * Slug: edukasi-hukum/kasus-pilihan
 * Categories: edukasi-hukum
 * Keywords: kasus, analisis, beranda
 * Block Types: core/group
 * Description: Tiga kasus terbit terbaru dari CPT kasus, tanpa konten contoh yang dikodekan.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-home-cases","layout":{"type":"constrained","contentSize":"1200px"},"tagName":"section"} -->
<section class="wp-block-group eh-section eh-home-cases"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:group {"className":"eh-section-label","layout":{"type":"flex","flexWrap":"nowrap"}} --><div class="wp-block-group eh-section-label"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Bedah Kasus</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Analisis kasus &amp; putusan</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Lihat semua →</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":13,"query":{"perPage":3,"pages":0,"offset":0,"postType":"kasus","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-home-case-query"} -->
<div class="wp-block-query eh-query eh-home-case-query"><!-- wp:post-template {"className":"eh-grid eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-case-card","layout":{"type":"default"}} --><div class="wp-block-group eh-card eh-case-card"><!-- wp:post-terms {"term":"bidang_hukum","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":22,"moreText":"Baca analisis →","showMoreOnNewLine":true,"className":"eh-card-excerpt"} /--></div><!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-edition-empty"} --><p class="eh-edition-empty">Kasus yang telah diterbitkan akan tampil di sini.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group -->
HTML;