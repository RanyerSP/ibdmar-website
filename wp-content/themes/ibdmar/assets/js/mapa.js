/**
 * Mapa do rodapé (Google Maps) respeitando o banner de cookies (LGPD).
 *
 * O Google Maps grava cookies próprios, então o <iframe> só é criado:
 *  - automaticamente, se o visitante já aceitou os cookies
 *    (ibdmar_cookie_consent=accepted, ver cookie-consent.js) — e mesmo assim
 *    só quando o rodapé chega perto da tela, para não pesar o carregamento;
 *  - ou quando o visitante clica em "Ver mapa" (consentimento pela ação).
 * Até lá nenhuma requisição vai para o Google.
 */
( function () {
	'use strict';

	function aceitou() {
		return /(?:^|; )ibdmar_cookie_consent=accepted(?:;|$)/.test( document.cookie );
	}

	function carregar( caixa ) {
		if ( caixa.querySelector( 'iframe' ) ) {
			return;
		}
		var iframe = document.createElement( 'iframe' );
		iframe.src = caixa.getAttribute( 'data-src' );
		iframe.title = caixa.getAttribute( 'data-title' ) || '';
		iframe.loading = 'lazy';
		iframe.referrerPolicy = 'no-referrer-when-downgrade';
		iframe.setAttribute( 'allowfullscreen', '' );
		caixa.appendChild( iframe );

		// 2026-10-21 (acessibilidade): o .is-carregado esconde o botão
		// "Ver mapa" (display:none, base.css). Se o foco estava nele — quem
		// clicou ou apertou Enter/Espaço —, ele "caía no vazio" e voltava
		// pro início da página. Passa pro mapa recém-criado. No carregamento
		// automático (cookies já aceitos) o foco está em outro lugar e não
		// é mexido.
		var botao = caixa.querySelector( 'button' );
		var focoNoBotao = botao && document.activeElement === botao;

		caixa.classList.add( 'is-carregado' );

		if ( focoNoBotao ) {
			iframe.focus();
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var caixas = document.querySelectorAll( '[data-ibdmar-mapa]' );
		if ( ! caixas.length ) {
			return;
		}

		Array.prototype.forEach.call( caixas, function ( caixa ) {
			var botao = caixa.querySelector( 'button' );
			if ( botao ) {
				botao.addEventListener( 'click', function () {
					carregar( caixa );
				} );
			}
		} );

		function carregarQuandoVisivel() {
			if ( ! aceitou() ) {
				return;
			}
			if ( ! ( 'IntersectionObserver' in window ) ) {
				Array.prototype.forEach.call( caixas, carregar );
				return;
			}
			var obs = new IntersectionObserver( function ( entradas ) {
				entradas.forEach( function ( e ) {
					if ( e.isIntersecting ) {
						carregar( e.target );
						obs.unobserve( e.target );
					}
				} );
			}, { rootMargin: '300px' } );
			Array.prototype.forEach.call( caixas, function ( c ) {
				obs.observe( c );
			} );
		}

		carregarQuandoVisivel();

		// Aceitou agora, no banner: passa a valer sem recarregar a página.
		var aceitar = document.getElementById( 'ibdmar-cookie-accept' );
		if ( aceitar ) {
			aceitar.addEventListener( 'click', function () {
				window.setTimeout( carregarQuandoVisivel, 0 );
			} );
		}
	} );
} )();
