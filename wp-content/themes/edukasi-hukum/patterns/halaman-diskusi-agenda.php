<?php
/**
 * Title: Halaman — Diskusi dan Agenda
 * Slug: edukasi-hukum/halaman-diskusi-agenda
 * Categories: edukasi-hukum
 * Description: Agenda terbit dari CPT, formulir pertanyaan privat, dan polling lokal yang sudah tersedia.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-public-page","layout":{"type":"default"}} -->
<div class="wp-block-group eh-public-page"><!-- wp:group {"className":"eh-section eh-section--hero eh-public-intro","layout":{"type":"default"},"tagName":"header"} -->
<header class="wp-block-group eh-section eh-section--hero eh-public-intro"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Diskusi &amp; agenda</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Bertanya, mendengar, lalu membaca ulang.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Ruang untuk pertanyaan yang belum terjawab, agenda belajar bersama, dan diskusi yang dimoderasi.</p><!-- /wp:paragraph --></header>
<!-- /wp:group --><!-- wp:group {"className":"eh-section eh-public-section eh-agenda-archive","layout":{"type":"default"},"anchor":"agenda","tagName":"section"} -->
<section class="wp-block-group eh-section eh-public-section eh-agenda-archive" id="agenda"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Agenda mendatang</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Informasi mengikuti agenda yang diterbitkan.</p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:query {"queryId":51,"query":{"perPage":9,"pages":0,"offset":0,"postType":"agenda","order":"asc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-agenda-query"} -->
<div class="wp-block-query eh-query eh-agenda-query"><!-- wp:post-template {"className":"eh-agenda-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-agenda-row","layout":{"type":"default"}} --><div class="wp-block-group eh-agenda-row"><!-- wp:post-date {"className":"eh-meta","format":"j F Y"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-agenda-row__title"} /--><!-- wp:post-excerpt {"excerptLength":30,"className":"eh-agenda-row__excerpt"} /--></div><!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} --><!-- wp:query-pagination-previous {"label":"Sebelumnya"} /--><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next {"label":"Berikutnya →"} /--><!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Agenda akan diumumkan di sini setelah diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group --><!-- wp:group {"className":"eh-section eh-public-section eh-discussion-layout","layout":{"type":"default"},"anchor":"diskusi","tagName":"section"} -->
<section class="wp-block-group eh-section eh-public-section eh-discussion-layout" id="diskusi"><!-- wp:group {"className":"eh-section-head","layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Kirim pertanyaan ke redaksi</h2><!-- /wp:heading --></div><!-- /wp:group -->
<!-- wp:group {"className":"eh-card eh-question-card","layout":{"type":"default"}} --><div class="wp-block-group eh-card eh-question-card"><!-- wp:shortcode -->
[eh_question_form]
<!-- /wp:shortcode --></div><!-- /wp:group -->
<!-- wp:group {"className":"eh-card eh-poll-card","layout":{"type":"default"},"anchor":"polling"} --><div class="wp-block-group eh-card eh-poll-card" id="polling"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">Polling lokal</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Respons polling ini hanya disimpan di browser pengunjung dan bukan hasil global.</p><!-- /wp:paragraph --><!-- wp:html -->
<div class="eh-poll" data-eh-poll>
<fieldset class="eh-poll-fieldset" disabled>
<legend>Apa yang paling membantu memahami sebuah kasus?</legend>
<div class="eh-poll-options">
<label class="eh-poll-option"><input type="radio" name="eh-poll-opini" value="kronologi"> <span>Kronologi yang runtut</span></label>
<label class="eh-poll-option"><input type="radio" name="eh-poll-opini" value="istilah"> <span>Penjelasan istilah</span></label>
<label class="eh-poll-option"><input type="radio" name="eh-poll-opini" value="praktis"> <span>Langkah praktis</span></label>
</div>
<button class="eh-poll-submit wp-element-button" type="button" disabled>Kirim Suara</button>
</fieldset>
<p class="eh-notice eh-poll-status" role="status" aria-live="polite">Polling lokal memerlukan JavaScript dan penyimpanan browser yang tersedia.</p>
</div>
<!-- /wp:html --></div><!-- /wp:group --></section>
<!-- /wp:group --></div>
<!-- /wp:group -->