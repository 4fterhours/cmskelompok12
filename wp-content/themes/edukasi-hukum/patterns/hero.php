<?php
/**
 * Title: Beranda — Hero
 * Slug: edukasi-hukum/hero
 * Categories: edukasi-hukum
 * Keywords: hero, beranda, edukasi hukum, cta
 * Block Types: core/group
 * Description: Panel pembuka beranda dengan judul editorial, dua ajakan bertindak, chip bidang hukum, dan ringkasan statistik demo.
 *
 * @package Edukasi_Hukum
 */

$eh_kasus = esc_url( home_url( '/bedah-kasus/' ) );
$eh_pidana = esc_url( home_url( '/bedah-kasus/?eh_bidang=pidana#daftar-kasus' ) );
$eh_perdata = esc_url( home_url( '/bedah-kasus/?eh_bidang=perdata#daftar-kasus' ) );
$eh_ite = esc_url( home_url( '/bedah-kasus/?eh_bidang=ite#daftar-kasus' ) );
$eh_konsumen = esc_url( home_url( '/bedah-kasus/?eh_bidang=konsumen#daftar-kasus' ) );
$eh_ketenagakerjaan = esc_url( home_url( '/bedah-kasus/?eh_bidang=ketenagakerjaan#daftar-kasus' ) );
$eh_kontak = esc_url( home_url( '/kontak-kirim-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--hero","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section eh-section--hero"><!-- wp:group {"className":"eh-hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero"><!-- wp:columns {"verticalAlignment":"center","className":"eh-hero-cols"} -->
<div class="wp-block-columns eh-hero-cols are-vertically-aligned-center"><!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Platform Edukasi &amp; Analisis Kasus Hukum</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Hukum jadi lebih mudah dipahami, satu kasus demi satu kasus.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Kami membedah persoalan hukum lewat cerita yang runtut: kronologi, dasar hukum, putusan, dan pelajaran praktis untuk kehidupan sehari-hari.</p><!-- /wp:paragraph --><!-- wp:buttons {"className":"eh-hero-cta"} -->
<div class="wp-block-buttons eh-hero-cta"><!-- wp:button {"className":"eh-btn\u002d\u002dgold"} --><div class="wp-block-button eh-btn--gold"><a class="wp-block-button__link wp-element-button" href="{$eh_kasus}">Jelajahi Bedah Kasus</a></div><!-- /wp:button --><!-- wp:button {"className":"eh-btn\u002d\u002doutline"} --><div class="wp-block-button eh-btn--outline"><a class="wp-block-button__link wp-element-button" href="{$eh_kontak}">Kirim Kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --><!-- wp:paragraph {"className":"eh-chips"} --><p class="eh-chips"><span>Bidang hukum:</span> <a href="{$eh_pidana}">Pidana</a> <a href="{$eh_perdata}">Perdata</a> <a href="{$eh_ite}">ITE</a> <a href="{$eh_konsumen}">Konsumen</a> <a href="{$eh_ketenagakerjaan}">Ketenagakerjaan</a></p><!-- /wp:paragraph --></div>
<!-- /wp:column --><!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:group {"className":"eh-hero-panel","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero-panel"><!-- wp:paragraph {"className":"eh-panel-kicker"} --><p class="eh-panel-kicker">Data demo</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-panel-title"} --><p class="eh-panel-title">Ringkasan platform</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-stat"} --><p class="eh-stat"><span class="eh-num">3</span><span class="eh-stat-label">konten contoh siap dijelajahi</span></p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-stat"} --><p class="eh-stat"><span class="eh-num">4</span><span class="eh-stat-label">tahap alur di setiap bedah kasus</span></p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-hero-note"} --><p class="eh-hero-note">Angka ini adalah data demonstrasi, bukan statistik produksi.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;