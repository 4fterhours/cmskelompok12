<?php
/**
 * Title: Beranda — Ajakan Editorial
 * Slug: edukasi-hukum/cta
 * Categories: edukasi-hukum
 * Keywords: CTA, kirim kasus, pertanyaan
 * Block Types: core/group
 * Description: Ajakan menuju formulir pertanyaan privat dan usulan kasus.
 *
 * @package Edukasi_Hukum
 */

$eh_diskusi = esc_url( home_url( '/diskusi-agenda/#pertanyaan' ) );
$eh_kontak  = esc_url( home_url( '/kontak-kirim-kasus/#usulan' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--cta","layout":{"type":"default"},"anchor":"partisipasi"} -->
<div class="wp-block-group eh-section eh-section--cta" id="partisipasi"><!-- wp:columns {"className":"eh-cta-layout"} -->
<div class="wp-block-columns eh-cta-layout"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">RUANG UNTUK BERTANYA</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-cta-title"} --><h2 class="wp-block-heading eh-cta-title">Punya pertanyaan hukum yang belum terjawab?</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Kirim pertanyaan untuk ditinjau redaksi. Kiriman menunggu moderasi dan tidak ditampilkan kepada publik.</p><!-- /wp:paragraph --><!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"eh-btn--outline"} --><div class="wp-block-button eh-btn--outline"><a class="wp-block-button__link wp-element-button" href="{$eh_diskusi}">Kirim pertanyaan</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">USULAN UNTUK DIBEDAH</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-cta-title"} --><h2 class="wp-block-heading eh-cta-title">Punya kasus yang ingin dibaca bersama?</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Kirim kronologi singkat tanpa data pribadi yang tidak diperlukan. Redaksi meninjau setiap usulan sebelum mempertimbangkan publikasi.</p><!-- /wp:paragraph --><!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{$eh_kontak}">Kirim kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
HTML;
