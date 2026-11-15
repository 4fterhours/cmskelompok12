<?php
/**
 * Title: Beranda — Kirim Usulan
 * Slug: edukasi-hukum/cta
 * Categories: edukasi-hukum
 * Keywords: cta, kontak, kirim kasus
 * Block Types: core/group
 * Description: Ajakan editorial untuk mengirimkan pertanyaan atau usulan kasus.
 *
 * @package Edukasi_Hukum
 */

$eh_kontak = esc_url( home_url( '/kontak-kirim-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--cta eh-home-cta","layout":{"type":"constrained","contentSize":"1200px"},"tagName":"section"} -->
<section class="wp-block-group eh-section eh-section--cta eh-home-cta"><!-- wp:group {"className":"eh-home-cta__inner","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-home-cta__inner"><!-- wp:group {"className":"eh-home-cta__copy","layout":{"type":"default"}} --><div class="wp-block-group eh-home-cta__copy"><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Punya pertanyaan hukum yang belum terjawab?</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Kirim pertanyaan atau usulan kasus. Redaksi meninjau setiap kiriman sebelum dipertimbangkan untuk dibahas.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{$eh_kontak}">Kirim kasus</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
HTML;