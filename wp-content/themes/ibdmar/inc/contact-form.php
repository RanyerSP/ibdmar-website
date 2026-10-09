<?php
/**
 * Handler real do formulário "Fale Conosco" (page-instituto.php) — grava um
 * post 'mensagem_contato' e redireciona de volta com uma mensagem de status.
 * Alimenta o alerta "N mensagens sem resposta" do painel Administrativo.
 *
 * Contra spam (2026-09-29): campo-armadilha e limite de mensagens por IP
 * (ver seção 3 de inc/auth-security.php). Antes não havia nada, e um robô
 * podia encher a caixa de mensagens do painel.
 *
 * Aviso por e-mail (2026-10-03): cada mensagem gravada manda um e-mail para
 * IBDMAR_EMAIL_CONTATO (definida no mu-plugin), como o site em Drupal fazia.
 * Antes a mensagem só ficava no painel e ninguém sabia que tinha chegado.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Mensagens aceitas por IP dentro de uma hora. */
const IBDMAR_CONTATO_MAX_POR_HORA = 5;

/**
 * E-mail do Instituto mostrado no site (rodapé e card de contato da página
 * Instituto): a mesma IBDMAR_EMAIL_CONTATO que recebe os avisos do Fale
 * Conosco, definida no mu-plugin. A reserva cobre o tema rodando sem o
 * mu-plugin. Até 2026-10-03 os dois lugares tinham contato@ibdmar.org.br
 * escrito à mão, um domínio que não existe.
 *
 * @return string
 */
function ibdmar_email_instituto() {
	if ( defined( 'IBDMAR_EMAIL_CONTATO' ) && is_email( IBDMAR_EMAIL_CONTATO ) ) {
		return IBDMAR_EMAIL_CONTATO;
	}

	return 'contato@ibdmar.org';
}

function ibdmar_handle_contato_submit() {
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );

	if (
		empty( $_POST['ibdmar_contato_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_contato_nonce'] ) ), 'ibdmar_contato' )
	) {
		wp_safe_redirect( add_query_arg( 'contato', 'erro', $redirect ) );
		exit;
	}

	// Robô que preencheu o campo-armadilha: responde como se tivesse dado
	// certo (para ele não insistir de outro jeito) e não grava nada.
	if ( ibdmar_armadilha_acionada() ) {
		wp_safe_redirect( add_query_arg( 'contato', 'sucesso', $redirect ) . '#fale-conosco' );
		exit;
	}

	if ( ibdmar_limite_atingido( 'contato', IBDMAR_CONTATO_MAX_POR_HORA ) ) {
		wp_safe_redirect( add_query_arg( 'contato', 'erro', $redirect ) );
		exit;
	}

	$nome     = isset( $_POST['nome'] ) ? sanitize_text_field( wp_unslash( $_POST['nome'] ) ) : '';
	// strtolower: e-mail não diferencia maiúsculas na prática, e a newsletter
	// já gravava em minúsculas. Guardar os dois do mesmo jeito é o que permite
	// achar TODOS os registros de uma pessoa num pedido de exclusão da LGPD —
	// ver inc/privacidade.php. Até 2026-10-02 era gravado como digitado, e uma
	// mensagem de "Joao@Exemplo.com" não era encontrada ao buscar
	// "joao@exemplo.com".
	$email    = isset( $_POST['email'] ) ? strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : '';
	$assunto  = isset( $_POST['assunto'] ) ? sanitize_text_field( wp_unslash( $_POST['assunto'] ) ) : '';
	$mensagem = isset( $_POST['mensagem'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mensagem'] ) ) : '';

	if ( ! $nome || ! is_email( $email ) || ! $assunto || ! $mensagem ) {
		wp_safe_redirect( add_query_arg( 'contato', 'erro', $redirect ) );
		exit;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'mensagem_contato',
			'post_status' => 'publish',
			'post_title'  => $assunto . ' — ' . $nome,
		)
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		wp_safe_redirect( add_query_arg( 'contato', 'erro', $redirect ) );
		exit;
	}

	ibdmar_limite_registrar( 'contato', HOUR_IN_SECONDS );

	if ( function_exists( 'update_field' ) ) {
		update_field( 'nome', $nome, $post_id );
		update_field( 'email', $email, $post_id );
		update_field( 'assunto', $assunto, $post_id );
		update_field( 'mensagem', $mensagem, $post_id );
		update_field( 'respondida', 0, $post_id );
	}

	// Só chega aqui mensagem que passou pela armadilha e pelo limite por IP
	// e foi gravada, então robô barrado não gera e-mail.
	ibdmar_avisar_mensagem_contato( $post_id, $nome, $email, $assunto, $mensagem );

	wp_safe_redirect( add_query_arg( 'contato', 'sucesso', $redirect ) . '#fale-conosco' );
	exit;
}
add_action( 'admin_post_ibdmar_contato', 'ibdmar_handle_contato_submit' );
add_action( 'admin_post_nopriv_ibdmar_contato', 'ibdmar_handle_contato_submit' );

/**
 * Manda para IBDMAR_EMAIL_CONTATO o aviso de uma mensagem nova, com o texto
 * inteiro e o link para ela no painel. Responder o e-mail responde direto a
 * quem escreveu (Reply-To). O remetente não é definido aqui: com o envio
 * autenticado ligado (mu-plugin, seção "E-MAIL — envio autenticado"), é a
 * caixa do Instituto; sem ele, o padrão do WordPress. Usar o e-mail do
 * visitante no From faria o aviso cair no spam ou ser recusado.
 *
 * Os dados já chegam limpos do handler acima (sanitize_*, is_email). Mesmo
 * assim, o que vai para cabeçalho (assunto e Reply-To) perde quebras de
 * linha aqui, para ninguém conseguir enfiar um cabeçalho a mais.
 *
 * Se o envio falhar, a mensagem continua gravada e o visitante vê "enviada"
 * normalmente; o erro só vai para o error_log.
 */
function ibdmar_avisar_mensagem_contato( $post_id, $nome, $email, $assunto, $mensagem ) {
	$para = defined( 'IBDMAR_EMAIL_CONTATO' ) ? IBDMAR_EMAIL_CONTATO : '';
	if ( ! is_email( $para ) ) {
		error_log( 'IBDMar: aviso do Fale Conosco não enviado — IBDMAR_EMAIL_CONTATO ausente ou inválida.' );
		return;
	}

	// sanitize_text_field troca um "<" solto por "&lt;"; num e-mail em texto
	// puro isso apareceria literal.
	$texto = static function ( $valor ) {
		return wp_specialchars_decode( (string) $valor, ENT_QUOTES );
	};
	$linha = static function ( $valor ) use ( $texto ) {
		return trim( preg_replace( '/[\r\n\t]+/', ' ', $texto( $valor ) ) );
	};

	$assunto_curto = $linha( $assunto );
	if ( mb_strlen( $assunto_curto ) > 120 ) {
		$assunto_curto = mb_substr( $assunto_curto, 0, 119 ) . '…';
	}
	$assunto_email = 'Nova mensagem pelo site — ' . $assunto_curto;

	$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
	$reply_to = sanitize_email( $linha( $email ) );
	if ( $reply_to && is_email( $reply_to ) ) {
		// Vírgula separa endereços para o wp_mail, e < > delimitam o e-mail.
		$reply_nome = trim( preg_replace( '/[\s,;<>"]+/', ' ', $linha( $nome ) ) );
		$headers[]  = 'Reply-To: ' . ( '' !== $reply_nome ? $reply_nome . ' <' . $reply_to . '>' : $reply_to );
	}

	$timestamp = get_post_timestamp( $post_id );
	$link      = add_query_arg( 'post_id', $post_id, home_url( '/administrativo/mensagens/formulario/' ) );

	$corpo = implode(
		"\n",
		array(
			'Chegou uma mensagem nova pelo Fale Conosco do site.',
			'',
			'Nome: ' . $linha( $nome ),
			'E-mail: ' . $linha( $email ),
			'Assunto: ' . $linha( $assunto ),
			'Data: ' . wp_date( 'd/m/Y H:i', $timestamp ? $timestamp : null ),
			'',
			'Mensagem:',
			$texto( $mensagem ),
			'',
			'--',
			'Para responder, é só responder este e-mail: a resposta vai para o e-mail de quem escreveu.',
			'Depois, marque a mensagem como respondida no painel. O link abaixo pede o login da equipe, se precisar, e abre esta mensagem:',
			esc_url_raw( $link ),
		)
	);

	$falha           = '';
	$registrar_falha = static function ( $erro ) use ( &$falha ) {
		$falha = is_wp_error( $erro ) ? $erro->get_error_message() : '';
	};
	add_action( 'wp_mail_failed', $registrar_falha );
	try {
		$enviado = wp_mail( $para, $assunto_email, $corpo, $headers );
	} catch ( Throwable $e ) {
		$enviado = false;
		$falha   = $e->getMessage();
	}
	remove_action( 'wp_mail_failed', $registrar_falha );

	if ( ! $enviado ) {
		error_log( sprintf( 'IBDMar: aviso do Fale Conosco (mensagem %d) não foi enviado para %s%s', $post_id, $para, '' !== $falha ? ' — ' . $falha : '' ) );
	}
}
