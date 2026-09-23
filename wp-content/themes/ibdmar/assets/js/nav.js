( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var nav = document.querySelector( '.ibdmar-nav' );
		var toggle = document.querySelector( '.ibdmar-header__toggle' );

		if ( ! nav || ! toggle ) {
			return;
		}

		var logoBand = document.querySelector( '.ibdmar-header__logo-band' );

		// O painel mobile aberto é position:fixed (ver header.css) e começa
		// exatamente onde termina a faixa da logo — como essa altura muda por
		// breakpoint, é medida aqui e passada pro CSS numa variável.
		function updateMenuTop() {
			if ( logoBand ) {
				nav.style.setProperty( '--ibdmar-nav-top', logoBand.getBoundingClientRect().bottom + 'px' );
			}
		}

		function closeMobileMenu() {
			nav.classList.remove( 'is-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
			document.documentElement.classList.remove( 'ibdmar-menu-open' );
		}

		toggle.addEventListener( 'click', function () {
			updateMenuTop();
			var isOpen = nav.classList.toggle( 'is-open' );
			toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
			// Trava a rolagem da página por trás do menu enquanto ele está aberto.
			document.documentElement.classList.toggle( 'ibdmar-menu-open', isOpen );
		} );

		var parents = nav.querySelectorAll( '.ibdmar-nav__item--has-children' );

		parents.forEach( function ( item ) {
			var link = item.querySelector( ':scope > .ibdmar-nav__link' );
			if ( ! link ) {
				return;
			}

			link.addEventListener( 'click', function ( event ) {
				// Abaixo do desktop não há :hover — o clique é a única forma de abrir/fechar.
				if ( window.innerWidth < 1280 || item.classList.contains( 'is-open' ) ) {
					event.preventDefault();
				}

				var willOpen = ! item.classList.contains( 'is-open' );

				parents.forEach( function ( other ) {
					if ( other !== item ) {
						other.classList.remove( 'is-open' );
						var otherLink = other.querySelector( ':scope > .ibdmar-nav__link' );
						if ( otherLink ) {
							otherLink.setAttribute( 'aria-expanded', 'false' );
						}
					}
				} );

				item.classList.toggle( 'is-open', willOpen );
				link.setAttribute( 'aria-expanded', willOpen ? 'true' : 'false' );
			} );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! nav.contains( event.target ) ) {
				parents.forEach( function ( item ) {
					item.classList.remove( 'is-open' );
					var link = item.querySelector( ':scope > .ibdmar-nav__link' );
					if ( link ) {
						link.setAttribute( 'aria-expanded', 'false' );
					}
				} );
			}

			if ( ! nav.contains( event.target ) && event.target !== toggle && ! toggle.contains( event.target ) ) {
				closeMobileMenu();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				parents.forEach( function ( item ) {
					item.classList.remove( 'is-open' );
					var link = item.querySelector( ':scope > .ibdmar-nav__link' );
					if ( link ) {
						link.setAttribute( 'aria-expanded', 'false' );
					}
				} );
				closeMobileMenu();
			}
		} );

		var resizeTimer;
		window.addEventListener( 'resize', function () {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				if ( window.innerWidth >= 1280 ) {
					closeMobileMenu();
				} else if ( nav.classList.contains( 'is-open' ) ) {
					updateMenuTop();
				}
			}, 150 );
		} );
	} );
} )();
