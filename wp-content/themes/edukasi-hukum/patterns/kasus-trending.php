<?php
/**
 * Title: Beranda — Bidang Hukum
 * Slug: edukasi-hukum/kasus-trending
 * Categories: edukasi-hukum
 * Keywords: bidang hukum, taxonomy, topik
 * Block Types: core/group
 * Description: Jelajahi bidang hukum yang sudah digunakan pada analisis terbit.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-topic-section","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-topic-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Jelajahi Bidang Hukum</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Telusuri analisis</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:tag-cloud {"taxonomy":"bidang_hukum","number":30,"showTagCounts":false,"smallestFontSize":11,"largestFontSize":11,"className":"eh-filter-tabs"} /--></div>
<!-- /wp:group -->
HTML;
