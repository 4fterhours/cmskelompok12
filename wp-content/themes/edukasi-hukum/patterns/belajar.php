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
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">SIMULASI · Panduan</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Contoh Panduan: Cara Membaca Putusan Pengadilan dalam 5 Langkah</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: mengenali bagian putusan, pihak yang berperkara, pertimbangan, dan amar putusan.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">SIMULASI</span> &middot; Bacaan 6 menit</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">SIMULASI · Artikel</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Contoh Artikel: Membedakan Perbuatan Pidana dan Pelanggaran Perdata</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: dua jalur hukum yang berbeda, dari unsur perbuatan hingga bentuk ganti rugi.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">SIMULASI</span> &middot; Bacaan 5 menit</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">SIMULASI · Checklist</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Contoh Checklist: Dokumen yang Perlu Disiapkan Sebelum Konsultasi Hukum</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: daftar awal dokumen dan kronologi singkat agar sesi konsultasi lebih terarah.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">SIMULASI</span> &middot; Bacaan 4 menit</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --><!-- wp:buttons {"className":"eh-section-action"} -->
<div class="wp-block-buttons eh-section-action"><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="{$eh_url}#glosarium">Buka Glosarium</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section eh-article-section","layout":{"type":"default"},"anchor":"artikel-edukasi-terbaru"} -->
<div class="wp-block-group eh-section eh-public-section eh-article-section" id="artikel-edukasi-terbaru"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Artikel Edukasi Terbaru</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Jelajahi semua artikel &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:query {"queryId":21,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-article-query"} -->
<div class="wp-block-query eh-query eh-article-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-article-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-article-card"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-article-card__image"} /--><!-- wp:post-terms {"term":"category","className":"eh-badge eh-article-card__categories"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-date {"className":"eh-meta"} /--><!-- wp:post-excerpt {"excerptLength":24,"moreText":"Baca Selengkapnya","showMoreOnNewLine":true,"className":"eh-card-excerpt eh-article-card__excerpt"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada artikel edukasi yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;