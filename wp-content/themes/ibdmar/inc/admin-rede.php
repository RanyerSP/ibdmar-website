<?php
/**
 * Handlers de salvar/excluir do formulário próprio de Rede Internacional
 * (page-admin-rede-form.php / page-admin-rede.php). Mesmo padrão
 * nonce+admin-post.php das outras seções. CPT real 'membro_rede' do backend
 * do Marcelo (só title + thumbnail nativos, sem post_content).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_admin_rede_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	if ( ! isset( $_POST['ibdmar_admin_rede_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_rede_nonce'] ) ), 'ibdmar_admin_rede_save' ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/rede/formulario/?post_id=' . ibdmar_admin_post_id_bruto() ) );
	}

	$ibdmar_post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$ibdmar_titulo   = isset( $_POST['titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['titulo'] ) ) : '';
	$ibdmar_pais     = isset( $_POST['pais'] ) ? sanitize_text_field( wp_unslash( $_POST['pais'] ) ) : '';
	$ibdmar_descricao = isset( $_POST['descricao'] ) ? sanitize_text_field( wp_unslash( $_POST['descricao'] ) ) : '';
	$ibdmar_link     = isset( $_POST['link_site'] ) ? esc_url_raw( wp_unslash( $_POST['link_site'] ) ) : '';

	if ( '' === $ibdmar_titulo ) {
		wp_safe_redirect( home_url( '/administrativo/rede/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	$ibdmar_postarr = array(
		'post_type'   => 'membro_rede',
		'post_title'  => $ibdmar_titulo,
		'post_status' => 'publish',
	);

	$ibdmar_is_new = ! $ibdmar_post_id || 'membro_rede' !== get_post_type( $ibdmar_post_id );

	// Ver comentário equivalente em inc/admin-noticias.php: insere sempre
	// como rascunho primeiro pra atribuir o idioma Polylang antes de
	// publicar de fato, senão o hook de tradução automática do mu-plugin
	// (que roda em transition_post_status, durante o wp_insert_post) nunca
	// vê o idioma 'pt' já atribuído e desiste sem agendar a tradução.
	$ibdmar_status_final = $ibdmar_postarr['post_status'];
	if ( $ibdmar_is_new ) {
		$ibdmar_postarr['post_status'] = 'draft';
		$ibdmar_post_id                = wp_insert_post( $ibdmar_postarr, true );
	} else {
		$ibdmar_postarr['ID'] = $ibdmar_post_id;
		// (2026-10-21) Com erro (ex.: falha no banco), antes seguia como se
		// tivesse salvo e mostrava "salvo com sucesso". Agora volta ao
		// formulário com o aviso de erro; o rascunho local guarda o texto.
		if ( is_wp_error( wp_update_post( $ibdmar_postarr, true ) ) ) {
			wp_safe_redirect( home_url( '/administrativo/rede/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
			exit;
		}
	}

	if ( is_wp_error( $ibdmar_post_id ) || ! $ibdmar_post_id ) {
		wp_safe_redirect( home_url( '/administrativo/rede/formulario/?ibdmar_erro=1' ) );
		exit;
	}

	if ( $ibdmar_is_new && function_exists( 'pll_default_language' ) && function_exists( 'PLL' ) ) {
		PLL()->model->post->set_language( $ibdmar_post_id, pll_default_language() );
	}

	if ( $ibdmar_is_new && 'publish' === $ibdmar_status_final ) {
		wp_update_post( array( 'ID' => $ibdmar_post_id, 'post_status' => 'publish' ) );
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'pais', $ibdmar_pais, $ibdmar_post_id );
		update_field( 'descricao', $ibdmar_descricao, $ibdmar_post_id );
		update_field( 'link_site', $ibdmar_link, $ibdmar_post_id );
	}

	if ( ! empty( $_FILES['avatar']['name'] ) ) {
		$ibdmar_avatar_attach_id = ibdmar_admin_enviar_arquivo( 'avatar', $ibdmar_post_id, __( 'o avatar', 'ibdmar' ) );
		if ( $ibdmar_avatar_attach_id ) {
			set_post_thumbnail( $ibdmar_post_id, $ibdmar_avatar_attach_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/rede/?ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_rede_save', 'ibdmar_admin_rede_save_handler' );

function ibdmar_admin_rede_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_rede_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'membro_rede' === get_post_type( $ibdmar_post_id ) ) {
		// (2026-11-01) A lista mostra uma linha por publicação, então o
		// "Excluir" leva as versões nos outros idiomas junto — senão elas
		// ficariam publicadas, sem nenhuma linha no painel para achá-las.
		// Ver ibdmar_admin_lixeira_com_traducoes() em inc/admin-traducoes.php.
		ibdmar_admin_lixeira_com_traducoes( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/rede/?ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_rede_delete', 'ibdmar_admin_rede_delete_handler' );
