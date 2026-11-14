<?php
/**
 * Title: Beranda — Hero Editorial
 * Slug: edukasi-hukum/hero
 * Categories: edukasi-hukum
 * Keywords: hero, beranda, editorial
 * Block Types: core/group
 * Description: Pembuka editorial FigCraft dengan topik aktual dari taxonomy WordPress.
 *
 * @package Edukasi_Hukum
 */

$eh_kasus   = esc_url( home_url( '/bedah-kasus/' ) );
$eh_belajar = esc_url( home_url( '/belajar-dari-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-section--hero"><!-- wp:columns {"className":"eh-hero-cols","verticalAlignment":"bottom"} -->
<div class="wp-block-columns eh-hero-cols are-vertically-aligned-bottom"><!-- wp:column {"width":"68%"} -->
<div class="wp-block-column" style="flex-basis:68%"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker"><span class="eh-copy-desktop">ANALISIS HUKUM UNTUK PUBLIK</span><span class="eh-copy-mobile">HUKUM &amp; KEHIDUPAN</span></p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title"><span class="eh-copy-desktop">Hukum dibaca dari<br>kasusnya, bukan dari<br>bunyi pasal saja.</span><span class="eh-copy-mobile">Hukum yang menjelaskan hidup sehari-hari.</span></h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead"><span class="eh-copy-desktop">Bedah putusan, konteks sosial, dan konsekuensi nyata dari aturan — ditulis dengan bahasa jernih untuk publik yang ingin memahami hukum tanpa jargon.</span><span class="eh-copy-mobile">Membaca aturan lewat kasus nyata, tanpa jargon yang tidak perlu.</span></p><!-- /wp:paragraph --><!-- wp:buttons {"className":"eh-hero-cta"} -->
<div class="wp-block-buttons eh-hero-cta"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{$eh_kasus}">Jelajahi Bedah Kasus</a></div><!-- /wp:button --><!-- wp:button {"className":"eh-btn--outline"} --><div class="wp-block-button eh-btn--outline"><a class="wp-block-button__link wp-element-button" href="{$eh_belajar}">Belajar dari Kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --><!-- wp:column {"width":"32%","className":"eh-hero-aside"} -->
<div class="wp-block-column eh-hero-aside" style="flex-basis:32%"><!-- wp:group {"className":"eh-hero-panel","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero-panel"><!-- wp:paragraph {"className":"eh-panel-kicker"} --><p class="eh-panel-kicker">JELAJAHI BERDASARKAN ISU</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-panel-title"} --><h2 class="wp-block-heading eh-panel-title">Bidang hukum</h2><!-- /wp:heading --><!-- wp:tag-cloud {"taxonomy":"bidang_hukum","number":12,"showTagCounts":false,"smallestFontSize":11,"largestFontSize":11,"className":"eh-chips"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
HTML;
