<?php
/**
 * Handler real do formulário "Fale Conosco" (page-instituto.php) — grava um
 * post 'mensagem_contato' e redireciona de volta com uma mensagem de status.
 * Alimenta o alerta "N mensagens sem resposta" do painel Administrativo.
 *
 * Contra spam (2026-09-29): campo-armadilha e limite de mensagens por IP
 * (ver seção 3 de inc/auth-security.php). Antes não havia nada, e um robô
 * podia encher a caixa de mensagens do painel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Mensagens aceitas por IP dentro de uma hora. */
const IBDMAR_CONTATO_MAX_POR_HORA = 5;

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

	wp_safe_redirect( add_query_arg( 'contato', 'sucesso', $redirect ) . '#fale-conosco' );
	exit;
}
add_action( 'admin_post_ibdmar_contato', 'ibdmar_handle_contato_submit' );
add_action( 'admin_post_nopriv_ibdmar_contato', 'ibdmar_handle_contato_submit' );
