/**
 * Masterplan Instagram Feed: carousel arrows, autoplay and pause button.
 * Swiping and scrolling work without this script; it only adds the controls.
 */
( function () {
	'use strict';

	if ( window.mpdifCarousel ) {
		return;
	}

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function track( c ) {
		return c.querySelector( '.mpdif__track' );
	}

	function stepSize( t ) {
		var item = t.querySelector( '.mpdif__item' );
		var gap = parseFloat( window.getComputedStyle( t ).columnGap ) || 0;
		return item ? item.getBoundingClientRect().width + gap : t.clientWidth;
	}

	function atEnd( t ) {
		return t.scrollLeft >= t.scrollWidth - t.clientWidth - 2;
	}

	function update( c ) {
		var t = track( c );
		var prev = c.querySelector( '.mpdif__nav--prev' );
		var next = c.querySelector( '.mpdif__nav--next' );
		if ( ! t ) {
			return;
		}
		if ( prev ) {
			prev.disabled = t.scrollLeft <= 2;
		}
		if ( next ) {
			next.disabled = atEnd( t );
		}
	}

	function go( c, dir, loop ) {
		var t = track( c );
		if ( ! t ) {
			return;
		}
		if ( loop && dir > 0 && atEnd( t ) ) {
			t.scrollTo( { left: 0 } );
			return;
		}
		t.scrollBy( { left: dir * stepSize( t ) } );
	}

	function setPaused( c, paused ) {
		var btn = c.querySelector( '.mpdif__pause' );
		c.mpdifPaused = paused;
		if ( btn ) {
			btn.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', paused ? 'Resume automatic scrolling' : 'Pause automatic scrolling' );
		}
	}

	function init() {
		var list = document.querySelectorAll( '.mpdif__carousel' );
		Array.prototype.forEach.call( list, function ( c ) {
			var seconds;
			if ( c.mpdifReady ) {
				return;
			}
			c.mpdifReady = true;
			update( c );

			seconds = parseInt( c.getAttribute( 'data-autoplay' ), 10 );
			if ( ! seconds || seconds < 1 ) {
				return;
			}
			if ( reduceMotion ) {
				setPaused( c, true );
			}
			c.mpdifHover = false;
			c.addEventListener( 'mouseenter', function () {
				c.mpdifHover = true;
			} );
			c.addEventListener( 'mouseleave', function () {
				c.mpdifHover = false;
			} );
			// Someone touching or tabbing into the carousel is in control from then on.
			c.addEventListener( 'touchstart', function () {
				setPaused( c, true );
			}, { passive: true } );
			c.addEventListener( 'focusin', function ( e ) {
				if ( ! e.target.classList.contains( 'mpdif__pause' ) ) {
					setPaused( c, true );
				}
			} );
			window.setInterval( function () {
				if ( ! c.mpdifPaused && ! c.mpdifHover && ! document.hidden && document.body.contains( c ) ) {
					go( c, 1, true );
				}
			}, seconds * 1000 );
		} );
	}

	// One listener for every carousel, including ones Elementor adds to the page later.
	document.addEventListener( 'click', function ( e ) {
		var nav = e.target.closest ? e.target.closest( '.mpdif__nav, .mpdif__pause' ) : null;
		var c = nav ? nav.closest( '.mpdif__carousel' ) : null;
		if ( ! c ) {
			return;
		}
		if ( nav.classList.contains( 'mpdif__pause' ) ) {
			setPaused( c, ! c.mpdifPaused );
			return;
		}
		setPaused( c, true );
		go( c, nav.classList.contains( 'mpdif__nav--prev' ) ? -1 : 1, false );
	} );

	document.addEventListener( 'scroll', function ( e ) {
		var t = e.target;
		if ( t && t.classList && t.classList.contains( 'mpdif__track' ) ) {
			update( t.closest( '.mpdif__carousel' ) );
		}
	}, true );

	window.addEventListener( 'resize', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.mpdif__carousel' ), update );
	} );

	window.mpdifCarousel = { init: init };

	if ( 'loading' !== document.readyState ) {
		init();
	} else {
		document.addEventListener( 'DOMContentLoaded', init );
	}

	window.addEventListener( 'load', function () {
		init();
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/mpdif_instagram_feed.default', init );
		}
	} );
}() );
