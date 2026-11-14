<?php
/**
 * Title: Footer — FigCraft Editorial
 * Slug: edukasi-hukum/footer-columns
 * Categories: edukasi-hukum
 * Keywords: footer, menu, disclaimer
 * Block Types: core/template-part/footer
 * Description: Footer minimal dengan identitas, navigasi, dan disclaimer hukum.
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
<!-- wp:group {"align":"full","className":"eh-footer","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull eh-footer"><!-- wp:group {"className":"eh-footer-inner","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-inner"><!-- wp:columns {"className":"eh-footer-grid"} -->
<div class="wp-block-columns eh-footer-grid"><!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph {"className":"eh-footer-title"} --><p class="eh-footer-title"><a href="<?php echo $eh_home; ?>"><svg class="eh-logo__mark" viewBox="0 0 20 20" aria-hidden="true"><rect x="1" y="1" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1"/><path d="M5 5h10M5 9h7M5 13h10M5 17h6" fill="none" stroke="currentColor" stroke-width="1"/></svg><span>Edukasi <span class="eh-logo__accent">Hukum</span></span></a></p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Pendidikan hukum untuk publik. Membaca aturan lewat kasus, konteks, dan kehidupan sehari-hari.</p><!-- /wp:paragraph --></div>
<!-- /wp:column --><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Jelajahi</h2><!-- /wp:heading --><!-- wp:list {"className":"eh-footer-list"} -->
<ul class="wp-block-list eh-footer-list"><!-- wp:list-item --><li><a href="<?php echo $eh_kasus; ?>">Bedah Kasus</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_belajar; ?>">Belajar dari Kasus</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_media; ?>">Media</a></li><!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Berpartisipasi</h2><!-- /wp:heading --><!-- wp:list {"className":"eh-footer-list"} -->
<ul class="wp-block-list eh-footer-list"><!-- wp:list-item --><li><a href="<?php echo $eh_diskusi; ?>">Diskusi &amp; Agenda</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kontak; ?>">Kontak</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kontak; ?>#usulan">Kirim Kasus</a></li><!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --><!-- wp:separator {"className":"eh-footer-rule"} --><hr class="wp-block-separator eh-footer-rule"/><!-- /wp:separator --><!-- wp:group {"className":"eh-footer-bottom","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-footer-bottom"><!-- wp:paragraph --><p>&copy; <!-- wp:current-year /--> Edukasi Hukum</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-footer-disclaimer"} --><p class="eh-footer-disclaimer">Materi edukasi bukan nasihat hukum profesional.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
