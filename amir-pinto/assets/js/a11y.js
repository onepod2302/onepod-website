/* Accessibility toolbar. Settings live in localStorage under "amirA11y". */
( function () {
	var root = document.getElementById( 'a11y' );
	if ( ! root ) {
		return;
	}
	var KEY = 'amirA11y';
	var SIZES = [ 100, 115, 130, 150 ];
	var html = document.documentElement;
	var toggle = root.querySelector( '.a11y__toggle' );
	var panel = root.querySelector( '.a11y__panel' );
	var sizeOut = root.querySelector( '.a11y__size-value' );
	var state;

	try {
		state = JSON.parse( localStorage.getItem( KEY ) || '{}' ) || {};
	} catch ( e ) {
		state = {};
	}

	function save() {
		try {
			localStorage.setItem( KEY, JSON.stringify( state ) );
		} catch ( e ) {}
	}

	function apply() {
		var size = state.size || 0;
		for ( var i = 1; i < SIZES.length; i++ ) {
			html.classList.toggle( 'a11y-size-' + i, size === i );
		}
		sizeOut.textContent = SIZES[ size ] + '%';
		root.querySelectorAll( '[data-a11y]' ).forEach( function ( b ) {
			var k = b.getAttribute( 'data-a11y' );
			html.classList.toggle( 'a11y-' + k, !! state[ k ] );
			b.setAttribute( 'aria-pressed', state[ k ] ? 'true' : 'false' );
		} );
	}

	function open( show ) {
		panel.hidden = ! show;
		toggle.setAttribute( 'aria-expanded', show ? 'true' : 'false' );
		if ( show ) {
			panel.querySelector( 'button' ).focus();
		}
	}

	toggle.addEventListener( 'click', function () {
		open( panel.hidden );
	} );
	root.querySelector( '.a11y__close' ).addEventListener( 'click', function () {
		open( false );
		toggle.focus();
	} );
	root.querySelectorAll( '[data-a11y]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var k = b.getAttribute( 'data-a11y' );
			state[ k ] = ! state[ k ];
			save();
			apply();
		} );
	} );
	root.querySelectorAll( '[data-a11y-size]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var next = ( state.size || 0 ) + parseInt( b.getAttribute( 'data-a11y-size' ), 10 );
			state.size = Math.max( 0, Math.min( SIZES.length - 1, next ) );
			save();
			apply();
		} );
	} );
	root.querySelector( '.a11y__reset' ).addEventListener( 'click', function () {
		state = {};
		save();
		apply();
	} );

	// Escape closes the panel; a click outside it too.
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! panel.hidden ) {
			open( false );
			toggle.focus();
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! panel.hidden && ! root.contains( e.target ) ) {
			open( false );
		}
	} );

	apply();
} )();
