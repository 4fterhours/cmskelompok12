/**
 * Jenis Media — pilihan tunggal untuk editor blok Media Edukasi.
 *
 * Mengganti panel tag bawaan taxonomy `jenis_media` dengan panel radio yang
 * menulis ke atribut `jenis_media` yang sudah ada (tanpa field/taxonomy baru).
 * Aturan satu jenis per konten juga ditegakkan di server
 * (includes/media-jenis-media.php), jadi jalur REST/classic/import tetap aman.
 */
( function () {
	'use strict';
	if ( ! window.wp || ! wp.plugins || ! wp.editPost || ! wp.components || ! wp.data || ! wp.element || ! wp.i18n ) {
		return;
	}

	var config     = window.ehMediaJenisMedia || {};
	var terms      = Array.isArray( config.terms ) ? config.terms : [];
	var restBase   = config.restBase || 'jenis_media';
	var el         = wp.element.createElement;
	var __         = wp.i18n.__;
	var PluginPanel = wp.editPost.PluginDocumentSettingPanel;
	var RadioControl = wp.components.RadioControl;
	var useSelect  = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;

	function JenisMediaPanel() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var termIds = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( restBase ) || [];
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;

		if ( 'media-edukasi' !== postType || ! terms.length ) {
			return null;
		}

		var selected = termIds.length ? Number( termIds[ 0 ] ) : '';
		var options  = terms.map( function ( term ) {
			return { label: term.name, value: Number( term.id ) };
		} );

		return el(
			PluginPanel,
			{
				name: 'eh-jenis-media',
				title: __( 'Jenis Media', 'edukasi-hukum-core' ),
				className: 'eh-jenis-media-panel',
			},
			el( RadioControl, {
				selected: selected,
				options: options,
				help: __( 'Pilih satu jenis media. Setiap konten hanya memiliki satu jenis.', 'edukasi-hukum-core' ),
				onChange: function ( value ) {
					var next = {};
					next[ restBase ] = value ? [ Number( value ) ] : [];
					editPost( next );
				},
			} )
		);
	}

	wp.plugins.registerPlugin( 'eh-media-jenis-media', { render: JenisMediaPanel } );

	// Sembunyikan panel tag bawaan untuk taxonomy ini (digantikan panel radio).
	var panelName = 'taxonomy-panel-' + restBase;
	var editorStore = wp.data.dispatch( 'core/editor' );
	if ( editorStore && typeof editorStore.removeEditorPanel === 'function' ) {
		editorStore.removeEditorPanel( panelName );
	} else {
		wp.data.dispatch( 'core/edit-post' ).removeEditorPanel( panelName );
	}
}() );
