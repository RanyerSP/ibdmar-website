( function () {
	'use strict';

	// (2026-10-21) O link de confirmação do e-mail (double opt-in) volta para
	// a Home com ?ibdmar_newsletter=confirmada|invalida|expirada, e o aviso
	// sai do PHP (front-page.php). Aqui só tira o parâmetro da barra de
	// endereço: sem isso o aviso voltava a cada recarregar, e ia junto se a
	// pessoa copiasse o endereço para compartilhar. Navegador sem URL/
	// history.replaceState fica com o parâmetro, como antes.
	function limparParametroConfirmacao() {
		if ( ! window.history || ! window.history.replaceState || typeof window.URL !== 'function' ) {
			return;
		}
		try {
			var url = new URL( window.location.href );
			if ( ! url.searchParams || ! url.searchParams.has( 'ibdmar_newsletter' ) ) {
				return;
			}
			url.searchParams.delete( 'ibdmar_newsletter' );
			window.history.replaceState( window.history.state, '', url.pathname + url.search + url.hash );
		} catch ( e ) {
			// Sem suporte: o parâmetro só continua na barra de endereço.
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		limparParametroConfirmacao();

		var form = document.getElementById( 'ibdmar-newsletter-form' );
		if ( ! form || typeof ibdmarNewsletter === 'undefined' ) {
			return;
		}

		var nomeInput  = form.querySelector( 'input[name="nome"]' );
		var emailInput = form.querySelector( 'input[type="email"]' );
		var button     = form.querySelector( 'button[type="submit"]' );
		var message    = form.querySelector( '.ibdmar-footer__form-message' );

		function showMessage( text, isError ) {
			if ( ! message ) {
				return;
			}
			message.textContent = text;
			message.classList.toggle( 'is-error', isError );
			message.classList.toggle( 'is-success', ! isError );
		}

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();

			if ( ! form.checkValidity() ) {
				form.reportValidity();
				return;
			}

			button.disabled  = true;
			var originalText = button.textContent;
			button.textContent = ibdmarNewsletter.sending;
			showMessage( '', false );

			// 2026-10-21: sem limite de tempo, uma conexão travada deixava o
			// botão desabilitado em "Enviando…" pra sempre, sem aviso nenhum.
			// Depois de 15s a requisição é abortada, cai no .catch() abaixo
			// (mensagem de erro de sempre) e o botão volta ao normal.
			// AbortController não existe em navegadores bem antigos — aí
			// segue sem limite, como antes.
			var controle = 'AbortController' in window ? new AbortController() : null;
			var limite   = controle ? window.setTimeout( function () {
				controle.abort();
			}, 15000 ) : null;

			fetch( ibdmarNewsletter.endpoint, {
				method: 'POST',
				signal: controle ? controle.signal : undefined,
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( {
					// O nome é pedido no formulário; até 2026-09-29 não era enviado.
					nome: nomeInput ? nomeInput.value : '',
					email: emailInput.value,
					lang: ibdmarNewsletter.lang,
				} ),
			} )
				.then( function ( response ) {
					return response.json().then( function ( data ) {
						return { ok: response.ok, data: data };
					} );
				} )
				.then( function ( result ) {
					// E-mail já inscrito também volta como sucesso: o endpoint não
					// diz mais se um endereço assina ou não a newsletter.
					// (2026-10-21) Sucesso agora quer dizer "inscrição pendente,
					// e-mail de confirmação enviado" — o texto (inc/enqueue.php)
					// pede para abrir o e-mail. A mensagem do servidor
					// (data.message, quando vier) não é usada: a daqui vem do
					// .po do tema e segue o idioma da página.
					if ( result.ok ) {
						showMessage( ibdmarNewsletter.success, false );
						form.reset();
					} else {
						showMessage( ibdmarNewsletter.error, true );
					}
				} )
				.catch( function () {
					showMessage( ibdmarNewsletter.error, true );
				} )
				.then( function () {
					window.clearTimeout( limite );
					button.disabled = false;
					button.textContent = originalText;
				} );
		} );
	} );
} )();
