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

/* Gallery filters and the tabs of the skin settings. Without JavaScript everything is simply visible. */
( function () {
	'use strict';
	var all = function ( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	};

	var filters = document.querySelector( '.hxt-filters' );
	if ( filters ) {
		filters.hidden = false;
		filters.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( 'button' );
			if ( ! btn ) return;
			all( 'button', filters ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', String( b === btn ) ); } );
			all( '.hxt-card--skin' ).forEach( function ( c ) {
				var kinds = String( c.dataset.kinds || '' ).split( ' ' );
				c.hidden = !! btn.dataset.kind && kinds.indexOf( btn.dataset.kind ) === -1;
			} );
		} );
	}

	var nav = document.querySelector( '.hxt-tabs' );
	if ( ! nav ) return;
	var wrap = nav.parentNode;
	var form = wrap.querySelector( '.hxt-form' );
	var tabs = all( 'button', nav );
	var open = function ( id ) {
		tabs.forEach( function ( t ) {
			if ( t.dataset.tab === id ) t.setAttribute( 'aria-current', 'true' );
			else t.removeAttribute( 'aria-current' );
		} );
		all( 'section[data-panel]', wrap ).forEach( function ( s ) { s.hidden = s.dataset.panel !== id; } );
		form.hidden = ! form.querySelector( 'section[data-panel]:not([hidden])' );
		try {
			window.sessionStorage.setItem( 'hxt-tab', id ); // Saving reloads the page: come back to the same tab.
		} catch ( err ) {
			return;
		}
	};
	var wanted = '';
	try {
		wanted = window.sessionStorage.getItem( 'hxt-tab' ) || '';
	} catch ( err ) {
		wanted = '';
	}
	// The HexaApp menu opens a chosen part: "...&section=footer".
	var section = new URLSearchParams( window.location.search ).get( 'section' );
	wanted = section || wanted;
	nav.hidden = false;
	wrap.classList.add( 'hxt-tabbed' );
	open( tabs.some( function ( t ) { return t.dataset.tab === wanted; } ) ? wanted : tabs[ 0 ].dataset.tab );
	nav.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( 'button' );
		if ( btn ) open( btn.dataset.tab );
	} );
	// A wrong value on a hidden tab would block saving without a word: open that tab first.
	form.addEventListener( 'invalid', function ( e ) {
		var section = e.target.closest( 'section[data-panel]' );
		if ( section && section.hidden ) open( section.dataset.panel );
	}, true );
}() );
