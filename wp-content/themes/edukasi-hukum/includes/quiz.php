<?php
/**
 * Kuis interaktif "Uji Pemahaman".
 *
 * Soal, pilihan, kunci jawaban, dan penjelasan didefinisikan sebagai data PHP
 * yang mudah diperluas (filter `eh_quiz_questions`). Markup soal dan pilihan
 * dirender di server sehingga tetap terbaca tanpa JavaScript, sedangkan kunci
 * jawaban dan penjelasan dikirim ke skrip melalui wp_localize_script() dan
 * tidak pernah ada di dalam DOM sebelum jawaban diperiksa.
 *
 * Pemeriksaan berjalan sepenuhnya di browser: tidak ada permintaan ke server,
 * tabel database, atau penyimpanan lokal. Karena kunci jawaban dikirim ke
 * browser, kuis ini cocok untuk latihan mandiri, bukan ujian yang harus
 * terlindungi dari kecurangan.
 *
 * @package Edukasi_Hukum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mengembalikan daftar soal kuis yang sudah dinormalisasi.
 *
 * Setiap soal berupa array asosiatif:
 * - `id`          : pengenal unik (slug) untuk pencocokan dengan JavaScript.
 * - `question`    : teks pertanyaan.
 * - `options`     : peta `kunci => teks pilihan`; kunci berupa satu huruf kecil
 *                   (a, b, c, ...) yang juga ditampilkan sebagai label pilihan.
 * - `correct`     : kunci pilihan yang benar.
 * - `explanation` : penjelasan singkat yang tampil setelah jawaban diperiksa.
 *
 * Soal yang tidak lengkap (tanpa teks, kurang dari dua pilihan, atau kunci
 * jawaban yang tidak ada di antara pilihan) dibuang agar tidak pernah
 * diperiksa dengan kunci yang keliru.
 *
 * @return array<int, array{id:string, question:string, options:array<string,string>, correct:string, explanation:string}>
 */
function eh_quiz_questions() {
	$questions = array(
		array(
			'id'          => 'langkah-awal',
			'question'    => __( 'Langkah awal yang membantu memahami suatu persoalan?', 'edukasi-hukum' ),
			'options'     => array(
				'a' => __( 'Menyebarkan identitas semua pihak', 'edukasi-hukum' ),
				'b' => __( 'Menyusun kronologi dan menyimpan dokumen', 'edukasi-hukum' ),
				'c' => __( 'Menyimpulkan pelanggaran tanpa memeriksa fakta', 'edukasi-hukum' ),
			),
			'correct'     => 'b',
			'explanation' => __( 'Kronologi dan dokumen membantu memahami konteks.', 'edukasi-hukum' ),
		),
	);

	/**
	 * Filters the quiz questions rendered by [eh_quiz].
	 *
	 * Tambahkan soal baru dengan struktur yang sama; soal yang tidak valid
	 * akan dibuang oleh eh_quiz_normalize_questions().
	 *
	 * @param array $questions Daftar soal mentah.
	 */
	$questions = apply_filters( 'eh_quiz_questions', $questions );

	return eh_quiz_normalize_questions( $questions );
}

/**
 * Menormalisasi daftar soal mentah menjadi struktur yang aman dirender.
 *
 * @param mixed $questions Daftar soal mentah (biasanya dari filter).
 * @return array<int, array{id:string, question:string, options:array<string,string>, correct:string, explanation:string}>
 */
function eh_quiz_normalize_questions( $questions ) {
	$normalized = array();
	$seen       = array();

	foreach ( (array) $questions as $question ) {
		if ( ! is_array( $question ) ) {
			continue;
		}

		$id = isset( $question['id'] ) && is_scalar( $question['id'] ) ? sanitize_key( (string) $question['id'] ) : '';
		if ( '' === $id ) {
			continue;
		}

		// ID ganda tidak boleh membuat satu soal memeriksa kunci soal lain.
		$base   = $id;
		$suffix = 2;
		while ( isset( $seen[ $id ] ) ) {
			$id = $base . '-' . $suffix;
			++$suffix;
		}

		$text = isset( $question['question'] ) && is_scalar( $question['question'] ) ? trim( (string) $question['question'] ) : '';
		if ( '' === $text ) {
			continue;
		}

		$options = array();
		$raw     = isset( $question['options'] ) ? $question['options'] : array();
		foreach ( (array) $raw as $key => $label ) {
			$key   = is_string( $key ) ? strtolower( $key ) : '';
			$label = is_scalar( $label ) ? trim( (string) $label ) : '';
			if ( ! preg_match( '/^[a-z]$/', $key ) || '' === $label || isset( $options[ $key ] ) ) {
				continue;
			}
			$options[ $key ] = $label;
		}

		$correct = isset( $question['correct'] ) && is_scalar( $question['correct'] ) ? strtolower( trim( (string) $question['correct'] ) ) : '';
		if ( count( $options ) < 2 || ! isset( $options[ $correct ] ) ) {
			continue;
		}

		$explanation = isset( $question['explanation'] ) && is_scalar( $question['explanation'] ) ? trim( (string) $question['explanation'] ) : '';

		$seen[ $id ]  = true;
		$normalized[] = array(
			'id'          => $id,
			'question'    => $text,
			'options'     => $options,
			'correct'     => $correct,
			'explanation' => $explanation,
		);
	}

	return $normalized;
}

/**
 * Mendaftarkan aset kuis; skrip dan gaya baru dimuat saat kuis dirender.
 *
 * Pendaftaran dilakukan saat kuis dirender, bukan pada `wp_enqueue_scripts`.
 * WordPress merender template block sebelum `wp_head()` (lihat
 * wp-includes/template-canvas.php), sehingga shortcode di dalam template
 * berjalan sebelum hook `wp_enqueue_scripts`. wp_localize_script() hanya
 * dapat menempelkan data pada handle yang sudah terdaftar, jadi handle harus
 * didaftarkan di sini agar kunci jawaban benar-benar terkirim ke skrip.
 *
 * Fungsi ini idempoten: pemanggilan berikutnya tidak mendaftarkan ulang.
 *
 * @return bool True jika aset kuis siap dimuat.
 */
function eh_register_quiz_assets() {
	if ( wp_style_is( 'eh-quiz', 'registered' ) && wp_script_is( 'eh-quiz', 'registered' ) ) {
		return true;
	}

	if ( is_admin() ) {
		return false;
	}

	$style_path  = get_stylesheet_directory() . '/assets/css/eh-quiz.css';
	$script_path = get_stylesheet_directory() . '/assets/js/eh-quiz.js';
	if ( ! file_exists( $style_path ) || ! file_exists( $script_path ) ) {
		return false;
	}

	wp_register_style(
		'eh-quiz',
		get_stylesheet_directory_uri() . '/assets/css/eh-quiz.css',
		array( 'eh-theme' ),
		filemtime( $style_path )
	);
	wp_register_script(
		'eh-quiz',
		get_stylesheet_directory_uri() . '/assets/js/eh-quiz.js',
		array(),
		filemtime( $script_path ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	return true;
}

/**
 * Menyusun data yang dikirim ke JavaScript.
 *
 * Hanya kunci jawaban dan penjelasan yang dikirim; teks soal dan pilihan
 * sudah ada di markup sehingga tidak perlu diduplikasi.
 *
 * @param array $questions Daftar soal yang sudah dinormalisasi.
 * @return array{questions: array<int, array{id:string, correct:string, explanation:string}>, i18n: array<string,string>}
 */
function eh_quiz_script_config( $questions ) {
	$items = array();
	foreach ( $questions as $question ) {
		$items[] = array(
			'id'          => $question['id'],
			'correct'     => $question['correct'],
			'explanation' => $question['explanation'],
		);
	}

	return array(
		'questions' => $items,
		'i18n'      => array(
			'ready'         => __( 'Pilih salah satu jawaban untuk mengaktifkan tombol Periksa Jawaban.', 'edukasi-hukum' ),
			'selected'      => __( 'Tekan Periksa Jawaban untuk melihat hasilnya.', 'edukasi-hukum' ),
			'correct'       => __( 'Benar', 'edukasi-hukum' ),
			'incorrect'     => __( 'Belum tepat', 'edukasi-hukum' ),
			'correctAnswer' => __( 'Jawaban yang benar: %s', 'edukasi-hukum' ),
			'error'         => __( 'Soal ini belum dapat diperiksa. Muat ulang halaman, lalu coba lagi.', 'edukasi-hukum' ),
			'progress'      => __( '%1$s dari %2$s soal dijawab', 'edukasi-hukum' ),
			'score'         => __( '%1$s dari %2$s jawaban benar', 'edukasi-hukum' ),
			'resultAll'     => __( 'Semua jawaban benar.', 'edukasi-hukum' ),
			'resultSome'    => __( 'Masih ada jawaban yang belum tepat. Tinjau penjelasan pada setiap soal.', 'edukasi-hukum' ),
			'resultNone'    => __( 'Belum ada jawaban yang benar. Tinjau penjelasan pada setiap soal, lalu coba lagi.', 'edukasi-hukum' ),
		),
	);
}

/**
 * Memuat aset kuis dan mengirim kunci jawaban ke skrip.
 *
 * Dipanggil hanya ketika kuis benar-benar dirender, sehingga halaman lain
 * tidak ikut memuat skrip dan gaya kuis. Jika shortcode dipakai lebih dari
 * sekali pada satu halaman, semua soal yang dirender digabung ke dalam satu
 * objek konfigurasi; setiap soal dicocokkan berdasarkan `id`-nya.
 *
 * @param array $questions Daftar soal yang sudah dinormalisasi.
 * @return void
 */
function eh_quiz_enqueue_assets( $questions ) {
	if ( ! eh_register_quiz_assets() ) {
		return;
	}

	wp_enqueue_style( 'eh-quiz' );
	wp_enqueue_script( 'eh-quiz' );

	$rendered = isset( $GLOBALS['eh_quiz_rendered_questions'] ) && is_array( $GLOBALS['eh_quiz_rendered_questions'] ) ? $GLOBALS['eh_quiz_rendered_questions'] : array();
	$merged   = $rendered;
	foreach ( $questions as $question ) {
		$merged[ $question['id'] ] = $question;
	}

	if ( $merged === $rendered ) {
		return;
	}

	$GLOBALS['eh_quiz_rendered_questions'] = $merged;
	wp_localize_script( 'eh-quiz', 'ehQuiz', eh_quiz_script_config( array_values( $merged ) ) );
}

/**
 * Merender markup kuis.
 *
 * Tanpa JavaScript, fieldset tetap nonaktif, tombol Periksa Jawaban tetap
 * nonaktif, dan soal hanya terbaca sebagai teks. Progres serta hasil akhir
 * hanya dirender untuk kuis dengan lebih dari satu soal; kuis satu soal tidak
 * menampilkan skor total atau progres.
 *
 * @param array|null $questions Daftar soal; null memakai eh_quiz_questions().
 * @return string HTML kuis.
 */
function eh_quiz_render( $questions = null ) {
	$questions = null === $questions ? eh_quiz_questions() : eh_quiz_normalize_questions( $questions );

	if ( ! $questions ) {
		return '<p class="eh-notice">' . esc_html__( 'Belum ada soal kuis yang tersedia.', 'edukasi-hukum' ) . '</p>';
	}

	eh_quiz_enqueue_assets( $questions );

	$total    = count( $questions );
	$instance = wp_unique_id( 'eh-quiz-' );

	ob_start();
	?>
	<div class="eh-quiz" data-eh-quiz>
		<?php if ( $total > 1 ) : ?>
			<div class="eh-quiz__progress">
				<p class="eh-meta eh-quiz__progress-text" data-eh-quiz-progress-text><?php echo esc_html( sprintf( __( '%1$s dari %2$s soal dijawab', 'edukasi-hukum' ), '0', (string) $total ) ); ?></p>
				<div class="eh-quiz__progress-track" role="progressbar" aria-label="<?php esc_attr_e( 'Progres pengerjaan kuis', 'edukasi-hukum' ); ?>" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( (string) $total ); ?>" aria-valuenow="0" data-eh-quiz-progress-bar>
					<span class="eh-quiz__progress-fill" data-eh-quiz-progress-fill></span>
				</div>
			</div>
		<?php endif; ?>

		<?php foreach ( $questions as $question ) : ?>
			<div class="eh-quiz__question" data-eh-quiz-question="<?php echo esc_attr( $question['id'] ); ?>">
				<fieldset class="eh-quiz__fieldset" disabled>
					<legend class="eh-quiz__legend"><?php echo esc_html( $question['question'] ); ?></legend>
					<div class="eh-quiz__options">
						<?php foreach ( $question['options'] as $key => $label ) : ?>
							<label class="eh-quiz__option">
								<input class="eh-quiz__input" type="radio" name="<?php echo esc_attr( $instance . '-' . $question['id'] ); ?>" value="<?php echo esc_attr( $key ); ?>">
								<span class="eh-quiz__key"><?php echo esc_html( strtoupper( $key ) ); ?></span>
								<span class="eh-quiz__label"><?php echo esc_html( $label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<div class="eh-quiz__feedback" tabindex="-1" data-eh-quiz-feedback hidden>
					<p class="eh-quiz__feedback-title" data-eh-quiz-feedback-title></p>
					<p class="eh-quiz__feedback-answer" data-eh-quiz-feedback-answer hidden></p>
					<p class="eh-card-excerpt eh-quiz__feedback-text" data-eh-quiz-feedback-text hidden></p>
				</div>
				<div class="eh-quiz__actions">
					<button class="wp-element-button eh-quiz__check" type="button" disabled><?php esc_html_e( 'Periksa Jawaban', 'edukasi-hukum' ); ?></button>
					<button class="eh-quiz__retry" type="button" hidden><?php esc_html_e( 'Coba Lagi', 'edukasi-hukum' ); ?></button>
				</div>
				<p class="eh-meta eh-quiz__status" data-eh-quiz-status><?php esc_html_e( 'Kuis interaktif memerlukan JavaScript yang aktif di browser Anda.', 'edukasi-hukum' ); ?></p>
			</div>
		<?php endforeach; ?>

		<?php if ( $total > 1 ) : ?>
			<div class="eh-quiz__result" data-eh-quiz-result hidden>
				<p class="eh-quiz__result-title"><?php esc_html_e( 'Hasil akhir', 'edukasi-hukum' ); ?></p>
				<p class="eh-quiz__result-score" data-eh-quiz-result-score></p>
				<p class="eh-card-excerpt eh-quiz__result-text" data-eh-quiz-result-text></p>
				<button class="eh-quiz__restart" type="button" data-eh-quiz-restart><?php esc_html_e( 'Ulangi Semua', 'edukasi-hukum' ); ?></button>
			</div>
			<p class="eh-quiz__announce" role="status" aria-live="polite" data-eh-quiz-announce></p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Shortcode [eh_quiz]: merender kuis interaktif.
 *
 * @return string HTML kuis.
 */
function eh_quiz_shortcode() {
	return eh_quiz_render();
}
add_shortcode( 'eh_quiz', 'eh_quiz_shortcode' );
