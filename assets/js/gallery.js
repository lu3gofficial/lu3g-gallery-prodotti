/**
 * LU3G Gallery Prodotti — comportamento sul sito e nell'editor.
 *
 * Avvio: handler di Elementor (frontend/element_ready/lu3g-gallery-prodotti.default), che vale per le pagine, l'editor
 * in tempo reale, i popup e i contenuti caricati via AJAX (load more dei Listing Grid, JetSmartFilters), perché
 * Elementor rilancia element_ready sui nuovi elementi. In più una scansione di riserva al caricamento della pagina e
 * dopo gli eventi AJAX di JetEngine/JetSmartFilters, per le gallery che nessuno ha avviato.
 *
 * Ogni gallery (.lu3g-gp) ha la sua istanza, con la configurazione letta da data-lu3g-gp: più widget nella stessa
 * pagina non si toccano. Un'istanza si ferma (observer, Swiper, eventi) quando Elementor ridisegna il widget.
 *
 * Layout:
 * - griglia: con "due righe / due colonne" calcola l'altezza delle righe (--gp-row) e con una colonna sola toglie
 *   gli span (classe is-1col);
 * - masonry: ogni foto nella colonna più corta, calcolata dai rapporti noti (niente misure del DOM, niente salti);
 * - carosello: Swiper di Elementor (elementorFrontend.utils.swiper); senza Swiper resta uno scorrimento a mano;
 * - principale + miniature: cambio foto con dissolvenza, zoom o scorrimento, frecce, tastiera, swipe.
 */
( function () {
	'use strict';

	var L = window.lu3gGpL10n || {};
	var reducedQuery = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;

	function reduced() {
		return !! ( reducedQuery && reducedQuery.matches );
	}

	function each( list, fn ) {
		Array.prototype.forEach.call( list, fn );
	}

	/** Valore numerico di una variabile CSS (px, em, rem). */
	function cssNumber( el, name, def ) {
		var style = window.getComputedStyle( el );
		var raw = style.getPropertyValue( name ).trim();
		var n = parseFloat( raw );
		if ( isNaN( n ) ) {
			return def;
		}
		if ( /r?em$/.test( raw ) ) {
			return n * parseFloat( /rem$/.test( raw ) ? window.getComputedStyle( document.documentElement ).fontSize : style.fontSize );
		}
		return n;
	}

	function shapeOf( r ) {
		return r < 0.9 ? 'portrait' : r > 1.1 ? 'landscape' : 'square';
	}

	/* ================================================================ Istanza */

	function Gallery( root ) {
		this.root = root;
		this.cleanups = [];
		this.destroyed = false;
		try {
			this.cfg = JSON.parse( root.getAttribute( 'data-lu3g-gp' ) || '{}' );
		} catch ( e ) {
			this.cfg = {};
		}
		this.layout = this.cfg.layout || 'grid';
		this.items = root.querySelectorAll( '.lu3g-gp__item' );

		this.unknownSizes();
		if ( 'grid' === this.layout ) {
			this.grid();
		} else if ( 'masonry' === this.layout ) {
			this.masonry();
		} else if ( 'carousel' === this.layout ) {
			this.carousel();
		} else if ( 'product' === this.layout ) {
			this.product();
		}
		this.entrance();
		this.lightbox();
	}

	Gallery.prototype.on = function ( target, type, fn, opts ) {
		target.addEventListener( type, fn, opts );
		this.cleanups.push( function () {
			target.removeEventListener( type, fn, opts );
		} );
	};

	Gallery.prototype.observeResize = function ( fn ) {
		if ( ! window.ResizeObserver ) {
			this.on( window, 'resize', fn );
			return;
		}
		var ro = new window.ResizeObserver( fn );
		ro.observe( this.root );
		this.cleanups.push( function () {
			ro.disconnect();
		} );
	};

	Gallery.prototype.destroy = function () {
		this.destroyed = true;
		this.cleanups.forEach( function ( fn ) {
			fn();
		} );
		this.cleanups = [];
		if ( this.swiper && this.swiper.destroy ) {
			this.swiper.destroy( true, true );
		}
		this.swiper = null;
		delete this.root.lu3gGp;
	};

	/** Le impostazioni dell'editor che cambiano solo CSS (colonne, spazi) non ridisegnano il widget. */
	Gallery.prototype.refresh = function () {
		if ( this.relayout ) {
			this.relayout( true );
		}
	};

	/** Immagini esterne senza misure: proporzione e orientamento letti quando arrivano. */
	Gallery.prototype.unknownSizes = function () {
		var self = this;
		each( this.root.querySelectorAll( '.lu3g-gp__item.is-unknown img' ), function ( img ) {
			var done = function () {
				if ( ! img.naturalWidth || ! img.naturalHeight ) {
					return;
				}
				var item = img.closest( '.lu3g-gp__item' );
				var r = img.naturalWidth / img.naturalHeight;
				item.style.setProperty( '--gp-r', r.toFixed( 4 ) );
				item.classList.remove( 'is-unknown', 'is-portrait', 'is-landscape', 'is-square' );
				item.classList.add( 'is-' + shapeOf( r ) );
				if ( self.relayout ) {
					self.relayout( true );
				}
			};
			if ( img.complete ) {
				done();
			} else {
				self.on( img, 'load', done );
			}
		} );
	};

	/* ================================================================ Griglia */

	Gallery.prototype.grid = function () {
		var root = this.root;
		if ( ! root.classList.contains( 'lu3g-gp--mix-span' ) ) {
			return;
		}
		var grid = root.querySelector( '.lu3g-gp__grid' );
		// Altezza delle righe = larghezza di una colonna, ricalcolata a ogni cambio di larghezza.
		this.relayout = function () {
			var cols = Math.max( 1, Math.round( cssNumber( root, '--gp-cols', 3 ) ) );
			var gap = cssNumber( root, '--gp-gap', 12 );
			var width = grid ? grid.getBoundingClientRect().width : 0;
			root.classList.toggle( 'is-1col', cols < 2 );
			if ( width > 0 ) {
				root.style.setProperty( '--gp-row', ( ( width - gap * ( cols - 1 ) ) / cols ).toFixed( 2 ) + 'px' );
				root.classList.add( 'has-rows' );
			}
		};
		this.relayout();
		this.observeResize( this.relayout );
	};

	/* ================================================================ Masonry */

	Gallery.prototype.masonry = function () {
		var root = this.root;
		var grid = root.querySelector( '.lu3g-gp__grid' );
		var items = Array.prototype.slice.call( this.items );
		var current = 0;
		if ( ! grid || ! items.length ) {
			return;
		}
		this.relayout = function ( force ) {
			var cols = Math.max( 1, Math.round( cssNumber( root, '--gp-cols', 3 ) ) );
			if ( cols === current && ! force ) {
				return;
			}
			current = cols;
			var width = grid.getBoundingClientRect().width || 1;
			var gap = cssNumber( root, '--gp-gap', 12 );
			var colWidth = ( width - gap * ( cols - 1 ) ) / cols || 1;
			var heights = [];
			var columns = [];
			for ( var c = 0; c < cols; c++ ) {
				var col = document.createElement( 'div' );
				col.className = 'lu3g-gp__col';
				columns.push( col );
				heights.push( 0 );
			}
			// Altezza di ogni foto alla larghezza della colonna = larghezza / rapporto (+ lo spazio sotto).
			items.forEach( function ( item ) {
				var r = parseFloat( item.style.getPropertyValue( '--gp-r' ) ) || 1;
				var min = heights.indexOf( Math.min.apply( Math, heights ) );
				columns[ min ].appendChild( item );
				heights[ min ] += colWidth / r + gap;
			} );
			grid.innerHTML = '';
			columns.forEach( function ( col ) {
				grid.appendChild( col );
			} );
			root.classList.add( 'is-js' );
		};
		this.relayout();
		this.observeResize( this.relayout.bind( this, false ) );
	};

	/* ================================================================ Carosello */

	Gallery.prototype.carousel = function () {
		var self = this;
		var root = this.root;
		var cfg = this.cfg.slider || {};
		var container = root.querySelector( '.lu3g-gp__swiper' );
		var ef = window.elementorFrontend;
		var SwiperClass = ( ef && ef.utils && ef.utils.swiper ) || window.Swiper;
		var count = this.cfg.count || 0;
		if ( ! container ) {
			return;
		}
		if ( ! SwiperClass || count < 2 ) {
			// Senza Swiper (o con una sola foto): scorrimento a mano con lo snap del CSS; le frecce fanno scorrere.
			container.classList.add( 'is-noswiper' );
			each( root.querySelectorAll( '.lu3g-gp__dots, .lu3g-gp__pause' ), function ( el ) {
				el.hidden = true;
			} );
			each( root.querySelectorAll( '.lu3g-gp__arrow' ), function ( el ) {
				var dir = el.classList.contains( 'lu3g-gp__arrow--prev' ) ? -1 : 1;
				el.hidden = count < 2;
				self.on( el, 'click', function () {
					container.scrollBy( { left: dir * container.clientWidth * 0.8, behavior: reduced() ? 'auto' : 'smooth' } );
				} );
			} );
			return;
		}

		// Classe del contenitore che la versione di Swiper caricata da Elementor si aspetta.
		var swiperClass = ef && ef.config && ef.config.swiperClass;
		if ( swiperClass && ! container.classList.contains( swiperClass ) ) {
			container.classList.remove( 'swiper', 'swiper-container' );
			container.classList.add( swiperClass );
		}

		var bp = ( ef && ef.config && ef.config.responsive && ef.config.responsive.activeBreakpoints ) || {};
		var mobile = bp.mobile ? bp.mobile.value : 767;
		var tablet = bp.tablet ? bp.tablet.value : 1024;
		var gap = cssNumber( root, '--gp-gap', 12 );
		var spv = cfg.spv || [ 1, 2, 3 ];
		var auto = 'height' === cfg.mode;
		var maxVisible = auto ? 2 : Math.max( spv[ 0 ], spv[ 1 ], spv[ 2 ] );
		var noMotion = reduced();
		var config = {
			slidesPerView: auto ? 'auto' : Math.min( spv[ 0 ], count ),
			spaceBetween: gap,
			speed: noMotion ? 0 : cfg.speed || 600,
			loop: !! cfg.loop && count > maxVisible,
			watchOverflow: true,
			grabCursor: true,
			keyboard: { enabled: true, onlyInViewport: true },
			a11y: {
				enabled: true,
				prevSlideMessage: L.prev || 'Immagine precedente',
				nextSlideMessage: L.next || 'Immagine successiva',
			},
			breakpoints: {},
		};
		if ( config.loop && auto ) {
			config.loopedSlides = count; // Swiper 8 con slide di larghezza variabile
			config.loopAdditionalSlides = 2;
		}
		if ( ! auto ) {
			config.breakpoints[ mobile + 1 ] = { slidesPerView: Math.min( spv[ 1 ], count ) };
			config.breakpoints[ tablet + 1 ] = { slidesPerView: Math.min( spv[ 2 ], count ) };
		}
		if ( cfg.autoplay && ! noMotion ) {
			config.autoplay = { delay: cfg.autoplay, disableOnInteraction: false };
		}
		var prev = root.querySelector( '.lu3g-gp__arrow--prev' );
		var next = root.querySelector( '.lu3g-gp__arrow--next' );
		if ( prev && next ) {
			config.navigation = { prevEl: prev, nextEl: next };
		}
		var dots = root.querySelector( '.lu3g-gp__dots' );
		if ( dots ) {
			config.pagination = { el: dots, clickable: true };
		}
		var pause = root.querySelector( '.lu3g-gp__pause' );
		if ( pause && ! config.autoplay ) {
			pause.hidden = true;
		}

		// Con Elementor il costruttore restituisce una promessa (Swiper viene caricato quando serve).
		Promise.resolve( new SwiperClass( container, config ) ).then( function ( swiper ) {
			if ( self.destroyed ) {
				swiper.destroy( true, true );
				return;
			}
			self.swiper = swiper;
			if ( ! config.autoplay || ! swiper.autoplay ) {
				return;
			}
			var paused = false;
			var hold = function () {
				swiper.autoplay.stop();
			};
			var resume = function () {
				if ( ! paused && ! root.contains( document.activeElement ) && ! root.matches( ':hover' ) ) {
					swiper.autoplay.start();
				}
			};
			// Pausa al passaggio del mouse e col focus da tastiera (WCAG 2.2.2), più il tasto pausa.
			self.on( root, 'mouseenter', hold );
			self.on( root, 'mouseleave', resume );
			self.on( root, 'focusin', hold );
			self.on( root, 'focusout', function () {
				window.setTimeout( resume, 0 );
			} );
			if ( pause ) {
				self.on( pause, 'click', function () {
					paused = ! paused;
					pause.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
					pause.setAttribute( 'aria-label', paused ? L.play || 'Riprendi lo scorrimento' : L.pause || 'Metti in pausa lo scorrimento' );
					if ( paused ) {
						hold();
					}
				} );
			}
		} );

		this.relayout = function () {
			var g = cssNumber( root, '--gp-gap', 12 );
			if ( self.swiper && self.swiper.params && self.swiper.params.spaceBetween !== g ) {
				self.swiper.params.spaceBetween = g;
				self.swiper.update();
			}
		};
	};

	/* ================================================================ Principale + miniature */

	Gallery.prototype.product = function () {
		var self = this;
		var root = this.root;
		var stage = root.querySelector( '.lu3g-gp__stage' );
		if ( ! stage ) {
			return;
		}
		var frames = stage.querySelectorAll( '.lu3g-gp__frame' );
		var blurs = stage.querySelectorAll( '.lu3g-gp__blur' );
		var thumbs = root.querySelectorAll( '.lu3g-gp__thumb' );
		var countEl = stage.querySelector( '[data-gp-current]' );
		var thumbBox = root.querySelector( '.lu3g-gp__thumbs' );
		var cfg = this.cfg.product || {};
		var n = frames.length;
		var cur = 0;
		var busy = null;
		this.current = function () {
			return cur;
		};

		// Le foto non attive non ricevono il focus (né il clic).
		each( frames, function ( f, i ) {
			if ( i !== cur ) {
				f.inert = true;
				f.setAttribute( 'aria-hidden', 'true' );
			}
		} );

		var speed = function () {
			return cssNumber( root, '--gp-speed', 450 );
		};

		/** Il riquadro "si adatta alla foto": anima il cambio d'altezza. */
		function adapt( to ) {
			if ( 'adapt' !== cfg.mode ) {
				return;
			}
			var r = parseFloat( frames[ to ].style.getPropertyValue( '--gp-r' ) ) || 1;
			var from = stage.getBoundingClientRect().height;
			stage.style.setProperty( '--gp-cur', r );
			var dest = stage.getBoundingClientRect().height;
			if ( ! reduced() && stage.animate && Math.abs( dest - from ) > 1 ) {
				stage.animate( [ { height: from + 'px' }, { height: dest + 'px' } ], { duration: speed(), easing: 'cubic-bezier(.2,.7,.2,1)' } );
			}
		}

		/** Scorrimento: la foto nuova entra dal lato della direzione, la vecchia esce dall'altro. */
		function slide( from, to, dir ) {
			if ( reduced() || ! frames[ to ].animate ) {
				return;
			}
			var opts = { duration: speed(), easing: 'cubic-bezier(.2,.7,.2,1)' };
			frames[ from ].classList.add( 'is-leaving' );
			frames[ to ].animate( [ { transform: 'translateX(' + dir * 100 + '%)' }, { transform: 'none' } ], opts );
			var out = frames[ from ].animate( [ { transform: 'none', opacity: 1 }, { transform: 'translateX(' + dir * -100 + '%)', opacity: 1 } ], opts );
			busy = out;
			out.onfinish = out.oncancel = function () {
				frames[ from ].classList.remove( 'is-leaving' );
				if ( busy === out ) {
					busy = null;
				}
			};
		}

		function go( to, dir ) {
			to = ( to + n ) % n;
			if ( to === cur || n < 2 ) {
				return;
			}
			dir = dir || ( to > cur ? 1 : -1 );
			var from = cur;
			cur = to;
			adapt( to );
			if ( 'slide' === cfg.transition ) {
				slide( from, to, dir );
			}
			each( frames, function ( f, i ) {
				var on = i === to;
				f.classList.toggle( 'is-active', on );
				f.inert = ! on;
				if ( on ) {
					f.removeAttribute( 'aria-hidden' );
				} else {
					f.setAttribute( 'aria-hidden', 'true' );
				}
			} );
			each( blurs, function ( b, i ) {
				b.classList.toggle( 'is-active', i === to );
			} );
			each( thumbs, function ( t, i ) {
				t.classList.toggle( 'is-active', i === to );
				if ( i === to ) {
					t.setAttribute( 'aria-current', 'true' );
					scrollThumb( t );
				} else {
					t.removeAttribute( 'aria-current' );
				}
			} );
			if ( countEl ) {
				countEl.textContent = to + 1;
			}
		}
		this.go = go;

		/** Porta in vista la miniatura attiva scorrendo solo la fila delle miniature, non la pagina. */
		function scrollThumb( t ) {
			if ( ! thumbBox ) {
				return;
			}
			var box = thumbBox.getBoundingClientRect();
			var r = t.getBoundingClientRect();
			if ( thumbBox.scrollHeight > thumbBox.clientHeight + 1 && 'column' === window.getComputedStyle( thumbBox ).flexDirection ) {
				thumbBox.scrollTop += r.top - box.top - ( box.height - r.height ) / 2;
			} else {
				thumbBox.scrollLeft += r.left - box.left - ( box.width - r.width ) / 2;
			}
		}

		each( thumbs, function ( t, i ) {
			self.on( t, 'click', function () {
				go( i );
			} );
		} );
		if ( thumbBox ) {
			// Frecce della tastiera tra le miniature (e la foto segue).
			self.on( thumbBox, 'keydown', function ( e ) {
				var keys = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 };
				if ( ! keys[ e.key ] ) {
					return;
				}
				e.preventDefault();
				go( cur + keys[ e.key ], keys[ e.key ] );
				thumbs[ cur ].focus();
			} );
		}
		// Frecce sulla foto principale e (se attive) sulle miniature: stessa funzione.
		each( root.querySelectorAll( '.lu3g-gp__product .lu3g-gp__arrow' ), function ( a ) {
			var d = a.classList.contains( 'lu3g-gp__arrow--prev' ) ? -1 : 1;
			self.on( a, 'click', function () {
				go( cur + d, d );
			} );
		} );
		self.on( stage, 'keydown', function ( e ) {
			if ( 'ArrowLeft' === e.key || 'ArrowRight' === e.key ) {
				e.preventDefault();
				go( cur + ( 'ArrowLeft' === e.key ? -1 : 1 ), 'ArrowLeft' === e.key ? -1 : 1 );
			}
		} );

		// Swipe sulla foto principale; dopo uno swipe il clic non apre la lightbox.
		var x0 = null;
		var y0 = 0;
		self.on( stage, 'pointerdown', function ( e ) {
			x0 = e.clientX;
			y0 = e.clientY;
		} );
		self.on( stage, 'pointerup', function ( e ) {
			if ( null === x0 ) {
				return;
			}
			var dx = e.clientX - x0;
			var dy = e.clientY - y0;
			x0 = null;
			if ( Math.abs( dx ) > 40 && Math.abs( dx ) > Math.abs( dy ) ) {
				self.swiped = Date.now();
				go( cur + ( dx < 0 ? 1 : -1 ), dx < 0 ? 1 : -1 );
			}
		} );
		self.on( stage, 'pointercancel', function () {
			x0 = null;
		} );
		self.on( stage, 'dragstart', function ( e ) {
			e.preventDefault();
		} );
	};

	/* ================================================================ Entrata allo scroll */

	Gallery.prototype.entrance = function () {
		var root = this.root;
		var cfg = this.cfg.enter || {};
		if ( ! cfg.type || 'none' === cfg.type || reduced() || ! window.IntersectionObserver ) {
			return;
		}
		var stagger = cfg.stagger || 0;
		var delay = cfg.delay || 0;
		var targets;
		var perItem = 'grid' === this.layout || 'masonry' === this.layout;
		if ( 'product' === this.layout ) {
			targets = [ root.querySelector( '.lu3g-gp__stage' ) ].concat( Array.prototype.slice.call( root.querySelectorAll( '.lu3g-gp__thumb' ) ) );
		} else {
			targets = Array.prototype.slice.call( this.items );
		}
		targets = targets.filter( Boolean );
		if ( ! targets.length ) {
			return;
		}
		targets.forEach( function ( t ) {
			t.setAttribute( 'data-gp-enter', '' );
		} );
		root.classList.add( 'is-enter-ready' );

		var duration = cssNumber( root, '--gp-enter-dur', 700 );
		var order = function ( el ) {
			var i = el.getAttribute( 'data-gp-index' );
			return null === i ? targets.indexOf( el ) : parseInt( i, 10 );
		};
		var show = function ( list ) {
			list.sort( function ( a, b ) {
				return order( a ) - order( b );
			} );
			list.forEach( function ( el, k ) {
				var d = delay + Math.min( k, 12 ) * stagger;
				el.style.setProperty( '--gp-d', d + 'ms' );
				el.classList.add( 'is-in' );
				// A entrata finita si toglie tutto: hover e transizioni tornano quelle normali.
				window.setTimeout( function () {
					el.removeAttribute( 'data-gp-enter' );
					el.classList.remove( 'is-in' );
					el.style.removeProperty( '--gp-d' );
				}, d + duration + 80 );
			} );
		};

		var io = new window.IntersectionObserver(
			function ( entries ) {
				var batch = [];
				entries.forEach( function ( en ) {
					if ( en.isIntersecting ) {
						io.unobserve( en.target );
						if ( perItem ) {
							batch.push( en.target );
						} else {
							batch = targets.slice();
						}
					}
				} );
				if ( batch.length ) {
					show( batch );
				}
			},
			{ rootMargin: '0px 0px -8% 0px', threshold: 0.12 }
		);
		if ( perItem ) {
			targets.forEach( function ( t ) {
				io.observe( t );
			} );
		} else {
			io.observe( root );
		}
		this.cleanups.push( function () {
			io.disconnect();
		} );
	};

	/* ================================================================ Lightbox */

	Gallery.prototype.lightbox = function () {
		var self = this;
		var root = this.root;
		var opts = this.cfg.lightbox;
		if ( ! opts || ! window.LU3GGPLightbox ) {
			return;
		}
		self.on( root, 'click', function ( e ) {
			var link = e.target.closest ? e.target.closest( 'a.lu3g-gp__media' ) : null;
			if ( ! link || ! root.contains( link ) ) {
				return;
			}
			e.preventDefault();
			if ( self.swiped && Date.now() - self.swiped < 400 ) {
				return; // era uno swipe, non un clic
			}
			// Una voce per foto, nell'ordine del backend (le copie del ciclo di Swiper si saltano).
			var items = [];
			var seen = {};
			var links = root.querySelectorAll( 'a.lu3g-gp__media' );
			each( links, function ( a ) {
				var item = a.closest( '.lu3g-gp__item' );
				var idx = parseInt( item.getAttribute( 'data-gp-index' ), 10 );
				if ( seen[ idx ] ) {
					return;
				}
				seen[ idx ] = true;
				items[ idx ] = {
					src: a.getAttribute( 'data-gp-full' ) || a.href,
					srcset: a.getAttribute( 'data-gp-srcset' ) || '',
					w: parseInt( a.getAttribute( 'data-gp-w' ), 10 ) || 0,
					h: parseInt( a.getAttribute( 'data-gp-h' ), 10 ) || 0,
					caption: a.getAttribute( 'data-gp-caption' ) || '',
					alt: a.getAttribute( 'data-gp-alt' ) || '',
				};
			} );
			items = items.filter( Boolean );
			var start = parseInt( link.closest( '.lu3g-gp__item' ).getAttribute( 'data-gp-index' ), 10 ) || 0;
			window.LU3GGPLightbox.open( items, start, opts, link );
		} );
	};

	/* ================================================================ Avvio */

	function init( root ) {
		if ( ! root || root.lu3gGp ) {
			return root && root.lu3gGp;
		}
		root.lu3gGp = new Gallery( root );
		return root.lu3gGp;
	}

	function scan( context ) {
		each( ( context || document ).querySelectorAll( '.lu3g-gp[data-lu3g-gp]' ), init );
	}

	window.LU3GGallery = { init: init, scan: scan };

	function register() {
		var ef = window.elementorFrontend;
		if ( ! ef || ! ef.hooks ) {
			return;
		}
		var Base = window.elementorModules && window.elementorModules.frontend && window.elementorModules.frontend.handlers && window.elementorModules.frontend.handlers.Base;
		if ( Base && ef.elementsHandler && ef.elementsHandler.addHandler ) {
			var Handler = Base.extend( {
				onInit: function () {
					if ( Base.prototype.onInit ) {
						Base.prototype.onInit.apply( this, arguments );
					}
					var el = this.$element && this.$element[ 0 ];
					this.lu3gRoots = el ? Array.prototype.slice.call( el.querySelectorAll( '.lu3g-gp[data-lu3g-gp]' ) ) : [];
					this.lu3gRoots.forEach( init );
				},
				onElementChange: function () {
					( this.lu3gRoots || [] ).forEach( function ( r ) {
						if ( r.lu3gGp ) {
							r.lu3gGp.refresh();
						}
					} );
				},
				onDestroy: function () {
					( this.lu3gRoots || [] ).forEach( function ( r ) {
						if ( r.lu3gGp ) {
							r.lu3gGp.destroy();
						}
					} );
					if ( Base.prototype.onDestroy ) {
						Base.prototype.onDestroy.apply( this, arguments );
					}
				},
			} );
			ef.hooks.addAction( 'frontend/element_ready/lu3g-gallery-prodotti.default', function ( $element ) {
				ef.elementsHandler.addHandler( Handler, { $element: $element } );
			} );
		} else {
			ef.hooks.addAction( 'frontend/element_ready/lu3g-gallery-prodotti.default', function ( $element ) {
				scan( $element[ 0 ] );
			} );
		}
	}

	// L'evento di avvio di Elementor è un evento jQuery: addEventListener non lo riceve.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', register );
	}

	// Riserva: gallery non avviate da Elementor (per esempio HTML inserito da altri plugin).
	var late = function () {
		window.setTimeout( scan, 0 );
	};
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', late );
	} else {
		late();
	}
	if ( window.jQuery ) {
		window.jQuery( document ).on( 'jet-filter-content-rendered jet-engine/listing-grid/after-load-more jet-engine/listing-grid/after-lazy-load', late );
	}
} )();
