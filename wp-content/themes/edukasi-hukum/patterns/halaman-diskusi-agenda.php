<?php
/**
 * Title: Halaman — Diskusi dan Agenda
 * Slug: edukasi-hukum/halaman-diskusi-agenda
 * Categories: edukasi-hukum
 * Description: Konten Diskusi dan Agenda dengan agenda dinamis dari CPT agenda dan penanda fitur yang belum tersedia.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-section eh-section--hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section eh-section--hero"><!-- wp:group {"className":"eh-hero","layout":{"type":"default"}} -->
<div class="wp-block-group eh-hero"><!-- wp:paragraph {"className":"eh-hero-kicker"} --><p class="eh-hero-kicker">Diskusi &amp; agenda / belajar bersama</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"eh-hero-title"} --><h1 class="wp-block-heading eh-hero-title">Ruang untuk bertanya dan bertukar perspektif.</h1><!-- /wp:heading -->
<!-- wp:paragraph {"className":"eh-hero-lead"} --><p class="eh-hero-lead">Jelajahi kegiatan dan topik diskusi yang direncanakan. Agenda terbaru ditampilkan dari data yang diterbitkan. Formulir pertanyaan tersedia jika layanan aktif.</p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"eh-chips"} --><p class="eh-chips"><a href="#agenda">Lihat agenda</a> <a href="#diskusi">Topik diskusi</a></p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"agenda"} -->
<div class="wp-block-group eh-section eh-public-section" id="agenda"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Agenda kegiatan</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-section-intro"} --><p class="eh-section-intro">Agenda terbaru ditampilkan lebih dahulu. Gunakan halaman berikutnya untuk menemukan agenda yang lebih lama.</p><!-- /wp:paragraph -->
<!-- wp:query {"queryId":23,"query":{"perPage":9,"pages":0,"offset":0,"postType":"agenda","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"eh-query eh-agenda-query"} -->
<div class="wp-block-query eh-query eh-agenda-query"><!-- wp:post-template {"className":"eh-query-list","layout":{"type":"default"}} -->
<!-- wp:group {"className":"eh-card eh-agenda-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card eh-agenda-card"><!-- wp:post-title {"level":3,"isLink":true,"className":"eh-card-title"} /--><!-- wp:post-date {"className":"eh-meta"} /--><!-- wp:post-excerpt {"excerptLength":24,"moreText":"Baca Selengkapnya","showMoreOnNewLine":true,"className":"eh-card-excerpt eh-agenda-card__excerpt"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --><!-- wp:query-pagination {"className":"eh-pagination","layout":{"type":"flex","justifyContent":"space-between"}} -->
<!-- wp:query-pagination-previous {"label":"Agenda lebih baru"} /-->
<!-- wp:query-pagination-numbers /-->
<!-- wp:query-pagination-next {"label":"Agenda lebih lama"} /-->
<!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:paragraph --><p>Belum ada agenda yang diterbitkan.</p><!-- /wp:paragraph --><!-- /wp:query-no-results --></div>
<!-- /wp:query -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"diskusi"} -->
<div class="wp-block-group eh-section eh-public-section" id="diskusi"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Topik untuk didiskusikan</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-grid","layout":{"type":"default"}} -->
<div class="wp-block-group eh-grid"><!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">TOPIK CONTOH</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Apa yang perlu dicatat saat barang tidak sesuai?</h3><!-- /wp:heading -->
<!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Mulai dari deskripsi produk, bukti transaksi, dan percakapan dengan penjual.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">TOPIK CONTOH</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"eh-card-title"} --><h3 class="wp-block-heading eh-card-title">Mengapa kronologi penting?</h3><!-- /wp:heading -->
<!-- wp:paragraph {"className":"eh-card-excerpt"} --><p class="eh-card-excerpt">Urutan peristiwa membantu membedakan apa yang diketahui dan apa yang masih perlu ditanyakan.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"eh-notice"} --><p class="eh-notice">Tata tertib: hormati pendapat orang lain, hindari tuduhan, dan jangan membagikan data pribadi. Diskusi dan moderasi komentar belum tersedia di halaman demonstrasi ini.</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"polling"} -->
<div class="wp-block-group eh-section eh-public-section" id="polling"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Polling opini kasus</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:paragraph {"className":"eh-badge"} --><p class="eh-badge">DEMONSTRASI · PILIHAN LOKAL</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>Pilihan hanya tersimpan di browser ini dan tidak dihitung sebagai hasil polling seluruh pengunjung. Menghapus data browser dapat menghapus pilihan tersebut.</p><!-- /wp:paragraph -->
<!-- wp:html -->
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
<!-- /wp:html -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-section eh-public-section","layout":{"type":"default"},"anchor":"pertanyaan"} -->
<div class="wp-block-group eh-section eh-public-section" id="pertanyaan"><!-- wp:group {"className":"eh-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group eh-section-head"><!-- wp:heading {"level":2,"className":"eh-section-title"} --><h2 class="wp-block-heading eh-section-title">Punya pertanyaan?</h2><!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"eh-card","layout":{"type":"default"}} -->
<div class="wp-block-group eh-card"><!-- wp:shortcode -->
[eh_question_form]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
