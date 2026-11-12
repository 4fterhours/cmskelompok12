<?php
/**
 * Title: Beranda — Pilihan Minggu Ini
 * Slug: edukasi-hukum/kasus-pilihan
 * Categories: edukasi-hukum
 * Keywords: pilihan, unggulan, kartu besar, beranda
 * Block Types: core/group
 * Description: Satu kartu contoh unggulan berukuran besar dan dua kartu pendamping untuk sorotan mingguan.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/bedah-kasus/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between","alignItems":"flex-end","flexWrap":"wrap"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Pilihan Minggu Ini</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Arsip pilihan &rarr;</a></p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-grid eh-grid--pilihan","layout":{"type":"default"}} -->
<div class="wp-block-group eh-grid eh-grid--pilihan"><!-- wp:group {"className":"eh-card eh-card--feature","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-card--feature"><!-- wp:group {"className":"eh-media-card eh-media-card--document","layout":{"type":"default"}} -->
<div class="wp-block-group eh-media-card eh-media-card--document"><!-- wp:paragraph {"className":"eh-media-card-label"} --><p class="eh-media-card-label">Ilustrasi contoh</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Perdata</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title eh-card-title\u002d\u002dfeature"} --><h3 class="wp-block-heading eh-card-title eh-card-title--feature">Contoh Pilihan: Perjalanan Sengketa Kontrak Proyek Renovasi Rumah</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: dari kesepakatan lisan, perubahan pekerjaan, hingga cara membaca klausul penyelesaian sengketa.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-storyline"} --><p class="eh-storyline">Kronologi &rarr; Dasar Hukum &rarr; Putusan &rarr; Pelajaran</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo &middot; Bacaan 8 menit</p><!-- /wp:paragraph --><!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="{$eh_url}">Jelajahi Bedah Kasus &rarr;</a></div><!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">ITE</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Contoh: Kapan Keluhan Publik Berubah Menjadi Gugatan?</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: membedakan kritik, laporan, dan langkah hukum atas konten di ruang digital.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Konsumen</p><!-- /wp:paragraph --><!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Contoh: Hak Konsumen Saat Produk Tidak Sesuai Deskripsi</h3><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Contoh ringkasan: langkah awal menyimpan bukti dan menyampaikan keberatan secara tertulis.</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"eh-meta"} --><p class="eh-meta"><span class="eh-demo">Contoh</span> &middot; Tanggal demo</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;