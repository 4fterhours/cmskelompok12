<?php
/**
 * Title: Agenda Terbaru
 * Slug: edukasi-hukum/kasus-trending
 * Categories: edukasi-hukum
 * Keywords: agenda, kegiatan
 * Block Types: core/group
 * Description: Agenda publik dari CPT yang sudah terdaftar; tidak menampilkan data simulasi.
 *
 * @package Edukasi_Hukum
 */

$eh_url = esc_url( home_url( '/diskusi-agenda/' ) );

echo <<<HTML
<!-- wp:group {"className":"eh-section eh-agenda-preview","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group eh-section eh-agenda-preview"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Agenda</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-link"} --><p class="eh-section-link"><a href="{$eh_url}">Diskusi &amp; agenda →</a></p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:query {"queryId":15,"query":{"perPage":3,"pages":0,"offset":0,"postType":"agenda","order":"asc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-agenda-query"} --><div class="wp-block-query eh-query eh-agenda-query"><!-- wp:post-template {"className":"eh-agenda-list","layout":{"type":"default"}} --><!-- wp:group {"className":"eh-agenda-row","layout":{"type":"default"}} --><div class="wp-block-group eh-agenda-row"><!-- wp:post-date {"className":"eh-meta","format":"j F Y"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-agenda-row__title"} /--><!-- wp:post-excerpt {"excerptLength":20,"className":"eh-agenda-row__excerpt"} /--></div><!-- /wp:group --><!-- /wp:post-template --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Agenda akan diumumkan setelah diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div><!-- /wp:query --></div><!-- /wp:group -->
HTML;