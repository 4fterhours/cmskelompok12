/**
 * Polling demonstrasi: menyimpan satu pilihan hanya di browser ini.
 * Tidak mengirim suara ke server atau menghitung hasil global.
 */
( function () {
	'use strict';

	/**
	 * Siapkan satu polling; tanpa JavaScript fieldset tetap dinonaktifkan.
	 *
	 * @param {HTMLElement} poll Elemen pembungkus polling.
	 * @return {void}
	 */
	function initPoll( poll ) {
		var config = window.ehLocalPoll;
		var fieldset = poll.querySelector( '.eh-poll-fieldset' );
		var button = poll.querySelector( '.eh-poll-submit' );
		var status = poll.querySelector( '.eh-poll-status' );
		var options = Array.prototype.slice.call( poll.querySelectorAll( 'input[type="radio"]' ) );
		var locked = false;

		if ( ! config || ! config.storageKey || ! fieldset || ! button || ! status || ! options.length ) {
			return;
		}

		/** Memastikan nilai yang disimpan benar-benar salah satu opsi. */
		function findOption( value ) {
			return options.find( function ( option ) {
				return option.value === value;
			} );
		}

		/** Membaca storage di dalam try/catch pemanggil, termasuk akses getter. */
		function readVote() {
			var value = window.localStorage.getItem( config.storageKey );

			if ( value !== null && ! findOption( value ) ) {
				throw new Error( 'Invalid saved option' );
			}
			return value;
		}

		/** Mengunci UI dan memberitahukan bahwa penyimpanan tidak dapat dipakai. */
		function showError() {
			locked = true;
			fieldset.disabled = true;
			button.disabled = true;
			status.textContent = config.error;
		}

		/** Menampilkan pilihan yang disimpan tanpa memasukkan HTML dari storage. */
		function showSaved( value ) {
			var option = findOption( value );
			var label = option.closest( 'label' );

			if ( ! label ) {
				showError();
				return;
			}
			option.checked = true;
			locked = true;
			fieldset.disabled = true;
			button.disabled = true;
			status.textContent = config.saved.replace( '%s', label.textContent.trim() );
		}

		try {
			var saved = readVote();
			if ( saved !== null ) {
				showSaved( saved );
			} else {
				fieldset.disabled = false;
				status.textContent = config.ready;
			}
		} catch ( error ) {
			showError();
		}

		fieldset.addEventListener( 'change', function () {
			if ( ! locked ) {
				button.disabled = ! options.some( function ( option ) {
					return option.checked;
				} );
			}
		} );

		button.addEventListener( 'click', function () {
			if ( locked || button.disabled ) {
				return;
			}

			var selected = options.find( function ( option ) {
				return option.checked;
			} );

			if ( ! selected ) {
				button.disabled = true;
				return;
			}

			try {
				// Tab lain mungkin telah menyimpan pilihan sejak halaman dimuat.
				var existing = readVote();
				if ( existing !== null ) {
					showSaved( existing );
					return;
				}
				window.localStorage.setItem( config.storageKey, selected.value );
				if ( readVote() !== selected.value ) {
					throw new Error( 'Vote was not stored' );
				}
				showSaved( selected.value );
			} catch ( error ) {
				showError();
			}
		} );

		window.addEventListener( 'storage', function ( event ) {
			if ( event.key !== config.storageKey && event.key !== null ) {
				return;
			}
			try {
				var current = readVote();
				if ( current !== null ) {
					showSaved( current );
				} else if ( locked ) {
					// Pilihan dihapus di tab lain; jangan diam-diam menerima suara baru.
					showError();
				}
			} catch ( error ) {
				showError();
			}
		} );
	}

	function init() {
		document.querySelectorAll( '[data-eh-poll]' ).forEach( initPoll );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
