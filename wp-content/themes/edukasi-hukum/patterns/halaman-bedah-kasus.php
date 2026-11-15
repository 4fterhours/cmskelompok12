<?php
/**
 * Title: Halaman — Bedah Kasus
 * Slug: edukasi-hukum/halaman-bedah-kasus
 * Categories: edukasi-hukum
 * Description: Arsip Bedah Kasus yang mengambil seluruh kartu dari CPT kasus.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-public-page","layout":{"type":"default"}} -->
<div class="wp-block-group eh-public-page"><!-- wp:group {"className":"eh-section eh-section--hero eh-public-intro","layout":{"type":"default"},"tagName":"header"} -->
<header class="wp-block-group eh-section eh-section--hero eh-public-intro"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Bedah kasus</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Kasus, putusan, dan apa yang bisa dipelajari darinya.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Analisis redaksi atas persoalan hukum yang dekat dengan kehidupan sehari-hari.</p><!-- /wp:paragraph --></header>
<!-- /wp:group --><!-- wp:group {"className":"eh-section eh-public-section eh-case-archive","layout":{"type":"default"},"anchor":"daftar-kasus","tagName":"section"} -->
<section class="wp-block-group eh-section eh-public-section eh-case-archive" id="daftar-kasus"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Analisis kasus terbaru</h2><!-- /wp:heading --></div><!-- /wp:group -->
<!-- wp:query {"queryId":31,"query":{"perPage":9,"pages":0,"offset":0,"postType":"kasus","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-case-query"} -->
<div class="wp-block-query eh-query eh-case-query"><!-- wp:post-template {"className":"eh-case-archive-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-case-row","layout":{"type":"default"}} --><div class="wp-block-group eh-case-row"><!-- wp:post-terms {"term":"bidang_hukum","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-case-row__title"} /--><!-- wp:post-excerpt {"excerptLength":28,"className":"eh-case-row__excerpt"} /--><!-- wp:post-date {"className":"eh-meta","format":"j F Y"} /--></div><!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} --><!-- wp:query-pagination-previous {"label":"Sebelumnya"} /--><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next {"label":"Berikutnya →"} /--><!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Belum ada analisis kasus yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group --></div>
<!-- /wp:group -->