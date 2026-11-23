<?php
/**
 * Title: Halaman — Bedah Kasus
 * Slug: edukasi-hukum/halaman-bedah-kasus
 * Categories: edukasi-hukum
 * Description: Halaman Bedah Kasus dinamis dengan pencarian, filter bidang, dan sorotan kasus terbaru.
 *
 * @package Edukasi_Hukum
 */
?>
<!-- wp:group {"className":"eh-case-page","layout":{"type":"default"}} -->
<div class="wp-block-group eh-case-page">
	<!-- wp:group {"className":"eh-section eh-case-hero-section","layout":{"type":"default"}} -->
	<div class="wp-block-group eh-section eh-case-hero-section">
		<!-- wp:group {"className":"eh-case-hero","layout":{"type":"default"}} -->
		<div class="wp-block-group eh-case-hero">
			<!-- wp:group {"className":"eh-case-hero__copy","layout":{"type":"default"}} -->
			<div class="wp-block-group eh-case-hero__copy">
				<!-- wp:paragraph {"className":"eh-case-hero__kicker"} -->
				<p class="eh-case-hero__kicker">Ruang belajar hukum / bedah kasus</p>
				<!-- /wp:paragraph -->
				<!-- wp:heading {"level":1,"className":"eh-case-hero__title"} -->
				<h1 class="wp-block-heading eh-case-hero__title">Memahami perkara. Menemukan perspektif.</h1>
				<!-- /wp:heading -->
				<!-- wp:paragraph {"className":"eh-case-hero__lead"} -->
				<p class="eh-case-hero__lead">Telusuri kronologi, kenali pertanyaan hukum, dan pahami bagaimana aturan diterapkan. Setiap analisis disusun agar persoalan hukum terasa lebih dekat dengan kehidupan sehari-hari.</p>
				<!-- /wp:paragraph -->
				<!-- wp:buttons {"className":"eh-case-hero__actions"} -->
				<div class="wp-block-buttons eh-case-hero__actions">
					<!-- wp:button {"className":"eh-btn--gold"} -->
					<div class="wp-block-button eh-btn--gold"><a class="wp-block-button__link wp-element-button" href="#daftar-kasus">Jelajahi kasus <span aria-hidden="true">↘</span></a></div>
					<!-- /wp:button -->
					<!-- wp:button {"className":"eh-btn--outline"} -->
					<div class="wp-block-button eh-btn--outline"><a class="wp-block-button__link wp-element-button" href="#panduan-kasus">Cara membaca analisis</a></div>
					<!-- /wp:button -->
				</div>
				<!-- /wp:buttons -->
				<!-- wp:paragraph {"className":"eh-case-hero__note"} -->
				<p class="eh-case-hero__note">Konten kasus yang ditampilkan berasal dari data terbit di platform.</p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
			<!-- wp:html -->
			<div class="eh-case-hero__visual" aria-hidden="true">
				<div class="eh-case-hero__orbit eh-case-hero__orbit--one"></div>
				<div class="eh-case-hero__orbit eh-case-hero__orbit--two"></div>
				<div class="eh-case-file eh-case-file--back"><span class="eh-case-file__tab">CATATAN ANALISIS</span><span class="eh-case-file__line"></span><span class="eh-case-file__line eh-case-file__line--short"></span><span class="eh-case-file__line"></span></div>
				<div class="eh-case-file eh-case-file--front">
					<div class="eh-case-file__top"><span>CASE / STUDY</span><span>EH—01</span></div>
					<div class="eh-case-file__seal">EH</div>
					<div class="eh-case-file__rule"></div>
					<span class="eh-case-file__label">DOKUMEN ANALISIS</span>
					<div class="eh-case-file__line"></div>
					<div class="eh-case-file__line eh-case-file__line--short"></div>
					<div class="eh-case-file__line eh-case-file__line--medium"></div>
					<div class="eh-case-file__bottom"><span>FAKTA</span><span>ATURAN</span><span>ANALISIS</span></div>
				</div>
				<span class="eh-case-hero__stamp">BERPIKIR<br>KRITIS</span>
			</div>
			<!-- /wp:html -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"eh-section eh-case-list-section","layout":{"type":"default"},"anchor":"daftar-kasus"} -->
	<div class="wp-block-group eh-section eh-case-list-section" id="daftar-kasus">
		<!-- wp:group {"className":"eh-case-section-heading","layout":{"type":"default"},"anchor":"bidang-hukum"} -->
		<div class="wp-block-group eh-case-section-heading" id="bidang-hukum">
			<!-- wp:paragraph {"className":"eh-case-section-heading__eyebrow"} -->
			<p class="eh-case-section-heading__eyebrow">Jelajahi pustaka perkara</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":2,"className":"eh-section-title"} -->
			<h2 class="wp-block-heading eh-section-title">Temukan kasus yang relevan</h2>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"eh-section-intro"} -->
			<p class="eh-section-intro">Pilih bidang hukum atau cari kata kunci untuk menemukan analisis yang ingin Anda pelajari.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
		<!-- wp:shortcode -->
		[eh_case_explorer]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"eh-section eh-case-guide-section","layout":{"type":"default"},"anchor":"panduan-kasus"} -->
	<div class="wp-block-group eh-section eh-case-guide-section" id="panduan-kasus">
		<!-- wp:group {"className":"eh-case-section-heading eh-case-section-heading--guide","layout":{"type":"default"}} -->
		<div class="wp-block-group eh-case-section-heading eh-case-section-heading--guide">
			<!-- wp:paragraph {"className":"eh-case-section-heading__eyebrow"} -->
			<p class="eh-case-section-heading__eyebrow">Metode membaca</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":2,"className":"eh-section-title"} -->
			<h2 class="wp-block-heading eh-section-title">Membaca kasus secara bertahap</h2>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"eh-section-intro"} -->
			<p class="eh-section-intro">Gunakan alur ini untuk memisahkan fakta, aturan, dan penilaian saat mempelajari sebuah perkara.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
		<!-- wp:group {"className":"eh-case-guide-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group eh-case-guide-grid">
			<!-- wp:group {"className":"eh-case-guide-step","layout":{"type":"default"}} -->
			<div class="wp-block-group eh-case-guide-step"><!-- wp:paragraph {"className":"eh-case-guide-step__number"} --><p class="eh-case-guide-step__number">01</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Peristiwa</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Susun kronologi dan bedakan fakta yang diketahui dari asumsi atau pendapat para pihak.</p><!-- /wp:paragraph --></div>
			<!-- /wp:group -->
			<!-- wp:group {"className":"eh-case-guide-step","layout":{"type":"default"}} -->
			<div class="wp-block-group eh-case-guide-step"><!-- wp:paragraph {"className":"eh-case-guide-step__number"} --><p class="eh-case-guide-step__number">02</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Pertanyaan hukum</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Rumuskan persoalan inti yang perlu dijawab sebelum mencari aturan yang relevan.</p><!-- /wp:paragraph --></div>
			<!-- /wp:group -->
			<!-- wp:group {"className":"eh-case-guide-step","layout":{"type":"default"}} -->
			<div class="wp-block-group eh-case-guide-step"><!-- wp:paragraph {"className":"eh-case-guide-step__number"} --><p class="eh-case-guide-step__number">03</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Dasar hukum</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Identifikasi peraturan, unsur, dan sumber resmi yang perlu diperiksa sesuai konteks perkara.</p><!-- /wp:paragraph --></div>
			<!-- /wp:group -->
			<!-- wp:group {"className":"eh-case-guide-step","layout":{"type":"default"}} -->
			<div class="wp-block-group eh-case-guide-step"><!-- wp:paragraph {"className":"eh-case-guide-step__number"} --><p class="eh-case-guide-step__number">04</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Analisis</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Hubungkan fakta dengan ketentuan. Jelaskan alasan, batas bukti, dan kemungkinan penafsiran.</p><!-- /wp:paragraph --></div>
			<!-- /wp:group -->
			<!-- wp:group {"className":"eh-case-guide-step","layout":{"type":"default"}} -->
			<div class="wp-block-group eh-case-guide-step"><!-- wp:paragraph {"className":"eh-case-guide-step__number"} --><p class="eh-case-guide-step__number">05</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Pelajaran praktis</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Tarik pemahaman yang berguna tanpa menganggap satu contoh mewakili semua keadaan.</p><!-- /wp:paragraph --></div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
		<!-- wp:paragraph {"className":"eh-case-guide-disclaimer"} -->
		<p class="eh-case-guide-disclaimer">Materi edukasi bukan nasihat hukum individual. Setiap perkara perlu dinilai berdasarkan fakta dan aturan yang berlaku.</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
