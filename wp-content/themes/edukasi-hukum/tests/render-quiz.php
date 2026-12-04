<?php
/**
 * Render markup dan konfigurasi kuis dengan stub WordPress (tanpa memuat WP).
 *
 * Dipakai oleh tests/quiz.test.cjs agar JavaScript diuji terhadap markup yang
 * benar-benar dihasilkan tema, bukan markup tiruan.
 *
 * Jalankan: php tests/render-quiz.php [single|multi]
 * Keluaran: JSON {"html": "...", "config": {...}}
 *
 * @package Edukasi_Hukum
 */

require __DIR__ . '/quiz-harness.php';

$scenario = isset( $argv[1] ) ? (string) $argv[1] : 'single';
$result   = eh_test_render_quiz( $scenario );

echo json_encode(
	array(
		'html'   => $result['html'],
		'config' => $result['config'],
	)
);
