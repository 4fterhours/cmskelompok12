<?php
/**
 * Uji terisolasi data, markup, dan pemanggilan aset kuis; tidak memuat atau mengubah WP.
 * Jalankan: php wp-content/themes/edukasi-hukum/tests/check-quiz.php
 *
 * @package Edukasi_Hukum
 */

require __DIR__ . '/quiz-harness.php';

$eh_failures = 0;

/**
 * Assert a condition without relying on PHP's configurable assert().
 *
 * @param bool   $condition Condition to check.
 * @param string $message   Failure message.
 * @return void
 */
function eh_test_expect( $condition, $message ) {
	global $eh_failures;

	if ( ! $condition ) {
		++$eh_failures;
		fwrite( STDERR, "FAIL: $message\n" );
	}
}

/** Count occurrences of a substring. */
function eh_test_count( $haystack, $needle ) {
	return substr_count( $haystack, $needle );
}

// 1. Data soal: satu soal dengan tiga pilihan dan kunci yang ada di pilihan.
$questions = eh_quiz_questions();
eh_test_expect( 1 === count( $questions ), 'Default quiz must contain exactly one question' );
$question = $questions[0];
eh_test_expect( 'langkah-awal' === $question['id'], 'Question id must be langkah-awal' );
eh_test_expect( 'Langkah awal yang membantu memahami suatu persoalan?' === $question['question'], 'Question text must be preserved' );
eh_test_expect( array( 'a', 'b', 'c' ) === array_keys( $question['options'] ), 'Options must be a, b, c' );
eh_test_expect( 'Menyusun kronologi dan menyimpan dokumen' === $question['options']['b'], 'Option B text must be preserved' );
eh_test_expect( 'b' === $question['correct'] && isset( $question['options'][ $question['correct'] ] ), 'Answer key must be B and exist in options' );
eh_test_expect( '' !== $question['explanation'], 'Explanation must not be empty' );

// 2. Markup satu soal: progresif, tombol nonaktif, tanpa kunci di DOM.
$single = eh_test_render_quiz( 'single' );
$html   = $single['html'];
eh_test_expect( 1 === eh_test_count( $html, 'data-eh-quiz>' ), 'Quiz wrapper must exist once' );
eh_test_expect( 1 === eh_test_count( $html, 'data-eh-quiz-question="langkah-awal"' ), 'One question element must be rendered' );
eh_test_expect( false !== strpos( $html, $question['question'] ), 'Question text must be rendered server-side' );
foreach ( $question['options'] as $key => $label ) {
	eh_test_expect( false !== strpos( $html, 'value="' . $key . '"' ), "Option $key input must be rendered" );
	eh_test_expect( false !== strpos( $html, '>' . $label . '<' ), "Option $key label must be rendered" );
	eh_test_expect( false !== strpos( $html, '>' . strtoupper( $key ) . '<' ), "Option $key letter must be rendered" );
}
eh_test_expect( 1 === eh_test_count( $html, '<fieldset class="eh-quiz__fieldset" disabled>' ), 'Fieldset must be disabled without JavaScript' );
eh_test_expect( 1 === eh_test_count( $html, 'class="wp-element-button eh-quiz__check" type="button" disabled' ), 'Check button must be disabled without JavaScript' );
eh_test_expect( 1 === eh_test_count( $html, 'class="eh-quiz__retry" type="button" hidden' ), 'Retry button must be hidden initially' );
eh_test_expect( 1 === eh_test_count( $html, 'data-eh-quiz-feedback hidden' ), 'Feedback must be hidden initially' );
eh_test_expect( false !== strpos( $html, 'Periksa Jawaban' ) && false !== strpos( $html, 'Coba Lagi' ), 'Both button labels must be rendered' );
eh_test_expect( false !== strpos( $html, 'Kuis interaktif memerlukan JavaScript' ), 'No-JavaScript notice must be rendered' );
eh_test_expect( false === strpos( $html, 'data-eh-quiz-progress' ) && false === strpos( $html, 'data-eh-quiz-result' ), 'Single question must not render progress or total score' );
eh_test_expect( 3 === eh_test_count( $html, 'type="radio"' ), 'Three radio inputs must be rendered' );
eh_test_expect( 1 === preg_match( '/name="eh-quiz-\d+-langkah-awal"/', $html ), 'Radio group name must be unique per quiz instance' );

// Kunci jawaban dan penjelasan tidak boleh ada di markup.
eh_test_expect( false === strpos( $html, $question['explanation'] ), 'Explanation must not be in the markup before answering' );
eh_test_expect( false === strpos( $html, 'data-correct' ) && false === strpos( $html, 'is-correct' ), 'Answer key must not be marked in the markup' );
eh_test_expect( false === strpos( $html, 'Jawaban contoh' ) && false === strpos( $html, 'belum tersedia' ), 'Permanent sample answer must be gone' );

// 3. Konfigurasi JavaScript: hanya kunci dan penjelasan.
$config = $single['config'];
eh_test_expect( is_array( $config ) && isset( $config['questions'], $config['i18n'] ), 'Config must contain questions and i18n' );
eh_test_expect( is_array( $config ) && isset( $config['questions'] ) && 1 === count( $config['questions'] ), 'Config must contain one question' );
eh_test_expect( is_array( $config ) && isset( $config['questions'][0] ) && array( 'id', 'correct', 'explanation' ) === array_keys( $config['questions'][0] ), 'Config question must only carry id, correct, explanation' );
eh_test_expect( is_array( $config ) && isset( $config['questions'][0] ) && 'b' === $config['questions'][0]['correct'], 'Config answer key must be B' );
if ( is_array( $config ) && isset( $config['i18n'] ) ) {
	foreach ( array( 'ready', 'selected', 'correct', 'incorrect', 'correctAnswer', 'error', 'progress', 'score', 'resultAll', 'resultSome', 'resultNone' ) as $key ) {
		eh_test_expect( isset( $config['i18n'][ $key ] ) && '' !== $config['i18n'][ $key ], "Config i18n must contain $key" );
	}
}

// 4. Aset: didaftarkan saat kuis dirender, skrip defer di footer, kunci terkirim ke skrip.
eh_test_expect( isset( $GLOBALS['eh_test_shortcodes']['eh_quiz'] ) && 'eh_quiz_shortcode' === $GLOBALS['eh_test_shortcodes']['eh_quiz'], 'Shortcode [eh_quiz] must be registered' );

// 4a. Template block dirender sebelum wp_enqueue_scripts, jadi kuis harus mendaftarkan
//     handle-nya sendiri. Tanpa itu wp_localize_script() membuang kunci jawaban.
$early      = eh_test_render_quiz( 'single' );
$registered = isset( $early['calls']['register'] ) ? $early['calls']['register'] : array();
eh_test_expect( 2 === count( $registered ), 'Rendering must register style and script on demand' );
eh_test_expect( 'eh-quiz' === $registered[0][1] && array( 'eh-theme' ) === $registered[0][3], 'Style must depend on the theme stylesheet' );
eh_test_expect( 'eh-quiz' === $registered[1][1] && 'defer' === $registered[1][5]['strategy'] && true === $registered[1][5]['in_footer'], 'Script must be deferred and in the footer' );
eh_test_expect( isset( $early['calls']['localize'][0][3] ) && true === $early['calls']['localize'][0][3], 'Answer key must be localized onto an already registered handle' );
eh_test_expect( is_array( $early['config'] ) && 'b' === $early['config']['questions'][0]['correct'], 'Script must receive the answer key when the quiz renders before wp_enqueue_scripts' );
$enqueued = $early['calls']['enqueue'];
eh_test_expect( 2 === count( $enqueued ), 'Rendering must enqueue style and script' );
eh_test_expect( 'eh-quiz' === $enqueued[0][1] && 'eh-quiz' === $enqueued[1][1], 'Enqueued handles must be eh-quiz' );
eh_test_expect( 'ehQuiz' === $early['calls']['localize'][0][1], 'Localized object must be ehQuiz' );

// 4b. Pendaftaran idempoten: dua instance pada satu halaman memakai satu konfigurasi.
eh_test_reset_assets();
$first  = eh_quiz_render();
$second = eh_quiz_render();
eh_test_expect( false !== strpos( $first, 'data-eh-quiz>' ) && false !== strpos( $second, 'data-eh-quiz>' ), 'Both quiz instances must render' );
eh_test_expect( 2 === count( $GLOBALS['eh_test_calls']['register'] ), 'Assets must be registered only once per page' );
eh_test_expect( 1 === count( $GLOBALS['eh_test_calls']['localize'] ), 'Identical quiz instances must share one localized config' );
eh_test_expect( 1 === count( $GLOBALS['eh_test_assets']['enqueued']['script'] ) && 1 === count( $GLOBALS['eh_test_assets']['enqueued']['style'] ), 'Each asset must be enqueued once' );

// 4c. Instance dengan soal berbeda digabung ke satu konfigurasi.
eh_test_reset_assets();
eh_quiz_render();
eh_quiz_render( array( eh_test_add_questions( array() )[0] ) );
$union = $GLOBALS['eh_test_assets']['data']['eh-quiz']['ehQuiz'];
eh_test_expect( 2 === count( $union['questions'] ) && 'a' === $union['questions'][1]['correct'], 'Config must contain the questions of every instance' );

// 4d. Di admin, aset kuis tidak dimuat tetapi markup tetap dirender.
$GLOBALS['eh_test_context'] = array( 'admin' => true );
eh_test_reset_assets();
$admin_html = eh_quiz_render();
eh_test_expect( ! isset( $GLOBALS['eh_test_calls']['register'] ) && ! isset( $GLOBALS['eh_test_calls']['enqueue'] ) && ! isset( $GLOBALS['eh_test_calls']['localize'] ), 'Assets must not be registered in the admin' );
eh_test_expect( false !== strpos( $admin_html, 'data-eh-quiz>' ), 'Quiz markup must still render in the admin' );
$GLOBALS['eh_test_context'] = array( 'admin' => false );

// 5. Kuis multi-soal: progres dan hasil akhir baru muncul.
$multi    = eh_test_render_quiz( 'multi' );
$mhtml    = $multi['html'];
$mconfig  = $multi['config'];
$expected = array( 'langkah-awal', 'bukti', 'mediasi' );
foreach ( $expected as $id ) {
	eh_test_expect( 1 === eh_test_count( $mhtml, 'data-eh-quiz-question="' . $id . '"' ), "Multi quiz must render question $id" );
}
eh_test_expect( 1 === eh_test_count( $mhtml, 'data-eh-quiz-progress-bar' ) && 1 === eh_test_count( $mhtml, 'data-eh-quiz-result hidden' ), 'Multi quiz must render progress and a hidden result' );
eh_test_expect( false !== strpos( $mhtml, '0 dari 3 soal dijawab' ) && false !== strpos( $mhtml, 'aria-valuemax="3"' ), 'Initial progress must be 0 of 3' );
eh_test_expect( false !== strpos( $mhtml, 'data-eh-quiz-result hidden' ), 'Final result must be hidden until every question is answered' );
eh_test_expect( is_array( $mconfig ) && isset( $mconfig['questions'][1] ) && 3 === count( $mconfig['questions'] ) && 'a' === $mconfig['questions'][1]['correct'], 'Multi config must carry every answer key' );

// 6. Normalisasi: soal tidak valid dibuang, id ganda diberi akhiran.
$normalized = eh_quiz_normalize_questions(
	array(
		array( 'id' => 'Tanpa Teks', 'question' => '   ', 'options' => array( 'a' => 'x', 'b' => 'y' ), 'correct' => 'a' ),
		array( 'id' => 'kunci-kosong', 'question' => 'Q', 'options' => array( 'a' => 'x', 'b' => 'y' ), 'correct' => 'z' ),
		array( 'id' => 'satu-pilihan', 'question' => 'Q', 'options' => array( 'a' => 'x', 'ab' => 'y' ), 'correct' => 'a' ),
		'bukan-array',
		array( 'id' => 'oke', 'question' => 'Q', 'options' => array( 'A' => 'x', 'b' => 'y' ), 'correct' => 'B', 'explanation' => ' E ' ),
		array( 'id' => 'oke', 'question' => 'Q2', 'options' => array( 'a' => 'x', 'b' => 'y' ), 'correct' => 'a' ),
	)
);
eh_test_expect( 2 === count( $normalized ), 'Only valid questions must survive normalization' );
eh_test_expect( 'oke' === $normalized[0]['id'] && 'oke-2' === $normalized[1]['id'], 'Duplicate ids must be made unique' );
eh_test_expect( 'b' === $normalized[0]['correct'] && 'x' === $normalized[0]['options']['a'] && 'E' === $normalized[0]['explanation'], 'Keys and explanation must be normalized' );

// 7. Tanpa soal: pemberitahuan jujur, tanpa aset.
$empty = eh_test_render_quiz( 'empty' );
eh_test_expect( false !== strpos( $empty['html'], 'Belum ada soal kuis yang tersedia.' ), 'Empty quiz must render a notice' );
eh_test_expect( ! isset( $empty['calls']['register'] ) && ! isset( $empty['calls']['enqueue'] ) && ! isset( $empty['calls']['localize'] ), 'Empty quiz must not register or enqueue assets' );

// 8. Gaya: penjaga hidden harus menang atas aturan display pada kelas.
$css = file_get_contents( dirname( __DIR__ ) . '/assets/css/eh-quiz.css' );
eh_test_expect( is_string( $css ) && 1 === preg_match( '/\.eh-quiz \[hidden\]\s*\{\s*display:\s*none\s*!important;/', $css ), 'Hidden elements must stay hidden even when a class rule sets display' );

if ( $eh_failures ) {
	fwrite( STDERR, "FAIL: $eh_failures assertion(s) failed\n" );
	exit( 1 );
}
echo "PASS: quiz data, markup, answer-key isolation, asset enqueue, multi-question support, and normalization\n";
