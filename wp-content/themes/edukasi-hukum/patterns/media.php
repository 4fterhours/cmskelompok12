<?php
/**
 * Title: Beranda — Media Edukasi
 * Slug: edukasi-hukum/media
 * Categories: edukasi-hukum
 * Keywords: media, video, infografis, beranda
 * Block Types: core/group
 * Description: Pratinjau tiga media terbit terbaru dalam layout editorial 58/42.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/media/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Media Edukasi</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Semua media &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Tiga media terbit terbaru dari Dashboard, dalam format video, infografis, podcast, PDF, atau foto.</p><!-- /wp:paragraph --><!-- wp:shortcode -->
[eh_home_media]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->
HTML;
