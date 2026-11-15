<?php
/**
 * Title: Beranda — Pembuka Editorial
 * Slug: edukasi-hukum/hero
 * Categories: edukasi-hukum
 * Keywords: hero, beranda, editorial
 * Block Types: core/group
 * Description: Pengantar editorial dan jalur ke arsip utama.
 *
 * @package Edukasi_Hukum
 */

$eh_kasus   = esc_url( home_url( '/bedah-kasus/' ) );
$eh_belajar = esc_url( home_url( '/belajar-dari-kasus/' ) );
$eh_media   = esc_url( home_url( '/media/' ) );
$eh_kontak  = esc_url( home_url( '/kontak-kirim-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-section--hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-section--hero"><!-- wp:group {"className":"eh-hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero"><!-- wp:group {"className":"eh-hero-copy","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero-copy"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Analisis hukum untuk publik</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Hukum dibaca dari kasusnya, bukan dari bunyi pasal saja.</h1><!-- /wp:heading -->
<!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Bedah putusan, konteks sosial, dan konsekuensi nyata dari aturan — ditulis dengan bahasa jernih untuk publik yang ingin memahami hukum tanpa jargon.</p><!-- /wp:paragraph -->
<!-- wp:buttons {"className":"eh-hero-cta"} --><div class="wp-block-buttons eh-hero-cta"><!-- wp:button {"className":"eh-btn--gold"} --><div class="wp-block-button eh-btn--gold"><a class="wp-block-button__link wp-element-button" href="{$eh_kasus}">Jelajahi Bedah Kasus</a></div><!-- /wp:button --><!-- wp:button {"className":"eh-btn--outline"} --><div class="wp-block-button eh-btn--outline"><a class="wp-block-button__link wp-element-button" href="{$eh_belajar}">Belajar dari Kasus</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-hero-edition","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero-edition" role="navigation" aria-label="Jelajahi topik"><!-- wp:paragraph {"className":"eh-panel-kicker"} --><p class="eh-panel-kicker">Jelajahi</p><!-- /wp:paragraph --><!-- wp:group {"className":"eh-edition-item","layout":{"type":"default"}} --><div class="wp-block-group eh-edition-item"><!-- wp:paragraph {"className":"eh-edition-meta"} --><p class="eh-edition-meta">01 · BEDAH KASUS</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-edition-title"} --><p class="eh-edition-title"><a href="{$eh_kasus}">Analisis kasus &amp; putusan →</a></p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:group {"className":"eh-edition-item","layout":{"type":"default"}} --><div class="wp-block-group eh-edition-item"><!-- wp:paragraph {"className":"eh-edition-meta"} --><p class="eh-edition-meta">02 · BELAJAR</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-edition-title"} --><p class="eh-edition-title"><a href="{$eh_belajar}">Pertanyaan dan penjelasan →</a></p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:group {"className":"eh-edition-item","layout":{"type":"default"}} --><div class="wp-block-group eh-edition-item"><!-- wp:paragraph {"className":"eh-edition-meta"} --><p class="eh-edition-meta">03 · MEDIA</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-edition-title"} --><p class="eh-edition-title"><a href="{$eh_media}">Video, podcast &amp; infografik →</a></p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:paragraph {"className":"eh-card-link"} --><p class="eh-card-link"><a href="{$eh_kontak}">Kirim usulan ke redaksi →</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;