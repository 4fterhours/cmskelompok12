<?php
/**
 * Title: Beranda — Topik Belajar
 * Slug: edukasi-hukum/kategori
 * Categories: edukasi-hukum
 * Keywords: topik, taxonomy, belajar
 * Block Types: core/group
 * Description: Navigasi topik dinamis memakai taxonomy topik yang sudah tersedia.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/belajar-dari-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-home-topics","layout":{"type":"default"},"anchor":"belajar"} -->
<div class="wp-block-group eh-section eh-home-topics" id="belajar"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><div class="eh-section-heading"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">BELAJAR DARI KASUS</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Pertanyaan pemandu</h2><!-- /wp:heading --></div><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Sembilan materi per halaman <span aria-hidden="true">→</span></a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Mulai dari satu topik, lalu telusuri konsep dan penerapannya melalui artikel yang diterbitkan redaksi.</p><!-- /wp:paragraph --><!-- wp:tag-cloud {"taxonomy":"topik","number":20,"showTagCounts":false,"smallestFontSize":12,"largestFontSize":12,"className":"eh-topic-links"} /--></div>
<!-- /wp:group -->
HTML;
