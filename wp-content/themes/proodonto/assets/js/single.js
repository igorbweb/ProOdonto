/* Página de artigo (template-parts/single). */
( function () {
	'use strict';

	var hasIO = !!window.IntersectionObserver;

	// 1. Progresso, medido sobre o texto.
	var main = document.querySelector( '.article__main' );
	var bar = document.querySelector( '[data-progress]' );
	if ( main && bar ) {
		var ticking = false;
		var update = function () {
			ticking = false;
			var box = main.getBoundingClientRect();
			var total = box.height - innerHeight;
			var done = total > 0 ? Math.min( 1, Math.max( 0, -box.top / total ) ) : 1;
			bar.style.transform = 'scaleX(' + done + ')';
		};
		addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				requestAnimationFrame( update );
			}
		}, { passive: true } );
		update();
	}

	// 2. Seção atual no sumário.
	var links = document.querySelectorAll( '[data-toc-link]' );
	if ( links.length && hasIO ) {
		var byId = {};
		links.forEach( function ( a ) {
			var id = decodeURIComponent( a.hash.slice( 1 ) );
			( byId[ id ] = byId[ id ] || [] ).push( a );
		} );
		var spy = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( ! entry.isIntersecting || ! byId[ entry.target.id ] ) {
					return;
				}
				links.forEach( function ( a ) {
					a.classList.remove( 'is-active' );
					a.removeAttribute( 'aria-current' );
				} );
				byId[ entry.target.id ].forEach( function ( a ) {
					a.classList.add( 'is-active' );
					a.setAttribute( 'aria-current', 'true' );
				} );
			} );
		}, { rootMargin: '-20% 0px -70% 0px' } );
		Object.keys( byId ).forEach( function ( id ) {
			var h = document.getElementById( id );
			if ( h ) {
				spy.observe( h );
			}
		} );
	}

	// 3. Barra fixa: depois da resposta rápida, até as unidades do fim.
	var sticky = document.querySelector( '[data-sticky-bar]' );
	var trigger = document.querySelector( '[data-sticky-trigger]' ) || document.querySelector( '.article__header' );
	var end = document.getElementById( 'unidades-final' );
	if ( sticky && trigger && hasIO ) {
		var past = false;
		var atEnd = false;
		var toggle = function () { sticky.hidden = ! past || atEnd; };
		new IntersectionObserver( function ( entries ) {
			past = ! entries[ 0 ].isIntersecting && entries[ 0 ].boundingClientRect.top < 0;
			toggle();
		} ).observe( trigger );
		if ( end ) {
			new IntersectionObserver( function ( entries ) {
				atEnd = entries[ 0 ].isIntersecting;
				toggle();
			} ).observe( end );
		}
	}

	// 4. Unidade escolhida troca o link e mantém os utm que o main.js pôs.
	document.querySelectorAll( '[data-unit-pick]' ).forEach( function ( box ) {
		var select = box.querySelector( 'select' );
		var button = box.querySelector( 'a[data-cta]' );
		if ( ! select || ! button ) {
			return;
		}
		select.addEventListener( 'change', function () {
			var next = new URL( select.value );
			new URL( button.href ).searchParams.forEach( function ( v, k ) {
				if ( ! next.searchParams.has( k ) ) {
					next.searchParams.set( k, v );
				}
			} );
			button.href = next.toString();
		} );
	} );
} )();
