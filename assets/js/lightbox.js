/**
 * LU3G Gallery Prodotti — lightbox leggera, condivisa da tutti i widget della pagina.
 *
 * window.LU3GGPLightbox.open( items, index, options, opener )
 *   items:   [ { src, srcset, w, h, caption, alt } ]
 *   options: { caption: bool, counter: bool, bg: colore, color: colore }
 *   opener:  elemento a cui tornare col focus alla chiusura.
 *
 * Tastiera: frecce sinistra/destra, Esc, Tab che resta dentro la finestra. Mobile: swipe orizzontale per cambiare
 * foto, swipe verso il basso per chiudere. Clic sullo sfondo: chiude. La foto è sempre intera (object-fit: contain),
 * qualunque sia il formato. Le vicine vengono precaricate.
 */
( function () {
	'use strict';

	if ( window.LU3GGPLightbox ) {
		return;
	}

	var L = window.lu3gGpL10n || {};
	var t = function ( key, def ) {
		return L[ key ] || def;
	};
	var ARROW = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var CLOSE = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

	var el, img, count, caption, prev, next, close;
	var state = { items: [], index: 0, opts: {}, opener: null, overflow: '' };

	function build() {
		el = document.createElement( 'div' );
		el.className = 'lu3g-gp-lb';
		el.hidden = true;
		el.setAttribute( 'role', 'dialog' );
		el.setAttribute( 'aria-modal', 'true' );
		el.setAttribute( 'aria-label', t( 'dialog', 'Galleria immagini' ) );
		el.innerHTML =
			'<div class="lu3g-gp-lb__bar"><span class="lu3g-gp-lb__count" aria-live="polite"></span>' +
			'<button type="button" class="lu3g-gp-lb__btn lu3g-gp-lb__close">' + CLOSE + '</button></div>' +
			'<div class="lu3g-gp-lb__stage"><figure class="lu3g-gp-lb__fig"><img class="lu3g-gp-lb__img" alt="" decoding="async"></figure>' +
			'<button type="button" class="lu3g-gp-lb__btn lu3g-gp-lb__nav lu3g-gp-lb__nav--prev">' + ARROW + '</button>' +
			'<button type="button" class="lu3g-gp-lb__btn lu3g-gp-lb__nav lu3g-gp-lb__nav--next">' + ARROW + '</button></div>' +
			'<div class="lu3g-gp-lb__caption"></div>';
		document.body.appendChild( el );

		img = el.querySelector( '.lu3g-gp-lb__img' );
		count = el.querySelector( '.lu3g-gp-lb__count' );
		caption = el.querySelector( '.lu3g-gp-lb__caption' );
		prev = el.querySelector( '.lu3g-gp-lb__nav--prev' );
		next = el.querySelector( '.lu3g-gp-lb__nav--next' );
		close = el.querySelector( '.lu3g-gp-lb__close' );
		close.setAttribute( 'aria-label', t( 'close', 'Chiudi' ) );
		prev.setAttribute( 'aria-label', t( 'prev', 'Immagine precedente' ) );
		next.setAttribute( 'aria-label', t( 'next', 'Immagine successiva' ) );

		close.addEventListener( 'click', hide );
		prev.addEventListener( 'click', function () {
			go( -1 );
		} );
		next.addEventListener( 'click', function () {
			go( 1 );
		} );
		img.addEventListener( 'load', function () {
			el.classList.remove( 'is-loading' );
		} );
		img.addEventListener( 'error', function () {
			el.classList.remove( 'is-loading' );
		} );

		// Clic sullo sfondo (non sulla foto né sui pulsanti): chiude.
		el.querySelector( '.lu3g-gp-lb__stage' ).addEventListener( 'click', function ( e ) {
			if ( e.target === e.currentTarget || e.target.classList.contains( 'lu3g-gp-lb__fig' ) ) {
				hide();
			}
		} );

		el.addEventListener( 'keydown', onKey );
		swipe( el.querySelector( '.lu3g-gp-lb__stage' ) );
	}

	function onKey( e ) {
		if ( 'Escape' === e.key ) {
			e.preventDefault();
			hide();
		} else if ( 'ArrowLeft' === e.key ) {
			e.preventDefault();
			go( -1 );
		} else if ( 'ArrowRight' === e.key ) {
			e.preventDefault();
			go( 1 );
		} else if ( 'Tab' === e.key ) {
			// Il focus resta tra i pulsanti visibili della lightbox.
			var list = Array.prototype.filter.call( el.querySelectorAll( 'button' ), function ( b ) {
				return b.offsetParent !== null;
			} );
			var i = list.indexOf( document.activeElement );
			if ( e.shiftKey && i <= 0 ) {
				e.preventDefault();
				list[ list.length - 1 ].focus();
			} else if ( ! e.shiftKey && i === list.length - 1 ) {
				e.preventDefault();
				list[ 0 ].focus();
			}
		}
	}

	/** Swipe: orizzontale cambia foto, verso il basso chiude. */
	function swipe( area ) {
		var x0 = null;
		var y0 = 0;
		area.addEventListener( 'pointerdown', function ( e ) {
			if ( 'mouse' === e.pointerType && 0 !== e.button ) {
				return;
			}
			x0 = e.clientX;
			y0 = e.clientY;
		} );
		area.addEventListener( 'pointerup', function ( e ) {
			if ( null === x0 ) {
				return;
			}
			var dx = e.clientX - x0;
			var dy = e.clientY - y0;
			x0 = null;
			if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( dy ) ) {
				go( dx < 0 ? 1 : -1 );
			} else if ( dy > 90 && Math.abs( dy ) > Math.abs( dx ) * 1.5 && 'mouse' !== e.pointerType ) {
				hide();
			}
		} );
		area.addEventListener( 'pointercancel', function () {
			x0 = null;
		} );
	}

	function render() {
		var item = state.items[ state.index ];
		if ( ! item ) {
			return;
		}
		var n = state.items.length;
		el.classList.add( 'is-loading' );
		img.removeAttribute( 'srcset' );
		img.removeAttribute( 'width' );
		img.removeAttribute( 'height' );
		if ( item.w && item.h ) {
			img.width = item.w;
			img.height = item.h;
		}
		if ( item.srcset ) {
			img.sizes = '100vw';
			img.srcset = item.srcset;
		}
		img.src = item.src;
		img.alt = item.alt || '';
		if ( img.complete && img.naturalWidth ) {
			el.classList.remove( 'is-loading' );
		}
		el.classList.toggle( 'is-single', n < 2 );
		count.textContent = state.opts.counter && n > 1 ? t( 'counter', '%1$s di %2$s' ).replace( '%1$s', state.index + 1 ).replace( '%2$s', n ) : '';
		caption.textContent = state.opts.caption ? item.caption || '' : '';

		// Precarico la foto precedente e la successiva.
		[ -1, 1 ].forEach( function ( d ) {
			var other = state.items[ ( state.index + d + n ) % n ];
			if ( other && other !== item ) {
				var pre = new Image();
				if ( other.srcset ) {
					pre.sizes = '100vw';
					pre.srcset = other.srcset;
				}
				pre.src = other.src;
			}
		} );
	}

	function go( d ) {
		var n = state.items.length;
		if ( n < 2 ) {
			return;
		}
		state.index = ( state.index + d + n ) % n;
		render();
	}

	function open( items, index, opts, opener ) {
		if ( ! items || ! items.length ) {
			return;
		}
		if ( ! el ) {
			build();
		}
		state.items = items;
		state.index = Math.max( 0, Math.min( index || 0, items.length - 1 ) );
		state.opts = opts || {};
		state.opener = opener || document.activeElement;
		el.style.setProperty( '--gp-lb-bg', state.opts.bg || '' );
		el.style.setProperty( '--gp-lb-color', state.opts.color || '' );
		if ( el.hidden ) {
			state.overflow = document.documentElement.style.overflow;
			document.documentElement.style.overflow = 'hidden';
		}
		el.hidden = false;
		render();
		close.focus();
	}

	function hide() {
		if ( ! el || el.hidden ) {
			return;
		}
		el.hidden = true;
		img.removeAttribute( 'src' );
		img.removeAttribute( 'srcset' );
		document.documentElement.style.overflow = state.overflow;
		if ( state.opener && state.opener.focus ) {
			state.opener.focus();
		}
	}

	window.LU3GGPLightbox = { open: open, close: hide };
} )();
