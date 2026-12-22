/**
 * Banner de cookies (LGPD) — Figma node 45:2. Mostra o banner na primeira
 * visita (sem cookie de decisão salvo), esconde depois que o visitante
 * decide e lembra a escolha por 1 ano. "Aceitar" grava consentimento
 * completo; "Somente essenciais" (id ibdmar-cookie-preferences, que se
 * chamava "Preferências" até 2026-12-22 sem abrir preferência nenhuma) grava
 * só o essencial (sem trackers/analytics não-essenciais) — o Figma não
 * desenhou um modal de preferências detalhado. O link "Preferências de
 * cookies" no rodapé reabre o banner a qualquer momento pra trocar a escolha.
 *
 * Enquanto o banner está na tela, o fim da página ganha um respiro com a
 * altura dele (padding-bottom no <body> e scroll-padding-bottom no <html>):
 * sem isso, o banner fixo cobria os últimos links do rodapé, e quem navega
 * pelo teclado não via onde estava o foco (WCAG 2.4.11).
 */
( function () {
	'use strict';

	var COOKIE_NAME = 'ibdmar_cookie_consent';
	var COOKIE_DAYS = 365;

	function getCookie( name ) {
		var match = document.cookie.match( '(?:^|; )' + name + '=([^;]*)' );
		return match ? decodeURIComponent( match[ 1 ] ) : null;
	}

	function setCookie( name, value, days ) {
		var expires = new Date();
		expires.setTime( expires.getTime() + days * 24 * 60 * 60 * 1000 );
		document.cookie = name + '=' + encodeURIComponent( value ) + '; expires=' + expires.toUTCString() + '; path=/; SameSite=Lax';
	}

	/*
	 * 2026-10-27: scripts de terceiros que só carregam com o aceite completo
	 * ("Aceitar"), nunca com "Somente essenciais" nem antes da
	 * escolha — hoje, o embed do Hostinger Reach. O PHP tira a tag da página
	 * e deixa aqui a lista (window.ibdmarScriptsAposAceite, ver
	 * ibdmar_reach_so_com_aceite() em inc/enqueue.php); decidir no servidor
	 * não funcionaria com o cache de página. Cada script entra uma vez só.
	 */
	function carregarScriptsAposAceite() {
		var lista = window.ibdmarScriptsAposAceite || [];
		for ( var i = 0; i < lista.length; i++ ) {
			var item = lista[ i ];
			if ( ! item || ! item.src || ( item.id && document.getElementById( item.id ) ) ) {
				continue;
			}
			var script = document.createElement( 'script' );
			script.src = item.src;
			script.async = true;
			if ( item.id ) {
				script.id = item.id;
			}
			document.body.appendChild( script );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		if ( 'accepted' === getCookie( COOKIE_NAME ) ) {
			carregarScriptsAposAceite();
		}

		var banner = document.getElementById( 'ibdmar-cookie-banner' );
		if ( ! banner ) {
			return;
		}

		var acceptBtn      = document.getElementById( 'ibdmar-cookie-accept' );
		var preferencesBtn = document.getElementById( 'ibdmar-cookie-preferences' );
		var reopenLink      = document.getElementById( 'ibdmar-cookie-preferences-link' );

		var raiz = document.documentElement;

		function reservarEspaco() {
			var altura = banner.hidden ? 0 : Math.ceil( banner.getBoundingClientRect().height );
			raiz.style.setProperty( '--ibdmar-cookie-banner-altura', altura + 'px' );
			raiz.classList.toggle( 'ibdmar-cookie-banner-visivel', altura > 0 );
		}

		function showBanner() {
			banner.hidden = false;
			reservarEspaco();
		}

		function hideBanner( choice ) {
			setCookie( COOKIE_NAME, choice, COOKIE_DAYS );
			banner.hidden = true;
			reservarEspaco();
		}

		// A altura muda com a largura da tela (o texto quebra em mais linhas).
		window.addEventListener( 'resize', function () {
			if ( ! banner.hidden ) {
				reservarEspaco();
			}
		} );

		if ( ! getCookie( COOKIE_NAME ) ) {
			showBanner();
		}

		if ( acceptBtn ) {
			acceptBtn.addEventListener( 'click', function () {
				hideBanner( 'accepted' );
				// Aceitou agora: passa a valer sem recarregar a página.
				carregarScriptsAposAceite();
			} );
		}

		if ( preferencesBtn ) {
			preferencesBtn.addEventListener( 'click', function () {
				hideBanner( 'essential-only' );
			} );
		}

		if ( reopenLink ) {
			reopenLink.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				showBanner();
				// 2026-09-29: respeita "reduzir movimento" do sistema. O CSS
				// já cobre as animações do tema (ver base.css), mas rolagem
				// disparada por JS não passa por lá — precisa ser consultada
				// aqui. Para quem tem sensibilidade a movimento, a rolagem
				// suave é justamente o que provoca sintoma; o salto direto
				// leva ao mesmo lugar sem isso.
				var semMovimento = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
				banner.scrollIntoView( { behavior: semMovimento ? 'auto' : 'smooth', block: 'end' } );
			} );
		}
	} );
} )();
