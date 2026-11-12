<?php
/**
 * Title: Header — Navigasi Utama
 * Slug: edukasi-hukum/header-bar
 * Categories: edukasi-hukum
 * Keywords: header, navigasi, logo
 * Block Types: core/template-part/header
 * Description: Bar header situs: tautan langsung ke konten, logo, navigasi utama, dan tombol kirim kasus.
 *
 * @package Edukasi_Hukum
 */

$eh_home     = esc_url( home_url( '/' ) );
$eh_kasus    = esc_url( home_url( '/bedah-kasus/' ) );
$eh_belajar  = esc_url( home_url( '/belajar-dari-kasus/' ) );
$eh_media    = esc_url( home_url( '/media/' ) );
$eh_diskusi  = esc_url( home_url( '/diskusi-agenda/' ) );
$eh_kontak   = esc_url( home_url( '/kontak-kirim-kasus/' ) );
?>
<!-- wp:group {"align":"full","className":"eh-header","layout":{"type":"default"}} -->
<div class="wp-block-group eh-header alignfull"><!-- wp:group {"className":"eh-header-inner","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-header-inner"><!-- wp:paragraph {"className":"eh-skip"} --><p class="eh-skip"><a href="#eh-main">Langsung ke konten</a></p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-logo"} --><p class="eh-logo"><a href="<?php echo $eh_home; ?>">Edukasi <span class="eh-logo__accent">Hukum</span></a></p><!-- /wp:paragraph --><!-- wp:navigation {"overlayMenu":"never","className":"eh-nav","ariaLabel":"Navigasi utama","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} -->
<!-- wp:navigation-link {"label":"Beranda","url":"<?php echo $eh_home; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Bedah Kasus","url":"<?php echo $eh_kasus; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Belajar dari Kasus","url":"<?php echo $eh_belajar; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Media","url":"<?php echo $eh_media; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Diskusi \u0026 Agenda","url":"<?php echo $eh_diskusi; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Kontak \u0026 Kirim Kasus","url":"<?php echo $eh_kontak; ?>","kind":"custom"} /-->
<!-- /wp:navigation --><!-- wp:buttons {"className":"eh-header-cta"} -->
<div class="wp-block-buttons eh-header-cta"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo $eh_kontak; ?>">Kirim Kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->