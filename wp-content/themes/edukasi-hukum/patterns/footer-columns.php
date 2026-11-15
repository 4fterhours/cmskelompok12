<?php
/**
 * Title: Footer — Edukasi Hukum
 * Slug: edukasi-hukum/footer-columns
 * Categories: edukasi-hukum
 * Keywords: footer, menu, kontak
 * Block Types: core/template-part/footer
 * Description: Footer ringkas dengan navigasi konten dan informasi editorial.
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
<!-- wp:group {"tagName":"footer","align":"full","className":"eh-footer","layout":{"type":"default"}} -->
<footer class="wp-block-group eh-footer alignfull" id="eh-footer"><!-- wp:group {"className":"eh-footer-inner","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-footer-inner"><!-- wp:group {"className":"eh-footer-grid","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-grid"><!-- wp:group {"className":"eh-footer-col eh-footer-brand","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col eh-footer-brand"><!-- wp:paragraph {"className":"eh-footer-title"} --><p class="eh-footer-title"><a href="<?php echo $eh_home; ?>">Edukasi Hukum</a></p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Membaca hukum lewat kasus dan konteks sosialnya. Ditulis untuk publik, dengan bahasa yang jernih.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-footer-col","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Jelajahi</h2><!-- /wp:heading --><!-- wp:list {"className":"eh-footer-list"} -->
<ul class="wp-block-list eh-footer-list"><!-- wp:list-item --><li><a href="<?php echo $eh_home; ?>">Beranda</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kasus; ?>">Bedah Kasus</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_belajar; ?>">Belajar dari Kasus</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_media; ?>">Media</a></li><!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-footer-col","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Sumber</h2><!-- /wp:heading --><!-- wp:list {"className":"eh-footer-list"} -->
<ul class="wp-block-list eh-footer-list"><!-- wp:list-item --><li><a href="<?php echo $eh_diskusi; ?>">Diskusi &amp; Agenda</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kontak; ?>">Kirim Kasus</a></li><!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-footer-col eh-footer-about","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col eh-footer-about"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Tentang</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Pendidikan hukum untuk publik.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --><!-- wp:separator {"className":"eh-footer-rule"} --><hr class="wp-block-separator has-alpha-channel-opacity eh-footer-rule"/><!-- /wp:separator --><!-- wp:group {"className":"eh-footer-bottom","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-footer-bottom"><!-- wp:paragraph --><p>© 2026 Edukasi Hukum</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Pendidikan hukum untuk publik · tanpa iklan</p><!-- /wp:paragraph --><!-- wp:paragraph --><p><a href="<?php echo $eh_home; ?>#eh-main">Kembali ke atas ↑</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
</div><!-- /wp:group -->
</footer><!-- /wp:group -->