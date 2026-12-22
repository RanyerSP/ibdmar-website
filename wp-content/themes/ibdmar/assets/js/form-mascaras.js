/*
 * Máscaras de CPF e telefone (2026-11-01, pedido do Ranyer).
 *
 * O problema: os dois campos eram <input type="text"/"tel"> sem nenhuma
 * restrição. Dava para enviar "156156asfsa561fgasgva" no CPF — o servidor
 * recusava (ibdmar_validar_cpf(), em inc/auth-security.php), mas só depois de
 * recarregar a página, e o telefone nem isso: no cadastro ele era gravado do
 * jeito que viesse. Agora o campo aceita só o que pode ser um CPF ou um
 * telefone, e mostra a pontuação sozinho enquanto a pessoa digita.
 *
 * Marcação: data-ibdmar-mascara="cpf" ou "telefone" no próprio <input>.
 *
 * Isto é conforto de digitação, não validação: quem desliga o JavaScript, cola
 * um valor por outro caminho ou manda o POST direto continua passando pelas
 * mesmas conferências no servidor, que são as que valem. Nada aqui bloqueia o
 * envio do formulário.
 *
 * Telefone: o IBDMAR tem associado de fora do Brasil (ver a pergunta de
 * nacionalidade em page-cadastro.php), então a máscara brasileira só vale para
 * número brasileiro. Começou com "+" → modo internacional: só dígitos depois
 * do "+", até 15 (máximo do E.164), sem máscara nenhuma. É a mesma regra que
 * ibdmar_telefone_valido() (inc/privacidade.php) aplica no servidor.
 *
 * O maxlength dos campos de telefone é 30 (o mesmo limite do servidor), não o
 * tamanho do número formatado: o navegador corta o texto colado ou
 * autopreenchido ANTES de a máscara rodar, e "+55 (31) 99999-9999" perdia os
 * últimos dígitos em silêncio com maxlength 16. Quem limita os dígitos é a
 * máscara (15 com "+", 11 sem).
 */
( function () {
	'use strict';

	/** Só os dígitos de um texto. */
	function digitos( valor ) {
		return String( valor ).replace( /\D/g, '' );
	}

	/** 00000000000 -> 000.000.000-00, formatando só o que já foi digitado. */
	function formatarCpf( valor ) {
		var d = digitos( valor ).slice( 0, 11 );
		if ( d.length <= 3 ) {
			return d;
		}
		if ( d.length <= 6 ) {
			return d.slice( 0, 3 ) + '.' + d.slice( 3 );
		}
		if ( d.length <= 9 ) {
			return d.slice( 0, 3 ) + '.' + d.slice( 3, 6 ) + '.' + d.slice( 6 );
		}
		return d.slice( 0, 3 ) + '.' + d.slice( 3, 6 ) + '.' + d.slice( 6, 9 ) + '-' + d.slice( 9 );
	}

	/**
	 * Telefone brasileiro: (00) 0000-0000 com 10 dígitos, (00) 00000-0000 com
	 * 11. Com "+" na frente, número de fora: fica só "+" e dígitos.
	 */
	function formatarTelefone( valor ) {
		var texto = String( valor );
		var internacional = texto.trim().charAt( 0 ) === '+';
		var d = digitos( texto );

		// 12 ou 13 dígitos começando com 55 só podem ser número brasileiro com
		// o código do país e sem o "+" (autopreenchimento e cópia de contato
		// costumam vir assim). Cortar em 11 trocaria o DDD pelo 55; tratar
		// como internacional mantém o número inteiro.
		if ( internacional || ( d.length >= 12 && d.slice( 0, 2 ) === '55' ) ) {
			return '+' + d.slice( 0, 15 );
		}

		d = d.slice( 0, 11 );
		if ( d.length <= 2 ) {
			return d;
		}
		// O 9 do celular entra na primeira metade só a partir do 11º dígito;
		// até lá o número é tratado como fixo (8 dígitos depois do DDD), senão
		// o corte "pularia" enquanto a pessoa ainda está digitando.
		var corte = d.length > 10 ? 7 : 6;
		if ( d.length <= corte ) {
			return '(' + d.slice( 0, 2 ) + ') ' + d.slice( 2 );
		}
		return '(' + d.slice( 0, 2 ) + ') ' + d.slice( 2, corte ) + '-' + d.slice( corte );
	}

	/**
	 * Aplica a máscara sem jogar o cursor para o fim quando a pessoa está
	 * editando o meio do número: conta quantos dígitos havia antes do cursor e
	 * recoloca o cursor depois do mesmo tanto de dígitos no texto novo.
	 */
	function aplicar( campo, formatar ) {
		var antes = campo.value;
		var inicio = campo.selectionStart;
		var noFim = inicio === null || inicio >= antes.length;
		var digitosAntes = noFim ? 0 : digitos( antes.slice( 0, inicio ) ).length;

		var depois = formatar( antes );
		if ( depois === antes ) {
			return;
		}
		campo.value = depois;

		if ( noFim || 'function' !== typeof campo.setSelectionRange ) {
			return;
		}
		var vistos = 0;
		var posicao = depois.length;
		for ( var i = 0; i < depois.length; i++ ) {
			if ( /\d/.test( depois.charAt( i ) ) ) {
				vistos++;
				if ( vistos === digitosAntes ) {
					posicao = i + 1;
					break;
				}
			}
		}
		if ( 0 === digitosAntes ) {
			posicao = 0;
		}
		try {
			campo.setSelectionRange( posicao, posicao );
		} catch ( e ) {
			// Campo que não aceita seleção (alguns navegadores com type="tel"):
			// a máscara já foi aplicada, só o cursor fica no fim.
		}
	}

	var formatadores = { cpf: formatarCpf, telefone: formatarTelefone };
	var campos = document.querySelectorAll( '[data-ibdmar-mascara]' );

	for ( var i = 0; i < campos.length; i++ ) {
		( function ( campo ) {
			var formatar = formatadores[ campo.getAttribute( 'data-ibdmar-mascara' ) ];
			if ( ! formatar ) {
				return;
			}
			// Valor que já veio do banco (Minha Área, formulário do painel)
			// também sai formatado, sem esperar a pessoa digitar.
			if ( campo.value ) {
				campo.value = formatar( campo.value );
			}
			campo.addEventListener( 'input', function () {
				aplicar( campo, formatar );
			} );
		} )( campos[ i ] );
	}
} )();
