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

		// 2026-09-29 (acessibilidade): devolve o foco ao botão hambúrguer ao
		// fechar pelo Esc. Sem isso o foco do teclado "cai no vazio" (volta
		// pro início do documento) e a pessoa precisa percorrer a página
		// inteira de novo com Tab pra chegar onde estava.
		// Nos outros casos (clicou num link, clicou fora) não devolve: ou a
		// página está trocando, ou o foco deve seguir para onde a pessoa
		// clicou.
		function closeMobileMenu( devolverFoco ) {
			var estavaAberto = nav.classList.contains( 'is-open' );

			nav.classList.remove( 'is-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
			document.documentElement.classList.remove( 'ibdmar-menu-open' );

			if ( estavaAberto && devolverFoco ) {
				toggle.focus();
			}
		}

		// Lista, na ordem do Tab, de tudo que dá pra focar com o painel
		// mobile aberto: o próprio botão hambúrguer (que fica logo acima do
		// painel) mais os links/botões visíveis dentro dele.
		// getClientRects().length filtra os subitens de acordeões fechados,
		// que estão em display:none (ver .ibdmar-nav__submenu em header.css)
		// — sem esse filtro o Tab pararia em links invisíveis.
		function focaveisDoMenu() {
			var lista = [ toggle ];

			nav.querySelectorAll( 'a[href], button:not([disabled])' ).forEach( function ( el ) {
				if ( el.getClientRects().length ) {
					lista.push( el );
				}
			} );

			return lista;
		}

		// O header é sticky: ao pular pra uma âncora (#historia-missao etc.) o
		// título da seção ficava escondido atrás dele. A altura real do header
		// (muda por breakpoint) vira uma variável que o CSS usa em
		// scroll-padding-top (ver header.css).
		var header = document.querySelector( '.ibdmar-header' );
		function updateHeaderHeight() {
			if ( header ) {
				document.documentElement.style.setProperty( '--ibdmar-header-h', header.offsetHeight + 'px' );
			}
		}
		updateHeaderHeight();

		// Link clicado dentro do menu mobile fecha o painel. Sem isso, um link
		// de âncora na mesma página (ex.: Instituto → História e Missão estando
		// já em /instituto/) não recarrega a página e o menu continuava aberto
		// por cima do conteúdo. Os links "pai" de submenu ficam de fora — no
		// mobile eles só abrem/fecham o acordeão.
		nav.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( 'a' );
			if ( link && ! link.matches( '.ibdmar-nav__item--has-children > .ibdmar-nav__link' ) ) {
				closeMobileMenu();
			}
		} );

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
				closeMobileMenu( true );
			}

			/*
			 * Prende o Tab dentro do painel mobile enquanto ele está aberto
			 * (2026-09-29).
			 *
			 * O painel é position:fixed e cobre a tela inteira, mas o resto
			 * da página continua ali por baixo, no HTML. Sem esta trava, quem
			 * navega por teclado apertava Tab e o foco saía do menu para
			 * links que ele nem consegue ver — invisíveis, atrás do painel.
			 * É o mesmo comportamento que se espera de qualquer caixa de
			 * diálogo: enquanto ela está aberta, o teclado circula só dentro
			 * dela, e o Esc fecha (tratado logo acima).
			 *
			 * A lógica é circular: Tab no último item volta pro primeiro,
			 * Shift+Tab no primeiro vai pro último. E se o foco estiver fora
			 * da lista (por exemplo o menu foi aberto com o foco em outro
			 * lugar da página), o primeiro Tab puxa ele pra dentro.
			 */
			if ( 'Tab' === event.key && nav.classList.contains( 'is-open' ) ) {
				var focaveis = focaveisDoMenu();
				var primeiro = focaveis[ 0 ];
				var ultimo   = focaveis[ focaveis.length - 1 ];

				if ( -1 === focaveis.indexOf( document.activeElement ) ) {
					event.preventDefault();
					primeiro.focus();
				} else if ( event.shiftKey && document.activeElement === primeiro ) {
					event.preventDefault();
					ultimo.focus();
				} else if ( ! event.shiftKey && document.activeElement === ultimo ) {
					event.preventDefault();
					primeiro.focus();
				}
			}
		} );

		var resizeTimer;
		window.addEventListener( 'resize', function () {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				updateHeaderHeight();
				if ( window.innerWidth >= 1280 ) {
					closeMobileMenu();
				} else if ( nav.classList.contains( 'is-open' ) ) {
					updateMenuTop();
				}
			}, 150 );
		} );
	} );
} )();
