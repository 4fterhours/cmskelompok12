<?php
/**
 * Title: Beranda — Bedah Kasus Terbaru
 * Slug: edukasi-hukum/kasus-terbaru
 * Categories: edukasi-hukum
 * Keywords: kasus terbaru, CPT kasus, beranda
 * Block Types: core/group
 * Description: Daftar tiga kasus publik terbaru dari CPT kasus.
 *
 * @package Edukasi_Hukum
 */

$eh_home = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-home-cases","layout":{"type":"default"},"anchor":"bedah-kasus"} -->
<div class="wp-block-group eh-section eh-home-cases" id="bedah-kasus"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><div class="eh-section-heading"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">BEDAH KASUS</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Analisis kasus &amp; putusan</h2><!-- /wp:heading --></div><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_home}">Lihat semua <span aria-hidden="true">→</span></a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":23,"query":{"perPage":3,"pages":0,"offset":0,"postType":"kasus","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-case-query eh-home-case-query"} -->
<div class="wp-block-query eh-query eh-case-query eh-home-case-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-case-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-case-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-case-card__image"} /--><!-- wp:post-terms {"term":"bidang_hukum","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":30,"showMoreOnNewLine":true,"moreText":"Baca analisis","className":"eh-card-excerpt"} /--><!-- wp:post-date {"className":"eh-meta"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada analisis kasus yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;
