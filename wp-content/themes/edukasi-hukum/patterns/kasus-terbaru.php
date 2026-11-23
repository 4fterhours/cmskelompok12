<?php
/**
 * Title: Beranda — Bedah Kasus Terbaru
 * Slug: edukasi-hukum/kasus-terbaru
 * Categories: edukasi-hukum
 * Keywords: kasus terbaru, kartu, beranda, bedah kasus
 * Block Types: core/group
 * Description: Grid tiga kartu kasus terbaru dari CPT kasus, dengan featured image, bidang hukum, tanggal, dan excerpt.
 *
 * @package Edukasi_Hukum
 */

$eh_home = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Bedah Kasus Terbaru</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_home}">Lihat semua &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":31,"query":{"perPage":3,"pages":0,"offset":0,"postType":"kasus","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-case-query"} -->
<div class="wp-block-query eh-query eh-case-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-case-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-case-card"><!-- wp:shortcode -->
[eh_case_card_media]
<!-- /wp:shortcode --><!-- wp:post-terms {"term":"bidang_hukum","className":"eh-badge eh-case-card__terms"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-date {"className":"eh-meta"} /--><!-- wp:post-excerpt {"excerptLength":26,"moreText":"Baca Selengkapnya","showMoreOnNewLine":true,"className":"eh-card-excerpt eh-case-card__excerpt"} /--><!-- wp:post-terms {"term":"status_kasus","className":"eh-badge eh-case-card__status"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada kasus yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;
