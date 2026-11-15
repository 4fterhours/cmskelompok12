<?php
/**
 * Title: Header — Navigasi Editorial
 * Slug: edukasi-hukum/header-bar
 * Categories: edukasi-hukum
 * Keywords: header, navigasi, logo
 * Block Types: core/template-part/header
 * Description: Header responsif dengan navigasi utama dan ajakan kirim kasus.
 *
 * @package Edukasi_Hukum
 */

$eh_home    = esc_url( home_url( '/' ) );
$eh_kasus   = esc_url( home_url( '/bedah-kasus/' ) );
$eh_belajar = esc_url( home_url( '/belajar-dari-kasus/' ) );
$eh_media   = esc_url( home_url( '/media/' ) );
$eh_diskusi = esc_url( home_url( '/diskusi-agenda/' ) );
$eh_tentang = esc_url( home_url( '/#eh-footer' ) );
$eh_kontak  = esc_url( home_url( '/kontak-kirim-kasus/' ) );
?>
<!-- wp:group {"tagName":"header","align":"full","className":"eh-header","layout":{"type":"default"}} -->
<header class="wp-block-group eh-header alignfull"><!-- wp:group {"className":"eh-header-inner","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group eh-header-inner"><!-- wp:paragraph {"className":"eh-skip"} --><p class="eh-skip"><a href="#eh-main">Langsung ke konten</a></p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-logo"} --><p class="eh-logo"><a href="<?php echo $eh_home; ?>">Edukasi Hukum</a></p><!-- /wp:paragraph --><!-- wp:navigation {"overlayMenu":"always","className":"eh-nav","ariaLabel":"Navigasi utama","layout":{"type":"flex","justifyContent":"right","flexWrap":"nowrap"}} -->
<!-- wp:navigation-link {"label":"Bedah Kasus","url":"<?php echo $eh_kasus; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Belajar dari Kasus","url":"<?php echo $eh_belajar; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Media","url":"<?php echo $eh_media; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Diskusi","url":"<?php echo $eh_diskusi; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Tentang","url":"<?php echo $eh_tentang; ?>","kind":"custom"} /-->
<!-- /wp:navigation --><!-- wp:buttons {"className":"eh-header-cta"} -->
<div class="wp-block-buttons eh-header-cta"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo $eh_kontak; ?>">Kirim Kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->