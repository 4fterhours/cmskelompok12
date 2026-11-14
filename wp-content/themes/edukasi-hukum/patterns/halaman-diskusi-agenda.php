<?php
/**
 * Title: Halaman — Diskusi dan Agenda
 * Slug: edukasi-hukum/halaman-diskusi-agenda
 * Categories: edukasi-hukum
 * Description: Agenda ditarik dari CPT yang ada; polling lokal dan pertanyaan privat tetap memakai alur yang tersedia.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-page-header eh-discussion-page-header","layout":{"type":"default"}} -->
<div class="wp-block-group eh-page-header eh-discussion-page-header"><!-- wp:paragraph {"className":"eh-eyebrow"} --><p class="eh-eyebrow">Diskusi &amp; agenda / belajar bersama</p><!-- /wp:paragraph --><!-- wp:heading {"level":1,"className":"eh-page-title"} --><h1 class="wp-block-heading eh-page-title">Bertanya, mendengar, lalu membaca ulang.</h1><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-page-lead"} --><p class="eh-page-lead">Ruang untuk agenda belajar bersama dan pertanyaan yang ditinjau redaksi.</p><!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-agenda-layout","layout":{"type":"default"},"anchor":"agenda"} -->
<div class="wp-block-group eh-section eh-agenda-layout" id="agenda"><!-- wp:columns {"className":"eh-discussion-columns"} -->
<div class="wp-block-columns eh-discussion-columns"><!-- wp:column {"width":"68%"} -->
<div class="wp-block-column" style="flex-basis:68%"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">AGENDA</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Agenda terbaru</h2><!-- /wp:heading --><!-- wp:query {"queryId":61,"query":{"perPage":9,"pages":0,"offset":0,"postType":"agenda","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false},"className":"eh-query eh-agenda-query"} -->
<div class="wp-block-query eh-query eh-agenda-query"><!-- wp:post-template {"className":"eh-query-list eh-agenda-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-agenda-item","layout":{"type":"default"}} -->
<div class="wp-block-group eh-agenda-item"><!-- wp:post-date {"className":"eh-agenda-date eh-meta"} /--><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-excerpt {"excerptLength":28,"showMoreOnNewLine":true,"moreText":"Baca agenda","className":"eh-card-excerpt"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} --><!-- wp:query-pagination-previous {"label":"Agenda lebih baru"} /--><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next {"label":"Agenda lebih lama"} /--><!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:paragraph {"className":"eh-empty-state"} --><p class="eh-empty-state">Belum ada agenda yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:column --><!-- wp:column {"width":"32%","className":"eh-agenda-aside"} -->
<div class="wp-block-column eh-agenda-aside" style="flex-basis:32%"><!-- wp:group {"className":"eh-editorial-note","layout":{"type":"default"}} -->
<div class="wp-block-group eh-editorial-note"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">CARA MENGIKUTI</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Informasi kegiatan</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Baca keterangan pada setiap agenda yang diterbitkan. Informasi waktu, lokasi, dan pendaftaran mengikuti isi agenda tersebut.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-section--secondary eh-discussion-notice","layout":{"type":"default"},"anchor":"diskusi"} -->
<div class="wp-block-group eh-section eh-section--secondary eh-discussion-notice" id="diskusi"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">RUANG DISKUSI</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Diskusi publik belum tersedia.</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Pertanyaan yang dikirim melalui formulir di bawah ditinjau secara privat dan tidak ditampilkan kepada pengunjung.</p><!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-poll-section","layout":{"type":"default"},"anchor":"polling"} -->
<div class="wp-block-group eh-section eh-poll-section" id="polling"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">DEMONSTRASI · PILIHAN LOKAL</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Polling opini kasus</h2><!-- /wp:heading --></div>
<!-- /wp:group --><!-- wp:group {"className":"eh-card eh-poll-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-poll-card"><!-- wp:paragraph --><p>Pilihan hanya tersimpan di browser ini dan tidak dihitung sebagai hasil polling seluruh pengunjung. Menghapus data browser dapat menghapus pilihan tersebut.</p><!-- /wp:paragraph --><!-- wp:html -->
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
<!-- /wp:html --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-question-section","layout":{"type":"default"},"anchor":"pertanyaan"} -->
<div class="wp-block-group eh-section eh-question-section" id="pertanyaan"><!-- wp:group {"className":"eh-question-layout","layout":{"type":"default"}} -->
<div class="wp-block-group eh-question-layout"><!-- wp:paragraph {"className":"eh-section-kicker"} --><p class="eh-section-kicker">PERTANYAAN PRIVAT</p><!-- /wp:paragraph --><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Punya pertanyaan?</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Pengiriman menunggu moderasi dan tidak menjadi diskusi publik.</p><!-- /wp:paragraph --><!-- wp:group {"className":"eh-card eh-question-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-question-card"><!-- wp:shortcode -->
[eh_question_form]
<!-- /wp:shortcode --></div><!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
