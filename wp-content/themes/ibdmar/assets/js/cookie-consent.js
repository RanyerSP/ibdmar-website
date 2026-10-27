/**
 * Banner de cookies (LGPD) — Figma node 45:2. Mostra o banner na primeira
 * visita (sem cookie de decisão salvo), esconde depois que o visitante
 * decide e lembra a escolha por 1 ano. "Aceitar" grava consentimento
 * completo; "Preferências" grava só o essencial (sem trackers/analytics
 * não-essenciais) — o Figma não desenhou um modal de preferências
 * detalhado, então essa é a interpretação funcional mais simples e honesta
 * dos 2 botões do design. O link "Preferências de cookies" no rodapé
 * reabre o banner a qualquer momento pra trocar a escolha.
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
	 * ("Aceitar"), nunca com "Preferências" (só o essencial) nem antes da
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

		function showBanner() {
			banner.hidden = false;
		}

		function hideBanner( choice ) {
			setCookie( COOKIE_NAME, choice, COOKIE_DAYS );
			banner.hidden = true;
		}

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
