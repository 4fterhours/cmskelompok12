<?php
/**
 * Title: Header — Navigasi FigCraft
 * Slug: edukasi-hukum/header-bar
 * Categories: edukasi-hukum
 * Keywords: header, navigasi, logo, menu mobile
 * Block Types: core/template-part/header
 * Description: Identitas editorial dan navigasi responsif WordPress native.
 *
 * @package Edukasi_Hukum
 */

$eh_home    = esc_url( home_url( '/' ) );
$eh_kasus   = esc_url( home_url( '/bedah-kasus/' ) );
$eh_belajar = esc_url( home_url( '/belajar-dari-kasus/' ) );
$eh_media   = esc_url( home_url( '/media/' ) );
$eh_diskusi = esc_url( home_url( '/diskusi-agenda/' ) );
$eh_kontak  = esc_url( home_url( '/kontak-kirim-kasus/' ) );
?>
<!-- wp:group {"align":"full","className":"eh-header","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull eh-header"><!-- wp:group {"className":"eh-header-inner","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group eh-header-inner"><!-- wp:paragraph {"className":"eh-skip"} --><p class="eh-skip"><a href="#eh-main">Langsung ke konten</a></p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-logo"} --><p class="eh-logo"><a href="<?php echo $eh_home; ?>"><svg class="eh-logo__mark" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><rect x="1" y="1" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1"/><path d="M5 5h10M5 9h7M5 13h10M5 17h6" fill="none" stroke="currentColor" stroke-width="1"/></svg><span>Edukasi <span class="eh-logo__accent">Hukum</span></span></a></p><!-- /wp:paragraph --><!-- wp:navigation {"overlayMenu":"mobile","className":"eh-nav","ariaLabel":"Navigasi utama","layout":{"type":"flex","justifyContent":"right","flexWrap":"nowrap"}} -->
<!-- wp:navigation-link {"label":"Bedah Kasus","url":"<?php echo $eh_kasus; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Belajar dari Kasus","url":"<?php echo $eh_belajar; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Media","url":"<?php echo $eh_media; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Diskusi \u0026 Agenda","url":"<?php echo $eh_diskusi; ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Kontak","url":"<?php echo $eh_kontak; ?>","kind":"custom"} /-->
<!-- /wp:navigation --><!-- wp:buttons {"className":"eh-header-cta"} -->
<div class="wp-block-buttons eh-header-cta"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo $eh_kontak; ?>#usulan">Kirim Kasus</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
