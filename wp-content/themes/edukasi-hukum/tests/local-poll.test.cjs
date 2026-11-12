/**
 * Uji perilaku polling dengan jsdom (hanya dependensi pengujian, bukan tema).
 * Jalankan: NODE_PATH=<folder-node_modules> node --test tests/local-poll.test.cjs
 */
'use strict';

const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { readFileSync } = require( 'node:fs' );
const { join } = require( 'node:path' );
const { JSDOM } = require( 'jsdom' );

const theme = join( __dirname, '..' );
const pattern = readFileSync( join( theme, 'patterns/halaman-diskusi-agenda.php' ), 'utf8' );
const script = readFileSync( join( theme, 'assets/js/eh-local-poll.js' ), 'utf8' );
const markup = pattern.match( /<!-- wp:html -->\s*(<div class="eh-poll"[\s\S]*?)<!-- \/wp:html -->/ )[ 1 ];
const config = {
	storageKey: 'eh-poll-opini-kasus-v1:https://example.test/cms/',
	ready: 'Pilih satu jawaban',
	saved: 'Pilihan Anda tersimpan: %s.',
	error: 'Penyimpanan tidak tersedia.',
};

/** Prepare the actual pattern markup in a fresh DOM, with optional setup. */
async function setup( beforeInit ) {
	const dom = new JSDOM( `<!doctype html><html><body>${ markup }</body></html>`, {
		url: 'https://example.test/cms/diskusi-agenda/',
		runScripts: 'outside-only',
	} );
	const { window } = dom;
	const errors = [];
	window.addEventListener( 'error', ( event ) => errors.push( event.message ) );
	window.ehLocalPoll = config;
	if ( beforeInit ) {
		beforeInit( window );
	}
	window.eval( script );
	if ( window.document.readyState === 'loading' ) {
		await new Promise( ( resolve ) => window.document.addEventListener( 'DOMContentLoaded', resolve, { once: true } ) );
	}
	return {
		window,
		dom,
		errors,
		fieldset: window.document.querySelector( 'fieldset' ),
		button: window.document.querySelector( '.eh-poll-submit' ),
		status: window.document.querySelector( '.eh-poll-status' ),
		radios: [ ...window.document.querySelectorAll( 'input[type="radio"]' ) ],
	};
}

for ( const [ index, value, label ] of [
	[ 0, 'kronologi', 'Kronologi yang runtut' ],
	[ 1, 'istilah', 'Penjelasan istilah' ],
	[ 2, 'praktis', 'Langkah praktis' ],
] ) {
	test( `pilihan ${ label }: simpan, kunci dan pulihkan`, async () => {
		const ui = await setup();
		assert.equal( ui.fieldset.disabled, false );
		assert.equal( ui.button.disabled, true );
		ui.button.click();
		assert.equal( ui.window.localStorage.getItem( config.storageKey ), null );
		ui.radios[ index ].click();
		assert.equal( ui.button.disabled, false );
		ui.button.click();
		assert.equal( ui.window.localStorage.getItem( config.storageKey ), value );
		assert.match( ui.status.textContent, new RegExp( label ) );
		assert.equal( ui.fieldset.disabled, true );
		assert.equal( ui.button.disabled, true );
		ui.radios[ ( index + 1 ) % 3 ].click();
		ui.button.click();
		assert.equal( ui.window.localStorage.getItem( config.storageKey ), value );

		const reloaded = await setup( ( window ) => window.localStorage.setItem( config.storageKey, value ) );
		assert.equal( reloaded.radios[ index ].checked, true );
		assert.equal( reloaded.button.disabled, true );
		assert.equal( reloaded.fieldset.disabled, true );
		assert.match( reloaded.status.textContent, new RegExp( label ) );
		assert.deepEqual( ui.errors, [] );
		assert.deepEqual( reloaded.errors, [] );
		ui.dom.window.close();
		reloaded.dom.window.close();
	} );
}

test( 'gagal mengakses localStorage: tampilkan pesan tanpa error terlempar', async () => {
	const ui = await setup( ( window ) => Object.defineProperty( window, 'localStorage', {
		get() { throw new window.DOMException( 'Denied', 'SecurityError' ); },
	} ) );
	assert.equal( ui.fieldset.disabled, true );
	assert.equal( ui.button.disabled, true );
	assert.equal( ui.status.textContent, config.error );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'gagal menyimpan: tidak ada konfirmasi palsu', async () => {
	const ui = await setup( ( window ) => {
		window.Storage.prototype.setItem = function () { throw new window.DOMException( 'Full', 'QuotaExceededError' ); };
	} );
	ui.radios[ 0 ].click();
	ui.button.click();
	assert.equal( ui.fieldset.disabled, true );
	assert.equal( ui.button.disabled, true );
	assert.equal( ui.status.textContent, config.error );
	assert.equal( ui.window.localStorage.getItem( config.storageKey ), null );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'nilai asing tidak dirender sebagai HTML atau ditimpa', async () => {
	const bad = '<img src=x onerror=alert(1)>';
	const ui = await setup( ( window ) => window.localStorage.setItem( config.storageKey, bad ) );
	assert.equal( ui.fieldset.disabled, true );
	assert.equal( ui.status.textContent, config.error );
	assert.equal( ui.window.localStorage.getItem( config.storageKey ), bad );
	assert.equal( ui.status.querySelector( 'img' ), null );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'pilihan dari tab lain mengunci polling', async () => {
	const ui = await setup();
	ui.window.localStorage.setItem( config.storageKey, 'praktis' );
	ui.window.dispatchEvent( new ui.window.StorageEvent( 'storage', { key: config.storageKey } ) );
	assert.equal( ui.fieldset.disabled, true );
	assert.equal( ui.radios[ 2 ].checked, true );
	assert.match( ui.status.textContent, /Langkah praktis/ );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'tanpa konfigurasi atau JavaScript polling tetap nonaktif', async () => {
	const ui = await setup( ( window ) => { delete window.ehLocalPoll; } );
	assert.equal( ui.fieldset.disabled, true );
	assert.equal( ui.button.disabled, true );
	assert.match( ui.status.textContent, /memerlukan JavaScript/ );
	assert.deepEqual( ui.errors, [] );
	ui.dom.window.close();
} );

test( 'tanpa JavaScript fieldset dan tombol tetap nonaktif', () => {
	const dom = new JSDOM( `<!doctype html><body>${ markup }</body>`, {
		url: 'https://example.test/cms/diskusi-agenda/',
	} );
	assert.equal( dom.window.document.querySelector( 'fieldset' ).disabled, true );
	assert.equal( dom.window.document.querySelector( '.eh-poll-submit' ).disabled, true );
	assert.match( dom.window.document.querySelector( '[aria-live="polite"]' ).textContent, /memerlukan JavaScript/ );
	dom.window.close();
} );
