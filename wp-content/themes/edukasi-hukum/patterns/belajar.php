<?php
/**
 * Title: Beranda — Belajar dari Kasus
 * Slug: edukasi-hukum/belajar
 * Categories: edukasi-hukum
 * Keywords: belajar, edukasi, panduan, glosarium, beranda
 * Block Types: core/group
 * Description: Tiga kartu materi edukasi contoh dan tautan sekunder menuju glosarium.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/belajar-dari-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Belajar dari Kasus</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Semua materi &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-grid","layout":{"type":"default"}} -->
<div class="wp-block-group eh-grid"><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Panduan</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Panduan: Cara Membaca Putusan Pengadilan dalam 5 Langkah</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: mengenali bagian putusan, pihak yang berperkara, pertimbangan, dan amar putusan.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Bacaan 6 menit</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Artikel</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Artikel: Membedakan Perbuatan Pidana dan Pelanggaran Perdata</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: dua jalur hukum yang berbeda, dari unsur perbuatan hingga bentuk ganti rugi.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Bacaan 5 menit</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Checklist</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title"><a href="#">Contoh Checklist: Dokumen yang Perlu Disiapkan Sebelum Konsultasi Hukum</a></h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: daftar awal dokumen dan kronologi singkat agar sesi konsultasi lebih terarah.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Bacaan 4 menit</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --><!-- wp:buttons {"className":"eh-section-action"} -->
<div class="wp-block-buttons eh-section-action"><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#">Buka Glosarium</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
HTML;