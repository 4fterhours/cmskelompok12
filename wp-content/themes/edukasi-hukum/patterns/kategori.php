<?php
/**
 * Title: Beranda — Telusuri Bidang Hukum
 * Slug: edukasi-hukum/kategori
 * Categories: edukasi-hukum
 * Keywords: kategori, bidang hukum, pidana, perdata, ite, konsumen, ketenagakerjaan
 * Block Types: core/group
 * Description: Lima kartu bidang hukum dengan angka editorial, deskripsi singkat, dan tautan jelajah.
 *
 * @package Edukasi_Hukum
 */

$eh_url             = esc_url( home_url( '/bedah-kasus/' ) );
$eh_pidana          = esc_url( home_url( '/bedah-kasus/?eh_bidang=pidana#daftar-kasus' ) );
$eh_perdata         = esc_url( home_url( '/bedah-kasus/?eh_bidang=perdata#daftar-kasus' ) );
$eh_ite             = esc_url( home_url( '/bedah-kasus/?eh_bidang=ite#daftar-kasus' ) );
$eh_konsumen        = esc_url( home_url( '/bedah-kasus/?eh_bidang=konsumen#daftar-kasus' ) );
$eh_ketenagakerjaan = esc_url( home_url( '/bedah-kasus/?eh_bidang=ketenagakerjaan#daftar-kasus' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Telusuri Berdasarkan Bidang Hukum</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Semua bidang &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-grid eh-grid--kategori","layout":{"type":"default"}} -->
<div class="wp-block-group eh-grid eh-grid--kategori"><!-- wp:group {"className":"eh-card eh-card--kategori","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--kategori"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">01</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Pidana</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Memahami unsur perbuatan, proses pembuktian, dan tahapan peradilan pidana.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-card-link"} --><p class="eh-card-link"><a href="{$eh_pidana}">Jelajahi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card eh-card--kategori","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--kategori"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">02</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Perdata</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Sengketa antarpihak: kontrak, utang, waris, tanah, dan hubungan keluarga.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-card-link"} --><p class="eh-card-link"><a href="{$eh_perdata}">Jelajahi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card eh-card--kategori","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--kategori"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">03</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">ITE</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Hukum informasi &amp; transaksi elektronik: jejak digital, data pribadi, dan konten daring.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-card-link"} --><p class="eh-card-link"><a href="{$eh_ite}">Jelajahi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card eh-card--kategori","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--kategori"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">04</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Konsumen</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Hak dan kewajiban saat membeli barang atau jasa yang tidak sesuai kesepakatan.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-card-link"} --><p class="eh-card-link"><a href="{$eh_konsumen}">Jelajahi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card eh-card--kategori","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--kategori"><!-- wp:paragraph {"className":"eh-num"} --><p class="eh-num">05</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Ketenagakerjaan</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Hubungan kerja, kontrak, upah, dan pemutusan hubungan kerja.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-card-link"} --><p class="eh-card-link"><a href="{$eh_ketenagakerjaan}">Jelajahi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;