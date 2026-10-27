/**
 * Proteção de trabalho não salvo nos formulários do Administrativo.
 *
 * Três caminhos faziam a pessoa perder o que digitou:
 *
 *   1. sair da tela sem salvar (o "← Voltar", qualquer item do menu, o botão
 *      voltar do navegador);
 *   2. erro de validação — o handler redirecionava de volta e o formulário
 *      recarregava do banco, sem nada do que tinha sido digitado;
 *   3. sessão/nonce expirado — uma página branca com "Sessão expirada, tente
 *      novamente", sendo que voltar traz o formulário velho.
 *
 * Os três são cobertos aqui, por rascunho local no próprio navegador
 * (localStorage): enquanto a pessoa digita, o conteúdo é guardado; se a tela
 * voltar a abrir com algo diferente do que está salvo no banco, aparece uma
 * faixa oferecendo restaurar.
 *
 * Por que no navegador e não no servidor: no caso 3 o que chegou não passou
 * pela verificação de nonce, então é conteúdo não confiável — guardá-lo no
 * servidor e devolvê-lo preenchido na próxima tela abriria caminho para
 * alguém plantar conteúdo no formulário de outra pessoa. No navegador, o
 * rascunho nunca sai da máquina de quem digitou.
 */
( function () {
	var t = window.ibdmarFormGuard || {};
	function txt( chave, padrao ) {
		return t[ chave ] || padrao;
	}

	var PREFIXO = 'ibdmar-rascunho:';
	var VALIDADE = 7 * 24 * 60 * 60 * 1000; // 7 dias
	var LIMITE = 400000; // ~400 KB por rascunho

	/* Sem localStorage (navegação privada, cookies bloqueados) o guarda de
	   saída continua funcionando; só o rascunho é que não. */
	function armazem() {
		try {
			var teste = '__ibdmar__';
			window.localStorage.setItem( teste, '1' );
			window.localStorage.removeItem( teste );
			return window.localStorage;
		} catch ( e ) {
			return null;
		}
	}

	var loja = armazem();

	/*
	 * (2026-10-21) Rascunho apagado depois de salvar. Antes ele nunca era
	 * apagado: ao abrir o formulário de um item novo (mesma chave, post_id 0)
	 * a faixa "Restaurar" voltava com o conteúdo do item já salvo.
	 *
	 * No envio guardamos a chave do rascunho em sessionStorage (só esta aba),
	 * com carimbo de hora. O rascunho só é apagado diante de um SINAL
	 * POSITIVO de sucesso: a tela de chegada traz ibdmar_status=salvo (ou
	 * ibdmar_doc_status/ibdmar_colab_status=salvo), que é o que os handlers
	 * mandam ao gravar. Ausência de erro não basta: sessão expirada que
	 * termina em wp_die, erro fatal do PHP, queda de rede ou "Sem
	 * permissão" nunca chegam a redirecionar, e o texto se perderia.
	 * Sem o sinal, a marca fica (até 1 hora) para um sucesso posterior.
	 *
	 * O sucesso costuma cair na listagem; por isso este script também é
	 * carregado lá, em modo 'somenteLimpar' (inc/enqueue.php).
	 */
	var MARCA_ENVIO = 'ibdmar-rascunho-enviado';
	var MARCA_VALIDADE = 60 * 60 * 1000; // 1 hora

	function sessao() {
		try {
			return window.sessionStorage;
		} catch ( e ) {
			return null;
		}
	}

	function marcarEnvio( chave ) {
		var s = sessao();
		if ( ! s ) {
			return;
		}
		try {
			s.setItem( MARCA_ENVIO, JSON.stringify( { chave: chave, em: Date.now() } ) );
		} catch ( e ) {}
	}

	function limparEnviado() {
		var s = sessao();
		if ( ! s ) {
			return;
		}
		try {
			var bruto = s.getItem( MARCA_ENVIO );
			if ( ! bruto ) {
				return;
			}
			var marca = null;
			try {
				marca = JSON.parse( bruto );
			} catch ( e ) {}
			if ( ! marca || ! marca.chave || Date.now() - marca.em > MARCA_VALIDADE ) {
				// Marca velha ou ilegível: sai, mas o rascunho fica.
				s.removeItem( MARCA_ENVIO );
				return;
			}
			if ( ! /[?&]ibdmar_([a-z]+_)?status=salvo(&|$)/.test( window.location.search ) ) {
				return;
			}
			s.removeItem( MARCA_ENVIO );
			if ( loja ) {
				loja.removeItem( marca.chave );
			}
		} catch ( e ) {}
	}

	limparEnviado();

	// Listagens: só a limpeza acima, sem vigiar formulário nem beforeunload.
	if ( t.somenteLimpar ) {
		return;
	}

	/**
	 * "há 7 minutos" em vez de "9/28/2026, 9:05:52 PM": o formato absoluto sai
	 * na convenção do navegador (mês/dia nos EUA) e obriga a pessoa a fazer a
	 * conta de quanto tempo faz.
	 */
	function quandoFoi( carimbo ) {
		var minutos = Math.round( ( Date.now() - carimbo ) / 60000 );
		if ( minutos < 1 ) {
			return txt( 'agora', 'agora há pouco' );
		}
		if ( minutos < 60 ) {
			return txt( 'minutos', 'há %s minutos' ).replace( '%s', minutos );
		}
		var horas = Math.round( minutos / 60 );
		if ( horas < 24 ) {
			return txt( 'horas', 'há %s horas' ).replace( '%s', horas );
		}
		return txt( 'dias', 'há %s dias' ).replace( '%s', Math.round( horas / 24 ) );
	}

	/**
	 * (2026-10-21) Forma comparável de um valor. Antes do TinyMCE carregar,
	 * o campo de texto rico só tem o HTML cru do textarea (sem <p>, com
	 * quebras de linha), enquanto o rascunho guardou o getContent() do
	 * editor (com <p>, entidades). Comparados como texto, nunca batiam, e a
	 * faixa "Restaurar" aparecia para um rascunho igual ao que já estava
	 * salvo. Aqui as tags viram espaço, as entidades são decodificadas e os
	 * espaços colapsados.
	 */
	var decodificador = document.createElement( 'textarea' );
	function normalizar( valor ) {
		var s = String( null == valor ? '' : valor );
		if ( /[<&]/.test( s ) ) {
			decodificador.innerHTML = s.replace( /<[^>]*>/g, ' ' );
			s = decodificador.value;
		}
		return s.replace( /[\s\u00a0]+/g, ' ' ).trim();
	}

	function editorDe( campo ) {
		if ( ! window.tinymce || ! campo.id ) {
			return null;
		}
		var ed = window.tinymce.get( campo.id );
		return ed && ! ed.isHidden() ? ed : null;
	}

	/**
	 * Apaga todos os rascunhos guardados de um formulário (qualquer post_id).
	 */
	function apagarRascunhosDe( acao ) {
		if ( ! loja ) {
			return;
		}
		try {
			var inicio = PREFIXO + acao + ':';
			for ( var i = loja.length - 1; i >= 0; i-- ) {
				var k = loja.key( i );
				if ( k && 0 === k.indexOf( inicio ) ) {
					loja.removeItem( k );
				}
			}
		} catch ( e ) {}
	}

	function iniciar( form, indice ) {
		var acao = form.querySelector( 'input[name="action"]' );
		var postId = form.querySelector( 'input[name="post_id"], input[name="evento_id"]' );
		// (2026-10-21) As telas Institucionais usam a mesma action para os 9
		// tipos: sem o tipo na chave, o rascunho de um "Novo Memorial"
		// aparecia no formulário de "Nova Portaria".
		var tipo = form.querySelector( 'input[name="ibdmar_tipo"]' );
		var chave = PREFIXO + ( acao ? acao.value : 'form' + indice ) + ':' + ( tipo && tipo.value ? tipo.value + ':' : '' ) + ( postId ? postId.value : '0' );

		/*
		 * data-ibdmar-sem-rascunho: formulário com dado pessoal (o de Associado
		 * tem CPF e telefone). O aviso antes de sair continua; só não se guarda
		 * cópia no navegador — o rascunho ficava lá até alguém reabrir aquele
		 * mesmo cadastro, num computador que pode ser de uso compartilhado. Ao
		 * abrir um desses formulários, apaga as cópias que ficaram de antes.
		 */
		var semRascunho = form.hasAttribute( 'data-ibdmar-sem-rascunho' );
		if ( semRascunho ) {
			apagarRascunhosDe( acao ? acao.value : 'form' + indice );
		}

		var sujo = false;
		var enviando = false;

		/**
		 * Campos que fazem sentido guardar: texto, seleção e marcação. Arquivo
		 * fica de fora (o navegador não deixa repor um arquivo por script) e
		 * nonce/action também (são do servidor, não do usuário).
		 */
		function campos() {
			return Array.prototype.filter.call( form.elements, function ( campo ) {
				if ( ! campo.name || 'file' === campo.type || 'submit' === campo.type || 'button' === campo.type ) {
					return false;
				}
				if ( 'action' === campo.name || 'post_id' === campo.name || 'evento_id' === campo.name || 'ibdmar_tipo' === campo.name ) {
					return false;
				}
				return ! /nonce|_wp_http_referer/.test( campo.name );
			} );
		}

		function ler() {
			var dados = {};
			campos().forEach( function ( campo ) {
				var ed = editorDe( campo );
				if ( ed ) {
					dados[ campo.name ] = ed.getContent();
					return;
				}
				if ( 'checkbox' === campo.type ) {
					dados[ campo.name ] = campo.checked ? campo.value : '';
					return;
				}
				if ( 'radio' === campo.type ) {
					if ( campo.checked ) {
						dados[ campo.name ] = campo.value;
					}
					return;
				}
				dados[ campo.name ] = campo.value;
			} );
			return dados;
		}

		function escrever( dados ) {
			campos().forEach( function ( campo ) {
				if ( ! ( campo.name in dados ) ) {
					return;
				}
				var valor = dados[ campo.name ];
				var ed = editorDe( campo );
				if ( ed ) {
					ed.setContent( valor );
					campo.value = valor;
					return;
				}
				if ( 'checkbox' === campo.type ) {
					campo.checked = valor === campo.value;
					return;
				}
				if ( 'radio' === campo.type ) {
					campo.checked = valor === campo.value;
					return;
				}
				campo.value = valor;
				// Avisa quem estiver ouvindo (a pré-visualização do card do
				// Catálogo, por exemplo) que o valor mudou.
				campo.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
		}

		function iguais( a, b ) {
			var chaves = Object.keys( a );
			if ( chaves.length !== Object.keys( b ).length ) {
				return false;
			}
			return chaves.every( function ( k ) {
				return normalizar( a[ k ] ) === normalizar( b[ k ] );
			} );
		}

		function guardar() {
			if ( ! loja || semRascunho ) {
				return;
			}
			try {
				var pacote = JSON.stringify( { em: Date.now(), dados: ler() } );
				if ( pacote.length > LIMITE ) {
					return;
				}
				loja.setItem( chave, pacote );
			} catch ( e ) {
				/* cota cheia: o guarda de saída ainda protege */
			}
		}

		function descartar() {
			if ( loja ) {
				try {
					loja.removeItem( chave );
				} catch ( e ) {}
			}
		}

		function faixaRestaurar( dados, quando ) {
			var faixa = document.createElement( 'div' );
			faixa.className = 'ibdmar-admin__notice ibdmar-admin__rascunho';
			faixa.setAttribute( 'role', 'status' );

			var texto = document.createElement( 'p' );
			texto.className = 'ibdmar-admin__notice-title';
			texto.textContent = txt( 'aviso', 'Você tem alterações nesta tela que não chegaram a ser salvas' ) +
				' (' + quando + ').';
			faixa.appendChild( texto );

			var acoes = document.createElement( 'div' );
			acoes.className = 'ibdmar-admin__rascunho-acoes';

			var restaurar = document.createElement( 'button' );
			restaurar.type = 'button';
			restaurar.className = 'ibdmar-admin__btn ibdmar-admin__btn--primary';
			restaurar.textContent = txt( 'restaurar', 'Restaurar o que eu havia digitado' );
			restaurar.addEventListener( 'click', function () {
				escrever( dados );
				sujo = true;
				faixa.remove();
			} );

			var ignorar = document.createElement( 'button' );
			ignorar.type = 'button';
			ignorar.className = 'ibdmar-admin__btn ibdmar-admin__btn--ghost';
			ignorar.textContent = txt( 'descartar', 'Descartar' );
			ignorar.addEventListener( 'click', function () {
				descartar();
				faixa.remove();
			} );

			acoes.appendChild( restaurar );
			acoes.appendChild( ignorar );
			faixa.appendChild( acoes );
			form.parentNode.insertBefore( faixa, form );
		}

		function oferecerRascunho() {
			if ( ! loja || semRascunho ) {
				return;
			}
			var bruto;
			try {
				bruto = loja.getItem( chave );
			} catch ( e ) {
				return;
			}
			if ( ! bruto ) {
				return;
			}

			var pacote;
			try {
				pacote = JSON.parse( bruto );
			} catch ( e ) {
				descartar();
				return;
			}

			if ( ! pacote || ! pacote.dados || Date.now() - pacote.em > VALIDADE ) {
				descartar();
				return;
			}

			// Se o que está na tela já é igual ao rascunho, o salvamento deu
			// certo em algum momento: o rascunho virou lixo.
			if ( iguais( ler(), pacote.dados ) ) {
				descartar();
				return;
			}

			faixaRestaurar( pacote.dados, quandoFoi( pacote.em ) );
		}

		var espera;
		function marcarSujo() {
			sujo = true;
			clearTimeout( espera );
			espera = setTimeout( guardar, 600 );
		}

		form.addEventListener( 'input', marcarSujo );
		form.addEventListener( 'change', marcarSujo );
		form.addEventListener( 'submit', function ( evento ) {
			// Outro script (ex.: o limite de tamanho do envio, em
			// admin-upload-preview.js) pode ter barrado o envio.
			if ( evento.defaultPrevented ) {
				return;
			}
			enviando = true;
			if ( ! semRascunho ) {
				marcarEnvio( chave );
			}
		} );

		/*
		 * O wp_editor roda dentro de um iframe: eventos de teclado lá dentro
		 * não sobem para o formulário. (2026-10-21) O tinymce é impresso no
		 * rodapé depois deste script, então quase nunca existia aqui e as
		 * edições no texto rico não marcavam a tela como alterada. Agora tenta
		 * de novo no 'load' e, se preciso, por alguns segundos.
		 */
		var tinymceLigado = false;
		function ouvirEditor( ed ) {
			if ( ! ed || ! ed.id || ! form.querySelector( '[id="' + ed.id + '"]' ) ) {
				return;
			}
			var ligar = function () {
				ed.on( 'change keyup', marcarSujo );
			};
			if ( ed.initialized ) {
				ligar();
			} else {
				ed.on( 'init', ligar );
			}
		}
		function ligarTinymce() {
			if ( tinymceLigado || ! window.tinymce ) {
				return tinymceLigado;
			}
			tinymceLigado = true;
			( window.tinymce.editors || [] ).forEach( ouvirEditor );
			window.tinymce.on( 'AddEditor', function ( e ) {
				ouvirEditor( e.editor );
			} );
			return true;
		}
		if ( form.querySelector( '.wp-editor-area' ) && ! ligarTinymce() ) {
			window.addEventListener( 'load', function () {
				var tentativas = 0;
				( function tentar() {
					if ( ! ligarTinymce() && ++tentativas < 30 ) {
						setTimeout( tentar, 100 );
					}
				} )();
			} );
		}

		window.addEventListener( 'beforeunload', function ( evento ) {
			if ( ! sujo || enviando ) {
				return;
			}
			guardar();
			// O texto é ignorado pelos navegadores modernos, que mostram a
			// própria mensagem; o que importa é preventDefault + returnValue.
			evento.preventDefault();
			evento.returnValue = '';
		} );

		oferecerRascunho();
	}

	Array.prototype.forEach.call( document.querySelectorAll( '.ibdmar-admin__form' ), iniciar );
} )();
