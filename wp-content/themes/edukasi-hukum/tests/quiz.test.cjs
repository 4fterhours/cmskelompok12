/**
 * Uji perilaku kuis interaktif dengan jsdom (hanya dependensi pengujian, bukan tema).
 * Jalankan: NODE_PATH=<folder-node_modules> node --test tests/quiz.test.cjs
 *
 * Markup dan konfigurasi dirender oleh PHP (tests/render-quiz.php) agar skrip
 * diuji terhadap markup yang benar-benar dihasilkan tema. Atur EH_PHP bila
 * executable PHP tidak ada di PATH.
 */
'use strict';

const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { execFileSync } = require( 'node:child_process' );
const { readFileSync } = require( 'node:fs' );
const { join } = require( 'node:path' );
const { JSDOM } = require( 'jsdom' );

const theme = join( __dirname, '..' );
const script = readFileSync( join( theme, 'assets/js/eh-quiz.js' ), 'utf8' );
const PHP = process.env.EH_PHP || 'php';

/** Render markup dan konfigurasi kuis melalui stub PHP tema. */
function render( scenario ) {
	const output = execFileSync( PHP, [ join( theme, 'tests/render-quiz.php' ), scenario ], { encoding: 'utf8' } );
	return JSON.parse( output );
}

const single = render( 'single' );
const multi = render( 'multi' );
const EXPLANATION = single.config.questions[ 0 ].explanation;

/** Siapkan DOM dengan markup kuis yang sebenarnya, lalu jalankan skrip. */
async function setup( source = single, beforeInit ) {
	const dom = new JSDOM( `<!doctype html><html><body>${ source.html }</body></html>`, {
		url: 'https://example.test/cms/belajar-dari-kasus/',
		runScripts: 'outside-only',
	} );
	const { window } = dom;
	const errors = [];
	window.addEventListener( 'error', ( event ) => errors.push( event.message ) );
	window.ehQuiz = source.config;
	if ( beforeInit ) {
		beforeInit( window );
	}
	window.eval( script );
	if ( window.document.readyState === 'loading' ) {
		await new Promise( ( resolve ) => window.document.addEventListener( 'DOMContentLoaded', resolve, { once: true } ) );
	}
	return { window, dom, errors };
}

/** Kumpulkan elemen sebuah soal. */
function question( window, id = 'langkah-awal' ) {
	const element = window.document.querySelector( `[data-eh-quiz-question="${ id }"]` );
	return {
		element,
		fieldset: element.querySelector( '.eh-quiz__fieldset' ),
		radios: [ ...element.querySelectorAll( 'input[type="radio"]' ) ],
		options: [ ...element.querySelectorAll( '.eh-quiz__option' ) ],
		check: element.querySelector( '.eh-quiz__check' ),
		retry: element.querySelector( '.eh-quiz__retry' ),
		status: element.querySelector( '.eh-quiz__status' ),
		feedback: element.querySelector( '.eh-quiz__feedback' ),
		title: element.querySelector( '.eh-quiz__feedback-title' ),
		answer: element.querySelector( '.eh-quiz__feedback-answer' ),
		text: element.querySelector( '.eh-quiz__feedback-text' ),
	};
}

function classes( element ) {
	return [ ...element.classList ].sort();
}

test( 'tanpa JavaScript: pilihan dan tombol tetap nonaktif', () => {
	const dom = new JSDOM( `<!doctype html><html><body>${ single.html }</body></html>`, {
		url: 'https://example.test/cms/belajar-dari-kasus/',
	} );
	const q = question( dom.window );
	assert.equal( q.fieldset.disabled, true );
	assert.equal( q.check.disabled, true );
	assert.equal( q.retry.hidden, true );
	assert.equal( q.feedback.hidden, true );
	assert.match( q.status.textContent, /memerlukan JavaScript/ );
	assert.equal( q.radios.length, 3 );
	dom.window.close();
} );

test( 'awal: tombol Periksa Jawaban nonaktif sampai ada pilihan', async () => {
	const ui = await setup();
	const q = question( ui.window );
	assert.equal( q.fieldset.disabled, false );
	assert.equal( q.check.disabled, true );
	assert.equal( q.retry.hidden, true );
	assert.equal( q.feedback.hidden, true );
	assert.equal( q.status.textContent, single.config.i18n.ready );
	q.check.click();
	assert.equal( q.feedback.hidden, true );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'pilih jawaban dan ubah pilihan sebelum dikirim', async () => {
	const ui = await setup();
	const q = question( ui.window );
	q.radios[ 0 ].click();
	assert.deepEqual( classes( q.options[ 0 ] ), [ 'eh-quiz__option', 'is-selected' ] );
	assert.equal( q.check.disabled, false );
	assert.equal( q.status.textContent, single.config.i18n.selected );
	q.radios[ 2 ].click();
	assert.deepEqual( classes( q.options[ 0 ] ), [ 'eh-quiz__option' ] );
	assert.deepEqual( classes( q.options[ 2 ] ), [ 'eh-quiz__option', 'is-selected' ] );
	assert.deepEqual( q.radios.map( ( radio ) => radio.checked ), [ false, false, true ] );
	assert.equal( q.status.textContent, single.config.i18n.selected );
	assert.equal( q.feedback.hidden, true );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'kunci jawaban dan penjelasan tidak ada di DOM sebelum dijawab', async () => {
	const ui = await setup();
	const q = question( ui.window );
	const markup = ui.window.document.body.innerHTML;
	assert.equal( ui.window.document.querySelectorAll( '.is-correct, .is-wrong, .is-selected' ).length, 0 );
	assert.equal( q.feedback.hidden, true );
	assert.equal( q.title.textContent, '' );
	assert.equal( q.answer.textContent, '' );
	assert.equal( q.text.textContent, '' );
	assert.equal( markup.includes( EXPLANATION ), false );
	assert.equal( markup.includes( 'data-correct' ), false );
	assert.equal( markup.includes( single.config.i18n.correctAnswer.replace( '%s', '' ) ), false );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'jawaban benar: feedback benar dan penjelasan, tanpa jawaban benar terpisah', async () => {
	const ui = await setup();
	const q = question( ui.window );
	q.radios[ 1 ].click();
	q.check.click();
	assert.equal( q.feedback.hidden, false );
	assert.equal( q.feedback.classList.contains( 'is-correct' ), true );
	assert.equal( q.feedback.classList.contains( 'is-wrong' ), false );
	assert.equal( q.title.textContent, single.config.i18n.correct );
	assert.equal( q.answer.hidden, true );
	assert.equal( q.answer.textContent, '' );
	assert.equal( q.text.hidden, false );
	assert.equal( q.text.textContent, EXPLANATION );
	assert.deepEqual( classes( q.options[ 1 ] ), [ 'eh-quiz__option', 'is-correct' ] );
	assert.deepEqual( classes( q.options[ 0 ] ), [ 'eh-quiz__option' ] );
	assert.deepEqual( classes( q.options[ 2 ] ), [ 'eh-quiz__option' ] );
	assert.equal( q.fieldset.disabled, true );
	assert.equal( q.check.hidden, true );
	assert.equal( q.retry.hidden, false );
	assert.equal( q.status.hidden, true );
	assert.equal( ui.window.document.activeElement, q.feedback );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'jawaban salah: status salah, jawaban yang benar, dan penjelasan', async () => {
	const ui = await setup();
	const q = question( ui.window );
	q.radios[ 0 ].click();
	q.check.click();
	assert.equal( q.feedback.hidden, false );
	assert.equal( q.feedback.classList.contains( 'is-wrong' ), true );
	assert.equal( q.title.textContent, single.config.i18n.incorrect );
	assert.equal( q.answer.hidden, false );
	assert.equal( q.answer.textContent, 'Jawaban yang benar: B. Menyusun kronologi dan menyimpan dokumen' );
	assert.equal( q.text.textContent, EXPLANATION );
	assert.deepEqual( classes( q.options[ 0 ] ), [ 'eh-quiz__option', 'is-wrong' ] );
	assert.deepEqual( classes( q.options[ 1 ] ), [ 'eh-quiz__option', 'is-correct' ] );
	assert.deepEqual( classes( q.options[ 2 ] ), [ 'eh-quiz__option' ] );
	assert.equal( q.fieldset.disabled, true );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'setelah diperiksa: pilihan terkunci dan pemeriksaan ulang tidak mengubah hasil', async () => {
	const ui = await setup();
	const q = question( ui.window );
	q.radios[ 0 ].click();
	q.check.click();
	q.radios[ 1 ].click();
	q.check.click();
	q.element.dispatchEvent( new ui.window.Event( 'change', { bubbles: true } ) );
	assert.deepEqual( q.radios.map( ( radio ) => radio.checked ), [ true, false, false ] );
	assert.equal( q.title.textContent, single.config.i18n.incorrect );
	assert.equal( q.fieldset.disabled, true );
	assert.equal( q.radios.every( ( radio ) => radio.matches( ':disabled' ) ), true );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'coba lagi: status dan feedback direset, soal bisa dikerjakan kembali', async () => {
	const ui = await setup();
	const q = question( ui.window );
	q.radios[ 0 ].click();
	q.check.click();
	q.retry.click();
	assert.equal( q.fieldset.disabled, false );
	assert.deepEqual( q.radios.map( ( radio ) => radio.checked ), [ false, false, false ] );
	assert.equal( ui.window.document.querySelectorAll( '.is-correct, .is-wrong, .is-selected' ).length, 0 );
	assert.equal( q.feedback.hidden, true );
	assert.equal( q.feedback.classList.contains( 'is-wrong' ), false );
	assert.equal( q.title.textContent, '' );
	assert.equal( q.answer.textContent, '' );
	assert.equal( q.answer.hidden, true );
	assert.equal( q.text.textContent, '' );
	assert.equal( q.check.hidden, false );
	assert.equal( q.check.disabled, true );
	assert.equal( q.retry.hidden, true );
	assert.equal( q.status.hidden, false );
	assert.equal( q.status.textContent, single.config.i18n.ready );
	assert.equal( ui.window.document.activeElement, q.radios[ 0 ] );
	q.radios[ 1 ].click();
	q.check.click();
	assert.equal( q.title.textContent, single.config.i18n.correct );
	assert.equal( q.answer.hidden, true );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'tanpa konfigurasi: kuis tetap nonaktif seperti tanpa JavaScript', async () => {
	const ui = await setup( single, ( window ) => {
		delete window.ehQuiz;
	} );
	const q = question( ui.window );
	assert.equal( q.fieldset.disabled, true );
	assert.equal( q.check.disabled, true );
	assert.match( q.status.textContent, /memerlukan JavaScript/ );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'konfigurasi tanpa data soal: pesan error tanpa mengunci soal', async () => {
	const ui = await setup( { html: single.html, config: { questions: [], i18n: single.config.i18n } } );
	const q = question( ui.window );
	q.radios[ 1 ].click();
	q.check.click();
	assert.equal( q.status.textContent, single.config.i18n.error );
	assert.equal( q.fieldset.disabled, false );
	assert.equal( q.feedback.hidden, true );
	assert.equal( q.retry.hidden, true );
	q.radios[ 0 ].click();
	assert.equal( q.status.textContent, single.config.i18n.error );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'multi-soal: progres, skor, hasil akhir, dan ulang semua', async () => {
	const ui = await setup( multi );
	const { document } = ui.window;
	const ids = [ 'langkah-awal', 'bukti', 'mediasi' ];
	const correct = multi.config.questions.map( ( item ) => item.correct );
	const progressText = document.querySelector( '[data-eh-quiz-progress-text]' );
	const progressBar = document.querySelector( '[data-eh-quiz-progress-bar]' );
	const progressFill = document.querySelector( '[data-eh-quiz-progress-fill]' );
	const result = document.querySelector( '[data-eh-quiz-result]' );
	const resultScore = document.querySelector( '[data-eh-quiz-result-score]' );
	const resultText = document.querySelector( '[data-eh-quiz-result-text]' );
	const announce = document.querySelector( '[data-eh-quiz-announce]' );
	const restart = document.querySelector( '[data-eh-quiz-restart]' );
	const answer = ( id, key ) => {
		const q = question( ui.window, id );
		q.radios.find( ( radio ) => radio.value === key ).click();
		q.check.click();
	};

	assert.equal( progressText.textContent, '0 dari 3 soal dijawab' );
	assert.equal( progressBar.getAttribute( 'aria-valuenow' ), '0' );
	assert.equal( progressFill.style.width, '0%' );
	assert.equal( result.hidden, true );

	answer( ids[ 0 ], correct[ 0 ] );
	assert.equal( progressText.textContent, '1 dari 3 soal dijawab' );
	assert.equal( progressFill.style.width, '33%' );
	assert.equal( result.hidden, true );

	answer( ids[ 1 ], 'c' );
	answer( ids[ 2 ], 'c' );
	assert.equal( progressText.textContent, '3 dari 3 soal dijawab' );
	assert.equal( progressBar.getAttribute( 'aria-valuenow' ), '3' );
	assert.equal( progressFill.style.width, '100%' );
	assert.equal( result.hidden, false );
	assert.equal( resultScore.textContent, '1 dari 3 jawaban benar' );
	assert.equal( resultText.textContent, multi.config.i18n.resultSome );
	assert.equal( announce.textContent, '1 dari 3 jawaban benar ' + multi.config.i18n.resultSome );

	// Mengulang satu soal menyembunyikan hasil akhir sampai semua dijawab lagi.
	question( ui.window, ids[ 1 ] ).retry.click();
	assert.equal( progressText.textContent, '2 dari 3 soal dijawab' );
	assert.equal( result.hidden, true );
	assert.equal( announce.textContent, '' );

	answer( ids[ 1 ], correct[ 1 ] );
	assert.equal( progressText.textContent, '3 dari 3 soal dijawab' );
	assert.equal( result.hidden, false );
	assert.equal( resultScore.textContent, '2 dari 3 jawaban benar' );

	question( ui.window, ids[ 2 ] ).retry.click();
	answer( ids[ 2 ], correct[ 2 ] );
	assert.equal( resultScore.textContent, '3 dari 3 jawaban benar' );
	assert.equal( resultText.textContent, multi.config.i18n.resultAll );

	restart.click();
	assert.equal( progressText.textContent, '0 dari 3 soal dijawab' );
	assert.equal( progressFill.style.width, '0%' );
	assert.equal( result.hidden, true );
	assert.equal( document.querySelectorAll( '.is-correct, .is-wrong, .is-selected' ).length, 0 );
	assert.equal( document.querySelectorAll( 'input[type="radio"]:checked' ).length, 0 );
	assert.equal( ui.window.document.activeElement, question( ui.window, ids[ 0 ] ).radios[ 0 ] );

	answer( ids[ 0 ], 'a' );
	answer( ids[ 1 ], 'c' );
	answer( ids[ 2 ], 'c' );
	assert.equal( resultScore.textContent, '0 dari 3 jawaban benar' );
	assert.equal( resultText.textContent, multi.config.i18n.resultNone );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'gaya: elemen ber-atribut hidden tetap tidak tampil', () => {
	const css = readFileSync( join( theme, 'assets/css/eh-quiz.css' ), 'utf8' );
	const dom = new JSDOM( `<!doctype html><html><head><style>${ css }</style></head><body>${ multi.html }</body></html>`, {
		url: 'https://example.test/cms/belajar-dari-kasus/',
	} );
	const { window } = dom;

	[ '[data-eh-quiz-result]', '[data-eh-quiz-feedback]', '.eh-quiz__retry', '[data-eh-quiz-feedback-answer]', '[data-eh-quiz-feedback-text]' ].forEach( ( selector ) => {
		const element = window.document.querySelector( selector );
		assert.ok( element, `${ selector } must exist` );
		assert.equal( element.hidden, true, `${ selector } must carry the hidden attribute` );
		assert.equal( window.getComputedStyle( element ).display, 'none', `${ selector } must not be displayed` );
	} );

	[ '.eh-quiz__option', '.eh-quiz__check', '.eh-quiz__progress-track' ].forEach( ( selector ) => {
		const element = window.document.querySelector( selector );
		assert.ok( element, `${ selector } must exist` );
		assert.notEqual( window.getComputedStyle( element ).display, 'none', `${ selector } must be displayed` );
	} );

	dom.window.close();
} );
