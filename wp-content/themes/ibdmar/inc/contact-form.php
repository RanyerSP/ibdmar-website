<?php
/**
 * Handler real do formulário "Fale Conosco" (page-instituto.php) — grava um
 * post 'mensagem_contato' e redireciona de volta com uma mensagem de status.
 * Alimenta o alerta "N mensagens sem resposta" do painel Administrativo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_handle_contato_submit() {
	if (
		empty( $_POST['ibdmar_contato_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_contato_nonce'] ) ), 'ibdmar_contato' )
	) {
		wp_safe_redirect( add_query_arg( 'contato', 'erro', wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		exit;
	}

	$nome     = isset( $_POST['nome'] ) ? sanitize_text_field( wp_unslash( $_POST['nome'] ) ) : '';
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$assunto  = isset( $_POST['assunto'] ) ? sanitize_text_field( wp_unslash( $_POST['assunto'] ) ) : '';
	$mensagem = isset( $_POST['mensagem'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mensagem'] ) ) : '';
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );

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
