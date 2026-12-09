( function ( $ ) {
	'use strict';
	$( document ).on( 'click', '.hxt-media__pick', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.hxt-media' );
		var frame = wp.media( { title: hexathemesL10n.choose, button: { text: hexathemesL10n.use }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
			box.find( 'input[type=hidden]' ).val( a.id );
			box.find( '.hxt-media__preview' ).attr( 'src', url ).prop( 'hidden', false );
			box.find( '.hxt-media__clear' ).prop( 'hidden', false );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.hxt-media__clear', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.hxt-media' );
		box.find( 'input[type=hidden]' ).val( '' );
		box.find( '.hxt-media__preview' ).prop( 'hidden', true ).attr( 'src', '' );
		$( this ).prop( 'hidden', true );
	} );
}( jQuery ) );
