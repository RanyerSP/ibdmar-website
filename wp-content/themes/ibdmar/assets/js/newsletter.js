( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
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

			fetch( ibdmarNewsletter.endpoint, {
				method: 'POST',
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
					button.disabled = false;
					button.textContent = originalText;
				} );
		} );
	} );
} )();
