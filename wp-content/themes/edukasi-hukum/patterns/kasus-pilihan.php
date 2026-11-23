<?php
/**
 * Title: Beranda — Pilihan Minggu Ini
 * Slug: edukasi-hukum/kasus-pilihan
 * Categories: edukasi-hukum
 * Keywords: pilihan, unggulan, kartu besar, beranda
 * Block Types: core/group
 * Description: Satu kartu unggulan dan kartu pendamping dari kasus terbit terbaru.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Pilihan Minggu Ini</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Arsip pilihan &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Kartu unggulan diambil dari kasus terbit terbaru. Tidak ada konten contoh atau tanggal demo pada bagian ini.</p><!-- /wp:paragraph --><!-- wp:shortcode -->
[eh_kasus_pilihan limit="3"]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->
HTML;
