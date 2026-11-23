<?php
/**
 * Title: Footer — Kolom Informasi
 * Slug: edukasi-hukum/footer-columns
 * Categories: edukasi-hukum
 * Keywords: footer, menu, kontak
 * Block Types: core/template-part/footer
 * Description: Footer situs: ringkasan platform, menu utama, bidang hukum, dan kontak.
 *
 * @package Edukasi_Hukum
 */

$eh_home     = esc_url( home_url( '/' ) );
$eh_kasus    = esc_url( home_url( '/bedah-kasus/' ) );
$eh_pidana   = esc_url( home_url( '/bedah-kasus/?eh_bidang=pidana#daftar-kasus' ) );
$eh_perdata  = esc_url( home_url( '/bedah-kasus/?eh_bidang=perdata#daftar-kasus' ) );
$eh_ite      = esc_url( home_url( '/bedah-kasus/?eh_bidang=ite#daftar-kasus' ) );
$eh_konsumen = esc_url( home_url( '/bedah-kasus/?eh_bidang=konsumen#daftar-kasus' ) );
$eh_kerja    = esc_url( home_url( '/bedah-kasus/?eh_bidang=ketenagakerjaan#daftar-kasus' ) );
$eh_belajar  = esc_url( home_url( '/belajar-dari-kasus/' ) );
$eh_media    = esc_url( home_url( '/media/' ) );
$eh_diskusi  = esc_url( home_url( '/diskusi-agenda/' ) );
$eh_kontak   = esc_url( home_url( '/kontak-kirim-kasus/' ) );
?>
<!-- wp:group {"align":"full","className":"eh-footer","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer alignfull"><!-- wp:group {"className":"eh-footer-inner","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-footer-inner"><!-- wp:group {"className":"eh-footer-grid","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-grid"><!-- wp:group {"className":"eh-footer-col","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col"><!-- wp:paragraph {"className":"eh-footer-title"} --><p class="eh-footer-title">Edukasi <span class="eh-logo__accent">Hukum</span></p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Menerjemahkan persoalan hukum yang rumit menjadi cerita yang bisa diikuti siapa saja, satu kasus demi satu kasus.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-footer-note"} --><p class="eh-footer-note">Platform edukasi &amp; analisis kasus hukum.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-footer-col","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Menu</h2><!-- /wp:heading --><!-- wp:list {"className":"eh-footer-list"} -->
<ul class="wp-block-list eh-footer-list"><!-- wp:list-item --><li><a href="<?php echo $eh_home; ?>">Beranda</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kasus; ?>">Bedah Kasus</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_belajar; ?>">Belajar dari Kasus</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_media; ?>">Media</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_diskusi; ?>">Diskusi &amp; Agenda</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kontak; ?>">Kontak &amp; Kirim Kasus</a></li><!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-footer-col","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Bidang Hukum</h2><!-- /wp:heading --><!-- wp:list {"className":"eh-footer-list"} -->
<ul class="wp-block-list eh-footer-list"><!-- wp:list-item --><li><a href="<?php echo $eh_pidana; ?>">Pidana</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_perdata; ?>">Perdata</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_ite; ?>">ITE</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_konsumen; ?>">Konsumen</a></li><!-- /wp:list-item --><!-- wp:list-item --><li><a href="<?php echo $eh_kerja; ?>">Ketenagakerjaan</a></li><!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-footer-col","layout":{"type":"default"}} -->
<div class="wp-block-group eh-footer-col"><!-- wp:heading {"level":2,"className":"eh-footer-heading"} --><h2 class="wp-block-heading eh-footer-heading">Kontak</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Informasi email akan diumumkan.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-footer-note"} --><p class="eh-footer-note">Lokasi dan jam layanan akan diumumkan.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-footer-disclaimer"} --><p class="eh-footer-disclaimer"><strong>Situs ini bukan pengganti nasihat hukum profesional.</strong></p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --><!-- wp:separator {"className":"eh-footer-rule"} --><hr class="wp-block-separator has-alpha-channel-opacity eh-footer-rule"/><!-- /wp:separator --><!-- wp:group {"className":"eh-footer-bottom","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-footer-bottom"><!-- wp:paragraph --><p>&copy; 2026 Edukasi Hukum &mdash; Konten demonstrasi &ldquo;Contoh&rdquo; adalah fiksi ilustratif.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p><strong>Situs ini bukan pengganti nasihat hukum profesional.</strong></p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->