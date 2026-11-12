<?php
/**
 * Title: Beranda — Ajakan Diskusi dan Kirim Kasus
 * Slug: edukasi-hukum/cta
 * Categories: edukasi-hukum
 * Keywords: cta, diskusi, kirim kasus, beranda
 * Block Types: core/group
 * Description: Dua panel penutup beranda: ajakan mengikuti diskusi dan ajakan mengirim usulan kasus secara anonim.
 *
 * @package Edukasi_Hukum
 */

$eh_diskusi = esc_url( home_url( '/diskusi-agenda/' ) );
$eh_kontak  = esc_url( home_url( '/kontak-kirim-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--cta","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section eh-section--cta"><!-- wp:columns {"className":"eh-cta-layout"} -->
<div class="wp-block-columns eh-cta-layout"><!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:group {"className":"eh-card eh-cta-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-cta-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Diskusi</p><!-- /wp:paragraph --><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Ikuti Diskusi</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Punya sudut pandang berbeda? Lihat rancangan ruang diskusi yang santun dan berbasis alasan. Interaksi masih dalam pengembangan.</p><!-- /wp:paragraph --><!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{$eh_diskusi}">Buka Diskusi &amp; Agenda</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:column --><!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:group {"className":"eh-cta-navy","layout":{"type":"default"}} -->
<div class="wp-block-group eh-cta-navy"><!-- wp:paragraph {"className":"eh-panel-kicker"} --><p class="eh-panel-kicker">Punya cerita?</p><!-- /wp:paragraph --><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Kirim Usulan Kasus</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Lihat rancangan formulir usulan kasus. Fitur pengiriman masih dalam pengembangan.</p><!-- /wp:paragraph --><!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"eh-btn\u002d\u002dgold"} --><div class="wp-block-button eh-btn--gold"><a class="wp-block-button__link wp-element-button" href="{$eh_kontak}">Kirim Kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
HTML;