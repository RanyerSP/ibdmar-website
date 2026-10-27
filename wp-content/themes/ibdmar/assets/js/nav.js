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

				// No desktop o submenu também abre pelo foco de teclado
				// (.is-foco, ver header.css, 2026-10-21) — o link pai continua
				// focado depois do Enter, então fechar só tirando o .is-open
				// não bastaria. Com o mouse quem segura aberto é o :hover,
				// como sempre foi.
				item.classList.toggle( 'is-fechado', ! willOpen && window.innerWidth >= 1280 && focoDeTeclado( link ) );
			} );

			/*
			 * Desktop, teclado (2026-10-21): o submenu passou a abrir também
			 * quando o foco de teclado entra no item (.is-foco em header.css), pra
			 * quem navega com Tab conseguir chegar nos sublinks — antes eles
			 * ficavam em visibility:hidden e o Tab simplesmente pulava.
			 * O Enter no link pai continua levando à página dele.
			 * Aqui só se mantém o aria-expanded em dia com o que está na tela
			 * e se limpa o .is-fechado (Esc, ver keydown abaixo):
			 *  - foco entrou num sublink: o submenu volta a abrir;
			 *  - foco saiu do item inteiro: zera o estado pra próxima vez.
			 * Abaixo de 1280px nada disso roda — o acordeão do mobile segue
			 * só pelo clique.
			 */
			item.addEventListener( 'focusin', function ( event ) {
				if ( window.innerWidth < 1280 || ! focoDeTeclado( event.target ) ) {
					return;
				}
				item.classList.add( 'is-foco' );
				if ( event.target !== link ) {
					item.classList.remove( 'is-fechado' );
				}

				// Shift+Tab (2026-10-21): o foco chegou no link pai vindo de
				// algo DEPOIS do item (o próximo item do menu, o botão
				// seguinte). Na ordem do documento, quem vem antes daquele
				// elemento é o último sublink — mas ele estava escondido e o
				// navegador pulou direto pro pai. Abre e leva o foco até ele;
				// o próximo Shift+Tab sobe pelos sublinks até o pai.
				var veio = event.relatedTarget;
				if (
					event.target === link && veio && ! item.contains( veio ) &&
					( item.compareDocumentPosition( veio ) & Node.DOCUMENT_POSITION_FOLLOWING ) &&
					! item.classList.contains( 'is-fechado' )
				) {
					var sublinks = item.querySelectorAll( '.ibdmar-nav__submenu a[href]' );
					if ( sublinks.length ) {
						sublinks[ sublinks.length - 1 ].focus();
						return;
					}
				}
				if ( ! item.classList.contains( 'is-fechado' ) ) {
					link.setAttribute( 'aria-expanded', 'true' );
				}
			} );

			item.addEventListener( 'focusout', function ( event ) {
				if ( window.innerWidth < 1280 || item.contains( event.relatedTarget ) ) {
					return;
				}
				item.classList.remove( 'is-fechado', 'is-foco' );
				if ( ! item.classList.contains( 'is-open' ) ) {
					link.setAttribute( 'aria-expanded', 'false' );
				}
			} );

			item.addEventListener( 'mouseleave', function () {
				if ( ! item.classList.contains( 'is-foco' ) ) {
					item.classList.remove( 'is-fechado' );
				}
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

		/*
		 * O foco veio do teclado? (2026-10-21) Só esse abre o submenu no
		 * desktop: o foco que o clique de mouse deixa no link não pode
		 * segurá-lo aberto depois que o mouse sai. Navegador sem
		 * :focus-visible conta tudo como teclado (o submenu abre, como antes
		 * abria só no hover, e não some para quem usa Tab).
		 */
		function focoDeTeclado( el ) {
			try {
				return el.matches( ':focus-visible' );
			} catch ( e ) {
				return true;
			}
		}

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				var desktop = window.innerWidth >= 1280;

				parents.forEach( function ( item ) {
					item.classList.remove( 'is-open' );
					var link = item.querySelector( ':scope > .ibdmar-nav__link' );
					if ( link ) {
						link.setAttribute( 'aria-expanded', 'false' );
					}

					// Desktop (2026-10-21): o submenu aberto por :hover ou
					// .is-foco não fecha só tirando o .is-open — o
					// .is-fechado força o fechamento (header.css) até o foco
					// ou o mouse saírem do item. Se o foco estava num
					// sublink, volta pro link pai, pra não ficar preso num
					// link que acabou de sumir.
					if ( desktop && ( item.matches( ':hover' ) || item.contains( document.activeElement ) ) ) {
						item.classList.add( 'is-fechado' );
						if ( link && item.contains( document.activeElement ) && document.activeElement !== link ) {
							link.focus();
						}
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
