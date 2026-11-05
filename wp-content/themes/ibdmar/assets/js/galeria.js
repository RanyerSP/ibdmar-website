/*
 * Lupa da galeria do congresso (2026-11-05, pedido do Ranyer).
 *
 * Na página de um congresso as fotos ficam numa grade de ~1/5 da largura:
 * dá para ver o conjunto, não a foto. Cada uma é um link para o arquivo em
 * tamanho real (ver single-evento.php) e este script intercepta o clique
 * para abrir a imagem por cima da página, com setas para passar de uma para
 * a outra.
 *
 * Sem JavaScript nada aqui roda e o link continua valendo: o clique abre a
 * foto em tamanho real, na mesma aba. É o motivo de ser <a href> e não
 * <button>.
 *
 * Usa <dialog>: o navegador já cuida do Esc para fechar, de prender o Tab
 * dentro da caixa enquanto ela está aberta e de devolver o foco para o link
 * de origem ao fechar — três coisas que, escritas à mão, costumam sair pela
 * metade. Navegador sem <dialog> (Safari < 15.4) cai no comportamento de
 * sempre, o link normal.
 */
( function () {
	'use strict';

	var links = [].slice.call( document.querySelectorAll( '[data-ibdmar-galeria]' ) );
	if ( ! links.length || ! window.HTMLDialogElement ) {
		return;
	}

	var t = window.ibdmarGaleria || {};
	function txt( chave, reserva ) {
		return t[ chave ] || reserva;
	}

	var atual = 0;
	var caixa, imagem, legenda, contador, btnAnterior, btnProxima;

	function montar() {
		caixa = document.createElement( 'dialog' );
		caixa.className = 'ibdmar-lupa';
		caixa.setAttribute( 'aria-label', txt( 'galeria', 'Galeria de fotos' ) );

		caixa.innerHTML =
			'<div class="ibdmar-lupa__painel">' +
				'<figure class="ibdmar-lupa__figura">' +
					'<img class="ibdmar-lupa__img" alt="">' +
					'<figcaption class="ibdmar-lupa__legenda"></figcaption>' +
				'</figure>' +
				'<p class="ibdmar-lupa__contador" aria-live="polite"></p>' +
				'<button type="button" class="ibdmar-lupa__btn ibdmar-lupa__btn--fechar"></button>' +
				'<button type="button" class="ibdmar-lupa__btn ibdmar-lupa__btn--anterior"></button>' +
				'<button type="button" class="ibdmar-lupa__btn ibdmar-lupa__btn--proxima"></button>' +
			'</div>';

		imagem   = caixa.querySelector( '.ibdmar-lupa__img' );
		legenda  = caixa.querySelector( '.ibdmar-lupa__legenda' );
		contador = caixa.querySelector( '.ibdmar-lupa__contador' );

		var btnFechar = caixa.querySelector( '.ibdmar-lupa__btn--fechar' );
		btnAnterior   = caixa.querySelector( '.ibdmar-lupa__btn--anterior' );
		btnProxima    = caixa.querySelector( '.ibdmar-lupa__btn--proxima' );

		// O rótulo dos botões é texto de verdade, escondido por CSS, e não um
		// aria-label vazio com um desenho dentro: assim ele aparece quando o
		// CSS não carrega e é lido pelo leitor de tela do mesmo jeito.
		btnFechar.innerHTML   = '<span aria-hidden="true">×</span><span class="screen-reader-text">' + txt( 'fechar', 'Fechar' ) + '</span>';
		btnAnterior.innerHTML = '<span aria-hidden="true">‹</span><span class="screen-reader-text">' + txt( 'anterior', 'Foto anterior' ) + '</span>';
		btnProxima.innerHTML  = '<span aria-hidden="true">›</span><span class="screen-reader-text">' + txt( 'proxima', 'Próxima foto' ) + '</span>';

		btnFechar.addEventListener( 'click', function () { caixa.close(); } );
		btnAnterior.addEventListener( 'click', function () { ir( atual - 1 ); } );
		btnProxima.addEventListener( 'click', function () { ir( atual + 1 ); } );

		// Clicar fora do painel fecha. O <dialog> recebe o clique do fundo
		// (::backdrop não é um elemento), então basta conferir se o alvo é
		// ele mesmo e não algo dentro do painel.
		caixa.addEventListener( 'click', function ( e ) {
			if ( e.target === caixa ) {
				caixa.close();
			}
		} );

		caixa.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowLeft' === e.key ) {
				e.preventDefault();
				ir( atual - 1 );
			} else if ( 'ArrowRight' === e.key ) {
				e.preventDefault();
				ir( atual + 1 );
			}
		} );

		// Enquanto a lupa está aberta a página de trás não rola junto.
		caixa.addEventListener( 'close', function () {
			document.body.classList.remove( 'ibdmar-lupa-aberta' );
		} );

		document.body.appendChild( caixa );
	}

	/** Deixa a vizinha já baixada, para a seta não esperar o download. */
	function adiantar( i ) {
		if ( i < 0 || i >= links.length ) {
			return;
		}
		var p = new Image();
		p.src = links[ i ].href;
	}

	function ir( i ) {
		// Dá a volta: da última, a seta para frente leva à primeira.
		if ( i < 0 ) {
			i = links.length - 1;
		} else if ( i >= links.length ) {
			i = 0;
		}
		atual = i;

		var link = links[ i ];
		var leg  = link.getAttribute( 'data-legenda' ) || '';

		imagem.src = link.href;
		// O alt vem do atributo que o template preparou (o alt do anexo, ou a
		// legenda). Não é recortado do aria-label do link: aquele começa com
		// "Ampliar a foto", que não descreve nada depois de já ampliada, e o
		// recorte dependeria de o prefixo traduzido bater letra por letra.
		// Foto sem descrição fica com alt vazio — o contador e a legenda já
		// dizem onde ela está, e um alt inventado seria pior que nenhum.
		imagem.alt = link.getAttribute( 'data-nome' ) || '';

		legenda.textContent = leg;
		legenda.hidden = '' === leg;

		contador.textContent = ( i + 1 ) + ' / ' + links.length;

		// Com uma foto só, as setas não têm para onde ir.
		var sozinha = links.length < 2;
		btnAnterior.hidden = sozinha;
		btnProxima.hidden  = sozinha;

		adiantar( i + 1 );
		adiantar( i - 1 );
	}

	function abrir( i ) {
		if ( ! caixa ) {
			montar();
		}
		ir( i );
		document.body.classList.add( 'ibdmar-lupa-aberta' );
		caixa.showModal();
	}

	links.forEach( function ( link, i ) {
		link.addEventListener( 'click', function ( e ) {
			// Ctrl/Cmd/meio: a pessoa quer a foto em outra aba, não a lupa.
			if ( e.metaKey || e.ctrlKey || e.shiftKey || 1 === e.button ) {
				return;
			}
			e.preventDefault();
			abrir( i );
		} );
	} );
} )();
