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
	$( document ).on( 'click', '.hxt-gallery__pick', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.hxt-gallery' );
		var input = box.find( 'input[type=hidden]' );
		var frame = wp.media( { title: hexathemesL10n.many, button: { text: hexathemesL10n.useAll }, library: { type: 'image' }, multiple: 'add' } );
		frame.on( 'open', function () {
			var sel = frame.state().get( 'selection' );
			String( input.val() ).split( ',' ).forEach( function ( id ) {
				id = parseInt( id, 10 );
				if ( id ) {
					var a = wp.media.attachment( id );
					a.fetch();
					sel.add( a );
				}
			} );
		} );
		frame.on( 'select', function () {
			var ids = [];
			var thumbs = box.find( '.hxt-gallery__thumbs' ).empty();
			frame.state().get( 'selection' ).each( function ( m ) {
				var a = m.toJSON();
				ids.push( a.id );
				var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				thumbs.append( $( '<img alt="">' ).attr( 'src', url ) );
			} );
			input.val( ids.join( ',' ) );
			box.find( '.hxt-gallery__clear' ).prop( 'hidden', ! ids.length );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.hxt-gallery__clear', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.hxt-gallery' );
		box.find( 'input[type=hidden]' ).val( '' );
		box.find( '.hxt-gallery__thumbs' ).empty();
		$( this ).prop( 'hidden', true );
	} );
}( jQuery ) );
