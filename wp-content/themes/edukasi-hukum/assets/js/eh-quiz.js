/**
 * Kuis interaktif "Uji Pemahaman".
 *
 * Pemeriksaan jawaban berjalan di browser. Kunci jawaban dan penjelasan
 * diambil dari window.ehQuiz (dikirim wp_localize_script) sehingga tidak
 * pernah tampil di halaman sebelum tombol "Periksa Jawaban" ditekan.
 * Tanpa JavaScript, fieldset tetap nonaktif dan soal hanya terbaca sebagai teks.
 */
( function () {
	'use strict';

	/**
	 * Mengubah NodeList menjadi array agar dapat memakai find/forEach.
	 *
	 * @param {NodeList|Array} list Koleksi elemen.
	 * @return {Array} Array baru.
	 */
	function toArray( list ) {
		return Array.prototype.slice.call( list );
	}

	/**
	 * Mengambil bagian sebuah pilihan dari DOM.
	 *
	 * @param {HTMLInputElement} input Radio sebuah pilihan.
	 * @return {{option: HTMLElement|null, key: string, label: string}} Bagian pilihan.
	 */
	function optionParts( input ) {
		var option = input.closest( '.eh-quiz__option' );
		var key = option ? option.querySelector( '.eh-quiz__key' ) : null;
		var label = option ? option.querySelector( '.eh-quiz__label' ) : null;

		return {
			option: option,
			key: key ? key.textContent.trim() : '',
			label: label ? label.textContent.trim() : '',
		};
	}

	/**
	 * Menyiapkan satu soal: pilih, periksa, tampilkan feedback, ulangi.
	 *
	 * @param {HTMLElement} element Pembungkus soal.
	 * @param {Object}      config  Data window.ehQuiz.
	 * @param {Function}    notify  Dipanggil setiap kali status soal berubah.
	 * @return {{reset: Function, isChecked: Function, isCorrect: Function, focus: Function}|null} Pengendali soal.
	 */
	function createQuestion( element, config, notify ) {
		var id = element.getAttribute( 'data-eh-quiz-question' );
		var data = config.questions.find( function ( question ) {
			return question && question.id === id;
		} );
		var fieldset = element.querySelector( '.eh-quiz__fieldset' );
		var inputs = toArray( element.querySelectorAll( 'input[type="radio"]' ) );
		var checkButton = element.querySelector( '.eh-quiz__check' );
		var retryButton = element.querySelector( '.eh-quiz__retry' );
		var status = element.querySelector( '.eh-quiz__status' );
		var feedback = element.querySelector( '.eh-quiz__feedback' );
		var feedbackTitle = element.querySelector( '.eh-quiz__feedback-title' );
		var feedbackAnswer = element.querySelector( '.eh-quiz__feedback-answer' );
		var feedbackText = element.querySelector( '.eh-quiz__feedback-text' );
		var state = { checked: false, correct: false, error: false };

		if ( ! fieldset || ! inputs.length || ! checkButton || ! retryButton || ! status || ! feedback || ! feedbackTitle || ! feedbackAnswer || ! feedbackText ) {
			return null;
		}

		/** Radio yang sedang dipilih, atau undefined. */
		function selectedInput() {
			return inputs.find( function ( input ) {
				return input.checked;
			} );
		}

		/** Menandai pilihan aktif dan mengaktifkan tombol Periksa Jawaban. */
		function syncSelection() {
			var selected = selectedInput();

			inputs.forEach( function ( input ) {
				var parts = optionParts( input );

				if ( parts.option ) {
					parts.option.classList.toggle( 'is-selected', input.checked );
				}
			} );
			checkButton.disabled = ! selected;

			// Pesan error dari pemeriksaan yang gagal tetap tampil sampai "Coba Lagi".
			if ( ! state.error ) {
				status.textContent = selected ? ( config.i18n.selected || config.i18n.ready ) : config.i18n.ready;
			}
		}

		/** Menghapus seluruh feedback dan penanda benar/salah. */
		function clearFeedback() {
			feedback.hidden = true;
			feedback.classList.remove( 'is-correct', 'is-wrong' );
			feedbackTitle.textContent = '';
			feedbackAnswer.textContent = '';
			feedbackAnswer.hidden = true;
			feedbackText.textContent = '';
			feedbackText.hidden = true;
		}

		/** Mengembalikan soal ke kondisi awal: belum dijawab dan bisa dipilih. */
		function reset() {
			state.checked = false;
			state.correct = false;
			state.error = false;
			fieldset.disabled = false;
			element.classList.remove( 'is-checked' );
			inputs.forEach( function ( input ) {
				var parts = optionParts( input );

				input.checked = false;
				if ( parts.option ) {
					parts.option.classList.remove( 'is-selected', 'is-correct', 'is-wrong' );
				}
			} );
			clearFeedback();
			status.textContent = config.i18n.ready;
			status.hidden = false;
			checkButton.hidden = false;
			checkButton.disabled = true;
			retryButton.hidden = true;
		}

		/** Memeriksa jawaban terhadap kunci dan menampilkan feedback. */
		function check() {
			var selected;
			var correctInput;
			var correctParts;
			var answer;

			if ( state.checked || checkButton.disabled ) {
				return;
			}

			selected = selectedInput();
			if ( ! selected ) {
				checkButton.disabled = true;
				return;
			}

			// Markup dan konfigurasi tidak sinkron (mis. cache halaman): jangan
			// mengunci soal atau menampilkan hasil yang tidak dapat dipercaya.
			if ( ! data || 'string' !== typeof data.correct ) {
				state.error = true;
				status.textContent = config.i18n.error;
				return;
			}

			state.checked = true;
			state.correct = selected.value === data.correct;
			fieldset.disabled = true;
			element.classList.add( 'is-checked' );

			inputs.forEach( function ( input ) {
				var parts = optionParts( input );

				if ( ! parts.option ) {
					return;
				}
				parts.option.classList.remove( 'is-selected' );
				if ( input.value === data.correct ) {
					parts.option.classList.add( 'is-correct' );
				}
				if ( input === selected && ! state.correct ) {
					parts.option.classList.add( 'is-wrong' );
				}
			} );

			feedback.classList.toggle( 'is-correct', state.correct );
			feedback.classList.toggle( 'is-wrong', ! state.correct );
			feedbackTitle.textContent = state.correct ? config.i18n.correct : config.i18n.incorrect;

			if ( state.correct ) {
				feedbackAnswer.textContent = '';
				feedbackAnswer.hidden = true;
			} else {
				correctInput = inputs.find( function ( input ) {
					return input.value === data.correct;
				} );
				correctParts = correctInput ? optionParts( correctInput ) : null;
				answer = correctParts ? ( correctParts.key ? correctParts.key + '. ' : '' ) + correctParts.label : data.correct;
				feedbackAnswer.textContent = config.i18n.correctAnswer.replace( '%s', answer );
				feedbackAnswer.hidden = false;
			}

			feedbackText.textContent = 'string' === typeof data.explanation ? data.explanation : '';
			feedbackText.hidden = ! feedbackText.textContent;
			feedback.hidden = false;

			status.hidden = true;
			checkButton.hidden = true;
			retryButton.hidden = false;
			notify();

			// Tombol Periksa Jawaban disembunyikan; pindahkan fokus agar
			// pengguna keyboard tidak kehilangan posisi dan mendengar hasilnya.
			feedback.focus();
		}

		element.addEventListener( 'change', function ( event ) {
			if ( ! state.checked && event.target && 'radio' === event.target.type ) {
				syncSelection();
			}
		} );
		checkButton.addEventListener( 'click', check );
		retryButton.addEventListener( 'click', function () {
			reset();
			notify();
			inputs[ 0 ].focus();
		} );

		reset();

		return {
			reset: reset,
			isChecked: function () {
				return state.checked;
			},
			isCorrect: function () {
				return state.correct;
			},
			focus: function () {
				inputs[ 0 ].focus();
			},
		};
	}

	/**
	 * Menyiapkan satu kuis, termasuk progres dan hasil akhir bila ada > 1 soal.
	 *
	 * @param {HTMLElement} quiz Elemen pembungkus kuis.
	 * @return {void}
	 */
	function initQuiz( quiz ) {
		var config = window.ehQuiz;
		var elements = toArray( quiz.querySelectorAll( '[data-eh-quiz-question]' ) );
		var progressText = quiz.querySelector( '[data-eh-quiz-progress-text]' );
		var progressBar = quiz.querySelector( '[data-eh-quiz-progress-bar]' );
		var progressFill = quiz.querySelector( '[data-eh-quiz-progress-fill]' );
		var result = quiz.querySelector( '[data-eh-quiz-result]' );
		var resultScore = quiz.querySelector( '[data-eh-quiz-result-score]' );
		var resultText = quiz.querySelector( '[data-eh-quiz-result-text]' );
		var announce = quiz.querySelector( '[data-eh-quiz-announce]' );
		var restart = quiz.querySelector( '[data-eh-quiz-restart]' );
		var controllers = [];
		var total = elements.length;

		// Tanpa konfigurasi, biarkan kuis pada kondisi nonaktif seperti tanpa JS.
		if ( ! config || ! Array.isArray( config.questions ) || ! config.i18n ) {
			return;
		}

		/** Memperbarui progres dan menampilkan hasil akhir setelah semua soal dijawab. */
		function updateSummary() {
			var answered = 0;
			var correct = 0;
			var score;
			var message;

			if ( ! progressText || ! progressBar || ! progressFill || ! result || ! resultScore || ! resultText || ! total ) {
				return;
			}

			controllers.forEach( function ( controller ) {
				if ( controller.isChecked() ) {
					answered += 1;
					if ( controller.isCorrect() ) {
						correct += 1;
					}
				}
			} );

			progressText.textContent = config.i18n.progress.replace( '%1$s', answered ).replace( '%2$s', total );
			progressBar.setAttribute( 'aria-valuenow', answered );
			progressFill.style.width = Math.round( ( answered / total ) * 100 ) + '%';

			if ( answered === total ) {
				score = config.i18n.score.replace( '%1$s', correct ).replace( '%2$s', total );
				message = correct === total ? config.i18n.resultAll : ( correct === 0 ? config.i18n.resultNone : config.i18n.resultSome );
				resultScore.textContent = score;
				resultText.textContent = message;
				result.hidden = false;
				if ( announce ) {
					announce.textContent = score + ' ' + message;
				}
			} else {
				result.hidden = true;
				resultScore.textContent = '';
				resultText.textContent = '';
				if ( announce ) {
					announce.textContent = '';
				}
			}
		}

		elements.forEach( function ( element ) {
			var controller = createQuestion( element, config, updateSummary );

			if ( controller ) {
				controllers.push( controller );
			}
		} );

		if ( ! controllers.length ) {
			return;
		}

		if ( restart ) {
			restart.addEventListener( 'click', function () {
				controllers.forEach( function ( controller ) {
					controller.reset();
				} );
				updateSummary();
				controllers[ 0 ].focus();
			} );
		}

		updateSummary();
	}

	function init() {
		toArray( document.querySelectorAll( '[data-eh-quiz]' ) ).forEach( initQuiz );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
