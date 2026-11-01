<?php
/**
 * Handlers de salvar/excluir do formulário próprio de Notícias
 * (page-admin-noticia-form.php / page-admin-noticias.php).
 *
 * Mesmo padrão nonce+admin-post.php já usado no Fale Conosco
 * (inc/contact-form.php) — sem duplicar nada do WP, só troca a UI de
 * entrada, os dados continuam no mesmo CPT 'noticia' que o site público lê.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_admin_noticia_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	if ( ! isset( $_POST['ibdmar_admin_noticia_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_noticia_nonce'] ) ), 'ibdmar_admin_noticia_save' ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/noticias/formulario/?post_id=' . ibdmar_admin_post_id_bruto() ) );
	}

	$ibdmar_post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$ibdmar_titulo  = isset( $_POST['titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['titulo'] ) ) : '';
	$ibdmar_status  = isset( $_POST['status'] ) && 'publish' === $_POST['status'] ? 'publish' : 'draft';
	$ibdmar_conteudo = isset( $_POST['conteudo'] ) ? wp_kses_post( wp_unslash( $_POST['conteudo'] ) ) : '';
	$ibdmar_resumo  = isset( $_POST['resumo'] ) ? sanitize_textarea_field( wp_unslash( $_POST['resumo'] ) ) : '';
	$ibdmar_cat_id  = isset( $_POST['categoria'] ) ? absint( $_POST['categoria'] ) : 0;

	if ( '' === $ibdmar_titulo ) {
		wp_safe_redirect( home_url( '/administrativo/noticias/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	$ibdmar_postarr = array(
		'post_type'    => 'noticia',
		'post_title'   => $ibdmar_titulo,
		'post_content' => $ibdmar_conteudo,
		'post_status'  => $ibdmar_status,
	);

	$ibdmar_is_new = ! $ibdmar_post_id || 'noticia' !== get_post_type( $ibdmar_post_id );

	// Post novo: insere como rascunho primeiro, mesmo que o destino final
	// seja 'publish'. O idioma Polylang só é atribuído logo abaixo (precisa
	// do post já existir), mas o hook de tradução automática do mu-plugin
	// (transition_post_status) dispara DURANTE o wp_insert_post — se
	// inserisse já como 'publish' aqui, o mu-plugin rodaria antes do
	// set_language() e desistiria por não achar idioma 'pt' atribuído ainda,
	// nunca agendando a tradução. Publicar de fato (se for o caso) só
	// depois de atribuir o idioma faz o WP disparar a transição
	// draft->publish que o mu-plugin espera, já com o idioma certo.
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
			wp_safe_redirect( home_url( '/administrativo/noticias/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
			exit;
		}
	}

	if ( is_wp_error( $ibdmar_post_id ) || ! $ibdmar_post_id ) {
		wp_safe_redirect( home_url( '/administrativo/noticias/formulario/?ibdmar_erro=1' ) );
		exit;
	}

	if ( $ibdmar_is_new && function_exists( 'pll_default_language' ) && function_exists( 'PLL' ) ) {
		PLL()->model->post->set_language( $ibdmar_post_id, pll_default_language() );
	}

	if ( $ibdmar_is_new && 'publish' === $ibdmar_status_final ) {
		wp_update_post( array( 'ID' => $ibdmar_post_id, 'post_status' => 'publish' ) );
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'resumo', $ibdmar_resumo, $ibdmar_post_id );
	}

	if ( $ibdmar_cat_id ) {
		wp_set_object_terms( $ibdmar_post_id, array( $ibdmar_cat_id ), 'categoria_noticia', false );
	} else {
		wp_set_object_terms( $ibdmar_post_id, array(), 'categoria_noticia', false );
	}

	if ( ! empty( $_FILES['capa']['name'] ) ) {
		$ibdmar_attach_id = ibdmar_admin_enviar_arquivo( 'capa', $ibdmar_post_id, __( 'a capa', 'ibdmar' ) );
		if ( $ibdmar_attach_id ) {
			set_post_thumbnail( $ibdmar_post_id, $ibdmar_attach_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/noticias/?ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_noticia_save', 'ibdmar_admin_noticia_save_handler' );

function ibdmar_admin_noticia_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_noticia_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'noticia' === get_post_type( $ibdmar_post_id ) ) {
		// (2026-11-01) A lista mostra uma linha por publicação, então o
		// "Excluir" leva as versões nos outros idiomas junto — senão elas
		// ficariam publicadas, sem nenhuma linha no painel para achá-las.
		// Ver ibdmar_admin_lixeira_com_traducoes() em inc/admin-traducoes.php.
		ibdmar_admin_lixeira_com_traducoes( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/noticias/?ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_noticia_delete', 'ibdmar_admin_noticia_delete_handler' );
