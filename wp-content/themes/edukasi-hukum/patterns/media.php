<?php
/**
 * Title: Media — Arsip Pilihan
 * Slug: edukasi-hukum/media
 * Categories: edukasi-hukum
 * Keywords: media, video, podcast
 * Block Types: core/group
 * Description: Materi media terbaru dari CPT media-edukasi.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/media/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-media-preview","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section eh-media-preview"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Media</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Jelajahi semua →</a></p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:query {"queryId":16,"query":{"perPage":3,"pages":0,"offset":0,"postType":"media-edukasi","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-media-query"} --><div class="wp-block-query eh-query eh-media-query"><!-- wp:post-template {"className":"eh-query-list eh-media-grid","layout":{"type":"default"}} --><!-- wp:group {"className":"eh-card eh-media-item","layout":{"type":"default"}} --><div class="wp-block-group eh-card eh-media-item"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","className":"eh-media-item__image"} /--><!-- wp:post-terms {"term":"jenis_media","className":"eh-badge"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--></div><!-- /wp:group --><!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Materi media akan tampil di sini setelah diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div><!-- /wp:query --></div><!-- /wp:group -->
HTML;