<?php
/**
 * Handlers de Mensagens de Contato — marcar como respondida e excluir
 * (page-admin-mensagem-form.php / page-admin-mensagens.php). Mesmo padrão
 * nonce+admin-post.php das outras seções. CPT privado 'mensagem_contato'
 * (inc/post-types.php), alimentado só pelo formulário público Fale Conosco
 * (inc/contact-form.php) — esta tela não cria mensagens, só as lê/gerencia.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_admin_mensagem_respondida_handler() {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || 'mensagem_contato' !== get_post_type( $ibdmar_post_id ) || ! isset( $_POST['ibdmar_admin_mensagem_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_mensagem_nonce'] ) ), 'ibdmar_admin_mensagem_respondida_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	$ibdmar_respondida = isset( $_POST['respondida'] ) && '1' === $_POST['respondida'] ? 1 : 0;

	if ( function_exists( 'update_field' ) ) {
		update_field( 'respondida', $ibdmar_respondida, $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/mensagens/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_mensagem_respondida', 'ibdmar_admin_mensagem_respondida_handler' );

function ibdmar_admin_mensagem_delete_handler() {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_mensagem_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'mensagem_contato' === get_post_type( $ibdmar_post_id ) ) {
		wp_trash_post( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/mensagens/?ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_mensagem_delete', 'ibdmar_admin_mensagem_delete_handler' );
