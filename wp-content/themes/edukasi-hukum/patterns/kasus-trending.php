<?php
/**
 * Title: Beranda — Sedang Dibahas
 * Slug: edukasi-hukum/kasus-trending
 * Categories: edukasi-hukum
 * Keywords: trending, sedang dibahas, komentar, beranda
 * Block Types: core/group
 * Description: Daftar konten terbit dengan komentar disetujui terbanyak; tanpa jumlah komentar palsu.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/diskusi-agenda/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Sedang Dibahas</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Ikuti diskusi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Daftar ini dihitung dari komentar yang sudah disetujui pada konten terbit. Judul, jumlah komentar, dan tautan mengikuti data aktual; tidak ada angka demo.</p><!-- /wp:paragraph --><!-- wp:shortcode -->
[eh_sedang_dibahas limit="4"]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->
HTML;
